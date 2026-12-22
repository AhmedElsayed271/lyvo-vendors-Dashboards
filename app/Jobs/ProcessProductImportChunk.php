<?php

namespace App\Jobs;

use App\Events\ProductImportProgress;
use App\Models\ProductImport;
use App\Models\ProductImportItem;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\ProductImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Processes one chunk of rows for a queued product import.
 *
 * Chunks run sequentially (the job dispatches the next chunk when it finishes)
 * so duplicate SKUs inside the same file keep the same create-then-update
 * behaviour as the synchronous import.
 */
class ProcessProductImportChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of rows handled by each queued job.
     */
    public const CHUNK_SIZE = 25;

    /**
     * One attempt only: rows already processed are never re-run.
     */
    public $tries = 1;

    /**
     * Give slow image downloads enough time for a whole chunk.
     */
    public $timeout = 3600;

    public $importId;

    public function __construct($importId)
    {
        $this->importId = (int) $importId;
    }

    public function handle(ProductImportService $service, AdminNotificationService $notifications)
    {
        $import = ProductImport::find($this->importId);

        if (!$import || $import->isFinished()) {
            return;
        }

        $user = $import->user ?: User::find($import->user_id);

        if (!$user) {
            $this->markFailed($import, trans('admin.Import failed'));

            return;
        }

        if ($import->status === ProductImport::STATUS_PENDING) {
            $import->status = ProductImport::STATUS_RUNNING;
            $import->started_at = now();
            $import->save();
            $this->broadcast($import);
        }

        $items = $import->items()
            ->where('status', ProductImportItem::STATUS_PENDING)
            ->orderBy('row_number')
            ->limit(self::CHUNK_SIZE)
            ->get();

        if ($items->isEmpty()) {
            $this->finish($import, $notifications);

            return;
        }

        $lastBroadcastAt = 0;

        foreach ($items as $item) {
            $item->status = ProductImportItem::STATUS_PROCESSING;
            $item->save();

            try {
                $result = $import->mode === ProductImport::MODE_EXTERNAL
                    ? $service->importExternalRow(
                        (array) $item->payload,
                        (int) $item->row_number,
                        $user,
                        (bool) $import->can_update,
                        (int) $import->id
                    )
                    : $service->importRow(
                        (array) $item->payload,
                        (int) $item->row_number,
                        (int) $import->vendor_id,
                        $user,
                        (bool) $import->can_update,
                        (int) $import->id
                    );
            } catch (\Throwable $e) {
                $result = [
                    'status'     => 'failed',
                    'title'      => (string) $item->title,
                    'product_id' => null,
                    'message'    => $e->getMessage(),
                    'warnings'   => [],
                ];
            }

            $warnings = (array) ($result['warnings'] ?? []);

            $item->status = $result['status'];
            $item->title = $result['title'] ?? $item->title;
            $item->message = $result['message'] ?? null;
            $item->warnings = $warnings ?: null;
            $item->product_id = $result['product_id'] ?? null;
            $item->processed_at = now();
            $item->save();

            $import->processed_rows = (int) $import->processed_rows + 1;

            if ($result['status'] === 'created') {
                $import->created_count = (int) $import->created_count + 1;
            } elseif ($result['status'] === 'updated') {
                $import->updated_count = (int) $import->updated_count + 1;
            } else {
                $import->failed_count = (int) $import->failed_count + 1;
            }

            $import->warning_count = (int) $import->warning_count + count($warnings);
            $import->save();

            // Throttle live updates so a large import does not flood the socket.
            if (time() - $lastBroadcastAt >= 2) {
                $this->broadcast($import);
                $lastBroadcastAt = time();
            }
        }

        $this->broadcast($import);

        if ($import->items()->where('status', ProductImportItem::STATUS_PENDING)->exists()) {
            self::dispatch($import->id);
        } else {
            $this->finish($import, $notifications);
        }
    }

    /**
     * Called by the queue worker when the job fails unexpectedly.
     */
    public function failed(\Throwable $e)
    {
        $import = ProductImport::find($this->importId);

        if ($import && !$import->isFinished()) {
            $this->markFailed($import, $e->getMessage());
        }
    }

    protected function finish(ProductImport $import, AdminNotificationService $notifications)
    {
        $import->status = ProductImport::STATUS_COMPLETED;
        $import->finished_at = now();
        $import->save();

        $this->broadcast($import);

        if ($import->user) {
            $notifications->productsImported($import->vendor_id, $import->user, $import->summary());
        }
    }

    protected function markFailed(ProductImport $import, $message)
    {
        $import->status = ProductImport::STATUS_FAILED;
        $import->error_message = $message;
        $import->finished_at = now();
        $import->save();

        $this->broadcast($import);
    }

    /**
     * Send the progress event synchronously; broadcasting must never break an import.
     */
    protected function broadcast(ProductImport $import)
    {
        try {
            event(new ProductImportProgress($import));
        } catch (\Throwable $e) {
            Log::warning('Product import progress broadcast failed: ' . $e->getMessage(), [
                'import_id' => $import->id,
            ]);
        }
    }
}
