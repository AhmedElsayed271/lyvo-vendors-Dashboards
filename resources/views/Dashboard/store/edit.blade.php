@extends('layouts.admin')

@section('title', trans('admin.My store'))

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.My store') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a> / {{ trans('admin.My store') }}</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <section class="content">
        <div class="row">
            <div class="col-lg-4">
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center mb-3">
                            @if ($data->getLogoUrl())
                                <img src="{{ $data->getLogoUrl() }}" alt="{{ $data->name }}" class="profile-user-img img-fluid img-circle" style="width: 140px; height: 140px; object-fit: cover;">
                            @else
                                <div class="icon-chip chip-primary mx-auto" style="width: 96px; height: 96px; font-size: 36px;"><i class="fas fa-store"></i></div>
                            @endif
                        </div>
                        <h3 class="profile-username text-center">{{ $data->name }}</h3>
                        <p class="text-muted text-center mb-1">{{ trans('admin.Code') }}: {{ $data->code }}</p>
                        <p class="text-center mb-0">{!! $data->statusBadge() !!}</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card card-info card-outline">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Store profile') }}</h3>
                    </div>

                    <form action="{{ route('dashboard.store.update') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label for="logo">{{ trans('admin.Logo') }}</label>
                                        @if ($canEdit['logo'])
                                            <input type="file" name="logo" id="logo" accept="image/*" class="form-control-file @error('logo') is-invalid @enderror">
                                            @error('logo')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                            @if ($data->logo)
                                                <div class="form-check mt-2">
                                                    <input type="checkbox" name="remove_logo" value="1" id="remove_logo" class="form-check-input" @checked(old('remove_logo'))>
                                                    <label class="form-check-label" for="remove_logo">{{ trans('admin.Remove logo') }}</label>
                                                </div>
                                            @endif
                                        @else
                                            <div class="form-control-plaintext py-0">
                                                {{ $data->logo ?: '-' }}
                                                <span class="badge badge-secondary ml-1">{{ trans('admin.Read only') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-lg-6">
                                    @if ($canEdit['phone'])
                                        @include('components.form.input', [
                                            'type' => 'text',
                                            'class' => 'form-control',
                                            'name' => 'phone',
                                            'label' => trans('admin.Phone'),
                                            'value' => old('phone', $data->phone),
                                        ])
                                    @else
                                        <div class="form-group">
                                            <label>{{ trans('admin.Phone') }}</label>
                                            <div class="form-control-plaintext py-0">
                                                {{ $data->phone ?: '-' }}
                                                <span class="badge badge-secondary ml-1">{{ trans('admin.Read only') }}</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label for="description">{{ trans('admin.Description') }}</label>
                                        @if ($canEdit['description'])
                                            <textarea class="form-control @error('description') is-invalid @enderror" name="description" id="description" rows="5">{{ old('description', $data->description) }}</textarea>
                                            @error('description')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        @else
                                            <div class="form-control-plaintext py-0" style="white-space: pre-line;">
                                                {{ $data->description ?: '-' }}
                                                <span class="badge badge-secondary ml-1">{{ trans('admin.Read only') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> {{ trans('admin.Save') }}</button>
                            <a href="{{ route('dashboard.home') }}" class="btn btn-default">{{ trans('admin.Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
