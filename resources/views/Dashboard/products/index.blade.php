@extends('layouts.admin')

@section('title', trans('admin.Products'))

@section('style')
<style>
    .product-card {
        border: 1px solid #e9ecef;
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: transform .18s ease, box-shadow .18s ease;
    }
    .product-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 14px 30px rgba(0, 0, 0, .12);
    }
    .product-card-img {
        position: relative;
        height: 200px;
        background: #f4f6f9;
        overflow: hidden;
    }
    .product-card-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform .3s ease;
    }
    .product-card:hover .product-card-img img {
        transform: scale(1.05);
    }
    .product-card-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #b5bcc4;
        font-size: 42px;
    }
    .product-quantity-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        z-index: 2;
    }
    .product-card-body {
        padding: 14px 16px 16px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .product-vendor-badge {
        align-self: flex-start;
        background: #eef2ff;
        color: #4c5bd4;
        font-weight: 600;
        margin-bottom: 8px;
    }
    .product-sku-badge {
        align-self: flex-start;
        color: #6c757d;
        font-weight: 600;
        margin-bottom: 8px;
    }
    .product-title {
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 6px;
        min-height: 44px;
    }
    .product-desc {
        color: #6c757d;
        font-size: 13px;
        min-height: 38px;
        margin-bottom: 10px;
    }
    .product-price {
        font-size: 18px;
        font-weight: 800;
        color: #28a745;
    }
    .product-actions .btn {
        margin-left: 4px;
    }
    /* Let the price and the action buttons wrap instead of overflowing
       on narrow (mobile) screens. */
    @media (max-width: 575.98px) {
        .product-card .d-flex.justify-content-between {
            flex-wrap: wrap;
            row-gap: .5rem;
        }
        .product-actions {
            justify-content: flex-end;
            margin-top: .5rem;
        }
    }
</style>
@endsection

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Products') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Products') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <!--start filter-->
    @include('Dashboard.products.filter')
    <!--end filter-->

    <section class="content">
        <div class="card">
            <div class="card-header">
                @if (auth('user')->user()->has_permission('create-products'))
                    <a href="{{ route('dashboard.products.create') }}" type="button" class="btn btn-info">
                        <i class="fas fa-plus"></i> {{ trans('admin.Add Product') }}
                    </a>
                    <a href="{{ route('dashboard.products.import') }}" type="button" class="btn btn-success">
                        <i class="fas fa-file-import"></i> {{ trans('admin.Import Products') }}
                    </a>
                @else
                    <a href="#" type="button" class="btn btn-info disabled">
                        <i class="fas fa-plus"></i> {{ trans('admin.Add Product') }}
                    </a>
                @endif

                @if (auth('user')->user()->has_any_permissions(['create-products', 'update-products']))
                    <a href="{{ route('dashboard.products.images') }}" type="button" class="btn btn-warning">
                        <i class="fas fa-images"></i> {{ trans('admin.Upload product images') }}
                    </a>
                @endif
            </div>
            <div class="card-body">
                @if ($products->count())
                    <div class="row">
                        @foreach ($products as $product)
                            @php
                                $productTitle = $product->localizedTitle();
                                $productDescription = \App\Support\HtmlSanitizer::plainText($product->localizedDescription());
                            @endphp
                            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-6 mb-4">
                                <div class="product-card">
                                    <div class="product-card-img">
                                        @if ($product->getImageUrl())
                                            <img src="{{ $product->getImageUrl() }}" alt="{{ $productTitle }}">
                                        @else
                                            <div class="product-card-placeholder"><i class="fas fa-image"></i></div>
                                        @endif
                                        <div class="product-quantity-badge">{!! $product->quantityBadge() !!}</div>
                                    </div>
                                    <div class="product-card-body">
                                        <span class="badge product-vendor-badge">{{ $product->vendor ? $product->vendor->name : '' }}</span>
                                        @if ($product->sku)
                                            <span class="badge badge-light border product-sku-badge">{{ trans('admin.SKU') }}: {{ $product->sku }}</span>
                                        @endif
                                        @if ($product->parentCollections->count())
                                            <span class="badge badge-light border" title="{{ trans('admin.Parent Collections') }}">
                                                <i class="fas fa-layer-group"></i>
                                                {{ $product->parentCollections->first()->getPath() }}
                                                @if ($product->parentCollections->count() > 1)
                                                    +{{ $product->parentCollections->count() - 1 }}
                                                @endif
                                            </span>
                                        @endif
                                        @if (($product->videos_count ?? 0) > 0)
                                            <span class="badge badge-light border" title="{{ trans('admin.Videos') }}">
                                                <i class="fas fa-play-circle"></i> {{ $product->videos_count }}
                                            </span>
                                        @endif
                                        <h5 class="product-title">{{ $productTitle }}</h5>
                                        @if (!$product->isActive())
                                            <div>{!! $product->statusBadge() !!}</div>
                                        @endif
                                        <p class="product-desc">{{ \Illuminate\Support\Str::limit($productDescription, 80) }}</p>
                                        <div class="d-flex justify-content-between align-items-center mt-auto">
                                            <span class="product-price">{{ number_format($product->price, 2) }}</span>
                                            <div class="product-actions">
                                                <a class="btn btn-sm btn-info" href="{{ route('dashboard.products.show', $product->id) }}" title="{{ trans('admin.Show') }}">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if (auth('user')->user()->has_permission('update-products'))
                                                    <a class="btn btn-sm btn-primary" href="{{ route('dashboard.products.edit', $product->id) }}" title="{{ trans('admin.Edit') }}">
                                                        <i class="fas fa-pen"></i>
                                                    </a>
                                                @endif
                                                @if (auth('user')->user()->has_permission('delete-products'))
                                                    <a class="btn btn-sm btn-danger delete-popup" href="#" data-toggle="modal" data-target="#modal-default"
                                                        data-url="{{ route('dashboard.products.destroy', $product->id) }}" title="{{ trans('admin.Delete') }}">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $products->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-box-open" style="font-size: 54px; color: #b5bcc4;"></i>
                        <h4 class="mt-3 text-muted">{{ trans('admin.No products found') }}</h4>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
