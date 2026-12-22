@extends('layouts.admin')

@section('title', trans('admin.Import details'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Import details') }} #{{ $import->id }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.products.import.history.index') }}">{{ trans('admin.Import History') }}</a></li>
                    <li class="breadcrumb-item active">#{{ $import->id }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        @if (session('rollback_conflicts') && count(session('rollback_conflicts')))
            <div class="alert alert-danger">
                <h5><i class="fas fa-triangle-exclamation"></i> {{ trans('admin.Rollback conflicts') }}</h5>
                <ul class="mb-0">
                    @foreach (session('rollback_conflicts') as $conflict)
                        <li>
                            #{{ $conflict['product_id'] ?? '-' }}
                            @if (!empty($conflict['title'])) - {{ $conflict['title'] }} @endif
                            : {{ $conflict['reason'] ?? '' }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($preflight && !$preflight['ok'])
            <div class="alert alert-warning">
                <h5><i class="fas fa-triangle-exclamation"></i> {{ trans('admin.Rollback conflicts') }}</h5>
                <p class="mb-2">{{ $preflight['message'] }}</p>
                @if (count($preflight['conflicts']))
                    <ul class="mb-0">
                        @foreach ($preflight['conflicts'] as $conflict)
                            <li>
                                #{{ $conflict['product_id'] ?? '-' }}
                                @if (!empty($conflict['title'])) - {{ $conflict['title'] }} @endif
                                : {{ $conflict['reason'] ?? '' }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Import details') }}</h3>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-bordered mb-0">
                            <tbody>
                                <tr>
                                    <th style="width: 180px;">{{ trans('admin.File') }}</th>
                                    <td>{{ $import->file_name ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Vendor') }}</th>
                                    <td>{{ $import->vendor->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.User') }}</th>
                                    <td>{{ $import->user->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Mode') }}</th>
                                    <td>{{ $import->mode === 'external' ? trans('admin.External') : trans('admin.Standard') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Status') }}</th>
                                    <td>
                                        @php
                                            $statusLabels = [
                                                'pending'   => trans('admin.Queued'),
                                                'running'   => trans('admin.Running'),
                                                'completed' => trans('admin.Completed'),
                                                'failed'    => trans('admin.Failed'),
                                            ];
                                        @endphp
                                        <span class="badge badge-{{ $import->status === 'completed' ? 'success' : ($import->status === 'failed' ? 'danger' : 'info') }}">
                                            {{ $statusLabels[$import->status] ?? $import->status }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Total') }}</th>
                                    <td>{{ $import->total_rows }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Created') }}</th>
                                    <td>{{ $import->created_count }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Updated') }}</th>
                                    <td>{{ $import->updated_count }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Failed') }}</th>
                                    <td>{{ $import->failed_count }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Warnings') }}</th>
                                    <td>{{ $import->warning_count }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Started at') }}</th>
                                    <td>{{ $import->started_at ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Finished at') }}</th>
                                    <td>{{ $import->finished_at ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>{{ trans('admin.Rollback status') }}</th>
                                    <td>
                                        @if ($import->isRolledBack())
                                            <span class="badge badge-info">{{ trans('admin.Rolled back') }}</span>
                                            <small class="text-muted">
                                                {{ $import->rolled_back_at }}
                                                @if ($import->rolledBackBy) - {{ $import->rolledBackBy->name }} @endif
                                            </small>
                                        @else
                                            <span class="badge badge-secondary">{{ trans('admin.Not rolled back') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @if ($import->isRolledBack() && is_array($import->rollback_report))
                                    <tr>
                                        <th>{{ trans('admin.Rollback report') }}</th>
                                        <td>
                                            {{ trans('admin.Restored products') }}: {{ $import->rollback_report['updated_restored'] ?? 0 }} ,
                                            {{ trans('admin.Deleted products') }}: {{ $import->rollback_report['created_deleted'] ?? 0 }} ,
                                            {{ trans('admin.Skipped products') }}: {{ $import->rollback_report['skipped'] ?? 0 }}
                                        </td>
                                    </tr>
                                @endif
                                @if ($import->error_message)
                                    <tr>
                                        <th>{{ trans('admin.Message') }}</th>
                                        <td class="text-danger">{{ $import->error_message }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">
                        <a href="{{ route('dashboard.products.import.history.index') }}" class="btn btn-default">
                            <i class="fas fa-arrow-left"></i> {{ trans('admin.Back') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Rollback') }}</h3>
                    </div>
                    <div class="card-body">
                        @if ($import->isRolledBack())
                            <p class="mb-0 text-muted">{{ trans('admin.This import has already been rolled back') }}</p>
                        @elseif ($canRollback)
                            @if ($preflight && !$preflight['ok'])
                                <p class="text-danger mb-2">{{ $preflight['message'] }}</p>
                                <button type="button" class="btn btn-danger btn-block" disabled>
                                    <i class="fas fa-rotate-left"></i> {{ trans('admin.Rollback import') }}
                                </button>
                            @else
                                <p class="text-muted">{{ trans('admin.Rollback confirmation') }}</p>
                                <form method="post" action="{{ route('dashboard.products.import.history.rollback', $import->id) }}" onsubmit="return confirm(@json(trans('admin.Rollback confirmation')));">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-block">
                                        <i class="fas fa-rotate-left"></i> {{ trans('admin.Rollback import') }}
                                    </button>
                                </form>
                                <ul class="mt-3 mb-0 pl-3 small text-muted">
                                    <li>{{ trans('admin.Updated products will be restored to their previous state') }}</li>
                                    <li>{{ trans('admin.Created products will be permanently deleted') }}</li>
                                </ul>
                            @endif
                        @else
                            <p class="mb-0 text-muted">{{ trans('admin.Only completed imports can be rolled back') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ trans('admin.Changes') }}</h3>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped table-sm">
                    <thead>
                        <tr>
                            <th>{{ trans('admin.Row') }}</th>
                            <th>{{ trans('admin.Action') }}</th>
                            <th>{{ trans('admin.Product') }}</th>
                            <th>{{ trans('admin.Before') }}</th>
                            <th>{{ trans('admin.After') }}</th>
                            <th>{{ trans('admin.Rolled back at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($changes as $change)
                            <tr>
                                <td>{{ $change->row_number }}</td>
                                <td>
                                    <span class="badge badge-{{ $change->action === 'created' ? 'success' : 'info' }}">
                                        {{ $change->action === 'created' ? trans('admin.Created') : trans('admin.Updated') }}
                                    </span>
                                </td>
                                <td>#{{ $change->product_id }}</td>
                                <td>{{ $change->before['product']['title'] ?? '-' }}</td>
                                <td>{{ $change->after['product']['title'] ?? '-' }}</td>
                                <td>{{ $change->rolled_back_at ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">{{ trans('admin.No changes recorded') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                {{ $changes->links() }}
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ trans('admin.Problem rows') }}</h3>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped table-sm">
                    <thead>
                        <tr>
                            <th>{{ trans('admin.Row') }}</th>
                            <th>{{ trans('admin.Title') }}</th>
                            <th>{{ trans('admin.Status') }}</th>
                            <th>{{ trans('admin.Message') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($issueItems as $item)
                            <tr>
                                <td>{{ $item->row_number }}</td>
                                <td>{{ $item->title }}</td>
                                <td>
                                    <span class="badge badge-{{ $item->status === 'failed' ? 'danger' : 'info' }}">{{ $item->status }}</span>
                                </td>
                                <td>
                                    @if ($item->message)
                                        <div>{{ $item->message }}</div>
                                    @endif
                                    @foreach ((array) ($item->warnings ?? []) as $warning)
                                        <div class="text-warning">{{ $warning['message'] ?? '' }}</div>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">{{ trans('admin.No problem rows') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
