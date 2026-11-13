{{-- Brand header of every account email: the kit symbol and a live-text wordmark at the left, "Get started" at the
     right. The symbol is embedded in the message itself ($message->embed), so nothing is loaded from a server; with
     images off its alt text and the wordmark still name the product. Mail clients don't render SVG, hence the PNG. --}}
@php($symbol = $message->embed(resource_path('images/brand/mail/symbol-teal.png')))
<tr>
    <td style="padding: 14px 10px; background-color: #F7F7F2; border-radius: 12px 12px 0 0; border-bottom: 1px solid #DDE5E2;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td style="vertical-align: middle;">
                    <img src="{{ $symbol }}" width="40" height="40" alt="Digest Loom" style="width: 40px; height: 40px; vertical-align: middle; border: 0;">
                    <span style="margin-left: 8px; font-size: 17px; font-weight: bold; vertical-align: middle;"><span style="color: #192B30;">digest</span> <span style="color: #167D80;">loom</span></span>
                </td>
                <td align="right" style="vertical-align: middle;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="right">
                        <tr>
                            <td style="background-color: #167D80; border-radius: 8px;">
                                <a href="https://digestloom.app" style="display: inline-block; padding: 9px 12px; border-radius: 8px; color: #FFFFFF; font-size: 14px; font-weight: bold; text-decoration: none; white-space: nowrap;">Get started&nbsp;↗</a>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </td>
</tr>
