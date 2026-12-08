@extends('layouts.admin')

@section('title', trans('admin.Upload product images'))

@section('style')
<style>
    .images-dropzone {
        border: 2px dashed #ced4da;
        border-radius: 10px;
        padding: 26px 18px;
        text-align: center;
        background: #f8f9fa;
        transition: border-color .18s ease, background .18s ease;
    }
    .images-dropzone.is-dragover {
        border-color: #007bff;
        background: #eef4ff;
    }
    .images-dropzone i {
        font-size: 38px;
        color: #8a939c;
        margin-bottom: 10px;
    }
    .selected-files {
        max-height: 220px;
        overflow-y: auto;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 8px 12px;
        background: #fff;
    }
    .selected-files:empty {
        display: none;
    }
    .selected-files li {
        font-size: 13px;
        padding: 3px 0;
        border-bottom: 1px dashed #f0f2f4;
        word-break: break-all;
    }
    .selected-files li:last-child {
        border-bottom: 0;
    }
    .upload-stat {
        border-radius: 10px;
        padding: 12px 14px;
        color: #fff;
        text-align: center;
    }
    .upload-stat h3 {
        margin: 0;
        font-size: 22px;
        font-weight: 800;
    }
    .upload-stat small {
        opacity: .9;
        font-size: 12px;
    }
    .upload-stat-total { background: #6c757d; }
    .upload-stat-uploaded { background: #28a745; }
    .upload-stat-failed { background: #dc3545; }
    .upload-results-table th,
    .upload-results-table td {
        font-size: 13px;
        vertical-align: middle;
    }
</style>
@endsection

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Upload product images') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / <a href="{{route('dashboard.products.index')}}">{{ trans('admin.Products') }}</a> / {{ trans('admin.Upload product images') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <section class="content">
        <div class="row">
            <div class="col-lg-8">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Upload product images') }}</h3>
                    </div>

                    <form id="images-form" method="post" action="{{ route('dashboard.products.images.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="card-body">
                            <div class="callout callout-info">
                                <h5 class="mb-2"><i class="fas fa-circle-info"></i> {{ trans('admin.Image upload instructions') }}</h5>
                                <ul class="mb-0 pl-3">
                                    <li>{{ trans('admin.Name every image file with the product SKU. Example: SKU-1001.jpg') }}</li>
                                    <li>{{ trans('admin.For multiple images use SKU_1.jpg, SKU_2.jpg, SKU_3.jpg ...') }}</li>
                                    <li>{{ trans('admin.Allowed types: jpg, jpeg, png, gif, webp, bmp. Max 4 MB per image.') }}</li>
                                    <li>{{ trans('admin.Existing product images are kept. If a product has no primary image, the first uploaded one becomes primary.') }}</li>
                                </ul>
                            </div>

                            @if ($vendors->count())
                                <div class="form-group">
                                    @include('components.form.select', [
                                        'collection' => $vendors,
                                        'index' => 'id',
                                        'select' => old('vendor_id'),
                                        'name' => 'vendor_id',
                                        'label' => trans('admin.Vendor'),
                                        'class' => 'form-control select2',
                                        'id' => 'vendor_id',
                                        'display' => 'name',
                                        'firstDisabled' => true,
                                        'attribute' => 'required',
                                    ])
                                </div>
                            @endif

                            <div class="form-group">
                                <label>{{ trans('admin.Product images') }}</label>
                                <div class="images-dropzone" id="images-dropzone">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p class="mb-2">{{ trans('admin.Drag and drop images here or click to select') }}</p>
                                    <label class="btn btn-outline-primary btn-sm mb-0" for="images-input">
                                        <i class="fas fa-folder-open"></i> {{ trans('admin.Choose images') }}
                                    </label>
                                    <input type="file" name="images[]" id="images-input" class="d-none" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp" multiple required>
                                </div>
                                <ul class="selected-files list-unstyled mt-3 mb-0" id="selected-files"></ul>
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" id="images-submit" class="btn btn-primary">
                                <i class="fas fa-upload"></i> {{ trans('admin.Upload images') }}
                            </button>
                            <a href="{{ route('dashboard.products.index') }}" class="btn btn-default">
                                {{ trans('admin.Cancel') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Upload result') }}</h3>
                    </div>
                    <div class="card-body" id="images-result">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-images" style="font-size: 40px;"></i>
                            <p class="mt-2 mb-0">{{ trans('admin.No images uploaded yet') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
<script type="text/javascript">
    (function () {
        const form = document.getElementById('images-form');
        const input = document.getElementById('images-input');
        const dropzone = document.getElementById('images-dropzone');
        const selectedList = document.getElementById('selected-files');
        const submitBtn = document.getElementById('images-submit');
        const resultBox = document.getElementById('images-result');

        const uploadUrl = "{{ route('dashboard.products.images.store') }}";
        const csrfToken = "{{ csrf_token() }}";

        const messages = {
            selectImages: @json(trans('admin.Please select at least one image')),
            uploading: @json(trans('admin.Uploading...')),
            uploadLabel: @json(trans('admin.Upload images')),
            failed: @json(trans('admin.Upload failed')),
            total: @json(trans('admin.Total files')),
            uploaded: @json(trans('admin.Uploaded')),
            failedCount: @json(trans('admin.Failed')),
            file: @json(trans('admin.File')),
            product: @json(trans('admin.Product')),
            sku: @json(trans('admin.SKU')),
            message: @json(trans('admin.Message')),
            success: @json(trans('admin.success')),
        };

        function escapeHtml(value) {
            return String(value === null || value === undefined ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function setLoading(loading) {
            submitBtn.disabled = loading;
            submitBtn.innerHTML = loading
                ? '<i class="fas fa-spinner fa-spin"></i> ' + messages.uploading
                : '<i class="fas fa-upload"></i> ' + messages.uploadLabel;
        }

        function showError(message) {
            resultBox.innerHTML = '<div class="alert alert-danger mb-0"><i class="fas fa-circle-exclamation"></i> ' + escapeHtml(message) + '</div>';
        }

        function renderSelectedFiles() {
            const files = input.files;

            selectedList.innerHTML = '';

            if (!files || !files.length) {
                return;
            }

            Array.prototype.forEach.call(files, function (file) {
                const li = document.createElement('li');
                li.textContent = file.name;
                selectedList.appendChild(li);
            });
        }

        function statBox(className, value, label) {
            return '<div class="col-4 mb-2">' +
                '<div class="upload-stat ' + className + '">' +
                '<h3>' + value + '</h3>' +
                '<small>' + escapeHtml(label) + '</small>' +
                '</div></div>';
        }

        function renderResult(data) {
            let html = '<div class="row">';
            html += statBox('upload-stat-total', data.total, messages.total);
            html += statBox('upload-stat-uploaded', data.uploaded, messages.uploaded);
            html += statBox('upload-stat-failed', data.failed, messages.failedCount);
            html += '</div>';

            if (data.results && data.results.length) {
                html += '<div class="table-responsive mt-2">';
                html += '<table class="table table-sm table-bordered upload-results-table mb-0">';
                html += '<thead><tr><th>' + messages.file + '</th><th>' + messages.product + '</th><th>' + messages.message + '</th></tr></thead><tbody>';

                data.results.forEach(function (item) {
                    const isFailed = item.status === 'failed';

                    html += '<tr class="' + (isFailed ? 'table-danger' : '') + '">' +
                        '<td>' + escapeHtml(item.file) + '</td>' +
                        '<td>' + escapeHtml(item.product || '') + (item.sku ? '<br><small class="text-muted">' + escapeHtml(item.sku) + '</small>' : '') + '</td>' +
                        '<td class="' + (isFailed ? 'text-danger' : 'text-success') + '">' + escapeHtml(item.message) + '</td>' +
                        '</tr>';
                });

                html += '</tbody></table></div>';
            }

            if (!data.failed) {
                html += '<div class="alert alert-success mt-2 mb-0"><i class="fas fa-circle-check"></i> ' + escapeHtml(messages.success) + '</div>';
            }

            resultBox.innerHTML = html;
        }

        function showValidationErrors(errors) {
            let html = '<div class="alert alert-danger mb-0"><strong>' + escapeHtml(messages.failed) + '</strong><ul class="mb-0 pl-3 mt-1">';

            Object.keys(errors).forEach(function (key) {
                errors[key].forEach(function (message) {
                    html += '<li>' + escapeHtml(message) + '</li>';
                });
            });

            html += '</ul></div>';
            resultBox.innerHTML = html;
        }

        input.addEventListener('change', renderSelectedFiles);

        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', function (event) {
            const files = event.dataTransfer.files;

            if (files && files.length) {
                input.files = files;
                renderSelectedFiles();
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!input.files || !input.files.length) {
                showError(messages.selectImages);
                return;
            }

            const formData = new FormData();
            const vendorSelect = document.getElementById('vendor_id');

            Array.prototype.forEach.call(input.files, function (file) {
                formData.append('images[]', file);
            });

            if (vendorSelect) {
                formData.append('vendor_id', vendorSelect.value);
            }

            setLoading(true);
            resultBox.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin" style="font-size: 34px;"></i><p class="mt-2 mb-0">' + escapeHtml(messages.uploading) + '</p></div>';

            fetch(uploadUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { response: response, data: data };
                    });
                })
                .then(function (result) {
                    if (!result.response.ok) {
                        if (result.response.status === 422 && result.data.errors) {
                            showValidationErrors(result.data.errors);
                            return;
                        }

                        throw new Error(result.data.message || messages.failed);
                    }

                    renderResult(result.data);
                })
                .catch(function (error) {
                    showError(error.message || messages.failed);
                })
                .finally(function () {
                    setLoading(false);
                });
        });
    })();
</script>
@endsection
