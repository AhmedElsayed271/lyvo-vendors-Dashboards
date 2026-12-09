@forelse($notifications as $notification)
    @include('Dashboard.notifications._item', ['notification' => $notification])
@empty
    <div class="notification-empty">{{ trans('admin.No notifications yet') }}</div>
@endforelse
