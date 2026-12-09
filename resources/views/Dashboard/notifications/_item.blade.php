@php
    $data = $notification->data ?? [];
    $action = $data['action'] ?? 'updated';
    $product = $data['product_title'] ?? '';
    $vendor = $data['vendor_name'] ?? trans('admin.Unknown vendor');

    $icons = [
        'created'  => 'fa-box-open',
        'updated'  => 'fa-pen-to-square',
        'imported' => 'fa-file-import',
    ];
    $icon = $icons[$action] ?? 'fa-bell';

    if ($action === 'imported') {
        $message = trans('admin.Vendor :vendor imported :count products', [
            'vendor' => $vendor,
            'count'  => $data['count'] ?? 0,
        ]);
    } elseif ($action === 'created') {
        $message = trans('admin.Vendor :vendor added a new product :product', [
            'vendor'  => $vendor,
            'product' => $product,
        ]);
    } else {
        $message = trans('admin.Vendor :vendor updated the product :product', [
            'vendor'  => $vendor,
            'product' => $product,
        ]);
    }

    $changeLabels = [
        'title'    => trans('admin.Title'),
        'sku'      => trans('admin.SKU'),
        'price'    => trans('admin.Price'),
        'quantity' => trans('admin.Quantity'),
    ];
    $changes = array_filter((array) ($data['changes'] ?? []), function ($change) use ($changeLabels) {
        return isset($changeLabels[$change]);
    });

    $isUnread = is_null($notification->read_at);
@endphp

<a href="{{ route('dashboard.notifications.read', $notification->id) }}"
   class="notification-item {{ $isUnread ? 'is-unread' : '' }}">
    <span class="notification-icon">
        <i class="fas {{ $icon }}"></i>
    </span>
    <span class="notification-content">
        <span class="notification-message">{{ $message }}</span>
        @if (!empty($changes))
            <span class="notification-changes">
                {{ trans('admin.Changes') }}:
                {{ implode(', ', array_map(function ($change) use ($changeLabels) { return $changeLabels[$change]; }, $changes)) }}
            </span>
        @endif
        <span class="notification-time">{{ $notification->created_at->diffForHumans() }}</span>
    </span>
    @if ($isUnread)
        <span class="notification-dot"></span>
    @endif
</a>
