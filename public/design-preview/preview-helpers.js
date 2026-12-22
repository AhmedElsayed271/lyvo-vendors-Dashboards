/* ============================================================
   preview-helpers.js : shared helpers for preview pages
   ============================================================ */

window.PV = window.PV || {};
window.PV_PAGES = window.PV_PAGES || {};

(function (PV) {
  const DATA = window.PREVIEW_DATA;
  const I18N = window.PREVIEW_I18N;

  PV.lang = 'ar';
  PV.page = 'dashboard';

  PV.t = function (key, vars) {
    let val = (I18N[PV.lang] && I18N[PV.lang][key] != null)
      ? I18N[PV.lang][key]
      : (I18N.en[key] != null ? I18N.en[key] : key);
    if (vars) {
      Object.keys(vars).forEach(function (k) {
        val = val.replace(new RegExp('\\{' + k + '\\}', 'g'), vars[k]);
      });
    }
    return val;
  };

  PV.L = function (obj) {
    if (obj == null) return '';
    if (typeof obj === 'string') return obj;
    return obj[PV.lang] != null ? obj[PV.lang] : (obj.en || '');
  };

  PV.n = function (n) {
    return Number(n).toLocaleString('en-US');
  };

  PV.esc = function (str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  };

  PV.statusBadge = function (status) {
    const map = {
      active: 'success', draft: 'neutral', out: 'danger', low: 'warning',
      completed: 'success', processing: 'info', failed: 'danger', rolled: 'neutral'
    };
    const tone = map[status] || 'neutral';
    return '<span class="badge badge-' + tone + ' badge-dot">' + PV.t('status.' + status) + '</span>';
  };

  PV.qtyBadge = function (qty) {
    let tone = 'neutral';
    if (qty === 0) tone = 'danger';
    else if (qty <= 12) tone = 'warning';
    return '<span class="badge badge-' + tone + ' num">' + qty + '</span>';
  };
})(window.PV);
