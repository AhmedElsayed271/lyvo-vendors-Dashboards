@php
  $appearance = \App\Support\Appearance::settings();
  $fontsUrl = \App\Support\Appearance::googleFontsUrl($appearance);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', getSiteName()) — {{ getSiteName() }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <link rel="manifest" href="{{ asset('manifest.json') }}">

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  @if ($fontsUrl)
    <link rel="stylesheet" href="{{ $fontsUrl }}">
  @endif

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
  <!-- Select2 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css">
  <!-- DataTables -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap4.min.css">
  <!-- Toastr -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastr@2.1.4/build/toastr.min.css">

  <!-- App theme + live appearance variables -->
  <link rel="stylesheet" href="{{ asset('assets/admin/css/theme.css') }}?v={{ @filemtime(public_path('assets/admin/css/theme.css')) ?: time() }}">
  <style id="appearanceVars">{!! \App\Support\Appearance::cssVariables($appearance) !!}</style>
  @yield('style')
</head>
<body class="hold-transition sidebar-mini layout-fixed {{ \App\Support\Appearance::bodyClass($appearance) }}">
<div class="wrapper">

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
