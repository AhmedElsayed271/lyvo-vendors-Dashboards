/* ============================================================
   preview-pages-components.js : Design system showcase
   ============================================================ */

(function (PV) {
  const D = window.PREVIEW_DATA;

  PV_PAGES.components = function () {
    const t = PV.t;
    const L = PV.L;

    const colors = [
      { key: 'color.primary', hex: '#4f46e5' },
      { key: 'color.primaryDark', hex: '#4338ca' },
      { key: 'color.primaryLight', hex: '#eef2ff' },
      { key: 'color.bg', hex: '#f4f6fb' },
      { key: 'color.surface', hex: '#ffffff' },
      { key: 'color.border', hex: '#e6e9f0' },
      { key: 'color.text', hex: '#1e2432' },
      { key: 'color.muted', hex: '#6b7280' },
      { key: 'color.success', hex: '#10b981' },
      { key: 'color.warning', hex: '#f59e0b' },
      { key: 'color.danger', hex: '#ef4444' },
      { key: 'color.info', hex: '#3b82f6' },
      { key: 'color.sidebar', hex: '#111827' }
    ];

    const colorHTML = colors.map(function (c) {
      return `
        <div class="swatch">
          <div class="swatch-chip" style="background:${c.hex}"></div>
          <div class="swatch-meta">
            <div class="swatch-name">${t(c.key)}</div>
            <div class="swatch-hex"><bdi dir="ltr">${c.hex}</bdi></div>
          </div>
        </div>`;
    }).join('');

    const statCards = [
      { label: t('dash.stats.products'), value: 1284, trend: '+12.5%', dir: 'up', icon: 'fa-cube', tone: 'tone-primary-bg' },
      { label: t('dash.stats.vendors'), value: 96, trend: '+4', dir: 'up', icon: 'fa-store', tone: 'tone-info-bg' },
      { label: t('dash.stats.imports'), value: 24, trend: '+8.2%', dir: 'up', icon: 'fa-file-import', tone: 'tone-success-bg' },
      { label: t('dash.stats.notifications'), value: 3, trend: '+2', dir: 'up', icon: 'fa-bell', tone: 'tone-warning-bg' }
    ].map(function (s) {
      return `
        <div class="card stat-card hover-lift">
          <div class="stat-top">
            <div>
              <div class="stat-label">${s.label}</div>
              <div class="stat-value" data-countup="${s.value}">0</div>
            </div>
            <span class="stat-icon ${s.tone}"><i class="fa-solid ${s.icon}"></i></span>
          </div>
          <div class="stat-foot">
            <span class="trend ${s.dir}"><i class="fa-solid fa-arrow-trend-up"></i>${s.trend}</span>
            <span class="stat-note">${t('dash.vsLast')}</span>
          </div>
        </div>`;
    }).join('');

    const tableRows = D.products.slice(0, 4).map(function (p) {
      return `
        <tr>
          <td data-primary>
            <div class="entity">
              <span class="thumb thumb-${p.thumb}"><i class="fa-solid ${p.icon}"></i></span>
              <div>
                <div class="entity-name">${L(p.name)}</div>
                <div class="entity-sub">${p.sku}</div>
              </div>
            </div>
          </td>
          <td data-label="${t('products.col.vendor')}">${p.vendor}</td>
          <td data-label="${t('products.col.price')}"><span class="price-cell">$${p.price.toFixed(2)}</span></td>
          <td data-label="${t('products.col.qty')}">${PV.qtyBadge(p.qty)}</td>
          <td data-label="${t('products.col.status')}">${PV.statusBadge(p.status)}</td>
        </tr>`;
    }).join('');

    const skeletonRows = `
      <div class="skeleton-row">
        <div class="skeleton" style="width:36px;height:36px;border-radius:10px"></div>
        <div class="grow loading-skeleton">
          <div class="skeleton" style="height:10px;width:72%"></div>
          <div class="skeleton" style="height:8px;width:46%"></div>
        </div>
      </div>
      <div class="skeleton-row" style="margin-top:12px">
        <div class="skeleton" style="width:36px;height:36px;border-radius:10px"></div>
        <div class="grow loading-skeleton">
          <div class="skeleton" style="height:10px;width:58%"></div>
          <div class="skeleton" style="height:8px;width:36%"></div>
        </div>
      </div>
      <div class="skeleton-row" style="margin-top:12px">
        <div class="skeleton" style="width:36px;height:36px;border-radius:10px"></div>
        <div class="grow loading-skeleton">
          <div class="skeleton" style="height:10px;width:64%"></div>
          <div class="skeleton" style="height:8px;width:42%"></div>
        </div>
      </div>
    `;

    return `
      <div class="page-head reveal">
        <div class="page-head-main">
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="#"><i class="fa-solid fa-house"></i> ${t('common.home')}</a>
            <i class="fa-solid fa-chevron-right sep-chevron"></i>
            <span>${t('comp.title')}</span>
          </nav>
          <h1 class="page-title">${t('comp.title')}</h1>
          <p class="page-subtitle">${t('comp.subtitle')}</p>
        </div>
      </div>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <span class="comp-eyebrow">${t('comp.eyebrow')}</span>
          <h2 class="comp-section-title">${t('comp.colors.title')}</h2>
          <p class="comp-section-sub">${t('comp.colors.sub')}</p>
        </div>
        <div class="card comp-panel">
          <div class="color-grid">${colorHTML}</div>
        </div>
      </section>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.type.title')}</h2>
          <p class="comp-section-sub">${t('comp.type.sub')}</p>
        </div>
        <div class="card comp-panel">
          <div class="type-row"><span class="type-tag">${t('comp.type.tagPage')}</span><span class="type-page">${t('comp.type.sample')}</span></div>
          <div class="type-row"><span class="type-tag">${t('comp.type.tagSection')}</span><span class="type-section">${t('comp.type.sample')}</span></div>
          <div class="type-row"><span class="type-tag">${t('comp.type.tagCard')}</span><span class="type-card">${t('comp.type.sample')}</span></div>
          <div class="type-row"><span class="type-tag">${t('comp.type.tagBody')}</span><span class="type-body">${t('comp.type.sampleBody')}</span></div>
          <div class="type-row"><span class="type-tag">${t('comp.type.tagMuted')}</span><span class="type-muted">${t('comp.type.sampleBody')}</span></div>
        </div>
      </section>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.buttons.title')}</h2>
          <p class="comp-section-sub">${t('comp.buttons.sub')}</p>
        </div>
        <div class="card comp-panel">
          <div class="btn-showcase">
            <button type="button" class="btn btn-primary" data-action="preview"><i class="fa-solid fa-plus"></i>${t('btn.primary')}</button>
            <button type="button" class="btn btn-secondary" data-action="preview">${t('btn.secondary')}</button>
            <button type="button" class="btn btn-soft" data-action="preview">${t('btn.soft')}</button>
            <button type="button" class="btn btn-outline" data-action="preview">${t('btn.outline')}</button>
            <button type="button" class="btn btn-ghost" data-action="preview">${t('btn.ghost')}</button>
            <button type="button" class="btn btn-danger" data-action="preview"><i class="fa-regular fa-trash-can"></i>${t('btn.danger')}</button>
            <button type="button" class="btn btn-secondary" data-action="preview"><i class="fa-solid fa-file-excel"></i>${t('btn.withIcon')}</button>
            <button type="button" class="btn btn-primary is-loading" disabled><span class="spinner"></span>${t('btn.loading')}</button>
            <button type="button" class="btn btn-primary" disabled>${t('btn.disabled')}</button>
          </div>
        </div>
      </section>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.forms.title')}</h2>
          <p class="comp-section-sub">${t('comp.forms.sub')}</p>
        </div>
        <div class="card comp-panel">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label" for="cName">${t('forms.fieldName')} <span class="opt">${t('forms.opt')}</span></label>
              <input id="cName" class="form-control" type="text" value="${t('forms.placeholder')}">
              <div class="form-hint"><i class="fa-solid fa-circle-info"></i>${t('forms.help')}</div>
            </div>
            <div class="form-group">
              <label class="form-label" for="cVendor">${t('forms.vendor')}</label>
              <select id="cVendor" class="form-control">
                <option>${t('forms.selectVendor')}</option>
                <option>Nova Gadgets</option>
                <option>Atlas Supply</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="cSku">${t('forms.sku')} <span class="req">*</span></label>
              <input id="cSku" class="form-control is-invalid" type="text" value="" placeholder="LX-1042">
              <div class="form-error"><i class="fa-solid fa-circle-exclamation"></i>${t('forms.errorMsg')}</div>
            </div>
            <div class="form-group">
              <label class="form-label" for="cPrice">${t('form.price')}</label>
              <div class="input-group">
                <span class="prefix">$</span>
                <input id="cPrice" class="form-control" type="number" value="129">
              </div>
            </div>
          </div>
          <div class="divider"></div>
          <div class="btn-showcase" style="gap:18px">
            <label class="check"><input type="checkbox" checked><span>${t('forms.checkbox')}</span></label>
            <label class="check"><input type="radio" name="cStock" checked><span>${t('forms.radio1')}</span></label>
            <label class="check"><input type="radio" name="cStock"><span>${t('forms.radio2')}</span></label>
            <label class="switch"><input type="checkbox" checked><span class="switch-track"></span><span>${t('forms.switch')}</span></label>
          </div>
        </div>
      </section>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.badges.title')}</h2>
          <p class="comp-section-sub">${t('comp.badges.sub')}</p>
        </div>
        <div class="demo-split">
          <div class="card comp-panel">
            <div class="badge-row" style="margin-bottom:16px">
              <span class="badge badge-success badge-dot">${t('status.active')}</span>
              <span class="badge badge-neutral badge-dot">${t('status.draft')}</span>
              <span class="badge badge-warning badge-dot">${t('status.low')}</span>
              <span class="badge badge-danger badge-dot">${t('status.failed')}</span>
              <span class="badge badge-info">${t('color.info')}</span>
              <span class="badge badge-primary">${t('status.completed')}</span>
            </div>
            <div class="alert-stack">
              <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div>${t('comp.alert.success')}</div></div>
              <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation"></i><div>${t('comp.alert.warning')}</div></div>
              <div class="alert alert-danger"><i class="fa-solid fa-circle-xmark"></i><div>${t('comp.alert.danger')}</div></div>
              <div class="alert alert-info"><i class="fa-solid fa-circle-info"></i><div>${t('comp.alert.info')}</div></div>
            </div>
          </div>
          <div class="card comp-panel">
            <div class="callout" style="margin-bottom:12px">
              <i class="fa-solid fa-lightbulb" style="margin-top:2px;color:var(--color-primary)"></i>
              <div><strong style="display:block;font-weight:700;color:var(--color-text);margin-bottom:2px">${t('import.callout.title')}</strong>${t('import.callout.tip2')}</div>
            </div>
            <div class="check-list" style="margin-top:14px">
              <div class="check-item"><span class="check-icon"><i class="fa-solid fa-check"></i></span><span>${t('import.guide.i1')}</span></div>
              <div class="check-item"><span class="check-icon"><i class="fa-solid fa-check"></i></span><span>${t('import.guide.i2')}</span></div>
              <div class="check-item"><span class="check-icon"><i class="fa-solid fa-check"></i></span><span>${t('import.guide.i3')}</span></div>
            </div>
          </div>
        </div>
      </section>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.stats.title')}</h2>
          <p class="comp-section-sub">${t('comp.stats.sub')}</p>
        </div>
        <div class="stat-grid">${statCards}</div>
      </section>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.tables.title')}</h2>
          <p class="comp-section-sub">${t('comp.tables.sub')}</p>
        </div>
        <div class="card">
          <div class="card-header">
            <div class="card-title">${t('comp.table.recent')}</div>
            <div class="spacer"></div>
            <button type="button" class="btn btn-secondary btn-sm" data-action="preview"><i class="fa-solid fa-file-excel"></i>${t('common.exportExcel')}</button>
          </div>
          <div class="table-wrap">
            <table class="table table-stack">
              <thead>
                <tr>
                  <th>${t('products.col.product')}</th>
                  <th>${t('products.col.vendor')}</th>
                  <th>${t('products.col.price')}</th>
                  <th>${t('products.col.qty')}</th>
                  <th>${t('products.col.status')}</th>
                </tr>
              </thead>
              <tbody>${tableRows}</tbody>
            </table>
          </div>
          <div class="pagination-bar">
            <span>${t('products.showing', { from: '1', to: '4', total: '1,284' })}</span>
            <div class="pagination">
              <button type="button" class="page-btn is-active">1</button>
              <button type="button" class="page-btn" data-action="preview">2</button>
              <button type="button" class="page-btn" data-action="preview">3</button>
              <button type="button" class="page-btn" data-action="preview">…</button>
              <button type="button" class="page-btn" data-action="preview">184</button>
            </div>
          </div>
        </div>
      </section>

      <section class="comp-section reveal">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.feedback.title')}</h2>
          <p class="comp-section-sub">${t('comp.feedback.sub')}</p>
        </div>
        <div class="demo-split">
          <div class="card comp-panel">
            <div class="btn-showcase">
              <button type="button" class="btn btn-primary" data-action="open-modal" data-modal="delete"><i class="fa-regular fa-trash-can"></i>${t('comp.feedback.modalBtn')}</button>
              <button type="button" class="btn btn-secondary" data-action="toast" data-tone="success" data-msg-key="comp.toast.success"><i class="fa-solid fa-circle-check" style="color:var(--color-success)"></i>${t('comp.feedback.toastSuccess')}</button>
              <button type="button" class="btn btn-secondary" data-action="toast" data-tone="warning" data-msg-key="comp.toast.warning"><i class="fa-solid fa-triangle-exclamation" style="color:var(--color-warning)"></i>${t('comp.feedback.toastWarning')}</button>
              <button type="button" class="btn btn-secondary" data-action="toast" data-tone="danger" data-msg-key="comp.toast.danger"><i class="fa-solid fa-circle-xmark" style="color:var(--color-danger)"></i>${t('comp.feedback.toastDanger')}</button>
              <button type="button" class="btn btn-secondary" data-action="toast" data-tone="info" data-msg-key="comp.toast.info"><i class="fa-solid fa-circle-info" style="color:var(--color-info)"></i>${t('comp.feedback.toastInfo')}</button>
            </div>
          </div>
          <div class="grid" style="gap:16px">
            <div class="card comp-panel">
              <div class="empty-state" style="padding:16px 12px 18px">
                <div class="empty-icon"><i class="fa-solid fa-box-open"></i></div>
                <div class="empty-title">${t('comp.empty.title')}</div>
                <div class="empty-desc">${t('comp.empty.desc')}</div>
                <button type="button" class="btn btn-primary btn-sm" data-page="form"><i class="fa-solid fa-plus"></i>${t('comp.empty.action')}</button>
              </div>
            </div>
            <div class="card comp-panel">
              <div class="card-subtitle" style="margin-bottom:10px;font-weight:600">${t('comp.loading')}</div>
              ${skeletonRows}
            </div>
          </div>
        </div>
      </section>

      <section class="comp-section reveal" style="margin-bottom:0">
        <div class="comp-section-head">
          <h2 class="comp-section-title">${t('comp.tabs.title')}</h2>
          <p class="comp-section-sub">${t('comp.tabs.sub')}</p>
        </div>
        <div class="card comp-panel" data-tab-scope="demo">
          <div class="tabs">
            <button type="button" class="tab is-active" data-tab="overview">${t('comp.tabs.overview')}</button>
            <button type="button" class="tab" data-tab="details">${t('comp.tabs.details')}</button>
            <button type="button" class="tab" data-tab="activity">${t('comp.tabs.activity')}</button>
          </div>
          <div class="tab-panels" data-tab-panel="overview">${t('comp.tabs.c1')}</div>
          <div class="tab-panels" data-tab-panel="details" hidden>${t('comp.tabs.c2')}</div>
          <div class="tab-panels" data-tab-panel="activity" hidden>${t('comp.tabs.c3')}</div>

          <div class="divider"></div>

          <div class="progress-demo-row" style="margin-bottom:14px">
            <span class="progress-demo-label">72%</span>
            <div class="progress grow" data-progress="0.72"><div class="progress-bar"></div></div>
            <span class="muted" style="font-size:11.5px">${t('comp.progress.label')}</span>
          </div>

          <div class="chips-row">
            <span class="chips-label">${t('products.activeFilters')}</span>
            <span class="chip">${t('products.chip.vendor')}<button type="button" aria-label="${t('products.filter.reset')}"><i class="fa-solid fa-xmark"></i></button></span>
            <span class="chip">${t('products.chip.status')}<button type="button" aria-label="${t('products.filter.reset')}"><i class="fa-solid fa-xmark"></i></button></span>
            <button type="button" class="clear-all" data-action="clear-filters">${t('products.clearAll')}</button>
          </div>
        </div>
      </section>
    `;
  };
})(window.PV);
