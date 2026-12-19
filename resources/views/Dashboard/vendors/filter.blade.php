<section class="content">
      <div class="card collapsed-card">
        <div class="card-header">
          <h3 class="card-title">{{ trans('admin.filter') }}</h3>

          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i>
            </button>
          </div>
          <!-- /.card-tools -->
        </div>
        <!-- /.card-header -->
        <div class="card-body">
          <div class="row">
            <div class="col-lg-3">
              @include('components.form.input', [
                  'class' => 'form-control',
                  'name' => 'code',
                  'value' => request('code'),
                  'label' => trans('admin.Code'),
              ])
            </div>

            <div class="col-lg-3">
              @include('components.form.input', [
                  'class' => 'form-control',
                  'name' => 'name',
                  'value' => request('name'),
                  'label' => trans('admin.Name'),
              ])
            </div>

            <div class="col-lg-3">
              @include('components.form.input', [
                  'class' => 'form-control',
                  'name' => 'phone',
                  'value' => request('phone'),
                  'label' => trans('admin.Phone'),
              ])
            </div>

            <div class="col-lg-3">
              <div class="form-group">
                <label>{{ trans('admin.Status') }}</label>
                <select class="form-control" name="status" id="status" style="width: 100%;">
                  <option value="">{{ trans('admin.Select') }}</option>
                  <option value="active" @if (request('status') == 'active') selected @endif>{{ trans('admin.active') }}</option>
                  <option value="suspended" @if (request('status') == 'suspended') selected @endif>{{ trans('admin.suspended') }}</option>
                </select>
              </div>
            </div>
          </div>
        </div>
        <!-- /.card-body -->
      </div>
  </section>
