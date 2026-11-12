<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-page">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>Checkout – {{ config('app.name') }}</title>
    <base href="{{ asset('') }}">
    <link rel="icon" type="image/svg+xml" href="icons/favicon.svg">
    <link rel="icon" type="image/x-icon" href="icons/favicon.ico">
    <link rel="apple-touch-icon" href="icons/apple-touch-icon.png">

    {{-- Only this page loads Paddle.js; Caddy sets a Content Security Policy that allows it for this path only --}}
    <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
    @if(!app()->runningUnitTests())
        @vite(['resources/css/app.css', 'resources/js/billing.js'])
    @endif
</head>
<body class="h-full">
<main id="billing-checkout" class="mx-auto max-w-lg px-6 py-12 text-ink"
      data-token="{{ $token }}" data-environment="{{ $environment }}"
      data-success-url="{{ $successUrl }}" data-cancel-url="{{ $cancelUrl }}">
    <h1 class="font-bold mb-2">Checkout</h1>
    <p data-status>Opening the checkout…</p>
    <noscript><p>The checkout needs JavaScript.</p></noscript>
    <p class="mt-6"><a href="settings/plan" class="font-bold underline">Back to Plan</a></p>
</main>
</body>
</html>
