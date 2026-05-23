@php
    $logoUrl = rtrim((string) config('app.url'), '/') . '/images/icon.png?v=20260410';
    $codeDigits = str_split((string) $code, 1);
    $preheader = 'Your verification code is ' . (string) $code . '. It expires in ' . (int) $expiresInMinutes . ' minutes.';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Verify your email</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9; font-family:'Segoe UI',Inter,system-ui,-apple-system,BlinkMacSystemFont,sans-serif; color:#0f172a; -webkit-font-smoothing:antialiased;">
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#f1f5f9; opacity:0;">
        {{ $preheader }}
    </div>
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:560px; background:#ffffff; border-radius:20px; overflow:hidden; box-shadow:0 20px 50px rgba(15,23,42,0.08); border:1px solid #e2e8f0;">
                    <tr>
                        <td style="padding:0; background:linear-gradient(135deg,#0f766e 0%,#0d9488 45%,#115e59 100%);">
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="padding:26px 28px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td valign="middle" style="padding-right:14px;">
                                                    <img src="{{ $logoUrl }}" alt="" width="48" height="48" style="display:block;width:48px;height:48px;border-radius:14px;background:#ffffff;border:1px solid rgba(255,255,255,0.4);">
                                                </td>
                                                <td valign="middle">
                                                    <div style="font-size:20px;font-weight:800;letter-spacing:-0.02em;color:#ffffff;line-height:1.2;">Verify your email</div>
                                                    <div style="margin-top:6px;font-size:13px;font-weight:500;color:rgba(255,255,255,0.88);line-height:1.35;">School registration · one-time code</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 28px 6px;">
                            <p style="margin:0 0 10px;font-size:16px;font-weight:600;color:#0f172a;">Hello {{ $recipientName }},</p>
                            <p style="margin:0 0 4px;font-size:14px;line-height:1.65;color:#475569;">
                                Enter this code on the verification screen to confirm your admin email and continue registration.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#94a3b8;">
                                For your security, never share this code with anyone.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 28px 26px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:linear-gradient(180deg,#f0fdfa 0%,#ecfdf5 100%);border:1px solid #99f6e4;border-radius:16px;">
                                <tr>
                                    <td style="padding:24px 18px;text-align:center;">
                                        <div style="font-size:10px;font-weight:800;letter-spacing:0.14em;text-transform:uppercase;color:#0f766e;margin-bottom:14px;">Your code</div>
                                        <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:0 auto;border-collapse:separate;border-spacing:5px;">
                                            <tr>
                                                @foreach($codeDigits as $digit)
                                                    <td style="background:#ffffff;border:1px solid #5eead4;border-radius:12px;box-shadow:0 2px 0 rgba(15,118,110,0.12);">
                                                        <div style="min-width:36px;padding:12px 10px;font-size:26px;font-weight:800;color:#134e4a;font-family:ui-monospace,'Cascadia Code','Segoe UI Mono',Consolas,monospace;line-height:1;text-align:center;letter-spacing:0;">
                                                            {{ $digit }}
                                                        </div>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        </table>
                                        <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:16px auto 0;">
                                            <tr>
                                                <td style="background:rgba(15,118,110,0.08);border-radius:999px;padding:8px 16px;">
                                                    <span style="font-size:12px;font-weight:700;color:#0f766e;">Expires in {{ (int) $expiresInMinutes }} minutes</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @if(!empty($verificationUrl))
                    <tr>
                        <td style="padding:0 28px 28px;text-align:center;">
                            <a href="{{ $verificationUrl }}" style="display:inline-block;padding:14px 28px;background:linear-gradient(135deg,#0d9488 0%,#0f766e 100%);color:#ffffff !important;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;box-shadow:0 10px 26px rgba(13,148,136,0.35);">
                                Continue verification
                            </a>
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td style="padding:0 28px 28px;">
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                                If you did not start a school registration, you can safely ignore this message.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px 22px;border-top:1px solid #e2e8f0;background:#f8fafc;">
                            <p style="margin:0;font-size:11px;line-height:1.55;color:#94a3b8;text-align:center;">
                                Automated message · School registration verification
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
