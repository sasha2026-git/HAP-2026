<?php
/**
 * Invite & Earn MVP — plugin-independent landing route + My Account card.
 *
 * Scope of this file:
 *  - /invite/<code>/ and /en/invite/<code>/ landing route
 *  - cookie attribution for a later coupon/reward plugin
 *  - deterministic per-user invite code fallback
 *  - My Account endpoint "invites" (My Invites & Rewards / 我的邀请&优惠)
 *
 * This file intentionally does not create coupons, commissions, balances or
 * payouts. Those remain owned by Coupon Affiliates Pro / Simple Store Credit.
 *
 * @package HireAIPeople
 * @version 1.0.0
 */

defined('ABSPATH') || exit;

define('HIREAI_INVITE_VERSION', '1.0.0');

/**
 * Resolve a language slug for this feature without trusting user input.
 */
function hireai_invite_lang($lang = null) {
    if (in_array($lang, ['zh', 'en'], true)) {
        return $lang;
    }
    return function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh';
}

/**
 * Does the site currently use the English branch?
 */
function hireai_invite_is_en($lang = null) {
    return hireai_invite_lang($lang) === 'en';
}

/**
 * Cookie name consumed by the future coupon/reward plugin.
 */
function hireai_invite_cookie_name() {
    return 'hireai_invite_code';
}

/**
 * Normalise a code: trim, unslash, sanitise and uppercase.
 */
function hireai_invite_normalize_code($code) {
    if (!is_string($code)) {
        return '';
    }

    $code = trim(wp_unslash($code));
    if (function_exists('sanitize_text_field')) {
        $code = sanitize_text_field($code);
    }

    return strtoupper($code);
}

/**
 * Route-safe code format: 3–32 characters, letters/digits/_/- only.
 *
 * This is deliberately separate from "the code exists in the plugin". The
 * landing page cannot know pending plugin-side codes, so a format-valid code
 * is accepted by default. A plugin can reject unknown codes with the
 * `hireai_invite_code_is_valid` filter once it owns the registry.
 */
function hireai_invite_code_is_well_formed($code) {
    $code = hireai_invite_normalize_code($code);
    if ($code === '' || strlen($code) < 3 || strlen($code) > 32) {
        return false;
    }

    return (bool) preg_match('/^[A-Z0-9_-]+$/', $code);
}

/**
 * Validity gate used by the landing route.
 */
function hireai_invite_code_is_valid($code) {
    $code = hireai_invite_normalize_code($code);

    return (bool) apply_filters(
        'hireai_invite_code_is_valid',
        hireai_invite_code_is_well_formed($code),
        $code
    );
}

/**
 * Base-36 representation using an explicit alphabet, avoiding float-based
 * base_convert() behaviour on large values.
 */
function hireai_invite_base36($number) {
    $number = absint($number);
    if ($number <= 0) {
        return '';
    }

    $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $out = '';
    while ($number > 0) {
        $out = $alphabet[$number % 36] . $out;
        $number = intdiv($number, 36);
    }

    return $out;
}

/**
 * Deterministic check character for a generated invite code.
 */
function hireai_invite_check_char($payload) {
    $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $hash = 0;
    $length = strlen($payload);

    for ($i = 0; $i < $length; $i++) {
        $hash = (($hash * 33) + ord($payload[$i])) % 1296;
    }

    return $alphabet[$hash % 36];
}

/**
 * Stable fallback code: VIP + base36(user_id) + check character.
 *
 * Example: user 12345 -> VIP9IX<check>. The same user always receives the
 * same code, so copying the database or revisiting the page is safe.
 */
function hireai_invite_deterministic_code($user_id) {
    $user_id = absint($user_id);
    $body = hireai_invite_base36($user_id);
    if ($body === '') {
        return '';
    }

    $payload = 'HIREAI|' . $user_id . '|' . $body;

    return 'VIP' . $body . hireai_invite_check_char($payload);
}

/**
 * Read the current user's affiliate coupon from Coupon Affiliates.
 *
 * Probe, in order:
 *  1. `wcusage_get_users_coupons_ids()` — public function in
 *     inc/functions/functions-user-coupons.php, returns coupon post IDs.
 *  2. `WCUSAGE_VERSION` / `Woo_Coupon_Affiliates` plus the plugin's coupon/user
 *     mapping meta `wcu_select_coupon_user` on the `shop_coupon` post type.
 *  3. `hireai_invite_plugin_coupon_code` filter for a future Pro/custom mapper.
 *
 * Coupon post_title is the affiliate code. Only route-safe codes are returned;
 * a plugin code containing spaces or punctuation falls back to the stable
 * local code so the /invite/<code>/ route stays valid.
 */
function hireai_invite_plugin_coupon_code($user_id) {
    $user_id = absint($user_id);
    if (!$user_id) {
        return '';
    }

    $code = '';

    if (function_exists('wcusage_get_users_coupons_ids')) {
        $coupon_ids = wcusage_get_users_coupons_ids($user_id);
        if (is_array($coupon_ids)) {
            foreach ($coupon_ids as $coupon_id) {
                $candidate = get_post_field('post_title', absint($coupon_id));
                $candidate = hireai_invite_normalize_code($candidate);
                if (hireai_invite_code_is_well_formed($candidate)) {
                    $code = $candidate;
                    break;
                }
            }
        }
    } elseif (defined('WCUSAGE_VERSION') || class_exists('Woo_Coupon_Affiliates')) {
        $coupons = get_posts([
            'post_type'              => 'shop_coupon',
            'post_status'            => 'any',
            'numberposts'            => 1,
            'fields'                 => 'ids',
            'meta_key'               => 'wcu_select_coupon_user',
            'meta_value'             => $user_id,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);

        if (!empty($coupons[0])) {
            $candidate = get_post_field('post_title', absint($coupons[0]));
            $candidate = hireai_invite_normalize_code($candidate);
            if (hireai_invite_code_is_well_formed($candidate)) {
                $code = $candidate;
            }
        }
    }

    return (string) apply_filters('hireai_invite_plugin_coupon_code', $code, $user_id);
}

/**
 * Canonical invite code for a user.
 *
 * Plugin coupon wins when available. Otherwise the stable local code is used.
 * Either way the final value is stored in `_hireai_invite_code` as the mapping
 * for later plugin integration; no balance or ledger is created here.
 */
function hireai_invite_user_code($user_id = 0) {
    $user_id = $user_id ? absint($user_id) : get_current_user_id();
    if (!$user_id) {
        return '';
    }

    $stored = hireai_invite_normalize_code((string) get_user_meta($user_id, '_hireai_invite_code', true));
    $plugin = hireai_invite_plugin_coupon_code($user_id);

    if ($plugin !== '' && hireai_invite_code_is_well_formed($plugin)) {
        if ($stored !== $plugin) {
            update_user_meta($user_id, '_hireai_invite_code', $plugin);
        }
        return $plugin;
    }

    if (hireai_invite_code_is_well_formed($stored)) {
        return $stored;
    }

    $generated = hireai_invite_deterministic_code($user_id);
    if ($generated !== '') {
        update_user_meta($user_id, '_hireai_invite_code', $generated);
    }

    return $generated;
}

/**
 * Public invite URL. Chinese uses /invite/<code>/, English uses
 * /en/invite/<code>/, matching the routes registered below.
 */
function hireai_invite_public_url($code, $lang = null) {
    $code = hireai_invite_normalize_code($code);
    if (!hireai_invite_code_is_well_formed($code)) {
        return '';
    }

    $lang = hireai_invite_lang($lang);
    $prefix = $lang === 'en' ? '/en/invite/' : '/invite/';
    $url = untrailingslashit(hireai_site_root_url()) . $prefix . rawurlencode($code) . '/';

    return (string) apply_filters('hireai_invite_public_url', $url, $code, $lang);
}

/**
 * Where a valid invite should send the visitor.
 *
 * Priority:
 *  1. ACF option `invite_signup_url` (site settings → 邀约礼遇).
 *  2. WooCommerce My Account when registration is enabled.
 *  3. Home with ?invite=<code> so attribution can still be recovered.
 */
function hireai_invite_signup_url($code = '', $lang = null) {
    $lang = hireai_invite_lang($lang);
    $code = hireai_invite_normalize_code($code);
    $url = '';

    $custom = function_exists('get_field') ? get_field('invite_signup_url', 'option') : '';
    if (is_array($custom)) {
        $custom = isset($custom['url']) ? $custom['url'] : '';
    }
    $custom = is_string($custom) ? trim($custom) : '';

    if ($custom !== '') {
        $url = function_exists('hireai_localized_url')
            ? hireai_localized_url($custom, $lang)
            : $custom;
    }

    if ($url === '' && 'yes' === get_option('woocommerce_enable_myaccount_registration')) {
        if (function_exists('hireai_account_page_url')) {
            $url = hireai_account_page_url($lang);
        } elseif (function_exists('wc_get_page_permalink')) {
            $url = wc_get_page_permalink('myaccount');
        }
    }

    if ($url === '') {
        $home = function_exists('hireai_language_home_url')
            ? hireai_language_home_url($lang)
            : home_url('/');
        $url = $code !== '' ? add_query_arg(['invite' => $code], $home) : $home;
    }

    return (string) apply_filters('hireai_invite_signup_url', $url, $code, $lang);
}

/**
 * Persist the 30-day attribution cookie. Invalid/rate-limited requests never
 * reach this function.
 */
function hireai_invite_set_cookie($code) {
    $code = hireai_invite_normalize_code($code);
    if (!hireai_invite_code_is_well_formed($code) || headers_sent()) {
        return false;
    }

    $options = [
        'expires'  => time() + (30 * DAY_IN_SECONDS),
        'path'     => '/',
        'secure'   => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];

    $domain = defined('COOKIE_DOMAIN') && COOKIE_DOMAIN ? COOKIE_DOMAIN : '';
    if ($domain !== '') {
        $options['domain'] = $domain;
    }

    $set = setcookie(hireai_invite_cookie_name(), $code, $options);

    if ($set) {
        $_COOKIE[hireai_invite_cookie_name()] = $code;
    }

    return (bool) $set;
}

/**
 * Per-IP fixed-window limiter. Returns true when this request is over quota
 * and must not set a cookie.
 */
function hireai_invite_rate_limit_hit() {
    $ip = isset($_SERVER['REMOTE_ADDR'])
        ? trim((string) wp_unslash($_SERVER['REMOTE_ADDR']))
        : '';
    if ($ip === '') {
        return false;
    }

    $limit  = max(1, (int) apply_filters('hireai_invite_rate_limit', 30));
    $window = max(1, (int) apply_filters('hireai_invite_rate_window', MINUTE_IN_SECONDS));
    $key    = 'hireai_invite_rl_' . md5($ip);
    $count  = (int) get_transient($key);

    if ($count >= $limit) {
        return true;
    }

    set_transient($key, $count + 1, $window);

    return false;
}

/**
 * Fallback path parser used in template_redirect. It keeps the feature working
 * before a rewrite flush has run and when Polylang affects rule ordering.
 *
 * Returns null for any path that is not an invite landing request.
 */
function hireai_invite_parse_request_path() {
    $uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash((string) $_SERVER['REQUEST_URI']) : '';
    $path = (string) wp_parse_url($uri, PHP_URL_PATH);
    $path = trim($path, '/');

    $home_path = trim((string) wp_parse_url(hireai_site_root_url(), PHP_URL_PATH), '/');
    if ($home_path !== '' && strpos($path . '/', $home_path . '/') === 0) {
        $path = trim(substr($path, strlen($home_path)), '/');
    }

    $segments = $path === '' ? [] : explode('/', $path);
    $lang = '';

    if (isset($segments[0]) && in_array(strtolower((string) $segments[0]), ['zh', 'en'], true)) {
        $lang = strtolower((string) array_shift($segments));
    }

    if (empty($segments) || strtolower((string) $segments[0]) !== 'invite') {
        return null;
    }

    array_shift($segments);
    $malformed = count($segments) > 1;

    return [
        'lang'      => $lang,
        'code'      => isset($segments[0]) ? rawurldecode((string) $segments[0]) : '',
        'malformed' => $malformed,
    ];
}

/**
 * Render the friendly notice instead of a 404 or a blank page.
 */
function hireai_invite_render_notice($reason = 'invalid', $lang = null) {
    global $wp_query;

    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404 = false;
    }

    status_header($reason === 'rate_limited' ? 429 : 200);
    nocache_headers();
    if (!headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow', true);
        if ($reason === 'rate_limited') {
            header('Retry-After: 60', true);
        }
    }

    get_header();
    get_template_part('template-parts/invite-notice', null, [
        'reason' => $reason,
        'lang'   => hireai_invite_lang($lang),
    ]);
    get_footer();
    exit;
}

/**
 * Landing request handler.
 */
function hireai_invite_handle_request() {
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $is_landing = get_query_var('hireai_invite_landing');
    $code       = get_query_var('hireai_invite_code');
    $lang       = get_query_var('hireai_invite_lang');
    $malformed  = false;

    if (!$is_landing) {
        $parsed = hireai_invite_parse_request_path();
        if ($parsed === null) {
            return;
        }
        $is_landing = true;
        $code       = $parsed['code'];
        $lang       = $parsed['lang'] !== '' ? $parsed['lang'] : $lang;
        $malformed  = !empty($parsed['malformed']);
    }

    $lang = hireai_invite_lang($lang);

    if (hireai_invite_rate_limit_hit()) {
        hireai_invite_render_notice('rate_limited', $lang);
        return;
    }

    $code = hireai_invite_normalize_code($code);

    if ($malformed || !hireai_invite_code_is_valid($code)) {
        hireai_invite_render_notice('invalid', $lang);
        return;
    }

    hireai_invite_set_cookie($code);

    $target = hireai_invite_signup_url($code, $lang);
    if ($target === '' || !wp_http_validate_url($target)) {
        $target = function_exists('hireai_language_home_url')
            ? hireai_language_home_url($lang)
            : home_url('/');
    }

    nocache_headers();
    wp_redirect($target, 301);
    exit;
}
/* Priority 1 keeps this ahead of redirect_canonical(10). */
add_action('template_redirect', 'hireai_invite_handle_request', 1);

/**
 * Rewrite rules for /invite/<code>/ and /zh|en/invite/<code>/.
 */
function hireai_invite_register_rewrites() {
    add_rewrite_rule('^invite/?$', 'index.php?hireai_invite_landing=1', 'top');
    add_rewrite_rule('^invite/([^/]+)/?$', 'index.php?hireai_invite_landing=1&hireai_invite_code=$matches[1]', 'top');
    add_rewrite_rule('^(zh|en)/invite/?$', 'index.php?hireai_invite_landing=1&hireai_invite_lang=$matches[1]', 'top');
    add_rewrite_rule('^(zh|en)/invite/([^/]+)/?$', 'index.php?hireai_invite_landing=1&hireai_invite_lang=$matches[1]&hireai_invite_code=$matches[2]', 'top');
}
add_action('init', 'hireai_invite_register_rewrites', 10);

/**
 * Public query vars used by the rules above.
 */
function hireai_invite_query_vars($vars) {
    foreach (['hireai_invite_landing', 'hireai_invite_code', 'hireai_invite_lang'] as $name) {
        if (!in_array($name, $vars, true)) {
            $vars[] = $name;
        }
    }
    return $vars;
}
add_filter('query_vars', 'hireai_invite_query_vars');

/**
 * Flush once when this feature's rewrite signature changes. Never on every
 * request.
 */
function hireai_invite_maybe_flush_rewrites() {
    if (get_option('hireai_invite_rewrite_version') === HIREAI_INVITE_VERSION) {
        return;
    }

    flush_rewrite_rules(false);
    update_option('hireai_invite_rewrite_version', HIREAI_INVITE_VERSION, false);
    error_log('[hireai invite] rewrite rules flushed for ' . HIREAI_INVITE_VERSION);
}
add_action('init', 'hireai_invite_maybe_flush_rewrites', 99);

/* A theme switch invalidates this feature's flush guard too. */
add_action('after_switch_theme', static function () {
    delete_option('hireai_invite_rewrite_version');
});

/**
 * My Account endpoint: /my-account/invites/ (language is carried by the
 * existing account page URL + ?lang=en convention).
 */
function hireai_invite_register_account_endpoint() {
    add_rewrite_endpoint('invites', EP_ROOT | EP_PAGES);
}
add_action('init', 'hireai_invite_register_account_endpoint', 10);

/**
 * Insert "My Invites & Rewards" after Dashboard in the account navigation.
 */
function hireai_invite_account_menu_items($items) {
    if (!is_array($items)) {
        return $items;
    }

    $label = hireai_invite_is_en() ? 'My Invites & Rewards' : '我的邀请&优惠';
    $sorted = [];
    $inserted = false;

    foreach ($items as $key => $value) {
        $sorted[$key] = $value;
        if ('dashboard' === $key) {
            $sorted['invites'] = $label;
            $inserted = true;
        }
    }

    if (!$inserted) {
        $sorted['invites'] = $label;
    }

    return $sorted;
}
add_filter('woocommerce_account_menu_items', 'hireai_invite_account_menu_items', 20);

/**
 * Endpoint URL, preserving the current language query string.
 */
function hireai_invite_endpoint_url() {
    if (function_exists('wc_get_endpoint_url')) {
        $base = function_exists('hireai_account_page_url')
            ? hireai_account_page_url()
            : (function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : '');
        if (is_string($base) && $base !== '') {
            return wc_get_endpoint_url('invites', '', $base);
        }
    }

    return home_url('/my-account/invites/');
}

/**
 * Endpoint renderer. Logged-out visitors normally get WooCommerce's existing
 * login/registration form before endpoints run; this guard covers direct use.
 */
function hireai_invite_render_account_endpoint() {
    if (!is_user_logged_in()) {
        $is_en = hireai_invite_is_en();
        $login = function_exists('hireai_account_page_url')
            ? hireai_account_page_url()
            : home_url('/my-account/');
        echo '<p>' . esc_html($is_en
            ? 'Please log in to see your invite code and link.'
            : '请先登录，再查看您的邀请码与邀请链接。') . '</p>';
        echo '<p><a class="button" href="' . esc_url($login) . '">' . esc_html($is_en ? 'Log in / Register' : '登录 / 注册') . '</a></p>';
        return;
    }

    if (function_exists('wc_get_template')) {
        wc_get_template('myaccount/invites.php');
    }
}
add_action('woocommerce_account_invites_endpoint', 'hireai_invite_render_account_endpoint');
