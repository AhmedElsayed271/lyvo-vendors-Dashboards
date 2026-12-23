/*
 * Custom interactions replacing what Bootstrap's JS bundle and AdminLTE's
 * adminlte.min.js used to provide. Uses the same data-* attribute API the
 * blade views (and server-generated action columns) already carry, so no
 * markup changes were needed: data-toggle="dropdown", data-toggle="modal"
 * + data-target, data-dismiss="modal"/"alert", data-widget="pushmenu",
 * data-widget="treeview", data-card-widget="collapse".
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var body = document.body;

    /* ---------------- sidebar / mobile off-canvas ---------------- */

    var backdrop = document.createElement('div');
    backdrop.className = 'sidebar-backdrop';
    body.appendChild(backdrop);

    function isDesktop() { return window.matchMedia('(min-width: 992px)').matches; }

    function setCollapsed(collapsed) {
      body.classList.toggle('sidebar-collapse', collapsed);
      try { localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0'); } catch (e) {}
    }
    try {
      if (isDesktop() && localStorage.getItem('sidebar-collapsed') === '1') body.classList.add('sidebar-collapse');
    } catch (e) {}

    window.addEventListener('resize', function () {
      if (isDesktop()) body.classList.remove('sidebar-open');
    });

    /* ---------------- sidebar search ---------------- */

    var sidebarSearchInput = document.querySelector('[data-widget="sidebar-search"] .form-control-sidebar');
    if (sidebarSearchInput) {
      var navSidebar = document.querySelector('.nav-sidebar');
      var sidebarEmptyMsg = document.querySelector('.sidebar-search-empty');
      var topItems = navSidebar
        ? Array.prototype.filter.call(navSidebar.children, function (el) { return el.classList.contains('nav-item'); })
        : [];

      // remember which submenus were open on load (driven by the current route)
      topItems.forEach(function (item) {
        item.dataset.baseOpen = item.classList.contains('menu-open') ? '1' : '0';
      });

      function linkText(link) {
        var p = link.querySelector(':scope > p');
        return (p ? p.textContent : link.textContent).trim().toLowerCase();
      }

      function applySidebarSearch(rawTerm) {
        var term = rawTerm.trim().toLowerCase();

        if (!term) {
          topItems.forEach(function (item) {
            item.classList.remove('search-hide');
            item.classList.toggle('menu-open', item.dataset.baseOpen === '1');
            item.querySelectorAll('.nav-treeview > .nav-item').forEach(function (child) {
              child.classList.remove('search-hide');
            });
          });
          if (sidebarEmptyMsg) sidebarEmptyMsg.classList.add('d-none');
          return;
        }

        var anyVisible = false;

        topItems.forEach(function (item) {
          var link = item.querySelector(':scope > .nav-link');
          var ownMatch = !!link && linkText(link).indexOf(term) !== -1;
          var submenu = item.querySelector(':scope > .nav-treeview');
          var childMatch = false;

          if (submenu) {
            submenu.querySelectorAll(':scope > .nav-item').forEach(function (child) {
              var childLink = child.querySelector(':scope > .nav-link');
              var matches = !!childLink && linkText(childLink).indexOf(term) !== -1;
              child.classList.toggle('search-hide', !matches && !ownMatch);
              if (matches) childMatch = true;
            });
          }

          var visible = ownMatch || childMatch;
          item.classList.toggle('search-hide', !visible);
          if (submenu) item.classList.toggle('menu-open', visible);
          if (visible) anyVisible = true;
        });

        if (sidebarEmptyMsg) sidebarEmptyMsg.classList.toggle('d-none', anyVisible);
      }

      sidebarSearchInput.addEventListener('input', function () { applySidebarSearch(this.value); });
      sidebarSearchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { this.value = ''; applySidebarSearch(''); this.blur(); }
      });

      var sidebarSearchBtn = document.querySelector('[data-widget="sidebar-search"] .btn-sidebar');
      if (sidebarSearchBtn) {
        sidebarSearchBtn.addEventListener('click', function () {
          if (sidebarSearchInput.value) { sidebarSearchInput.value = ''; applySidebarSearch(''); }
          sidebarSearchInput.focus();
        });
      }
    }

    /* ---------------- modal (data-toggle="modal") ---------------- */

    var modalBackdropEl = null;

    function openModal(modal) {
      if (!modal) return;
      closeAllDropdowns();
      modalBackdropEl = document.createElement('div');
      modalBackdropEl.className = 'modal-backdrop';
      body.appendChild(modalBackdropEl);
      body.classList.add('modal-open');
      modal.classList.add('show');
      requestAnimationFrame(function () { modalBackdropEl.classList.add('show'); });
    }

    function closeModal(modal) {
      if (!modal) return;
      modal.classList.remove('show');
      body.classList.remove('modal-open');
      if (modalBackdropEl) { modalBackdropEl.remove(); modalBackdropEl = null; }
    }

    function closeAnyOpenModal() {
      var open = document.querySelector('.modal.show');
      if (open) closeModal(open);
    }

    /* ---------------- dropdown (data-toggle="dropdown") ---------------- */

    function closeAllDropdowns(except) {
      document.querySelectorAll('.dropdown-menu.show').forEach(function (menu) {
        if (menu !== except) menu.classList.remove('show');
      });
      document.querySelectorAll('[data-toggle="dropdown"].dropdown-open').forEach(function (toggle) {
        if (!except || toggle.parentElement.querySelector('.dropdown-menu') !== except) {
          toggle.classList.remove('dropdown-open');
        }
      });
    }

    document.addEventListener('click', function (e) {
      /* pushmenu */
      var pushToggle = e.target.closest('[data-widget="pushmenu"]');
      if (pushToggle) {
        e.preventDefault();
        if (isDesktop()) setCollapsed(!body.classList.contains('sidebar-collapse'));
        else body.classList.toggle('sidebar-open');
        return;
      }

      /* sidebar treeview accordion: any nav-link inside a [data-widget="treeview"]
         container whose nav-item has a submenu toggles that submenu open/closed */
      var treeToggle = e.target.closest('[data-widget="treeview"] .nav-link');
      if (treeToggle) {
        var item = treeToggle.closest('.nav-item');
        if (item && item.querySelector(':scope > .nav-treeview') && treeToggle === item.querySelector(':scope > .nav-link')) {
          e.preventDefault();
          item.classList.toggle('menu-open');
          return;
        }
      }

      /* card collapse widget */
      var cardToggle = e.target.closest('[data-card-widget="collapse"]');
      if (cardToggle) {
        e.preventDefault();
        var card = cardToggle.closest('.card');
        if (card) card.classList.toggle('collapsed-card');
        return;
      }

      /* dropdown toggle */
      var ddToggle = e.target.closest('[data-toggle="dropdown"]');
      if (ddToggle) {
        e.preventDefault();
        e.stopPropagation();
        var menu = ddToggle.nextElementSibling;
        if (!menu || !menu.classList.contains('dropdown-menu')) {
          menu = ddToggle.parentElement.querySelector('.dropdown-menu');
        }
        var isOpen = menu && menu.classList.contains('show');
        closeAllDropdowns();
        if (menu && !isOpen) {
          menu.classList.add('show');
          ddToggle.classList.add('dropdown-open');
        }
        return;
      }

      /* modal open */
      var modalOpener = e.target.closest('[data-toggle="modal"]');
      if (modalOpener) {
        e.preventDefault();
        var targetSel = modalOpener.getAttribute('data-target');
        if (targetSel) openModal(document.querySelector(targetSel));
        return;
      }

      /* modal / alert dismiss */
      var dismiss = e.target.closest('[data-dismiss="modal"]');
      if (dismiss) {
        e.preventDefault();
        closeModal(dismiss.closest('.modal'));
        return;
      }
      var alertDismiss = e.target.closest('[data-dismiss="alert"]');
      if (alertDismiss) {
        e.preventDefault();
        var alertEl = alertDismiss.closest('.alert');
        if (alertEl) alertEl.remove();
        return;
      }

      /* clicking the modal backdrop (the dimmed area, not the dialog) closes it */
      var openModalEl = e.target.closest('.modal.show');
      if (openModalEl && !e.target.closest('.modal-dialog')) {
        closeModal(openModalEl);
        return;
      }

      /* click-away closes open dropdowns */
      if (!e.target.closest('.dropdown-menu')) closeAllDropdowns();

      /* mobile: tapping a real nav link closes the off-canvas sidebar */
      if (e.target === backdrop) { body.classList.remove('sidebar-open'); return; }
      var navLink = e.target.closest('.main-sidebar .nav-link');
      if (navLink && !isDesktop() && navLink.getAttribute('href') && navLink.getAttribute('href') !== '#') {
        body.classList.remove('sidebar-open');
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { closeAllDropdowns(); closeAnyOpenModal(); }
    });

    /* ---------------- password show/hide toggles ----------------
       Buttons rendered with data-password-toggle (e.g. the password
       inputs built by components/form/input). */
    document.addEventListener('click', function (e) {
      var toggle = e.target && e.target.closest ? e.target.closest('[data-password-toggle]') : null;

      if (!toggle) return;

      var input = document.querySelector('input[name="' + toggle.getAttribute('data-password-toggle') + '"]');

      if (!input || input.type !== 'password') return;

      var icon = toggle.querySelector('i');
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      icon.classList.toggle('fa-eye', !isHidden);
      icon.classList.toggle('fa-eye-slash', isHidden);
      var label = input.type === 'password' ? toggle.getAttribute('data-show-label') : toggle.getAttribute('data-hide-label');
      toggle.setAttribute('aria-label', label);
      toggle.setAttribute('title', label);
    });
  });
})();


/*
 * Lyvo redesign behaviors: reveal motion, stat count-up, submit loading
 * states, branding logo preview and the live appearance customizer.
 */
(function () {
  'use strict';

  function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  /* ---------------- reveal animation ---------------- */

  function initReveal() {
    var reduced = prefersReducedMotion();
    var selectors = [
      '.welcome-banner',
      '.content-wrapper .small-box',
      '.content-wrapper .quick-action',
      '.content-wrapper .product-stat-card',
      '.content-wrapper .card'
    ];
    var seen = [];
    selectors.forEach(function (selector) {
      document.querySelectorAll(selector).forEach(function (el) {
        if (seen.indexOf(el) !== -1) return;
        if (el.closest('.card') && el.classList.contains('card')) return; // skip nested cards
        if (el.classList.contains('collapsed-card')) return;
        if (el.classList.contains('my-popup') || el.closest('.modal')) return;
        seen.push(el);
        if (reduced) return;
        el.classList.add('reveal');
        var siblings = Array.prototype.filter.call(el.parentElement ? el.parentElement.children : [], function (c) {
          return seen.indexOf(c) !== -1;
        });
        var index = siblings.indexOf(el);
        if (index > 0) {
          el.style.animationDelay = Math.min(index, 6) * 45 + 'ms';
        }
      });
    });
  }

  /* ---------------- stat count-up ---------------- */

  function formatNumber(value, decimals, grouping) {
    var fixed = value.toFixed(decimals);
    if (!grouping) return fixed;
    var parts = fixed.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return parts.join('.');
  }

  function countUp(el) {
    if (el.dataset.counted === '1') return;
    var original = (el.textContent || '').trim();
    var match = original.match(/^([^\d\-]*)(-?[\d,]+(?:\.\d+)?)(.*)$/);
    if (!match) return;
    var prefix = match[1];
    var numberText = match[2];
    var suffix = match[3];
    var grouping = numberText.indexOf(',') !== -1;
    var target = parseFloat(numberText.replace(/,/g, ''));
    if (!isFinite(target) || target === 0) return;
    if (prefersReducedMotion()) {
      el.dataset.counted = '1';
      return;
    }
    var decimals = (numberText.split('.')[1] || '').length;
    var duration = 650;
    var start = null;
    el.classList.add('num');
    el.dataset.counted = '1';

    function step(timestamp) {
      if (start === null) start = timestamp;
      var progress = Math.min((timestamp - start) / duration, 1);
      var eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = prefix + formatNumber(target * eased, decimals, grouping) + suffix;
      if (progress < 1) {
        requestAnimationFrame(step);
      } else {
        el.textContent = original;
      }
    }
    el.textContent = prefix + formatNumber(0, decimals, grouping) + suffix;
    requestAnimationFrame(step);
  }

  function initCountUp() {
    document.querySelectorAll('.small-box h3, .product-stat-value, [data-countup]').forEach(countUp);
  }

  /* ---------------- submit loading state ---------------- */

  function initSubmitLoading() {
    document.querySelectorAll('form').forEach(function (form) {
      if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
      if (form.hasAttribute('data-no-loading') || form.target === '_blank') return;

      form.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        if (form.dataset.submitting === '1') {
          e.preventDefault();
          return;
        }
        var btn = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
        if (btn && btn.classList && btn.classList.contains('is-loading')) {
          e.preventDefault();
          return;
        }
        form.dataset.submitting = '1';
        if (btn && btn.tagName === 'BUTTON') {
          btn.classList.add('is-loading');
          btn.setAttribute('aria-busy', 'true');
        }
      });
    });

    // Re-enable forms restored from browser bfcache.
    window.addEventListener('pageshow', function (event) {
      if (!event.persisted) return;
      document.querySelectorAll('form[data-submitting]').forEach(function (form) {
        delete form.dataset.submitting;
        form.querySelectorAll('.btn.is-loading').forEach(function (btn) {
          btn.classList.remove('is-loading');
          btn.removeAttribute('aria-busy');
        });
      });
    });
  }

  /* ---------------- appearance customizer ---------------- */

  function hexToRgb(hex) {
    hex = String(hex || '').replace('#', '').trim();
    if (hex.length === 3) {
      hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
    }
    if (!/^[0-9a-f]{6}$/i.test(hex)) return [79, 70, 229];
    return [parseInt(hex.slice(0, 2), 16), parseInt(hex.slice(2, 4), 16), parseInt(hex.slice(4, 6), 16)];
  }

  function rgbToHex(rgb) {
    return '#' + rgb.map(function (v) {
      var n = Math.max(0, Math.min(255, Math.round(v)));
      return ('0' + n.toString(16)).slice(-2);
    }).join('');
  }

  function mixHex(a, b, amount) {
    var ca = hexToRgb(a);
    var cb = hexToRgb(b);
    return rgbToHex([
      ca[0] + (cb[0] - ca[0]) * amount,
      ca[1] + (cb[1] - ca[1]) * amount,
      ca[2] + (cb[2] - ca[2]) * amount
    ]);
  }

  function isHex(value) {
    return /^#[0-9a-fA-F]{6}$/.test(String(value || ''));
  }

  function initAppearance() {
    var form = document.getElementById('settingsForm');
    if (!form) return;
    var cfg = window.LYVO_APPEARANCE_CONFIG || {};
    var defaults = cfg.defaults || { preset: 'indigo', primary: '#4f46e5', sidebar: 'dark', style: 'modern', font_en: 'inter', font_ar: 'cairo' };
    var presets = cfg.presets || {};
    var fonts = cfg.fonts || { en: {}, ar: {} };

    var presetRadios = form.querySelectorAll('input[name="appearance_preset"]');
    var sidebarRadios = form.querySelectorAll('input[name="appearance_sidebar"]');
    var styleRadios = form.querySelectorAll('input[name="appearance_style"]');
    var fontEnSelect = form.querySelector('[data-appearance-font="en"]');
    var fontArSelect = form.querySelector('[data-appearance-font="ar"]');
    var picker = form.querySelector('[data-appearance-picker]');
    var hexInput = form.querySelector('[data-appearance-hex]');
    var resetBtn = form.querySelector('[data-appearance-reset]');
    var logoInput = document.getElementById('logo');
    var logoPreview = document.getElementById('brandingLogoPreview');
    var logoName = document.getElementById('brandingLogoName');

    if (!presetRadios.length || !picker || !hexInput) return;

    function checkedValue(radios, fallback) {
      var checked = form.querySelector('input[name="' + radios + '"]:checked');
      return checked ? checked.value : fallback;
    }

    function currentState() {
      var preset = checkedValue('appearance_preset', defaults.preset);
      var primary = hexInput.value.trim().toLowerCase();
      if (!isHex(primary)) primary = defaults.primary;
      return {
        preset: preset,
        primary: primary,
        sidebar: checkedValue('appearance_sidebar', defaults.sidebar),
        style: checkedValue('appearance_style', defaults.style),
        font_en: fontEnSelect ? fontEnSelect.value : defaults.font_en,
        font_ar: fontArSelect ? fontArSelect.value : defaults.font_ar
      };
    }

    function syncFontPreviewLink(state) {
      var families = [];
      ['en', 'ar'].forEach(function (type) {
        var key = state['font_' + type];
        var font = fonts[type] && fonts[type][key];
        if (font && font.google) families.push('family=' + font.google);
      });
      if (!families.length) return;
      var link = document.getElementById('appearancePreviewFonts');
      if (!link) {
        link = document.createElement('link');
        link.id = 'appearancePreviewFonts';
        link.rel = 'stylesheet';
        document.head.appendChild(link);
      }
      var href = 'https://fonts.googleapis.com/css2?' + families.join('&') + '&display=swap';
      if (link.getAttribute('href') !== href) link.setAttribute('href', href);
    }

    function applyState(state) {
      var root = document.documentElement;
      var rgb = hexToRgb(state.primary);
      var rgbString = rgb.join(', ');
      var dark = mixHex(state.primary, '#000000', 0.14);
      var light = mixHex(state.primary, '#ffffff', 0.91);
      var light2 = mixHex(state.primary, '#ffffff', 0.82);
      var grad1 = mixHex(state.primary, '#ffffff', 0.10);
      var grad2 = mixHex(state.primary, '#ffffff', 0.24);

      root.style.setProperty('--color-primary', state.primary);
      root.style.setProperty('--color-primary-dark', dark);
      root.style.setProperty('--color-primary-light', light);
      root.style.setProperty('--color-primary-100', light2);
      root.style.setProperty('--color-primary-rgb', rgbString);
      root.style.setProperty('--gradient-primary', 'linear-gradient(135deg, ' + state.primary + ' 0%, ' + grad1 + ' 58%, ' + grad2 + ' 100%)');
      root.style.setProperty('--gradient-primary-solid', 'linear-gradient(135deg, ' + state.primary + ', ' + dark + ')');
      root.style.setProperty('--shadow-glow', '0 12px 28px -12px rgba(' + rgbString + ', .55)');
      root.style.setProperty('--ring', '0 0 0 3px rgba(' + rgbString + ', .24)');
      root.style.setProperty('--sidebar-accent-rgb', rgbString);

      var fontEnStack = (fonts.en && fonts.en[state.font_en] && fonts.en[state.font_en].stack) || 'sans-serif';
      var fontArStack = (fonts.ar && fonts.ar[state.font_ar] && fonts.ar[state.font_ar].stack) || 'sans-serif';
      root.style.setProperty('--font-en', fontEnStack);
      root.style.setProperty('--font-ar', fontArStack);

      ['dark', 'light', 'brand'].forEach(function (name) {
        document.body.classList.toggle('sidebar-style-' + name, state.sidebar === name);
      });
      ['modern', 'soft', 'flat', 'compact'].forEach(function (name) {
        document.body.classList.toggle('ui-style-' + name, state.style === name);
      });

      // Keep custom swatch ring in sync with the custom color.
      var customSwipe = form.querySelector('.preset-swatch-custom');
      if (customSwipe && customSwipe.parentElement) {
        customSwipe.parentElement.style.setProperty('--swatch', state.primary);
      }

      // Sync controls.
      picker.value = state.primary;
      if (document.activeElement !== hexInput && hexInput.value.toLowerCase() !== state.primary) {
        hexInput.value = state.primary;
      }
      presetRadios.forEach(function (radio) {
        radio.checked = radio.value === state.preset;
      });

      // Font samples + labels.
      ['en', 'ar'].forEach(function (type) {
        var select = type === 'en' ? fontEnSelect : fontArSelect;
        var key = state['font_' + type];
        var stack = (fonts[type] && fonts[type][key] && fonts[type][key].stack) || 'sans-serif';
        var label = (fonts[type] && fonts[type][key] && fonts[type][key].label) || key;
        form.querySelectorAll('[data-font-sample="' + type + '"]').forEach(function (sample) {
          sample.style.fontFamily = stack;
        });
        var labelEl = form.querySelector('[data-font-label-' + type + ']');
        if (labelEl) labelEl.textContent = label;
        if (select && select.value !== key) select.value = key;
      });

      syncFontPreviewLink(state);
    }

    function applyFromControls() {
      applyState(currentState());
    }

    // Preset selection.
    presetRadios.forEach(function (radio) {
      radio.addEventListener('change', function () {
        if (!radio.checked) return;
        if (radio.value !== 'custom' && presets[radio.value]) {
          hexInput.value = presets[radio.value].primary;
          picker.value = presets[radio.value].primary;
        }
        applyFromControls();
      });
    });

    // Color picker + hex text.
    picker.addEventListener('input', function () {
      if (!isHex(this.value)) return;
      hexInput.value = this.value.toLowerCase();
      var custom = form.querySelector('input[name="appearance_preset"][value="custom"]');
      if (custom) custom.checked = true;
      applyFromControls();
    });
    hexInput.addEventListener('input', function () {
      var value = this.value.trim();
      if (value && value.charAt(0) !== '#') value = '#' + value;
      if (!isHex(value)) return;
      this.value = value.toLowerCase();
      picker.value = value.toLowerCase();
      var custom = form.querySelector('input[name="appearance_preset"][value="custom"]');
      if (custom) custom.checked = true;
      applyFromControls();
    });
    hexInput.addEventListener('blur', function () {
      var state = currentState();
      if (!isHex(this.value)) this.value = state.primary;
    });

    sidebarRadios.forEach(function (radio) { radio.addEventListener('change', applyFromControls); });
    styleRadios.forEach(function (radio) { radio.addEventListener('change', applyFromControls); });
    if (fontEnSelect) fontEnSelect.addEventListener('change', applyFromControls);
    if (fontArSelect) fontArSelect.addEventListener('change', applyFromControls);

    // Reset to defaults without submitting.
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        var d = defaults;
        presetRadios.forEach(function (radio) { radio.checked = radio.value === d.preset; });
        sidebarRadios.forEach(function (radio) { radio.checked = radio.value === d.sidebar; });
        styleRadios.forEach(function (radio) { radio.checked = radio.value === d.style; });
        if (fontEnSelect) fontEnSelect.value = d.font_en;
        if (fontArSelect) fontArSelect.value = d.font_ar;
        hexInput.value = d.primary;
        picker.value = d.primary;
        applyState({
          preset: d.preset,
          primary: d.primary,
          sidebar: d.sidebar,
          style: d.style,
          font_en: d.font_en,
          font_ar: d.font_ar
        });
      });
    }

    // Logo preview before upload.
    if (logoInput) {
      logoInput.addEventListener('change', function () {
        var file = this.files && this.files[0];
        if (!file) return;
        if (logoPreview && window.FileReader) {
          var reader = new FileReader();
          reader.onload = function (e) { logoPreview.src = e.target.result; };
          reader.readAsDataURL(file);
        }
        if (logoName) logoName.textContent = file.name;
      });
    }

    applyFromControls();
  }

  document.addEventListener('DOMContentLoaded', function () {
    initReveal();
    initCountUp();
    initSubmitLoading();
    initAppearance();
  });
})();
