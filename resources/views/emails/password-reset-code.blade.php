<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>iAppsTondo-MIS Password Reset Code</title>
</head>
<body style="margin:0;padding:24px;background-color:#F0F4FF;font-family:Inter,Arial,Helvetica,sans-serif;color:#0B0F1A;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px;margin:0 auto;background:#FFFFFF;border:1px solid #C9D1E5;border-radius:14px;overflow:hidden;">
    <tr>
        <td style="background:#023AA9;padding:20px 24px;">
            <div style="font-family:Poppins,Arial,sans-serif;font-size:20px;font-weight:700;color:#FFFFFF;letter-spacing:0.3px;">
                iAppsTondo-<span style="color:#FFFFFF;border-bottom:3px solid #D1142A;">MIS</span>
            </div>
            <div style="font-size:13px;color:#EAF0FD;margin-top:4px;">Barangay 138, Balut, Tondo, Manila · Staff Account Security</div>
        </td>
    </tr>
    <tr>
        <td style="padding:26px 24px;">
            <p style="margin:0 0 12px;font-size:15px;line-height:1.5;color:#0B0F1A;">
                Hello <strong>{{ $recipientName }}</strong>,
            </p>
            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#374054;">
                Use the 6-digit verification code below to verify your email and reset your iAppsTondo-MIS staff password:
            </p>
            <div style="background:#F0F4FF;border:1px solid #CBD6F3;border-radius:10px;padding:18px;text-align:center;margin:0 0 18px;">
                <span style="font-family:'Courier New',Courier,monospace;font-size:32px;font-weight:700;letter-spacing:8px;color:#023AA9;">
                    {{ $code }}
                </span>
            </div>
            <p style="margin:0 0 10px;font-size:13px;line-height:1.5;color:#374054;">
                This code will expire in <strong>{{ $expiresMinutes }} minutes</strong> and can only be used once.
            </p>
            <p style="margin:0;font-size:13px;line-height:1.5;color:#7D8AA8;">
                If you did not request a password reset, you can safely ignore this email — your password will remain unchanged.
            </p>
        </td>
    </tr>
    <tr>
        <td style="padding:14px 24px;background:#EAF0FD;border-top:1px solid #DFE5F3;font-size:12px;color:#374054;">
            iAppsTondo-MIS · Barangay 138, Zone 12, District 1, Balut, Tondo, Manila
        </td>
    </tr>
</table>
</body>
</html>
