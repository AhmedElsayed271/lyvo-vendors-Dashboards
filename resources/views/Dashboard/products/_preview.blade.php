@php
    $previewUser = auth('user')->user();
    $previewVendorName = '';

    if (isset($data) && $data->vendor) {
        $previewVendorName = $data->vendor->name;
    } elseif ($previewUser && $previewUser->isVendor() && $previewUser->vendor) {
        $previewVendorName = $previewUser->vendor->name;
    }
@endphp

<div class="product-preview-panel">
    <div class="product-preview-head">
        <h5><i class="fas fa-eye text-primary mr-1"></i> {{ trans('admin.Product preview') }}</h5>
        <span class="product-preview-live"><span class="dot"></span> {{ trans('admin.Live') }}</span>
    </div>

    <div class="preview-card">
        <div class="preview-image">
            <img id="product-preview-image" class="d-none" alt="{{ trans('admin.image preview') }}">
            <div id="product-preview-placeholder" class="preview-placeholder">
                <i class="fas fa-image"></i>
                <span>{{ trans('admin.No images yet') }}</span>
            </div>
            <span id="product-preview-main-badge" class="preview-main-badge d-none"><i class="fas fa-star"></i> {{ trans('admin.Main Image') }}</span>
            <span id="product-preview-quantity" class="preview-quantity-badge badge badge-success d-none"></span>
        </div>

        <div id="product-preview-thumbs" class="preview-thumbs"></div>

        <div class="preview-body">
            <span id="product-preview-vendor" class="preview-vendor d-none"></span>
            <h5 id="product-preview-title" class="preview-title is-placeholder" dir="auto">{{ trans('admin.Product name') }}</h5>
            <p id="product-preview-desc" class="preview-desc is-placeholder" dir="auto">{{ trans('admin.No description provided') }}</p>

            <div class="preview-footer">
                <span class="preview-price"><span id="product-preview-price">0.00</span> <small>{{ trans('admin.Currency') }}</small></span>
            </div>
        </div>
    </div>

    <div class="preview-hint">
        <i class="fas fa-magic mr-1"></i> {{ trans('admin.Preview updates automatically') }}
    </div>
</div>

<style>
    .product-preview-panel {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 14px;
        padding: 16px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, .05);
        max-width: 100%;
    }
    @media (min-width: 992px) {
        .product-preview-panel {
            position: sticky;
            top: 15px;
        }
    }
    .product-preview-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 12px;
    }
    .product-preview-head h5 {
        font-size: 15px;
        font-weight: 700;
        margin: 0;
    }
    .product-preview-live {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 700;
        color: #28a745;
        background: #eaf7ee;
        border-radius: 999px;
        padding: 3px 9px;
        text-transform: uppercase;
        letter-spacing: .4px;
        white-space: nowrap;
    }
    .product-preview-live .dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #28a745;
        animation: previewPulse 1.4s infinite;
    }
    @keyframes previewPulse {
        0%, 100% { opacity: 1; }
        50% { opacity: .25; }
    }
    .preview-card {
        border: 1px solid #eceff1;
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
        display: flex;
        flex-direction: column;
    }
    .preview-image {
        position: relative;
        height: 220px;
        background: #f4f6f9;
        overflow: hidden;
    }
    .preview-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .preview-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: #b5bcc4;
    }
    .preview-placeholder i {
        font-size: 40px;
    }
    .preview-placeholder span {
        font-size: 12px;
        color: #98a2ab;
    }
    .preview-quantity-badge {
        position: absolute;
        top: 10px;
        inset-inline-end: 10px;
        z-index: 2;
        font-size: 11px;
        padding: 5px 8px;
        border-radius: 999px;
    }
    .preview-main-badge {
        position: absolute;
        top: 10px;
        inset-inline-start: 10px;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        max-width: calc(100% - 120px);
        padding: 4px 8px;
        border-radius: 999px;
        background: #28a745;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .preview-thumbs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 8px;
        background: #fafbfc;
        border-bottom: 1px solid #eef1f4;
    }
    .preview-thumbs:empty {
        display: none;
    }
    .preview-thumb {
        width: 52px;
        height: 52px;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #e4e8ec;
        background: #f1f3f5;
        cursor: pointer;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .preview-thumb:hover {
        border-color: #28a745;
        box-shadow: 0 3px 10px rgba(0, 0, 0, .14);
    }
    .preview-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .preview-body {
        padding: 14px 16px 16px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .preview-vendor {
        align-self: flex-start;
        background: #eef2ff;
        color: #4c5bd4;
        font-weight: 600;
        font-size: 11px;
        padding: 4px 9px;
        border-radius: 999px;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .preview-title {
        font-size: 16px;
        font-weight: 700;
        margin: 0;
        line-height: 1.35;
        min-height: 44px;
        word-break: break-word;
    }
    .preview-title.is-placeholder {
        color: #adb5bd;
        font-weight: 600;
    }
    .preview-desc {
        font-size: 13px;
        color: #6c757d;
        margin: 0;
        min-height: 38px;
        line-height: 1.45;
        word-break: break-word;
    }
    .preview-desc.is-placeholder {
        color: #b5bcc4;
        font-style: italic;
    }
    .preview-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 6px;
        padding-top: 10px;
        border-top: 1px dashed #eceff1;
    }
    .preview-price {
        font-size: 19px;
        font-weight: 800;
        color: #28a745;
        direction: ltr;
        unicode-bidi: isolate;
    }
    .preview-price small {
        font-size: 12px;
        font-weight: 600;
        color: #6c757d;
    }
    .preview-hint {
        font-size: 11px;
        color: #98a2ab;
        margin-top: 12px;
        text-align: center;
    }
</style>

<script>
(function () {
    var form = document.getElementById('product-form');
    if (!form) return;

    var PRIMARY_LOCALE = 'en';
    var activeLocale   = PRIMARY_LOCALE;
    var titleInputs = {
        en: form.querySelector('[name="title"]'),
        ar: form.querySelector('[name="title_ar"]')
    };
    var descInputs = {
        en: form.querySelector('[name="description"]'),
        ar: form.querySelector('[name="description_ar"]')
    };
    var priceInput  = form.querySelector('[name="price"]');
    var qtyInput    = form.querySelector('[name="quantity"]');
    var vendorSelect = form.querySelector('select[name="vendor_id"]');
    var gallery     = document.getElementById('image-gallery');

    var titleEl       = document.getElementById('product-preview-title');
    var descEl        = document.getElementById('product-preview-desc');
    var priceEl       = document.getElementById('product-preview-price');
    var qtyEl         = document.getElementById('product-preview-quantity');
    var vendorEl      = document.getElementById('product-preview-vendor');
    var mainImg       = document.getElementById('product-preview-image');
    var placeholderEl = document.getElementById('product-preview-placeholder');
    var thumbsEl      = document.getElementById('product-preview-thumbs');
    var mainBadgeEl   = document.getElementById('product-preview-main-badge');

    var PLACEHOLDER_TITLE = @json(trans('admin.Product name'));
    var PLACEHOLDER_DESC  = @json(trans('admin.No description provided'));
    var OUT_OF_STOCK      = @json(trans('admin.out of stock'));
    var IN_STOCK          = @json(trans('admin.in stock'));
    var FALLBACK_VENDOR   = @json($previewVendorName);
    var SET_PRIMARY_LABEL = @json(trans('admin.Set as primary'));
    var DESC_LIMIT        = 80;
    var failedImages      = {};

    function readLocaleField(inputs) {
        var current = inputs[activeLocale];
        var value = current ? current.value : '';

        // Fall back to the primary language when the active tab is empty.
        if (String(value).trim() === '' && activeLocale !== PRIMARY_LOCALE) {
            var primary = inputs[PRIMARY_LOCALE];
            value = primary ? primary.value : '';
        }

        return String(value);
    }

    function updateText() {
        var title = readLocaleField(titleInputs).trim();

        if (title) {
            titleEl.textContent = title;
            titleEl.classList.remove('is-placeholder');
        } else {
            titleEl.textContent = PLACEHOLDER_TITLE;
            titleEl.classList.add('is-placeholder');
        }

        var desc = readLocaleField(descInputs).replace(/\s+/g, ' ').trim();

        if (desc) {
            descEl.textContent = desc.length > DESC_LIMIT
                ? desc.slice(0, DESC_LIMIT).trim() + '…'
                : desc;
            descEl.classList.remove('is-placeholder');
        } else {
            descEl.textContent = PLACEHOLDER_DESC;
            descEl.classList.add('is-placeholder');
        }
    }

    function updatePrice() {
        var value = priceInput ? parseFloat(priceInput.value) : 0;

        if (isNaN(value) || value < 0) {
            value = 0;
        }

        priceEl.textContent = value.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function updateQuantity() {
        var raw = qtyInput ? qtyInput.value : '';
        var qty = parseInt(raw, 10);

        qtyEl.classList.remove('badge-success', 'badge-warning', 'badge-danger');

        if (raw === '' || isNaN(qty)) {
            qtyEl.classList.add('d-none');
            qtyEl.textContent = '';
            return;
        }

        qtyEl.classList.remove('d-none');

        if (qty <= 0) {
            qtyEl.classList.add('badge-danger');
            qtyEl.textContent = OUT_OF_STOCK;
        } else if (qty <= 5) {
            qtyEl.classList.add('badge-warning');
            qtyEl.textContent = qty + ' ' + IN_STOCK;
        } else {
            qtyEl.classList.add('badge-success');
            qtyEl.textContent = qty + ' ' + IN_STOCK;
        }
    }

    function updateVendor() {
        var name = '';

        if (vendorSelect) {
            var option = vendorSelect.options[vendorSelect.selectedIndex];

            if (option && option.value) {
                name = option.text.trim();
            }
        } else {
            name = FALLBACK_VENDOR || '';
        }

        if (name) {
            vendorEl.textContent = name;
            vendorEl.classList.remove('d-none');
        } else {
            vendorEl.textContent = '';
            vendorEl.classList.add('d-none');
        }
    }

    function selectMainBySrc(src) {
        if (!gallery || !src) return;

        var cards = gallery.querySelectorAll('.image-card');

        for (var i = 0; i < cards.length; i++) {
            var img = cards[i].querySelector('img');

            if (img && img.getAttribute('src') === src) {
                var radio = cards[i].querySelector('input[name="primary_radio"]');

                if (radio && !radio.checked) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }

                return;
            }
        }
    }

    function renderImages() {
        if (!gallery) return;

        var cards = Array.prototype.slice.call(gallery.querySelectorAll('.image-card'));
        var items = [];

        cards.forEach(function (card) {
            var img = card.querySelector('img');
            var src = img ? img.getAttribute('src') : null;

            if (src && !failedImages[src]) {
                items.push({
                    src: src,
                    primary: card.classList.contains('is-primary')
                });
            }
        });

        if (!items.length) {
            mainImg.classList.add('d-none');
            mainImg.removeAttribute('src');
            placeholderEl.classList.remove('d-none');
            mainBadgeEl.classList.add('d-none');
            thumbsEl.innerHTML = '';
            return;
        }

        var main = null;

        for (var i = 0; i < items.length; i++) {
            if (items[i].primary) {
                main = items[i];
                break;
            }
        }

        if (!main) {
            main = items[0];
        }

        mainImg.src = main.src;
        mainImg.classList.remove('d-none');
        placeholderEl.classList.add('d-none');
        mainBadgeEl.classList.remove('d-none');

        thumbsEl.innerHTML = '';

        items.forEach(function (item) {
            if (item === main) return;

            var thumb = document.createElement('div');
            thumb.className = 'preview-thumb';
            thumb.tabIndex = 0;
            thumb.setAttribute('role', 'button');
            thumb.title = SET_PRIMARY_LABEL;
            thumb.setAttribute('aria-label', SET_PRIMARY_LABEL);
            thumb.addEventListener('click', function () {
                selectMainBySrc(item.src);
            });
            thumb.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                    e.preventDefault();
                    selectMainBySrc(item.src);
                }
            });

            var thumbImg = document.createElement('img');
            thumbImg.alt = '';
            thumbImg.onerror = function () {
                failedImages[item.src] = true;

                if (thumb.parentNode) {
                    thumb.parentNode.removeChild(thumb);
                }
            };
            thumbImg.src = item.src;

            thumb.appendChild(thumbImg);
            thumbsEl.appendChild(thumb);
        });
    }

    mainImg.addEventListener('load', function () {
        mainImg.classList.remove('d-none');
        placeholderEl.classList.add('d-none');
    });

    mainImg.addEventListener('error', function () {
        var failedSrc = mainImg.getAttribute('src');

        if (failedSrc) {
            failedImages[failedSrc] = true;
        }

        mainImg.classList.add('d-none');
        mainImg.removeAttribute('src');
        placeholderEl.classList.remove('d-none');
        renderImages();
    });

    Object.keys(titleInputs).forEach(function (locale) {
        if (titleInputs[locale]) titleInputs[locale].addEventListener('input', updateText);
    });
    Object.keys(descInputs).forEach(function (locale) {
        if (descInputs[locale]) descInputs[locale].addEventListener('input', updateText);
    });

    // Keep the live preview on the language tab the user is currently editing.
    var initialTab = form.querySelector('[data-product-lang-tab].active');

    if (initialTab) {
        activeLocale = initialTab.getAttribute('data-locale') || PRIMARY_LOCALE;
    }

    Array.prototype.forEach.call(form.querySelectorAll('[data-product-lang-tab]'), function (tab) {
        var activate = function () {
            activeLocale = tab.getAttribute('data-locale') || PRIMARY_LOCALE;
            updateText();
        };

        tab.addEventListener('shown.bs.tab', activate);
        tab.addEventListener('click', function () {
            window.setTimeout(activate, 0);
        });
    });

    if (priceInput) priceInput.addEventListener('input', updatePrice);
    if (qtyInput) qtyInput.addEventListener('input', updateQuantity);

    if (vendorSelect) {
        vendorSelect.addEventListener('change', updateVendor);

        if (window.jQuery) {
            window.jQuery(vendorSelect).on('change select2:select', updateVendor);
        }
    }

    if (gallery) {
        gallery.addEventListener('change', renderImages);

        if (window.MutationObserver) {
            new MutationObserver(renderImages).observe(gallery, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['class', 'src']
            });
        }
    }

    updateText();
    updatePrice();
    updateQuantity();
    updateVendor();
    renderImages();
})();
</script>
