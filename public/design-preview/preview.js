/* ============================================================
   preview.js : app shell, modal, toasts, interactions, boot
   ============================================================ */

(function (PV) {
  const D = window.PREVIEW_DATA;
  const ICON_TONES = {
    success: { icon: 'fa-circle-check', tone: 'tone-success-bg' },
    warning: { icon: 'fa-triangle-exclamation', tone: 'tone-warning-bg' },
    danger: { icon: 'fa-circle-xmark', tone: 'tone-danger-bg' },
    info: { icon: 'fa-circle-info', tone: 'tone-info-bg' }
  };

  let modalConfirmHandler = null;
  let lastFocused = null;

  function sendToShell(action, payload) {
    if (window.parent && window.parent !== window) {
      window.parent.postMessage(Object.assign({ source: 'lyvo-preview', action: action }, payload), '*');
      return;
    }
    if (action === 'setPage' && payload.page) PV.page = payload.page;
    if (action === 'setLang' && payload.lang) PV.lang = payload.lang;
    const url = new URL(window.location.href);
    url.searchParams.set('page', PV.page);
    url.searchParams.set('lang', PV.lang);
    window.location.href = url.toString();
  }

  /* ---------------- Sidebar ---------------- */
  function sidebarHTML() {
    const t = PV.t;
    const page = PV.page;
    const productsOpen = ['products', 'form', 'import'].indexOf(page) !== -1;

    const subLink = function (target, label, activeKey) {
      return '<a href="#" class="nav-sublink' + (page === activeKey ? ' is-active' : '') + '" data-page="' + target + '">' + label + '</a>';
    };
    const soonLink = function (icon, label, badge) {
      return '<button type="button" class="nav-link" data-action="preview"><i class="fa-solid ' + icon + '"></i><span class="nav-text">' + label + '</span>' + (badge ? '<span class="nav-badge num">' + badge + '</span>' : '') + '</button>';
    };
    const soonGroup = function (icon, label, children) {
      return `
        <div class="nav-group">
          <button type="button" class="nav-link nav-group-toggle" aria-expanded="false">
            <i class="fa-solid ${icon}"></i><span class="nav-text">${label}</span><i class="fa-solid fa-chevron-down nav-chevron"></i>
          </button>
          <div class="nav-sub">
            ${children.map(function (c) { return '<button type="button" class="nav-sublink" data-action="preview" style="width:100%;border:0;background:transparent;text-align:start">' + c + '</button>'; }).join('')}
          </div>
        </div>`;
    };

    return `
      <aside class="sidebar" id="sidebar" aria-label="${t('brandSub')}">
        <div class="sidebar-brand">
          <span class="brand-mark"><i class="fa-solid fa-bolt"></i></span>
          <span class="brand-text"><span class="brand-name">Lyvo</span><span class="brand-sub">${t('brandSub')}</span></span>
        </div>

        <nav class="sidebar-nav">
          <div class="nav-section-label">${t('nav.main')}</div>
          <a href="#" class="nav-link${page === 'dashboard' ? ' is-active' : ''}" data-page="dashboard">
            <i class="fa-solid fa-house"></i><span class="nav-text">${t('nav.home')}</span>
          </a>

          <div class="nav-section-label">${t('nav.management')}</div>
          <div class="nav-group${productsOpen ? ' is-open' : ''}">
            <button type="button" class="nav-link nav-group-toggle" aria-expanded="${productsOpen}">
              <i class="fa-solid fa-box-open"></i><span class="nav-text">${t('nav.products')}</span><i class="fa-solid fa-chevron-down nav-chevron"></i>
            </button>
            <div class="nav-sub">
              ${subLink('products', t('nav.products.all'), 'products')}
              ${subLink('form', t('nav.products.create'), 'form')}
              ${subLink('import', t('nav.products.import'), 'import')}
              <a href="#" class="nav-sublink" data-page="import">${t('nav.products.history')}</a>
            </div>
          </div>
          ${soonLink('fa-arrows-rotate', t('nav.sync'))}
          ${soonLink('fa-store', t('nav.vendors'))}
          ${soonGroup('fa-users', t('nav.users'), [t('nav.users.list'), t('nav.users.roles'), t('nav.users.logs')])}
          ${soonGroup('fa-layer-group', t('nav.catalog'), [t('nav.categories'), t('nav.collections'), t('nav.parentCollections')])}

          <div class="nav-section-label">${t('nav.system')}</div>
          ${soonLink('fa-bell', t('nav.notifications'), '3')}
          ${soonGroup('fa-gear', t('nav.settings'), [t('nav.settings.store'), t('nav.settings.profile'), t('nav.settings.general')])}
        </nav>

        <div class="sidebar-footer">
          <div class="sidebar-card">
            <span class="sidebar-card-icon"><i class="fa-solid fa-store"></i></span>
            <span class="sidebar-card-text">
              <span class="sidebar-card-title">${t('sidebar.store')}</span>
              <span class="sidebar-card-sub"><span class="online-dot"></span>${t('sidebar.online')}</span>
            </span>
          </div>
        </div>
      </aside>`;
  }

  /* ---------------- Topbar ---------------- */
  function topbarHTML() {
    const t = PV.t;
    const L = PV.L;
    const notifItems = D.notifications.map(function (n) {
      return `
        <div class="notif-item">
          <span class="notif-icon ${n.tone}"><i class="fa-solid ${n.icon}"></i></span>
          <div class="notif-body">
            <div class="notif-title">${L(n.title)}</div>
            <div class="notif-time">${L(n.time)}</div>
          </div>
        </div>`;
    }).join('');

    return `
      <header class="topbar">
        <button type="button" class="icon-btn js-sidebar-toggle" aria-label="${t('common.toggleSidebar')}" title="${t('common.toggleSidebar')}">
          <i class="fa-solid fa-bars"></i>
        </button>
        <form class="topbar-search js-topbar-search" role="search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" placeholder="${t('common.search')}" aria-label="${t('common.search')}">
          <kbd>⌘K</kbd>
        </form>
        <div class="topbar-spacer"></div>

        <div class="dropdown">
          <button type="button" class="icon-btn" data-dropdown-toggle aria-label="${t('common.notifications')}" aria-expanded="false">
            <i class="fa-regular fa-bell"></i><span class="notify-dot"></span>
          </button>
          <div class="dropdown-menu notif-menu">
            <div class="dropdown-head">
              <strong>${t('common.notifications')}</strong>
              <button type="button" data-action="preview">${t('common.markAllRead')}</button>
            </div>
            <div class="notif-list">${notifItems}</div>
            <a href="#" class="dropdown-foot" data-action="preview">${t('common.viewAllNotifications')}</a>
          </div>
        </div>

        <div class="dropdown">
          <button type="button" class="icon-btn" data-dropdown-toggle aria-label="${t('common.language')}" aria-expanded="false" style="width:auto;padding-inline:10px;display:inline-flex;align-items:center;gap:6px">
            <i class="fa-solid fa-globe"></i>
            <span class="num" style="font-size:10.5px;font-weight:700">${PV.lang.toUpperCase()}</span>
            <i class="fa-solid fa-chevron-down" style="font-size:8px;opacity:.6"></i>
          </button>
          <div class="dropdown-menu">
            <button type="button" class="dropdown-item${PV.lang === 'ar' ? ' is-active' : ''}" data-lang-switch="ar">
              <i class="fa-solid fa-language"></i>العربية${PV.lang === 'ar' ? '<i class="fa-solid fa-check dropdown-check"></i>' : ''}
            </button>
            <button type="button" class="dropdown-item${PV.lang === 'en' ? ' is-active' : ''}" data-lang-switch="en">
              <i class="fa-solid fa-language"></i>English${PV.lang === 'en' ? '<i class="fa-solid fa-check dropdown-check"></i>' : ''}
            </button>
          </div>
        </div>

        <span class="topbar-divider"></span>

        <div class="dropdown">
          <button type="button" class="user-trigger" data-dropdown-toggle aria-expanded="false">
            <span class="avatar">${t('user.initials')}</span>
            <span class="user-meta">
              <span class="user-name">${t('user.name')}</span>
              <span class="user-role">${t('user.role')}</span>
            </span>
            <i class="fa-solid fa-chevron-down"></i>
          </button>
          <div class="dropdown-menu user-menu">
            <div class="user-menu-head"><strong>${t('user.name')}</strong><span>admin@lyvo.store</span></div>
            <button type="button" class="dropdown-item" data-action="preview"><i class="fa-regular fa-user"></i>${t('common.profile')}</button>
            <button type="button" class="dropdown-item" data-action="preview"><i class="fa-solid fa-store"></i>${t('common.storeSettings')}</button>
            <button type="button" class="dropdown-item is-danger" data-page="login"><i class="fa-solid fa-arrow-right-from-bracket"></i>${t('common.logout')}</button>
          </div>
        </div>
      </header>`;
  }

  /* ---------------- Modal ---------------- */
  function modalHTML() {
    return `
      <div class="modal" id="pvModal" aria-hidden="true">
        <div class="modal-backdrop" data-modal-close></div>
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="pvModalTitle">
          <div class="modal-body">
            <div class="modal-icon tone-danger-bg" id="pvModalIcon"><i class="fa-solid fa-trash-can"></i></div>
            <h3 class="modal-title" id="pvModalTitle"></h3>
            <p class="modal-desc" id="pvModalDesc"></p>
            <div class="modal-note" id="pvModalNote"><i class="fa-solid fa-triangle-exclamation"></i><span></span></div>
            <div class="modal-actions">
              <button type="button" class="btn btn-secondary" data-modal-close id="pvModalCancel"></button>
              <button type="button" class="btn btn-danger" id="pvModalConfirm"></button>
            </div>
          </div>
        </div>
      </div>`;
  }

  function openModal(cfg) {
    const modal = document.getElementById('pvModal');
    if (!modal) return;
    lastFocused = document.activeElement;
    modal.querySelector('#pvModalIcon').className = 'modal-icon ' + (cfg.tone || 'tone-danger-bg');
    modal.querySelector('#pvModalIcon').innerHTML = '<i class="fa-solid ' + (cfg.icon || 'fa-trash-can') + '"></i>';
    modal.querySelector('#pvModalTitle').textContent = cfg.title || '';
    modal.querySelector('#pvModalDesc').textContent = cfg.desc || '';
    const note = modal.querySelector('#pvModalNote');
    if (cfg.note) { note.hidden = false; note.querySelector('span').textContent = cfg.note; }
    else { note.hidden = true; }
    modal.querySelector('#pvModalCancel').textContent = cfg.cancelText || PV.t('common.cancel');
    const confirmBtn = modal.querySelector('#pvModalConfirm');
    confirmBtn.textContent = cfg.confirmText || PV.t('common.save');
    confirmBtn.className = 'btn ' + (cfg.confirmClass || 'btn-danger');
    modalConfirmHandler = cfg.onConfirm || null;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    setTimeout(function () { confirmBtn.focus(); }, 40);
  }

  function closeModal() {
    const modal = document.getElementById('pvModal');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    modalConfirmHandler = null;
    if (lastFocused && typeof lastFocused.focus === 'function' && document.contains(lastFocused)) {
      lastFocused.focus();
    }
  }

  function openModalByName(name) {
    const t = PV.t;
    if (name === 'rollback') {
      openModal({
        tone: 'tone-warning-bg',
        icon: 'fa-rotate-left',
        title: t('rollback.title'),
        desc: t('rollback.desc'),
        note: t('rollback.warning'),
        confirmText: t('rollback.confirm'),
        cancelText: t('rollback.keep'),
        confirmClass: 'btn btn-danger',
        onConfirm: function () { toast('info', t('rollback.toast')); }
      });
      return;
    }
    openModal({
      tone: 'tone-danger-bg',
      icon: 'fa-trash-can',
      title: t('comp.modal.title'),
      desc: t('comp.modal.desc'),
      note: t('comp.modal.note'),
      confirmText: t('comp.modal.confirm'),
      cancelText: t('common.cancel'),
      confirmClass: 'btn btn-danger',
      onConfirm: function () { toast('success', t('comp.toast.deleted')); }
    });
  }

  /* ---------------- Toast ---------------- */
  function toast(tone, message) {
    const stack = document.getElementById('toasts');
    if (!stack) return;
    const info = ICON_TONES[tone] || ICON_TONES.info;
    const el = document.createElement('div');
    el.className = 'toast';
    el.setAttribute('role', 'status');
    el.innerHTML = '<span class="toast-icon ' + info.tone + '"><i class="fa-solid ' + info.icon + '"></i></span><span>' + message + '</span>';
    while (stack.children.length >= 4) stack.removeChild(stack.firstElementChild);
    stack.appendChild(el);
    setTimeout(function () { el.classList.add('is-leaving'); }, 3000);
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3260);
  }

  /* ---------------- Animations ---------------- */
  function initCountups(root) {
    const scope = root || document;
    const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    scope.querySelectorAll('[data-countup]').forEach(function (el) {
      if (el.dataset.countupDone) return;
      el.dataset.countupDone = '1';
      const target = Number(el.dataset.countup) || 0;
      if (reduce) { el.textContent = PV.n(target); return; }
      const start = performance.now();
      const duration = 720;
      function frame(now) {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = PV.n(Math.round(target * eased));
        if (p < 1) requestAnimationFrame(frame);
      }
      requestAnimationFrame(frame);
    });
  }

  function setProgress(el, value) {
    if (!el) return;
    el.style.setProperty('--value', String(Math.max(0, Math.min(1, value))));
  }

  function initProgress(root) {
    const scope = root || document;
    scope.querySelectorAll('.progress[data-progress]').forEach(function (el) {
      const val = parseFloat(el.dataset.progress) || 0;
      if (el.closest('.import-progress-panel')) { setProgress(el, val); return; }
      requestAnimationFrame(function () { requestAnimationFrame(function () { setProgress(el, val); }); });
    });
  }

  /* ---------------- Page render ---------------- */
  function renderApp() {
    const app = document.getElementById('app');
    const isLogin = PV.page === 'login';
    document.documentElement.lang = PV.lang;
    document.documentElement.dir = PV.lang === 'ar' ? 'rtl' : 'ltr';
    document.body.classList.toggle('is-login', isLogin);

    const renderPage = PV_PAGES[PV.page] || PV_PAGES.dashboard;
    let html = '';
    if (isLogin) {
      html = renderPage();
    } else {
      html = `
        <div class="app-shell">
          <div class="sidebar-overlay" id="sidebarOverlay"></div>
          ${sidebarHTML()}
          <div class="main">
            ${topbarHTML()}
            <main class="page">${renderPage()}</main>
          </div>
        </div>`;
    }
    app.innerHTML = html + modalHTML();

    document.title = 'Lyvo — ' + PV.t(PV.page === 'dashboard' ? 'dash.title' : PV.page === 'products' ? 'products.title' : PV.page === 'form' ? 'form.title' : PV.page === 'import' ? 'import.title' : PV.page === 'login' ? 'login.submit' : 'comp.title');

    initCountups(app);
    initProgress(app);
    initProductForm();
    initImport();
    window.scrollTo(0, 0);
  }

  /* ---------------- Product form ---------------- */
  function initProductForm() {
    const form = document.getElementById('productForm');
    if (!form) return;
    const titleEl = form.querySelector('.js-pv-title');
    const priceEl = form.querySelector('.js-pv-price');
    const descEl = form.querySelector('.js-pv-desc');

    function currentName() {
      const input = form.querySelector('[data-live-name="' + PV.lang + '"]');
      return input ? input.value.trim() : '';
    }
    function currentDesc() {
      const input = form.querySelector('[data-live-desc="' + PV.lang + '"]');
      return input ? input.value.trim() : '';
    }
    function syncTitle() {
      const val = currentName();
      if (titleEl && val) titleEl.textContent = val;
      if (descEl) descEl.textContent = currentDesc() || PV.t('form.preview.desc');
    }
    form.querySelectorAll('[data-live-name]').forEach(function (input) {
      input.addEventListener('input', function () {
        if (input.dataset.liveName === PV.lang) {
          if (titleEl) titleEl.textContent = input.value.trim() || input.value;
        }
        clearFieldError(input);
      });
    });
    form.querySelectorAll('[data-live-desc]').forEach(function (input) {
      input.addEventListener('input', function () {
        if (input.dataset.liveDesc === PV.lang && descEl) descEl.textContent = input.value.trim() || PV.t('form.preview.desc');
      });
    });
    const priceInput = form.querySelector('#priceInput');
    if (priceInput) {
      priceInput.addEventListener('input', function () {
        const v = parseFloat(priceInput.value);
        if (priceEl) priceEl.textContent = '$' + (isFinite(v) ? v : 0).toFixed(2);
        clearFieldError(priceInput);
      });
    }
    form.querySelectorAll('.form-control').forEach(function (input) {
      if (input.type !== 'number') {
        input.addEventListener('input', function () { clearFieldError(input); });
      }
    });
    // initial preview
    syncTitle();
  }

  function clearFieldError(input) {
    input.classList.remove('is-invalid');
    const group = input.closest('.form-group');
    if (group) {
      const err = group.querySelector('.js-error');
      if (err) err.hidden = true;
    }
  }

  function showFieldError(input, message) {
    input.classList.add('is-invalid');
    const group = input.closest('.form-group');
    if (!group) return;
    const err = group.querySelector('.js-error');
    if (err) {
      if (message) err.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i>' + message;
      err.hidden = false;
    }
  }

  function handleProductSubmit(form) {
    const t = PV.t;
    const nameEn = form.querySelector('#nameEnInput');
    const nameAr = form.querySelector('#nameArInput');
    const sku = form.querySelector('#skuInput');
    const price = form.querySelector('#priceInput');
    let firstInvalid = null;

    [
      { el: nameEn, valid: nameEn.value.trim().length > 0, msg: t('form.required') },
      { el: nameAr, valid: nameAr.value.trim().length > 0, msg: t('form.required') },
      { el: sku, valid: sku.value.trim().length > 0, msg: t('form.skuInvalid') },
      { el: price, valid: isFinite(parseFloat(price.value)) && parseFloat(price.value) > 0, msg: t('form.priceInvalid') }
    ].forEach(function (f) {
      if (f.valid) { clearFieldError(f.el); }
      else { showFieldError(f.el, f.msg); if (!firstInvalid) firstInvalid = f.el; }
    });
    if (firstInvalid) { firstInvalid.focus(); return; }

    const btn = document.getElementById('saveProductBtn');
    if (!btn || btn.classList.contains('is-loading')) return;
    const label = btn.querySelector('.btn-label');
    const spinner = document.createElement('span');
    spinner.className = 'spinner';
    btn.insertBefore(spinner, btn.firstChild);
    btn.classList.add('is-loading');
    btn.disabled = true;
    if (label) label.textContent = t('form.saving');

    setTimeout(function () {
      spinner.remove();
      btn.classList.remove('is-loading');
      btn.disabled = false;
      if (label) label.textContent = t('form.save');
      toast('success', t('form.saveSuccess'));
    }, 1100);
  }

  function handleLoginSubmit(form) {
    const t = PV.t;
    const email = form.querySelector('#loginEmail');
    const password = form.querySelector('#loginPassword');
    let ok = true;
    [email, password].forEach(function (el) {
      if (!el.value.trim()) { el.classList.add('is-invalid'); ok = false; } else el.classList.remove('is-invalid');
    });
    if (!ok) { email.focus(); return; }

    const btn = document.getElementById('loginSubmit');
    if (!btn || btn.classList.contains('is-loading')) return;
    const label = btn.querySelector('.btn-label');
    const oldIcon = btn.querySelector('i');
    const spinner = document.createElement('span');
    spinner.className = 'spinner';
    btn.insertBefore(spinner, btn.firstChild);
    if (oldIcon) oldIcon.style.display = 'none';
    btn.classList.add('is-loading');
    btn.disabled = true;
    if (label) label.textContent = t('login.signingIn');

    setTimeout(function () {
      spinner.remove();
      if (oldIcon) oldIcon.style.display = '';
      btn.classList.remove('is-loading');
      btn.disabled = false;
      if (label) label.textContent = t('login.submit');
      toast('success', t('login.toast'));
    }, 1000);
  }

  /* ---------------- Import page ---------------- */
  function initImport() {
    const dropzone = document.getElementById('importDropzone');
    if (!dropzone) return;
    const t = PV.t;
    const fileRow = document.getElementById('fileRow');
    const startBtn = document.getElementById('importStart');
    const removeBtn = document.getElementById('removeFileBtn');
    const progressPanel = document.getElementById('importProgress');
    const progressBar = document.getElementById('progressBar');
    const progressLabel = document.getElementById('progressLabel');
    const progressMeta = document.getElementById('progressMeta');
    const steps = Array.from(document.querySelectorAll('#importSteps .step'));
    let timer = null;

    function setSteps(doneUpTo, activeStep) {
      steps.forEach(function (s) {
        const n = parseInt(s.dataset.step, 10);
        s.classList.toggle('is-done', n <= doneUpTo);
        s.classList.toggle('is-active', n === activeStep);
      });
    }

    function selectFile() {
      if (!fileRow.hidden) return;
      fileRow.hidden = false;
      startBtn.disabled = false;
      progressPanel.hidden = true;
      setProgress(progressBar, 0);
      progressBar.classList.remove('progress-success');
      setSteps(0, 1);
      toast('info', t('import.toast.selected'));
    }

    function removeFile() {
      if (timer) { clearInterval(timer); timer = null; }
      fileRow.hidden = true;
      startBtn.disabled = true;
      progressPanel.hidden = true;
      setProgress(progressBar, 0);
      progressBar.classList.remove('progress-success');
      setSteps(0, 1);
      startBtn.disabled = true;
      const label = startBtn.querySelector('.btn-label');
      if (label) label.textContent = t('import.start');
      toast('info', t('import.toast.removed'));
    }

    function startImport() {
      if (startBtn.disabled || startBtn.classList.contains('is-loading')) return;
      const label = startBtn.querySelector('.btn-label');
      const spinner = document.createElement('span');
      spinner.className = 'spinner';
      startBtn.insertBefore(spinner, startBtn.firstChild);
      startBtn.classList.add('is-loading');
      startBtn.disabled = true;
      if (label) label.textContent = t('import.starting');
      setSteps(2, 3);

      setTimeout(function () {
        spinner.remove();
        startBtn.classList.remove('is-loading');
        progressPanel.hidden = false;
        const total = 1547;
        let p = 0;
        progressLabel.textContent = t('import.progressLabel');
        progressMeta.textContent = t('import.progressStep', { percent: '0', processed: '0', total: PV.n(total) });
        setProgress(progressBar, 0);
        timer = setInterval(function () {
          p = Math.min(100, p + 2.5);
          const ratio = p / 100;
          setProgress(progressBar, ratio);
          progressMeta.textContent = t('import.progressStep', {
            percent: String(Math.round(p)),
            processed: PV.n(Math.round(total * ratio)),
            total: PV.n(total)
          });
          if (p >= 100) {
            clearInterval(timer);
            timer = null;
            progressBar.classList.add('progress-success');
            progressLabel.textContent = t('import.progressDone');
            steps.forEach(function (s) { s.classList.add('is-done'); s.classList.remove('is-active'); });
            startBtn.disabled = false;
            if (label) label.textContent = t('import.start');
            toast('success', t('import.toast.done'));
          }
        }, 50);
      }, 450);
    }

    dropzone.addEventListener('click', selectFile);
    dropzone.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectFile(); }
    });
    if (removeBtn) removeBtn.addEventListener('click', function (e) { e.stopPropagation(); removeFile(); });
    if (startBtn) startBtn.addEventListener('click', startImport);
  }

  /* ---------------- Global events ---------------- */
  function closeDropdowns(except) {
    document.querySelectorAll('.dropdown.is-open').forEach(function (dd) {
      if (dd === except) return;
      dd.classList.remove('is-open');
      const btn = dd.querySelector('[data-dropdown-toggle]');
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  }

  function handleAction(el) {
    const action = el.dataset.action;
    if (!action) return false;

    if (action === 'preview') {
      toast('info', PV.t('common.previewNote'));
      return true;
    }
    if (action === 'open-modal') {
      openModalByName(el.dataset.modal || 'delete');
      return true;
    }
    if (action === 'toast') {
      toast(el.dataset.tone || 'info', PV.t(el.dataset.msgKey || 'common.previewNote'));
      return true;
    }
    if (action === 'clear-filters') {
      const row = el.closest('.chips-row');
      if (row) {
        row.querySelectorAll('.chip').forEach(function (chip) {
          chip.classList.add('is-removing');
        });
        setTimeout(function () { row.hidden = true; }, 220);
        toast('info', PV.t('products.filtersCleared'));
      }
      return true;
    }
    if (action === 'select-file') {
      return true; // handled in initImport
    }
    return true;
  }

  document.addEventListener('click', function (e) {
    // modal close
    const modalClose = e.target.closest('[data-modal-close]');
    if (modalClose) { closeModal(); return; }

    // dropdown toggle
    const ddToggle = e.target.closest('[data-dropdown-toggle]');
    if (ddToggle) {
      e.preventDefault();
      const dd = ddToggle.closest('.dropdown');
      const willOpen = !dd.classList.contains('is-open');
      closeDropdowns(dd);
      dd.classList.toggle('is-open', willOpen);
      ddToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      return;
    }

    // language switch
    const langBtn = e.target.closest('[data-lang-switch]');
    if (langBtn) {
      const lang = langBtn.dataset.langSwitch;
      closeDropdowns();
      if (lang !== PV.lang) sendToShell('setLang', { lang: lang });
      return;
    }

    // view toggle (products table/grid)
    const viewBtn = e.target.closest('[data-view]');
    if (viewBtn) {
      const group = viewBtn.closest('.seg-control');
      if (group) group.querySelectorAll('button').forEach(function (b) { b.classList.toggle('is-active', b === viewBtn); });
      const card = viewBtn.closest('.product-card');
      if (card) {
        card.querySelectorAll('[data-view-panel]').forEach(function (panel) {
          panel.hidden = panel.dataset.viewPanel !== viewBtn.dataset.view;
        });
      }
      return;
    }

    // tabs
    const tabBtn = e.target.closest('[data-tab]');
    if (tabBtn) {
      const scope = tabBtn.closest('[data-tab-scope]');
      if (scope) {
        scope.querySelectorAll('.tab').forEach(function (b) { b.classList.toggle('is-active', b === tabBtn); });
        scope.querySelectorAll('[data-tab-panel]').forEach(function (panel) {
          panel.hidden = panel.dataset.tabPanel !== tabBtn.dataset.tab;
        });
      }
      return;
    }

    // password toggle
    const pwBtn = e.target.closest('[data-password-toggle]');
    if (pwBtn) {
      const input = document.getElementById(pwBtn.dataset.passwordToggle);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      const icon = pwBtn.querySelector('i');
      if (icon) icon.className = show ? 'fa-solid fa-eye-slash' : 'fa-regular fa-eye';
      const label = show ? (pwBtn.dataset.hideLabel || 'Hide password') : (pwBtn.dataset.showLabel || 'Show password');
      pwBtn.setAttribute('aria-label', label);
      pwBtn.setAttribute('title', label);
      return;
    }

    // chip remove
    const chipBtn = e.target.closest('.chip button');
    if (chipBtn) {
      const chip = chipBtn.closest('.chip');
      const row = chip.closest('.chips-row');
      chip.classList.add('is-removing');
      setTimeout(function () {
        chip.remove();
        if (row && !row.querySelector('.chip')) {
          row.hidden = true;
        }
      }, 200);
      toast('info', PV.t('products.chipRemoved'));
      return;
    }

    // sidebar group toggle
    const groupToggle = e.target.closest('.nav-group-toggle');
    if (groupToggle && !groupToggle.dataset.page && !groupToggle.dataset.action) {
      const group = groupToggle.closest('.nav-group');
      const open = group.classList.toggle('is-open');
      groupToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      return;
    }

    // sidebar mobile toggle
    if (e.target.closest('.js-sidebar-toggle')) {
      if (window.innerWidth <= 991) {
        document.body.classList.remove('sidebar-collapsed');
        document.body.classList.toggle('sidebar-open');
      } else {
        document.body.classList.toggle('sidebar-collapsed');
      }
      return;
    }
    if (e.target.closest('#sidebarOverlay')) {
      document.body.classList.remove('sidebar-open');
      return;
    }

    // navigation buttons (data-page)
    const pageEl = e.target.closest('[data-page]');
    if (pageEl) {
      if (pageEl.tagName === 'A' || pageEl.tagName === 'BUTTON') e.preventDefault();
      closeDropdowns();
      const target = pageEl.dataset.page;
      document.body.classList.remove('sidebar-open');
      if (target && target !== PV.page) sendToShell('setPage', { page: target });
      return;
    }

    // generic actions
    const actionEl = e.target.closest('[data-action]');
    if (actionEl) {
      if (actionEl.tagName === 'A' || actionEl.tagName === 'BUTTON') e.preventDefault();
      if (handleAction(actionEl)) {
        closeDropdowns();
        return;
      }
    }

    // click outside dropdown
    if (!e.target.closest('.dropdown')) closeDropdowns();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      const modal = document.getElementById('pvModal');
      if (modal && modal.classList.contains('is-open')) { closeModal(); return; }
      closeDropdowns();
      document.body.classList.remove('sidebar-open');
    }
  });

  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form.id === 'productForm') {
      e.preventDefault();
      handleProductSubmit(form);
    } else if (form.id === 'loginForm') {
      e.preventDefault();
      handleLoginSubmit(form);
    } else if (form.classList.contains('js-topbar-search')) {
      e.preventDefault();
      toast('info', PV.t('common.previewNote'));
    }
  });

  // modal confirm
  document.addEventListener('click', function (e) {
    if (e.target.closest('#pvModalConfirm')) {
      const fn = modalConfirmHandler;
      closeModal();
      if (fn) fn();
    }
  });

  // expose helpers for debugging / pages
  PV.toast = toast;
  PV.setProgress = setProgress;

  /* ---------------- Boot ---------------- */
  const params = new URLSearchParams(window.location.search);
  PV.page = params.get('page') || 'dashboard';
  PV.lang = params.get('lang') === 'en' ? 'en' : 'ar';
  if (!PV_PAGES[PV.page]) PV.page = 'dashboard';

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderApp);
  } else {
    renderApp();
  }
})(window.PV);
