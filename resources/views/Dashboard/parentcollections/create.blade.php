@extends('layouts.admin')

@section('title', trans('admin.Parent Collections'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Parent Collections') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.parent-collections.index') }}">{{ trans('admin.Parent Collections') }}</a></li>
                    <li class="breadcrumb-item active">{{ trans('admin.Create') }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Create') }}</h3>
                    </div>
                    <form method="post" action="">
                        @csrf
                        @include('Dashboard.parentcollections.form')
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">{{ trans('admin.Add') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
