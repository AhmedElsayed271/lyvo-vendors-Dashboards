@extends('layouts.admin')

@section('title', trans('admin.Settings'))

@php
    $appearance = $appearance ?? \App\Support\Appearance::settings();
    $appearanceConfig = $appearanceConfig ?? config('appearance');
@endphp

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2 align-items-center">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Settings') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Settings') }}</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <section class="content">
        <form method="post" action="" enctype="multipart/form-data" id="settingsForm">
            @csrf

            @if ($errors->any())
                <div class="alert alert-danger mb-3">
                    <i class="fas fa-circle-exclamation"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="row">
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <span class="card-head-icon tone-primary-bg"><i class="fas fa-sliders"></i></span>
                            <div>
                                <h3 class="card-title">{{ trans('admin.general.title') }}</h3>
                                <div class="card-subtitle">{{ trans('admin.general.subtitle') }}</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="site_name">{{ trans('admin.Site name') }}</label>
                                    <input type="text" class="form-control" name="site_name" id="site_name"
                                        value="{{ old('site_name', isset($data) ? $data->site_name : '') }}" required>
                                    @error('site_name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="low_stock_threshold">{{ trans('admin.Low stock threshold') }}</label>
                                    <input type="number" class="form-control" name="low_stock_threshold" id="low_stock_threshold"
                                        min="0" step="1"
                                        value="{{ old('low_stock_threshold', isset($data) && $data->low_stock_threshold !== null ? $data->low_stock_threshold : 5) }}">
                                    <div class="form-hint">{{ trans('admin.Low stock threshold help') }}</div>
                                    @error('low_stock_threshold')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="time_zone">{{ trans('admin.Time zones') }}</label>
                                    <select class="form-control" id="time_zone" name="time_zone">
                                        @foreach (config('time_zones.blade') as $time_zone)
                                            <option value="{{ $time_zone['name'] }}" @if (old('time_zone', isset($data) ? $data->time_zone : null) == $time_zone['name']) selected @endif>{{ $time_zone['name'] }}</option>
                                        @endforeach
                                    </select>
                                    @error('time_zone')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="form-group">
                                    <label for="date_format">{{ trans('admin.Date format') }}</label>
                                    <select class="form-control" id="date_format" name="date_format">
                                        @foreach (config('date_formats.blade') as $date_format)
                                            <option value="{{ $date_format['format'] }}" @if (old('date_format', isset($data) ? $data->date_format : null) == $date_format['format']) selected @endif>{{ date($date_format['format']) }}</option>
                                        @endforeach
                                    </select>
                                    @error('date_format')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card h-100">
                        <div class="card-header">
                            <span class="card-head-icon tone-success-bg"><i class="fas fa-image"></i></span>
                            <div>
                                <h3 class="card-title">{{ trans('admin.branding.title') }}</h3>
                                <div class="card-subtitle">{{ trans('admin.branding.subtitle') }}</div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="branding-logo-row">
                                <span class="branding-logo-preview">
                                    <img src="{{ getSiteLogoUrl() }}" alt="{{ getSiteName() }}" id="brandingLogoPreview">
                                </span>
                                <div class="branding-logo-meta">
                                    <strong>{{ trans('admin.branding.current_logo') }}</strong>
                                    <span id="brandingLogoName">{{ getSiteName() ?: trans('admin.branding.fallback') }}</span>
                                </div>
                            </div>

                            <div class="form-group mt-3 mb-0">
                                <label for="logo">{{ trans('admin.branding.change') }}</label>
                                <input type="file" class="form-control" name="logo" id="logo" accept="image/*">
                                <div class="form-hint">{{ trans('admin.branding.logo_help') }}</div>
                                @error('logo')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card appearance-card" id="appearance">
                <div class="card-header">
                    <span class="card-head-icon tone-primary-bg"><i class="fas fa-palette"></i></span>
                    <div class="grow">
                        <h3 class="card-title">{{ trans('admin.appearance.title') }}</h3>
                        <div class="card-subtitle">{{ trans('admin.appearance.subtitle') }}</div>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" data-appearance-reset>
                        <i class="fas fa-rotate-left"></i> {{ trans('admin.appearance.reset') }}
                    </button>
                </div>

                <div class="card-body">
                    <div class="appearance-layout">
                        <div class="appearance-controls">
                            <!-- Color presets -->
                            <div class="appearance-section">
                                <div class="appearance-section-head">
                                    <h4>{{ trans('admin.appearance.presets') }}</h4>
                                    <p>{{ trans('admin.appearance.presets_help') }}</p>
                                </div>
                                <div class="preset-grid" role="radiogroup" aria-label="{{ trans('admin.appearance.presets') }}">
                                    @foreach ($appearanceConfig['presets'] ?? [] as $key => $preset)
                                        <label class="preset-option">
                                            <input type="radio" name="appearance_preset" value="{{ $key }}"
                                                @checked($appearance['preset'] === $key)>
                                            <span class="preset-swatch" style="--swatch: {{ $preset['primary'] }}">
                                                <i class="fas fa-check"></i>
                                            </span>
                                            <span class="preset-label">{{ trans('admin.' . $preset['label']) }}</span>
                                        </label>
                                    @endforeach
                                    <label class="preset-option">
                                        <input type="radio" name="appearance_preset" value="custom"
                                            @checked($appearance['preset'] === 'custom')>
                                        <span class="preset-swatch preset-swatch-custom" style="--swatch: {{ $appearance['primary'] }}">
                                            <i class="fas fa-check"></i>
                                        </span>
                                        <span class="preset-label">{{ trans('admin.appearance.custom') }}</span>
                                    </label>
                                </div>

                                <div class="custom-color-row">
                                    <label class="custom-color-label" for="appearancePrimaryPicker">{{ trans('admin.appearance.custom_color') }}</label>
                                    <div class="custom-color-controls">
                                        <input type="color" id="appearancePrimaryPicker" value="{{ $appearance['primary'] }}"
                                            aria-label="{{ trans('admin.appearance.choose_color') }}" data-appearance-picker>
                                        <span class="custom-color-hash">#</span>
                                        <input type="text" class="form-control" name="appearance_primary" id="appearancePrimary"
                                            value="{{ $appearance['primary'] }}" maxlength="7" pattern="^#[0-9a-fA-F]{6}$"
                                            aria-label="{{ trans('admin.appearance.primary_hex') }}" data-appearance-hex>
                                    </div>
                                </div>
                            </div>

                            <!-- Sidebar style -->
                            <div class="appearance-section">
                                <div class="appearance-section-head">
                                    <h4>{{ trans('admin.appearance.sidebar.title') }}</h4>
                                    <p>{{ trans('admin.appearance.sidebar.help') }}</p>
                                </div>
                                <div class="option-grid option-grid-3" role="radiogroup" aria-label="{{ trans('admin.appearance.sidebar.title') }}">
                                    @foreach ($appearanceConfig['sidebar_styles'] ?? [] as $key => $labelKey)
                                        <label class="option-card option-sidebar-card">
                                            <input type="radio" name="appearance_sidebar" value="{{ $key }}"
                                                @checked($appearance['sidebar'] === $key)>
                                            <span class="option-preview sb-preview sb-{{ $key }}">
                                                <span class="sb-preview-brand"></span>
                                                <span class="sb-preview-line is-active"></span>
                                                <span class="sb-preview-line"></span>
                                                <span class="sb-preview-line sm"></span>
                                            </span>
                                            <span class="option-title">{{ trans('admin.' . $labelKey) }}</span>
                                            <span class="option-desc">{{ trans('admin.appearance.sidebar.' . $key . '_desc') }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Interface style -->
                            <div class="appearance-section">
                                <div class="appearance-section-head">
                                    <h4>{{ trans('admin.appearance.style.title') }}</h4>
                                    <p>{{ trans('admin.appearance.style.help') }}</p>
                                </div>
                                <div class="option-grid option-grid-4" role="radiogroup" aria-label="{{ trans('admin.appearance.style.title') }}">
                                    @foreach ($appearanceConfig['styles'] ?? [] as $key => $styleOption)
                                        <label class="option-card option-style-card">
                                            <input type="radio" name="appearance_style" value="{{ $key }}"
                                                @checked($appearance['style'] === $key)>
                                            <span class="option-preview ui-preview ui-{{ $key }}">
                                                <span class="ui-preview-bar"></span>
                                                <span class="ui-preview-bar sm"></span>
                                                <span class="ui-preview-btn"></span>
                                            </span>
                                            <span class="option-title">{{ trans('admin.' . $styleOption['label']) }}</span>
                                            <span class="option-desc">{{ trans('admin.' . $styleOption['desc']) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Typography -->
                            <div class="appearance-section mb-0">
                                <div class="appearance-section-head">
                                    <h4>{{ trans('admin.appearance.fonts.title') }}</h4>
                                    <p>{{ trans('admin.appearance.fonts.help') }}</p>
                                </div>
                                <div class="form-grid">
                                    <div class="form-group mb-0">
                                        <label for="appearanceFontEn">{{ trans('admin.appearance.fonts.english') }}</label>
                                        <select class="form-control" name="appearance_font_en" id="appearanceFontEn" data-appearance-font="en">
                                            @foreach ($appearanceConfig['fonts']['en'] ?? [] as $key => $font)
                                                <option value="{{ $key }}" @selected($appearance['font_en'] === $key)>{{ $font['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <div class="font-sample" data-font-sample="en" dir="ltr">{{ trans('admin.appearance.fonts.sample') }}</div>
                                    </div>
                                    <div class="form-group mb-0">
                                        <label for="appearanceFontAr">{{ trans('admin.appearance.fonts.arabic') }}</label>
                                        <select class="form-control" name="appearance_font_ar" id="appearanceFontAr" data-appearance-font="ar">
                                            @foreach ($appearanceConfig['fonts']['ar'] ?? [] as $key => $font)
                                                <option value="{{ $key }}" @selected($appearance['font_ar'] === $key)>{{ $font['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <div class="font-sample" data-font-sample="ar" dir="rtl">{{ trans('admin.appearance.fonts.sample_ar') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Live preview -->
                        <aside class="appearance-preview" aria-label="{{ trans('admin.appearance.preview') }}">
                            <div class="ap-head">
                                <span class="ap-live-dot"></span>
                                <span>{{ trans('admin.appearance.preview') }}</span>
                            </div>
                            <div class="ap-window">
                                <div class="ap-sidebar">
                                    <div class="ap-brand">
                                        <span class="ap-mark"><i class="fas fa-bolt"></i></span>
                                        <span>{{ getSiteName() }}</span>
                                    </div>
                                    <div class="ap-nav is-active"><i class="fas fa-house"></i><span>{{ trans('admin.Dashboard') }}</span></div>
                                    <div class="ap-nav"><i class="fas fa-box-open"></i><span>{{ trans('admin.Products') }}</span></div>
                                    <div class="ap-nav"><i class="fas fa-gear"></i><span>{{ trans('admin.Settings') }}</span></div>
                                </div>
                                <div class="ap-main">
                                    <div class="ap-top">
                                        <span class="ap-top-title">{{ trans('admin.appearance.preview_heading') }}</span>
                                        <span class="ap-avatar"></span>
                                    </div>
                                    <div class="ap-body">
                                        <div class="ap-card">
                                            <div class="ap-card-top">
                                                <span class="ap-icon"><i class="fas fa-chart-line"></i></span>
                                                <span class="badge badge-success">{{ trans('admin.appearance.sample_badge') }}</span>
                                            </div>
                                            <div class="ap-label">{{ trans('admin.appearance.sample_label') }}</div>
                                            <div class="ap-value">{{ trans('admin.appearance.sample_value') }}</div>
                                            <div class="ap-progress"><span></span></div>
                                        </div>
                                        <div class="ap-actions">
                                            <span class="btn btn-primary btn-sm">{{ trans('admin.appearance.sample_btn') }}</span>
                                            <span class="ap-chip"></span>
                                        </div>
                                        <p class="ap-note">{{ trans('admin.appearance.preview_text') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="ap-font-badge">
                                <i class="fas fa-font"></i>
                                <span data-font-label-en>{{ $appearanceConfig['fonts']['en'][$appearance['font_en']]['label'] ?? 'Inter' }}</span>
                                <span class="ap-sep">/</span>
                                <span data-font-label-ar>{{ $appearanceConfig['fonts']['ar'][$appearance['font_ar']]['label'] ?? 'Cairo' }}</span>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>

            <div class="save-bar">
                <span class="save-bar-note">
                    <span class="unsaved-dot"></span>
                    {{ trans('admin.appearance.title') }} &amp; {{ trans('admin.general.title') }}
                </span>
                <div class="save-bar-actions">
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner" aria-hidden="true"></span>
                        <i class="fas fa-floppy-disk"></i>
                        <span class="btn-label">{{ trans('admin.Save') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </section>
@endsection

@section('script')
    <script>
        window.LYVO_APPEARANCE_CONFIG = @json($appearanceConfig);
    </script>
@endsection
