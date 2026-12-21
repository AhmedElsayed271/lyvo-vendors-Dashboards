@extends('layouts.admin')

@section('title', trans('admin.Product details'))

@php
    $mainImage = $data->images->first(function ($image) {
        return $image->is_primary && $image->getUrl();
    }) ?: $data->images->first(function ($image) {
        return (bool) $image->getUrl();
    });
    $mainImageId = $mainImage ? $mainImage->id : null;
    $mainImageUrl = $mainImage ? $mainImage->getUrl() : $data->getImageUrl();
    $detailTitle = $data->localizedTitle();
    $detailDescription = \App\Support\HtmlSanitizer::sanitize($data->localizedDescription());
@endphp

@section('style')
<style>
    .product-detail-gallery {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 14px;
        padding: 14px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, .05);
    }
    .product-detail-main {
        position: relative;
        height: 420px;
        border-radius: 12px;
        overflow: hidden;
        background: #f4f6f9;
    }
    .product-detail-main img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }
    .product-detail-main-badge {
        position: absolute;
        top: 12px;
        inset-inline-start: 12px;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border-radius: 999px;
        background: #28a745;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
    }
    .product-detail-placeholder {
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #b5bcc4;
        font-size: 54px;
    }
    .product-detail-thumbs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 12px;
    }
    .product-detail-thumb {
        position: relative;
        width: 82px;
        height: 82px;
        padding: 0;
        border: 2px solid #e4e8ec;
        border-radius: 10px;
        overflow: hidden;
        background: #f1f3f5;
        cursor: pointer;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .product-detail-thumb:hover {
        border-color: #28a745;
    }
    .product-detail-thumb:focus-visible {
        outline: 3px solid #3b82f6;
        outline-offset: 2px;
    }
    .product-detail-thumb.is-active {
        border-color: #28a745;
        box-shadow: 0 0 0 3px rgba(40, 167, 69, .18);
    }
    .product-detail-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .product-detail-thumb .thumb-main-badge {
        display: none;
        position: absolute;
        inset-inline: 0;
        bottom: 0;
        padding: 2px 3px;
        background: rgba(40, 167, 69, .94);
        color: #fff;
        font-size: 9px;
        font-weight: 700;
        line-height: 1.25;
        text-align: center;
    }
    .product-detail-thumb.is-active .thumb-main-badge {
        display: block;
    }
    .product-detail-info {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, .05);
    }
    .product-detail-vendor {
        display: inline-block;
        background: #eef2ff;
        color: #4c5bd4;
        font-weight: 600;
        border-radius: 999px;
        padding: 5px 11px;
        margin-bottom: 12px;
    }
    .product-detail-title {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.35;
        margin-bottom: 12px;
        word-break: break-word;
    }
    .product-detail-description {
        color: #6c757d;
        line-height: 1.7;
        word-break: break-word;
    }
    .product-detail-description p {
        margin-bottom: 10px;
    }
    .product-detail-description ul,
    .product-detail-description ol {
        padding-inline-start: 22px;
    }
    .product-detail-description img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
    }
    .product-detail-description table {
        width: 100%;
        border-collapse: collapse;
    }
    .product-detail-description th,
    .product-detail-description td {
        border: 1px solid #e4e8ec;
        padding: 6px 8px;
    }
    .product-detail-price {
        font-size: 26px;
        font-weight: 800;
        color: #28a745;
        direction: ltr;
        unicode-bidi: isolate;
    }
    .product-detail-price small {
        font-size: 13px;
        font-weight: 600;
        color: #6c757d;
    }
    @media (max-width: 767.98px) {
        .product-detail-main {
            height: 280px;
        }
        .product-detail-info {
            padding: 18px;
        }
        .product-detail-title {
            font-size: 20px;
        }
        .product-detail-price {
            font-size: 22px;
        }
    }
</style>
@endsection

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Product details') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a> / <a href="{{ route('dashboard.products.index') }}">{{ trans('admin.Products') }}</a> / {{ trans('admin.Show') }}</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <section class="content">
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="product-detail-gallery">
                    <div class="product-detail-main">
                        @if ($mainImageUrl)
                            <img id="product-main-image" src="{{ $mainImageUrl }}" alt="{{ $detailTitle }}">
                            <span class="product-detail-main-badge"><i class="fas fa-star"></i> {{ trans('admin.Main Image') }}</span>
                        @else
                            <div class="product-detail-placeholder"><i class="fas fa-image"></i></div>
                        @endif
                    </div>

                    @if ($data->images->count())
                        <div id="product-detail-thumbs" class="product-detail-thumbs">
                            @foreach ($data->images as $image)
                                @if ($image->getUrl())
                                    <button type="button"
                                        class="product-detail-thumb {{ $image->id === $mainImageId ? 'is-active' : '' }}"
                                        data-image="{{ $image->getUrl() }}"
                                        aria-label="{{ trans('admin.Set as primary') }}"
                                        title="{{ trans('admin.Set as primary') }}">
                                        <img src="{{ $image->getUrl() }}" alt="{{ $detailTitle }}">
                                        <span class="thumb-main-badge">{{ trans('admin.Main Image') }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="product-detail-info">
                    @if ($data->vendor)
                        <span class="product-detail-vendor">{{ $data->vendor->name }}</span>
                    @endif

                    @if ($data->sku)
                        <div class="product-detail-sku mb-2">
                            <strong>{{ trans('admin.SKU') }}:</strong> <span dir="ltr">{{ $data->sku }}</span>
                        </div>
                    @endif

                    @if ($data->customer)
                        <div class="mb-2">
                            <strong>{{ trans('admin.Customer') }}:</strong> {{ $data->customer }}
                        </div>
                    @endif

                    @if ($data->type)
                        <div class="mb-2">
                            <strong>{{ trans('admin.Type') }}:</strong> {{ $data->type }}
                        </div>
                    @endif

                    @if ($data->parentCollections->count())
                        <div class="mb-2">
                            <strong>{{ trans('admin.Parent Collections') }}:</strong>
                            @foreach ($data->parentCollections as $parentCollection)
                                <span class="badge badge-light border">{{ $parentCollection->getPath() }}</span>
                            @endforeach
                        </div>
                    @endif

                    <h2 class="product-detail-title">{{ $detailTitle }}</h2>

                    <div class="product-detail-description">
                        @if ($detailDescription !== '')
                            {!! $detailDescription !!}
                        @else
                            {{ trans('admin.No description provided') }}
                        @endif
                    </div>

                    <hr>

                    <div class="d-flex flex-wrap align-items-center justify-content-between">
                        <div class="product-detail-price">
                            {{ number_format($data->price, 2) }} <small>{{ $data->currency ?: trans('admin.Currency') }}</small>
                        </div>
                        <div>
                            {!! $data->statusBadge() !!} {!! $data->quantityBadge() !!}
                            @if ((int) $data->sale_status === \App\Models\Product::SALE_STATUS_ON_SALE)
                                <span class="badge badge-info">{{ trans('admin.On sale') }}</span>
                            @else
                                <span class="badge badge-secondary">{{ trans('admin.Not on sale') }}</span>
                            @endif
                            @if ((int) $data->variants === 1)
                                <span class="badge badge-primary">{{ trans('admin.Has variants') }}</span>
                            @endif
                            <span class="badge badge-light border">{{ trans('admin.Sort by Index') }}: {{ (int) $data->sort_index }}</span>
                        </div>
                    </div>

                    <a href="{{ route('dashboard.products.index') }}" class="btn btn-secondary mt-4">
                        <i class="fas fa-arrow-left mr-1"></i> {{ trans('admin.Products') }}
                    </a>
                </div>
            </div>
        </div>

        @if ($data->videos->count())
            <div class="row mt-2">
                <div class="col-12 mb-4">
                    <h4 class="mb-3"><i class="fas fa-play-circle mr-1"></i> {{ trans('admin.Videos') }}</h4>
                    <div class="row">
                        @foreach ($data->videos as $video)
                            <div class="col-md-6 mb-3">
                                @if ($video->title)
                                    <h6>{{ $video->title }}</h6>
                                @endif
                                <div class="embed-responsive embed-responsive-16by9">
                                    <iframe class="embed-responsive-item" src="{{ $video->embed_url }}"
                                        title="{{ $video->title ?: trans('admin.Videos') }}" loading="lazy"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen></iframe>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection

@section('script')
<script>
(function () {
    var mainImage = document.getElementById('product-main-image');
    var thumbs = document.getElementById('product-detail-thumbs');

    if (!mainImage || !thumbs) return;

    thumbs.addEventListener('click', function (e) {
        var thumb = e.target.closest ? e.target.closest('.product-detail-thumb') : null;

        if (!thumb) return;

        var src = thumb.getAttribute('data-image');

        if (!src) return;

        mainImage.src = src;

        Array.prototype.forEach.call(thumbs.querySelectorAll('.product-detail-thumb'), function (item) {
            item.classList.toggle('is-active', item === thumb);
        });
    });
})();
</script>
@endsection
