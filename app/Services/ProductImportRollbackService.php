<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImport;
use App\Models\ProductImportChange;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Safely rolls back a completed product import when no product touched by it
 * has been modified afterwards.
 */
class ProductImportRollbackService
{
    protected $history;

    protected $ActivityLogsService;

    public function __construct(ProductImportHistoryService $history, ActivityLogsService $ActivityLogsService)
    {
        $this->history = $history;
        $this->ActivityLogsService = $ActivityLogsService;
    }

    /**
     * Check whether the import can be rolled back and list any conflicts.
     *
     * @return array{ok:bool,message:?string,conflicts:array,changes:mixed}
     */
    public function preflight(ProductImport $import)
    {
        if ($import->status !== ProductImport::STATUS_COMPLETED) {
            return [
                'ok'        => false,
                'message'   => trans('admin.Only completed imports can be rolled back'),
                'conflicts' => [],
                'changes'   => collect(),
            ];
        }

        if ($import->isRolledBack()) {
            return [
                'ok'        => false,
                'message'   => trans('admin.This import has already been rolled back'),
                'conflicts' => [],
                'changes'   => collect(),
            ];
        }

        $changes = $import->changes()->orderBy('id')->get();

        if ($changes->isEmpty()) {
            return [
                'ok'        => false,
                'message'   => trans('admin.This import has no recorded changes to roll back'),
                'conflicts' => [],
                'changes'   => $changes,
            ];
        }

        $conflicts = [];

        foreach ($changes as $change) {
            $productId = (int) $change->product_id;
            $product = Product::find($productId);
            $title = $change->beforeTitle();

            $newerChange = ProductImportChange::where('product_id', $productId)
                ->where('product_import_id', '!=', $import->id)
                ->where('product_import_id', '>', $import->id)
                ->whereNull('rolled_back_at')
                ->exists();

            if ($newerChange) {
                $conflicts[] = [
                    'product_id' => $productId,
                    'title'      => $title,
                    'reason'     => trans('admin.Changed by a newer import'),
                ];

                continue;
            }

            if (!$product) {
                if ($change->action === 'created') {
                    // The created product was already removed; nothing to undo.
                    continue;
                }

                $conflicts[] = [
                    'product_id' => $productId,
                    'title'      => $title,
                    'reason'     => trans('admin.Product no longer exists'),
                ];

                continue;
            }

            $currentHash = $this->history->hashSnapshot($this->history->snapshotProduct($product));

            if (!$change->after_hash || !hash_equals((string) $change->after_hash, $currentHash)) {
                $conflicts[] = [
                    'product_id' => $productId,
                    'title'      => $title ?: $product->title,
                    'reason'     => trans('admin.Product was modified after the import'),
                ];
            }
        }

        return [
            'ok'        => empty($conflicts),
            'message'   => empty($conflicts) ? null : trans('admin.Rollback blocked because some products changed after the import'),
            'conflicts' => $conflicts,
            'changes'   => $changes,
        ];
    }

    /**
     * Roll back a completed import inside a single database transaction.
     *
     * @return array{success:bool,message:string,conflicts:array,report:array}
     */
    public function rollback(ProductImport $import, User $user)
    {
        $preflight = $this->preflight($import);

        if (!$preflight['ok']) {
            return [
                'success'   => false,
                'message'   => (string) $preflight['message'],
                'conflicts' => $preflight['conflicts'],
                'report'    => [],
            ];
        }

        try {
            $report = DB::transaction(function () use ($import, $user) {
                $lockedImport = ProductImport::whereKey($import->id)->lockForUpdate()->firstOrFail();

                if ($lockedImport->isRolledBack()) {
                    throw new \RuntimeException(trans('admin.This import has already been rolled back'));
                }

                $changes = $lockedImport->changes()->orderBy('id')->get();
                $restored = 0;
                $deleted = 0;
                $skipped = 0;

                foreach ($changes as $change) {
                    $product = Product::find($change->product_id);

                    if ($change->action === 'created') {
                        if ($product) {
                            $this->history->deleteCreatedProduct($product, $change);
                            $deleted++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        if (!$product) {
                            throw new \RuntimeException(trans('admin.Product no longer exists'));
                        }

                        $this->history->restoreUpdatedProduct($product, $change);
                        $restored++;
                    }

                    $change->rolled_back_at = now();
                    $change->save();
                }

                $report = [
                    'updated_restored' => $restored,
                    'created_deleted'  => $deleted,
                    'skipped'          => $skipped,
                    'total'            => $changes->count(),
                ];

                $lockedImport->rollback_status = ProductImport::ROLLBACK_ROLLED_BACK;
                $lockedImport->rolled_back_at = now();
                $lockedImport->rolled_back_by = $user->id;
                $lockedImport->rollback_report = $report;
                $lockedImport->save();

                $this->ActivityLogsService->insert([
                    'subject_id'   => $lockedImport->id,
                    'subject_type' => 'App\Models\ProductImport',
                    'description'  => 'rollback',
                    'causer_id'    => $user->id,
                    'causer_type'  => 'App\Models\User',
                    'properties'   => json_encode($report),
                ]);

                return $report;
            });
        } catch (Throwable $e) {
            return [
                'success'   => false,
                'message'   => $e->getMessage(),
                'conflicts' => [],
                'report'    => [],
            ];
        }

        return [
            'success'   => true,
            'message'   => trans('admin.Rollback completed successfully'),
            'conflicts' => [],
            'report'    => $report,
        ];
    }
}
