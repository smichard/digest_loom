                <tr>
                    <td style="padding: 16px 24px 0;">
@foreach ($paragraphs as $paragraph)
                        <p style="margin: 0 0 12px;">{!! nl2br(e($paragraph)) !!}</p>
@endforeach
                    </td>
                </tr>
