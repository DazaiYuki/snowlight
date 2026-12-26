<?php
/**
 * Presentation only. Login verification is enforced separately on the server.
 *
 * @package Snowlight
 */

defined( 'ABSPATH' ) || exit;

function snowlight_login_captcha_assets(): void {
	if ( 'login' !== ( $GLOBALS['action'] ?? '' ) ) {
		return;
	}
	$mode = snowlight_login_captcha_mode();
	if ( ! in_array( $mode, array( 'click', 'math', 'turnstile' ), true ) ) {
		return;
	}
	$version = wp_get_theme( get_template() )->get( 'Version' );
	snowlight_enqueue_optimized_style( 'snowlight-login-captcha', 'assets/css/login-captcha.css', array( 'login' ), $version );
	snowlight_enqueue_optimized_script( 'snowlight-login-captcha', 'assets/js/login-captcha.js', array(), $version, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	if ( 'turnstile' === $mode && snowlight_login_site_key() && snowlight_login_secret() ) {
		wp_enqueue_script( 'snowlight-login-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', array(), null, array( 'in_footer' => true, 'strategy' => 'async' ) );
	}
}
add_action( 'login_enqueue_scripts', 'snowlight_login_captcha_assets', 20 );

function snowlight_login_captcha_field(): void {
	if ( 'login' !== ( $GLOBALS['action'] ?? '' ) ) {
		return;
	}
	$mode = snowlight_login_captcha_mode();
	if ( ! in_array( $mode, array( 'click', 'math', 'turnstile' ), true ) ) {
		return;
	}
	$initial = snowlight_login_captcha_initial();
	$error   = is_wp_error( $initial ) ? $initial->get_error_message() : '';
	$initial = is_array( $initial ) ? $initial : array();
	$token   = $initial['token'] ?? '';
	$math    = 'math' === $mode;
	$cloud   = 'turnstile' === $mode;
	?>
	<div id="sl-login-captcha" role="group" aria-label="<?php esc_attr_e( '登录验证', 'snowlight' ); ?>"
		data-mode="<?php echo esc_attr( $mode ); ?>" data-ttl="<?php echo absint( $initial['ttl'] ?? 0 ); ?>"
		data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-retry="<?php esc_attr_e( '重试验证', 'snowlight' ); ?>"
		data-wait="<?php echo esc_attr( $math ? __( '正在获取题目…', 'snowlight' ) : __( '正在验证…', 'snowlight' ) ); ?>"
		data-expired="<?php echo esc_attr( $math ? __( '题目已过期，请换一题。', 'snowlight' ) : __( '验证已过期，请重新验证。', 'snowlight' ) ); ?>"
		data-error="<?php esc_attr_e( '暂时无法验证，请重试。', 'snowlight' ); ?>"
		data-required="<?php echo esc_attr( $math ? __( '请填写算式的答案。', 'snowlight' ) : __( '请先完成登录验证。', 'snowlight' ) ); ?>">
		<input type="hidden" name="sl_login_captcha_token" value="<?php echo esc_attr( $token ); ?>" autocomplete="off">
		<div class="sl-login-check"<?php echo $token ? '' : ' hidden'; ?>>
			<?php if ( $cloud ) : ?>
				<div class="sl-login-widget" data-sitekey="<?php echo esc_attr( snowlight_login_site_key() ); ?>" tabindex="-1"></div>
				<noscript><?php esc_html_e( '此站使用 Cloudflare Turnstile。请启用 JavaScript 后再登录。', 'snowlight' ); ?></noscript>
			<?php elseif ( $math ) : ?>
				<label class="sl-login-sum">
					<span dir="ltr" aria-live="polite"><?php echo esc_html( $initial['question'] ?? '' ); ?></span>
					<input name="sl_login_captcha_answer" type="text" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2"
						autocomplete="off" required <?php disabled( ! $token ); ?> aria-describedby="sl-login-check-status"
						placeholder="<?php esc_attr_e( '答案', 'snowlight' ); ?>">
				</label>
				<button type="button" class="sl-login-new" hidden aria-label="<?php esc_attr_e( '换一题', 'snowlight' ); ?>" title="<?php esc_attr_e( '换一题', 'snowlight' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
						<path d="M20 4.5V10h-5.5M4 19.5V14h5.5M20 10a8.3 8.3 0 0 0-15.3-2M4 14a8.3 8.3 0 0 0 15.3 2"/>
					</svg>
				</button>
			<?php else : ?>
				<label class="sl-login-confirm">
					<input type="checkbox" name="sl_login_captcha_answer" value="1" required <?php disabled( ! $token ); ?> autocomplete="off" aria-describedby="sl-login-check-status">
					<?php esc_html_e( '确认是本人操作', 'snowlight' ); ?>
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
						<path d="M12 2.6c2.4 1.7 5 2.6 8 3.2v5c0 5.3-3.7 8.8-8 10.6-4.3-1.8-8-5.3-8-10.6v-5c3-.6 5.6-1.5 8-3.2Z"/>
						<path d="m8.7 11.8 2.2 2.2 4.6-4.7"/>
					</svg>
				</label>
			<?php endif; ?>
		</div>
		<div id="sl-login-check-status" role="status" aria-atomic="true"><?php echo esc_html( $error ); ?></div>
		<button type="button" class="sl-login-retry" hidden><?php esc_html_e( '重试验证', 'snowlight' ); ?></button>
	</div>
	<?php
}
add_action( 'login_form', 'snowlight_login_captcha_field', 5 );
