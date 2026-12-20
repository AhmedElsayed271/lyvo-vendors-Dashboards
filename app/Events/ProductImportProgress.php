<?php

namespace App\Events;

use App\Models\ProductImport;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcasts the live progress of a product import over WebSockets.
 *
 * The channel is public and keyed by an unguessable per-import token, so the
 * browser that started the import can subscribe without an auth round-trip.
 */
class ProductImportProgress implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public $import;

    public function __construct(ProductImport $import)
    {
        $this->import = $import->fresh() ?: $import;
    }

    public function broadcastOn()
    {
        return new Channel('product-import.' . $this->import->token);
    }

    public function broadcastAs()
    {
        return 'ProductImportProgress';
    }

    public function broadcastWith()
    {
        $import = $this->import;

        return [
            'import_id' => $import->id,
            'status'    => $import->status,
            'total'     => (int) $import->total_rows,
            'processed' => (int) $import->processed_rows,
            'created'   => (int) $import->created_count,
            'updated'   => (int) $import->updated_count,
            'failed'        => (int) $import->failed_count,
            'warning_count' => (int) $import->warning_count,
            'percent'       => $import->progressPercent(),
            'finished'  => $import->isFinished(),
        ];
    }
}
