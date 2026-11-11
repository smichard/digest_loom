{{-- HTML part of a newsletter edition. A 600px table layout with inline styles only: no <style>, no scripts and no
     remote resources but the item pictures. All user input is escaped; line breaks become <br> after escaping, so no
     comment from it can look like the two markers the public archive relies on (NewsletterRenderer::public) --}}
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
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #ffffff; border-radius: 8px; border-top: 4px solid {{ $accent }}; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #111827;">
                <tr>
                    <td style="padding: 24px 24px 8px;">
                        <h1 style="margin: 0; font-size: 24px; line-height: 1.3; color: {{ $accent }};">{{ $template['title'] }}</h1>
                    </td>
                </tr>
@foreach ($header as $paragraph)
                <tr><td style="padding: 8px 24px 0;"><p style="margin: 0;">{!! nl2br(e($paragraph)) !!}</p></td></tr>
@endforeach
@if ($paragraphs !== [])
                <tr>
                    <td style="padding: 16px 24px 0;">
@foreach ($paragraphs as $paragraph)
                        <p style="margin: 0 0 12px;">{!! nl2br(e($paragraph)) !!}</p>
@endforeach
                    </td>
                </tr>
@endif
@foreach ($items as $item)
                <tr>
                    <td style="padding: 16px 24px 0;">
@if ($cards)
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 1px solid #e5e7eb; border-radius: 6px;">
@if ($item['picture'] !== null)
                            <tr><td style="padding: 0;"><img src="{{ $item['picture'] }}" alt="" width="550" style="display: block; width: 100%; max-width: 550px; height: auto; border-radius: 6px 6px 0 0;"></td></tr>
@endif
                            <tr>
                                <td style="padding: 12px 16px;">
                                    <p style="margin: 0; font-size: 18px; font-weight: bold;">@if ($item['url'] !== null)<a href="{{ $item['url'] }}" style="color: #111827; text-decoration: none;">{{ $item['title'] }}</a>@else{{ $item['title'] }}@endif</p>
                                    <p style="margin: 2px 0 0; color: #6b7280; font-size: 13px;">{{ $item['feed_name'] }}</p>
@if ($item['description'] !== '')
                                    <p style="margin: 8px 0 0; font-size: 14px;">{{ $item['description'] }}</p>
@endif
@if ($item['links'] !== [])
                                    <p style="margin: 8px 0 0; font-size: 13px; color: #374151;">Links:</p>
                                    <ul style="margin: 2px 0 0; padding-left: 20px; font-size: 13px;">
@foreach ($item['links'] as $link)
                                        <li style="margin: 0 0 2px;"><a href="{{ $link['url'] }}" style="color: {{ $accent }};">{{ \App\Posts\CustomLinks::displayLabel($link['url'], $link['label']) }}</a></li>
@endforeach
                                    </ul>
@endif
@if ($item['url'] !== null)
                                    <p style="margin: 8px 0 0; font-size: 14px;"><a href="{{ $item['url'] }}" style="color: {{ $accent }}; font-weight: bold;">Read more</a></p>
@endif
                                </td>
                            </tr>
                        </table>
@else
                        <p style="margin: 0; font-weight: bold; border-left: 3px solid {{ $accent }}; padding-left: 10px;">@if ($item['url'] !== null)<a href="{{ $item['url'] }}" style="color: #111827;">{{ $item['title'] }}</a>@else{{ $item['title'] }}@endif</p>
                        <p style="margin: 2px 0 0; padding-left: 13px; color: #6b7280; font-size: 13px;">{{ $item['feed_name'] }}</p>
@if ($item['description'] !== '')
                        <p style="margin: 4px 0 0; padding-left: 13px; font-size: 14px;">{{ $item['description'] }}</p>
@endif
@if ($item['links'] !== [])
                        <p style="margin: 6px 0 0; padding-left: 13px; font-size: 13px; color: #374151;">Links:</p>
                        <ul style="margin: 2px 0 0; padding-left: 33px; font-size: 13px;">
@foreach ($item['links'] as $link)
                            <li style="margin: 0 0 2px;"><a href="{{ $link['url'] }}" style="color: {{ $accent }};">{{ \App\Posts\CustomLinks::displayLabel($link['url'], $link['label']) }}</a></li>
@endforeach
                        </ul>
@endif
@endif
                    </td>
                </tr>
@endforeach
                <tr>
                    <td style="padding: 24px;">
                        <div style="padding-top: 16px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 13px;">
@foreach ($footer as $paragraph)
                            <p style="margin: 0 0 8px;">{!! nl2br(e($paragraph)) !!}</p>
@endforeach
                            <!--unsubscribe--><p style="margin: 0;"><a href="{{ $unsubscribeUrl }}" style="color: #6b7280;">Unsubscribe</a></p><!--/unsubscribe-->
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
