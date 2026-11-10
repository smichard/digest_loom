{{-- Replaces the framework's error layout, which every built-in error page extends. Inline style attributes only, like
     the newsletter archive, because the production Content Security Policy blocks <style> blocks --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin: 0; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 18px; line-height: 1.5; color: #111827;">
<main style="display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 0 16px;">
    <h1 style="margin: 0; padding-right: 16px; border-right: 1px solid #9ca3af; font-size: 18px; font-weight: normal;">@yield('code')</h1>
    <p style="margin: 0; padding-left: 16px;">@yield('message')</p>
</main>
</body>
</html>
