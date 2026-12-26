<?php
/** Passkey controls for the native login form and the signed-in user's profile. */
defined( 'ABSPATH' ) || exit;

function snowlight_passkey_ui_assets() {
    $root = get_template_directory();
    $url  = get_template_directory_uri();
    $css  = '/assets/css/passkeys.css';
    $js   = '/assets/js/passkeys.js';
    wp_enqueue_style( 'snowlight-passkeys', $url . $css, array(), snowlight_asset_version( $root . $css ) );
    wp_enqueue_script( 'snowlight-passkeys', $url . $js, array(), snowlight_asset_version( $root . $js ), true );
}

add_action( 'login_enqueue_scripts', static function () {
    if ( 'login' === ( $GLOBALS['action'] ?? '' ) && ! is_user_logged_in() && empty( $_REQUEST['interim-login'] ) && snowlight_passkeys_enabled() ) {
        snowlight_passkey_ui_assets();
    }
} );

add_action( 'login_form', static function () {
    if ( 'login' !== ( $GLOBALS['action'] ?? '' ) || is_user_logged_in() || ! empty( $_REQUEST['interim-login'] ) || ! snowlight_passkeys_enabled() ) {
        return;
    }
    $username = (bool) get_theme_mod( 'snowlight_passkey_username', true );
    $default  = 'password' === get_theme_mod( 'snowlight_login_method', 'passkey' ) ? 'password' : 'passkey';
    // Offer the native password path after any rejected assertion, regardless of account existence.
    if ( defined( 'WORDFENCE_VERSION' ) && isset( $_POST['sl_pk_assertion'] ) ) $default = 'password';
    if ( ! $username && 'passkey' === $default ) {
        // Core schedules focus on #user_login or #user_pass even when both are hidden.
        add_filter( 'enable_login_autofocus', '__return_false' );
    }
    ?>
    <div id="sl-pk-login" class="sl-pk-login" hidden
        data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
        data-default="<?php echo esc_attr( $default ); ?>"
        data-require-username="<?php echo $username ? '1' : '0'; ?>"
        data-passkey="<?php echo esc_attr__( '使用通行密钥登录', 'snowlight' ); ?>"
        data-password="<?php echo esc_attr__( '改用密码登录', 'snowlight' ); ?>"
        data-busy="<?php echo esc_attr__( '请按照设备提示完成验证。', 'snowlight' ); ?>"
        data-error="<?php echo esc_attr__( '无法验证通行密钥。请重试，或使用密码登录。', 'snowlight' ); ?>">
        <button type="button" id="sl-pk-use" class="button button-primary button-large" aria-describedby="sl-pk-login-status">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
                <circle cx="8.5" cy="6.7" r="3.3"/><path d="M2.2 19.4c0-3.7 2.4-6.2 6.3-6.2 2.1 0 3.8.7 4.8 2M18.4 12.5v8.4l-1.8-1.8 1.8-1.8-1.8-1.8 1.8-1.8"/><circle cx="18.4" cy="9.4" r="3.1"/>
            </svg>
            <?php esc_html_e( '使用通行密钥登录', 'snowlight' ); ?>
        </button>
        <button type="button" id="sl-pk-switch"></button>
        <div id="sl-pk-login-status" role="status" aria-atomic="true"></div>
    </div>
    <?php
} );

add_action( 'admin_enqueue_scripts', static function ( $page ) {
    if ( 'profile.php' === $page && snowlight_passkeys_enabled() ) {
        snowlight_passkey_ui_assets();
    }
} );

add_action( 'show_user_profile', static function ( $user ) {
    if ( ! $user instanceof WP_User || ! $user->ID || (int) $user->ID !== get_current_user_id() || ! snowlight_passkeys_enabled() ) {
        return;
    }
    if ( ! snowlight_pk_wf_account( $user ) ) {
        echo '<h2>' . esc_html__( '通行密钥', 'snowlight' ) . '</h2><p>' . esc_html__( '此账号受 Wordfence 登录策略保护。请使用密码并按提示完成验证。', 'snowlight' ) . '</p>';
        return;
    }
    $keys = snowlight_passkey_list( $user->ID );
    ?>
    <section id="sl-pk-profile" aria-labelledby="sl-pk-title"
        data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
        data-nonce="<?php echo esc_attr( wp_create_nonce( 'snowlight_passkey' ) ); ?>"
        data-rename="<?php echo esc_attr__( '重命名', 'snowlight' ); ?>"
        data-delete="<?php echo esc_attr__( '删除', 'snowlight' ); ?>"
        data-added="<?php echo esc_attr__( '已添加通行密钥。', 'snowlight' ); ?>"
        data-renamed="<?php echo esc_attr__( '已更新通行密钥名称。', 'snowlight' ); ?>"
        data-deleted="<?php echo esc_attr__( '已删除通行密钥。', 'snowlight' ); ?>"
        data-busy="<?php echo esc_attr__( '正在处理…', 'snowlight' ); ?>"
        data-verify="<?php echo esc_attr__( '请按照设备提示完成验证。', 'snowlight' ); ?>"
        data-error="<?php echo esc_attr__( '操作未完成，请重试。', 'snowlight' ); ?>">
        <h2 id="sl-pk-title"><?php esc_html_e( '通行密钥', 'snowlight' ); ?></h2>
        <p class="description"><?php esc_html_e( '可以使用设备的面容识别、指纹或 PIN 登录。密码登录仍然可用。', 'snowlight' ); ?></p>
        <ul id="sl-pk-list" aria-labelledby="sl-pk-title">
            <?php foreach ( $keys as $key ) : ?>
                <li data-key-id="<?php echo esc_attr( $key['id'] ); ?>">
                    <div><strong><?php echo esc_html( $key['label'] ); ?></strong><span><?php echo esc_html( $key['created'] ); ?></span></div>
                </li>
            <?php endforeach; ?>
        </ul>
        <p id="sl-pk-empty" <?php echo $keys ? 'hidden' : ''; ?>><?php esc_html_e( '尚未添加通行密钥。', 'snowlight' ); ?></p>
        <button type="button" id="sl-pk-add" class="button" data-op="register" hidden><?php esc_html_e( '添加通行密钥', 'snowlight' ); ?></button>
        <p id="sl-pk-unavailable" class="description" hidden><?php esc_html_e( '请在支持通行密钥的浏览器中通过 HTTPS 添加。', 'snowlight' ); ?></p>
        <div id="sl-pk-profile-status" role="status" aria-atomic="true"></div>
        <noscript><?php esc_html_e( '请启用 JavaScript 以管理通行密钥。', 'snowlight' ); ?></noscript>
        <template id="sl-pk-prompt">
            <dialog id="sl-pk-dialog" aria-labelledby="sl-pk-heading">
                <h2 id="sl-pk-heading"></h2>
                <p id="sl-pk-warning" hidden><?php esc_html_e( '删除后，这把通行密钥将无法再用于登录本站。', 'snowlight' ); ?></p>
                <label><?php esc_html_e( '通行密钥名称', 'snowlight' ); ?>
                    <input id="sl-pk-label" type="text" required maxlength="48" autocomplete="off">
                </label>
                <label><?php esc_html_e( '当前密码', 'snowlight' ); ?>
                    <input id="sl-pk-password" type="password" required autocomplete="current-password" spellcheck="false" aria-describedby="sl-pk-hint">
                </label>
                <p id="sl-pk-hint"><?php esc_html_e( '请输入当前站点密码，仅用于确认本次操作。', 'snowlight' ); ?></p>
                <div id="sl-pk-error" role="status" aria-atomic="true"></div>
                <div class="sl-pk-actions">
                    <button type="button" id="sl-pk-cancel" class="button"><?php esc_html_e( '取消', 'snowlight' ); ?></button>
                    <button type="button" id="sl-pk-confirm" class="button button-primary"></button>
                </div>
            </dialog>
        </template>
    </section>
    <?php
}, 30 );
