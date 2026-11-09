{{-- HTML part of every account email. Inline styles only and no images, fonts or other remote resources --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
</head>
<body style="margin: 0; padding: 24px 12px; background-color: #f3f4f6; color: #111827; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.5;">
    <div style="max-width: 560px; margin: 0 auto; padding: 24px; background-color: #ffffff; border-radius: 8px;">
        <p style="margin: 0 0 24px; font-size: 18px; font-weight: bold;">{{ config('app.name') }}</p>
        @yield('content')
        <p style="margin: 32px 0 0; padding-top: 16px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 13px;">@yield('reason')</p>
    </div>
</body>
</html>
