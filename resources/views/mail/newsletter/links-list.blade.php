@foreach ($items as $item)
                <tr>
                    <td style="padding: 16px 24px 0;">
                        <p style="margin: 0; font-weight: bold; border-left: 3px solid {{ $accent }}; padding-left: 10px;">@if ($item['url'] !== null)<a href="{{ $item['url'] }}" style="color: #111827;">{{ $item['title'] }}</a>@else{{ $item['title'] }}@endif</p>
                        <p style="margin: 2px 0 0; padding-left: 13px; color: #6b7280; font-size: 13px;">{{ $item['feed_name'] }}</p>
@if ($item['description'] !== '')
                        <p style="margin: 4px 0 0; padding-left: 13px; font-size: 14px;">{{ $item['description'] }}</p>
@endif
                    </td>
                </tr>
@endforeach
