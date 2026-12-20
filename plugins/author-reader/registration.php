<?php
/**
 * Public reader registration protection (single-site WordPress).
 */
defined('ABSPATH') || exit;

const AR_REG_OPTION = 'ar_registration_security';
const AR_REG_PENDING = '_ar_reader_pending_since';
const AR_REG_VERIFIED = '_ar_reader_verified_at';
const AR_REG_CLEANUP = 'ar_registration_cleanup';
const AR_REG_RATE_PREFIX = 'ar_reg_rl_';
const AR_REG_TTL = 48 * HOUR_IN_SECONDS;
const AR_REG_RATE_WINDOW = 15 * MINUTE_IN_SECONDS;
const AR_REG_RATE_MAX = 5;

function ar_reg_settings() {
    $settings = get_option(AR_REG_OPTION, []);
    return wp_parse_args(is_array($settings) ? $settings : [], [
        'enabled' => false,
        'site_key' => '',
        'secret_key' => '',
    ]);
}

function ar_reg_turnstile_enabled() {
    return !empty(ar_reg_settings()['enabled']);
}

function ar_reg_render_form() {
    $settings = ar_reg_settings();
    echo '<div style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden" aria-hidden="true">';
    echo '<label for="ar_reg_company">' . esc_html__('Leave this field empty', 'author-reader') . '</label>';
    echo '<input type="text" name="ar_reg_company" id="ar_reg_company" value="" tabindex="-1" autocomplete="off"></div>';
    echo '<p>' . esc_html__('Check your inbox after registering to set a password and activate your account within 48 hours.', 'author-reader') . '</p>';
    if (!$settings['enabled']) {
        return;
    }
    wp_enqueue_script('ar-reg-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', [], null, true);
    printf(
        '<div class="cf-turnstile" data-sitekey="%s" data-action="author_register" data-size="compact"></div>',
        esc_attr($settings['site_key'])
    );
}

// Both WordPress and the stock bbPress registration form fire register_form.
add_action('register_form', 'ar_reg_render_form');
add_action('login_footer', function () {
    if (wp_script_is('ar-reg-turnstile', 'enqueued')) {
        wp_print_footer_scripts();
    }
}, 1);

function ar_reg_rate_key($ip, $now) {
    $bucket = sprintf('%012d', intdiv($now, AR_REG_RATE_WINDOW));
    return AR_REG_RATE_PREFIX . $bucket . '_' . hash_hmac('sha256', $ip, wp_salt('auth'));
}

/**
 * Atomically increment a non-autoloaded fixed-window counter. Do not trust
 * attacker-controlled forwarding headers; REMOTE_ADDR is the network peer.
 */
function ar_reg_rate_allowed() {
    global $wpdb;
    $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
        ? $_SERVER['REMOTE_ADDR'] : '';
    $ip = filter_var($ip, FILTER_VALIDATE_IP) ? inet_ntop(inet_pton($ip)) : 'unknown';
    $key = ar_reg_rate_key($ip, time());
    $written = $wpdb->query($wpdb->prepare(
        "INSERT INTO {$wpdb->options} (option_name, option_value, autoload)
         VALUES (%s, '1', 'no') ON DUPLICATE KEY UPDATE option_value = CAST(option_value AS UNSIGNED) + 1",
        $key
    ));
    if (false === $written) {
        return false;
    }
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key
    ));
    return is_numeric($count) && (int) $count <= AR_REG_RATE_MAX;
}

function ar_reg_verify_turnstile($token, $settings) {
    if ('' === $token || strlen($token) > 2048 || empty($settings['secret_key']) || empty($settings['site_key'])) {
        return false;
    }
    $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'timeout' => 8,
        'redirection' => 0,
        'body' => [
            'secret' => $settings['secret_key'],
            'response' => $token,
        ],
    ]);
    if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
        return false;
    }
    $result = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($result) || true !== ($result['success'] ?? false) ||
        'author_register' !== ($result['action'] ?? '') ||
        !is_string($result['hostname'] ?? null)) {
        return false;
    }
    $hosts = array_filter([
        strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST)),
        strtolower((string) wp_parse_url(site_url(), PHP_URL_HOST)),
    ]);
    return in_array(strtolower($result['hostname']), $hosts, true);
}

/**
 * Moderate public username choices, not names in profile fields or prose.
 * Compare complete normalized words and known offensive compounds, not
 * arbitrary substrings (e.g. Scunthorpe, Dickson and Cassandra are valid).
 */
function ar_reg_username_is_blocked($username) {
    $blocked = apply_filters('ar_reg_blocked_username_words', [
        'fuck', 'fucks', 'fucked', 'fucking', 'fucker', 'fuckers',
        'fuckyou', 'fuckoff', 'fuckme', 'fuckface', 'fuckhead', 'fuckboy',
        'fuckgirl', 'fuckwit', 'motherfuck', 'motherfucker', 'motherfuckers',
        'motherfucking', 'fck', 'fuk', 'fuq', 'fukk', 'fuuck',
        'shit', 'shits', 'shitty', 'shite', 'shithead', 'shitface', 'sht',
        'bullshit', 'dipshit', 'holyshit', 'asshole', 'assholes', 'asshat',
        'dumbass', 'jackass', 'bitch', 'bitches', 'bitchy', 'sonofabitch',
        'cunt', 'cunts', 'cunty', 'dickhead', 'dickface', 'cocksucker',
        'cocksuckers', 'whore', 'whores', 'slut', 'sluts', 'slutty',
        'pussy', 'pussies', 'bastard', 'bastards', 'twat', 'twats',
        'wanker', 'wankers', 'faggot', 'faggots', 'nigger', 'niggers',
        'nigga', 'niggas', 'retard', 'retarded',
    ]);
    $blocked = array_fill_keys(array_map('strtolower', (array) $blocked), true);

    // The core registration hook supplies WordPress's sanitized username.
    // Preserve word boundaries from separators and CamelCase before folding.
    $separated = preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $username);
    $lower = strtolower($username);
    $leet = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's',
        '7' => 't', '8' => 'b', '@' => 'a'];
    $candidates = [];
    foreach ([$lower, strtolower($separated), strtr($lower, ['@' => 'a'])] as $form) {
        $parts = preg_split('/[^a-z0-9]+/', $form, -1, PREG_SPLIT_NO_EMPTY);
        $candidates = array_merge($candidates, $parts, [implode('', $parts)]);
        // Join adjacent single-character chunks (e.g. f.u.c.k in a longer name).
        $run = '';
        foreach (array_merge($parts, ['']) as $part) {
            if (strlen($part) === 1) {
                $run .= $part;
            } else {
                if ($run !== '') {
                    $candidates[] = $run;
                    $run = '';
                }
            }
        }
    }
    // Numerals can also separate complete words, such as reader123fuck.
    $candidates = array_merge($candidates, preg_split('/[^a-z]+/', $lower, -1, PREG_SPLIT_NO_EMPTY));
    foreach (array_unique($candidates) as $candidate) {
        $candidate = preg_replace('/^[0-9]+|[0-9]+$/', '', $candidate);
        foreach ([$candidate, strtr($candidate, $leet)] as $variant) {
            $shortened = preg_replace('/([a-z])\1{2,}/', '$1', $variant);
            if (isset($blocked[$variant]) || isset($blocked[$shortened])) {
                return true;
            }
        }
    }
    return false;
}

function ar_reg_validate($errors, $username) {
    if (!get_option('users_can_register') || 'subscriber' !== get_option('default_role')) {
        $errors->add('ar_registration_unavailable', __('Public reader registration is temporarily unavailable.', 'author-reader'));
        return $errors;
    }
    if (!ar_reg_rate_allowed()) {
        $errors->add('ar_registration_rate', __('Too many registration attempts. Please try again in 15 minutes.', 'author-reader'));
        return $errors;
    }
    if (isset($_POST['ar_reg_company']) && '' !== $_POST['ar_reg_company']) {
        $errors->add('ar_registration_spam', __('We could not complete registration. Please try again.', 'author-reader'));
        return $errors;
    }
    if (ar_reg_username_is_blocked($username)) {
        $errors->add('ar_registration_username', __('Please choose a username that does not contain offensive language.', 'author-reader'));
    }
    // Do not consume a single-use challenge token if WordPress already rejected the form.
    if ($errors->has_errors()) {
        return $errors;
    }
    $settings = ar_reg_settings();
    if ($settings['enabled']) {
        $token = isset($_POST['cf-turnstile-response']) && is_string($_POST['cf-turnstile-response'])
            ? wp_unslash($_POST['cf-turnstile-response']) : '';
        if (!ar_reg_verify_turnstile($token, $settings)) {
            $errors->add('ar_registration_challenge', __('Security verification failed or expired. Refresh the registration page and try again.', 'author-reader'));
        }
    }
    return $errors;
}
add_filter('registration_errors', 'ar_reg_validate', 99, 2);

// This hook is specific to public register_new_user(), not administrator-created users.
// WordPress sends its normal password setup link after this hook.
function ar_reg_mark_pending($user_id) {
    update_user_meta($user_id, AR_REG_PENDING, time());
}
add_action('register_new_user', 'ar_reg_mark_pending', 1);

function ar_reg_pending_since($user_id) {
    return (int) get_user_meta($user_id, AR_REG_PENDING, true);
}

function ar_reg_require_verified($user) {
    if ($user instanceof WP_User && ar_reg_pending_since($user->ID)) {
        return new WP_Error('ar_email_pending', __('Activate your reader account using the password setup link sent to your email. If needed, use Lost your password? to request another link.', 'author-reader'));
    }
    return $user;
}
add_filter('authenticate', 'ar_reg_require_verified', PHP_INT_MAX);
add_filter('wp_authenticate_user', 'ar_reg_require_verified', PHP_INT_MAX);

function ar_reg_block_pending_session($user_id) {
    return $user_id && ar_reg_pending_since($user_id) ? 0 : $user_id;
}
add_filter('determine_current_user', 'ar_reg_block_pending_session', PHP_INT_MAX);

function ar_reg_block_pending_app_passwords($available, $user) {
    return $available && !ar_reg_pending_since($user->ID);
}
add_filter('wp_is_application_passwords_available_for_user', 'ar_reg_block_pending_app_passwords', 99, 2);

function ar_reg_expired($user_id) {
    $since = ar_reg_pending_since($user_id);
    return $since > 0 && time() >= $since + AR_REG_TTL;
}

function ar_reg_check_reset_expiry($errors, $user) {
    if ($user instanceof WP_User && ar_reg_expired($user->ID)) {
        $errors->add('ar_activation_expired', __('This activation window has expired. Please register again after account cleanup or contact the site administrator.', 'author-reader'));
    }
}
add_action('validate_password_reset', 'ar_reg_check_reset_expiry', 10, 2);

// The native reset flow checks the emailed, expiring, single-use key before
// resetting the password. A successful password setup is email verification.
function ar_reg_finish_activation($user) {
    $since = ar_reg_pending_since($user->ID);
    if ($since && !ar_reg_expired($user->ID) && delete_user_meta($user->ID, AR_REG_PENDING, $since)) {
        update_user_meta($user->ID, AR_REG_VERIFIED, time());
        wp_new_user_notification($user->ID, null, 'admin');
    }
}
add_action('after_password_reset', 'ar_reg_finish_activation');

// Do not notify the administrator about every unverified signup. Retain the
// normal email containing the setup link for the new reader.
function ar_reg_notify_admin($send, $user) {
    return $send && !ar_reg_pending_since($user->ID);
}
add_filter('wp_send_new_user_notification_to_admin', 'ar_reg_notify_admin', 10, 2);

function ar_reg_schedule_cleanup() {
    if (!wp_next_scheduled(AR_REG_CLEANUP)) {
        wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', AR_REG_CLEANUP);
    }
}
add_action('init', 'ar_reg_schedule_cleanup');

function ar_reg_cleanup() {
    global $wpdb;
    // Keep the current and previous rate buckets. Keys contain no raw IPs.
    $cutoff = AR_REG_RATE_PREFIX . sprintf('%012d', intdiv(time(), AR_REG_RATE_WINDOW) - 1) . '_';
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name < %s LIMIT 5000",
        $wpdb->esc_like(AR_REG_RATE_PREFIX) . '%', $cutoff
    ));

    require_once ABSPATH . 'wp-admin/includes/user.php';
    $offset = 0;
    for ($batch = 0; $batch < 10; $batch++) {
        $ids = get_users([
            'fields' => 'ID',
            'offset' => $offset,
            'role' => 'subscriber',
            'number' => 100,
            'orderby' => 'ID',
            'order' => 'ASC',
            'meta_key' => AR_REG_PENDING,
            'meta_value' => time() - AR_REG_TTL,
            'meta_compare' => '<=',
            'meta_type' => 'NUMERIC',
        ]);
        $removed = 0;
        foreach ($ids as $id) {
            $user = get_userdata($id);
            // Never delete existing, activated, privileged or content-owning users.
            if (!$user || !ar_reg_expired($id) || get_user_meta($id, AR_REG_VERIFIED, true) ||
                array_diff((array) $user->roles, ['subscriber', 'bbp_participant', 'bbp_spectator']) ||
                !in_array('subscriber', (array) $user->roles, true) ||
                user_can($user, 'edit_posts') || user_can($user, 'manage_options')) {
                continue;
            }
            $post = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_author = %d LIMIT 1", $id));
            if ($post || $wpdb->last_error) {
                continue;
            }
            $comment = $wpdb->get_var($wpdb->prepare("SELECT comment_ID FROM {$wpdb->comments} WHERE user_id = %d LIMIT 1", $id));
            if ($comment || $wpdb->last_error) {
                continue;
            }
            if (ar_reg_expired($id) && wp_delete_user($id)) {
                $removed++;
            }
        }
        if (count($ids) < 100) {
            break;
        }
        $offset += count($ids) - $removed;
    }
}
add_action(AR_REG_CLEANUP, 'ar_reg_cleanup');

function ar_reg_user_columns($columns) {
    $columns['ar_email_status'] = __('Reader email status', 'author-reader');
    return $columns;
}
add_filter('manage_users_columns', 'ar_reg_user_columns');

function ar_reg_user_column($output, $column, $id) {
    if ('ar_email_status' !== $column) {
        return $output;
    }
    if (ar_reg_pending_since($id)) {
        return ar_reg_expired($id) ? esc_html__('Expired', 'author-reader') : esc_html__('Awaiting activation', 'author-reader');
    }
    return get_user_meta($id, AR_REG_VERIFIED, true)
        ? esc_html__('Verified', 'author-reader') : esc_html__('Existing / managed account', 'author-reader');
}
add_filter('manage_users_custom_column', 'ar_reg_user_column', 10, 3);

function ar_reg_sanitize_settings($input) {
    $old = ar_reg_settings();
    if (!is_array($input)) {
        return $old;
    }
    $enabled = !empty($input['enabled']);
    $site = isset($input['site_key']) && is_string($input['site_key']) ? trim($input['site_key']) : '';
    $secret = isset($input['secret_key']) && is_string($input['secret_key']) ? trim($input['secret_key']) : '';
    if ('' === $secret) {
        $secret = $old['secret_key'];
    }
    if (($site !== '' && !preg_match('/^[A-Za-z0-9_-]{1,200}$/D', $site)) ||
        ($secret !== '' && !preg_match('/^[A-Za-z0-9_-]{1,200}$/D', $secret)) ||
        ($enabled && ('' === $site || '' === $secret))) {
        add_settings_error(AR_REG_OPTION, 'ar_invalid_keys', __('Supply both valid Turnstile keys before enabling protection. Previous settings retained.', 'author-reader'));
        return $old;
    }
    return ['enabled' => $enabled, 'site_key' => $site, 'secret_key' => $secret];
}

add_action('admin_init', function () {
    register_setting('ar_registration_settings', AR_REG_OPTION, [
        'type' => 'array',
        'sanitize_callback' => 'ar_reg_sanitize_settings',
        'show_in_rest' => false,
    ]);
});
add_action('admin_menu', function () {
    add_options_page(
        __('Reader registration', 'author-reader'),
        __('Reader registration', 'author-reader'),
        'manage_options',
        'ar-registration',
        'ar_reg_settings_page'
    );
});

function ar_reg_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = ar_reg_settings();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Reader registration security', 'author-reader'); ?></h1>
        <p><?php esc_html_e('Email activation, rate limiting, and hourly cleanup of new unverified accounts older than 48 hours are active. Existing accounts are not modified.', 'author-reader'); ?></p>
        <?php if ('subscriber' !== get_option('default_role')) : ?>
            <div class="notice notice-error"><p><?php esc_html_e('Public registration is blocked until Settings → General → New User Default Role is Subscriber.', 'author-reader'); ?></p></div>
        <?php endif; ?>
        <?php settings_errors(AR_REG_OPTION); ?>
        <form action="options.php" method="post">
            <?php settings_fields('ar_registration_settings'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Cloudflare Turnstile', 'author-reader'); ?></th>
                    <td>
                        <label><input type="checkbox" name="<?php echo esc_attr(AR_REG_OPTION); ?>[enabled]" value="1" <?php checked($settings['enabled']); ?>>
                        <?php esc_html_e('Require bot verification for public registrations', 'author-reader'); ?></label>
                        <p class="description"><?php esc_html_e('Create a Managed widget in Cloudflare and add your WordPress site hostname. Once enabled, registrations fail if the verification service cannot validate the request. Login is unaffected.', 'author-reader'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ar-reg-site-key"><?php esc_html_e('Site key', 'author-reader'); ?></label></th>
                    <td><input class="regular-text" type="text" id="ar-reg-site-key" name="<?php echo esc_attr(AR_REG_OPTION); ?>[site_key]" value="<?php echo esc_attr($settings['site_key']); ?>" autocomplete="off"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="ar-reg-secret-key"><?php esc_html_e('Secret key', 'author-reader'); ?></label></th>
                    <td>
                        <input class="regular-text" type="password" id="ar-reg-secret-key" name="<?php echo esc_attr(AR_REG_OPTION); ?>[secret_key]" value="" autocomplete="new-password">
                        <p class="description"><?php echo $settings['secret_key'] ? esc_html__('A secret is stored. Leave blank to retain it.', 'author-reader') : esc_html__('Paste the secret from the Cloudflare dashboard. It is never shown on the public form.', 'author-reader'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

add_action('admin_notices', function () {
    if (!current_user_can('manage_options') || !get_option('users_can_register') || ar_reg_turnstile_enabled()) {
        return;
    }
    printf('<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
        esc_html__('Author Reader: email activation and rate limiting are on, but Turnstile is not yet enabled.', 'author-reader'),
        esc_url(admin_url('options-general.php?page=ar-registration')),
        esc_html__('Configure registration security', 'author-reader')
    );
});

add_action('admin_init', function () {
    if (function_exists('wp_add_privacy_policy_content')) {
        wp_add_privacy_policy_content(
            __('Author Reader registration security', 'author-reader'),
            wp_kses_post(__('New readers must complete email-based password setup. Unactivated accounts are eligible for removal after 48 hours. Registration rate limiting retains a short-lived keyed hash of the network peer IP address; the raw address is not stored by this feature. If enabled, Cloudflare Turnstile processes registration security signals under Cloudflare’s privacy terms.', 'author-reader'))
        );
    }
});
