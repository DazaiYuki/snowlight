<?php
/**
 * Challenges for the native login form. Authentication policy belongs to the
 * login hook. No credential handling, redirects, or password state here.
 *
 * @package Snowlight
 */

defined( 'ABSPATH' ) || exit;

function snowlight_login_captcha_mode(): string {
	if ( defined( 'SNOWLIGHT_DISABLE_LOGIN_CAPTCHA' ) && true === SNOWLIGHT_DISABLE_LOGIN_CAPTCHA ) {
		return 'off';
	}
	return snowlight_captcha_mode_sanitize( get_theme_mod( 'snowlight_login_captcha_mode', 'off' ) );
}

function snowlight_login_captcha_unavailable(): WP_Error {
	return new WP_Error( 'sl_login_captcha_service', __( '登录验证暂时不可用，请稍后再试。', 'snowlight' ), array( 'status' => 503 ) );
}

function snowlight_login_captcha_configured( $mode ): bool {
	return 'turnstile' !== $mode || ( function_exists( 'snowlight_login_site_key' ) && function_exists( 'snowlight_login_secret' )
		&& snowlight_login_site_key() && snowlight_login_secret() );
}

/** Keep public error messages specific to the login form. */
function snowlight_login_captcha_result( $result ) {
	if ( ! is_wp_error( $result ) ) {
		return $result;
	}
	switch ( $result->get_error_code() ) {
		case 'sl_captcha_rate':
			return $result;
		case 'sl_captcha_invalid':
			return new WP_Error( 'sl_login_captcha_invalid', __( '请完成登录验证。验证结果有效期为 5 分钟。', 'snowlight' ), array( 'status' => 403 ) );
		default:
			return snowlight_login_captcha_unavailable();
	}
}

/** One fresh token for each rendered login form, including a failed submission. */
function snowlight_login_captcha_initial() {
	static $initial = null;
	if ( null !== $initial ) {
		return $initial;
	}
	$mode = snowlight_login_captcha_mode();
	if ( 'off' === $mode ) {
		return array();
	}
	try {
		$initial = snowlight_login_captcha_configured( $mode )
			? snowlight_login_captcha_result( snowlight_comment_challenge_issue( 'click' === $mode ? 'click_sum' : $mode, 'login' ) )
			: snowlight_login_captcha_unavailable();
	} catch ( Throwable $ignored ) {
		$initial = snowlight_login_captcha_unavailable();
	}
	return $initial;
}

// Core applies login_title before sending the doctype. Set the host-only cookie
// there so the initial click or arithmetic challenge works without JavaScript.
add_filter( 'login_title', static function ( $title ) {
	if ( 'login' === ( $GLOBALS['action'] ?? '' ) && 'success' !== ( $GLOBALS['interim_login'] ?? null ) && 'off' !== snowlight_login_captcha_mode() ) {
		nocache_headers();
		snowlight_login_captcha_initial();
	}
	return $title;
}, 1 );

/** Optional refresh. No identity, password, or account lookup in this request. */
function snowlight_login_captcha_ajax(): void {
	nocache_headers();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'off' === snowlight_login_captcha_mode()
		|| ( ! empty( $_SERVER['HTTP_ORIGIN'] ) && ! str_starts_with( site_url( 'wp-login.php', 'login_post' ), get_http_origin() . '/' ) ) ) {
		wp_send_json_error( array( 'message' => __( '无法开始登录验证，请刷新页面。', 'snowlight' ) ), 403 );
	}
	$result = 'click' === snowlight_login_captcha_mode() ? snowlight_login_captcha_result( snowlight_click_exchange( 'login' ) ) : snowlight_login_captcha_initial();
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), $result->get_error_data()['status'] );
	}
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_nopriv_snowlight_login_captcha', 'snowlight_login_captcha_ajax' );
add_action( 'wp_ajax_snowlight_login_captcha', 'snowlight_login_captcha_ajax' );

/** Return true or WP_Error. Consumption is per attempt, including wrong answers. */
function snowlight_login_captcha_verify() {
	$mode = snowlight_login_captcha_mode();
	if ( 'off' === $mode ) {
		return true;
	}
	try {
		if ( ! snowlight_login_captcha_configured( $mode ) ) {
			return snowlight_login_captcha_unavailable();
		}
		// Only the empty string is valid. Never coerce invalid values to an empty trap.
		$fields = array( 'website_confirm' => $_POST['website_confirm'] ?? null );
		foreach ( array(
			'sl_captcha_token'      => 'sl_login_captcha_token',
			'sl_captcha_answer'     => 'sl_login_captcha_answer',
			'cf-turnstile-response' => 'cf-turnstile-response',
		) as $key => $name ) {
			$value = $_POST[ $name ] ?? '';
			$fields[ $key ] = is_string( $value ) && strlen( $value ) <= 4096 ? wp_unslash( $value ) : '';
		}
		return snowlight_login_captcha_result( snowlight_comment_challenge_verify( $mode, 'login', $fields ) );
	} catch ( Throwable $ignored ) {
		return snowlight_login_captcha_unavailable();
	}
}
