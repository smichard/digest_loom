{{-- The public archive of a newsletter. Inline style attributes only, like the editions, so it renders under the
     production Content Security Policy without the app's CSS or JavaScript. The introduction is escaped; line breaks
     become <br> after escaping --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $name }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #111827;">
<main style="max-width: 600px; margin: 0 auto; padding: 24px 12px;">
    <div style="padding: 24px; background-color: #ffffff; border-radius: 8px;">
        <h1 style="margin: 0 0 16px; font-size: 24px; line-height: 1.3;">{{ $name }}</h1>
@foreach ($introduction as $paragraph)
        <p style="margin: 0 0 12px;">{!! nl2br(e($paragraph)) !!}</p>
@endforeach
@if ($editions === [])
        <p style="margin: 16px 0 0; color: #6b7280;">No edition is published yet.</p>
@else
        <ul style="margin: 16px 0 0; padding: 0; list-style: none;">
@foreach ($editions as $edition)
            <li style="padding: 12px 0; border-top: 1px solid #e5e7eb;">
                <a href="{{ $edition['url'] }}" style="color: #111827; font-weight: bold;">{{ $edition['subject'] }}</a>
                <div style="color: #6b7280; font-size: 13px;">#{{ $edition['number'] }}@if ($edition['sent_at'] !== null) · <time datetime="{{ $edition['sent_at']->toIso8601String() }}">{{ $edition['sent_at']->format('j M Y') }}</time>@endif</div>
            </li>
@endforeach
        </ul>
@endif
    </div>
</main>
</body>
</html>
