{{-- Brand footer of every account email: the white symbol on the teal band, the postal address and the copyright
     year. Like the header's, the symbol is embedded in the message itself. The address is a placeholder until the
     go-live bead rss-mx9.2 replaces AccountMail::FOOTER_ADDRESS, which the plain-text footer reads too. --}}
@php($symbol = $message->embed(resource_path('images/brand/mail/symbol-white.png')))
<tr>
    <td style="padding: 28px 24px; background-color: #167D80; border-radius: 0 0 12px 12px; color: #FFFFFF; text-align: center; font-size: 13px; line-height: 1.6;">
        <img src="{{ $symbol }}" width="32" height="32" alt="Digest Loom" style="width: 32px; height: 32px; display: block; margin: 0 auto 12px; border: 0;">
        <p style="margin: 0 0 6px;">{{ App\Mail\AccountMail::FOOTER_ADDRESS }}</p>
        <p style="margin: 0;">© {{ date('Y') }} Digest Loom</p>
    </td>
</tr>
