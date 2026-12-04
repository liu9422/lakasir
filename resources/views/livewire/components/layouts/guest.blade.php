<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Lakasir is a point of sale (POS) application that simplifies your business management. Download it for free.') }}">
    <meta name="keywords" content="POS, open-source, gratis, free, murah">
    <meta name="author" content="Lakasir">
    <link rel="shortcut icon" type="image/x-icon" href="/assets/logo/image.png">

    <!-- Open Graph tags for social media -->
    <meta property="og:title" content="{{ __('Lakasir - Free Point of Sale (POS) Application') }}">
    <meta property="og:description" content="{{ __('Lakasir is a point of sale (POS) application that simplifies your business management. Download it for free.') }}">
    <meta property="og:url" content="{{ config('app.url') }}">
    <meta property="og:image" content="{{ config('app.url') }}/assets/logo/image.png">
    <meta property="og:type" content="website">

    <!-- Twitter Card tags for Twitter -->
    <meta name="twitter:card" content="{{ __('Lakasir - Free Point of Sale (POS) Application') }}">
    <meta name="twitter:site" content="@yourtwitterhandle">
    <meta name="twitter:title" content="{{ __('Lakasir - Free Point of Sale (POS) Application') }}">
    <meta name="twitter:description" content="{{ __('Lakasir is a point of sale (POS) application that simplifies your business management. Download it for free.') }}">
    <meta name="twitter:image" content="{{ config('app.url') }}/assets/logo/image.png">

    <title>{{ config('app.name', 'Laravel') }}</title>
    @filamentStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
  </head>
  <body class="bg-[color:var(--ui-surface-2)] font-sans text-[color:var(--ui-text)] antialiased">
    {{ $slot }}
    @livewireScripts
    @filamentScripts

  </body>
</html>


