@php
  $appearance = \App\Support\Appearance::settings();
  $fontsUrl = \App\Support\Appearance::googleFontsUrl($appearance);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ trans('admin.Login') }} — {{ getSiteName() }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  @if ($fontsUrl)
    <link rel="stylesheet" href="{{ $fontsUrl }}">
  @endif
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
  <!-- App theme + appearance -->
  <link rel="stylesheet" href="{{ asset('assets/admin/css/theme.css') }}?v={{ @filemtime(public_path('assets/admin/css/theme.css')) ?: time() }}">
  <style id="appearanceVars">{!! \App\Support\Appearance::cssVariables($appearance) !!}</style>
</head>
<body class="hold-transition login-page {{ \App\Support\Appearance::bodyClass($appearance) }}">
  <div class="login-shell">
    <section class="login-brand-panel">
      <span class="login-blob b1"></span>
      <span class="login-blob b2"></span>

      <div class="login-brand-content">
        <div class="login-logo">
          <span class="brand-mark"><img src="{{ getSiteLogoUrl() }}" alt="{{ getSiteName() }}"></span>
          <span class="login-logo-name">{{ getSiteName() }}</span>
        </div>

        <div class="login-hero">
          <h1>{{ trans('admin.login_hero_title') }}</h1>
          <p>{{ trans('admin.login_hero_sub') }}</p>
          <div class="login-features">
            <div class="login-feature">
              <span class="login-feature-icon"><i class="fas fa-box-open"></i></span>
              <span>{{ trans('admin.login_feature_products') }}</span>
            </div>
            <div class="login-feature">
              <span class="login-feature-icon"><i class="fas fa-chart-line"></i></span>
              <span>{{ trans('admin.login_feature_insights') }}</span>
            </div>
            <div class="login-feature">
              <span class="login-feature-icon"><i class="fas fa-shield-halved"></i></span>
              <span>{{ trans('admin.login_feature_security') }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="login-brand-foot">
        <div class="login-float-card">
          <span class="login-float-icon"><i class="fas fa-store"></i></span>
          <span>
            <span class="login-float-label">{{ trans('admin.sidebar.workspace') }}</span>
            <span class="login-float-value">{{ trans('admin.sidebar.online') }}</span>
          </span>
        </div>
        <p class="login-copyright">&copy; {{ date('Y') }} {{ getSiteName() }}. {{ trans('admin.footer.rights') }}</p>
      </div>
    </section>

    <section class="login-form-panel">
      <div class="login-lang" aria-label="Language">
        @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
          <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}" class="{{ $localeCode == LaravelLocalization::getCurrentLocale() ? 'is-active' : '' }}">
            {{ strtoupper($localeCode) }}
          </a>
        @endforeach
      </div>

      <div class="login-box">
        <div class="login-mobile-brand">
          <span class="brand-mark"><img src="{{ getSiteLogoUrl() }}" alt="{{ getSiteName() }}"></span>
          <span>{{ getSiteName() }}</span>
        </div>

        <h2 class="login-title">{{ trans('admin.Welcome') }}</h2>
        <p class="login-sub">{{ trans('admin.login_subtitle') }}</p>

        @if (session('error'))
          <div class="alert alert-danger py-2 mb-3">
            <i class="fas fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
          </div>
        @endif

        <form action="" method="post" class="login-form" id="loginForm">
          @csrf

          <div class="form-group login-field">
            <label class="form-label" for="loginUsername">{{ trans('admin.Username') }}</label>
            <div class="input-icon">
              <i class="fas fa-user"></i>
              <input type="text" class="form-control" placeholder="{{ trans('admin.Username') }}" name="username" id="loginUsername" autocomplete="username" required autofocus>
            </div>
          </div>

          <div class="form-group login-field">
            <label class="form-label" for="loginPassword">{{ trans('admin.Password') }}</label>
            <div class="input-icon password-wrap">
              <i class="fas fa-lock"></i>
              <input type="password" class="form-control" placeholder="{{ trans('admin.Password') }}" name="password" id="loginPassword" autocomplete="current-password" required>
              <button type="button" class="password-toggle login-input-toggle" id="toggleLoginPassword" aria-label="{{ trans('admin.Show password') }}" title="{{ trans('admin.Show password') }}">
                <i class="fas fa-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block login-submit" id="loginSubmit">
            <span class="spinner" aria-hidden="true"></span>
            <span class="btn-label">{{ trans('admin.Sign In') }}</span>
          </button>
        </form>

        <p class="login-support">
          {{ trans('admin.footer.developed_by') }}
          <a href="https://islam-portfolio-phi.vercel.app/" target="_blank" rel="noopener noreferrer">{{ trans('admin.footer.islam') }}</a>
          <span>&amp;</span>
          <a href="https://github.com/AhmedElsayed271" target="_blank" rel="noopener noreferrer">{{ trans('admin.footer.ahmed') }}</a>
        </p>
      </div>
    </section>
  </div>

  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
  <script>
    var showPasswordLabel = @json(trans('admin.Show password'));
    var hidePasswordLabel = @json(trans('admin.Hide password'));

    document.getElementById('toggleLoginPassword').addEventListener('click', function () {
      var input = document.getElementById('loginPassword');
      var icon = this.querySelector('i');
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      icon.classList.toggle('fa-eye', !isHidden);
      icon.classList.toggle('fa-eye-slash', isHidden);
      var label = input.type === 'password' ? showPasswordLabel : hidePasswordLabel;
      this.setAttribute('aria-label', label);
      this.setAttribute('title', label);
    });

    document.getElementById('loginForm').addEventListener('submit', function () {
      var btn = document.getElementById('loginSubmit');
      if (btn.classList.contains('is-loading')) {
        return;
      }
      btn.classList.add('is-loading');
      btn.setAttribute('disabled', 'disabled');
      var label = btn.querySelector('.btn-label');
      if (label) {
        label.textContent = @json(trans('admin.signing_in'));
      }
    });
  </script>
</body>
</html>
