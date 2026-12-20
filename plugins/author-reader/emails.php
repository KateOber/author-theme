<?php
/**
 * Branded reader emails. Keep WordPress's original password setup/reset link
 * and the configured mail transport; only change the message for readers.
 */
defined('ABSPATH') || exit;

const AR_EMAIL_OPTION = 'ar_reader_email_branding';
const AR_EMAIL_DEFAULT_ACCENT = '#263d36';

function ar_email_settings() {
    $saved = get_option(AR_EMAIL_OPTION, []);
    return wp_parse_args(is_array($saved) ? $saved : [], [
        'enabled' => true,
        'brand' => '',
        'accent' => AR_EMAIL_DEFAULT_ACCENT,
        'show_logo' => true,
        'logo_url' => '',
    ]);
}

function ar_email_brand($settings) {
    $brand = is_string($settings['brand']) ? trim($settings['brand']) : '';
    if ($brand === '') {
        $brand = wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES);
    }
    return sanitize_text_field($brand) ?: __('Reader library', 'author-reader');
}

function ar_email_accent($settings) {
    $hex = is_string($settings['accent']) ? sanitize_hex_color($settings['accent']) : '';
    $hex = $hex ?: AR_EMAIL_DEFAULT_ACCENT;
    if (strlen($hex) === 4) {
        $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
    }
    return strtolower($hex);
}

// Pick black or white text using relative luminance for readable brand buttons.
function ar_email_accent_text($accent) {
    $hex = ltrim($accent, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $rgb = array_map(function ($channel) {
        $v = hexdec($channel) / 255;
        return $v <= 0.04045 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
    }, str_split($hex, 2));
    $luminance = 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
    return $luminance > 0.179 ? '#000000' : '#ffffff';
}

function ar_email_logo($settings) {
    if (empty($settings['show_logo'])) {
        return '';
    }
    $logo = is_string($settings['logo_url']) ? trim($settings['logo_url']) : '';
    if ($logo === '') {
        $attachment = (int) get_theme_mod('custom_logo');
        $logo = $attachment ? wp_get_attachment_image_url($attachment, 'medium') : '';
    }
    return $logo ? esc_url_raw($logo, ['https', 'http']) : '';
}

function ar_email_is_reader($user) {
    return $user instanceof WP_User &&
        in_array('subscriber', (array) $user->roles, true) &&
        !user_can($user, 'edit_posts') && !user_can($user, 'manage_options');
}

/**
 * Reuse the original one-time URL. The welcome email filter does not expose
 * the key separately, and issuing another one would invalidate the original.
 * If another plugin changed the format or link, leave its email untouched.
 */
function ar_email_original_link($message, $login, $expected_key = null) {
    if (!is_string($message) || $message === '') {
        return '';
    }
    $login_origin = wp_parse_url(network_site_url('wp-login.php', 'login'));
    if (!is_array($login_origin) || empty($login_origin['host'])) {
        return '';
    }
    preg_match_all('~https?://[^\\s<>"\']+~i', $message, $matches);
    foreach ($matches[0] as $raw) {
        $url = html_entity_decode($raw, ENT_QUOTES, 'UTF-8');
        $parts = wp_parse_url($url);
        if (!is_array($parts) || empty($parts['query']) || empty($parts['host']) ||
            isset($parts['user']) || isset($parts['pass']) ||
            strtolower($parts['host']) !== strtolower($login_origin['host']) ||
            strtolower($parts['scheme'] ?? '') !== strtolower($login_origin['scheme'] ?? '') ||
            ($parts['port'] ?? null) !== ($login_origin['port'] ?? null) ||
            ($parts['path'] ?? '') !== ($login_origin['path'] ?? '')) {
            continue;
        }
        parse_str($parts['query'], $query);
        if (!in_array($query['action'] ?? '', ['rp', 'resetpass'], true) ||
            ($query['login'] ?? '') !== $login ||
            !is_string($query['key'] ?? null) || $query['key'] === '') {
            continue;
        }
        if ($expected_key !== null && !hash_equals((string) $expected_key, $query['key'])) {
            continue;
        }
        return esc_url_raw($url, ['https', 'http']);
    }
    return '';
}

function ar_email_copy($kind, $brand) {
    if ($kind === 'activate') {
        return [
            'subject' => sprintf(__('Welcome to %s — activate your account', 'author-reader'), $brand),
            'heading' => __('Welcome to your next chapter.', 'author-reader'),
            'body' => __('Your reader account is almost ready. Set your password to start bookmarking chapters, tracking your reading progress and joining discussions.', 'author-reader'),
            'button' => __('Activate my account', 'author-reader'),
            'note' => __('Please finish activation within 48 hours of signing up. If your link expires, request a fresh one before then.', 'author-reader'),
            'ignore' => __('If you did not create this account, you can safely ignore this email.', 'author-reader'),
        ];
    }
    if ($kind === 'welcome') {
        return [
            'subject' => sprintf(__('Welcome to %s — set your password', 'author-reader'), $brand),
            'heading' => __('Welcome to your next chapter.', 'author-reader'),
            'body' => __('Your reader account is ready. Choose a password to sign in, save your reading progress and discover your personal library.', 'author-reader'),
            'button' => __('Set my password', 'author-reader'),
            'note' => __('This link is time-limited. If it expires, request a new password setup link from the sign-in page.', 'author-reader'),
            'ignore' => __('If you were not expecting this email, you can safely ignore it.', 'author-reader'),
        ];
    }
    return [
        'subject' => sprintf(__('Reset your %s password', 'author-reader'), $brand),
        'heading' => __('Let’s get you back to reading.', 'author-reader'),
        'body' => __('We received a request to reset your reader account password. Choose a new password using the button below and pick up where you left off.', 'author-reader'),
        'button' => __('Reset my password', 'author-reader'),
        'note' => __('This password reset link is time-limited. If it expires, request another link from the sign-in page.', 'author-reader'),
        'ignore' => __('If you did not request a password reset, ignore this email. Your password will not change.', 'author-reader'),
    ];
}

function ar_email_template($kind, $username, $url, $settings, $preview = false) {
    $brand = ar_email_brand($settings);
    $accent = ar_email_accent($settings);
    $contrast = ar_email_accent_text($accent);
    $logo = ar_email_logo($settings);
    $copy = ar_email_copy($kind, $brand);
    $destination = $preview ? '#' : $url;
    $visible_url = $preview ? 'https://example.invalid/account-link' : $url;
    $greeting = sprintf(__('Hello, %s!', 'author-reader'), $username);
    ob_start();
    ?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr(get_bloginfo('language') ?: 'en'); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html($copy['subject']); ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f4f3f5;color:#28272b;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#f4f3f5" style="background-color:#f4f3f5;">
<tr><td align="center" style="padding:24px 12px;">
<!--[if mso]><table role="presentation" width="600" align="center"><tr><td><![endif]-->
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" style="max-width:600px;background-color:#ffffff;border:1px solid #e2e0e5;border-radius:16px;overflow:hidden;">
<tr><td align="center" bgcolor="<?php echo esc_attr($accent); ?>" style="padding:30px 24px;background-color:<?php echo esc_attr($accent); ?>;color:<?php echo esc_attr($contrast); ?>;">
    <?php if ($logo) : ?>
        <img src="<?php echo esc_url($logo); ?>" width="140" alt="<?php echo esc_attr($brand); ?>" style="display:block;margin:0 auto 10px;width:140px;max-width:100%;height:auto;border:0;">
    <?php endif; ?>
    <p style="margin:0;font-family:Georgia,'Times New Roman',serif;font-weight:bold;font-size:26px;line-height:1.3;color:<?php echo esc_attr($contrast); ?>;"><?php echo esc_html($brand); ?></p>
</td></tr>
<tr><td style="padding:34px 28px 30px;font-size:16px;line-height:1.65;">
    <h1 style="margin:0 0 20px;font-family:Georgia,'Times New Roman',serif;font-weight:normal;font-size:30px;line-height:1.22;color:#28272b;"><?php echo esc_html($copy['heading']); ?></h1>
    <p style="margin:0 0 12px;"><?php echo esc_html($greeting); ?></p>
    <p style="margin:0 0 24px;"><?php echo esc_html($copy['body']); ?></p>
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px;">
        <tr><td align="center" bgcolor="<?php echo esc_attr($accent); ?>" style="background-color:<?php echo esc_attr($accent); ?>;border-radius:8px;mso-padding-alt:14px 24px;">
            <a href="<?php echo esc_url($destination); ?>" style="display:inline-block;padding:14px 24px;color:<?php echo esc_attr($contrast); ?>;text-decoration:none;font-size:15px;font-weight:bold;line-height:1.4;"><?php echo esc_html($copy['button']); ?></a>
        </td></tr>
    </table>
    <p style="margin:0 0 24px;font-size:13px;line-height:1.55;color:#5d5d66;"><?php echo esc_html($copy['note']); ?></p>
    <p style="margin:0;"><?php esc_html_e('Happy reading,', 'author-reader'); ?><br><span style="font-family:Georgia,'Times New Roman',serif;font-size:19px;font-style:italic;"><?php echo esc_html($brand); ?></span></p>
</td></tr>
<tr><td bgcolor="#f8f7f9" style="padding:22px 28px;background-color:#f8f7f9;border-top:1px solid #e8e6ea;font-size:12px;line-height:1.6;color:#56535b;">
    <p style="margin:0 0 12px;"><?php echo esc_html($copy['ignore']); ?></p>
    <p style="margin:0;"><?php esc_html_e('Button not working? Copy this link into your browser:', 'author-reader'); ?><br><a href="<?php echo esc_url($destination); ?>" style="color:#45444b;text-decoration:underline;word-break:break-all;overflow-wrap:anywhere;"><?php echo esc_html($visible_url); ?></a></p>
</td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
<?php if (!$preview) : ?>
    <p style="margin:18px 0 0;font-size:12px;line-height:1.5;color:#66636b;"><a href="<?php echo esc_url(home_url('/')); ?>" style="color:#66636b;text-decoration:underline;"><?php echo esc_html(wp_parse_url(home_url('/'), PHP_URL_HOST) ?: $brand); ?></a></p>
<?php endif; ?>
</td></tr></table>
</body></html>
    <?php
    return trim(ob_get_clean());
}

function ar_email_html_headers($headers) {
    $lines = is_array($headers) ? $headers : preg_split('/\\r\\n|\\r|\\n/', (string) $headers);
    $clean = [];
    $skip_continuation = false;
    foreach ($lines as $line) {
        if (!is_string($line) || trim($line) === '') {
            continue;
        }
        if (preg_match('/^\\s*Content-Type\\s*:/i', $line)) {
            $skip_continuation = true;
            continue;
        }
        if ($skip_continuation && preg_match('/^[ \\t]/', $line)) {
            continue;
        }
        $skip_continuation = false;
        $clean[] = $line;
    }
    $clean[] = 'Content-Type: text/html; charset=UTF-8';
    return $clean;
}

function ar_email_apply_template($email, $user, $kind, $url, $settings, $core_sprintf = false) {
    $copy = ar_email_copy($kind, ar_email_brand($settings));
    // Core calls sprintf(subject, blogname) after the new-user filter.
    $email['subject'] = $core_sprintf ? str_replace('%', '%%', $copy['subject']) : $copy['subject'];
    $email['message'] = ar_email_template($kind, $user->user_login, $url, $settings);
    $email['headers'] = ar_email_html_headers($email['headers'] ?? '');
    return $email;
}

function ar_email_new_user($email, $user, $blogname) {
    $settings = ar_email_settings();
    if (!is_array($email) || empty($settings['enabled']) || !ar_email_is_reader($user)) {
        return $email;
    }
    $url = ar_email_original_link($email['message'] ?? '', $user->user_login);
    if (!$url) {
        return $email;
    }
    $kind = ar_reg_pending_since($user->ID) ? 'activate' : 'welcome';
    return ar_email_apply_template($email, $user, $kind, $url, $settings, true);
}
add_filter('wp_new_user_notification_email', 'ar_email_new_user', 20, 3);

function ar_email_password_reset($email, $key, $login, $user) {
    $settings = ar_email_settings();
    if (!is_array($email) || empty($settings['enabled']) || !ar_email_is_reader($user)) {
        return $email;
    }
    $url = ar_email_original_link($email['message'] ?? '', $login, $key);
    if (!$url) {
        return $email;
    }
    $kind = ar_reg_pending_since($user->ID) ? 'activate' : 'reset';
    return ar_email_apply_template($email, $user, $kind, $url, $settings);
}
add_filter('retrieve_password_notification_email', 'ar_email_password_reset', 20, 4);

function ar_email_sanitize_settings($input) {
    if (!is_array($input)) {
        return ar_email_settings();
    }
    $old = ar_email_settings();
    $accent = isset($input['accent']) && is_string($input['accent']) ? sanitize_hex_color(trim($input['accent'])) : '';
    if (!$accent) {
        $accent = AR_EMAIL_DEFAULT_ACCENT;
    }
    $logo = isset($input['logo_url']) && is_string($input['logo_url']) ? trim($input['logo_url']) : '';
    if ($logo !== '') {
        $logo = esc_url_raw($logo, ['https']);
        if (!$logo || !wp_parse_url($logo, PHP_URL_HOST) || wp_parse_url($logo, PHP_URL_SCHEME) !== 'https') {
            add_settings_error(AR_EMAIL_OPTION, 'ar_email_logo_invalid', __('Enter a complete HTTPS logo URL, or leave it blank. Previous settings retained.', 'author-reader'));
            return $old;
        }
    }
    return [
        'enabled' => !empty($input['enabled']),
        'brand' => isset($input['brand']) && is_string($input['brand']) ? sanitize_text_field($input['brand']) : '',
        'accent' => $accent,
        'show_logo' => !empty($input['show_logo']),
        'logo_url' => $logo,
    ];
}

add_action('admin_init', function () {
    register_setting('ar_email_settings', AR_EMAIL_OPTION, [
        'type' => 'array',
        'sanitize_callback' => 'ar_email_sanitize_settings',
        'show_in_rest' => false,
    ]);
});

add_action('admin_menu', function () {
    add_options_page(
        __('Reader emails', 'author-reader'),
        __('Reader emails', 'author-reader'),
        'manage_options',
        'ar-reader-emails',
        'ar_email_settings_page'
    );
});

function ar_email_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = ar_email_settings();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Reader email branding', 'author-reader'); ?></h1>
        <p><?php esc_html_e('Customize the appearance of reader activation and password reset emails. WordPress still creates and validates the secure links, and uses your configured mail delivery service.', 'author-reader'); ?></p>
        <?php settings_errors(AR_EMAIL_OPTION); ?>
        <form method="post" action="options.php">
            <?php settings_fields('ar_email_settings'); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><?php esc_html_e('Branded emails', 'author-reader'); ?></th>
                    <td><label><input type="checkbox" name="<?php echo esc_attr(AR_EMAIL_OPTION); ?>[enabled]" value="1" <?php checked($settings['enabled']); ?>>
                        <?php esc_html_e('Use the reader email templates instead of the default WordPress emails', 'author-reader'); ?></label></td></tr>
                <tr><th scope="row"><label for="ar-email-brand"><?php esc_html_e('Brand or author name', 'author-reader'); ?></label></th>
                    <td><input type="text" class="regular-text" id="ar-email-brand" name="<?php echo esc_attr(AR_EMAIL_OPTION); ?>[brand]" value="<?php echo esc_attr($settings['brand']); ?>" placeholder="<?php echo esc_attr(ar_email_brand($settings)); ?>">
                    <p class="description"><?php esc_html_e('Leave blank to use the WordPress site title.', 'author-reader'); ?></p></td></tr>
                <tr><th scope="row"><label for="ar-email-accent"><?php esc_html_e('Accent color', 'author-reader'); ?></label></th>
                    <td><input type="color" id="ar-email-accent" name="<?php echo esc_attr(AR_EMAIL_OPTION); ?>[accent]" value="<?php echo esc_attr(ar_email_accent($settings)); ?>"> <code><?php echo esc_html(ar_email_accent($settings)); ?></code>
                    <p class="description"><?php esc_html_e('Choose your brand color. Button text adjusts automatically for contrast.', 'author-reader'); ?></p></td></tr>
                <tr><th scope="row"><?php esc_html_e('Logo', 'author-reader'); ?></th>
                    <td><label><input type="checkbox" name="<?php echo esc_attr(AR_EMAIL_OPTION); ?>[show_logo]" value="1" <?php checked($settings['show_logo']); ?>> <?php esc_html_e('Show the site logo when available', 'author-reader'); ?></label>
                    <p><label for="ar-email-logo"><?php esc_html_e('Optional HTTPS logo image URL', 'author-reader'); ?></label></p>
                    <input type="url" class="regular-text" id="ar-email-logo" name="<?php echo esc_attr(AR_EMAIL_OPTION); ?>[logo_url]" value="<?php echo esc_attr($settings['logo_url']); ?>" placeholder="https://">
                    <p class="description"><?php esc_html_e('Leave blank to use your theme’s WordPress custom logo. The brand name remains visible even if images are blocked.', 'author-reader'); ?></p></td></tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <h2><?php esc_html_e('Email previews', 'author-reader'); ?></h2>
        <p><?php esc_html_e('Previews use your last saved settings and a dummy account link. No email is sent.', 'author-reader'); ?></p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:20px;max-width:1260px;">
            <?php foreach (['activate' => __('Account activation', 'author-reader'), 'reset' => __('Password reset', 'author-reader')] as $kind => $label) : ?>
                <section>
                    <h3><?php echo esc_html($label); ?></h3>
                    <p><strong><?php esc_html_e('Subject:', 'author-reader'); ?></strong> <?php echo esc_html(ar_email_copy($kind, ar_email_brand($settings))['subject']); ?></p>
                    <iframe title="<?php echo esc_attr($label); ?>" sandbox="" srcdoc="<?php echo htmlspecialchars(ar_email_template($kind, 'Reader123', '', $settings, true), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true); ?>" style="display:block;width:100%;height:780px;border:1px solid #dcdcde;border-radius:8px;background:#f4f3f5;"></iframe>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}
