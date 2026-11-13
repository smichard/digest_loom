{{-- HTML part of a newsletter edition. A 600px table layout with inline styles only: no <style>, no scripts and no
     remote resources but the item pictures. All user input is escaped; line breaks become <br> after escaping, so no
     comment from it can look like the markers the public archive relies on (NewsletterRenderer::public): the date line
     (meta) and the brand footer are left out of the public page, which has its own. The footer logo is the marker
     [[brand-symbol]], which sending turns into the embedded image. The design's blocks come in their order, each from
     its partial in mail/newsletter/, and the links from the partial of the design's template --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6;">
<!--archive-nav-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f3f4f6;">
    <tr>
        <td align="center" style="padding: 24px 12px;">
            <!--meta-->
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px;">
                <tr>
                    <td align="right" style="padding: 0 4px 8px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 13px; color: #6b7280;">{{ $date }}@if ($onlineUrl !== null) | <a href="{{ $onlineUrl }}" style="color: #6b7280;">View online</a>@endif</td>
                </tr>
            </table>
            <!--/meta-->
            <!--content-->
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #ffffff; border-radius: 8px; border-top: 4px solid {{ $accent }}; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #111827;">
@foreach ($blocks as $block)
@include('mail.newsletter.' . str_replace('_', '-', $block))
@endforeach
                <tr>
                    <td style="padding: 16px 24px 24px; color: #6b7280; font-size: 13px;">
                        <!--unsubscribe--><p style="margin: 0;"><a href="{{ $unsubscribeUrl }}" style="color: #6b7280;">Unsubscribe</a></p><!--/unsubscribe-->
                    </td>
                </tr>
            </table>
            <!--/content-->
            <!--brand-footer-->
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; margin-top: 16px;">
                <tr>
                    <td style="padding: 24px; background-color: #167D80; border-radius: 8px; color: #FFFFFF; text-align: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 13px; line-height: 1.6;">
                        <img src="[[brand-symbol]]" width="32" height="32" alt="Digest Loom" style="width: 32px; height: 32px; display: block; margin: 0 auto 12px; border: 0;">
                        <p style="margin: 0 0 6px;">{{ App\Mail\AccountMail::FOOTER_ADDRESS }}</p>
                        <p style="margin: 0;">&copy; {{ date('Y') }} <a href="https://digestloom.app" style="color: #FFFFFF;">Digest Loom</a></p>
                    </td>
                </tr>
            </table>
            <!--/brand-footer-->
        </td>
    </tr>
</table>
</body>
</html>
