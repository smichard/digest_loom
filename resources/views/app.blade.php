@php
    $user = auth()->user();
    if ($user instanceof \App\Models\User) {
        $settings = app(\App\Config\AppSettings::class);
        $theme = $settings->theme();
        $darkBackground = $settings->darkBackground();
    } else {
        // Public pages have no user-scoped settings; render the environment defaults.
        $theme = \App\Config\AppSettings::normalizeTheme(config('app.theme')) ?? 'system';
        $darkBackground = \App\Config\AppSettings::normalizeColor(config('app.dark_background'));
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme }}" class="h-full dark:bg-dark-page"@if($darkBackground) data-dark-bg style="--app-dark-bg: {{ $darkBackground }}"@endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>{{ config('app.name') }}</title>
    <base href="{{ asset('') }}">
    <meta name="description" content="Curate what matters.">
    <meta name="theme-color" content="#167D80">
    <link rel="icon" type="image/svg+xml" href="icons/favicon.svg">
    <link rel="icon" type="image/x-icon" href="icons/favicon.ico">
    <link rel="apple-touch-icon" href="icons/apple-touch-icon.png">
    <link rel="manifest" href="icons/site.webmanifest">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ config('app.name') }}">
    <meta property="og:description" content="Curate what matters.">
    <meta property="og:image" content="{{ asset('icons/digest-loom-og-light.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ config('app.name') }}">
    <meta name="twitter:description" content="Curate what matters.">
    <meta name="twitter:image" content="{{ asset('icons/digest-loom-og-light.png') }}">
    @auth
        <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} – Starred" href="{{ url('favorites') . '?' . http_build_query(['token' => auth()->user()->feed_token]) }}">
    @endauth

    @if(!app()->runningUnitTests())
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @inertiaHead
</head>
<body class="h-full">
@inertia
</body>
</html>
