@extends('layouts.admin')

@section('title', trans('admin.Notifications'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Notifications') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a>
                    </li>
                    <li class="breadcrumb-item active">{{ trans('admin.Notifications') }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="card notifications-card">
            <div class="card-header notifications-card-header">
                <div>
                    <h3 class="card-title">
                        {{ trans('admin.Notifications') }}
                        @if ($unreadCount > 0)
                            <span class="notification-count-pill">{{ $unreadCount }}</span>
                        @endif
                    </h3>
                </div>

                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('dashboard.notifications.readAll') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-check-double"></i>
                            {{ trans('admin.Mark all as read') }}
                        </button>
                    </form>
                @endif
            </div>

            <div class="card-body p-0">
                @if ($notifications->count() > 0)
                    <div class="notification-list notification-list-page">
                        @include('Dashboard.notifications._list', ['notifications' => $notifications])
                    </div>

                    <div class="notification-pagination">
                        {{ $notifications->links() }}
                    </div>
                @else
                    <div class="notification-empty notification-empty-page">
                        <i class="far fa-bell-slash"></i>
                        <p>{{ trans('admin.No notifications yet') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
