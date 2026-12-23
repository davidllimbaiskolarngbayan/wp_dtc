<?php
/**
 * Brand WordPress password reset notifications for David Tyre Company.
 */

add_filter('retrieve_password_notification_email', function ($email, $key, $user_login, $user_data) {
    $login_url = network_site_url('wp-login.php', 'login');
    $reset_url = add_query_arg([
        'action' => 'rp',
        'key' => $key,
        'login' => $user_login,
    ], $login_url);

    $user_name = $user_data instanceof WP_User && $user_data->display_name !== ''
        ? $user_data->display_name
        : $user_login;
    $safe_user_name = esc_html($user_name);
    $safe_site_name = esc_html(get_bloginfo('name'));
    $safe_reset_url = esc_url($reset_url);
    $reset_url_text = esc_html($reset_url);
    $logo_url = esc_url(get_template_directory_uri() . '/images/dtc-logo-email.png');

    $email['subject'] = 'Reset your password';
    $email['message'] = sprintf(
        '<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset your password</title>
</head>
<body style="margin:0;padding:24px 12px;background-color:#f5f5f5;font-family:Arial,Helvetica,sans-serif;color:#111111;">
<table role="presentation" width="100%%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%%;max-width:600px;border:1px solid #e3e5e8;border-radius:14px;background-color:#ffffff;border-collapse:separate;overflow:hidden;">
<tr><td align="center" style="padding:24px 28px;background-color:#000000;border-bottom:4px solid #fbbd00;">
<img src="%1$s" width="220" alt="%2$s" style="display:block;width:100%%;max-width:220px;height:auto;border:0;">
</td></tr>
<tr><td style="padding:32px 28px;">
<p style="margin:0 0 8px;color:#8a6500;font-size:12px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;">Account security</p>
<h1 style="margin:0 0 16px;color:#111111;font-size:26px;line-height:1.25;">Reset your password</h1>
<p style="margin:0 0 24px;font-size:16px;line-height:1.6;">Hello %3$s, we received a request to reset the password for your %2$s account.</p>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 24px;border-collapse:collapse;">
<tr><td align="center" bgcolor="#fbbd00" style="border-radius:6px;">
<a href="%4$s" style="display:inline-block;padding:13px 24px;border:1px solid #fbbd00;border-radius:6px;color:#000000;font-size:15px;font-weight:bold;text-decoration:none;">Reset password</a>
</td></tr>
</table>
<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#555555;">If you did not request a password reset, no further action is required.</p>
<p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#555555;">Regards,<br>%2$s</p>
<div style="padding-top:18px;border-top:1px solid #e5e5e5;">
<p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#777777;">If the button does not work, copy and paste this link into your browser:</p>
<p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;"><a href="%4$s" style="color:#8a6500;">%5$s</a></p>
</div>
</td></tr>
<tr><td style="padding:16px 28px;border-top:1px solid #e5e5e5;background-color:#fafafa;color:#777777;font-size:12px;line-height:1.5;text-align:center;">%6$s</td></tr>
</table>
</td></tr>
</table>
</body>
</html>',
        $logo_url,
        $safe_site_name,
        $safe_user_name,
        $safe_reset_url,
        $reset_url_text,
        '&copy; ' . esc_html(gmdate('Y')) . ' ' . $safe_site_name
    );

    $headers = $email['headers'] ?? '';
    if (is_array($headers)) {
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
    } else {
        $headers = trim((string) $headers);
        $email['headers'] = ($headers === '' ? '' : $headers . "\r\n")
            . 'Content-Type: text/html; charset=UTF-8';
    }

    if (is_array($headers)) {
        $email['headers'] = $headers;
    }

    return $email;
}, 10, 4);
