@extends('layouts.admin')

@section('title', trans('admin.Import details'))

@section('style')
<style>
    .ihd-page {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    /* Header */
    .ihd-topbar {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .ihd-topbar-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
        color: #6c757d;
        font-size: 13px;
    }
    .ihd-topbar-file {
        font-weight: 600;
        color: #1e2432;
    }
    [dir="rtl"] .ihd-back i,
    [dir="rtl"] .ihd-arrow {
        transform: scaleX(-1);
    }

    /* Stats */
    .ihd-stats-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }
    .ihd-stat {
        flex: 1 1 150px;
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ihd-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .ihd-stat--neutral .ihd-stat-icon { background: #eef1f5; color: #495057; }
    .ihd-stat--success .ihd-stat-icon { background: #e6f7ee; color: #1e9e5a; }
    .ihd-stat--info .ihd-stat-icon { background: #e8f1ff; color: #2563eb; }
    .ihd-stat--danger .ihd-stat-icon { background: #fdecec; color: #dc2626; }
    .ihd-stat--warning .ihd-stat-icon { background: #fff7e6; color: #d97706; }
    .ihd-stat-label {
        color: #6c757d;
        font-size: 12.5px;
        line-height: 1.2;
    }
    .ihd-stat-value {
        font-size: 20px;
        font-weight: 800;
        line-height: 1.2;
        color: #212529;
    }

    /* Layout */
    .ihd-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.75fr) minmax(300px, 1fr);
        gap: 16px;
        align-items: start;
    }
    @media (max-width: 991.98px) {
        .ihd-main-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }
    .ihd-card {
        border-radius: 12px;
        overflow: hidden;
    }
    .ihd-card-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        font-size: 15px;
        color: #1e2432;
    }
    .ihd-card-title i {
        color: var(--color-primary);
    }
    .ihd-count-pill {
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
    .ihd-meta {
        color: #6c757d;
        font-size: 12.5px;
        line-height: 1.45;
    }

    /* Details definition grid */
    .ihd-detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 14px 20px;
    }
    .ihd-detail-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #6c757d;
        margin-bottom: 3px;
    }
    .ihd-detail-value {
        font-weight: 600;
        color: #1e2432;
        word-break: break-word;
    }

    /* Badges */
    .ihd-badge {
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
    .ihd-badge-success { background: #ecfdf5; color: #047857; }
    .ihd-badge-danger { background: #fef2f2; color: #b91c1c; }
    .ihd-badge-info { background: #eff6ff; color: #1d4ed8; }
    .ihd-badge-warning { background: #fffbeb; color: #b45309; }
    .ihd-badge-muted { background: #f3f4f6; color: #6b7280; }
    .ihd-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    /* Rollback states */
    .ihd-state {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid transparent;
        margin-bottom: 14px;
    }
    .ihd-state-icon {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .ihd-state-title {
        font-weight: 700;
        font-size: 14px;
        margin-bottom: 2px;
    }
    .ihd-state--success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .ihd-state--success .ihd-state-icon { background: #d1fae5; color: #059669; }
    .ihd-state--success .ihd-meta { color: #047857; }
    .ihd-state--danger { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .ihd-state--danger .ihd-state-icon { background: #fee2e2; color: #dc2626; }
    .ihd-state--danger .ihd-meta { color: #b91c1c; }
    .ihd-state--muted { background: #f8f9fb; border-color: #e6e9f0; color: #4b5563; }
    .ihd-state--muted .ihd-state-icon { background: #eef1f5; color: #6b7280; }

    .ihd-rollback-copy {
        color: #6c757d;
        font-size: 13.5px;
        margin-bottom: 12px;
    }
    .ihd-effects {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 14px;
    }
    .ihd-effect {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 12.5px;
        line-height: 1.45;
        padding: 8px 10px;
        border-radius: 8px;
    }
    .ihd-effect i {
        margin-top: 2px;
        flex-shrink: 0;
    }
    .ihd-effect--info { background: #eff6ff; color: #1d4ed8; }
    .ihd-effect--danger { background: #fef2f2; color: #b91c1c; }

    .ihd-counts-preview {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 14px;
    }
    .ihd-count-box {
        background: #f8f9fb;
        border: 1px solid #eef0f4;
        border-radius: 10px;
        padding: 10px;
        text-align: center;
    }
    .ihd-count-box span {
        display: block;
        font-size: 18px;
        font-weight: 800;
        color: #1e2432;
        line-height: 1.2;
    }
    .ihd-count-box small {
        display: block;
        font-size: 11.5px;
        color: #6c757d;
        line-height: 1.25;
    }
    .ihd-count-box.is-danger span {
        color: #dc2626;
    }

    .ihd-report-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .ihd-report-item {
        background: #f8f9fb;
        border: 1px solid #eef0f4;
        border-radius: 10px;
        padding: 10px 6px;
        text-align: center;
    }
    .ihd-report-item span {
        display: block;
        font-size: 18px;
        font-weight: 800;
        color: #1e2432;
        line-height: 1.2;
    }
    .ihd-report-item small {
        display: block;
        font-size: 11px;
        color: #6c757d;
        line-height: 1.25;
    }

    /* Conflicts */
    .ihd-conflict-alert {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 12px;
        padding: 14px 16px;
        color: #991b1b;
    }
    .ihd-conflict-header {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 700;
        margin-bottom: 10px;
    }
    .ihd-conflict-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .ihd-conflict-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #fff;
        border: 1px solid #fecaca;
        border-radius: 10px;
        padding: 10px 12px;
    }
    .ihd-conflict-item-icon {
        color: #dc2626;
        margin-top: 2px;
    }
    .ihd-conflict-title {
        font-weight: 600;
        color: #1e2432;
        font-size: 13.5px;
    }
    .ihd-conflict-reason {
        color: #b91c1c;
        font-size: 12.5px;
    }
    .ihd-conflict-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 12px;
        font-weight: 600;
        margin-top: 4px;
    }

    /* Changes table */
    .ihd-table {
        margin: 0;
    }
    .ihd-table thead th {
        background: #fafbfd;
        font-size: 11.5px;
    }
    .ihd-row-num {
        color: #6c757d;
        font-size: 12.5px;
        font-weight: 600;
    }
    .ihd-product-title {
        font-weight: 600;
        color: #1e2432;
    }
    .ihd-product-title a {
        color: #1e2432;
    }
    .ihd-product-title a:hover {
        color: var(--color-primary);
    }
    .ihd-diff-list {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        max-width: 460px;
    }
    .ihd-diff-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f8f9fb;
        border: 1px solid #eef0f4;
        border-radius: 8px;
        padding: 3px 8px;
        font-size: 12px;
        color: #4b5563;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ihd-diff-chip strong {
        color: #1e2432;
        font-weight: 600;
    }
    .ihd-diff-old {
        color: #b91c1c;
        text-decoration: line-through;
        opacity: .8;
    }
    .ihd-diff-new {
        color: #047857;
        font-weight: 600;
    }
    .ihd-diff-more {
        display: inline-flex;
        align-items: center;
        padding: 3px 7px;
        border-radius: 8px;
        background: var(--color-primary-light);
        color: var(--color-primary-dark);
        font-size: 11.5px;
        font-weight: 700;
    }
    .ihd-toggle i {
        transition: transform .15s ease;
    }
    .ihd-toggle.is-open i {
        transform: rotate(180deg);
    }

    .ihd-details-row td {
        background: #fafbfd;
        padding-top: 0;
    }
    .ihd-details-panel {
        display: flex;
        flex-direction: column;
        gap: 14px;
        padding-top: 8px;
    }
    .ihd-details-title {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: #4b5563;
        margin: 0 0 6px;
    }
    .ihd-mini-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .ihd-mini-table th,
    .ihd-mini-table td {
        text-align: start;
        padding: 6px 10px;
        border-bottom: 1px solid #eef0f4;
        vertical-align: top;
        word-break: break-word;
    }
    .ihd-mini-table th {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #6c757d;
        font-weight: 700;
    }
    .ihd-mini-table tr:last-child td {
        border-bottom: none;
    }
    .ihd-mini-table .ihd-val-old {
        color: #b91c1c;
    }
    .ihd-mini-table .ihd-val-new {
        color: #047857;
    }
    .ihd-related-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .ihd-related-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        border: 1px solid #e6e9f0;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 12.5px;
    }
    .ihd-related-label {
        color: #6c757d;
    }
    .ihd-related-values {
        font-weight: 700;
        color: #1e2432;
    }

    /* Issue rows */
    .ihd-empty-inline {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #6c757d;
        font-size: 13.5px;
    }
    .ihd-empty-inline i {
        color: #10b981;
        font-size: 16px;
    }
    .ihd-warning-line {
        display: flex;
        align-items: flex-start;
        gap: 6px;
        color: #b45309;
        font-size: 12.5px;
        margin-top: 3px;
    }

    /* Confirmation modal */
    .ihd-modal-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #fef2f2;
        color: #dc2626;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin-bottom: 10px;
    }
</style>
@endsection

@section('content')
    @php
        $statusMeta = [
            'pending'   => ['label' => trans('admin.Queued'), 'class' => 'ihd-badge-warning'],
            'running'   => ['label' => trans('admin.Running'), 'class' => 'ihd-badge-info'],
            'completed' => ['label' => trans('admin.Completed'), 'class' => 'ihd-badge-success'],
            'failed'    => ['label' => trans('admin.Failed'), 'class' => 'ihd-badge-danger'],
        ];
        $importStatus = $statusMeta[$import->status] ?? ['label' => $import->status, 'class' => 'ihd-badge-muted'];

        $itemStatusMeta = [
            'failed'     => ['label' => trans('admin.Failed'), 'class' => 'ihd-badge-danger'],
            'created'    => ['label' => trans('admin.Created'), 'class' => 'ihd-badge-success'],
            'updated'    => ['label' => trans('admin.Updated'), 'class' => 'ihd-badge-info'],
            'pending'    => ['label' => trans('admin.Queued'), 'class' => 'ihd-badge-muted'],
            'processing' => ['label' => trans('admin.Running'), 'class' => 'ihd-badge-info'],
        ];

        $isExternal = $import->mode === 'external';
        $isRolledBack = $import->isRolledBack();
        $isCompleted = $import->status === \App\Models\ProductImport::STATUS_COMPLETED;
        $hasSnapshot = (int) $import->changes_count > 0;
        $sessionConflicts = (array) session('rollback_conflicts', []);
        $preflightBlocked = $preflight && !$preflight['ok'];
        $canConfirmRollback = $hasRollbackPermission && $isCompleted && !$isRolledBack && $hasSnapshot && !$preflightBlocked;

        $formatValue = function ($value) {
            if ($value === null || $value === '') {
                return '—';
            }

            if (is_bool($value)) {
                return $value ? '1' : '0';
            }

            return \Illuminate\Support\Str::limit((string) $value, 160);
        };
    @endphp

    <div class="content-header">
        <div class="ihd-topbar">
            <div>
                <h1 class="m-0">{{ trans('admin.Import details') }} #{{ $import->id }}</h1>
                <div class="ihd-topbar-meta">
                    <span class="ihd-topbar-file">
                        <i class="fas {{ $isExternal ? 'fa-cloud-arrow-down' : 'fa-file-excel' }}"></i>
                        {{ $import->file_name ?: '-' }}
                    </span>
                    <span class="ihd-badge ihd-badge-muted">
                        {{ $isExternal ? trans('admin.External') : trans('admin.Standard') }}
                    </span>
                    <span class="ihd-badge {{ $importStatus['class'] }}">
                        <span class="ihd-dot"></span> {{ $importStatus['label'] }}
                    </span>
                    @if ($isRolledBack)
                        <span class="ihd-badge ihd-badge-info">
                            <i class="fas fa-rotate-left"></i> {{ trans('admin.Rolled back') }}
                        </span>
                    @endif
                </div>
            </div>
            <a href="{{ route('dashboard.products.import.history.index') }}" class="btn btn-default btn-sm ihd-back">
                <i class="fas fa-arrow-left"></i> {{ trans('admin.Back') }}
            </a>
        </div>
    </div>

    <section class="content">
        <div class="ihd-page">
            {{-- Rollback conflicts returned after a failed rollback attempt --}}
            @if (count($sessionConflicts))
                <div class="ihd-conflict-alert">
                    <div class="ihd-conflict-header">
                        <i class="fas fa-triangle-exclamation"></i> {{ trans('admin.Rollback conflicts') }}
                    </div>
                    <ul class="ihd-conflict-list">
                        @foreach ($sessionConflicts as $conflict)
                            @php
                                $conflictProductId = (int) ($conflict['product_id'] ?? 0);
                                $conflictProductExists = in_array($conflictProductId, $existingProductIds, true);
                            @endphp
                            <li class="ihd-conflict-item">
                                <i class="fas fa-circle-exclamation ihd-conflict-item-icon"></i>
                                <div>
                                    <div class="ihd-conflict-title">
                                        {{ $conflict['title'] ?? '-' }}
                                        <span class="ihd-meta">#{{ $conflict['product_id'] ?? '-' }}</span>
                                    </div>
                                    <div class="ihd-conflict-reason">{{ $conflict['reason'] ?? '' }}</div>
                                    @if ($conflictProductId && $conflictProductExists)
                                        <a href="{{ route('dashboard.products.show', $conflictProductId) }}" class="ihd-conflict-link">
                                            <i class="fas fa-eye"></i> {{ trans('admin.View product') }}
                                        </a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Summary tiles --}}
            <div class="ihd-stats-row">
                <div class="ihd-stat ihd-stat--neutral">
                    <div class="ihd-stat-icon"><i class="fas fa-list-ol"></i></div>
                    <div>
                        <div class="ihd-stat-label">{{ trans('admin.Total') }}</div>
                        <div class="ihd-stat-value">{{ $import->total_rows }}</div>
                    </div>
                </div>
                <div class="ihd-stat ihd-stat--success">
                    <div class="ihd-stat-icon"><i class="fas fa-plus"></i></div>
                    <div>
                        <div class="ihd-stat-label">{{ trans('admin.Created') }}</div>
                        <div class="ihd-stat-value">{{ $import->created_count }}</div>
                    </div>
                </div>
                <div class="ihd-stat ihd-stat--info">
                    <div class="ihd-stat-icon"><i class="fas fa-pen"></i></div>
                    <div>
                        <div class="ihd-stat-label">{{ trans('admin.Updated') }}</div>
                        <div class="ihd-stat-value">{{ $import->updated_count }}</div>
                    </div>
                </div>
                <div class="ihd-stat ihd-stat--danger">
                    <div class="ihd-stat-icon"><i class="fas fa-xmark"></i></div>
                    <div>
                        <div class="ihd-stat-label">{{ trans('admin.Failed') }}</div>
                        <div class="ihd-stat-value">{{ $import->failed_count }}</div>
                    </div>
                </div>
                <div class="ihd-stat ihd-stat--warning">
                    <div class="ihd-stat-icon"><i class="fas fa-triangle-exclamation"></i></div>
                    <div>
                        <div class="ihd-stat-label">{{ trans('admin.Warnings') }}</div>
                        <div class="ihd-stat-value">{{ $import->warning_count }}</div>
                    </div>
                </div>
            </div>

            {{-- Details + rollback panel --}}
            <div class="ihd-main-grid">
                <div class="card ihd-card">
                    <div class="card-header">
                        <div class="ihd-card-title">
                            <i class="fas fa-circle-info"></i> {{ trans('admin.Import details') }}
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="ihd-detail-grid">
                            <div>
                                <span class="ihd-detail-label">{{ trans('admin.File') }}</span>
                                <span class="ihd-detail-value">{{ $import->file_name ?: '-' }}</span>
                            </div>
                            <div>
                                <span class="ihd-detail-label">{{ trans('admin.Mode') }}</span>
                                <span class="ihd-detail-value">
                                    {{ $isExternal ? trans('admin.External') : trans('admin.Standard') }}
                                </span>
                            </div>
                            <div>
                                <span class="ihd-detail-label">{{ trans('admin.Vendor') }}</span>
                                <span class="ihd-detail-value">{{ $import->vendor->name ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="ihd-detail-label">{{ trans('admin.User') }}</span>
                                <span class="ihd-detail-value">{{ $import->user->name ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="ihd-detail-label">{{ trans('admin.Started at') }}</span>
                                <span class="ihd-detail-value">{{ $import->started_at?->format('Y-m-d H:i') ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="ihd-detail-label">{{ trans('admin.Finished at') }}</span>
                                <span class="ihd-detail-value">{{ $import->finished_at?->format('Y-m-d H:i') ?? '-' }}</span>
                            </div>
                            @if ($isRolledBack)
                                <div>
                                    <span class="ihd-detail-label">{{ trans('admin.Rolled back at') }}</span>
                                    <span class="ihd-detail-value">{{ $import->rolled_back_at?->format('Y-m-d H:i') ?? '-' }}</span>
                                </div>
                                <div>
                                    <span class="ihd-detail-label">{{ trans('admin.User') }}</span>
                                    <span class="ihd-detail-value">{{ $import->rolledBackBy->name ?? '-' }}</span>
                                </div>
                            @endif
                        </div>
                        @if ($import->error_message)
                            <div class="alert alert-danger" style="margin-top: 16px; margin-bottom: 0;">
                                <i class="fas fa-circle-exclamation"></i> {{ $import->error_message }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card ihd-card">
                    <div class="card-header">
                        <div class="ihd-card-title">
                            <i class="fas fa-rotate-left"></i> {{ trans('admin.Rollback') }}
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($isRolledBack)
                            <div class="ihd-state ihd-state--success">
                                <div class="ihd-state-icon"><i class="fas fa-circle-check"></i></div>
                                <div>
                                    <div class="ihd-state-title">{{ trans('admin.This import has already been rolled back') }}</div>
                                    <div class="ihd-meta">
                                        {{ $import->rolled_back_at?->format('Y-m-d H:i') }}
                                        @if ($import->rolledBackBy) &middot; {{ $import->rolledBackBy->name }} @endif
                                    </div>
                                </div>
                            </div>
                            @if (is_array($import->rollback_report))
                                <div class="ihd-meta" style="margin-bottom: 8px; font-weight: 600;">
                                    {{ trans('admin.Rollback report') }}
                                </div>
                                <div class="ihd-report-grid">
                                    <div class="ihd-report-item">
                                        <span>{{ $import->rollback_report['updated_restored'] ?? 0 }}</span>
                                        <small>{{ trans('admin.Restored products') }}</small>
                                    </div>
                                    <div class="ihd-report-item">
                                        <span>{{ $import->rollback_report['created_deleted'] ?? 0 }}</span>
                                        <small>{{ trans('admin.Deleted products') }}</small>
                                    </div>
                                    <div class="ihd-report-item">
                                        <span>{{ $import->rollback_report['skipped'] ?? 0 }}</span>
                                        <small>{{ trans('admin.Skipped products') }}</small>
                                    </div>
                                </div>
                            @endif
                        @elseif (!$hasRollbackPermission)
                            <div class="ihd-state ihd-state--muted" style="margin-bottom: 0;">
                                <div class="ihd-state-icon"><i class="fas fa-lock"></i></div>
                                <div>
                                    <div class="ihd-state-title">{{ trans('admin.Rollback not available') }}</div>
                                    <div class="ihd-meta">{{ trans('admin.You do not have permission to roll back imports') }}</div>
                                </div>
                            </div>
                        @elseif (!$isCompleted)
                            <div class="ihd-state ihd-state--muted" style="margin-bottom: 0;">
                                <div class="ihd-state-icon"><i class="fas fa-hourglass-half"></i></div>
                                <div>
                                    <div class="ihd-state-title">{{ trans('admin.Rollback not available') }}</div>
                                    <div class="ihd-meta">{{ trans('admin.Only completed imports can be rolled back') }}</div>
                                </div>
                            </div>
                        @elseif (!$hasSnapshot)
                            <div class="ihd-state ihd-state--muted" style="margin-bottom: 0;">
                                <div class="ihd-state-icon"><i class="fas fa-box-archive"></i></div>
                                <div>
                                    <div class="ihd-state-title">{{ trans('admin.No snapshot') }}</div>
                                    <div class="ihd-meta">{{ trans('admin.This import was created before snapshot tracking was enabled, so it cannot be rolled back.') }}</div>
                                </div>
                            </div>
                        @elseif ($preflightBlocked)
                            <div class="ihd-state ihd-state--danger">
                                <div class="ihd-state-icon"><i class="fas fa-ban"></i></div>
                                <div>
                                    <div class="ihd-state-title">{{ trans('admin.Rollback blocked') }}</div>
                                    <div class="ihd-meta">{{ $preflight['message'] }}</div>
                                </div>
                            </div>
                            <ul class="ihd-conflict-list" style="margin-bottom: 14px;">
                                @foreach ($preflight['conflicts'] as $conflict)
                                    @php
                                        $conflictProductId = (int) ($conflict['product_id'] ?? 0);
                                        $conflictProductExists = in_array($conflictProductId, $existingProductIds, true);
                                    @endphp
                                    <li class="ihd-conflict-item">
                                        <i class="fas fa-circle-exclamation ihd-conflict-item-icon"></i>
                                        <div>
                                            <div class="ihd-conflict-title">
                                                {{ $conflict['title'] ?? '-' }}
                                                <span class="ihd-meta">#{{ $conflict['product_id'] ?? '-' }}</span>
                                            </div>
                                            <div class="ihd-conflict-reason">{{ $conflict['reason'] ?? '' }}</div>
                                            @if ($conflictProductId && $conflictProductExists)
                                                <a href="{{ route('dashboard.products.show', $conflictProductId) }}" class="ihd-conflict-link">
                                                    <i class="fas fa-eye"></i> {{ trans('admin.View product') }}
                                                </a>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn btn-danger btn-block" disabled>
                                <i class="fas fa-lock"></i> {{ trans('admin.Rollback import') }}
                            </button>
                        @else
                            <p class="ihd-rollback-copy">{{ trans('admin.Rollback notice') }}</p>
                            <div class="ihd-counts-preview">
                                <div class="ihd-count-box">
                                    <span>{{ $rollbackCounts['updated'] }}</span>
                                    <small>{{ trans('admin.Products to restore') }}</small>
                                </div>
                                <div class="ihd-count-box is-danger">
                                    <span>{{ $rollbackCounts['created'] }}</span>
                                    <small>{{ trans('admin.Products to delete') }}</small>
                                </div>
                            </div>
                            <div class="ihd-effects">
                                <div class="ihd-effect ihd-effect--info">
                                    <i class="fas fa-rotate-left"></i>
                                    <span>{{ trans('admin.Updated products will be restored to their previous state') }}</span>
                                </div>
                                <div class="ihd-effect ihd-effect--danger">
                                    <i class="fas fa-trash-can"></i>
                                    <span>{{ trans('admin.Created products will be permanently deleted') }}</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-danger btn-block" data-toggle="modal" data-target="#rollbackConfirmModal">
                                <i class="fas fa-rotate-left"></i> {{ trans('admin.Rollback import') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Changes --}}
            <div class="card ihd-card">
                <div class="card-header">
                    <div class="ihd-card-title">
                        <i class="fas fa-code-compare"></i> {{ trans('admin.Changes') }}
                        <span class="ihd-count-pill">{{ $import->changes_count }}</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover ihd-table">
                        <thead>
                            <tr>
                                <th>{{ trans('admin.Row') }}</th>
                                <th>{{ trans('admin.Action') }}</th>
                                <th>{{ trans('admin.Product') }}</th>
                                <th>{{ trans('admin.Changes') }}</th>
                                <th>{{ trans('admin.Rolled back at') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($changes as $change)
                                @php
                                    $diffs = $change->changedFields();
                                    $isCreated = $change->action === 'created';
                                    $related = $change->relatedSummary();
                                    $relatedChanged = collect($related)->contains('changed', true);
                                    $changeTitle = $change->afterTitle();
                                    $sku = $change->after['product']['sku'] ?? ($change->before['product']['sku'] ?? null);
                                    $productExists = in_array((int) $change->product_id, $existingProductIds, true);
                                @endphp
                                <tr>
                                    <td class="ihd-row-num">{{ $change->row_number }}</td>
                                    <td>
                                        <span class="ihd-badge {{ $isCreated ? 'ihd-badge-success' : 'ihd-badge-info' }}">
                                            {{ $isCreated ? trans('admin.Created') : trans('admin.Updated') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="ihd-product-title">
                                            @if ($productExists)
                                                <a href="{{ route('dashboard.products.show', $change->product_id) }}">
                                                    {{ $changeTitle ?: '#' . $change->product_id }}
                                                </a>
                                            @else
                                                {{ $changeTitle ?: '#' . $change->product_id }}
                                            @endif
                                        </div>
                                        <div class="ihd-meta">
                                            #{{ $change->product_id }}
                                            @if ($sku) &middot; {{ trans('admin.SKU') }}: {{ $sku }} @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if (count($diffs))
                                            <div class="ihd-diff-list">
                                                @foreach (array_slice($diffs, 0, 3) as $diff)
                                                    <span class="ihd-diff-chip"
                                                          title="{{ trans('admin.' . $diff['label']) }}: {{ $formatValue($diff['before']) }} &rarr; {{ $formatValue($diff['after']) }}">
                                                        <strong>
                                                            {{ trans('admin.' . $diff['label']) }}@if ($diff['locale']) ({{ $diff['locale'] }})@endif:
                                                        </strong>
                                                        @if (!$isCreated && $diff['before'] !== null && $diff['before'] !== '')
                                                            <span class="ihd-diff-old">{{ $formatValue($diff['before']) }}</span>
                                                            <i class="fas fa-arrow-right ihd-arrow" style="font-size: 10px;"></i>
                                                        @endif
                                                        <span class="ihd-diff-new">{{ $formatValue($diff['after']) }}</span>
                                                    </span>
                                                @endforeach
                                                @if (count($diffs) > 3)
                                                    <span class="ihd-diff-more">+{{ count($diffs) - 3 }}</span>
                                                @endif
                                            </div>
                                        @elseif ($relatedChanged)
                                            <span class="ihd-meta">{{ trans('admin.Related data') }}</span>
                                        @else
                                            <span class="ihd-meta">&mdash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($change->rolled_back_at)
                                            <span class="ihd-badge ihd-badge-info">
                                                <i class="fas fa-rotate-left"></i>
                                                {{ $change->rolled_back_at->format('Y-m-d H:i') }}
                                            </span>
                                        @else
                                            <span class="ihd-meta">&mdash;</span>
                                        @endif
                                    </td>
                                    <td style="width: 48px;">
                                        <button type="button" class="btn btn-sm btn-default ihd-toggle"
                                                data-target="#change-details-{{ $change->id }}"
                                                aria-expanded="false"
                                                title="{{ trans('admin.Details') }}">
                                            <i class="fas fa-chevron-down"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr class="ihd-details-row" id="change-details-{{ $change->id }}" style="display: none;">
                                    <td colspan="6">
                                        <div class="ihd-details-panel">
                                            <div>
                                                <h6 class="ihd-details-title">
                                                    <i class="fas fa-code-compare"></i> {{ trans('admin.Changed fields') }}
                                                </h6>
                                                @if (count($diffs))
                                                    <div class="table-responsive">
                                                        <table class="ihd-mini-table">
                                                            <thead>
                                                                <tr>
                                                                    <th style="width: 180px;">{{ trans('admin.Field') }}</th>
                                                                    <th>{{ trans('admin.Before') }}</th>
                                                                    <th>{{ trans('admin.After') }}</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($diffs as $diff)
                                                                    <tr>
                                                                        <td>
                                                                            <strong>{{ trans('admin.' . $diff['label']) }}</strong>
                                                                            @if ($diff['locale'])
                                                                                <span class="ihd-meta">({{ $diff['locale'] }})</span>
                                                                            @endif
                                                                        </td>
                                                                        <td class="ihd-val-old">{{ $formatValue($diff['before']) }}</td>
                                                                        <td class="ihd-val-new">{{ $formatValue($diff['after']) }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <div class="ihd-meta">{{ trans('admin.No field changes') }}</div>
                                                @endif
                                            </div>

                                            @if ($relatedChanged)
                                                <div>
                                                    <h6 class="ihd-details-title">
                                                        <i class="fas fa-layer-group"></i> {{ trans('admin.Related data') }}
                                                    </h6>
                                                    <div class="ihd-related-grid">
                                                        @foreach ($related as $item)
                                                            @if ($item['changed'])
                                                                <div class="ihd-related-item">
                                                                    <span class="ihd-related-label">{{ trans('admin.' . $item['label']) }}:</span>
                                                                    @if (!$isCreated)
                                                                        <span>{{ $item['before'] }}</span>
                                                                        <i class="fas fa-arrow-right ihd-arrow" style="font-size: 10px;"></i>
                                                                    @endif
                                                                    <span class="ihd-related-values">{{ $item['after'] }}</span>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted" style="padding: 28px 16px;">
                                        <i class="fas fa-box-archive" style="font-size: 20px; display: block; margin-bottom: 6px;"></i>
                                        {{ trans('admin.No changes recorded') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($changes->hasPages())
                    <div class="card-footer d-flex justify-content-center">
                        {{ $changes->links() }}
                    </div>
                @endif
            </div>

            {{-- Problem rows --}}
            <div class="card ihd-card">
                <div class="card-header">
                    <div class="ihd-card-title">
                        <i class="fas fa-triangle-exclamation"></i> {{ trans('admin.Problem rows') }}
                        <span class="ihd-count-pill">{{ $issueItems->count() }}</span>
                    </div>
                </div>
                @if ($issueItems->count())
                    <div class="table-responsive">
                        <table class="table ihd-table">
                            <thead>
                                <tr>
                                    <th>{{ trans('admin.Row') }}</th>
                                    <th>{{ trans('admin.Title') }}</th>
                                    <th>{{ trans('admin.Status') }}</th>
                                    <th>{{ trans('admin.Message') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($issueItems as $item)
                                    @php
                                        $itemStatus = $itemStatusMeta[$item->status] ?? ['label' => $item->status, 'class' => 'ihd-badge-muted'];
                                    @endphp
                                    <tr>
                                        <td class="ihd-row-num">{{ $item->row_number }}</td>
                                        <td>{{ $item->title ?: '-' }}</td>
                                        <td>
                                            <span class="ihd-badge {{ $itemStatus['class'] }}">{{ $itemStatus['label'] }}</span>
                                        </td>
                                        <td>
                                            @if ($item->message)
                                                <div>{{ $item->message }}</div>
                                            @endif
                                            @foreach ((array) ($item->warnings ?? []) as $warning)
                                                <div class="ihd-warning-line">
                                                    <i class="fas fa-triangle-exclamation" style="margin-top: 3px;"></i>
                                                    <span>{{ $warning['message'] ?? '' }}</span>
                                                </div>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="card-body">
                        <div class="ihd-empty-inline">
                            <i class="fas fa-circle-check"></i>
                            <span>{{ trans('admin.No problem rows') }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Rollback confirmation modal --}}
    @if ($canConfirmRollback)
        <div class="modal" id="rollbackConfirmModal" tabindex="-1" role="dialog" aria-labelledby="rollbackConfirmTitle" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <form method="post" action="{{ route('dashboard.products.import.history.rollback', $import->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="rollbackConfirmTitle">{{ trans('admin.Rollback import') }}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('admin.Close') }}">&times;</button>
                        </div>
                        <div class="modal-body">
                            <div class="ihd-modal-icon"><i class="fas fa-rotate-left"></i></div>
                            <p class="mb-2">{{ trans('admin.Rollback notice') }}</p>
                            <div class="ihd-counts-preview" style="margin-bottom: 0;">
                                <div class="ihd-count-box">
                                    <span>{{ $rollbackCounts['updated'] }}</span>
                                    <small>{{ trans('admin.Products to restore') }}</small>
                                </div>
                                <div class="ihd-count-box is-danger">
                                    <span>{{ $rollbackCounts['created'] }}</span>
                                    <small>{{ trans('admin.Products to delete') }}</small>
                                </div>
                            </div>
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
    @endif
@endsection

@section('script')
<script>
    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('.ihd-toggle');
        if (!toggle) {
            return;
        }

        var target = toggle.getAttribute('data-target');
        var row = target ? document.querySelector(target) : null;

        if (!row) {
            return;
        }

        var isOpen = row.style.display !== 'none';
        row.style.display = isOpen ? 'none' : '';
        toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        toggle.classList.toggle('is-open', !isOpen);
    });
</script>
@endsection
