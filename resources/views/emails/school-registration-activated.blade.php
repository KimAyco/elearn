@php
    $logoUrl = rtrim((string) config('app.url'), '/') . '/images/icon.png?v=20260410';
    $preheader = $schoolName . ' is active. School code: ' . $schoolCode . '.';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Your school is active</title>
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
                                                    <div style="font-size:20px;font-weight:800;letter-spacing:-0.02em;color:#ffffff;line-height:1.2;">You’re all set</div>
                                                    <div style="margin-top:6px;font-size:13px;font-weight:500;color:rgba(255,255,255,0.88);line-height:1.35;">School registration approved</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 28px 8px;">
                            <p style="margin:0 0 12px;font-size:16px;font-weight:600;color:#0f172a;">Hello,</p>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#475569;">
                                <strong style="color:#0f172a;">{{ $schoolName }}</strong> is now <strong style="color:#0f766e;">active</strong>. You can sign in to the school admin portal with the email and password you used when you registered.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 24px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:linear-gradient(180deg,#f0fdfa 0%,#ecfdf5 100%);border:1px solid #99f6e4;border-radius:16px;">
                                <tr>
                                    <td style="padding:20px 22px;">
                                        <div style="font-size:10px;font-weight:800;letter-spacing:0.14em;text-transform:uppercase;color:#0f766e;margin-bottom:8px;">School code</div>
                                        <div style="font-size:22px;font-weight:800;color:#134e4a;font-family:ui-monospace,'Segoe UI Mono',Consolas,monospace;letter-spacing:0.06em;">{{ $schoolCode }}</div>
                                        <p style="margin:12px 0 0;font-size:12px;line-height:1.5;color:#64748b;">Use this code on the login page if your portal asks for it.</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 28px;text-align:center;">
                            <a href="{{ $loginUrl }}" style="display:inline-block;padding:14px 28px;background:linear-gradient(135deg,#0d9488 0%,#0f766e 100%);color:#ffffff !important;text-decoration:none;font-size:15px;font-weight:700;border-radius:12px;box-shadow:0 10px 26px rgba(13,148,136,0.35);">
                                Open admin sign-in
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 28px;">
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
                                If you did not register a school, you can safely ignore this message.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px 22px;border-top:1px solid #e2e8f0;background:#f8fafc;">
                            <p style="margin:0;font-size:11px;line-height:1.55;color:#94a3b8;text-align:center;">
                                Automated message · School onboarding
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
