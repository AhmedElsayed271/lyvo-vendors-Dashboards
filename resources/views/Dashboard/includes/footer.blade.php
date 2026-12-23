  <!-- Modern footer -->
  <footer class="main-footer modern-footer">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="{{ route('dashboard.home') }}" class="footer-brand-link">
          <span class="brand-mark"><img src="{{ getSiteLogoUrl() }}" alt="{{ getSiteName() }}"></span>
          <span class="footer-brand-text">
            <span class="footer-brand-name">{{ getSiteName() }}</span>
            <span class="footer-brand-sub">{{ trans('admin.brand.subtitle') }}</span>
          </span>
        </a>
        <p class="footer-tagline">{{ trans('admin.footer.tagline') }}</p>
        <p class="footer-copy">&copy; {{ date('Y') }} {{ getSiteName() }}. {{ trans('admin.footer.rights') }}</p>
      </div>

      <div class="footer-col">
        <h4>{{ trans('admin.footer.quick_links') }}</h4>
        <ul class="footer-links">
          <li><a href="{{ route('dashboard.home') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Dashboard') }}</a></li>
          @if (auth('user')->user()->has_permission('read-products'))
            <li><a href="{{ route('dashboard.products.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Products') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('read-categories'))
            <li><a href="{{ route('dashboard.categories.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Categories') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('read-collections'))
            <li><a href="{{ route('dashboard.collections.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Collections') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('read-parent-collections'))
            <li><a href="{{ route('dashboard.parent-collections.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Parent Collections') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('read-vendors'))
            <li><a href="{{ route('dashboard.vendors.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Vendors') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('read-product-imports'))
            <li><a href="{{ route('dashboard.products.import.history.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Import History') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('create-products') && !auth('user')->user()->isVendor())
            <li><a href="{{ route('dashboard.sync.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.External System Sync') }}</a></li>
          @endif
        </ul>
      </div>

      <div class="footer-col">
        <h4>{{ trans('admin.footer.account') }}</h4>
        <ul class="footer-links">
          @if (auth('user')->user()->has_permission('read-users'))
            <li><a href="{{ route('dashboard.users.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Users') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('read-roles'))
            <li><a href="{{ route('dashboard.roles.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Roles') }}</a></li>
          @endif
          <li><a href="{{ route('dashboard.profile.edit') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Profile') }}</a></li>
          <li><a href="{{ route('dashboard.notifications.index') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Notifications') }}</a></li>
          @if (auth('user')->user()->isVendor() && auth('user')->user()->canEditStore())
            <li><a href="{{ route('dashboard.store.edit') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.My store') }}</a></li>
          @endif
          @if (auth('user')->user()->has_permission('read-settings'))
            <li><a href="{{ route('dashboard.settings.edit') }}"><i class="fas fa-angle-right"></i>{{ trans('admin.Settings') }}</a></li>
            <li><a href="{{ route('dashboard.settings.edit') }}#appearance"><i class="fas fa-angle-right"></i>{{ trans('admin.Customize appearance') }}</a></li>
          @endif
        </ul>
      </div>

      <div class="footer-col footer-dev">
        <h4>{{ trans('admin.footer.developers') }}</h4>
        <ul class="footer-devs">
          <li>
            <a href="https://islam-portfolio-phi.vercel.app/" target="_blank" rel="noopener noreferrer">
              <span class="footer-dev-icon"><i class="fas fa-briefcase"></i></span>
              <span class="footer-dev-text">
                <strong>{{ trans('admin.footer.islam') }}</strong>
                <small>{{ trans('admin.footer.portfolio') }}</small>
              </span>
              <i class="fas fa-arrow-up-right-from-square footer-dev-arrow"></i>
            </a>
          </li>
          <li>
            <a href="https://github.com/AhmedElsayed271" target="_blank" rel="noopener noreferrer">
              <span class="footer-dev-icon"><i class="fab fa-github"></i></span>
              <span class="footer-dev-text">
                <strong>{{ trans('admin.footer.ahmed') }}</strong>
                <small>{{ trans('admin.footer.github') }}</small>
              </span>
              <i class="fas fa-arrow-up-right-from-square footer-dev-arrow"></i>
            </a>
          </li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; {{ date('Y') }} {{ getSiteName() }} &mdash; {{ trans('admin.footer.rights') }}</span>
      <span>
        {{ trans('admin.footer.developed_by') }}
        <a href="https://islam-portfolio-phi.vercel.app/" target="_blank" rel="noopener noreferrer">{{ trans('admin.footer.islam') }}</a>
        <span class="footer-sep">&amp;</span>
        <a href="https://github.com/AhmedElsayed271" target="_blank" rel="noopener noreferrer">{{ trans('admin.footer.ahmed') }}</a>
      </span>
    </div>
  </footer>
</div>
  <!-- ./wrapper -->

  <!-- DataTables & Plugins -->
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap4.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap4.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap4.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/pdfmake@0.2.9/build/pdfmake.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/pdfmake@0.2.9/build/vfs_fonts.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.colVis.min.js"></script>

  <script>
      var table1 = $('#example1').DataTable({
          "responsive": true, "lengthChange": true, "autoWidth": false,
          "dom": 'lBfrtip',
          "oLanguage": {
              "sSearch": "{{ __('admin.search') }} : ",
              "sLoadingRecords": "{{ __('admin.loading') }}",
              "sInfoEmpty": "{{ __('admin.no_result') }}",
              "sEmptyTable": "{{ __('admin.no_result') }}"
          },

          'buttons': [
              { extend: 'copy',   text: '<i class="fas fa-copy"></i> {{ __('admin.copy') }}',              exportOptions: {columns: ':visible'} },
              { extend: 'excel',  text: '<i class="fas fa-file-excel"></i> {{ __('admin.excel') }}',       exportOptions: {columns: ':visible'} },
              { extend: 'csv',    text: '<i class="fas fa-file-csv"></i> {{ __('admin.csv') }}',           exportOptions: {columns: ':visible'} },
              { extend: 'pdf',    text: '<i class="fas fa-file-pdf"></i> {{ __('admin.pdf') }}',           exportOptions: {columns: ':visible'} },
              { extend: 'print',  text: '<i class="fas fa-print"></i> {{ __('admin.print') }}',            exportOptions: {columns: ':visible'} },
              { extend: 'colvis', text: '<i class="fas fa-table-columns"></i> {{ __('admin.column_visibility') }}' },
          ],
          "language": {
              "paginate": {
                  "previous": "{{ __('admin.previous') }}",
                  "next": "{{ __('admin.next') }}",
              }
          },
  });
  </script>
  <!--end data table-->

  <!-- Select2 -->
  <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.full.min.js"></script>

  <!-- App theme -->
  <script src="{{ asset('assets/admin/js/theme.js') }}?v={{ @filemtime(public_path('assets/admin/js/theme.js')) ?: time() }}"></script>

  <!-- Page specific script -->
  <script>
    $(function () {
      //Initialize Select2 Elements
      $('.select2, .select2bs4').select2({
        dir: @json(app()->getLocale() == 'ar' ? 'rtl' : 'ltr')
      });
    })
  </script>
