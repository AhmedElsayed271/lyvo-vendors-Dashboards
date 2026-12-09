
@php
    $notificationUser = auth('user')->user();
    $notificationUnread = $notificationUser ? $notificationUser->unreadNotifications()->count() : 0;
    $notificationLatest = $notificationUser ? $notificationUser->notifications()->limit(10)->get() : collect();
@endphp

  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link navbar-toggle" data-widget="pushmenu" href="#" role="button" aria-label="{{ trans('admin.Toggle sidebar') }}">
          <i class="fas fa-bars"></i>
        </a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      <li class="nav-item dropdown">
        <a class="nav-link navbar-notification-link" data-toggle="dropdown" href="#" role="button" aria-label="{{ trans('admin.Notifications') }}">
          <i class="far fa-bell"></i>
          <span id="navNotificationBadge" class="navbar-notification-badge {{ $notificationUnread ? '' : 'd-none' }}">{{ $notificationUnread > 99 ? '99+' : $notificationUnread }}</span>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right notification-dropdown">
          <div class="notification-dropdown-header">
            <span class="notification-dropdown-title">{{ trans('admin.Notifications') }}</span>
            @if ($notificationUnread > 0)
              <form method="POST" action="{{ route('dashboard.notifications.readAll') }}">
                @csrf
                <button type="submit" class="notification-mark-all">{{ trans('admin.Mark all as read') }}</button>
              </form>
            @endif
          </div>

          <div id="navNotificationList" class="notification-list">
            @include('Dashboard.notifications._list', ['notifications' => $notificationLatest])
          </div>

          <a href="{{ route('dashboard.notifications.index') }}" class="dropdown-item notification-view-all">
            {{ trans('admin.View all notifications') }}
          </a>
        </div>
      </li>

      <li class="nav-item dropdown">
        <a class="nav-link navbar-lang-link" data-toggle="dropdown" href="#">
          <i class="fas fa-globe"></i>
          <span class="navbar-lang-code">{{ strtoupper(LaravelLocalization::getCurrentLocale()) }}</span>
          <i class="fas fa-chevron-down navbar-user-caret"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
              <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}" class="dropdown-item {{ $localeCode == LaravelLocalization::getCurrentLocale() ? 'dropdown-item-active' : '' }}">
                {{ $properties['native'] }}
                @if ($localeCode == LaravelLocalization::getCurrentLocale())
                  <i class="fas fa-check navbar-lang-check"></i>
                @endif
              </a>
          @endforeach
        </div>
      </li>

      <li class="navbar-divider"></li>

      <li class="nav-item dropdown">
        <a class="nav-link navbar-user-link" data-toggle="dropdown" href="#">
          <img src="{{auth('user')->user()->getImage()}}" class="navbar-user-avatar" alt="{{auth('user')->user()->name}}">
          <span class="navbar-user-name">{{auth('user')->user()->name}}</span>
          <i class="fas fa-chevron-down navbar-user-caret"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          <a href="{{route('dashboard.profile.edit')}}" class="dropdown-item">
            <i class="fas fa-user"></i> {{ trans('admin.Profile') }}
          </a>
          <div class="dropdown-divider"></div>
          <a href="{{route('dashboard.logout')}}" class="dropdown-item dropdown-item-danger">
            <i class="fas fa-right-from-bracket"></i> {{ trans('admin.logout') }}
          </a>
        </div>
      </li>
    </ul>
  </nav>
  <!-- /.navbar -->

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var badge = document.getElementById('navNotificationBadge');
      var list = document.getElementById('navNotificationList');

      if (!badge || !list) {
        return;
      }

      var feedUrl = @json(route('dashboard.notifications.feed'));

      function refreshNotifications() {
        fetch(feedUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (response) { return response.ok ? response.json() : null; })
          .then(function (data) {
            if (!data) {
              return;
            }

            badge.textContent = data.unread > 99 ? '99+' : data.unread;
            badge.classList.toggle('d-none', data.unread < 1);
            list.innerHTML = data.html;
          })
          .catch(function () {});
      }

      setInterval(refreshNotifications, 45000);

      document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
          refreshNotifications();
        }
      });
    });
  </script>
