<div class="card-body">
    <div class="row">
        @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
            <div class="col-lg-6">
                @include('components.form.input', [
                    'type' => 'text',
                    'class' => 'form-control',
                    'attribute' => 'required',
                    'name' => "{$localeCode}[name]",
                    'value' => old("{$localeCode}.name", isset($data) ? optional($data->translate($localeCode))->name : ''),
                    'label' => trans('admin.name') . " ({$properties['native']})",
                ])
            </div>
        @endforeach

        <div class="col-lg-6">
            @include('components.form.select', [
                'collection' => $categories,
                'index' => 'id',
                'select' => isset($data) ? $data->category_id : old('category_id'),
                'name' => 'category_id',
                'label' => trans('admin.Category'),
                'class' => 'form-control select2',
                'firstDisabled' => true,
                'attribute' => 'required',
                'display' => 'name',
            ])
        </div>

        <div class="col-lg-6">
            <div class="form-group">
                <label>{{ trans('admin.Status') }}</label>
                <select name="status" class="form-control">
                    <option value="1" {{ (int) old('status', $data->status ?? 1) === 1 ? 'selected' : '' }}>{{ trans('admin.Active') }}</option>
                    <option value="0" {{ (int) old('status', $data->status ?? 1) === 0 ? 'selected' : '' }}>{{ trans('admin.Inactive') }}</option>
                </select>
                @error('status')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</div>
