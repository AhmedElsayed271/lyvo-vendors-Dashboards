/* ============================================================
   preview-pages-dashboard.js : Dashboard home preview
   ============================================================ */

(function (PV) {
  const D = window.PREVIEW_DATA;

  PV_PAGES.dashboard = function () {
    const t = PV.t;
    const L = PV.L;

    const stats = [
      { label: t('dash.stats.products'), value: 1284, trend: '+12.5%', dir: 'up', icon: 'fa-cube', tone: 'tone-primary-bg' },
      { label: t('dash.stats.vendors'), value: 96, trend: '+4', dir: 'up', icon: 'fa-store', tone: 'tone-info-bg' },
      { label: t('dash.stats.imports'), value: 24, trend: '+8.2%', dir: 'up', icon: 'fa-file-import', tone: 'tone-success-bg' },
      { label: t('dash.stats.notifications'), value: 3, trend: '+2', dir: 'up', icon: 'fa-bell', tone: 'tone-warning-bg' }
    ];

    const statHTML = stats.map(function (s) {
      return `
        <div class="card stat-card hover-lift reveal">
          <div class="stat-top">
            <div>
              <div class="stat-label">${s.label}</div>
              <div class="stat-value" data-countup="${s.value}">0</div>
            </div>
            <span class="stat-icon ${s.tone}"><i class="fa-solid ${s.icon}"></i></span>
          </div>
          <div class="stat-foot">
            <span class="trend ${s.dir}"><i class="fa-solid fa-arrow-trend-${s.dir === 'up' ? 'up' : 'down'}"></i>${s.trend}</span>
            <span class="stat-note">${t('dash.vsLast')}</span>
          </div>
        </div>`;
    }).join('');

    const weeks = [1, 2, 3, 4, 5, 6].map(function (n) {
      return `<span>${t('dash.week')} ${n}</span>`;
    }).join('');

    const importsRows = D.imports.map(function (imp) {
      const result = imp.status === 'rolled'
        ? '<span class="muted">—</span>'
        : t('dash.result', { created: PV.n(imp.created), updated: PV.n(imp.updated) });
      return `
        <tr>
          <td data-primary>
            <div class="entity">
              <span class="thumb ${imp.icon === 'fa-file-csv' ? 'thumb-g2' : 'thumb-g3'}"><i class="fa-solid ${imp.icon}"></i></span>
              <div>
                <div class="entity-name">${imp.file}</div>
                <div class="entity-sub">${t('nav.products.history')}</div>
              </div>
            </div>
          </td>
          <td data-label="${t('dash.col.status')}">${PV.statusBadge(imp.status)}</td>
          <td data-label="${t('dash.col.result')}">${result}</td>
          <td data-label="${t('dash.col.date')}" class="muted">${L(imp.date)}</td>
        </tr>`;
    }).join('');

    const vendorRows = D.vendors.map(function (v, i) {
      return `
        <div class="list-row">
          <span class="thumb thumb-g${i + 1}">${v.name.charAt(0)}</span>
          <div class="grow">
            <div class="list-title"><span>${v.name}</span><span>${t('dash.vendors.count', { n: v.count })}</span></div>
            <div class="progress progress-sm" data-progress="${(v.pct / 100).toFixed(2)}"><div class="progress-bar"></div></div>
          </div>
        </div>`;
    }).join('');

    const lowRows = D.lowStock.map(function (idx) {
      const p = D.products[idx];
      const badge = p.qty === 0
        ? `<span class="badge badge-danger">${t('status.out')}</span>`
        : `<span class="badge badge-warning num">${t('dash.lowStock.left', { n: p.qty })}</span>`;
      return `
        <div class="low-stock-row">
          <span class="thumb thumb-${p.thumb}"><i class="fa-solid ${p.icon}"></i></span>
          <div class="grow">
            <div class="entity-name">${L(p.name)}</div>
            <div class="entity-sub">${p.sku} · ${p.vendor}</div>
          </div>
          ${badge}
        </div>`;
    }).join('');

    return `
      <div class="page-head reveal">
        <div class="page-head-main">
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="#"><i class="fa-solid fa-house"></i> ${t('common.home')}</a>
            <i class="fa-solid fa-chevron-right sep-chevron"></i>
            <span>${t('dash.title')}</span>
          </nav>
          <h1 class="page-title">${t('dash.title')}</h1>
          <p class="page-subtitle">${t('dash.subtitle')}</p>
        </div>
        <div class="page-actions">
          <button type="button" class="btn btn-secondary" data-action="preview">
            <i class="fa-regular fa-calendar"></i>${t('dash.last30')}
            <i class="fa-solid fa-chevron-down" style="font-size:9px;opacity:.6"></i>
          </button>
          <button type="button" class="btn btn-outline" data-page="import"><i class="fa-solid fa-file-arrow-up"></i>${t('common.importProducts')}</button>
          <button type="button" class="btn btn-primary" data-page="form"><i class="fa-solid fa-plus"></i>${t('common.addProduct')}</button>
        </div>
      </div>

      <div class="stat-grid stagger mb-16">${statHTML}</div>

      <div class="grid dash-row" style="margin-bottom:16px">
        <div class="card chart-card hover-lift reveal">
          <div class="card-header">
            <div>
              <div class="card-title">${t('dash.chart.title')}</div>
              <div class="card-subtitle">${t('dash.chart.sub')}</div>
            </div>
            <div class="spacer"></div>
            <div class="chart-legend">
              <span><span class="legend-dot" style="background:#4f46e5"></span>${t('dash.chart.created')}</span>
              <span><span class="legend-dot" style="background:#3b82f6"></span>${t('dash.chart.updated')}</span>
            </div>
          </div>
          <div class="card-body">
            <div class="chart-meta">
              <div>
                <div class="stat-label">${t('dash.chart.total')}</div>
                <div class="chart-total" data-countup="1547">0</div>
              </div>
            </div>
            <div class="chart-wrap">
              <svg class="chart-svg" viewBox="0 0 520 185" role="img" aria-label="${t('dash.chart.title')}">
                <defs>
                  <linearGradient id="areaFill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#6366f1" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="#6366f1" stop-opacity="0"/>
                  </linearGradient>
                </defs>
                <g stroke="#e9edf5" stroke-width="1">
                  <line x1="0" y1="35" x2="520" y2="35"/>
                  <line x1="0" y1="75" x2="520" y2="75"/>
                  <line x1="0" y1="115" x2="520" y2="115"/>
                  <line x1="0" y1="155" x2="520" y2="155"/>
                </g>
                <path d="M10 132 C45 118 70 104 100 106 C135 108 155 84 190 86 C225 88 250 62 285 64 C320 66 345 80 375 66 C405 52 435 34 470 30 C490 28 502 26 510 24 L510 170 L10 170 Z" fill="url(#areaFill)"/>
                <path d="M10 132 C45 118 70 104 100 106 C135 108 155 84 190 86 C225 88 250 62 285 64 C320 66 345 80 375 66 C405 52 435 34 470 30 C490 28 502 26 510 24" fill="none" stroke="#4f46e5" stroke-width="2.4" stroke-linecap="round"/>
                <path d="M10 152 C45 144 70 140 100 136 C135 132 155 120 190 124 C225 128 250 110 285 106 C320 102 345 116 375 104 C405 92 435 82 470 74 C490 70 502 68 510 66" fill="none" stroke="#3b82f6" stroke-width="2" stroke-dasharray="5 6" stroke-linecap="round"/>
                <g fill="#fff" stroke="#4f46e5" stroke-width="2.2">
                  <circle cx="100" cy="106" r="3.6"/>
                  <circle cx="190" cy="86" r="3.6"/>
                  <circle cx="285" cy="64" r="3.6"/>
                  <circle cx="375" cy="66" r="3.6"/>
                  <circle cx="470" cy="30" r="4.6" stroke-width="2.8"/>
                </g>
              </svg>
              <div class="chart-axis">${weeks}</div>
            </div>
          </div>
        </div>

        <div class="card hover-lift reveal">
          <div class="card-header">
            <div>
              <div class="card-title">${t('dash.vendors.title')}</div>
              <div class="card-subtitle">${t('dash.vendors.sub')}</div>
            </div>
          </div>
          <div class="card-body vendor-bars">${vendorRows}</div>
        </div>
      </div>

      <div class="grid dash-row">
        <div class="card hover-lift reveal">
          <div class="card-header">
            <div>
              <div class="card-title">${t('dash.imports.title')}</div>
              <div class="card-subtitle">${t('dash.imports.sub')}</div>
            </div>
            <div class="spacer"></div>
            <button type="button" class="btn btn-ghost btn-sm" data-page="import">${t('common.importHistory')}<i class="fa-solid fa-arrow-right"></i></button>
          </div>
          <div class="card-body flush">
            <div class="table-wrap">
              <table class="table table-sm table-stack">
                <thead>
                  <tr>
                    <th>${t('dash.col.file')}</th>
                    <th>${t('dash.col.status')}</th>
                    <th>${t('dash.col.result')}</th>
                    <th>${t('dash.col.date')}</th>
                  </tr>
                </thead>
                <tbody>${importsRows}</tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="card hover-lift reveal">
          <div class="card-header">
            <div>
              <div class="card-title">${t('dash.lowStock.title')}</div>
              <div class="card-subtitle">${t('dash.lowStock.sub')}</div>
            </div>
          </div>
          <div class="card-body">${lowRows}</div>
        </div>
      </div>
    `;
  };
})(window.PV);
