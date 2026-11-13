@foreach ($items as $item)
                <tr>
                    <td style="padding: 16px 24px 0;">
@include('mail.newsletter.card', ['item' => $item, 'imageWidth' => 550])
                    </td>
                </tr>
@endforeach
