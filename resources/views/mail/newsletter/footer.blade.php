                <tr>
                    <td style="padding: 24px 24px 0;">
                        <div style="padding-top: 16px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 13px;">
@foreach ($footer as $paragraph)
                            <p style="margin: 0 0 8px;">{!! nl2br(e($paragraph)) !!}</p>
@endforeach
                        </div>
                    </td>
                </tr>
