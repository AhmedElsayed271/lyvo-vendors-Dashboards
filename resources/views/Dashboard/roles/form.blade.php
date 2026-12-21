@php
    $oldPermissions = old('permissions');
@endphp

<div class="card-body">
    <div class="row">
        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'name' => "name",
                'label' => trans('admin.Name'),
                'value' => isset($data) ? $data->name : old('name'),
                'attribute' => 'required',
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'name' => "description",
                'label' => trans('admin.Description'),
                'value' => isset($data) ? $data->description : old('description'),
                'attribute' => 'required',
            ])
        </div>
    </div>

    <div class="d-flex justify-content-end mb-2">
        <div class="form-check mb-0">
            <input type="checkbox" class="form-check-input" id="select-all-permissions">
            <label class="form-check-label" for="select-all-permissions">{{ trans('admin.Select all permissions') }}</label>
        </div>
    </div>

    <div class="row">
        @foreach (config('global.roles') as $key => $values)
            <div class="col-lg-3">
                <div class="card card-primary permission-group-card" data-permission-group="{{ $key }}">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">{{$key}}</h3>
                        <div class="form-check mb-0">
                            <input type="checkbox" class="form-check-input permission-group-toggle" id="select-all-{{ $key }}" data-group="{{ $key }}">
                            <label class="form-check-label small" for="select-all-{{ $key }}">{{ trans('admin.Select all') }}</label>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        @foreach ($values as $value)
                            @php
                                $permissionName = $value . '-' . $key;
                                $isChecked = $oldPermissions !== null
                                    ? in_array($permissionName, (array) $oldPermissions, true)
                                    : (isset($data) && $data->hasPermission($permissionName));
                            @endphp
                            @include('components.form.checkbox', [
                                'class' => 'form-control',
                                'label' => $value,
                                'tag' => $permissionName,
                                'value' => $permissionName,
                                'name' => 'permissions[]',
                                'attribute' => $isChecked ? 'checked' : '',
                            ])
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var globalToggle = document.getElementById('select-all-permissions');
        var groupCards = Array.prototype.slice.call(document.querySelectorAll('.permission-group-card'));

        function boxesInGroup(card) {
            return Array.prototype.slice.call(card.querySelectorAll('input[name="permissions[]"]'));
        }

        function allBoxes() {
            return Array.prototype.slice.call(document.querySelectorAll('input[name="permissions[]"]'));
        }

        function syncGroup(card) {
            var toggle = card.querySelector('.permission-group-toggle');
            var boxes = boxesInGroup(card);

            if (!toggle || !boxes.length) {
                return;
            }

            toggle.checked = boxes.every(function (box) { return box.checked; });
            toggle.indeterminate = !toggle.checked && boxes.some(function (box) { return box.checked; });
        }

        function syncGlobal() {
            if (!globalToggle) {
                return;
            }

            var boxes = allBoxes();
            globalToggle.checked = boxes.length > 0 && boxes.every(function (box) { return box.checked; });
            globalToggle.indeterminate = !globalToggle.checked && boxes.some(function (box) { return box.checked; });
        }

        groupCards.forEach(function (card) {
            var toggle = card.querySelector('.permission-group-toggle');

            if (toggle) {
                toggle.addEventListener('change', function () {
                    boxesInGroup(card).forEach(function (box) {
                        box.checked = toggle.checked;
                    });
                    toggle.indeterminate = false;
                    syncGlobal();
                });
            }

            boxesInGroup(card).forEach(function (box) {
                box.addEventListener('change', function () {
                    syncGroup(card);
                    syncGlobal();
                });
            });

            syncGroup(card);
        });

        if (globalToggle) {
            globalToggle.addEventListener('change', function () {
                var checked = globalToggle.checked;

                allBoxes().forEach(function (box) {
                    box.checked = checked;
                });

                groupCards.forEach(function (card) {
                    var toggle = card.querySelector('.permission-group-toggle');

                    if (toggle) {
                        toggle.checked = checked;
                        toggle.indeterminate = false;
                    }
                });

                globalToggle.indeterminate = false;
            });
        }

        syncGlobal();
    });
</script>
