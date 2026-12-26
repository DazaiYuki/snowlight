<?php
/** First-party, two-step form check. A speed bump for scripts, not proof of identity. */
defined( 'ABSPATH' ) || exit;

// The comment form normally enqueues in the footer. Style the disclosure before
// its first paint, even if a slow footer script delays the rest of the page.
function snowlight_click_style() {
    wp_enqueue_style( 'snowlight-click', get_template_directory_uri() . '/assets/css/click-check.css', array(), wp_get_theme( get_template() )->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', static function () {
    if ( is_singular() && 'click' === snowlight_comment_challenge_mode() && comments_open()
        && ! post_password_required() && ( ! get_option( 'comment_registration' ) || is_user_logged_in() ) ) {
        snowlight_click_style();
    }
} );

function snowlight_click_assets() {
    $version = wp_get_theme( get_template() )->get( 'Version' );
    $base = get_template_directory_uri() . '/assets/';
    if ( ! wp_style_is( 'snowlight-click' ) ) snowlight_click_style();
    wp_enqueue_script( 'snowlight-click', $base . 'js/click-check.js', array(), $version, true );
}

/** Only called after the adapter verified the live mode, origin and comment target. */
function snowlight_click_exchange( $scope ) {
    $invalid = new WP_Error( 'sl_captcha_invalid', __( '暂时无法验证，请重试。', 'snowlight' ), array( 'status' => 403 ) );
    if ( '1' !== ( $_SERVER['HTTP_X_SNOWLIGHT_CHECK'] ?? '' )
        || 'same-origin' !== ( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin' )
        || '' !== ( $_POST['website_confirm'] ?? null ) ) return $invalid;
    $step = $_POST['step'] ?? '';
    if ( 'start' === $step ) return snowlight_comment_challenge_issue( 'click_start', $scope );
    if ( 'finish' !== $step ) return $invalid;

    // A first token only establishes the session. Require a round trip with the
    // HttpOnly cookie, consume it once, then mint an independent submission token.
    $check = snowlight_comment_challenge_verify( 'click_start', $scope, array(
        'sl_captcha_token'  => $_POST['ticket'] ?? '',
        'sl_captcha_answer' => '1',
    ) );
    return true === $check ? snowlight_comment_challenge_issue( 'click', $scope ) : $check;
}

/**
 * An inline, fixed-size illustration for an already issued, private challenge.
 * Keep the actual question as text for assistive technology and high contrast.
 * Visual variation only. The server verifies the answer and consumes the token.
 */
function snowlight_click_equation( $question ) {
    $angles = $positions = array();
    for ( $i = 0; $i < 9; $i++ ) {
        $angles[] = wp_rand( -8, 8 );
        $positions[] = wp_rand( 27, 31 );
    }
    $dots = '';
    for ( $i = 0; $i < 16; $i++ ) {
        $dots .= 'M' . wp_rand( 4, 172 ) . ' ' . wp_rand( 4, 40 ) . 'h.1';
    }
    ?>
    <bdi dir="ltr" class="sl-check-equation"><?php echo esc_html( $question ); ?></bdi>
    <svg class="sl-check-art" aria-hidden="true" focusable="false" display="none" viewBox="0 0 176 44" width="176" height="44" fill="none">
        <path stroke="currentColor" opacity=".3" stroke-width="2" stroke-linecap="round" d="<?php echo esc_attr( $dots ); ?>"/>
        <path stroke="currentColor" opacity=".23" d="M2 33Q72 <?php echo (int) wp_rand( -24, 12 ); ?> 174 24M6 <?php echo (int) wp_rand( 4, 16 ); ?>L171 36M3 18Q90 <?php echo (int) wp_rand( 41, 67 ); ?> 170 8"/>
        <text x="12 29 46 63 80 97 114 134 156" y="<?php echo esc_attr( implode( ' ', $positions ) ); ?>"
            rotate="<?php echo esc_attr( implode( ' ', $angles ) ); ?>" fill="currentColor" text-anchor="middle" direction="ltr"
            font-family="system-ui,sans-serif" font-size="19" font-weight="600"><?php echo esc_html( str_replace( ' ', '', $question ) ); ?></text>
    </svg>
    <?php
}

function snowlight_click_field( $scope, $fallback = null ) {
    $login = 'login' === $scope;
    $prefix = $login ? 'sl_login_captcha_' : 'sl_captcha_';
    $status = wp_unique_id( 'sl-check-' );
    $label = $login ? __( '登录验证', 'snowlight' ) : __( '评论验证', 'snowlight' );
    ?>
    <div class="sl-check" <?php if ( $login ) echo 'id="sl-login-captcha"'; ?> role="group" aria-label="<?php echo esc_attr( $label ); ?>"
        data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-post="<?php echo esc_attr( $scope ); ?>"
        data-start="<?php esc_attr_e( '点击验证', 'snowlight' ); ?>" data-wait="<?php esc_attr_e( '正在验证…', 'snowlight' ); ?>"
        data-done="<?php esc_attr_e( '已验证', 'snowlight' ); ?>" data-retry="<?php esc_attr_e( '重试验证', 'snowlight' ); ?>"
        data-required="<?php echo esc_attr( $login ? __( '请先完成登录验证。', 'snowlight' ) : __( '请先完成评论验证。', 'snowlight' ) ); ?>"
        data-error="<?php esc_attr_e( '暂时无法验证，请重试。', 'snowlight' ); ?>" data-expired="<?php esc_attr_e( '验证已过期，请重新验证。', 'snowlight' ); ?>">
        <input type="hidden" class="sl-check-token" name="<?php echo esc_attr( $prefix . 'token' ); ?>" autocomplete="off"
            value="<?php echo esc_attr( is_array( $fallback ) ? $fallback['token'] : '' ); ?>">
        <input type="hidden" class="sl-check-answer" name="<?php echo esc_attr( $prefix . 'answer' ); ?>" disabled autocomplete="off">
        <input hidden class="sl-check-pot" type="text" name="website_confirm" tabindex="-1" autocomplete="off" aria-hidden="true">
        <details class="sl-check-fallback">
            <summary class="sl-check-button" aria-describedby="<?php echo esc_attr( $status ); ?>">
                <span class="sl-check-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"><path d="m5 12 4.5 4.5L19 7"/></svg>
                </span>
                <span class="sl-check-label" aria-live="polite"><?php esc_html_e( '点击验证', 'snowlight' ); ?></span>
                <span class="sl-check-title" hidden><?php esc_html_e( '备用验证', 'snowlight' ); ?></span>
                <svg aria-hidden="true" class="sl-check-snow" viewBox="0 0 32 32" width="28" height="28" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" fill="none">
                    <path d="M16 2v28M4 9l24 14M4 23 28 9M12.5 5 16 8.5 19.5 5M12.5 27l3.5-3.5 3.5 3.5M5 14l5-1.4L8.6 8M23.4 24 22 19.4l5-1.4M5 18l5 1.4L8.6 24M23.4 8 22 12.6l5 1.4"/>
                </svg>
            </summary>
            <div class="sl-check-alt">
                <?php if ( is_array( $fallback ) ) : ?>
                    <span id="<?php echo esc_attr( $status . '-hint' ); ?>"><?php esc_html_e( '单击验证不可用时，请计算下方算式。', 'snowlight' ); ?></span>
                    <label class="sl-check-sum">
                        <span class="sl-check-question"><?php snowlight_click_equation( $fallback['question'] ); ?></span>
                        <span class="sl-check-entry"><?php esc_html_e( '答案', 'snowlight' ); ?>
                            <input type="text" name="<?php echo esc_attr( $prefix . 'answer' ); ?>" required inputmode="numeric"
                                pattern="[0-9]{1,2}" maxlength="2" autocomplete="off" aria-describedby="<?php echo esc_attr( $status . '-hint' ); ?>">
                        </span>
                    </label>
                <?php elseif ( is_wp_error( $fallback ) ) : ?>
                    <span role="alert"><?php echo esc_html( $fallback->get_error_message() ); ?></span>
                <?php else : ?>
                    <?php esc_html_e( '提交评论后会进入验证页，请在那里完成验证。', 'snowlight' ); ?>
                <?php endif; ?>
            </div>
        </details>
        <span class="sl-check-status" id="<?php echo esc_attr( $status ); ?>" role="status" aria-atomic="true"></span>
    </div>
    <?php
}
