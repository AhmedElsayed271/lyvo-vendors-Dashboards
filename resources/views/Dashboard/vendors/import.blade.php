@extends('layouts.admin')

@section('title', trans('admin.Import Vendors'))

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
    .preview-scroll {
        max-height: 380px;
        overflow: auto;
    }
</style>
@endsection

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Import Vendors') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / <a href="{{route('dashboard.vendors.index')}}">{{ trans('admin.Vendors') }}</a> / {{ trans('admin.Import') }}</li>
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
                        <h3 class="card-title">{{ trans('admin.Import vendors') }}</h3>
                    </div>

                    <form id="import-form" method="post" action="{{ route('dashboard.vendors.import.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="card-body">
                            <div class="callout callout-info">
                                <h5 class="mb-2"><i class="fas fa-circle-info"></i> {{ trans('admin.Import instructions') }}</h5>
                                <ul class="mb-0 pl-3">
                                    <li>{{ trans('admin.Supported file types: Excel (.xlsx, .xls) or CSV (.csv).') }}</li>
                                    <li>{{ trans('admin.The first row must contain the column headers.') }}</li>
                                    <li>{{ trans('admin.Vendor template columns: vendorname, phone, email, address, Is_visible.') }}</li>
                                    <li>{{ trans('admin.Vendor codes are generated automatically starting from 1001.') }}</li>
                                    <li>{{ trans('admin.Existing vendors with the same email or username will be updated.') }}</li>
                                    <li>{{ trans('admin.A random password is generated for each new vendor and shown in the import result.') }}</li>
                                    <li>{{ trans('admin.Maximum 5000 rows per import.') }}</li>
                                </ul>
                            </div>

                            <div class="form-group">
                                <label>{{ trans('admin.Import file') }}</label>
                                <div class="import-dropzone" id="import-dropzone">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p class="mb-2">{{ trans('admin.Drag and drop the file here or click to select') }}</p>
                                    <label class="btn btn-outline-primary btn-sm mb-0" for="import-file">
                                        <i class="fas fa-folder-open"></i> {{ trans('admin.Choose file') }}
                                    </label>
                                    <input type="file" name="file" id="import-file" class="d-none" accept=".csv,.xlsx,.xls">
                                    <p class="mt-2 mb-0 text-muted" id="import-file-name">{{ trans('admin.No file selected') }}</p>
                                </div>
                            </div>

                            <a href="{{ route('dashboard.vendors.import.template') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-download"></i> {{ trans('admin.Download template') }}
                            </a>
                        </div>

                        <div class="card-footer">
                            <button type="button" id="preview-btn" class="btn btn-primary">
                                <i class="fas fa-eye"></i> {{ trans('admin.Preview') }}
                            </button>
                            <button type="button" id="confirm-btn" class="btn btn-success" style="display: none;">
                                <i class="fas fa-circle-check"></i> {{ trans('admin.Confirm import') }}
                            </button>
                            <a href="{{ route('dashboard.vendors.index') }}" class="btn btn-default">
                                {{ trans('admin.Cancel') }}
                            </a>
                        </div>
                    </form>
                </div>

                <div class="card" id="preview-card" style="display: none;">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Preview') }}</h3>
                    </div>
                    <div class="card-body">
                        <div id="preview-stats" class="mb-3"></div>
                        <div class="table-responsive preview-scroll">
                            <table class="table table-sm table-bordered import-errors-table mb-0">
                                <thead>
                                <tr>
                                    <th>{{ trans('admin.Row') }}</th>
                                    <th>{{ trans('admin.Code') }}</th>
                                    <th>{{ trans('admin.Name') }}</th>
                                    <th>{{ trans('admin.Phone') }}</th>
                                    <th>{{ trans('admin.Username') }}</th>
                                    <th>{{ trans('admin.Status') }}</th>
                                    <th>{{ trans('admin.Action') }}</th>
                                    <th>{{ trans('admin.Note') }}</th>
                                </tr>
                                </thead>
                                <tbody id="preview-body"></tbody>
                            </table>
                        </div>
                    </div>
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
        const previewBtn = document.getElementById('preview-btn');
        const confirmBtn = document.getElementById('confirm-btn');
        const resultBox = document.getElementById('import-result');
        const previewCard = document.getElementById('preview-card');
        const previewStats = document.getElementById('preview-stats');
        const previewBody = document.getElementById('preview-body');

        const previewUrl = "{{ route('dashboard.vendors.import.preview') }}";
        const importUrl = "{{ route('dashboard.vendors.import.store') }}";
        const csrfToken = "{{ csrf_token() }}";

        let parsedRows = [];

        const messages = {
            noRows: @json(trans('admin.The file contains no rows')),
            unreadable: @json(trans('admin.Unable to read the file')),
            selectFile: @json(trans('admin.Please select a file to import')),
            failed: @json(trans('admin.Import failed')),
            importing: @json(trans('admin.Importing...')),
            previewing: @json(trans('admin.Previewing...')),
            preview: @json(trans('admin.Preview')),
            confirmImport: @json(trans('admin.Confirm import')),
            resultTitle: @json(trans('admin.Import result')),
            total: @json(trans('admin.Total rows')),
            created: @json(trans('admin.Created')),
            updated: @json(trans('admin.Updated')),
            failedCount: @json(trans('admin.Failed')),
            warnings: @json(trans('admin.Warnings')),
            row: @json(trans('admin.Row')),
            name: @json(trans('admin.Name')),
            message: @json(trans('admin.Message')),
            success: @json(trans('admin.success')),
            newLabel: @json(trans('admin.New')),
            updateLabel: @json(trans('admin.Update')),
            errorLabel: @json(trans('admin.Failed')),
            generatedPasswords: @json(trans('admin.Generated passwords')),
            noFile: @json(trans('admin.No file selected')),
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
                fileName.textContent = name || messages.noFile;
            }
        }

        function showError(message) {
            resultBox.innerHTML = '<div class="alert alert-danger mb-0"><i class="fas fa-circle-exclamation"></i> ' + escapeHtml(message) + '</div>';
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

                        resolve(rows.filter(function (row) { return !isEmptyRow(row); }));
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

        function postJson(url, payload) {
            return fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            }).then(function (response) {
                return response.json().then(function (data) {
                    return { response: response, data: data };
                });
            });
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

        function actionBadge(action) {
            if (action === 'create') {
                return '<span class="badge badge-success">' + escapeHtml(messages.newLabel) + '</span>';
            }
            if (action === 'update') {
                return '<span class="badge badge-info">' + escapeHtml(messages.updateLabel) + '</span>';
            }
            return '<span class="badge badge-danger">' + escapeHtml(messages.errorLabel) + '</span>';
        }

        function renderPreview(data) {
            let stats = '<div class="row">';
            stats += statBox('import-stat-total', data.total, messages.total);
            stats += statBox('import-stat-created', data.create, messages.created);
            stats += statBox('import-stat-updated', data.update, messages.updated);
            stats += statBox('import-stat-failed', data.failed, messages.failedCount);
            stats += '</div>';
            previewStats.innerHTML = stats;

            let rows = '';
            (data.rows || []).forEach(function (row) {
                const noteClass = row.action === 'error' ? 'text-danger' : 'text-muted';
                rows += '<tr>' +
                    '<td>' + escapeHtml(row.row) + '</td>' +
                    '<td>' + escapeHtml(row.code || '-') + '</td>' +
                    '<td>' + escapeHtml(row.name) + '</td>' +
                    '<td>' + escapeHtml(row.phone || '') + '</td>' +
                    '<td>' + escapeHtml(row.username || row.email || '') + '</td>' +
                    '<td>' + escapeHtml(row.status) + '</td>' +
                    '<td>' + actionBadge(row.action) + '</td>' +
                    '<td class="' + noteClass + '">' + escapeHtml(row.message || '') + '</td>' +
                    '</tr>';
            });
            previewBody.innerHTML = rows;

            previewCard.style.display = '';
            confirmBtn.style.display = (data.create + data.update) > 0 ? '' : 'none';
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
                html += '<strong><i class="fas fa-triangle-exclamation"></i> ' + escapeHtml(messages.warnings) + ' (' + data.warnings.length + ')</strong>';
                html += '<ul class="mb-0 pl-3 mt-1">';
                data.warnings.forEach(function (warning) {
                    html += '<li>' + escapeHtml(messages.row) + ' ' + escapeHtml(warning.row) + ': ' + escapeHtml(warning.message) + '</li>';
                });
                html += '</ul></div>';
            }

            if (data.credentials && data.credentials.length) {
                html += '<div class="alert alert-info mt-2 mb-2"><strong><i class="fas fa-key"></i> ' + escapeHtml(messages.generatedPasswords) + '</strong>';
                html += '<div class="table-responsive mt-2"><table class="table table-sm table-bordered import-errors-table mb-0">';
                html += '<thead><tr><th>' + escapeHtml(messages.row) + '</th><th>' + escapeHtml(@json(trans('admin.Code'))) + '</th><th>' + escapeHtml(@json(trans('admin.Username'))) + '</th><th>' + escapeHtml(@json(trans('admin.Password'))) + '</th></tr></thead><tbody>';
                data.credentials.forEach(function (cred) {
                    html += '<tr>' +
                        '<td>' + escapeHtml(cred.row) + '</td>' +
                        '<td>' + escapeHtml(cred.code) + '</td>' +
                        '<td>' + escapeHtml(cred.username) + '</td>' +
                        '<td><code>' + escapeHtml(cred.password) + '</code></td>' +
                        '</tr>';
                });
                html += '</tbody></table></div></div>';
            }

            if (data.errors && data.errors.length) {
                html += '<div class="table-responsive mt-2">';
                html += '<table class="table table-sm table-bordered import-errors-table mb-0">';
                html += '<thead><tr><th style="width:60px">' + escapeHtml(messages.row) + '</th><th>' + escapeHtml(messages.name) + '</th><th>' + escapeHtml(messages.message) + '</th></tr></thead><tbody>';
                data.errors.forEach(function (error) {
                    html += '<tr>' +
                        '<td>' + escapeHtml(error.row) + '</td>' +
                        '<td>' + escapeHtml(error.name) + '</td>' +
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

        function setPreviewLoading(loading) {
            previewBtn.disabled = loading;
            previewBtn.innerHTML = loading
                ? '<i class="fas fa-spinner fa-spin"></i> ' + escapeHtml(messages.previewing)
                : '<i class="fas fa-eye"></i> ' + escapeHtml(messages.preview);
        }

        function setConfirmLoading(loading) {
            confirmBtn.disabled = loading;
            confirmBtn.innerHTML = loading
                ? '<i class="fas fa-spinner fa-spin"></i> ' + escapeHtml(messages.importing)
                : '<i class="fas fa-circle-check"></i> ' + escapeHtml(messages.confirmImport);
        }

        fileInput.addEventListener('change', function () {
            setFileName(fileInput.files.length ? fileInput.files[0].name : '');
            parsedRows = [];
            confirmBtn.style.display = 'none';
            previewCard.style.display = 'none';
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
                parsedRows = [];
                confirmBtn.style.display = 'none';
                previewCard.style.display = 'none';
            }
        });

        previewBtn.addEventListener('click', function () {
            const file = fileInput.files[0];

            if (!file) {
                showError(messages.selectFile);
                return;
            }

            setPreviewLoading(true);
            resultBox.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin" style="font-size: 34px;"></i><p class="mt-2 mb-0">' + escapeHtml(messages.previewing) + '</p></div>';

            readFile(file)
                .then(function (rows) {
                    if (!rows.length) {
                        throw new Error(messages.noRows);
                    }

                    parsedRows = rows;

                    return postJson(previewUrl, { rows: parsedRows });
                })
                .then(function (result) {
                    if (result.response.status === 422 && result.data.errors) {
                        showValidationErrors(result.data.errors);
                        return;
                    }

                    if (!result.response.ok) {
                        throw new Error(result.data.message || messages.failed);
                    }

                    renderPreview(result.data);
                    resultBox.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-table-list" style="font-size: 36px;"></i><p class="mt-2 mb-0">' + escapeHtml(messages.preview) + '</p></div>';
                })
                .catch(function (error) {
                    showError(error.message || messages.failed);
                })
                .finally(function () {
                    setPreviewLoading(false);
                });
        });

        confirmBtn.addEventListener('click', function () {
            if (!parsedRows.length) {
                showError(messages.selectFile);
                return;
            }

            setConfirmLoading(true);
            resultBox.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin" style="font-size: 34px;"></i><p class="mt-2 mb-0">' + escapeHtml(messages.importing) + '</p></div>';

            postJson(importUrl, { rows: parsedRows })
                .then(function (result) {
                    if (result.response.status === 422 && result.data.errors) {
                        showValidationErrors(result.data.errors);
                        return;
                    }

                    if (!result.response.ok) {
                        throw new Error(result.data.message || messages.failed);
                    }

                    renderResult(result.data);
                    confirmBtn.style.display = 'none';
                })
                .catch(function (error) {
                    showError(error.message || messages.failed);
                })
                .finally(function () {
                    setConfirmLoading(false);
                });
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
        });
    })();
</script>
@endsection
