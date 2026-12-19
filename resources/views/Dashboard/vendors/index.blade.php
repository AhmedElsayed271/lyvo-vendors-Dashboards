@extends('layouts.admin')

@section('title', trans('admin.Vendors'))


@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Vendors') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Vendors') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <!--start filter-->
    @include('Dashboard.vendors.filter')
    <!--end filter-->

    <!-- Main content -->
    <section class="content">
        <div class="card">
          <div class="card-header">
            @if (auth('user')->user()->has_permission('create-vendors'))
              <a href="{{route('dashboard.vendors.create')}}" type="button" class="btn btn-info">{{ trans('admin.Add') }}</a>
              <a href="{{route('dashboard.vendors.import')}}" type="button" class="btn btn-primary"><i class="fas fa-file-import"></i> {{ trans('admin.Import Vendors') }}</a>
            @else
              <a href="#" type="button" class="btn btn-info disabled">{{ trans('admin.Add') }}</a>
            @endif
            <a href="{{route('dashboard.vendors.export')}}" type="button" class="btn btn-success"><i class="fas fa-file-export"></i> {{ trans('admin.Export Vendors') }}</a>
          </div>
          <!-- /.card-header -->
          <div class="card-body">
            <table class="table table-bordered table-striped data-table responsive">
              <thead>
              <tr>
                <th>#</th>
                <th>{{ trans('admin.Code') }}</th>
                <th>{{ trans('admin.Name') }}</th>
                <th>{{ trans('admin.Phone') }}</th>
                <th>{{ trans('admin.Status') }}</th>
                <th>{{ trans('admin.Products') }}</th>
                <th>{{ trans('admin.Created at') }}</th>
                <th>{{ trans('admin.Actions') }}</th>
              </tr>
              </thead>
              <tbody>

              </tbody>
            </table>
          </div>
          <!-- /.card-body -->
        </div>
    </section>
    <!-- /.content -->
@endsection

@section('script')
<script type="text/javascript">
    var table = $('.data-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
          "url": "{{ route('dashboard.vendors.index') }}",
          "data": function ( d ) {
            d.code = $('#code').val();
            d.name = $('#name').val();
            d.phone = $('#phone').val();
            d.status = $('#status').val();
          }
        },
        columns: [
            {data: 'id', name: 'id'},
            {data: 'code', name: 'code'},
            {data: 'name', name: 'name'},
            {data: 'phone', name: 'phone'},
            {data: 'status', name: 'status', orderable: false, searchable: false},
            {data: 'products_count', name: 'products_count', orderable: false, searchable: false},
            {data: 'created_at', name: 'created_at'},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ],
        dom: 'lBfrtip',
        buttons: [
                    { extend: 'copy',   text: '<i class="fas fa-copy"></i> {{__('admin.copy')}}',        exportOptions: {search: 'none',columns: ':visible'}},
                    { extend: 'excel',  text: '<i class="fas fa-file-excel"></i> {{__('admin.excel')}}',  exportOptions: {search: 'none',columns: ':visible'}},
                    { extend: 'csv',    text: '<i class="fas fa-file-csv"></i> {{__('admin.csv')}}',      exportOptions: {search: 'none',columns: ':visible'}},
                    { extend: 'pdf',    text: '<i class="fas fa-file-pdf"></i> {{__('admin.pdf')}}',      exportOptions: {search: 'none',columns: ':visible'}},
                    { extend: 'print',  text: '<i class="fas fa-print"></i> {{__('admin.print')}}',       exportOptions: {search: 'none',columns: ':visible'}},
                    { extend: 'colvis', text: '<i class="fas fa-table-columns"></i> {{__('admin.column_visibility')}}', exportOptions: {search: 'none',columns: ':visible'}},
                ],
    });

  $(document).on('change keyup', '#code, #name, #phone, #status', function() {
    table.ajax.reload();
  });
</script>
@endsection
