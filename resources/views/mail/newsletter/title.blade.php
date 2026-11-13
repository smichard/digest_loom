                <tr>
                    <td style="padding: 24px 24px 8px;">
                        <h1 style="margin: 0; font-size: 24px; line-height: 1.3; color: {{ $accent }};">{{ $title }}</h1>
                    </td>
                </tr>
@if ($author !== null)
                <tr>
                    <td style="padding: 8px 24px 0;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
@if ($author['picture'] !== null)
                                <td style="padding-right: 10px;"><img src="{{ $author['picture'] }}" alt="" width="40" height="40" style="display: block; width: 40px; height: 40px; border-radius: 20px;"></td>
@endif
                                <td style="font-size: 14px; color: #374151;">@if ($author['name'] !== null)By @if ($author['linkedin'] !== null)<a href="{{ $author['linkedin'] }}" style="color: {{ $accent }}; font-weight: bold;">{{ $author['name'] }}</a>@else<strong>{{ $author['name'] }}</strong>@endif @elseif ($author['linkedin'] !== null)<a href="{{ $author['linkedin'] }}" style="color: {{ $accent }}; font-weight: bold;">LinkedIn</a>@endif</td>
                            </tr>
                        </table>
                    </td>
                </tr>
@endif
@foreach ($tagline as $paragraph)
                <tr><td style="padding: 8px 24px 0;"><p style="margin: 0;">{!! nl2br(e($paragraph)) !!}</p></td></tr>
@endforeach
