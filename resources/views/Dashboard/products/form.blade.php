<div class="card-body">
    <div class="row">
        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'attribute' => 'required',
                'name' => 'title',
                'value' => isset($data) ? $data->title : old('title'),
                'label' => trans('admin.Title'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'class' => 'form-control',
                'attribute' => 'required',
                'name' => 'sku',
                'value' => isset($data) ? $data->sku : old('sku'),
                'label' => trans('admin.SKU'),
            ])
        </div>

        @if ($vendors->count())
            <div class="col-lg-6">
                @include('components.form.select', [
                    'collection' => $vendors,
                    'index' => 'id',
                    'select' => isset($data) ? $data->vendor_id : old('vendor_id'),
                    'name' => 'vendor_id',
                    'label' => trans('admin.Vendor'),
                    'class' => 'form-control select2',
                    'firstDisabled' => true,
                    'attribute' => 'required',
                    'display' => 'name',
                ])
            </div>
        @endif

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'number',
                'class' => 'form-control',
                'attribute' => 'required step=0.01 min=0',
                'name' => 'price',
                'value' => isset($data) ? $data->price : old('price'),
                'label' => trans('admin.Price'),
            ])
        </div>

        <div class="col-lg-6">
            @include('components.form.input', [
                'type' => 'number',
                'class' => 'form-control',
                'attribute' => 'required min=0',
                'name' => 'quantity',
                'value' => isset($data) ? $data->quantity : old('quantity'),
                'label' => trans('admin.Quantity'),
            ])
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
            @include('Dashboard.products._image_uploader')
        </div>
    </div>
</div>
