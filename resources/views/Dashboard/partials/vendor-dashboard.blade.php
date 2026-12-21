@php
    $vendor = $dashboard['vendor'];
    $stats = $dashboard['stats'];
    $attention = $dashboard['attention'];

    $attentionItems = [
        [
            'icon'  => 'fa-box-open',
            'label' => trans('admin.Out of stock'),
            'count' => $attention['out_of_stock'],
            'url'   => route('dashboard.products.index', ['quantity_max' => 0]),
        ],
        [
            'icon'  => 'fa-exclamation-triangle',
            'label' => trans('admin.Low stock'),
            'count' => $attention['low_stock'],
            'url'   => route('dashboard.products.index', ['quantity_min' => 1, 'quantity_max' => $dashboard['low_stock_threshold']]),
        ],
        [
            'icon'  => 'fa-image',
            'label' => trans('admin.Products missing images'),
            'count' => $attention['missing_images'],
            'url'   => route('dashboard.products.index', ['missing' => 'image']),
        ],
        [
            'icon'  => 'fa-language',
            'label' => trans('admin.Products missing Arabic translation'),
            'count' => $attention['missing_translations'],
            'url'   => route('dashboard.products.index', ['missing' => 'translation']),
        ],
        [
            'icon'  => 'fa-barcode',
            'label' => trans('admin.Products missing SKU'),
            'count' => $attention['missing_sku'],
            'url'   => route('dashboard.products.index', ['missing' => 'sku']),
        ],
        [
            'icon'  => 'fa-tag',
            'label' => trans('admin.Products with zero price'),
            'count' => $attention['zero_price'],
            'url'   => route('dashboard.products.index', ['missing' => 'price']),
        ],
    ];

    $missingFields = [];

    if ($dashboard['profile']['missing_logo']) {
        $missingFields[] = trans('admin.Logo');
    }

    if ($dashboard['profile']['missing_phone']) {
        $missingFields[] = trans('admin.Phone');
    }

    if ($dashboard['profile']['missing_description']) {
        $missingFields[] = trans('admin.Description');
    }

    $statusClasses = [
        'pending'   => 'badge-secondary',
        'running'   => 'badge-info',
        'completed' => 'badge-success',
        'failed'    => 'badge-danger',
    ];

    $statusLabels = [
        'pending'   => trans('admin.Queued'),
        'running'   => trans('admin.Running'),
        'completed' => trans('admin.Completed'),
        'failed'    => trans('admin.Failed'),
    ];
@endphp

<div class="row">
    <div class="col-lg-3 col-6">
        <a href="{{ route('dashboard.products.index') }}" class="small-box d-block text-decoration-none">
            <div class="icon-chip chip-info"><i class="fas fa-box"></i></div>
            <h3>{{ number_format($stats['total']) }}</h3>
            <p>{{ trans('admin.My products') }}</p>
        </a>
    </div>
    <div class="col-lg-3 col-6">
        <a href="{{ route('dashboard.products.index', ['status' => 1]) }}" class="small-box d-block text-decoration-none">
            <div class="icon-chip chip-success"><i class="fas fa-eye"></i></div>
            <h3>{{ number_format($stats['active']) }}</h3>
            <p>{{ trans('admin.Active products') }}</p>
        </a>
    </div>
    <div class="col-lg-3 col-6">
        <a href="{{ route('dashboard.products.index', ['status' => 0]) }}" class="small-box d-block text-decoration-none">
            <div class="icon-chip chip-warning"><i class="fas fa-eye-slash"></i></div>
            <h3>{{ number_format($stats['inactive']) }}</h3>
            <p>{{ trans('admin.Inactive products') }}</p>
        </a>
    </div>
    <div class="col-lg-3 col-6">
        <a href="{{ route('dashboard.products.index', ['quantity_max' => 0]) }}" class="small-box d-block text-decoration-none">
            <div class="icon-chip chip-danger"><i class="fas fa-box-open"></i></div>
            <h3>{{ number_format($stats['out_of_stock']) }}</h3>
            <p>{{ trans('admin.Out of stock') }}</p>
        </a>
    </div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><i class="fas fa-store mr-1"></i> {{ trans('admin.My store') }}</h3>
                @if (auth('user')->user()->has_permission('update-store'))
                    <a href="{{ route('dashboard.store.edit') }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen mr-1"></i> {{ trans('admin.Edit store') }}</a>
                @endif
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    @if ($vendor->getLogoUrl())
                        <img src="{{ $vendor->getLogoUrl() }}" alt="{{ $vendor->name }}" style="width: 56px; height: 56px; object-fit: cover; border-radius: 10px; margin-right: 12px;">
                    @else
                        <div class="icon-chip chip-primary mb-0 mr-3"><i class="fas fa-store"></i></div>
                    @endif
                    <div>
                        <div class="font-weight-bold" style="font-size: 1rem;">{{ $vendor->name }}</div>
                        <div class="text-muted small">{{ trans('admin.Code') }}: {{ $vendor->code }}</div>
                        <div class="mt-1">{!! $vendor->statusBadge() !!}</div>
                    </div>
                </div>

                <div class="small mb-1">
                    <i class="fas fa-phone text-muted mr-1"></i>
                    {{ trans('admin.Phone') }}:
                    @if ($vendor->phone)
                        <a href="tel:{{ $vendor->phone }}">{{ $vendor->phone }}</a>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </div>
                <div class="small">
                    <i class="fas fa-coins text-muted mr-1"></i>
                    {{ trans('admin.Inventory value') }}:
                    <strong>{{ number_format($stats['inventory_value'], 2) }} {{ trans('admin.Currency') }}</strong>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                    <div>
                        <i class="fas fa-bell text-muted mr-1"></i>
                        {{ trans('admin.Notifications') }}
                        <span class="badge {{ $dashboard['unread_notifications'] > 0 ? 'badge-danger' : 'badge-secondary' }} ml-1">{{ $dashboard['unread_notifications'] }}</span>
                        <div class="text-muted small">{{ trans('admin.Unread notifications') }}</div>
                    </div>
                    <a href="{{ route('dashboard.notifications.index') }}" class="btn btn-sm btn-outline-primary">{{ trans('admin.Show') }}</a>
                </div>

                @if (count($missingFields))
                    <div class="alert alert-warning mt-3 mb-0 py-2 px-3 small">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        {{ trans('admin.Store profile is incomplete') }}:
                        {{ implode(', ', $missingFields) }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-wrench mr-1"></i> {{ trans('admin.Needs attention') }}</h3>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @foreach ($attentionItems as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-3">
                            <a href="{{ $item['url'] }}" class="text-dark text-decoration-none flex-grow-1">
                                <i class="fas {{ $item['icon'] }} text-muted mr-2"></i>
                                {{ $item['label'] }}
                            </a>
                            <span class="badge {{ $item['count'] > 0 ? 'badge-warning' : 'badge-success' }}">{{ number_format($item['count']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

@if (auth('user')->user()->has_any_permissions(['read-products', 'create-products', 'update-products']))
<h3 class="section-title">{{ trans('admin.Quick actions') }}</h3>
<div class="row">
    @if (auth('user')->user()->has_permission('create-products'))
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.products.create') }}" class="quick-action">
                <div class="icon-chip chip-success"><i class="fas fa-plus"></i></div>
                <h4>{{ trans('admin.Add Product') }}</h4>
                <p>{{ trans('admin.Create a new product') }}</p>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.products.import') }}" class="quick-action">
                <div class="icon-chip chip-warning"><i class="fas fa-file-import"></i></div>
                <h4>{{ trans('admin.Import Products') }}</h4>
                <p>{{ trans('admin.Import products from a file') }}</p>
            </a>
        </div>
    @endif
    @if (auth('user')->user()->has_any_permissions(['create-products', 'update-products']))
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.products.images') }}" class="quick-action">
                <div class="icon-chip chip-danger"><i class="fas fa-images"></i></div>
                <h4>{{ trans('admin.Upload product images') }}</h4>
                <p>{{ trans('admin.Upload product images by SKU') }}</p>
            </a>
        </div>
    @endif
    @if (auth('user')->user()->has_permission('read-products'))
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.products.index') }}" class="quick-action">
                <div class="icon-chip chip-info"><i class="fas fa-box"></i></div>
                <h4>{{ trans('admin.Products') }}</h4>
                <p>{{ trans('admin.Manage your products') }}</p>
            </a>
        </div>
    @endif
</div>
@endif

<h3 class="section-title">{{ trans('admin.Latest imports') }}</h3>
<div class="card">
    <div class="card-body p-0">
        @if ($dashboard['imports']->count())
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ trans('admin.File') }}</th>
                            <th>{{ trans('admin.Status') }}</th>
                            <th>{{ trans('admin.Progress') }}</th>
                            <th>{{ trans('admin.Created') }}</th>
                            <th>{{ trans('admin.Updated') }}</th>
                            <th>{{ trans('admin.Failed') }}</th>
                            <th>{{ trans('admin.Date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dashboard['imports'] as $import)
                            @php
                                $summary = $import->summary();
                                $badgeClass = $statusClasses[$import->status] ?? 'badge-secondary';
                                $statusLabel = $statusLabels[$import->status] ?? ucfirst($import->status);
                            @endphp
                            <tr>
                                <td class="text-break">{{ $import->file_name ?: '-' }}</td>
                                <td><span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></td>
                                <td>{{ $import->progressPercent() }}%</td>
                                <td>{{ number_format($summary['created']) }}</td>
                                <td>{{ number_format($summary['updated']) }}</td>
                                <td>{{ number_format($summary['failed']) }}</td>
                                <td>{{ $import->created_at ? $import->created_at->format('Y-m-d H:i') : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-4 text-muted">
                <i class="fas fa-file-import" style="font-size: 32px;"></i>
                <p class="mb-0 mt-2">{{ trans('admin.No imports yet') }}</p>
            </div>
        @endif
    </div>
</div>
