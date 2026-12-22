@extends('layouts.admin')

@section('title', trans('admin.Import History'))

@section('style')
<style>
    .ih-page {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    /* Stats cards */
    .ih-stats-row {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
    }
    .ih-stat-card {
        flex: 1 1 200px;
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        gap: 12px;
        color: inherit;
        text-decoration: none;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    a.ih-stat-card:hover {
        color: inherit;
        text-decoration: none;
        border-color: #cfd6dd;
        box-shadow: 0 6px 16px rgba(0, 0, 0, .06);
    }
    .ih-stat-card.is-active {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-primary-light);
    }
    .ih-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .ih-stat-icon.stat-all { background: #eef1f5; color: #495057; }
    .ih-stat-icon.stat-completed { background: #e6f7ee; color: #1e9e5a; }
    .ih-stat-icon.stat-rolled { background: #e8f1ff; color: #2563eb; }
    .ih-stat-icon.stat-failed { background: #fdecec; color: #dc2626; }
    .ih-stat-label {
        color: #6c757d;
        font-size: 13px;
        line-height: 1.2;
    }
    .ih-stat-value {
        font-size: 22px;
        font-weight: 800;
        line-height: 1.2;
        color: #212529;
    }

    /* Cards */
    .ih-card {
        border-radius: 12px;
        overflow: hidden;
    }
    .ih-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        font-size: 15px;
        color: #1e2432;
    }
    .ih-card-title i {
        color: var(--color-primary);
    }
    .ih-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        padding: 1px 8px;
        border-radius: 999px;
        background: var(--color-primary-light);
        color: var(--color-primary-dark);
        font-size: 12px;
        font-weight: 700;
    }

    /* Filters */
    .ih-filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        align-items: end;
    }
    .ih-field {
        min-width: 0;
    }
    .ih-field--wide {
        grid-column: span 2;
    }
    .ih-field label {
        display: block;
        text-transform: none;
        letter-spacing: 0;
        font-size: 12.5px;
        font-weight: 600;
        color: #6c757d;
        margin-bottom: 5px;
    }
    .ih-field .form-control {
        height: 38px;
        padding: .4rem .75rem;
    }
    .ih-search-wrap {
        position: relative;
    }
    .ih-search-wrap i {
        position: absolute;
        inset-inline-start: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #9aa1af;
        font-size: 13px;
        pointer-events: none;
    }
    .ih-search-wrap .form-control {
        padding-inline-start: 34px;
    }
    .ih-filter-actions {
        display: flex;
        gap: 8px;
    }
    .ih-filter-actions .btn {
        height: 38px;
        flex: 1;
        white-space: nowrap;
    }

    /* Table */
    .ih-table {
        margin: 0;
    }
    .ih-table thead th {
        background: #fafbfd;
        font-size: 11.5px;
    }
    .ih-file {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 190px;
    }
    .ih-file-icon {
        width: 38px;
        height: 38px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .ih-file-icon.mode-standard { background: #ecfdf5; color: #059669; }
    .ih-file-icon.mode-external { background: #fff7ed; color: #d97706; }
    .ih-file-name {
        font-weight: 600;
        color: #1e2432;
        display: block;
        max-width: 260px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    a.ih-file-name:hover {
        color: var(--color-primary);
    }
    .ih-meta {
        color: #6c757d;
        font-size: 12.5px;
        line-height: 1.4;
    }
    .ih-target-name {
        font-weight: 600;
        color: #212529;
        max-width: 220px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Badges */
    .ih-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .3rem .65rem;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 600;
        white-space: nowrap;
        background: #f1f3f6;
        color: #4b5563;
    }
    .ih-badge-success { background: #ecfdf5; color: #047857; }
    .ih-badge-danger { background: #fef2f2; color: #b91c1c; }
    .ih-badge-info { background: #eff6ff; color: #1d4ed8; }
    .ih-badge-warning { background: #fffbeb; color: #b45309; }
    .ih-badge-muted { background: #f3f4f6; color: #6b7280; }
    .ih-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    /* Result chips */
    .ih-chip-row {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-bottom: 3px;
    }
    .ih-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: .15rem .5rem;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        background: #f1f3f6;
        color: #495057;
    }
    .ih-chip-success { background: #ecfdf5; color: #047857; }
    .ih-chip-info { background: #eff6ff; color: #1d4ed8; }
    .ih-chip-danger { background: #fef2f2; color: #b91c1c; }

    /* Actions */
    .ih-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: nowrap;
    }
    .ih-actions .btn {
        white-space: nowrap;
    }

    /* Empty state */
    .ih-empty {
        text-align: center;
        padding: 42px 16px;
    }
    .ih-empty-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 12px;
        border-radius: 50%;
        background: var(--color-primary-light);
        color: var(--color-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
    }
    .ih-empty-title {
        font-weight: 700;
        color: #1e2432;
        margin-bottom: 4px;
    }
    .ih-empty-text {
        color: #6c757d;
        font-size: 13.5px;
        margin-bottom: 14px;
    }

    /* Pagination footer */
    .ih-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .ih-pagination .pagination {
        margin: 0;
        display: flex;
        gap: 4px;
        padding: 0;
        list-style: none;
    }
    .ih-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 0 9px;
        border-radius: 8px;
        border: 1px solid var(--color-border);
        background: #fff;
        color: var(--color-text);
        font-size: 13px;
    }
    .ih-pagination .page-item.active .page-link {
        background: var(--color-primary);
        border-color: var(--color-primary);
        color: #fff;
    }
    .ih-pagination .page-item.disabled .page-link {
        opacity: .5;
    }

    @media (max-width: 575.98px) {
        .ih-field--wide {
            grid-column: span 1;
        }
    }
</style>
@endsection

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Import History') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.products.index') }}">{{ trans('admin.Products') }}</a></li>
                    <li class="breadcrumb-item active">{{ trans('admin.Import History') }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="ih-page">
            {{-- Summary stats --}}
            <div class="ih-stats-row">
                <a href="{{ route('dashboard.products.import.history.index') }}"
                   class="ih-stat-card {{ !$hasFilters ? 'is-active' : '' }}">
                    <div class="ih-stat-icon stat-all"><i class="fas fa-clock-rotate-left"></i></div>
                    <div>
                        <div class="ih-stat-label">{{ trans('admin.Total') }}</div>
                        <div class="ih-stat-value">{{ $stats['total'] }}</div>
                    </div>
                </a>
                <a href="{{ route('dashboard.products.import.history.index', ['status' => 'completed']) }}"
                   class="ih-stat-card {{ request('status') === 'completed' && !request('rollback_status') ? 'is-active' : '' }}">
                    <div class="ih-stat-icon stat-completed"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="ih-stat-label">{{ trans('admin.Completed') }}</div>
                        <div class="ih-stat-value">{{ $stats['completed'] }}</div>
                    </div>
                </a>
                <a href="{{ route('dashboard.products.import.history.index', ['rollback_status' => 'rolled_back']) }}"
                   class="ih-stat-card {{ request('rollback_status') === 'rolled_back' ? 'is-active' : '' }}">
                    <div class="ih-stat-icon stat-rolled"><i class="fas fa-rotate-left"></i></div>
                    <div>
                        <div class="ih-stat-label">{{ trans('admin.Rolled back') }}</div>
                        <div class="ih-stat-value">{{ $stats['rolled_back'] }}</div>
                    </div>
                </a>
                <a href="{{ route('dashboard.products.import.history.index', ['status' => 'failed']) }}"
                   class="ih-stat-card {{ request('status') === 'failed' ? 'is-active' : '' }}">
                    <div class="ih-stat-icon stat-failed"><i class="fas fa-circle-xmark"></i></div>
                    <div>
                        <div class="ih-stat-label">{{ trans('admin.Failed') }}</div>
                        <div class="ih-stat-value">{{ $stats['failed'] }}</div>
                    </div>
                </a>
            </div>

            {{-- Filters --}}
            <div class="card ih-card">
                <div class="card-header">
                    <div class="ih-card-title">
                        <i class="fas fa-sliders"></i> {{ trans('admin.Filters') }}
                    </div>
                    @if ($hasFilters)
                        <a href="{{ route('dashboard.products.import.history.index') }}" class="btn btn-sm btn-default">
                            <i class="fas fa-xmark"></i> {{ trans('admin.Clear filters') }}
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    <form method="get" action="{{ route('dashboard.products.import.history.index') }}">
                        <div class="ih-filters-grid">
                            <div class="ih-field ih-field--wide">
                                <label for="ih-search">{{ trans('admin.File') }}</label>
                                <div class="ih-search-wrap">
                                    <i class="fas fa-search"></i>
                                    <input type="text" id="ih-search" name="search" value="{{ request('search') }}"
                                           class="form-control" placeholder="{{ trans('admin.Search by file name...') }}">
                                </div>
                            </div>

                            @if ($vendors->count())
                                <div class="ih-field">
                                    <label for="ih-vendor">{{ trans('admin.Vendor') }}</label>
                                    <select name="vendor_id" id="ih-vendor" class="form-control">
                                        <option value="">{{ trans('admin.All') }}</option>
                                        @foreach ($vendors as $vendor)
                                            <option value="{{ $vendor->id }}" @if ((string) request('vendor_id') === (string) $vendor->id) selected @endif>{{ $vendor->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            @if ($users->count())
                                <div class="ih-field">
                                    <label for="ih-user">{{ trans('admin.User') }}</label>
                                    <select name="user_id" id="ih-user" class="form-control">
                                        <option value="">{{ trans('admin.All') }}</option>
                                        @foreach ($users as $userItem)
                                            <option value="{{ $userItem->id }}" @if ((string) request('user_id') === (string) $userItem->id) selected @endif>{{ $userItem->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="ih-field">
                                <label for="ih-mode">{{ trans('admin.Mode') }}</label>
                                <select name="mode" id="ih-mode" class="form-control">
                                    <option value="">{{ trans('admin.All') }}</option>
                                    <option value="standard" @if (request('mode') === 'standard') selected @endif>{{ trans('admin.Standard') }}</option>
                                    <option value="external" @if (request('mode') === 'external') selected @endif>{{ trans('admin.External') }}</option>
                                </select>
                            </div>

                            <div class="ih-field">
                                <label for="ih-status">{{ trans('admin.Status') }}</label>
                                <select name="status" id="ih-status" class="form-control">
                                    <option value="">{{ trans('admin.All') }}</option>
                                    @foreach (['pending' => 'Queued', 'running' => 'Running', 'completed' => 'Completed', 'failed' => 'Failed'] as $status => $statusLabel)
                                        <option value="{{ $status }}" @if (request('status') === $status) selected @endif>{{ trans('admin.' . $statusLabel) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="ih-field">
                                <label for="ih-rollback-status">{{ trans('admin.Rollback status') }}</label>
                                <select name="rollback_status" id="ih-rollback-status" class="form-control">
                                    <option value="">{{ trans('admin.All') }}</option>
                                    <option value="none" @if (request('rollback_status') === 'none') selected @endif>{{ trans('admin.Not rolled back') }}</option>
                                    <option value="rolled_back" @if (request('rollback_status') === 'rolled_back') selected @endif>{{ trans('admin.Rolled back') }}</option>
                                </select>
                            </div>

                            <div class="ih-field">
                                <label for="ih-date-from">{{ trans('admin.Date from') }}</label>
                                <input type="date" id="ih-date-from" name="date_from" value="{{ request('date_from') }}" class="form-control">
                            </div>

                            <div class="ih-field">
                                <label for="ih-date-to">{{ trans('admin.Date to') }}</label>
                                <input type="date" id="ih-date-to" name="date_to" value="{{ request('date_to') }}" class="form-control">
                            </div>

                            <div class="ih-field">
                                <div class="ih-filter-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> {{ trans('admin.Search') }}
                                    </button>
                                    <a href="{{ route('dashboard.products.import.history.index') }}" class="btn btn-default">
                                        {{ trans('admin.Reset') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- History table --}}
            <div class="card ih-card">
                <div class="card-header">
                    <div class="ih-card-title">
                        <i class="fas fa-list-ul"></i> {{ trans('admin.Import History') }}
                        <span class="ih-count-pill">{{ $imports->total() }}</span>
                    </div>
                    <a href="{{ route('dashboard.products.import') }}" class="btn btn-success btn-sm">
                        <i class="fas fa-file-import"></i> {{ trans('admin.Import Products') }}
                    </a>
                </div>

                @php
                    $statusMeta = [
                        'pending'   => ['label' => trans('admin.Queued'), 'class' => 'ih-badge-warning'],
                        'running'   => ['label' => trans('admin.Running'), 'class' => 'ih-badge-info'],
                        'completed' => ['label' => trans('admin.Completed'), 'class' => 'ih-badge-success'],
                        'failed'    => ['label' => trans('admin.Failed'), 'class' => 'ih-badge-danger'],
                    ];
                    $canRollbackPermission = auth('user')->user()->has_permission('rollback-product-imports');
                @endphp

                <div class="table-responsive">
                    <table class="table table-hover ih-table">
                        <thead>
                            <tr>
                                <th>{{ trans('admin.File') }}</th>
                                <th>{{ trans('admin.Vendor') }} / {{ trans('admin.User') }}</th>
                                <th>{{ trans('admin.Status') }}</th>
                                <th>{{ trans('admin.Results') }}</th>
                                <th>{{ trans('admin.Rollback status') }}</th>
                                <th>{{ trans('admin.Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($imports as $import)
                                @php
                                    $status = $statusMeta[$import->status] ?? ['label' => $import->status, 'class' => 'ih-badge-muted'];
                                    $isExternal = $import->mode === 'external';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="ih-file">
                                            <span class="ih-file-icon mode-{{ $isExternal ? 'external' : 'standard' }}">
                                                <i class="fas {{ $isExternal ? 'fa-cloud-arrow-down' : 'fa-file-excel' }}"></i>
                                            </span>
                                            <div>
                                                <a href="{{ route('dashboard.products.import.history.show', $import->id) }}"
                                                   class="ih-file-name"
                                                   title="{{ $import->file_name ?: '#' . $import->id }}">
                                                    {{ $import->file_name ?: '#' . $import->id }}
                                                </a>
                                                <div class="ih-meta">
                                                    #{{ $import->id }} &middot;
                                                    {{ $isExternal ? trans('admin.External') : trans('admin.Standard') }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ih-target-name" title="{{ $import->vendor->name ?? '' }}">
                                            {{ $import->vendor->name ?? '-' }}
                                        </div>
                                        <div class="ih-meta">
                                            <i class="far fa-user"></i> {{ $import->user->name ?? '-' }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="ih-badge {{ $status['class'] }}">
                                            <span class="ih-dot"></span> {{ $status['label'] }}
                                        </span>
                                        <div class="ih-meta" style="margin-top: 4px;">
                                            {{ $import->created_at?->format('Y-m-d H:i') }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ih-chip-row">
                                            <span class="ih-chip ih-chip-success" title="{{ trans('admin.Created') }}">
                                                <i class="fas fa-plus"></i> {{ $import->created_count }}
                                            </span>
                                            <span class="ih-chip ih-chip-info" title="{{ trans('admin.Updated') }}">
                                                <i class="fas fa-pen"></i> {{ $import->updated_count }}
                                            </span>
                                            @if ($import->failed_count > 0)
                                                <span class="ih-chip ih-chip-danger" title="{{ trans('admin.Failed') }}">
                                                    <i class="fas fa-xmark"></i> {{ $import->failed_count }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="ih-meta">{{ trans('admin.Total') }}: {{ $import->total_rows }}</div>
                                    </td>
                                    <td>
                                        @if ($import->isRolledBack())
                                            <span class="ih-badge ih-badge-info">
                                                <i class="fas fa-rotate-left"></i> {{ trans('admin.Rolled back') }}
                                            </span>
                                            <div class="ih-meta" style="margin-top: 4px;">
                                                {{ $import->rolled_back_at?->format('Y-m-d H:i') }}
                                            </div>
                                        @elseif ($import->status === 'completed' && $import->changes_count === 0)
                                            <span class="ih-badge ih-badge-muted"
                                                  title="{{ trans('admin.This import has no recorded changes to roll back') }}">
                                                <i class="fas fa-box-archive"></i> {{ trans('admin.No snapshot') }}
                                            </span>
                                        @elseif ($import->canBeRolledBack() && $import->changes_count > 0)
                                            <span class="ih-badge ih-badge-success">
                                                <span class="ih-dot"></span> {{ trans('admin.Rollback available') }}
                                            </span>
                                        @else
                                            <span class="ih-badge ih-badge-muted">
                                                {{ trans('admin.Rollback not available') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="ih-actions">
                                            <a href="{{ route('dashboard.products.import.history.show', $import->id) }}"
                                               class="btn btn-sm btn-default">
                                                <i class="fas fa-eye"></i> {{ trans('admin.View') }}
                                            </a>

                                            @if ($canRollbackPermission && $import->canBeRolledBack() && $import->changes_count > 0)
                                                <button type="button" class="btn btn-sm btn-danger ih-rollback-trigger"
                                                        data-toggle="modal" data-target="#rollbackModal"
                                                        data-rollback-url="{{ route('dashboard.products.import.history.rollback', $import->id) }}"
                                                        data-rollback-label="{{ $import->file_name ?: '#' . $import->id }}">
                                                    <i class="fas fa-rotate-left"></i> {{ trans('admin.Rollback') }}
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <div class="ih-empty">
                                            <div class="ih-empty-icon">
                                                <i class="fas fa-clock-rotate-left"></i>
                                            </div>
                                            <p class="ih-empty-title">{{ trans('admin.No import history found') }}</p>
                                            @if ($hasFilters)
                                                <p class="ih-empty-text">{{ trans('admin.Try changing or clearing the filters') }}</p>
                                                <a href="{{ route('dashboard.products.import.history.index') }}" class="btn btn-default">
                                                    <i class="fas fa-xmark"></i> {{ trans('admin.Clear filters') }}
                                                </a>
                                            @else
                                                <p class="ih-empty-text">{{ trans('admin.Start your first product import') }}</p>
                                                <a href="{{ route('dashboard.products.import') }}" class="btn btn-success">
                                                    <i class="fas fa-file-import"></i> {{ trans('admin.Import Products') }}
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($imports->hasPages())
                    <div class="card-footer ih-pagination">
                        <div class="ih-meta">
                            {{ $imports->firstItem() }}&ndash;{{ $imports->lastItem() }} / {{ $imports->total() }}
                        </div>
                        <div>
                            {{ $imports->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Rollback confirmation modal --}}
    <div class="modal" id="rollbackModal" tabindex="-1" role="dialog" aria-labelledby="rollbackModalTitle" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form method="post" id="index-rollback-form" action="">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="rollbackModalTitle">
                            <i class="fas fa-rotate-left" style="color: var(--color-danger);"></i>
                            {{ trans('admin.Rollback import') }}
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('admin.Close') }}">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            <strong id="index-rollback-file"></strong>
                        </p>
                        <p class="text-muted">{{ trans('admin.Rollback notice') }}</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">{{ trans('admin.Cancel') }}</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-rotate-left"></i> {{ trans('admin.Confirm') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('.ih-rollback-trigger');
        if (!trigger) {
            return;
        }

        var form = document.getElementById('index-rollback-form');
        var label = document.getElementById('index-rollback-file');

        if (form) {
            form.setAttribute('action', trigger.getAttribute('data-rollback-url') || '');
        }

        if (label) {
            label.textContent = trigger.getAttribute('data-rollback-label') || '';
        }
    });
</script>
@endsection
