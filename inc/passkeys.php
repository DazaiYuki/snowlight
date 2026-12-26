<?php
/** Optional passkeys for native WordPress login and the owner's own profile. */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/passkey-wordfence.php';

function snowlight_pk_origin( $url ) {
    $u = wp_parse_url( $url );
    if ( 'https' !== ( $u['scheme'] ?? '' ) || empty( $u['host'] ) || isset( $u['user'] ) || isset( $u['pass'] ) ) return '';
    $host = strtolower( $u['host'] );
    if ( ! str_contains( $host, '.' ) || ! filter_var( $host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME )
        || ! preg_match( '/\.[a-z][a-z0-9-]+$/D', $host ) ) return '';
    return 'https://' . $host . ( 443 !== ( $u['port'] ?? 443 ) ? ':' . $u['port'] : '' );
}

/** Never derive an RP from a client-provided request header. */
function snowlight_pk_site() {
    if ( is_multisite() || ! is_ssl() ) return '';
    $origin = snowlight_pk_origin( get_option( 'siteurl' ) );
    if ( ! $origin || $origin !== 'https://' . strtolower( $_SERVER['HTTP_HOST'] ?? '' ) ) return '';
    foreach ( array( get_option( 'home' ), home_url(), site_url(), wp_login_url(), admin_url( 'admin-ajax.php' ), site_url( 'wp-login.php', 'login_post' ) ) as $url ) {
        if ( snowlight_pk_origin( $url ) !== $origin ) return '';
    }
    return $origin;
}

/** Show only the plugin slug, never a server path, object, username or callback arguments. */
function snowlight_pk_source( $file ) {
    if ( ! is_string( $file ) || '' === $file ) return '';
    $file = wp_normalize_path( $file );
    foreach ( array( WPMU_PLUGIN_DIR, WP_PLUGIN_DIR ) as $root ) {
        $prefix = trailingslashit( wp_normalize_path( $root ) );
        if ( str_starts_with( $file, $prefix ) ) {
            $slug = explode( '/', substr( $file, strlen( $prefix ) ) )[0];
            return preg_match( '/^[a-zA-Z0-9_.-]{1,90}$/D', $slug ) ? $slug : '';
        }
    }
    return '';
}

/** Unknown authentication callbacks may implement a password-dependent policy. Fail closed. */
function snowlight_pk_policy_hook( $wordfence = false ) {
    $pending = $wordfence ? snowlight_pk_wf_hooks() : array();
    global $wp_filter;
    $core = array(
        'authenticate' => array( 'wp_authenticate_username_password', 'wp_authenticate_email_password',
            'wp_authenticate_application_password', 'wp_authenticate_spam_check', 'wp_authenticate_cookie' ),
        'wp_authenticate' => array(),
        'wp_authenticate_user' => array(),
        'check_password' => array(),
        'login_form_login' => array( 'snowlight_login_gate' ),
    );
    foreach ( $core as $hook => $allowed ) {
        if ( ! isset( $wp_filter[ $hook ] ) ) continue;
        if ( ! $wp_filter[ $hook ] instanceof WP_Hook ) return $hook;
        foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
            foreach ( $callbacks as $entry ) {
                $callback = $entry['function'] ?? null;
                if ( in_array( $callback, $allowed, true ) ) continue;
                try {
                    if ( snowlight_pk_wf_match( $pending, $callback, $hook, $priority, $entry['accepted_args'] ?? null ) ) continue;
                    $file = ( new ReflectionFunction( Closure::fromCallable( $callback ) ) )->getFileName();
                } catch ( Throwable $error ) {
                    return $hook;
                }
                // SnowLight registers the assertion and final veto only on an explicit login POST.
                if ( $callback instanceof Closure && __FILE__ === $file ) continue;
                $slug = snowlight_pk_source( $file );
                return $slug ? $hook . ' (' . $slug . ')' : $hook;
            }
        }
    }
    return $pending ? 'wordfence-policy' : '';
}

/** Resolve current evidence on every check, including both ends of a ceremony. */
function snowlight_pk_conflict_reason() {
    if ( apply_filters( 'snowlight_passkey_conflict', false ) ) return 'snowlight_passkey_conflict';
    if ( false === has_filter( 'authenticate', 'wp_authenticate_username_password' )
        || false === has_filter( 'authenticate', 'wp_authenticate_email_password' ) ) return 'authenticate';
    foreach ( array( 'wp_authenticate', 'wp_check_password', 'wp_set_auth_cookie' ) as $name ) {
        if ( ! function_exists( $name ) || ! class_exists( 'ReflectionFunction' )
            || ( new ReflectionFunction( $name ) )->getFileName() !== realpath( ABSPATH . WPINC . '/pluggable.php' ) ) return $name;
    }
    $active = wp_get_active_and_valid_plugins();
    $wordfence = in_array( WP_PLUGIN_DIR . '/wordfence/wordfence.php', $active, true );
    if ( $wordfence || defined( 'WORDFENCE_VERSION' ) ) {
        if ( ! $wordfence ) return 'wordfence-policy';
        try {
            $policy = snowlight_pk_wf_policy();
            if ( $policy ) return $policy;
        } catch ( Throwable $error ) {
            return 'wordfence-policy';
        }
    }
    $hook = snowlight_pk_policy_hook( $wordfence );
    if ( $hook ) return $hook;

    // Dedicated authentication providers can install their filters only on a particular route.
    // Inspect valid plugin entry points, never database remnants, product copy or descriptions.
    $files = array_merge( $active, wp_get_mu_plugins() );
    foreach ( $files as $file ) {
        if ( ! is_readable( $file ) ) return snowlight_pk_source( $file ) ?: 'plugin_loaded';
        if ( $wordfence && WP_PLUGIN_DIR . '/wordfence/wordfence.php' === $file ) continue;
        $path = strtolower( plugin_basename( $file ) );
        $slug = explode( '/', $path )[0];
        if ( in_array( $slug, array( 'wordfence', 'wordfence-login-security', 'wp-cerber', 'wp-simple-firewall',
            'better-wp-security', 'better-wp-security-pro', 'solid-security', 'ithemes-security-pro',
            'all-in-one-wp-security-and-firewall', 'jetpack-sso', 'shield-security', 'duo-wordpress',
            'google-authenticator', 'wp-2fa', 'two-factor', 'webauthn', 'wp-webauthn', 'wp-passkeys',
            'passwordless-login', 'miniorange-2-factor-authentication' ), true )
            || preg_match( '~(?:^|[-_/.])(?:webauthn|web-authn|pass[-_]?keys?|fido2?|two[-_]?(?:factor|step)|2fa|mfa|sso|saml|openid[-_]connect|multi[-_]factor|single[-_]sign[-_]on|passwordless|(?:otp|social|magic|oauth2?|duo)[-_]login|login[-_]security|authenticator|wordfence)(?:$|[-_/.])~D', $path ) ) {
            return snowlight_pk_source( $file ) ?: 'plugin_loaded';
        }
    }
    return '';
}

function snowlight_pk_conflict() {
    return '' !== snowlight_pk_conflict_reason();
}

function snowlight_pk_unavailable() {
    if ( ! snowlight_pk_site() ) return __( '通行密钥需要 HTTPS 单站点，首页、登录页与后台必须使用同一域名和端口。', 'snowlight' );
    $reason = snowlight_pk_conflict_reason();
    if ( $reason ) {
        if ( 'wordfence-passkeys' === $reason ) return __( 'Wordfence 已启用通行密钥。请在 Wordfence 中管理，主题不会重复接管登录。', 'snowlight' );
        if ( 'wordfence-preflight' === $reason ) return __( 'Wordfence 已接管登录表单的密码预检。请使用密码和 Wordfence 验证，主题通行密钥已暂停。', 'snowlight' );
        if ( 'wordfence-captcha' === $reason ) return __( '请使用密码登录并完成 Wordfence 的验证码。主题通行密钥已暂停。', 'snowlight' );
        if ( in_array( $reason, array( 'wordfence-version', 'wordfence-policy' ), true ) ) return __( '无法确认 Wordfence 的版本或登录策略。主题通行密钥已暂停，请继续使用原有登录方式。', 'snowlight' );
        /* translators: %s: plugin slug or WordPress authentication hook. */
        return sprintf( __( '为避免登录冲突，主题通行密钥已暂停。请检查 %s 的登录策略。若已由插件管理登录，请继续使用该插件。', 'snowlight' ), $reason );
    }
    try {
        if ( function_exists( 'dbDelta' ) || is_readable( ABSPATH . 'wp-admin/includes/upgrade.php' ) ) {
            if ( ! is_readable( __DIR__ . '/passkey-protocol.php' ) ) throw new RuntimeException();
            require_once __DIR__ . '/passkey-protocol.php';
            if ( snowlight_pk_library_ready() ) return '';
        }
    } catch ( Throwable $e ) {
        // Keep the original login process available if the dependency is missing.
    }
    return __( '服务器缺少通行密钥所需的组件。请检查主题文件与 PHP 扩展。', 'snowlight' );
}

function snowlight_passkeys_enabled() {
    return (bool) get_theme_mod( 'snowlight_passkeys', false ) && '' === snowlight_pk_unavailable();
}

function snowlight_pk_error() {
    return __( '无法验证通行密钥。请重试，或使用密码登录。', 'snowlight' );
}

function snowlight_pk_require( $condition ) {
    if ( ! $condition ) throw new RuntimeException( 'passkey_denied' );
}

function snowlight_pk_input( $field, $limit = 256 ) {
    $raw = $_POST[ $field ] ?? null;
    snowlight_pk_require( is_string( $raw ) && strlen( $raw ) <= 2 * $limit );
    $value = wp_unslash( $raw );
    snowlight_pk_require( '' !== $value && strlen( $value ) <= $limit );
    return $value;
}

/** Verify the request before touching a ticket. Each action also checks the live policy below. */
function snowlight_pk_request_origin() {
    snowlight_pk_require( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' )
        && 'same-origin' === ( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin' ) );
    $origin = snowlight_pk_site();
    snowlight_pk_require( $origin && ( $_SERVER['HTTP_ORIGIN'] ?? '' ) === $origin );
    return array( $origin, wp_parse_url( $origin, PHP_URL_HOST ) );
}

function snowlight_pk_random() {
    return rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' );
}

function snowlight_pk_limit( $bucket, $limit, $seconds ) {
    $key = 'sl_pk_rate_' . wp_hash( $bucket . ':' . intdiv( time(), $seconds ) );
    $n = (int) get_transient( $key );
    snowlight_pk_require( $n < $limit );
    set_transient( $key, $n + 1, $seconds );
}

/** Bind the ceremony to this browser, site, user/session when logged in, and operation. */
function snowlight_pk_ticket( $op, $data, $user = null ) {
    $ticket = snowlight_pk_random();
    $cookie = '__Host-slpk';
    $secret = $_COOKIE[ $cookie ] ?? '';
    if ( ! is_string( $secret ) || ! preg_match( '/^[a-zA-Z0-9_-]{43}$/D', $secret ) ) $secret = snowlight_pk_random();
    snowlight_pk_require( setcookie( $cookie, $secret, array(
        'expires' => time() + 300, 'secure' => true, 'httponly' => true, 'path' => '/', 'samesite' => 'Strict',
    ) ) );
    $data += array(
        'op' => $op, 'expires' => time() + 120, 'origin' => snowlight_pk_site(),
        'browser' => wp_hash( $secret ), 'actor' => $user ? $user->ID : 0,
        'session' => $user ? wp_hash( wp_get_session_token() . $user->user_pass ) : '',
    );
    snowlight_pk_require( set_transient( 'sl_pk_' . $ticket, $data, 120 ) );
    return $ticket;
}

function snowlight_pk_consume( $ticket, $op, $user = null ) {
    snowlight_pk_require( is_string( $ticket ) && preg_match( '/^[a-zA-Z0-9_-]{43}$/D', $ticket ) );
    $name = 'sl_pk_' . $ticket;
    $data = get_transient( $name );
    $cookie = $_COOKIE['__Host-slpk'] ?? '';
    snowlight_pk_require( is_array( $data ) && $data['op'] === $op && $data['expires'] > time()
        && $data['origin'] === snowlight_pk_site() && is_string( $cookie ) && hash_equals( $data['browser'], wp_hash( $cookie ) )
        && $data['actor'] === ( $user ? $user->ID : 0 )
        && ( ! $user || hash_equals( $data['session'], wp_hash( wp_get_session_token() . $user->user_pass ) ) )
        && delete_transient( $name ) );
    return $data;
}

function snowlight_pk_allowed( $user, $password ) {
    snowlight_pk_require( $user instanceof WP_User && ! $user->user_status && ! $user->spam && ! $user->deleted );
    snowlight_pk_require( snowlight_pk_wf_account( $user ) );
    $id = $user->ID;
    $checked = apply_filters( 'wp_authenticate_user', $user, $password );
    snowlight_pk_require( $checked instanceof WP_User && $checked->ID === $id && $user->ID === $id && snowlight_pk_wf_account( $checked ) );
}

function snowlight_pk_label() {
    $label = sanitize_text_field( snowlight_pk_input( 'label', 192 ) );
    snowlight_pk_require( preg_match( '/^.{1,48}$/uD', $label ) );
    return $label;
}

function snowlight_pk_login_name( $value ) {
    $name = trim( sanitize_user( $value ) );
    snowlight_pk_require( '' !== $name && strlen( $name ) <= 254 );
    return $name;
}

require_once __DIR__ . '/passkey-store.php';

function snowlight_pk_dispatch() {
    list( $origin, $rp ) = snowlight_pk_request_origin();
    $op = snowlight_pk_input( 'op', 24 );
    if ( 'register_finish' !== $op ) snowlight_pk_require( snowlight_passkeys_enabled() );
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ( 'login_begin' === $op ) {
        snowlight_pk_require( ! is_user_logged_in() );
        snowlight_pk_limit( 'begin:' . $ip, 40, 60 );
        // No account lookup, user IDs or credential hints in the public options.
        $identify = (bool) get_theme_mod( 'snowlight_passkey_username', true );
        $name = $identify ? snowlight_pk_login_name( snowlight_pk_input( 'username' ) ) : '';
        snowlight_pk_require( $identify || '' === ( $_POST['username'] ?? '' ) );
        $challenge = snowlight_pk_random();
        return array(
            'ticket' => snowlight_pk_ticket( 'login', array( 'identity' => $identify ? wp_hash( $name ) : null, 'challenge' => $challenge ) ),
            'publicKey' => snowlight_pk_get_options( $rp, $challenge ),
        );
    }

    $user = wp_get_current_user();
    snowlight_pk_require( $user->ID && current_user_can( 'edit_user', $user->ID )
        && wp_verify_nonce( snowlight_pk_input( '_ajax_nonce' ), 'snowlight_passkey' )
        && in_array( $op, array( 'register_begin', 'register_finish', 'rename', 'delete' ), true ) );
    if ( 'register_finish' === $op ) {
        $data = snowlight_pk_consume( snowlight_pk_input( 'ticket', 43 ), 'register', $user );
        snowlight_pk_require( snowlight_passkeys_enabled() );
        $credential = json_decode( snowlight_pk_input( 'credential', 32768 ), true, 8, JSON_THROW_ON_ERROR );
        snowlight_pk_allowed( $user, '' );
        $record = snowlight_pk_verify_create( $rp, $origin, $data['challenge'], $credential );
        snowlight_pk_store( $user->ID, $rp, $data, $record );
    } else {
        snowlight_pk_limit( 'profile:' . $user->ID, 12, 300 );
        snowlight_pk_limit( 'profile-ip:' . $ip, 36, 300 );
        $password = snowlight_pk_input( 'password', 4096 );
        snowlight_pk_allowed( $user, $password );
        snowlight_pk_require( wp_check_password( $password, $user->user_pass, $user->ID ) );
        unset( $password );
        if ( 'register_begin' === $op ) {
            $label = snowlight_pk_label();
            snowlight_pk_prepare_store();
            $rows = snowlight_pk_records( $user->ID, $rp );
            snowlight_pk_require( count( $rows ) < 12 );
            $handle = $rows[0]['handle'] ?? snowlight_pk_random();
            $challenge = snowlight_pk_random();
            $options = snowlight_pk_create_options(
                $rp, get_bloginfo( 'name' ) ?: $rp, $user->user_login, $user->display_name ?: $user->user_login,
                $handle, $challenge, array_column( $rows, 'credential' )
            );
            return array(
                'ticket' => snowlight_pk_ticket( 'register', compact( 'handle', 'challenge', 'label' ), $user ),
                'publicKey' => $options,
            );
        }
        snowlight_pk_manage( $user->ID, $rp, $op );
    }
    return array( 'keys' => snowlight_passkey_list( $user->ID ) );
}

function snowlight_pk_ajax() {
    nocache_headers();
    try {
        $result = snowlight_pk_dispatch();
    } catch ( Throwable $e ) {
        wp_send_json_error( array( 'message' => __( '操作未完成，请重试。', 'snowlight' ) ), 403 );
    }
    wp_send_json_success( $result );
}
add_action( 'wp_ajax_snowlight_passkey', 'snowlight_pk_ajax' );
add_action( 'wp_ajax_nopriv_snowlight_passkey', 'snowlight_pk_ajax' );

/** Only participate in an explicit passkey POST to Core's login route. */
add_action( 'login_form_login', static function () {
    if ( ! isset( $_POST['sl_pk_assertion'] ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) return;
    $candidate = null;
    $verified = 0;
    $used = false;
    // Resolve a discoverable key before authentication filters run so account-based
    // login restrictions see the canonical WordPress login, even without a typed name.
    add_action( 'wp_authenticate', static function ( &$username, &$password ) use ( &$candidate, &$used ) {
        $candidate = null;
        try {
            snowlight_pk_require( ! $used && '' === $password && ! is_user_logged_in() );
            $used = true;
            list( $origin, $rp ) = snowlight_pk_request_origin();
            snowlight_pk_limit( 'finish:' . ( $_SERVER['REMOTE_ADDR'] ?? '' ), 40, 60 );
            $assertion = json_decode( snowlight_pk_input( 'sl_pk_assertion', 32768 ), true, 8, JSON_THROW_ON_ERROR );
            // A same-origin attempt consumes its browser-bound ticket even when policy changed mid-login.
            $data = snowlight_pk_consume( $assertion['ticket'] ?? '', 'login' );
            snowlight_pk_require( snowlight_passkeys_enabled() );
            $identify = (bool) get_theme_mod( 'snowlight_passkey_username', true );
            snowlight_pk_require( $identify === isset( $data['identity'] ) );
            if ( $identify ) {
                $name = snowlight_pk_login_name( $username );
                snowlight_pk_require( hash_equals( $data['identity'], wp_hash( $name ) ) );
            } else {
                snowlight_pk_require( '' === $username && '' === ( $_POST['log'] ?? '' ) );
            }
            // Verify the presented credential before any lookup by typed name. Unknown names
            // and unregistered accounts follow the same path even on an invalid assertion.
            $owner = snowlight_pk_check_record( $rp, $origin, $data['challenge'], $assertion['credential'] ?? null );
            if ( $identify ) {
                $user = get_user_by( 'login', $name );
                if ( ! $user && is_email( $name ) ) $user = get_user_by( 'email', $name );
            } else {
                // The verified record and matching user handle determine the owner.
                $user = get_user_by( 'id', $owner );
            }
            snowlight_pk_require( $user instanceof WP_User && $user->ID === $owner );
            $candidate = $user;
            $username = $user->user_login;
        } catch ( Throwable $e ) {
            $password = '';
        }
    }, PHP_INT_MIN, 2 );
    add_filter( 'authenticate', static function ( $result, $username, $password ) use ( &$verified, &$candidate ) {
        $verified = 0;
        $user = $candidate;
        $candidate = null;
        try {
            snowlight_pk_require( null === $result && '' === $password && $user instanceof WP_User
                && $username === sanitize_user( $user->user_login ) );
            snowlight_pk_allowed( $user, '' );
            $verified = $user->ID;
            return $user;
        } catch ( Throwable $e ) {
            return new WP_Error( 'snowlight_passkey_denied', snowlight_pk_error() );
        }
    }, 19, 3 );
    // Respect every downstream veto. Core owns signon, cookies, remember-me, redirects and audit hooks.
    add_filter( 'authenticate', static function ( $result ) use ( &$verified ) {
        if ( $verified && $result instanceof WP_User && $verified === $result->ID && snowlight_passkeys_enabled()
            && snowlight_pk_wf_account( $result ) ) return $result;
        return new WP_Error( 'snowlight_passkey_denied', snowlight_pk_error() );
    }, PHP_INT_MAX );
} );
