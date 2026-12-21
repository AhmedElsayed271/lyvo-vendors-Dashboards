@php
    $vendors = $dashboard['vendors'];
    $products = $dashboard['products'];
    $staffUsers = $dashboard['staff_users'];
    $recentImports = $dashboard['recent_imports'];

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

@if ($vendors)
    <h3 class="section-title">{{ trans('admin.Vendors') }}</h3>
    <div class="row">
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.vendors.index') }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-info"><i class="fas fa-store"></i></div>
                <h3>{{ number_format($vendors['total']) }}</h3>
                <p>{{ trans('admin.Vendors') }}</p>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.vendors.index', ['status' => \App\Models\Vendor::STATUS_ACTIVE]) }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-success"><i class="fas fa-eye"></i></div>
                <h3>{{ number_format($vendors['active']) }}</h3>
                <p>{{ trans('admin.Visible') }}</p>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.vendors.index', ['status' => \App\Models\Vendor::STATUS_SUSPENDED]) }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-warning"><i class="fas fa-eye-slash"></i></div>
                <h3>{{ number_format($vendors['suspended']) }}</h3>
                <p>{{ trans('admin.Hidden') }}</p>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.vendors.index', ['has_phone' => 1]) }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-primary"><i class="fas fa-phone"></i></div>
                <h3>{{ number_format($vendors['with_phone']) }}</h3>
                <p>{{ trans('admin.With phone') }}</p>
            </a>
        </div>
    </div>
@endif

@if ($products)
    <h3 class="section-title">{{ trans('admin.Products') }}</h3>
    <div class="row">
        <div class="col-lg-4 col-6">
            <a href="{{ route('dashboard.products.index') }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-info"><i class="fas fa-box"></i></div>
                <h3>{{ number_format($products['total']) }}</h3>
                <p>{{ trans('admin.Products') }}</p>
            </a>
        </div>
        <div class="col-lg-4 col-6">
            <a href="{{ route('dashboard.products.index', ['status' => \App\Models\Product::STATUS_ACTIVE]) }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-success"><i class="fas fa-eye"></i></div>
                <h3>{{ number_format($products['active']) }}</h3>
                <p>{{ trans('admin.Active products') }}</p>
            </a>
        </div>
        <div class="col-lg-4 col-6">
            <a href="{{ route('dashboard.products.index', ['status' => \App\Models\Product::STATUS_INACTIVE]) }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-warning"><i class="fas fa-eye-slash"></i></div>
                <h3>{{ number_format($products['inactive']) }}</h3>
                <p>{{ trans('admin.Inactive products') }}</p>
            </a>
        </div>
        <div class="col-lg-4 col-6">
            <a href="{{ route('dashboard.products.index', ['quantity_max' => 0]) }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-danger"><i class="fas fa-box-open"></i></div>
                <h3>{{ number_format($products['out_of_stock']) }}</h3>
                <p>{{ trans('admin.Out of stock') }}</p>
            </a>
        </div>
        <div class="col-lg-4 col-6">
            <a href="{{ route('dashboard.products.index', ['quantity_min' => 1, 'quantity_max' => $products['low_stock_threshold']]) }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-warning"><i class="fas fa-exclamation-triangle"></i></div>
                <h3>{{ number_format($products['low_stock']) }}</h3>
                <p>
                    {{ trans('admin.Low stock') }}
                    <small class="d-block">&le; {{ number_format($products['low_stock_threshold']) }}</small>
                </p>
            </a>
        </div>
        <div class="col-lg-4 col-6">
            <a href="{{ route('dashboard.products.index') }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-primary"><i class="fas fa-coins"></i></div>
                <h3 style="font-size: 1.5rem;">{{ number_format($products['inventory_value'], 2) }}</h3>
                <p>{{ trans('admin.Inventory value') }} ({{ trans('admin.Currency') }})</p>
            </a>
        </div>
    </div>
@endif

@if ($staffUsers !== null)
    <h3 class="section-title">{{ trans('admin.Users') }}</h3>
    <div class="row">
        <div class="col-lg-3 col-6">
            <a href="{{ route('dashboard.users.index') }}" class="small-box d-block text-decoration-none">
                <div class="icon-chip chip-success"><i class="fas fa-users"></i></div>
                <h3>{{ number_format($staffUsers) }}</h3>
                <p>{{ trans('admin.Staff users') }}</p>
            </a>
        </div>
    </div>
@endif

@if ($recentImports->count())
    <h3 class="section-title">{{ trans('admin.Latest imports') }}</h3>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>{{ trans('admin.Vendor') }}</th>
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
                        @foreach ($recentImports as $import)
                            @php
                                $summary = $import->summary();
                                $badgeClass = $statusClasses[$import->status] ?? 'badge-secondary';
                                $statusLabel = $statusLabels[$import->status] ?? ucfirst($import->status);
                            @endphp
                            <tr>
                                <td>{{ $import->vendor->name ?? '-' }}</td>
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
        </div>
    </div>
@endif
