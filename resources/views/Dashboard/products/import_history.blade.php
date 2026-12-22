@extends('layouts.admin')

@section('title', trans('admin.Import History'))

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
        <div class="card">
            <div class="card-header">
                <a href="{{ route('dashboard.products.import') }}" class="btn btn-success btn-sm">
                    <i class="fas fa-file-import"></i> {{ trans('admin.Import Products') }}
                </a>
            </div>
            <div class="card-body">
                <form method="get" action="{{ route('dashboard.products.import.history.index') }}" class="mb-3">
                    <div class="row">
                        @if ($vendors->count())
                            <div class="col-md-3 mb-2">
                                <label>{{ trans('admin.Vendor') }}</label>
                                <select name="vendor_id" class="form-control">
                                    <option value="">{{ trans('admin.All') }}</option>
                                    @foreach ($vendors as $vendor)
                                        <option value="{{ $vendor->id }}" @if ((string) request('vendor_id') === (string) $vendor->id) selected @endif>{{ $vendor->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if ($users->count())
                            <div class="col-md-3 mb-2">
                                <label>{{ trans('admin.User') }}</label>
                                <select name="user_id" class="form-control">
                                    <option value="">{{ trans('admin.All') }}</option>
                                    @foreach ($users as $userItem)
                                        <option value="{{ $userItem->id }}" @if ((string) request('user_id') === (string) $userItem->id) selected @endif>{{ $userItem->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-2 mb-2">
                            <label>{{ trans('admin.Mode') }}</label>
                            <select name="mode" class="form-control">
                                <option value="">{{ trans('admin.All') }}</option>
                                <option value="standard" @if (request('mode') === 'standard') selected @endif>{{ trans('admin.Standard') }}</option>
                                <option value="external" @if (request('mode') === 'external') selected @endif>{{ trans('admin.External') }}</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <label>{{ trans('admin.Status') }}</label>
                            <select name="status" class="form-control">
                                <option value="">{{ trans('admin.All') }}</option>
                                @foreach (['pending' => 'Queued', 'running' => 'Running', 'completed' => 'Completed', 'failed' => 'Failed'] as $status => $statusLabel)
                                    <option value="{{ $status }}" @if (request('status') === $status) selected @endif>{{ trans('admin.' . $statusLabel) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <label>{{ trans('admin.Rollback status') }}</label>
                            <select name="rollback_status" class="form-control">
                                <option value="">{{ trans('admin.All') }}</option>
                                <option value="none" @if (request('rollback_status') === 'none') selected @endif>{{ trans('admin.Not rolled back') }}</option>
                                <option value="rolled_back" @if (request('rollback_status') === 'rolled_back') selected @endif>{{ trans('admin.Rolled back') }}</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-2">
                            <label>{{ trans('admin.File') }}</label>
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ trans('admin.File') }}">
                        </div>

                        <div class="col-md-2 mb-2">
                            <label>{{ trans('admin.Date from') }}</label>
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
                        </div>

                        <div class="col-md-2 mb-2">
                            <label>{{ trans('admin.Date to') }}</label>
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
                        </div>

                        <div class="col-md-2 mb-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary mr-2">
                                <i class="fas fa-search"></i> {{ trans('admin.Search') }}
                            </button>
                            <a href="{{ route('dashboard.products.import.history.index') }}" class="btn btn-default">
                                {{ trans('admin.Reset') }}
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ trans('admin.File') }}</th>
                                <th>{{ trans('admin.Vendor') }}</th>
                                <th>{{ trans('admin.User') }}</th>
                                <th>{{ trans('admin.Mode') }}</th>
                                <th>{{ trans('admin.Status') }}</th>
                                <th>{{ trans('admin.Rollback status') }}</th>
                                <th>{{ trans('admin.Total') }}</th>
                                <th>{{ trans('admin.Created') }}</th>
                                <th>{{ trans('admin.Updated') }}</th>
                                <th>{{ trans('admin.Failed') }}</th>
                                <th>{{ trans('admin.Created at') }}</th>
                                <th>{{ trans('admin.Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($imports as $import)
                                <tr>
                                    <td>{{ $import->id }}</td>
                                    <td>{{ $import->file_name ?: '-' }}</td>
                                    <td>{{ $import->vendor->name ?? '-' }}</td>
                                    <td>{{ $import->user->name ?? '-' }}</td>
                                    <td>
                                        <span class="badge badge-{{ $import->mode === 'external' ? 'warning' : 'secondary' }}">
                                            {{ $import->mode === 'external' ? trans('admin.External') : trans('admin.Standard') }}
                                        </span>
                                    </td>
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
                                    <td>
                                        @if ($import->isRolledBack())
                                            <span class="badge badge-info">{{ trans('admin.Rolled back') }}</span>
                                        @else
                                            <span class="badge badge-secondary">{{ trans('admin.Not rolled back') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $import->total_rows }}</td>
                                    <td>{{ $import->created_count }}</td>
                                    <td>{{ $import->updated_count }}</td>
                                    <td>{{ $import->failed_count }}</td>
                                    <td>{{ $import->created_at }}</td>
                                    <td>
                                        <a href="{{ route('dashboard.products.import.history.show', $import->id) }}" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> {{ trans('admin.View') }}
                                        </a>

                                        @if (auth('user')->user()->has_permission('rollback-product-imports') && $import->canBeRolledBack() && $import->changes_count > 0)
                                            <form method="post" action="{{ route('dashboard.products.import.history.rollback', $import->id) }}" class="d-inline" onsubmit="return confirm(@json(trans('admin.Rollback confirmation')));">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-rotate-left"></i> {{ trans('admin.Rollback') }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13" class="text-center text-muted">{{ trans('admin.No import history found') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $imports->links() }}
            </div>
        </div>
    </section>
@endsection
