{{-- One link as a card; $imageWidth is the picture's width in the mail --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 1px solid #e5e7eb; border-radius: 6px;">
@if ($item['picture'] !== null)
                            <tr><td style="padding: 0;"><img src="{{ $item['picture'] }}" alt="" width="{{ $imageWidth }}" style="display: block; width: 100%; max-width: {{ $imageWidth }}px; height: auto; border-radius: 6px 6px 0 0;"></td></tr>
@endif
                            <tr>
                                <td style="padding: 12px 16px;">
                                    <p style="margin: 0; font-size: 18px; font-weight: bold;">@if ($item['url'] !== null)<a href="{{ $item['url'] }}" style="color: #111827; text-decoration: none;">{{ $item['title'] }}</a>@else{{ $item['title'] }}@endif</p>
                                    <p style="margin: 2px 0 0; color: #6b7280; font-size: 13px;">{{ $item['feed_name'] }}</p>
@if ($item['description'] !== '')
                                    <p style="margin: 8px 0 0; font-size: 14px;">{{ $item['description'] }}</p>
@endif
@if ($item['url'] !== null)
                                    <p style="margin: 8px 0 0; font-size: 14px;"><a href="{{ $item['url'] }}" style="color: {{ $accent }}; font-weight: bold;">Read more</a></p>
@endif
                                </td>
                            </tr>
                        </table>
