  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar user panel (optional) -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        <div class="image">
          <img src="{{auth('user')->user()->getImage()}}" class="img-circle elevation-2" alt="User Image">
        </div>
        <div class="info">
          <a href="#" class="d-block">{{auth('user')->user()->name}}</a>
        </div>
      </div>

      <!-- SidebarSearch Form -->
      <div class="form-inline sidebar-search-group">
        <div class="input-group" data-widget="sidebar-search">
          <input class="form-control form-control-sidebar" type="search" placeholder="{{ trans('admin.search') }}" aria-label="{{ trans('admin.search') }}">
          <div class="input-group-append">
            <button type="button" class="btn btn-sidebar" tabindex="-1">
              <i class="fas fa-search fa-fw"></i>
            </button>
          </div>
        </div>
        <p class="sidebar-search-empty d-none">{{ trans('admin.no_result') }}</p>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->
          <li class="nav-item">
            <a href="{{route('dashboard.home')}}" class="nav-link {{request()->is('*/dashboard')? 'active':''}}">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>
                {{ trans('admin.Dashboard') }}
              </p>
            </a>
          </li>

          @if (auth('user')->user()->isVendor() && auth('user')->user()->canEditStore())
            <li class="nav-item">
              <a href="{{route('dashboard.store.edit')}}" class="nav-link {{request()->routeIs('dashboard.store.*')? 'active':''}}">
                <i class="nav-icon fas fa-store"></i>
                <p>
                  {{ trans('admin.My store') }}
                </p>
              </a>
            </li>
          @endif

          {{-- menu-open --}}
          @if (auth('user')->user()->has_any_permissions(['read-users', 'read-roles']))
            <li class="nav-item {{(request()->routeIs('dashboard.users.*') || request()->routeIs('dashboard.roles.*'))? 'menu-open':''}}">
              <a href="#" class="nav-link">
                <i class="fas fa-user"></i>
                <p>
                  {{ trans('admin.Users Mangement') }}
                </p>
                <i class="right fas fa-chevron-right"></i>
              </a>
              <ul class="nav nav-treeview">
                @if (auth('user')->user()->has_permission('read-users'))
                  <li class="nav-item">
                    <a href="{{route('dashboard.users.index')}}" class="nav-link {{(request()->routeIs('dashboard.users.*'))? 'active':''}}">
                      <i class="far fa-circle nav-icon"></i>
                      <p>{{ trans('admin.Users') }}</p>
                    </a>
                  </li>
                @endif

                @if (auth('user')->user()->has_permission('read-roles'))
                  <li class="nav-item">
                    <a href="{{route('dashboard.roles.index')}}" class="nav-link {{( request()->routeIs('dashboard.roles.*'))? 'active':''}}">
                      <i class="far fa-circle nav-icon"></i>
                      <p>{{ trans('admin.Roles') }} </p>
                    </a>
                  </li>
                @endif
              </ul>
            </li>
          @endif

          @if (auth('user')->user()->has_permission('read-categories'))
            <li class="nav-item">
              <a href="{{route('dashboard.categories.index')}}" class="nav-link {{request()->routeIs('dashboard.categories.*')? 'active':''}}">
                <i class="nav-icon fas fa-tachometer-alt"></i>
                <p>
                  {{ trans('admin.Categories') }}
                </p>
              </a>
            </li>
          @endif

          @if (auth('user')->user()->has_permission('read-collections'))
            <li class="nav-item">
              <a href="{{route('dashboard.collections.index')}}" class="nav-link {{request()->routeIs('dashboard.collections.*')? 'active':''}}">
                <i class="nav-icon fas fa-layer-group"></i>
                <p>
                  {{ trans('admin.Collections') }}
                </p>
              </a>
            </li>
          @endif

          @if (auth('user')->user()->has_permission('read-parent-collections'))
            <li class="nav-item">
              <a href="{{route('dashboard.parent-collections.index')}}" class="nav-link {{request()->routeIs('dashboard.parent-collections.*')? 'active':''}}">
                <i class="nav-icon fas fa-sitemap"></i>
                <p>
                  {{ trans('admin.Parent Collections') }}
                </p>
              </a>
            </li>
          @endif
          
          @if (auth('user')->user()->has_permission('read-vendors'))
            <li class="nav-item">
              <a href="{{route('dashboard.vendors.index')}}" class="nav-link {{request()->routeIs('dashboard.vendors.*')? 'active':''}}">
                <i class="nav-icon fas fa-store"></i>
                <p>
                  {{ trans('admin.Vendors') }}
                </p>
              </a>
            </li>
          @endif

          @if (auth('user')->user()->has_permission('read-products'))
            <li class="nav-item">
              <a href="{{route('dashboard.products.index')}}" class="nav-link {{request()->routeIs('dashboard.products.*')? 'active':''}}">
                <i class="nav-icon fas fa-box-open"></i>
                <p>
                  {{ trans('admin.Products') }}
                </p>
              </a>
            </li>
          @endif

          @if (auth('user')->user()->has_permission('read-product-imports'))
            <li class="nav-item">
              <a href="{{route('dashboard.products.import.history.index')}}" class="nav-link {{request()->routeIs('dashboard.products.import.history.*')? 'active':''}}">
                <i class="nav-icon fas fa-clock-rotate-left"></i>
                <p>
                  {{ trans('admin.Import History') }}
                </p>
              </a>
            </li>
          @endif

          @if (auth('user')->user()->has_permission('create-products') && !auth('user')->user()->isVendor())
            <li class="nav-item">
              <a href="{{route('dashboard.sync.index')}}" class="nav-link {{request()->routeIs('dashboard.sync.*')? 'active':''}}">
                <i class="nav-icon fas fa-arrows-rotate"></i>
                <p>
                  {{ trans('admin.External System Sync') }}
                </p>
              </a>
            </li>
          @endif

          @if (auth('user')->user()->has_permission('read-settings'))
            <li class="nav-item">
              <a href="{{route('dashboard.settings.edit')}}" class="nav-link {{request()->routeIs('dashboard.settings.*')? 'active':''}}">
                <i class="nav-icon fas fa-tachometer-alt"></i>
                <p>
                  {{ trans('admin.Settings') }}
                </p>
              </a>
            </li>
          @endif
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>