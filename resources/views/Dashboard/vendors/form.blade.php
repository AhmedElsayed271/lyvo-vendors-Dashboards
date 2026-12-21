@php
    $vendorPermissions = isset($data) && $data->user ? $data->user->permissions->pluck('name')->all() : [];
    $allStoreChecked = (bool) old('can_edit_store', in_array('update-store', $vendorPermissions));
@endphp

<div class="card-body">
    <div class="row">
        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'name' => "code",
                'value' => isset($data) ? $data->code : trans('admin.Auto generated'),
                'label' => trans('admin.Code'),
                'attribute' => 'readonly',
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'attribute' => 'required',
                'name' => "name",
                'value' => isset($data) ? $data->name : old('name'),
                'label' => trans('admin.Name'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'email',
                'class' => 'form-control',
                'attribute' => 'required',
                'name' => "email",
                'value' => isset($data) && $data->user ? $data->user->email : old('email'),
                'label' => trans('admin.Email'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'name' => "phone",
                'value' => isset($data) ? $data->phone : old('phone'),
                'label' => trans('admin.Phone'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'password',
                'class' => 'form-control',
                'name' => "password",
                'value' => old('password'),
                'label' => trans('admin.Password') . (isset($data) ? ' (' . trans('admin.leave blank to keep current') . ')' : ''),
                'attribute' => isset($data) ? '' : 'required',
            ])
        </div>

        <div class="col-lg-6">
            <div class="form-group">
                <label>{{ trans('admin.Status') }}</label>
                <select class="form-control" name="status" required>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @if (old('status', isset($data) ? $data->status : 'active') == $value) selected @endif>{{ trans('admin.' . $label) }}</option>
                    @endforeach
                </select>
                @error('status')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="col-lg-6">
            <div class="form-group">
                <label>{{ trans('admin.Logo') }}</label>
                <input type="file" name="logo" class="form-control" accept="image/*">
                @if (isset($data) && $data->getLogoUrl())
                    <img src="{{ $data->getLogoUrl() }}" alt="{{ trans('admin.Logo') }}" style="height: 60px; margin-top: 8px; border-radius: 6px;">
                @endif
                @error('logo')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="col-lg-12">
            <div class="form-group">
                <label>{{ trans('admin.Description') }}</label>
                <textarea class="form-control" name="description" rows="4">{{ isset($data) ? $data->description : old('description') }}</textarea>
                @error('description')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="col-lg-12">
            <div class="card card-outline card-info">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ trans('admin.Products permissions') }}</h3>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="select-all-product-permissions">
                        <label class="form-check-label small" for="select-all-product-permissions">{{ trans('admin.Select all') }}</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" checked disabled>
                        <label class="form-check-label">{{ trans('admin.view products') }}</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input product-permission" type="checkbox" name="can_create_products" value="1" id="can_create_products"
                            @if (old('can_create_products', in_array('create-products', $vendorPermissions))) checked @endif>
                        <label class="form-check-label" for="can_create_products">{{ trans('admin.create products') }}</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input product-permission" type="checkbox" name="can_edit_products" value="1" id="can_edit_products"
                            @if (old('can_edit_products', in_array('update-products', $vendorPermissions))) checked @endif>
                        <label class="form-check-label" for="can_edit_products">{{ trans('admin.edit products') }}</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input product-permission" type="checkbox" name="can_delete_products" value="1" id="can_delete_products"
                            @if (old('can_delete_products', in_array('delete-products', $vendorPermissions))) checked @endif>
                        <label class="form-check-label" for="can_delete_products">{{ trans('admin.delete products') }}</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12">
            <div class="card card-outline card-info">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ trans('admin.Store permissions') }}</h3>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="select-all-store-permissions">
                        <label class="form-check-label small" for="select-all-store-permissions">{{ trans('admin.Select all') }}</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="can_edit_store" value="1" id="can_edit_store"
                            @if ($allStoreChecked) checked @endif>
                        <label class="form-check-label" for="can_edit_store">{{ trans('admin.All store permissions') }}</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input store-part-permission" type="checkbox" name="can_edit_store_logo" value="1" id="can_edit_store_logo"
                            @if (old('can_edit_store_logo', $allStoreChecked || in_array('update-store-logo', $vendorPermissions))) checked @endif>
                        <label class="form-check-label" for="can_edit_store_logo">{{ trans('admin.Edit store logo') }}</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input store-part-permission" type="checkbox" name="can_edit_store_phone" value="1" id="can_edit_store_phone"
                            @if (old('can_edit_store_phone', $allStoreChecked || in_array('update-store-phone', $vendorPermissions))) checked @endif>
                        <label class="form-check-label" for="can_edit_store_phone">{{ trans('admin.Edit store phone') }}</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input store-part-permission" type="checkbox" name="can_edit_store_description" value="1" id="can_edit_store_description"
                            @if (old('can_edit_store_description', $allStoreChecked || in_array('update-store-description', $vendorPermissions))) checked @endif>
                        <label class="form-check-label" for="can_edit_store_description">{{ trans('admin.Edit store description') }}</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var productToggle = document.getElementById('select-all-product-permissions');
        var productCheckboxes = Array.prototype.slice.call(document.querySelectorAll('.product-permission'));

        function syncProductToggle() {
            if (!productToggle || !productCheckboxes.length) {
                return;
            }

            productToggle.checked = productCheckboxes.every(function (checkbox) {
                return checkbox.checked;
            });
            productToggle.indeterminate = !productToggle.checked && productCheckboxes.some(function (checkbox) {
                return checkbox.checked;
            });
        }

        if (productToggle) {
            productToggle.addEventListener('change', function () {
                productCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = productToggle.checked;
                });
                productToggle.indeterminate = false;
            });
        }

        productCheckboxes.forEach(function (checkbox) {
            checkbox.addEventListener('change', syncProductToggle);
        });

        syncProductToggle();

        var allCheckbox = document.getElementById('can_edit_store');
        var storeToggle = document.getElementById('select-all-store-permissions');
        var partCheckboxes = Array.prototype.slice.call(document.querySelectorAll('.store-part-permission'));

        function syncStoreToggle() {
            if (!storeToggle || !partCheckboxes.length) {
                return;
            }

            storeToggle.checked = partCheckboxes.every(function (checkbox) {
                return checkbox.checked;
            });
            storeToggle.indeterminate = !storeToggle.checked && partCheckboxes.some(function (checkbox) {
                return checkbox.checked;
            });
        }

        if (allCheckbox && partCheckboxes.length) {
            allCheckbox.addEventListener('change', function () {
                partCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = allCheckbox.checked;
                });
                syncStoreToggle();
            });

            partCheckboxes.forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    allCheckbox.checked = partCheckboxes.every(function (item) {
                        return item.checked;
                    });
                    syncStoreToggle();
                });
            });
        }

        if (storeToggle) {
            storeToggle.addEventListener('change', function () {
                if (allCheckbox) {
                    allCheckbox.checked = storeToggle.checked;
                }
                partCheckboxes.forEach(function (checkbox) {
                    checkbox.checked = storeToggle.checked;
                });
                storeToggle.indeterminate = false;
            });
        }

        syncStoreToggle();
    });
</script>
