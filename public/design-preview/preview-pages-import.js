/* ============================================================
   preview-pages-import.js : Import products + Login
   ============================================================ */

(function (PV) {
  PV_PAGES.import = function () {
    const t = PV.t;

    return `
      <div class="page-head reveal">
        <div class="page-head-main">
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="#"><i class="fa-solid fa-house"></i> ${t('common.home')}</a>
            <i class="fa-solid fa-chevron-right sep-chevron"></i>
            <a href="#" data-page="products">${t('products.title')}</a>
            <i class="fa-solid fa-chevron-right sep-chevron"></i>
            <span>${t('import.title')}</span>
          </nav>
          <h1 class="page-title">${t('import.title')}</h1>
          <p class="page-subtitle">${t('import.subtitle')}</p>
        </div>
        <div class="page-actions">
          <button type="button" class="btn btn-secondary" data-action="preview"><i class="fa-solid fa-clock-rotate-left"></i>${t('common.importHistory')}</button>
          <button type="button" class="btn btn-outline" data-action="preview"><i class="fa-solid fa-download"></i>${t('import.downloadTemplate')}</button>
        </div>
      </div>

      <div class="import-layout">
        <div class="main-col">
          <div class="card reveal" style="margin-bottom:16px">
            <div class="card-header">
              <span class="card-head-icon tone-primary-bg"><i class="fa-solid fa-file-arrow-up"></i></span>
              <div>
                <div class="card-title">${t('import.upload.title')}</div>
                <div class="card-subtitle">${t('import.upload.sub')}</div>
              </div>
            </div>
            <div class="card-body">
              <div class="steps" id="importSteps">
                <div class="step is-active" data-step="1"><span class="step-num">1</span><span>${t('import.step1')}</span></div>
                <span class="step-line"></span>
                <div class="step" data-step="2"><span class="step-num">2</span><span>${t('import.step2')}</span></div>
                <span class="step-line"></span>
                <div class="step" data-step="3"><span class="step-num">3</span><span>${t('import.step3')}</span></div>
              </div>

              <div class="dropzone" id="importDropzone" role="button" tabindex="0" data-action="select-file">
                <div class="dropzone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                <div class="dropzone-title">${t('import.dropTitle')}</div>
                <div class="dropzone-sub">${t('import.dropSub')}</div>
              </div>

              <div class="file-row" id="fileRow" hidden>
                <span class="file-icon tone-success-bg"><i class="fa-solid fa-file-excel"></i></span>
                <div class="grow">
                  <div class="file-name">${t('import.demoFileName')}</div>
                  <div class="file-meta">${t('import.fileMeta')}</div>
                </div>
                <button type="button" class="icon-btn" id="removeFileBtn" title="${t('import.remove')}" aria-label="${t('import.remove')}"><i class="fa-solid fa-xmark"></i></button>
              </div>

              <div class="callout" style="margin-top:14px">
                <i class="fa-solid fa-circle-info" style="margin-top:2px;color:var(--color-primary)"></i>
                <div>
                  <strong style="display:block;font-weight:700;color:var(--color-text);margin-bottom:3px">${t('import.callout.title')}</strong>
                  <div>${t('import.callout.tip1')}</div>
                  <div style="margin-top:2px">${t('import.callout.tip2')}</div>
                  <div style="margin-top:2px">${t('import.callout.tip3')}</div>
                </div>
              </div>

              <div class="import-submit-row">
                <button type="button" class="btn btn-primary" id="importStart" disabled>
                  <i class="fa-solid fa-play"></i>
                  <span class="btn-label">${t('import.start')}</span>
                </button>
              </div>

              <div class="import-progress-panel" id="importProgress" hidden>
                <div class="import-progress-head">
                  <span id="progressLabel">${t('import.progressLabel')}</span>
                  <span class="num" id="progressMeta">${t('import.progressStep', { percent: '0', processed: '0', total: '1,547' })}</span>
                </div>
                <div class="progress" id="progressBar" data-progress="0"><div class="progress-bar"></div></div>
              </div>
            </div>
          </div>

          <div class="card reveal">
            <div class="card-header" style="flex-wrap:wrap">
              <span class="card-head-icon tone-success-bg"><i class="fa-solid fa-circle-check"></i></span>
              <div>
                <div class="card-title">${t('import.last.title')}</div>
                <div class="import-result-meta">${t('import.last.meta')}</div>
              </div>
              <div class="spacer"></div>
              ${PV.statusBadge('completed')}
            </div>
            <div class="card-body">
              <div class="mini-stats">
                <div class="mini-stat"><div class="mini-stat-value">1,547</div><div class="mini-stat-label">${t('import.last.processed')}</div></div>
                <div class="mini-stat tone-success"><div class="mini-stat-value">1,204</div><div class="mini-stat-label">${t('import.last.created')}</div></div>
                <div class="mini-stat"><div class="mini-stat-value">326</div><div class="mini-stat-label">${t('import.last.updated')}</div></div>
                <div class="mini-stat tone-danger"><div class="mini-stat-value">12</div><div class="mini-stat-label">${t('import.last.failed')}</div></div>
                <div class="mini-stat tone-warning"><div class="mini-stat-value">5</div><div class="mini-stat-label">${t('import.last.warnings')}</div></div>
              </div>
              <div class="import-result-actions">
                <button type="button" class="btn btn-secondary btn-sm" data-action="preview"><i class="fa-regular fa-eye"></i>${t('import.last.details')}</button>
                <button type="button" class="btn btn-danger-soft btn-sm" data-action="open-modal" data-modal="rollback"><i class="fa-solid fa-rotate-left"></i>${t('import.last.rollback')}</button>
              </div>
            </div>
          </div>
        </div>

        <aside class="side-col">
          <div class="card reveal" style="margin-bottom:16px">
            <div class="card-header">
              <span class="card-head-icon tone-info-bg"><i class="fa-solid fa-list-check"></i></span>
              <div>
                <div class="card-title">${t('import.guide.title')}</div>
                <div class="card-subtitle">${t('import.guide.sub')}</div>
              </div>
            </div>
            <div class="card-body">
              <div class="check-list">
                <div class="check-item"><span class="check-icon"><i class="fa-solid fa-check"></i></span><span>${t('import.guide.i1')}</span></div>
                <div class="check-item"><span class="check-icon"><i class="fa-solid fa-check"></i></span><span>${t('import.guide.i2')}</span></div>
                <div class="check-item"><span class="check-icon"><i class="fa-solid fa-check"></i></span><span>${t('import.guide.i3')}</span></div>
              </div>
            </div>
          </div>

          <div class="card reveal">
            <div class="card-header">
              <span class="card-head-icon tone-warning-bg"><i class="fa-regular fa-file-lines"></i></span>
              <div class="card-title">${t('import.templates.title')}</div>
            </div>
            <div class="card-body">
              <div class="template-links">
                <a class="template-link" href="#" data-action="preview">
                  <i class="fa-solid fa-file-excel"></i><span>${t('import.templates.excel')}</span><i class="fa-solid fa-download"></i>
                </a>
                <a class="template-link" href="#" data-action="preview">
                  <i class="fa-solid fa-file-csv"></i><span>${t('import.templates.csv')}</span><i class="fa-solid fa-download"></i>
                </a>
              </div>
            </div>
          </div>
        </aside>
      </div>
    `;
  };

  PV_PAGES.login = function () {
    const t = PV.t;

    return `
      <div class="login-page">
        <section class="login-brand-panel">
          <span class="login-blob b1"></span>
          <span class="login-blob b2"></span>

          <div class="login-brand-content">
            <div class="login-logo">
              <span class="brand-mark"><i class="fa-solid fa-bolt"></i></span>
              <span class="login-logo-name">Lyvo</span>
            </div>

            <div class="login-hero">
              <h1>${t('login.heroTitle')}</h1>
              <p>${t('login.heroSub')}</p>
              <div class="login-features">
                <div class="login-feature"><span class="login-feature-icon"><i class="fa-solid fa-check"></i></span><span>${t('login.f1')}</span></div>
                <div class="login-feature"><span class="login-feature-icon"><i class="fa-solid fa-check"></i></span><span>${t('login.f2')}</span></div>
                <div class="login-feature"><span class="login-feature-icon"><i class="fa-solid fa-check"></i></span><span>${t('login.f3')}</span></div>
              </div>
            </div>
          </div>

          <div class="login-float-card">
            <span class="login-float-icon"><i class="fa-solid fa-arrow-trend-up"></i></span>
            <div>
              <div class="login-float-label">${t('login.floatLabel')}</div>
              <div class="login-float-value">+1,284</div>
            </div>
          </div>

          <div class="login-copyright">${t('login.copyright')}</div>
        </section>

        <section class="login-form-panel">
          <div class="login-box">
            <div class="login-mobile-brand">
              <span class="brand-mark"><i class="fa-solid fa-bolt"></i></span>
              <span>Lyvo</span>
            </div>
            <h2 class="login-title">${t('login.title')}</h2>
            <p class="login-sub">${t('login.sub')}</p>

            <form class="login-form" id="loginForm" novalidate>
              <div class="form-group">
                <label class="form-label" for="loginEmail">${t('login.email')}</label>
                <div class="input-icon">
                  <i class="fa-regular fa-envelope"></i>
                  <input id="loginEmail" class="form-control" type="email" value="admin@lyvo.store" placeholder="${t('login.emailPlaceholder')}" autocomplete="username" required>
                </div>
              </div>
              <div class="form-group">
                <label class="form-label" for="loginPassword">${t('login.password')}</label>
                <div class="input-icon">
                  <i class="fa-solid fa-lock"></i>
                  <div class="password-wrap">
                    <input id="loginPassword" class="form-control" type="password" value="demo1234" placeholder="${t('login.passwordPlaceholder')}" autocomplete="current-password" required>
                    <button type="button" class="password-toggle" data-password-toggle="loginPassword"
                      data-show-label="${t('login.showPassword')}" data-hide-label="${t('login.hidePassword')}"
                      aria-label="${t('login.showPassword')}" title="${t('login.showPassword')}">
                      <i class="fa-regular fa-eye"></i>
                    </button>
                  </div>
                </div>
              </div>

              <div class="login-row">
                <label class="check">
                  <input type="checkbox">
                  <span>${t('login.remember')}</span>
                </label>
                <a href="#" class="login-forgot" data-action="preview">${t('login.forgot')}</a>
              </div>

              <button type="submit" class="btn btn-primary btn-block login-submit" id="loginSubmit">
                <span class="btn-label">${t('login.submit')}</span>
                <i class="fa-solid fa-arrow-right"></i>
              </button>
            </form>

            <div class="login-preview-note">${t('login.previewNote')}</div>
            <p class="login-support">${t('login.support')} <a href="#" data-action="preview">${t('login.supportLink')}</a></p>
          </div>
        </section>
      </div>
    `;
  };
})(window.PV);
