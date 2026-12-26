<?php
/** Login and comment verification are independently configured, scoped and consumed. */
defined( 'ABSPATH' ) || exit;

function snowlight_login_site_key() {
    return snowlight_turnstile_key_shape( get_theme_mod( 'snowlight_login_site_key', '' ) );
}

function snowlight_login_secret() {
    $plain = snowlight_ai_decrypt_secret( get_option( 'snowlight_login_secret', '' ) );
    return str_starts_with( $plain, 'login:' ) ? snowlight_turnstile_key_shape( substr( $plain, 6 ) ) : '';
}

function snowlight_login_captcha_save( $changes ) {
    snowlight_backup_require( snowlight_backup_access() );
    $mode = $changes['snowlight_login_captcha_mode'] ?? null;
    snowlight_backup_require( is_string( $mode ) && $mode === snowlight_captcha_mode_sanitize( $mode ) );
    $name = 'theme_mods_' . get_stylesheet();
    $mods = get_option( $name, array() );
    $mods['snowlight_login_captcha_mode'] = $mode;
    $plan = array();
    if ( 'turnstile' === $mode ) {
        $site = $changes['snowlight_login_site_key'] ?? '';
        $secret = wp_unslash( $_POST['sl_login_secret'] ?? '' );
        snowlight_backup_require( $site && is_string( $secret ) );
        if ( '' === $secret ) {
            snowlight_backup_require( snowlight_login_site_key() === $site && snowlight_login_secret() );
        } else {
            snowlight_backup_require( snowlight_turnstile_key_shape( $secret ) && $secret !== $site );
            $cipher = snowlight_ai_encrypt_secret( 'login:' . $secret );
            snowlight_backup_require( $cipher && hash_equals( 'login:' . $secret, snowlight_ai_decrypt_secret( $cipher ) ) );
            $plan['snowlight_login_secret'] = $cipher;
        }
        $mods['snowlight_login_site_key'] = $site;
    }
    snowlight_backup_write( $plan + array( $name => $mods ) );
}

function snowlight_login_secret_field() {
    $saved = (bool) snowlight_login_secret();
    ?>
    <div class="sl-admin-field" data-sl-setting="snowlight_login_secret">
        <div class="sl-admin-field-copy"><label for="sl-login-secret"><?php esc_html_e( 'Turnstile 私钥', 'snowlight' ); ?></label>
        <p id="sl-login-secret-hint"><?php echo $saved ? esc_html__( '已加密保存。留空保留当前私钥。', 'snowlight' ) : esc_html__( '请输入私钥。保存时只检查格式，不连接外部服务。', 'snowlight' ); ?></p></div>
        <div class="sl-admin-field-input"><input type="password" id="sl-login-secret" aria-describedby="sl-login-secret-hint" name="sl_login_secret"
            autocomplete="new-password" spellcheck="false" maxlength="128" value="" placeholder="<?php echo $saved ? '••••••••' : ''; ?>"></div>
    </div>
    <?php
}

/** Only guard the native login action. Do not take over lost-password, SSO or API authentication. */
function snowlight_login_gate() {
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'off' === snowlight_login_captcha_mode() ) return;
    try {
        $result = snowlight_login_captcha_verify();
    } catch ( Throwable $e ) {
        $result = false;
    }
    if ( true === $result ) return;
    if ( ! is_wp_error( $result ) ) $result = new WP_Error( 'login_check', __( '登录验证未通过，请重试。', 'snowlight' ) );

    // Do not allow a valid assertion that accompanied a failed check to be re-used.
    if ( isset( $_POST['sl_pk_assertion'] ) ) {
        try {
            $data = json_decode( snowlight_pk_input( 'sl_pk_assertion', 32768 ), true, 8, JSON_THROW_ON_ERROR );
            snowlight_pk_consume( $data['ticket'] ?? '', 'login' );
        } catch ( Throwable $e ) {
            // The login is already denied.
        }
        unset( $_POST['sl_pk_assertion'] );
    }
    $_POST['pwd'] = '';
    add_action( 'wp_authenticate', static function ( &$name, &$password ) { $password = ''; }, PHP_INT_MAX, 2 );
    add_filter( 'authenticate', static fn() => $result, PHP_INT_MAX );
    add_filter( 'send_auth_cookies', '__return_false', PHP_INT_MAX );
}
add_action( 'login_form_login', 'snowlight_login_gate', 1 );
