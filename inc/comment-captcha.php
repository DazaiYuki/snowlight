<?php
/**
 * Optional comment challenges. No visitor state in cacheable form markup.
 *
 * @package Snowlight
 */

defined( 'ABSPATH' ) || exit;

function snowlight_comment_challenge_mode() {
	if ( is_user_logged_in() && get_theme_mod( 'snowlight_captcha_skip_logged_in', true ) ) {
		return 'off';
	}
	return get_theme_mod( 'snowlight_captcha_mode', 'off' );
}

function snowlight_comment_challenge_site_key() {
	return (string) get_theme_mod( 'snowlight_turnstile_site_key', '' );
}

function snowlight_comment_challenge_assets( $mode ) {
	if ( 'click' === $mode ) {
		snowlight_click_assets();
		return;
	}
	$version = wp_get_theme( get_template() )->get( 'Version' );
	snowlight_enqueue_optimized_style( 'snowlight-comment-captcha', 'assets/css/comment-captcha.css', array(), $version );
	snowlight_enqueue_optimized_script( 'snowlight-comment-captcha', 'assets/js/comment-captcha.js', array(), $version, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	if ( 'turnstile' === $mode && snowlight_comment_challenge_site_key() && snowlight_turnstile_secret() ) {
		wp_enqueue_script( 'snowlight-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', array(), null, array( 'in_footer' => true, 'strategy' => 'async' ) );
	}
}

/** Runs only for an actual form. WP prints late styles before the footer scripts. */
function snowlight_comment_challenge_field( $field ) {
	$mode = snowlight_comment_challenge_mode();
	if ( 'off' === $mode ) {
		return $field;
	}
	snowlight_comment_challenge_assets( $mode );
	ob_start();
	snowlight_captcha_render( $mode, get_the_ID(), snowlight_comment_challenge_site_key() );
	return ob_get_clean() . $field;
}
add_filter( 'comment_form_submit_field', 'snowlight_comment_challenge_field', 10 );

/** Cheap per-minute budget, independent of rotating visitor cookies or post IDs. */
function snowlight_comment_challenge_limited( $bucket, $login = false ) {
	$actor = ! $login && is_user_logged_in() ? 'user:' . get_current_user_id() : 'ip:' . ( $_SERVER['REMOTE_ADDR'] ?? '' );
	$key   = ( $login ? 'sl_lc_' : 'sl_cc_' ) . $bucket . '_' . wp_hash( $actor . ':' . intdiv( time(), 60 ), 'nonce' );
	$count = (int) get_transient( $key );
	if ( $count >= ( 'issue' === $bucket ? 16 : 24 ) ) {
		return true;
	}
	set_transient( $key, $count + 1, 65 );
	return false;
}

function snowlight_comment_challenge_limit_error() {
	return new WP_Error( 'sl_captcha_rate', __( '验证次数过多，请稍后再试。', 'snowlight' ), array( 'status' => 429 ) );
}

function snowlight_comment_challenge_unavailable() {
	return new WP_Error( 'sl_captcha_service', __( '评论验证暂时不可用，请稍后再试。', 'snowlight' ), array( 'status' => 503 ) );
}

/**
 * A guest uses one short-lived, host-only cookie per challenge. No tracking ID,
 * no IP binding and no collision when two tabs open their first form together.
 */
function snowlight_comment_challenge_actor( $token, $issue = false, $login = false ) {
	if ( ! $login && is_user_logged_in() ) {
		return wp_hash( 'user:' . get_current_user_id() . ':' . wp_get_session_token(), 'nonce' );
	}
	$name  = ( $login ? 'sl_lc_' : 'sl_cc_' ) . substr( $token, 0, 16 );
	$value = $issue ? bin2hex( random_bytes( 16 ) ) : ( $_COOKIE[ $name ] ?? '' );
	if ( ! is_string( $value ) || ! preg_match( '/^[a-f0-9]{32}$/D', $value ) ) {
		return '';
	}
	if ( ! headers_sent() ) {
		setcookie( $name, $issue ? $value : '', array(
			'expires'  => $issue ? time() + 300 : time() - 3600,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
	} elseif ( $issue ) {
		return '';
	}
	return wp_hash( 'guest:' . $value, 'nonce' );
}

/** Comments always pass an integer. Only the native login adapter supplies the literal login scope. */
function snowlight_comment_challenge_issue( $mode, $post_id ) {
	$login = 'login' === $post_id;
	if ( snowlight_comment_challenge_limited( in_array( $mode, array( 'click_start', 'click_sum' ), true ) ? $mode : 'issue', $login ) ) {
		return snowlight_comment_challenge_limit_error();
	}
	if ( ! in_array( $mode, array( 'click', 'click_start', 'click_sum', 'math', 'turnstile' ), true )
		|| ( 'turnstile' === $mode && ! $login && ( ! snowlight_comment_challenge_site_key() || ! snowlight_turnstile_secret() ) ) ) {
		return snowlight_comment_challenge_unavailable();
	}
	$token    = bin2hex( random_bytes( 24 ) );
	$actor    = snowlight_comment_challenge_actor( $token, true, $login );
	$answer   = 'click' === $mode ? bin2hex( random_bytes( 16 ) ) : '1';
	$question = '';
	if ( 'click_sum' === $mode ) {
		// Two small steps. Each intermediate result is non-negative, the final one at most 27.
		$a = random_int( 4, 9 );
		$first = random_int( 0, 1 );
		$b = random_int( 1, $first ? 9 : $a - 1 );
		$subtotal = $first ? $a + $b : $a - $b;
		$second = random_int( 0, 1 );
		$c = random_int( 1, $second ? 9 : min( 9, $subtotal ) );
		$answer = (string) ( $second ? $subtotal + $c : $subtotal - $c );
		$question = '(' . $a . ( $first ? ' + ' : ' − ' ) . $b . ')' . ( $second ? ' + ' : ' − ' ) . $c . ' = ?';
	} elseif ( 'math' === $mode ) {
		$a        = random_int( 6, 18 );
		$b        = random_int( 1, min( $a, 9 ) );
		$add      = random_int( 0, 1 );
		$answer   = (string) ( $add ? $a + $b : $a - $b );
		$question = $a . ( $add ? ' + ' : ' − ' ) . $b . ' = ?';
	}
	$ttl = 'click_start' === $mode ? 45 : 300;
	$record = array( $mode, $post_id, $actor, time() + $ttl, $answer );
	if ( ! $actor || ! set_transient( ( $login ? 'sl_lc_token_' : 'sl_cc_token_' ) . $token, $record, $ttl ) ) {
		return snowlight_comment_challenge_unavailable();
	}
	$result = array( 'token' => $token, 'question' => $question, 'ttl' => $ttl );
	if ( 'click' === $mode ) $result['proof'] = $answer;
	return $result;
}

/** Public, read-only form bootstrap. A nonce embedded in a cached post would expire. */
function snowlight_comment_challenge_ajax() {
	nocache_headers();
	$mode = snowlight_comment_challenge_mode();
	$id   = $_POST['post_id'] ?? '';
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'off' === $mode
		|| ! is_string( $id ) || ! preg_match( '/^[1-9][0-9]{0,18}$/D', $id )
		|| ( ! empty( $_SERVER['HTTP_ORIGIN'] ) && ! str_starts_with( home_url( '/' ), get_http_origin() . '/' ) )
		|| ( ! is_user_logged_in() && get_option( 'comment_registration' ) ) ) {
		wp_send_json_error( array( 'message' => __( '无法开始评论验证，请刷新页面。', 'snowlight' ) ), 403 );
	}
	$post = get_post( (int) $id );
	if ( ! $post || ! ( is_post_publicly_viewable( $post ) || ( is_user_logged_in() && current_user_can( 'read_post', $post->ID ) ) )
		|| ! comments_open( $post ) || post_password_required( $post ) ) {
		wp_send_json_error( array( 'message' => __( '无法开始评论验证，请刷新页面。', 'snowlight' ) ), 403 );
	}
	$result = 'click' === $mode ? snowlight_click_exchange( $post->ID ) : snowlight_comment_challenge_issue( $mode, $post->ID );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), $result->get_error_data()['status'] );
	}
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_snowlight_captcha', 'snowlight_comment_challenge_ajax' );
add_action( 'wp_ajax_nopriv_snowlight_captcha', 'snowlight_comment_challenge_ajax' );

function snowlight_comment_challenge_cloudflare( $response, $context, $invalid, $login = false ) {
	if ( ! is_string( $response ) || '' === $response || strlen( $response ) > 2048 ) {
		return $invalid;
	}
	$secret = $login ? snowlight_login_secret() : snowlight_turnstile_secret();
	$site   = $login ? snowlight_login_site_key() : snowlight_comment_challenge_site_key();
	if ( ! $secret || ! $site ) {
		return snowlight_comment_challenge_unavailable();
	}
	$result = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
		'body'                => array( 'secret' => $secret, 'response' => $response ),
		'redirection'         => 0,
		'timeout'             => 5,
		'limit_response_size' => 8192,
	) );
	if ( is_wp_error( $result ) || 200 !== wp_remote_retrieve_response_code( $result ) ) {
		return snowlight_comment_challenge_unavailable();
	}
	$data = json_decode( wp_remote_retrieve_body( $result ), true );
	if ( ! is_array( $data ) || ! isset( $data['success'] )
		|| array_intersect( array_filter( (array) ( $data['error-codes'] ?? array() ), 'is_string' ), array( 'internal-error', 'invalid-input-secret', 'missing-input-secret' ) ) ) {
		return snowlight_comment_challenge_unavailable();
	}
	$action = $login ? 'snowlight_login' : 'snowlight_comment';
	$url    = $login ? site_url( 'wp-login.php', 'login_post' ) : home_url();
	if ( true !== $data['success'] || $action !== ( $data['action'] ?? '' )
		|| $context !== ( $data['cdata'] ?? '' ) || wp_parse_url( $url, PHP_URL_HOST ) !== ( $data['hostname'] ?? '' ) ) {
		return $invalid;
	}
	return true;
}

/** Consume before checking the answer, including on failure and concurrent attempts. */
function snowlight_comment_challenge_verify( $mode, $post_id, $fields ) {
	$login = 'login' === $post_id;
	if ( snowlight_comment_challenge_limited( 'click_start' === $mode ? 'click_exchange' : 'submit', $login ) ) {
		return snowlight_comment_challenge_limit_error();
	}
	$token   = $fields['sl_captcha_token'] ?? '';
	$message = '' === $token ? __( '请先完成评论验证。', 'snowlight' ) : __( '请重新完成评论验证。验证结果有效期为 5 分钟。', 'snowlight' );
	$invalid = new WP_Error( 'sl_captcha_invalid', $message, array( 'status' => 403 ) );
	if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{48}$/D', $token ) ) {
		return $invalid;
	}
	$key    = ( $login ? 'sl_lc_token_' : 'sl_cc_token_' ) . $token;
	$record = get_transient( $key );
	// Only a server-issued fallback can select arithmetic. Reject legacy checkbox tokens.
	if ( 'click' === $mode && is_array( $record ) ) {
		if ( 'click_sum' === ( $record[0] ?? '' ) ) {
			$mode = 'click_sum';
		} elseif ( ! is_string( $record[4] ?? null ) || 32 !== strlen( $record[4] ) ) {
			return $invalid;
		}
	}
	if ( ! is_array( $record ) || count( $record ) !== 5 || $mode !== $record[0] || $post_id !== $record[1]
		|| time() >= $record[3] || ! hash_equals( $record[2], snowlight_comment_challenge_actor( $token, false, $login ) )
		|| ! delete_transient( $key ) ) {
		return $invalid;
	}
	if ( 'turnstile' === $mode ) {
		return snowlight_comment_challenge_cloudflare( $fields['cf-turnstile-response'] ?? '', $post_id . '_' . $token, $invalid, $login );
	}
	// Both click proofs and their no-script alternative consume a token even on a failed trap check.
	if ( in_array( $mode, array( 'click', 'click_sum' ), true ) && '' !== ( $fields['website_confirm'] ?? null ) ) {
		return $invalid;
	}
	$answer = $fields['sl_captcha_answer'] ?? '';
	return is_string( $answer ) && hash_equals( $record[4], trim( $answer ) ) ? true : $invalid;
}

/**
 * A private POST response, never a redirect with the draft in a URL or cookie.
 * Recreate core fields and plugin hooks rather than reflecting arbitrary POST
 * parameters, redirect URLs, unfiltered-HTML nonces or provider responses.
 */
function snowlight_comment_challenge_retry( $mode, $post_id, $error, $fields ) {
	$cloud = 'turnstile' === $mode;
	$retry = null;
	$click = 'click' === $mode;
	if ( $cloud || $click ) snowlight_comment_challenge_assets( $mode );
	if ( $cloud ) {
		// The external widget obtains its own challenge.
	} elseif ( 'sl_captcha_rate' !== $error->get_error_code() ) {
		$retry = snowlight_comment_challenge_issue( $click ? 'click_sum' : $mode, $post_id );
		if ( is_wp_error( $retry ) ) {
			$error = $retry;
			$retry = null;
		}
	}
	$value = static fn( $key ) => is_string( $fields[ $key ] ?? null ) ? $fields[ $key ] : '';
	$reply = absint( $value( 'comment_parent' ) );
	$draft = $value( 'comment' );
	$GLOBALS['post'] = get_post( $post_id );
	add_filter( 'wp_get_current_commenter', static fn() => array(
		'comment_author'       => $value( 'author' ),
		'comment_author_email' => $value( 'email' ),
		'comment_author_url'   => $value( 'url' ),
	) );
	add_filter( 'comment_form_field_cookies', static function ( $html ) use ( $fields ) {
		// WP 6.0–6.1 have no HTML tag processor.
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return isset( $fields['wp-comment-cookies-consent'] ) ? $html : str_replace( ' checked="checked"', '', $html );
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'input' ) ) {
			$tags->set_attribute( 'checked', isset( $fields['wp-comment-cookies-consent'] ) );
		}
		return $tags->get_updated_html();
	} );
	add_filter( 'comment_id_fields', static function ( $html, $post_id, $current ) use ( $reply ) {
		if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return str_replace( "id='comment_parent' value='$current'", "id='comment_parent' value='$reply'", $html );
		}
		$tags = new WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag( 'input' ) ) {
			if ( 'comment_parent' === $tags->get_attribute( 'name' ) ) {
				$tags->set_attribute( 'value', (string) $reply );
			}
		}
		return $tags->get_updated_html();
	}, 10, 3 );
	if ( ! wp_verify_nonce( $value( '_wp_unfiltered_html_comment' ), 'unfiltered-html-comment_' . $post_id ) ) {
		remove_action( 'comment_form', 'wp_comment_form_unfiltered_html_nonce' );
	}
	if ( ! $cloud ) {
		remove_filter( 'comment_form_submit_field', 'snowlight_comment_challenge_field' );
		if ( $retry ) {
			add_filter( 'comment_form_submit_field', static function ( $field ) use ( $mode, $retry, $post_id ) {
				if ( 'click' === $mode ) {
					ob_start();
					snowlight_click_field( $post_id, $retry );
					return ob_get_clean() . $field;
				}
				$token = '<input type="hidden" name="sl_captcha_token" value="' . esc_attr( $retry['token'] ) . '">';
				$input = '<bdi dir="ltr">' . esc_html( $retry['question'] ) . '</bdi> <input inputmode="numeric" maxlength="2" size="3" name="sl_captcha_answer" required autocomplete="off">';
				return $token . '<label>' . $input . '</label>' . $field;
			} );
		}
	}
	nocache_headers();
	status_header( $error->get_error_data()['status'] );
	send_frame_options_header();
	header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
	header( 'Referrer-Policy: same-origin' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	?>
	<!doctype html><html <?php language_attributes(); ?>><head>
	<meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?php esc_html_e( '评论验证', 'snowlight' ); ?></title>
	<style>html{color-scheme:light dark}body{max-width:36rem;margin:5vh auto;padding:0 1rem;font:1rem/1.6 system-ui,sans-serif}input,textarea{font:inherit;max-width:100%;box-sizing:border-box;padding:.45rem;border:1px solid;border-radius:.55rem}textarea{width:100%;display:block}input[type=submit],label{display:inline-block;min-height:44px;cursor:pointer}input[type=submit]{padding:.55rem 1.25rem}</style>
	<?php if ( $click ) wp_print_styles( 'snowlight-click' ); if ( $cloud ) { wp_print_styles( 'snowlight-comment-captcha' ); } ?>
	</head><body><main>
	<h1><?php esc_html_e( '评论验证', 'snowlight' ); ?></h1>
	<p role="alert"><?php echo esc_html( $error->get_error_message() ); ?></p>
	<?php
	comment_form( array(
		'comment_field' => '<label for="comment">' . esc_html_x( 'Comment', 'noun' ) . '</label><textarea id="comment" name="comment" rows="6" maxlength="65525" required>' . esc_textarea( $draft ) . '</textarea>',
		'title_reply'   => esc_html( get_the_title( $post_id ) ),
	), $post_id );
	?>
	<a href="<?php echo esc_url( get_permalink( $post_id ) . '#respond' ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a>
	</main><?php if ( $click ) wp_print_scripts( 'snowlight-click' ); if ( $cloud ) { wp_print_scripts( array( 'snowlight-comment-captcha', 'snowlight-turnstile' ) ); } ?></body></html>
	<?php
	exit;
}

/** wp_new_comment() covers classic, AJAX and XML-RPC, but REST inserts directly. */
function snowlight_comment_challenge_check( $data, $request = null ) {
	if ( is_wp_error( $data ) || ! in_array( $data['comment_type'] ?? '', array( '', 'comment' ), true )
		|| ( ( is_admin() || $request ) && current_user_can( 'moderate_comments' ) )
		|| ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() ) {
		return $data;
	}
	$mode = snowlight_comment_challenge_mode();
	if ( 'off' === $mode ) {
		return $data;
	}
	$post_id = (int) ( $data['comment_post_ID'] ?? 0 );
	$fields  = $request ? ( $request->get_json_params() ?? $request->get_body_params() ) : wp_unslash( $_POST );
	$result  = snowlight_comment_challenge_verify( $mode, $post_id, $fields );
	if ( ! is_wp_error( $result ) ) {
		return $data;
	}
	if ( $request ) {
		return $result;
	}
	if ( 'wp-comments-post.php' === ( $GLOBALS['pagenow'] ?? '' ) && ! wp_doing_ajax() ) {
		snowlight_comment_challenge_retry( $mode, $post_id, $result, $fields );
	}
	wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => $result->get_error_data()['status'] ) );
}
add_filter( 'preprocess_comment', 'snowlight_comment_challenge_check', 1 );
add_filter( 'rest_pre_insert_comment', 'snowlight_comment_challenge_check', 1, 2 );

function snowlight_captcha_render( $mode, $post_id, $site_key ) {
    if ( 'click' === $mode ) {
        snowlight_click_field( (int) $post_id );
        return;
    }
    if ( ! in_array( $mode, array( 'click', 'math', 'turnstile' ), true ) ) {
        return;
    }

    $id = wp_unique_id( 'sl-captcha-' );
    $turnstile = 'turnstile' === $mode;
    ?>
    <div class="sl-captcha" role="group" aria-label="<?php echo esc_attr__( '评论验证', 'snowlight' ); ?>"
        data-mode="<?php echo esc_attr( $mode ); ?>" data-post="<?php echo absint( $post_id ); ?>"
        data-retry="<?php echo esc_attr__( '重试验证', 'snowlight' ); ?>" data-error="<?php echo esc_attr__( '暂时无法验证，请重试。', 'snowlight' ); ?>"
        data-expired="<?php echo esc_attr__( '验证已过期，请重新验证。', 'snowlight' ); ?>" data-required="<?php echo esc_attr__( '请先完成评论验证。', 'snowlight' ); ?>"
        data-verified="<?php echo esc_attr__( '已验证', 'snowlight' ); ?>" data-busy="<?php echo esc_attr__( '正在验证…', 'snowlight' ); ?>"
        data-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
        <?php if ( ! $turnstile ) : ?>
            data-verify="<?php echo esc_attr__( '点击验证', 'snowlight' ); ?>"
            <?php if ( 'math' === $mode ) : ?>
                data-new="<?php echo esc_attr__( '换一题', 'snowlight' ); ?>" data-loading="<?php echo esc_attr__( '正在获取题目…', 'snowlight' ); ?>"
                data-stale="<?php echo esc_attr__( '题目已过期，请换一题。', 'snowlight' ); ?>" data-missing="<?php echo esc_attr__( '请填写算式的答案。', 'snowlight' ); ?>"
            <?php endif; ?>
        <?php endif; ?>>
        <noscript><?php if ( $turnstile ) : ?><?php esc_html_e( '此站使用 Cloudflare Turnstile 验证评论，请启用 JavaScript 后再提交。', 'snowlight' ); ?><?php else : ?><?php esc_html_e( '提交评论后会进入验证页，请在那里完成验证。', 'snowlight' ); ?><?php endif; ?></noscript>
        <div class="sl-captcha__fields" hidden>
            <input type="hidden" name="sl_captcha_token" autocomplete="off">
            <?php if ( $turnstile ) : ?>
                <div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $site_key ); ?>" data-action="snowlight_comment" data-cdata="<?php echo absint( $post_id ); ?>"></div>
            <?php else : ?>
                <?php if ( 'math' === $mode ) : ?>
                    <label class="sl-captcha__math">
                        <span class="sl-captcha__question" dir="ltr" aria-live="polite"></span>
                        <span class="screen-reader-text"><?php esc_html_e( '答案', 'snowlight' ); ?></span>
                        <input type="text" name="sl_captcha_answer" inputmode="numeric" autocomplete="off" maxlength="2"
                            placeholder="<?php echo esc_attr__( '答案', 'snowlight' ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>" disabled>
                    </label>
                <?php else : ?>
                    <input type="hidden" name="sl_captcha_answer" autocomplete="off">
                <?php endif; ?>
            <?php endif; ?>
            <button type="button" class="sl-captcha__button" aria-describedby="<?php echo esc_attr( $id ); ?>" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" aria-hidden="true" focusable="false">
                    <path d="M12 2.8c2.3 1.6 5.1 2.6 8 3v5.6c0 4.4-3.2 7.9-8 9.8-4.8-1.9-8-5.4-8-9.8V5.8c2.9-.4 5.7-1.4 8-3Z M8.6 11.8l2.3 2.3 4.7-4.8"/>
                    <path d="M20 5v5h-5M4 19v-5h5M5 9a7.5 7.5 0 0 1 12.6-2.6L20 10M4 14l2.4 3.6A7.5 7.5 0 0 0 19 15"/>
                </svg>
                <span></span>
            </button>
            <span class="sl-captcha__status" id="<?php echo esc_attr( $id ); ?>" role="status" aria-atomic="true" tabindex="-1"></span>
        </div>
    </div>
    <?php
}

function snowlight_captcha_mode_sanitize( $value ) {
    return in_array( $value, array( 'off', 'click', 'math', 'turnstile' ), true ) ? $value : 'off';
}

function snowlight_turnstile_key_shape( $value ) {
    return is_string( $value ) && preg_match( '/\A[A-Za-z0-9_-]{10,128}\z/', $value ) ? $value : '';
}

function snowlight_turnstile_secret() {
    $plain = snowlight_ai_decrypt_secret( get_option( 'snowlight_turnstile_secret', '' ) );
    return str_starts_with( $plain, 'turnstile:' ) ? snowlight_turnstile_key_shape( substr( $plain, 10 ) ) : '';
}

function snowlight_captcha_fields() {
    if ( ! current_user_can( 'manage_options' ) ) return array();
    return array(
        'snowlight_captcha_mode' => snowlight_admin_field( __( '评论验证', 'snowlight' ), 'select', 'off', 'snowlight_captcha_mode_sanitize',
            __( '内置验证仅用于拦截简单脚本。启用 Turnstile 后，访客浏览器会连接 Cloudflare。', 'snowlight' ),
            array(
                'off' => __( '不验证', 'snowlight' ),
                'click' => __( '单击验证', 'snowlight' ),
                'math' => __( '数字加减', 'snowlight' ),
                'turnstile' => 'Cloudflare Turnstile',
            )
        ),
        'snowlight_turnstile_site_key' => snowlight_admin_field( __( '站点公钥', 'snowlight' ), 'text', '', 'snowlight_turnstile_key_shape',
            __( '使用 Cloudflare 为本站签发的公钥和私钥。更换公钥时请同时输入新私钥。', 'snowlight' ) ),
        'snowlight_captcha_skip_logged_in' => snowlight_admin_field( __( '已登录用户免验证', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox' ),
    );
}

function snowlight_turnstile_admin_field() {
    $saved = (bool) snowlight_turnstile_secret();
    ?>
    <div class="sl-admin-field" data-sl-setting="snowlight_turnstile_secret">
        <div class="sl-admin-field-copy"><label for="sl-turnstile-key"><?php esc_html_e( 'Turnstile 私钥', 'snowlight' ); ?></label>
        <p id="sl-turnstile-key-hint"><?php echo $saved ? esc_html__( '已加密保存。留空保留当前私钥。', 'snowlight' ) : esc_html__( '请输入私钥。保存时只检查格式，不连接外部服务。', 'snowlight' ); ?></p></div>
        <div class="sl-admin-field-input"><input type="password" id="sl-turnstile-key" aria-describedby="sl-turnstile-key-hint" name="sl_turnstile_secret"
            autocomplete="new-password" spellcheck="false" maxlength="128" value="" placeholder="<?php echo $saved ? '••••••••' : ''; ?>"></div>
    </div>
    <?php
}

/** Validate and write the public/secret pair together. Never copy secrets to theme mods. */
function snowlight_captcha_save( $changes ) {
    $mode = $changes['snowlight_captcha_mode'] ?? null;
    snowlight_backup_require( snowlight_backup_access() && is_string( $mode ) && snowlight_captcha_mode_sanitize( $mode ) === $mode );
    $key = 'theme_mods_' . get_stylesheet();
    $mods = get_option( $key, array() );
    $mods['snowlight_captcha_mode'] = $mode;
    $plan = array();
    if ( 'off' !== $mode && isset( $changes['snowlight_captcha_skip_logged_in'] ) ) {
        $mods['snowlight_captcha_skip_logged_in'] = $changes['snowlight_captcha_skip_logged_in'];
    }
    if ( 'turnstile' === $mode ) {
        $site = $changes['snowlight_turnstile_site_key'] ?? '';
        $secret = wp_unslash( $_POST['sl_turnstile_secret'] ?? '' );
        snowlight_backup_require( '' !== $site && is_string( $secret ) );
        if ( '' === $secret ) {
            snowlight_backup_require( $site === ( $mods['snowlight_turnstile_site_key'] ?? '' ) && snowlight_turnstile_secret() );
        } else {
            snowlight_backup_require( '' !== snowlight_turnstile_key_shape( $secret ) && $secret !== $site );
            $cipher = snowlight_ai_encrypt_secret( 'turnstile:' . $secret );
            snowlight_backup_require( '' !== $cipher && hash_equals( 'turnstile:' . $secret, snowlight_ai_decrypt_secret( $cipher ) ) );
            $plan['snowlight_turnstile_secret'] = $cipher;
        }
        $mods['snowlight_turnstile_site_key'] = $site;
    }
    $plan[ $key ] = $mods;
    snowlight_backup_write( $plan );
}
