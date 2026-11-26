<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($subject) ?></title></head>
<body style="margin:0;padding:0;background:#f3f6fa;font-family:Arial,Helvetica,sans-serif;color:#1f2933;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f3f6fa;padding:24px 0;"><tr><td align="center">
    <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">
        <tr><td style="background:#0f2a44;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:bold;"><?= e((string) setting('lab_name', '')) ?></td></tr>
        <tr><td style="padding:24px;font-size:14px;line-height:1.6;"><?= $content /* template already HTML-escaped per placeholder */ ?></td></tr>
        <tr><td style="padding:14px 24px;background:#f8fafc;color:#6b7785;font-size:12px;">
            <?= e((string) setting('lab_address', '')) ?> · <?= e((string) setting('lab_phone', '')) ?><br>
            This email may contain confidential health information intended only for the addressee. If you received it in error, please delete it and inform us.
        </td></tr>
    </table>
</td></tr></table>
</body></html>
