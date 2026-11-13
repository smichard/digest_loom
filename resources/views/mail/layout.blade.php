{{-- HTML part of every account email. Inline styles only, and no image, font or other resource is loaded from a
     server: the brand logos of the header and footer are embedded in the message itself --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F7F7F2; color: #192B30; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.5;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #F7F7F2;">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #FFFFFF; border: 1px solid #DDE5E2; border-radius: 12px;">
                    @include('mail.partials.header')
                    <tr>
                        <td style="padding: 24px 24px 8px;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 20px 24px 24px;">
                            <p style="margin: 0; padding-top: 16px; border-top: 1px solid #DDE5E2; color: #627175; font-size: 13px;">@yield('reason')</p>
                        </td>
                    </tr>
                    @include('mail.partials.footer')
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
