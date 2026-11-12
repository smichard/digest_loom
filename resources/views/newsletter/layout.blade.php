{{-- The public newsletter pages' layout: the app's stylesheet (which includes custom.css, so operators can restyle it)
     and no script. $meta has title, description, canonical, type and optionally image; everything is escaped. The
     header shows the header image, or a banner in $accent with the name --}}
@php
    $theme = \App\Config\AppSettings::normalizeTheme(config('app.theme')) ?? 'system';
    $hex = ltrim($accent, '#');
    $luminance = (0.299 * hexdec(substr($hex, 0, 2)) + 0.587 * hexdec(substr($hex, 2, 2)) + 0.114 * hexdec(substr($hex, 4, 2))) / 255;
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
</head>
<body class="min-h-full bg-page text-ink ">
<header>
@if ($image !== null)
    <img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="100vw" width="{{ $image['width'] }}" height="{{ $image['height'] }}" alt="{{ $name }}" loading="lazy" class="block w-full max-h-72 object-cover">
@else
    <div class="px-4 py-10 text-center {{ $luminance > 0.6 ? 'text-scrim' : 'text-on-scrim' }}" style="background-color: {{ $accent }}">
        <p aria-hidden="true" class="mx-auto max-w-3xl font-heading text-3xl font-semibold break-words">{{ $name }}</p>
    </div>
@endif
</header>
<main class="mx-auto max-w-3xl px-4 py-8">
@yield('content')
</main>
</body>
</html>
