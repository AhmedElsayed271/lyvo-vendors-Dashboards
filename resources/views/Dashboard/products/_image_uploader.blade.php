<div class="form-group">
    <label>{{ trans('admin.Images') }}</label>

    <input type="file" id="product-images-input" name="images[]" multiple accept="image/*" class="d-none">

    <div id="image-dropzone" class="image-dropzone">
        <i class="fas fa-cloud-upload-alt" style="font-size: 28px;"></i>
        <p class="mb-0 mt-2">{{ trans('admin.Drag and drop images here or click to select') }}</p>
    </div>

    <div id="image-type-error" class="text-danger small mt-1 d-none">{{ trans('admin.Only image files are allowed') }}</div>

    <div id="image-gallery" class="image-gallery">
        @isset($data)
            @foreach ($data->images as $image)
                @continue(!$image->getUrl())
                <div class="image-card {{ $image->is_primary ? 'is-primary' : '' }}" draggable="true" tabindex="0" role="button" aria-label="{{ trans('admin.Set as primary') }}" data-key="existing:{{ $image->id }}" data-existing-id="{{ $image->id }}">
                    <img src="{{ $image->getUrl() }}" alt="">
                    <span class="main-image-badge"><i class="fas fa-star"></i> {{ trans('admin.Main Image') }}</span>
                    <span class="drag-handle"><i class="fas fa-grip-vertical"></i></span>
                    <div class="image-card-actions">
                        <label class="primary-radio" title="{{ trans('admin.Set as primary') }}">
                            <input type="radio" name="primary_radio" value="existing:{{ $image->id }}" @if ($image->is_primary) checked @endif>
                            <span>{{ trans('admin.Primary') }}</span>
                        </label>
                        <button type="button" class="remove-image" title="{{ trans('admin.Remove') }}">&times;</button>
                    </div>
                </div>
            @endforeach
        @endisset
    </div>

    <small class="d-block text-muted mt-2">{{ trans('admin.Click any image to make it the main image') }}</small>

    <div id="gallery-order-container"></div>
    <div id="primary-container"></div>
    <div id="remove-images-container"></div>

    @error('images')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
    @error('images.*')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<style>
    .image-dropzone {
        border: 2px dashed #cfd6dd;
        border-radius: 10px;
        padding: 22px;
        text-align: center;
        color: #7a868f;
        cursor: pointer;
        background: #fafbfc;
        transition: border-color .15s ease, background .15s ease, color .15s ease;
    }
    .image-dropzone.dragover {
        border-color: #3b82f6;
        background: #eff6ff;
        color: #3b82f6;
    }
    .image-gallery {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 14px;
    }
    .image-card {
        position: relative;
        width: 120px;
        height: 120px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #dfe3e8;
        background: #fff;
        cursor: pointer;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .image-card:hover {
        box-shadow: 0 5px 14px rgba(0, 0, 0, .14);
    }
    .image-card:focus-visible {
        outline: 3px solid #3b82f6;
        outline-offset: -3px;
    }
    .image-card.dragging { opacity: .4; }
    .image-card.is-primary {
        border-color: #28a745;
        outline: 3px solid #28a745;
        outline-offset: -3px;
    }
    .image-card img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .image-card .main-image-badge {
        position: absolute;
        top: 6px;
        inset-inline-end: 6px;
        z-index: 3;
        display: none;
        align-items: center;
        gap: 4px;
        max-width: calc(100% - 44px);
        padding: 3px 7px;
        border-radius: 999px;
        background: #28a745;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        pointer-events: none;
    }
    .image-card.is-primary .main-image-badge {
        display: inline-flex;
    }
    .image-card .drag-handle {
        position: absolute;
        top: 6px;
        left: 6px;
        color: #fff;
        background: rgba(0, 0, 0, .45);
        border-radius: 6px;
        padding: 2px 6px;
        font-size: 11px;
    }
    .image-card-actions {
        position: absolute;
        bottom: 0; left: 0; right: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 4px 6px;
        background: linear-gradient(to top, rgba(0, 0, 0, .65), transparent);
    }
    .image-card-actions .primary-radio {
        color: #fff;
        font-size: 11px;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
    }
    .image-card-actions .primary-radio input { accent-color: #28a745; }
    .image-card .remove-image {
        border: none;
        background: rgba(220, 53, 69, .95);
        color: #fff;
        border-radius: 50%;
        width: 22px;
        height: 22px;
        line-height: 1;
        cursor: pointer;
        font-size: 14px;
        padding: 0;
    }
</style>

<script>
(function () {
    var input = document.getElementById('product-images-input');
    if (!input) return;

    var dropzone = document.getElementById('image-dropzone');
    var gallery = document.getElementById('image-gallery');
    var orderContainer = document.getElementById('gallery-order-container');
    var primaryContainer = document.getElementById('primary-container');
    var removeContainer = document.getElementById('remove-images-container');
    var typeError = document.getElementById('image-type-error');
    var form = input.closest('form');
    var newFiles = [];
    var SET_PRIMARY_LABEL = @json(trans('admin.Set as primary'));
    var MAIN_IMAGE_LABEL = @json(trans('admin.Main Image'));

    function isImageFile(file) {
        if (file.type) {
            return file.type.indexOf('image/') === 0;
        }

        return /\.(jpe?g|png|gif|webp|bmp|svg|avif|heic|heif)$/i.test(file.name || '');
    }

    function addFiles(fileList) {
        var rejected = 0;

        Array.prototype.forEach.call(fileList, function (file) {
            if (isImageFile(file)) {
                addNewFile(file);
            } else {
                rejected++;
            }
        });

        if (typeError) {
            typeError.classList.toggle('d-none', rejected === 0);
        }

        ensurePrimary();
    }

    function markPrimary() {
        var checked = gallery.querySelector('input[name="primary_radio"]:checked');
        Array.prototype.forEach.call(gallery.querySelectorAll('.image-card'), function (card) {
            var isPrimary = !!(checked && card.dataset.key === checked.value);
            card.classList.toggle('is-primary', isPrimary);
            card.setAttribute('aria-pressed', isPrimary ? 'true' : 'false');
        });
    }

    function ensurePrimary() {
        if (!gallery.querySelector('input[name="primary_radio"]:checked')) {
            var first = gallery.querySelector('input[name="primary_radio"]');
            if (first) first.checked = true;
        }
        markPrimary();
    }

    function addNewFile(file) {
        var idx = newFiles.length;
        newFiles.push(file);

        var card = document.createElement('div');
        card.className = 'image-card';
        card.draggable = true;
        card.tabIndex = 0;
        card.setAttribute('role', 'button');
        card.setAttribute('aria-label', SET_PRIMARY_LABEL);
        card.dataset.key = 'new:' + idx;

        var img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        card.appendChild(img);

        var badge = document.createElement('span');
        badge.className = 'main-image-badge';
        badge.innerHTML = '<i class="fas fa-star"></i> ' + MAIN_IMAGE_LABEL;
        card.appendChild(badge);

        var handle = document.createElement('span');
        handle.className = 'drag-handle';
        handle.innerHTML = '<i class="fas fa-grip-vertical"></i>';
        card.appendChild(handle);

        var actions = document.createElement('div');
        actions.className = 'image-card-actions';

        var label = document.createElement('label');
        label.className = 'primary-radio';
        label.title = '{{ trans('admin.Set as primary') }}';

        var radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'primary_radio';
        radio.value = 'new:' + idx;
        label.appendChild(radio);

        var span = document.createElement('span');
        span.textContent = '{{ trans('admin.Primary') }}';
        label.appendChild(span);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'remove-image';
        btn.innerHTML = '&times;';
        btn.title = '{{ trans('admin.Remove') }}';

        actions.appendChild(label);
        actions.appendChild(btn);
        card.appendChild(actions);

        gallery.appendChild(card);
    }

    input.addEventListener('change', function () {
        addFiles(input.files);
        input.value = '';
    });

    dropzone.addEventListener('click', function () { input.click(); });
    dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });
    dropzone.addEventListener('dragleave', function () {
        dropzone.classList.remove('dragover');
    });
    dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        addFiles(e.dataTransfer.files);
    });

    gallery.addEventListener('change', function (e) {
        if (e.target && e.target.name === 'primary_radio') {
            markPrimary();
        }
    });

    var dragEl = null;
    gallery.addEventListener('dragstart', function (e) {
        var card = e.target.closest ? e.target.closest('.image-card') : null;
        if (!card) return;
        dragEl = card;
        card.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    gallery.addEventListener('dragend', function () {
        if (dragEl) {
            dragEl.classList.remove('dragging');
            dragEl = null;
        }
    });
    gallery.addEventListener('dragover', function (e) {
        e.preventDefault();
        var dragging = gallery.querySelector('.dragging');
        if (!dragging) return;
        var after = getDragAfterElement(gallery, e.clientX);
        if (after == null) {
            gallery.appendChild(dragging);
        } else {
            gallery.insertBefore(dragging, after);
        }
    });

    function getDragAfterElement(container, x) {
        var elements = Array.prototype.slice.call(container.querySelectorAll('.image-card:not(.dragging)'));
        return elements.reduce(function (closest, child) {
            var box = child.getBoundingClientRect();
            var offset = x - box.left - box.width / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            }
            return closest;
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    function selectCardAsPrimary(card) {
        if (!card) return;

        var radio = card.querySelector('input[name="primary_radio"]');
        if (!radio) return;

        if (!radio.checked) {
            radio.checked = true;
            radio.dispatchEvent(new Event('change', { bubbles: true }));
        } else {
            markPrimary();
        }
    }

    gallery.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.remove-image') : null;

        if (btn) {
            var card = btn.closest('.image-card');
            var key = card.dataset.key || '';

            if (key.indexOf('existing:') === 0 && removeContainer) {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'remove_images[]';
                hidden.value = card.dataset.existingId;
                removeContainer.appendChild(hidden);
            } else {
                var img = card.querySelector('img');
                if (img && img.src.indexOf('blob:') === 0) {
                    URL.revokeObjectURL(img.src);
                }
            }

            card.remove();
            ensurePrimary();
            return;
        }

        if (e.target.closest && (e.target.closest('.primary-radio') || e.target.closest('.drag-handle'))) {
            return;
        }

        var clickedCard = e.target.closest ? e.target.closest('.image-card') : null;
        selectCardAsPrimary(clickedCard);
    });

    gallery.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ' && e.key !== 'Spacebar') return;

        var card = e.target.closest ? e.target.closest('.image-card') : null;

        if (!card || (e.target.closest && (e.target.closest('.remove-image') || e.target.closest('.primary-radio')))) {
            return;
        }

        e.preventDefault();
        selectCardAsPrimary(card);
    });

    form.addEventListener('submit', function () {
        var cards = Array.prototype.slice.call(gallery.querySelectorAll('.image-card'));
        var dt = new DataTransfer();
        var order = [];
        var map = {};

        cards.forEach(function (card) {
            var key = card.dataset.key;

            if (key.indexOf('existing:') === 0) {
                order.push(key);
                map[key] = key;
            } else {
                var idx = parseInt(key.split(':')[1], 10);
                var file = newFiles[idx];
                if (file) {
                    dt.items.add(file);
                    var newKey = 'new:' + (dt.files.length - 1);
                    order.push(newKey);
                    map[key] = newKey;
                }
            }
        });

        try {
            input.files = dt.files;
        } catch (err) {
            // Older browsers: the input keeps its last selection.
        }

        orderContainer.innerHTML = '';
        order.forEach(function (key) {
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'gallery_order[]';
            hidden.value = key;
            orderContainer.appendChild(hidden);
        });

        primaryContainer.innerHTML = '';
        var checked = gallery.querySelector('input[name="primary_radio"]:checked');
        if (checked) {
            var primaryHidden = document.createElement('input');
            primaryHidden.type = 'hidden';
            primaryHidden.name = 'primary_key';
            primaryHidden.value = map[checked.value] || checked.value;
            primaryContainer.appendChild(primaryHidden);
        }
    });

    ensurePrimary();
})();
</script>
