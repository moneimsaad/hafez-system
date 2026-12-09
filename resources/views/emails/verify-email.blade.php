<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>تأكيد البريد الإلكتروني</title>
    <style>
        @media only screen and (max-width: 480px) {
            .hafez-email-cell { padding-left: 20px !important; padding-right: 20px !important; }
            .hafez-email-title { font-size: 21px !important; }
        }
    </style>
</head>

<body style="margin:0;padding:0;background:#f2f7f4;color:#173b33;font-family:Tahoma,Arial,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background:#f2f7f4;">
        <tr>
            <td class="hafez-email-cell" align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #d8e7e0;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td class="hafez-email-cell" style="padding:22px 32px;text-align:right;border-bottom:1px solid #e3eee9;">
                            <img src="{{ $logoUrl }}" width="190" alt="{{ $brandName }}" style="display:block;width:190px;height:auto;max-width:100%;border:0;margin:0 0 0 auto;">
                        </td>
                    </tr>
                    <tr>
                        <td class="hafez-email-cell" style="padding:24px 32px;background:#0f7665;color:#ffffff;text-align:right;">
                            <p style="margin:0 0 7px;font-size:13px;font-weight:700;">{{ $brandName }}</p>
                            <h1 class="hafez-email-title" style="margin:0;font-size:24px;line-height:1.5;font-weight:700;">أكد بريدك الإلكتروني</h1>
                        </td>
                    </tr>
                    <tr>
                        <td class="hafez-email-cell" style="padding:30px 32px 24px;text-align:right;">
                            <p style="margin:0 0 22px;font-size:16px;line-height:1.9;color:#24483f;">لإكمال تفعيل حسابك في منصة نظام حافظ، استخدم الزر التالي. الرابط صالح لمدة {{ $expiresMinutes }} دقيقة.</p>
                            <p style="margin:0 0 22px;text-align:center;">
                                <a href="{{ $verificationUrl }}" style="display:inline-block;padding:14px 28px;border-radius:10px;background:#0f7665;color:#ffffff;text-decoration:none;font-size:16px;font-weight:700;">تأكيد البريد الإلكتروني</a>
                            </p>
                            <p style="margin:0;color:#647d74;font-size:13px;line-height:1.9;">إذا لم تنشئ هذا الحساب، يمكنك تجاهل الرسالة. لا تشارك رابط التفعيل مع أي شخص.</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="hafez-email-cell" style="padding:18px 32px;background:#f8fbf9;color:#789088;text-align:center;font-size:12px;line-height:1.8;">رسالة آلية من {{ $brandName }}.</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
