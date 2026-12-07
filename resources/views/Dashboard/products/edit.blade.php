@extends('layouts.admin')

@section('title', trans('admin.Products'))

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Products') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / <a href="{{route('dashboard.products.index')}}">{{ trans('admin.Products') }}</a> / {{ trans('admin.Edit') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <section class="content">
        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Edit') }}</h3>
                    </div>
                    <form id="product-form" method="post" action="{{ route('dashboard.products.update', $data->id) }}" enctype="multipart/form-data">
                        @csrf
                        @include('Dashboard.products.form')

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">{{ trans('admin.Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4 mb-4">
                @include('Dashboard.products._preview')
            </div>
        </div>
    </section>
@endsection
