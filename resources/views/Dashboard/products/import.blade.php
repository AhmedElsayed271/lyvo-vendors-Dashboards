@extends('layouts.admin')

@section('title', trans('admin.Import Products'))

@section('style')
<style>
    .import-dropzone {
        border: 2px dashed #ced4da;
        border-radius: 10px;
        padding: 26px 18px;
        text-align: center;
        background: #f8f9fa;
        transition: border-color .18s ease, background .18s ease;
    }
    .import-dropzone.is-dragover {
        border-color: #007bff;
        background: #eef4ff;
    }
    .import-dropzone i {
        font-size: 38px;
        color: #8a939c;
        margin-bottom: 10px;
    }
    .import-stat {
        border-radius: 10px;
        padding: 12px 14px;
        color: #fff;
        text-align: center;
    }
    .import-stat h3 {
        margin: 0;
        font-size: 22px;
        font-weight: 800;
    }
    .import-stat small {
        opacity: .9;
        font-size: 12px;
    }
    .import-stat-total { background: #6c757d; }
    .import-stat-created { background: #28a745; }
    .import-stat-updated { background: #17a2b8; }
    .import-stat-failed { background: #dc3545; }
    .import-stat-warnings { background: #ffc107; color: #212529; }
    .import-errors-table th,
    .import-errors-table td {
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
            <h1 class="m-0">{{ trans('admin.Import Products') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / <a href="{{route('dashboard.products.index')}}">{{ trans('admin.Products') }}</a> / {{ trans('admin.Import') }}</li>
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
                        <h3 class="card-title">{{ trans('admin.Import products') }}</h3>
                    </div>

                    <form id="import-form" method="post" action="{{ route('dashboard.products.import.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="card-body">
                            <div class="callout callout-info">
                                <h5 class="mb-2"><i class="fas fa-circle-info"></i> {{ trans('admin.Import instructions') }}</h5>
                                <ul class="mb-0 pl-3">
                                    <li>{{ trans('admin.Supported file types: Excel (.xlsx, .xls) or CSV (.csv).') }}</li>
                                    <li>{{ trans('admin.The first row must contain the column headers.') }}</li>
                                    <li>{{ trans('admin.Required columns: sku, title and price. Optional: description, quantity, image_url.') }}</li>
                                    <li>{{ trans('admin.Arabic title and description are optional: title_ar and description_ar.') }}</li>
                                    <li>{{ trans('admin.Source export columns are also supported: name_en, description_en, MainImageLink, productavail, collectionname and refcollectionid.') }}</li>
                                    <li>{{ trans('admin.The template matches the template_lyvo sheet columns.') }}</li>
                                    <li>{{ trans('admin.SKU must be unique per vendor and is used to match uploaded images.') }}</li>
                                    <li>{{ trans('admin.Existing products with the same SKU for the selected vendor will be updated.') }}</li>
                                    <li>{{ trans('admin.Images are imported from image_url when provided.') }}</li>
                                    <li>{{ trans('admin.Maximum 5000 rows per import.') }}</li>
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
                                <label>{{ trans('admin.Import file') }}</label>
                                <div class="import-dropzone" id="import-dropzone">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p class="mb-2">{{ trans('admin.Drag and drop the file here or click to select') }}</p>
                                    <label class="btn btn-outline-primary btn-sm mb-0" for="import-file">
                                        <i class="fas fa-folder-open"></i> {{ trans('admin.Choose file') }}
                                    </label>
                                    <input type="file" name="file" id="import-file" class="d-none" accept=".csv,.xlsx,.xls" required>
                                    <p class="mt-2 mb-0 text-muted" id="import-file-name">{{ trans('admin.No file selected') }}</p>
                                </div>
                            </div>

                            <a href="{{ route('dashboard.products.import.template') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-download"></i> {{ trans('admin.Download template') }}
                            </a>
                        </div>

                        <div class="card-footer">
                            <button type="submit" id="import-submit" class="btn btn-primary">
                                <i class="fas fa-file-import"></i> {{ trans('admin.Import') }}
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
                        <h3 class="card-title">{{ trans('admin.Import result') }}</h3>
                    </div>
                    <div class="card-body" id="import-result">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-chart-simple" style="font-size: 40px;"></i>
                            <p class="mt-2 mb-0">{{ trans('admin.No import has been run yet') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<script type="text/javascript">
    (function () {
        const form = document.getElementById('import-form');
        const fileInput = document.getElementById('import-file');
        const fileName = document.getElementById('import-file-name');
        const dropzone = document.getElementById('import-dropzone');
        const submitBtn = document.getElementById('import-submit');
        const resultBox = document.getElementById('import-result');

        const importUrl = "{{ route('dashboard.products.import.store') }}";
        const csrfToken = "{{ csrf_token() }}";

        const messages = {
            noRows: @json(trans('admin.The file contains no rows')),
            unreadable: @json(trans('admin.Unable to read the file')),
            selectFile: @json(trans('admin.Please select a file to import')),
            failed: @json(trans('admin.Import failed')),
            importing: @json(trans('admin.Importing...')),
            importLabel: @json(trans('admin.Import')),
            resultTitle: @json(trans('admin.Import result')),
            total: @json(trans('admin.Total rows')),
            created: @json(trans('admin.Created')),
            updated: @json(trans('admin.Updated')),
            failedCount: @json(trans('admin.Failed')),
            warnings: @json(trans('admin.Warnings')),
            row: @json(trans('admin.Row')),
            title: @json(trans('admin.Title')),
            message: @json(trans('admin.Message')),
            success: @json(trans('admin.success')),
        };

        const headerMap = {
            'sku': 'sku',
            'code': 'sku',
            'product code': 'sku',
            'sku code': 'sku',
            'كود المنتج': 'sku',
            'رمز المنتج': 'sku',
            'الكود': 'sku',
            'كود': 'sku',
            'title': 'title',
            'name': 'title',
            'product name': 'title',
            'اسم المنتج': 'title',
            'العنوان': 'title',
            'الاسم': 'title',
            'title_ar': 'title_ar',
            'title ar': 'title_ar',
            'name_ar': 'title_ar',
            'name ar': 'title_ar',
            'arabic title': 'title_ar',
            'arabic name': 'title_ar',
            'العنوان بالعربية': 'title_ar',
            'الاسم بالعربية': 'title_ar',
            'اسم المنتج بالعربية': 'title_ar',
            'description': 'description',
            'details': 'description',
            'الوصف': 'description',
            'التفاصيل': 'description',
            'description_ar': 'description_ar',
            'description ar': 'description_ar',
            'arabic description': 'description_ar',
            'الوصف بالعربية': 'description_ar',
            'الوصف العربي': 'description_ar',
            'التفاصيل بالعربية': 'description_ar',
            'price': 'price',
            'السعر': 'price',
            'quantity': 'quantity',
            'qty': 'quantity',
            'stock': 'quantity',
            'الكمية': 'quantity',
            'المخزون': 'quantity',
            'image_url': 'image_url',
            'image url': 'image_url',
            'image': 'image_url',
            'رابط الصورة': 'image_url',
            'الصورة': 'image_url',
            'name_en': 'title',
            'description_en': 'description',
            'mainimagelink': 'image_url',
            'productavail': 'status',
            'status': 'status',
            'collectionname': 'collection_name',
            'collection_name': 'collection_name',
            'collection': 'collection_name',
            'refcollectionid': 'collection_ref_id',
            'collection_ref_id': 'collection_ref_id',
            'collection_id': 'collection_ref_id',
            'productid': 'source_id',
            'product_id': 'source_id',
            'vendorname': 'vendor_name',
            'video_url': 'video_url',
            'video': 'video_url',
            'youtube_url': 'video_url',
            'youtube': 'video_url',
            'vimeo_url': 'video_url',
            'vimeo': 'video_url',
        };

        function escapeHtml(value) {
            return String(value === null || value === undefined ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function setFileName(name) {
            if (fileName) {
                fileName.textContent = name || @json(trans('admin.No file selected'));
            }
        }

        function setLoading(loading) {
            submitBtn.disabled = loading;
            submitBtn.innerHTML = loading
                ? '<i class="fas fa-spinner fa-spin"></i> ' + messages.importing
                : '<i class="fas fa-file-import"></i> ' + messages.importLabel;
        }

        function showError(message) {
            resultBox.innerHTML = '<div class="alert alert-danger mb-0"><i class="fas fa-circle-exclamation"></i> ' + escapeHtml(message) + '</div>';
        }

        function normalizeRow(row) {
            const out = {
                sku: '',
                title: '',
                title_ar: '',
                description: '',
                description_ar: '',
                price: '',
                quantity: '',
                status: '',
                collection_name: '',
                collection_ref_id: '',
                source_id: '',
                vendor_name: '',
                video_url: '',
                image_url: '',
            };

            Object.keys(row).forEach(function (key) {
                const normalizedKey = String(key).replace(/^\uFEFF/, '').trim().toLowerCase();
                const target = headerMap[normalizedKey];

                if (target) {
                    out[target] = row[key];
                }
            });

            return out;
        }

        function isEmptyRow(row) {
            return Object.keys(row).every(function (key) {
                return String(row[key] === null || row[key] === undefined ? '' : row[key]).trim() === '';
            });
        }

        function readFile(file) {
            return new Promise(function (resolve, reject) {
                const reader = new FileReader();

                reader.onload = function (event) {
                    try {
                        if (typeof XLSX === 'undefined') {
                            throw new Error(messages.unreadable);
                        }

                        const data = new Uint8Array(event.target.result);
                        const workbook = XLSX.read(data, { type: 'array' });
                        const sheetName = workbook.SheetNames[0];

                        if (!sheetName) {
                            resolve([]);
                            return;
                        }

                        const rows = XLSX.utils.sheet_to_json(workbook.Sheets[sheetName], {
                            defval: '',
                            raw: true,
                        });

                        const normalized = rows
                            .map(normalizeRow)
                            .filter(function (row) { return !isEmptyRow(row); });

                        resolve(normalized);
                    } catch (error) {
                        reject(new Error(messages.unreadable));
                    }
                };

                reader.onerror = function () {
                    reject(new Error(messages.unreadable));
                };

                reader.readAsArrayBuffer(file);
            });
        }

        function statBox(className, value, label) {
            return '<div class="col-6 mb-2">' +
                '<div class="import-stat ' + className + '">' +
                '<h3>' + value + '</h3>' +
                '<small>' + escapeHtml(label) + '</small>' +
                '</div></div>';
        }

        function renderResult(data) {
            let html = '<div class="row">';
            html += statBox('import-stat-total', data.total, messages.total);
            html += statBox('import-stat-created', data.created, messages.created);
            html += statBox('import-stat-updated', data.updated, messages.updated);
            html += statBox('import-stat-failed', data.failed, messages.failedCount);
            html += '</div>';

            if (data.warnings && data.warnings.length) {
                html += '<div class="alert alert-warning mt-2 mb-2">';
                html += '<strong><i class="fas fa-triangle-exclamation"></i> ' + messages.warnings + ' (' + data.warnings.length + ')</strong>';
                html += '<ul class="mb-0 pl-3 mt-1">';
                data.warnings.forEach(function (warning) {
                    html += '<li>' + messages.row + ' ' + escapeHtml(warning.row) + ': ' + escapeHtml(warning.message) + '</li>';
                });
                html += '</ul></div>';
            }

            if (data.errors && data.errors.length) {
                html += '<div class="table-responsive mt-2">';
                html += '<table class="table table-sm table-bordered import-errors-table mb-0">';
                html += '<thead><tr><th style="width:70px">' + messages.row + '</th><th>' + messages.title + '</th><th>' + messages.message + '</th></tr></thead><tbody>';

                data.errors.forEach(function (error) {
                    html += '<tr>' +
                        '<td>' + escapeHtml(error.row) + '</td>' +
                        '<td>' + escapeHtml(error.title) + '</td>' +
                        '<td class="text-danger">' + escapeHtml(error.message) + '</td>' +
                        '</tr>';
                });

                html += '</tbody></table></div>';
            }

            if (!data.errors || !data.errors.length) {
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

        fileInput.addEventListener('change', function () {
            setFileName(fileInput.files.length ? fileInput.files[0].name : '');
        });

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
                fileInput.files = files;
                setFileName(files[0].name);
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            const file = fileInput.files[0];

            if (!file) {
                showError(messages.selectFile);
                return;
            }

            setLoading(true);
            resultBox.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin" style="font-size: 34px;"></i><p class="mt-2 mb-0">' + escapeHtml(messages.importing) + '</p></div>';

            readFile(file)
                .then(function (rows) {
                    if (!rows.length) {
                        throw new Error(messages.noRows);
                    }

                    const payload = { rows: rows };
                    const vendorSelect = document.getElementById('vendor_id');

                    if (vendorSelect) {
                        payload.vendor_id = vendorSelect.value;
                    }

                    return fetch(importUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });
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
