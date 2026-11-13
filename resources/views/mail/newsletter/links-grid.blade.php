{{-- Two cards per row in fixed halves, no media queries; an odd last card takes the left half --}}
@foreach (array_chunk($items, 2) as $pair)
                <tr>
                    <td style="padding: 16px 24px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="table-layout: fixed;">
                            <tr>
@foreach ([0, 1] as $column)
                                <td width="50%" valign="top" style="width: 50%; {{ $column === 0 ? 'padding-right: 8px;' : 'padding-left: 8px;' }}">
@isset($pair[$column])
@include('mail.newsletter.card', ['item' => $pair[$column], 'imageWidth' => 268])
@endisset
                                </td>
@endforeach
                            </tr>
                        </table>
                    </td>
                </tr>
@endforeach
