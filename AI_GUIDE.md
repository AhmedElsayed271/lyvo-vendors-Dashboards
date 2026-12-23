# AI CRUD Creation Guide

## Purpose
Each CRUD must include:
- Migration
- Permission entry (in `global.php`)
- Controller
- Views
- Route
- Sidebar entry
- add translation in lang file
---

## Steps to Create a New CRUD

### 1. Migration
- Create a new migration file inside `database/migrations/`.

### 2. Permission
- in `config/global.php`.

### 3. Controller
- Create a new controller inside `App\Http\Controllers\Dashboard`.
- like this file `App\Http\Controllers\Dashboard\UserController.php`.

### 4. Views
- Create (`create`, `edit`, `index`, `filter`) files following `resources/views/Dashboard/users`.

### 5. Route
- add crud routes in `routes/admin.php` (or the matching admin route file).

### 6. Sidebar entry
- add the module to the sidebar in `resources/views/Dashboard/includes/aside.blade.php`.
- also add it to the footer links in `resources/views/Dashboard/includes/footer.blade.php` when relevant, guarded by the same permission.

Example:
```bash
php artisan make:migration create_users_table
```

---

# Lyvo Design System & Dashboard UI

This project uses a custom, dependency-light design system layered on top of the existing AdminLTE-style markup. The approved visual reference lives in `public/design-preview/` and the production styles/behaviors live in:

- `public/assets/admin/css/theme.css` — base/reset, grid/utilities, components, shell, appearance styles, animations, responsive rules (the `Lyvo redesign layer` section is the modern source of truth).
- `public/assets/admin/js/theme.js` — shell interactions, DataTables init, reveal motion, stat count-up, submit loading states, logo preview, and the live appearance customizer.

## Brand
- Brand name: **Lyvo**.
- Default mark: `public/assets/admin/img/lyvo-mark.svg` (bolt SVG); favicon: `public/favicon.svg`.
- `getSiteLogoUrl()` falls back to the SVG when the uploaded `settings.logo` file is missing. Settings logo upload is an optional override only.
- Never reuse the old unrelated blue "W" logo or hardcode legacy brand names.

## Design Tokens
Use CSS variables from `App\Support\Appearance::cssVariables()` and `theme.css` instead of raw colors:
- Primary scale: `--color-primary`, `--color-primary-dark`, `--color-primary-light`, `--color-primary-rgb`.
- Surfaces/text: `--color-bg`, `--color-surface`, `--color-surface-2`, `--color-text`, `--color-text-soft`, `--color-muted`, `--color-border`, `--color-border-strong`.
- Status: `--color-success`, `--color-danger`, `--color-warning`, `--color-info` and their soft `*-bg` / `*-text` pairs.
- Shape/motion: `--radius-sm/md/lg/xl`, `--shadow-sm/md/lg`, `--ring`, `--header-h`, `--sidebar-w`, `--sidebar-w-collapsed`, `--dur-1/2/3`, `--ease`.
- Fonts: `--font-en` (dashboard/Latin) and `--font-ar` (Arabic, applied via `html[lang="ar"] body`); use `.num` for tabular numeric values.

## RTL / LTR Rules
- Use logical properties everywhere: `margin-inline-start/end`, `padding-inline`, `inset-inline-start/end`, `border-inline-*`, `text-align: start/end`.
- Use `[dir="rtl"]` selectors only when a logical property is not enough (e.g. mobile sidebar transform, toast padding).
- Do not use hardcoded `left`/`right` for layout. Keep Bootstrap float utilities (`float-sm-right`) as they are mapped to `float: inline-end`.
- Verify every change in both `/en/...` (LTR) and `/ar/...` (RTL).

## Shared Shell & Components
Views extend `layouts.admin`; the shell is assembled from:
`Dashboard/includes/header.blade.php`, `aside.blade.php`, `navbar.blade.php`, `footer.blade.php`.

Reusable classes:
- Layout: `.content-header`, `section.content`, `.main-header.navbar`, `.topbar-search`, `.main-sidebar`, `.nav-section-label`, `.sidebar-card`, `.main-footer.modern-footer`, `.footer-grid`, `.footer-bottom`.
- Surfaces: `.card`, `.card-header`, `.card-body`, `.card-head-icon`, `.hover-lift`, `.elevation-2/4`, `.welcome-banner`, `.quick-action`, `.section-title`.
- Stats: `.small-box`, `.icon-chip`, `.chip-primary/info/success/warning/danger`, `.product-stat-card`, `.product-stat-value`.
- Forms: `.form-control`, `.form-group`, `.form-label`, `.form-hint`, `.input-group`, buttons `.btn` + `.btn-primary/secondary/success/danger/warning/info/outline-secondary/sm` with light sweep on primary.
- Feedback: `.badge`, `.badge-*`, `.alert`, `.callout`, `.toast`, `.skeleton`, `.empty-state`, `.progress`.
- Data: `.table`, `.table-responsive` (always wrap wide tables), `.dataTables_wrapper`, `.pagination`, `.page-item/.page-link`, `.breadcrumb`, `.modal`, `.list-row`.
- Motion: `.reveal`, `.stagger`, `.reveal-delay`; animations must stay subtle and limited to `transform`/`opacity` with durations under 400ms (ambient login glow excepted), and respect `prefers-reduced-motion`.

### Adding a new dashboard page
1. Extend `layouts.admin`, set `@section('title', trans('admin....'))`, put page-specific CSS in `@section('style')` (loaded after `theme.css`).
2. Reuse the tokens/components above; avoid introducing new libraries or inline `<style>` for things that belong in `theme.css`.
3. Keep all existing field names, IDs, classes, data attributes, CSRF tokens, routes and permissions unchanged.
4. Add every new label to both `resources/lang/en/admin.php` and `resources/lang/ar/admin.php`.
5. Wrap wide tables in `.table-responsive`; let pagination wrap (`.pagination` already does); avoid fixed widths that can overflow at 375px.
6. Verify at 375 / 768 / 1440 in English and Arabic with no horizontal overflow and no console errors.

## Appearance Customizer
Global appearance settings are stored on the `settings` table:
`appearance_preset`, `appearance_primary`, `appearance_sidebar`, `appearance_style`, `appearance_font_en`, `appearance_font_ar`.

- Options/defaults: `config/appearance.php`.
- Resolution, validation helpers, font stacks, Google Fonts URL, CSS variables and body classes: `app/Support/Appearance.php`.
- Persistence: `Dashboard/SettingController` validates and saves appearance fields, preserves values when absent from other setting updates, and calls `Appearance::flush()`.
- Injection: `Dashboard/includes/header.blade.php` and the standalone `Dashboard/login.blade.php` output `#appearanceVars`, the dynamic Google Fonts link, and body classes `sidebar-style-*` / `ui-style-*`.
- UI: `Dashboard/settings/edit.blade.php` (appearance card with color presets, custom hex color picker, sidebar style cards, UI style cards, EN/AR font selects with samples, sticky live preview, reset to defaults, sticky save bar).
- Live preview/reset logic: `initAppearance()` in `public/assets/admin/js/theme.js`.

Supported values:
- Presets: `indigo`, `ocean`, `emerald`, `violet`, `rose`, `amber`, `slate`, `custom` + custom `#rrggbb` primary.
- Sidebar: `dark`, `light`, `brand`.
- UI style: `modern`, `soft`, `flat`, `compact` (body classes `ui-style-*`).
- EN fonts: `inter`, `plus-jakarta`, `poppins`, `dm-sans`.
- AR fonts: `cairo`, `tajawal`, `almarai`, `ibm-plex-sans-arabic`.

When adding an appearance option:
1. Add it to `config/appearance.php` + translations in both lang files.
2. Add its font stack/variable/body class handling in `App\Support\Appearance`.
3. Add the form control in `settings/edit.blade.php` and wire it into `initAppearance()` + reset defaults in `theme.js`.
4. Add validation/persistence in `SettingController`.
5. Test saving, reloading dashboard, and reloading the login page in both locales.

## Footer & Credits
`resources/views/Dashboard/includes/footer.blade.php` contains:
- Brand mark/name, tagline and copyright `© Lyvo`.
- Permission-aware internal links (Dashboard, Products, Categories, Collections, Parent Collections, Vendors, Import History, Sync, Users, Roles, Profile, Notifications, Settings, Customize Appearance).
- Developer credits that must be preserved:
  - Eng. Islam Hamdy -> `https://islam-portfolio-phi.vercel.app/`
  - Eng. Ahmed Elsayed -> `https://github.com/AhmedElsayed271`
  (Arabic labels live in the lang files.)

## Verification Checklist
- `php -l` on changed PHP files (including both lang files).
- `node --check public/assets/admin/js/theme.js`.
- `php artisan test` (full suite must pass).
- Visual QA: EN + AR at 375 / 768 / 1440 for login, dashboard, settings/appearance, products, vendors, profile, sync; check RTL, overflow, console errors, appearance save/reset/persist, and that login/dashboard pick up saved appearance.
