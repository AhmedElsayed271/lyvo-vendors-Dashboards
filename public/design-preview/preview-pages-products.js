/* ============================================================
   preview-pages-products.js : Products list + Product form
   ============================================================ */

(function (PV) {
  const D = window.PREVIEW_DATA;

  PV_PAGES.products = function () {
    const t = PV.t;
    const L = PV.L;

    const stats = [
      { label: t('products.stats.all'), value: 1284, icon: 'fa-boxes-stacked', tone: 'tone-primary-bg', active: true },
      { label: t('products.stats.active'), value: 1102, icon: 'fa-circle-check', tone: 'tone-success-bg' },
      { label: t('products.stats.draft'), value: 54, icon: 'fa-file-pen', tone: 'tone-info-bg' },
      { label: t('products.stats.low'), value: 12, icon: 'fa-triangle-exclamation', tone: 'tone-warning-bg' }
    ];

    const statHTML = stats.map(function (s) {
      return `
        <div class="card stat-card hover-lift is-filter-stat reveal${s.active ? ' is-active' : ''}" data-action="preview">
          <div class="stat-top">
            <div>
              <div class="stat-label">${s.label}</div>
              <div class="stat-value" data-countup="${s.value}">0</div>
            </div>
            <span class="stat-icon ${s.tone}"><i class="fa-solid ${s.icon}"></i></span>
          </div>
        </div>`;
    }).join('');

    const rows = D.products.map(function (p) {
      return `
        <tr>
          <td data-primary>
            <div class="entity">
              <span class="thumb thumb-${p.thumb}"><i class="fa-solid ${p.icon}"></i></span>
              <div>
                <div class="entity-name">${L(p.name)}</div>
                <div class="entity-sub">${p.sku} · ${L(p.category)}</div>
              </div>
            </div>
          </td>
          <td data-label="${t('products.col.vendor')}">${p.vendor}</td>
          <td data-label="${t('products.col.price')}"><span class="price-cell">$${p.price.toFixed(2)}</span></td>
          <td data-label="${t('products.col.qty')}">${PV.qtyBadge(p.qty)}</td>
          <td data-label="${t('products.col.status')}">${PV.statusBadge(p.status)}</td>
          <td data-label="${t('products.col.actions')}">
            <div class="table-actions">
              <button type="button" class="action-btn" title="${t('products.action.view')}" aria-label="${t('products.action.view')}" data-action="preview"><i class="fa-regular fa-eye"></i></button>
              <button type="button" class="action-btn" title="${t('products.action.edit')}" aria-label="${t('products.action.edit')}" data-page="form"><i class="fa-solid fa-pen"></i></button>
              <button type="button" class="action-btn" title="${t('products.action.images')}" aria-label="${t('products.action.images')}" data-action="preview"><i class="fa-regular fa-image"></i></button>
              <button type="button" class="action-btn is-danger" title="${t('products.action.delete')}" aria-label="${t('products.action.delete')}" data-action="open-modal" data-modal="delete"><i class="fa-regular fa-trash-can"></i></button>
            </div>
          </td>
        </tr>`;
    }).join('');

    const gridCards = D.products.map(function (p) {
      return `
        <div class="card hover-lift product-grid-card">
          <div class="product-grid-img thumb-${p.thumb}"><i class="fa-solid ${p.icon}"></i></div>
          <div class="product-grid-body">
            <div class="entity-name">${L(p.name)}</div>
            <div class="entity-sub">${p.sku} · ${p.vendor}</div>
            <div class="product-grid-foot">
              <span class="price-cell">$${p.price.toFixed(2)}</span>
              ${PV.statusBadge(p.status)}
            </div>
          </div>
        </div>`;
    }).join('');

    return `
      <div class="page-head reveal">
        <div class="page-head-main">
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="#"><i class="fa-solid fa-house"></i> ${t('common.home')}</a>
            <i class="fa-solid fa-chevron-right sep-chevron"></i>
            <span>${t('products.title')}</span>
          </nav>
          <h1 class="page-title">${t('products.title')}</h1>
          <p class="page-subtitle">${t('products.subtitle')}</p>
        </div>
        <div class="page-actions">
          <button type="button" class="btn btn-secondary" data-page="import"><i class="fa-solid fa-clock-rotate-left"></i>${t('common.importHistory')}</button>
          <button type="button" class="btn btn-outline" data-page="import"><i class="fa-solid fa-file-arrow-up"></i>${t('common.importProducts')}</button>
          <button type="button" class="btn btn-primary" data-page="form"><i class="fa-solid fa-plus"></i>${t('common.addProduct')}</button>
        </div>
      </div>

      <div class="stat-grid stagger mb-16">${statHTML}</div>

      <div class="card filters-card reveal" style="margin-bottom:16px">
        <div class="card-body">
          <div class="filters-grid">
            <div class="form-group">
              <label class="form-label" for="productSearch">${t('products.title')}</label>
              <div class="input-icon">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input id="productSearch" class="form-control" type="search" placeholder="${t('products.filter.search')}">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label" for="filterVendor">${t('products.col.vendor')}</label>
              <select id="filterVendor" class="form-control">
                <option>${t('products.filter.vendor')}</option>
                <option>Acme Tech</option>
                <option>Nova Gadgets</option>
                <option>Atlas Supply</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="filterCategory">${t('form.category')}</label>
              <select id="filterCategory" class="form-control">
                <option>${t('products.filter.category')}</option>
                <option>${L({ ar: 'إلكترونيات', en: 'Electronics' })}</option>
                <option>${L({ ar: 'إكسسوارات', en: 'Accessories' })}</option>
                <option>${L({ ar: 'المنزل', en: 'Home' })}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="filterStatus">${t('form.status')}</label>
              <select id="filterStatus" class="form-control">
                <option>${t('products.filter.status')}</option>
                <option>${t('status.active')}</option>
                <option>${t('status.draft')}</option>
                <option>${t('status.out')}</option>
              </select>
            </div>
            <div class="filter-actions">
              <button type="button" class="btn btn-secondary btn-icon" data-action="clear-filters" title="${t('products.filter.reset')}" aria-label="${t('products.filter.reset')}"><i class="fa-solid fa-rotate-left"></i></button>
              <button type="button" class="btn btn-primary" data-action="preview"><i class="fa-solid fa-sliders"></i>${t('products.filter.apply')}</button>
            </div>
          </div>
          <div class="chips-row js-chips-row">
            <span class="chips-label">${t('products.activeFilters')}</span>
            <span class="chip">${t('products.chip.vendor')}<button type="button" aria-label="${t('products.filter.reset')}"><i class="fa-solid fa-xmark"></i></button></span>
            <span class="chip">${t('products.chip.status')}<button type="button" aria-label="${t('products.filter.reset')}"><i class="fa-solid fa-xmark"></i></button></span>
            <span class="chip">${t('products.chip.price')}<button type="button" aria-label="${t('products.filter.reset')}"><i class="fa-solid fa-xmark"></i></button></span>
            <button type="button" class="clear-all" data-action="clear-filters">${t('products.clearAll')}</button>
          </div>
        </div>
      </div>

      <div class="card product-card reveal">
        <div class="card-header">
          <div class="card-title">${t('products.table.title')}</div>
          <span class="badge badge-neutral num">1,284</span>
          <div class="product-toolbar">
            <div class="seg-control" role="group" aria-label="View">
              <button type="button" class="is-active" data-view="table" title="${t('products.viewTable')}" aria-label="${t('products.viewTable')}"><i class="fa-solid fa-table-list"></i></button>
              <button type="button" data-view="grid" title="${t('products.viewGrid')}" aria-label="${t('products.viewGrid')}"><i class="fa-solid fa-table-cells-large"></i></button>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" data-action="preview"><i class="fa-solid fa-file-excel"></i>${t('common.exportExcel')}</button>
          </div>
        </div>

        <div class="card-body flush js-view-panel" data-view-panel="table">
          <div class="table-wrap">
            <table class="table table-stack">
              <thead>
                <tr>
                  <th>${t('products.col.product')}</th>
                  <th>${t('products.col.vendor')}</th>
                  <th>${t('products.col.price')}</th>
                  <th>${t('products.col.qty')}</th>
                  <th>${t('products.col.status')}</th>
                  <th style="text-align:end">${t('products.col.actions')}</th>
                </tr>
              </thead>
              <tbody>${rows}</tbody>
            </table>
          </div>
          <div class="pagination-bar">
            <span>${t('products.showing', { from: '1', to: '7', total: '1,284' })}</span>
            <div class="pagination">
              <button type="button" class="page-btn" disabled aria-label="Previous"><i class="fa-solid fa-chevron-left" style="font-size:9px"></i></button>
              <button type="button" class="page-btn is-active">1</button>
              <button type="button" class="page-btn" data-action="preview">2</button>
              <button type="button" class="page-btn" data-action="preview">3</button>
              <button type="button" class="page-btn" disabled>…</button>
              <button type="button" class="page-btn" data-action="preview">184</button>
              <button type="button" class="page-btn" data-action="preview" aria-label="Next"><i class="fa-solid fa-chevron-right" style="font-size:9px"></i></button>
            </div>
          </div>
        </div>

        <div class="card-body flush js-view-panel" data-view-panel="grid" hidden>
          <div class="product-grid">${gridCards}</div>
          <div class="pagination-bar">
            <span>${t('products.showing', { from: '1', to: '7', total: '1,284' })}</span>
            <div class="pagination">
              <button type="button" class="page-btn is-active">1</button>
              <button type="button" class="page-btn" data-action="preview">2</button>
              <button type="button" class="page-btn" data-action="preview">3</button>
            </div>
          </div>
        </div>
      </div>
    `;
  };

  PV_PAGES.form = function () {
    const t = PV.t;
    const L = PV.L;
    const demo = L(D.products[0].name);

    return `
      <div class="page-head reveal">
        <div class="page-head-main">
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="#"><i class="fa-solid fa-house"></i> ${t('common.home')}</a>
            <i class="fa-solid fa-chevron-right sep-chevron"></i>
            <a href="#" data-page="products">${t('products.title')}</a>
            <i class="fa-solid fa-chevron-right sep-chevron"></i>
            <span>${t('form.crumbEdit')}</span>
          </nav>
          <div class="page-title-row">
            <h1 class="page-title">${t('form.title')}</h1>
            ${PV.statusBadge('active')}
          </div>
          <p class="page-subtitle">${t('form.subtitle', { sku: 'LX-1042' })}</p>
        </div>
        <div class="page-actions">
          <button type="button" class="btn btn-secondary" data-action="preview"><i class="fa-regular fa-eye"></i>${t('common.viewProduct')}</button>
        </div>
      </div>

      <form id="productForm" novalidate>
        <div class="form-layout">
          <div class="main-col">
            <div class="card reveal" style="margin-bottom:16px">
              <div class="card-header">
                <span class="card-head-icon tone-primary-bg"><i class="fa-solid fa-circle-info"></i></span>
                <div>
                  <div class="card-title">${t('form.section.basic')}</div>
                  <div class="card-subtitle">${t('form.section.basicSub')}</div>
                </div>
              </div>
              <div class="card-body">
                <div class="form-grid">
                  <div class="form-group">
                    <label class="form-label" for="nameEnInput">${t('form.nameEn')} <span class="req">*</span></label>
                    <input id="nameEnInput" class="form-control" type="text" value="Wireless Headset Pro" data-live-name="en" required>
                    <div class="form-error js-error" hidden><i class="fa-solid fa-circle-exclamation"></i>${t('form.required')}</div>
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="nameArInput">${t('form.nameAr')} <span class="req">*</span></label>
                    <input id="nameArInput" class="form-control" type="text" value="${t('form.demoNameAr')}" data-live-name="ar" required>
                    <div class="form-error js-error" hidden><i class="fa-solid fa-circle-exclamation"></i>${t('form.required')}</div>
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="skuInput">${t('form.sku')} <span class="req">*</span></label>
                    <input id="skuInput" class="form-control" type="text" value="LX-1042" required>
                    <div class="form-error js-error" hidden><i class="fa-solid fa-circle-exclamation"></i>${t('form.skuInvalid')}</div>
                    <div class="form-hint"><i class="fa-solid fa-circle-info"></i>${t('form.skuHint')}</div>
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="formVendor">${t('form.vendor')}</label>
                    <select id="formVendor" class="form-control">
                      <option selected>Acme Tech</option>
                      <option>Nova Gadgets</option>
                      <option>Atlas Supply</option>
                    </select>
                  </div>
                  <div class="form-group" style="grid-column:1 / -1">
                    <label class="form-label" for="formCategory">${t('form.category')}</label>
                    <select id="formCategory" class="form-control">
                      <option selected>${L({ ar: 'إلكترونيات', en: 'Electronics' })}</option>
                      <option>${L({ ar: 'إكسسوارات', en: 'Accessories' })}</option>
                      <option>${L({ ar: 'المنزل', en: 'Home' })}</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <div class="card reveal" style="margin-bottom:16px">
              <div class="card-header">
                <span class="card-head-icon tone-success-bg"><i class="fa-solid fa-tag"></i></span>
                <div>
                  <div class="card-title">${t('form.section.pricing')}</div>
                  <div class="card-subtitle">${t('form.section.pricingSub')}</div>
                </div>
              </div>
              <div class="card-body">
                <div class="form-grid-3">
                  <div class="form-group">
                    <label class="form-label" for="priceInput">${t('form.price')} <span class="req">*</span></label>
                    <div class="input-group">
                      <span class="prefix">$</span>
                      <input id="priceInput" class="form-control" type="number" min="0" step="0.01" value="129" data-live-price required>
                    </div>
                    <div class="form-error js-error" hidden><i class="fa-solid fa-circle-exclamation"></i>${t('form.priceInvalid')}</div>
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="qtyInput">${t('form.qty')}</label>
                    <input id="qtyInput" class="form-control" type="number" min="0" value="84">
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="formStatus">${t('form.status')}</label>
                    <select id="formStatus" class="form-control">
                      <option selected>${t('form.status.active')}</option>
                      <option>${t('form.status.draft')}</option>
                      <option>${t('form.status.archived')}</option>
                    </select>
                  </div>
                </div>
                <div class="divider"></div>
                <label class="switch">
                  <input type="checkbox" checked>
                  <span class="switch-track"></span>
                  <span>
                    <strong style="display:block;font-size:12.5px;color:var(--color-text)">${t('form.available')}</strong>
                    <span class="muted" style="font-size:11px">${t('form.availableHint')}</span>
                  </span>
                </label>
              </div>
            </div>

            <div class="card reveal" style="margin-bottom:16px" data-tab-scope="desc">
              <div class="card-header">
                <span class="card-head-icon tone-info-bg"><i class="fa-solid fa-align-left"></i></span>
                <div>
                  <div class="card-title">${t('form.section.desc')}</div>
                  <div class="card-subtitle">${t('form.section.descSub')}</div>
                </div>
                <div class="spacer"></div>
                <div class="tabs">
                  <button type="button" class="tab is-active" data-tab="descEn">${t('form.tabEn')}</button>
                  <button type="button" class="tab" data-tab="descAr">${t('form.tabAr')}</button>
                </div>
              </div>
              <div class="card-body">
                <div data-tab-panel="descEn">
                  <textarea class="form-control" rows="4" placeholder="${t('form.descPlaceholder')}" data-live-desc="en">Premium wireless headset with active noise cancellation, soft ear cushions and up to 30 hours of battery life.</textarea>
                </div>
                <div data-tab-panel="descAr" hidden>
                  <textarea class="form-control" rows="4" placeholder="${t('form.descPlaceholder')}" data-live-desc="ar">${t('form.demoDescAr')}</textarea>
                </div>
                <div class="form-hint"><i class="fa-solid fa-circle-info"></i>${t('form.descHint')}</div>
              </div>
            </div>

            <div class="card reveal">
              <div class="card-header">
                <span class="card-head-icon tone-warning-bg"><i class="fa-regular fa-images"></i></span>
                <div>
                  <div class="card-title">${t('form.section.media')}</div>
                  <div class="card-subtitle">${t('form.section.mediaSub')}</div>
                </div>
              </div>
              <div class="card-body">
                <div class="dropzone" role="button" tabindex="0" data-action="preview">
                  <div class="dropzone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                  <div class="dropzone-title">${t('form.dropTitle')}</div>
                  <div class="dropzone-sub">${t('form.dropSub')}</div>
                </div>
                <div class="media-thumbs">
                  <div class="media-thumb"><span class="badge badge-primary pv-tag">${t('form.mainImage')}</span><i class="fa-solid fa-headphones"></i></div>
                  <div class="media-thumb"><i class="fa-solid fa-image"></i></div>
                  <div class="media-thumb"><i class="fa-solid fa-cube"></i></div>
                  <div class="media-thumb is-add" role="button" tabindex="0" data-action="preview"><i class="fa-solid fa-plus"></i></div>
                </div>
              </div>
            </div>
          </div>

          <aside class="side-col">
            <div class="card reveal">
              <div class="card-header">
                <span class="card-head-icon tone-primary-bg"><i class="fa-regular fa-eye"></i></span>
                <div class="card-title">${t('form.preview.title')}</div>
              </div>
              <div class="card-body">
                <div class="pv-product">
                  <div class="pv-product-img">
                    <span class="badge badge-success pv-tag">${t('status.active')}</span>
                    <i class="fa-solid fa-headphones"></i>
                  </div>
                  <div class="pv-product-body">
                    <div class="pv-product-title js-pv-title">${demo}</div>
                    <div class="pv-product-desc js-pv-desc">${PV.lang === 'ar' ? t('form.demoDescAr') : t('form.preview.desc')}</div>
                    <div class="pv-product-foot">
                      <span class="pv-product-price js-pv-price">$129.00</span>
                      <span class="badge badge-neutral">${L({ ar: 'إلكترونيات', en: 'Electronics' })}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="card reveal">
              <div class="card-header">
                <span class="card-head-icon tone-info-bg"><i class="fa-solid fa-toggle-on"></i></span>
                <div class="card-title">${t('form.publish.title')}</div>
              </div>
              <div class="card-body">
                <label class="switch">
                  <input type="checkbox" checked>
                  <span class="switch-track"></span>
                  <span style="font-weight:600;color:var(--color-text)">${t('form.publish.visible')}</span>
                </label>
                <p class="form-hint" style="margin-top:8px">${t('form.publish.hint')}</p>
                <div class="divider"></div>
                <div class="list-title" style="font-size:11.5px;font-weight:500;color:var(--color-muted)">
                  <span>${t('form.publish.updated')}</span>
                  <span style="color:var(--color-text);font-weight:600">${t('form.publish.updatedVal')}</span>
                </div>
                <div class="list-title" style="font-size:11.5px;font-weight:500;color:var(--color-muted);margin-top:8px">
                  <span>${t('form.publish.by')}</span>
                  <span style="color:var(--color-text);font-weight:600">${t('form.publish.byVal')}</span>
                </div>
              </div>
            </div>
          </aside>
        </div>

        <div class="save-bar">
          <div class="save-bar-note">
            <span class="unsaved-dot"></span>
            <span class="js-save-note">${t('form.unsaved')}</span>
          </div>
          <div class="save-bar-actions">
            <button type="button" class="btn btn-ghost" data-page="products">${t('common.cancel')}</button>
            <button type="submit" class="btn btn-primary" id="saveProductBtn">
              <i class="fa-solid fa-check"></i>
              <span class="btn-label">${t('form.save')}</span>
            </button>
          </div>
        </div>
      </form>
    `;
  };
})(window.PV);
