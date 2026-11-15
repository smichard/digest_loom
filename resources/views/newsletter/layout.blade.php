{{-- The public newsletter pages' layout: the app's stylesheet (which includes custom.css, so operators can restyle it)
     and one small script for the theme switch. $meta has title, description, canonical, type and optionally image; $wide drops the narrow content column; everything is escaped. The
     top is the header image when $image is set, else the brand header; the brand footer ends every page --}}
@php
    $theme = \App\Config\AppSettings::normalizeTheme(config('app.theme')) ?? 'system';
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="{{ $theme }}" class="h-full bg-page ">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $meta['title'] }}</title>
@if ($meta['description'] !== '')
    <meta name="description" content="{{ $meta['description'] }}">
@endif
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('icons/favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('icons/site.webmanifest') }}">
    <link rel="canonical" href="{{ $meta['canonical'] }}">
    <meta property="og:site_name" content="{{ $name }}">
    <meta property="og:type" content="{{ $meta['type'] }}">
    <meta property="og:title" content="{{ $meta['title'] }}">
@if ($meta['description'] !== '')
    <meta property="og:description" content="{{ $meta['description'] }}">
@endif
    <meta property="og:url" content="{{ $meta['canonical'] }}">
    <meta name="twitter:card" content="{{ isset($meta['image']) ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $meta['title'] }}">
@if ($meta['description'] !== '')
    <meta name="twitter:description" content="{{ $meta['description'] }}">
@endif
@isset($meta['image'])
    <meta property="og:image" content="{{ $meta['image'] }}">
    <meta name="twitter:image" content="{{ $meta['image'] }}">
@endisset
@if (!app()->runningUnitTests())
    @vite(['resources/css/app.css'])
@endif
{{-- A plain blocking same-origin script, so the stored theme applies before the first paint --}}
@if (!app()->runningUnitTests() && \Illuminate\Support\Facades\Vite::isRunningHot())
    @vite(['resources/js/public-theme.js'])
@elseif (!app()->runningUnitTests())
    <script src="{{ \Illuminate\Support\Facades\Vite::asset('resources/js/public-theme.js') }}"></script>
@else
    <script src="/build/assets/public-theme.js"></script>
@endif
</head>
<body class="flex min-h-full flex-col bg-page text-ink ">
@if ($image !== null)
<header class="relative">
    <img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="100vw" width="{{ $image['width'] }}" height="{{ $image['height'] }}" alt="{{ $name }}" loading="lazy" class="block w-full max-h-72 object-cover">
    @include('newsletter.partials.theme-toggle', ['class' => 'absolute right-4 top-4 bg-page'])
</header>
@else
@include('newsletter.partials.header', ['wide' => $wide ?? false])
@endif
<main class="mx-auto w-full {{ ($wide ?? false) ? '' : 'max-w-3xl ' }}flex-1 px-4 py-8">
@yield('content')
</main>
@include('newsletter.partials.footer', ['wide' => $wide ?? false])
</body>
</html>
