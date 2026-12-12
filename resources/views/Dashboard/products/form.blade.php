@php
    $translationAr = isset($data) ? $data->translationFor('ar') : null;
    $titleEn = isset($data) ? $data->title : old('title');
    $descriptionEn = isset($data) ? $data->description : old('description');
    $titleAr = old('title_ar', $translationAr ? $translationAr->title : '');
    $descriptionAr = old('description_ar', $translationAr ? $translationAr->description : '');
@endphp

<div class="card-body">
    <div class="row">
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
            <ul class="nav nav-tabs mt-2" id="product-lang-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" id="product-lang-en-tab" data-toggle="tab" href="#product-lang-en"
                        role="tab" aria-controls="product-lang-en" aria-selected="true"
                        data-product-lang-tab data-locale="en">
                        <i class="fas fa-language mr-1"></i> {{ trans('admin.English') }}
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="product-lang-ar-tab" data-toggle="tab" href="#product-lang-ar"
                        role="tab" aria-controls="product-lang-ar" aria-selected="false"
                        data-product-lang-tab data-locale="ar">
                        <i class="fas fa-language mr-1"></i> {{ trans('admin.Arabic') }}
                    </a>
                </li>
            </ul>

            <div class="tab-content border border-top-0 p-3">
                <div class="tab-pane fade show active" id="product-lang-en" role="tabpanel" aria-labelledby="product-lang-en-tab">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label for="product-title-en">{{ trans('admin.Title') }}</label>
                                <input id="product-title-en" class="form-control" type="text" name="title"
                                    value="{{ $titleEn }}" dir="ltr" required>
                                @error('title')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-12">
                            <div class="form-group">
                                <label for="product-description-en">{{ trans('admin.Description') }}</label>
                                <textarea id="product-description-en" class="form-control" name="description"
                                    rows="4" dir="ltr">{{ $descriptionEn }}</textarea>
                                @error('description')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="product-lang-ar" role="tabpanel" aria-labelledby="product-lang-ar-tab">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label for="product-title-ar">{{ trans('admin.Title') }} ({{ trans('admin.Arabic') }})</label>
                                <input id="product-title-ar" class="form-control" type="text" name="title_ar"
                                    value="{{ $titleAr }}" dir="rtl">
                                @error('title_ar')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-12">
                            <div class="form-group">
                                <label for="product-description-ar">{{ trans('admin.Description') }} ({{ trans('admin.Arabic') }})</label>
                                <textarea id="product-description-ar" class="form-control" name="description_ar"
                                    rows="4" dir="rtl">{{ $descriptionAr }}</textarea>
                                @error('description_ar')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-12">
                            <small class="text-muted">{{ trans('admin.Leave the Arabic fields empty to use the English content.') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-12 mt-3">
            @include('Dashboard.products._image_uploader')
        </div>
    </div>
</div>
