<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\ProductActivityNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Sends in-app notifications to dashboard administrators when vendors change products.
 */
class AdminNotificationService
{
    /**
     * Notify admins that a vendor created a single product.
     */
    public function productCreated(Product $product, User $actor): void
    {
        if (!$actor->isVendor()) {
            return;
        }

        $product->loadMissing('vendor');

        $this->send($actor, [
            'action'        => 'created',
            'product_id'    => $product->id,
            'product_title' => $product->title,
            'sku'           => $product->sku,
            'vendor_id'     => $product->vendor_id,
            'vendor_name'   => optional($product->vendor)->name,
        ]);
    }

    /**
     * Notify admins that a vendor changed important product fields.
     *
     * @param  array  $changes  Field names such as title, sku, price, quantity.
     */
    public function productUpdated(Product $product, User $actor, array $changes): void
    {
        if (!$actor->isVendor() || empty($changes)) {
            return;
        }

        $product->loadMissing('vendor');

        $this->send($actor, [
            'action'        => 'updated',
            'product_id'    => $product->id,
            'product_title' => $product->title,
            'sku'           => $product->sku,
            'vendor_id'     => $product->vendor_id,
            'vendor_name'   => optional($product->vendor)->name,
            'changes'       => array_values($changes),
        ]);
    }

    /**
     * Notify admins about the result of a vendor product import as a single summary.
     */
    public function productsImported($vendorId, User $actor, array $summary): void
    {
        if (!$actor->isVendor()) {
            return;
        }

        $created = (int) ($summary['created'] ?? 0);
        $updated = (int) ($summary['updated'] ?? 0);
        $count = $created + $updated;

        if ($count < 1) {
            return;
        }

        $vendor = Vendor::find($vendorId);

        $this->send($actor, [
            'action'      => 'imported',
            'vendor_id'   => $vendorId,
            'vendor_name' => $vendor ? $vendor->name : null,
            'count'       => $count,
            'created'     => $created,
            'updated'     => $updated,
        ]);
    }

    /**
     * Deliver the notification to every administrator except the actor.
     */
    private function send(User $actor, array $payload): void
    {
        $admins = User::where('super', 1)
            ->where('id', '!=', $actor->id)
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::send($admins, new ProductActivityNotification($payload));
    }
}
