<?php
/**
 * Optional static asset CDN delivery (jsDelivr production endpoint or custom HTTPS prefix)
 * with strict release/manifest SHA-256 verification, W3C SRI, and automatic same-origin fallback.
 *
 * Core first-paint CSS/JS, admin/login screens, and dynamic/user content always remain local.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SNOWLIGHT_JSDELIVR_REPO' ) ) {
	define( 'SNOWLIGHT_JSDELIVR_REPO', 'DazaiYuki/snowlight' );
}

/**
 * Supported static CDN modes (default is local-only / off).
 *
 * @return array<string, string>
 */
function snowlight_cdn_mode_choices(): array {
	return array(
		'local'    => __( '关闭（仅本站加载，默认）', 'snowlight' ),
		'jsdelivr' => __( 'jsDelivr 官方生产节点（锁定正式版本标签）', 'snowlight' ),
		'custom'   => __( '自定义 HTTPS 静态前缀', 'snowlight' ),
	);
}

/**
 * Sanitizes the static CDN mode against an explicit allowlist.
 *
 * @param mixed $value Raw mode value.
 * @return string
 */
function snowlight_sanitize_cdn_mode( $value ): string {
	return is_string( $value ) && in_array( $value, array( 'local', 'jsdelivr', 'custom' ), true )
		? $value
		: 'local';
}

/**
 * Strictly validates an optional custom HTTPS static CDN base prefix.
 * Rejects non-HTTPS, IP literals, private/local hosts, credentials, queries, fragments,
 * traversal segments, and unsafe characters.
 *
 * @param mixed $value Raw URL prefix.
 * @return string Normalized prefix without trailing slash, or empty string.
 */
function snowlight_sanitize_cdn_custom_base( $value ): string {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = trim( $value );
	if ( '' === $value || strlen( $value ) > 256 ) {
		return '';
	}
	if ( 1 === preg_match( '/[\x00-\x20\x7f<>"\x27\\\\{},;@#?%]/', $value ) ) {
		return '';
	}

	$parts = wp_parse_url( $value );
	if (
		! is_array( $parts )
		|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
		|| empty( $parts['host'] )
		|| isset( $parts['user'] )
		|| isset( $parts['pass'] )
		|| isset( $parts['query'] )
		|| isset( $parts['fragment'] )
		|| ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] )
	) {
		return '';
	}

	$host = strtolower( (string) $parts['host'] );
	if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return '';
	}
	if (
		1 !== preg_match( '~^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$~D', $host )
		|| 1 === preg_match( '~\.(?:localhost|local|localdomain|internal|test|invalid|home|lan|arpa)$~D', $host )
	) {
		return '';
	}

	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	if ( '' !== $path && '/' !== $path ) {
		if ( false !== strpos( $path, '//' ) ) {
			return '';
		}
		$segments = explode( '/', trim( $path, '/' ) );
		foreach ( $segments as $seg ) {
			if ( '' === $seg || '.' === $seg || '..' === $seg || 1 !== preg_match( '/^[A-Za-z0-9._-]+$/D', $seg ) ) {
				return '';
			}
		}
		$path = '/' . implode( '/', $segments );
	} else {
		$path = '';
	}

	$normalized = 'https://' . $host . $path;
	return esc_url_raw( $normalized, array( 'https' ) ) === $normalized ? $normalized : '';
}

/**
 * Returns the strict allowlist of non-critical, progressive-enhancement theme assets
 * that can safely degrade to same-origin on CDN failure or SRI mismatch.
 *
 * Core first-paint CSS/JS (`site.css`, `style.css`, `reading.css`, `home-nav.css`,
 * `hero-styles.css`, `archives.css`, `reading.js`), analytics/privacy scripts (`ga4.js`,
 * `reader-count.js`), and all admin/login assets are intentionally excluded and stay local.
 *
 * @param string $type 'style' or 'script'.
 * @return string[]
 */
function snowlight_cdn_allowed_assets( string $type ): array {
	if ( 'style' === $type ) {
		return array(
			'assets/css/image-viewer.css',
			'assets/css/annotations.css',
		);
	}
	if ( 'script' === $type ) {
		return array(
			'assets/load-more.js',
			'assets/comment-threads.js',
			'assets/js/image-viewer.js',
			'assets/js/annotations.js',
			'assets/js/hero-carousel.js',
		);
	}
	return array();
}

/**
 * Detects whether the current request is a WordPress login/auth screen.
 *
 * @return bool
 */
function snowlight_cdn_is_login_request(): bool {
	if ( function_exists( 'is_login' ) && is_login() ) {
		return true;
	}
	global $pagenow;
	return isset( $pagenow ) && is_string( $pagenow ) && in_array( $pagenow, array( 'wp-login.php', 'wp-register.php' ), true );
}

/**
 * Checks whether a theme version string is a stable semantic version (`X.Y.Z`, no prerelease).
 *
 * @param string $version Theme version string.
 * @return bool
 */
function snowlight_cdn_is_stable_semver( string $version ): bool {
	return 1 === preg_match( '/^(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)$/D', $version );
}

/**
 * Loads raw manifest metadata (`schema`, `version`, `files`) for CSS or JS.
 *
 * @param string $dir  Absolute theme directory path.
 * @param string $type 'style' or 'script'.
 * @return array|null
 */
function snowlight_cdn_load_manifest_raw( string $dir, string $type ): ?array {
	$rel  = 'style' === $type ? 'assets/css-manifest.php' : 'assets/js-manifest.php';
	$path = rtrim( $dir, '/\\' ) . '/' . $rel;
	if ( ! is_file( $path ) || ! is_readable( $path ) ) {
		return null;
	}

	$loaded = include $path;
	if ( is_array( $loaded ) && isset( $loaded['schema'], $loaded['files'] ) && 1 === $loaded['schema'] && is_array( $loaded['files'] ) ) {
		return $loaded;
	}

	return null;
}

/**
 * Computes the SHA-256 hex digest of a local file.
 *
 * @param string $path Absolute readable file path.
 * @return string 64-char lowercase hex or empty string.
 */
function snowlight_cdn_file_sha256( string $path ): string {
	if ( '' === $path || ! is_file( $path ) || ! is_readable( $path ) ) {
		return '';
	}
	$digest = hash_file( 'sha256', $path );
	return ( is_string( $digest ) && 1 === preg_match( '/^[0-9a-f]{64}$/D', $digest ) ) ? $digest : '';
}

/**
 * Formats a verified 64-char lowercase hex SHA-256 digest as a W3C SRI integrity value.
 *
 * @param string $hex_sha256 64-char lowercase hex SHA-256 digest.
 * @return string `sha256-<base64>` or empty string.
 */
function snowlight_cdn_format_sri( string $hex_sha256 ): string {
	if ( 1 !== preg_match( '/^[0-9a-f]{64}$/D', $hex_sha256 ) ) {
		return '';
	}
	$bin = hex2bin( $hex_sha256 );
	if ( false === $bin ) {
		return '';
	}
	return 'sha256-' . base64_encode( $bin );
}

/**
 * Evaluates current static CDN configuration and runtime eligibility.
 * Used both at asset-enqueue time and in the admin Performance status panel.
 *
 * @param string|null $dir_override     Optional theme directory override for testing.
 * @param string|null $version_override Optional theme version override for testing.
 * @return array{mode:string,active:bool,reason:string,version:string,base_url:string}
 */
function snowlight_cdn_status( ?string $dir_override = null, ?string $version_override = null ): array {
	$mode    = snowlight_sanitize_cdn_mode( get_theme_mod( 'snowlight_cdn_mode', 'local' ) );
	$dir     = rtrim( null !== $dir_override ? $dir_override : get_template_directory(), '/\\' );
	$version = null !== $version_override ? $version_override : (string) wp_get_theme( get_template() )->get( 'Version' );

	if ( 'local' === $mode ) {
		return array(
			'mode'     => 'local',
			'active'   => false,
			'reason'   => 'disabled',
			'version'  => $version,
			'base_url' => '',
		);
	}

	if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
		return array(
			'mode'     => $mode,
			'active'   => false,
			'reason'   => 'script_debug',
			'version'  => $version,
			'base_url' => '',
		);
	}

	if ( 'jsdelivr' === $mode ) {
		if ( ! snowlight_cdn_is_stable_semver( $version ) ) {
			return array(
				'mode'     => 'jsdelivr',
				'active'   => false,
				'reason'   => 'unreleased_version',
				'version'  => $version,
				'base_url' => '',
			);
		}

		$is_dev_checkout = file_exists( $dir . '/.git' );
		if ( $is_dev_checkout && ! apply_filters( 'snowlight_cdn_allow_dev_checkout', false, $dir ) ) {
			return array(
				'mode'     => 'jsdelivr',
				'active'   => false,
				'reason'   => 'dev_checkout',
				'version'  => $version,
				'base_url' => '',
			);
		}

		// Official jsDelivr production endpoint only; never fastly/gcore/testing endpoints.
		return array(
			'mode'     => 'jsdelivr',
			'active'   => true,
			'reason'   => 'ready',
			'version'  => $version,
			'base_url' => 'https://cdn.jsdelivr.net/gh/' . SNOWLIGHT_JSDELIVR_REPO . '@v' . $version,
		);
	}

	// Custom HTTPS prefix mode.
	$custom_base = snowlight_sanitize_cdn_custom_base( get_theme_mod( 'snowlight_cdn_custom_base', '' ) );
	if ( '' === $custom_base ) {
		return array(
			'mode'     => 'custom',
			'active'   => false,
			'reason'   => 'invalid_custom_base',
			'version'  => $version,
			'base_url' => '',
		);
	}

	return array(
		'mode'     => 'custom',
		'active'   => true,
		'reason'   => 'ready',
		'version'  => $version,
		'base_url' => $custom_base,
	);
}

/**
 * Resolves a verified CDN delivery descriptor for an eligible non-critical built asset,
 * or returns null so the caller uses the local same-origin asset.
 *
 * @param string $type           'style' or 'script'.
 * @param string $handle         WordPress asset handle.
 * @param string $source_rel     Theme-relative source path (e.g. 'assets/load-more.js').
 * @param string $built_rel      Theme-relative built path (e.g. 'assets/load-more.min.js').
 * @param string $local_url      Resolved same-origin local built URL.
 * @param string $ver            Resolved built version string.
 * @param string $dir            Theme root directory.
 * @param bool   $is_parent_path Whether the asset belongs to the unmodified parent theme path.
 * @return array{cdn_url:string,local_url:string,sri:string,ver:?string,mode:string}|null
 */
function snowlight_cdn_resolve_asset(
	string $type,
	string $handle,
	string $source_rel,
	string $built_rel,
	string $local_url,
	string $ver,
	string $dir,
	bool $is_parent_path = true
): ?array {
	if (
		! $is_parent_path
		|| is_admin()
		|| ( function_exists( 'is_customize_preview' ) && is_customize_preview() )
		|| snowlight_cdn_is_login_request()
	) {
		return null;
	}

	if ( ! in_array( $source_rel, snowlight_cdn_allowed_assets( $type ), true ) ) {
		return null;
	}

	$status = snowlight_cdn_status( $dir );
	if ( empty( $status['active'] ) || '' === $status['base_url'] ) {
		return null;
	}

	$manifest = snowlight_cdn_load_manifest_raw( $dir, $type );
	if ( ! is_array( $manifest ) || ! isset( $manifest['files'][ $source_rel ] ) || ! is_array( $manifest['files'][ $source_rel ] ) ) {
		return null;
	}

	// For jsDelivr, require explicit manifest version matching the stable theme version.
	if ( 'jsdelivr' === $status['mode'] ) {
		if ( ! isset( $manifest['version'] ) || ! is_string( $manifest['version'] ) || $manifest['version'] !== $status['version'] ) {
			return null;
		}
	}

	$entry = $manifest['files'][ $source_rel ];
	if (
		empty( $entry['src_size'] )
		|| ! is_int( $entry['src_size'] )
		|| empty( $entry['src_sha256'] )
		|| ! is_string( $entry['src_sha256'] )
		|| 1 !== preg_match( '/^[0-9a-f]{64}$/D', $entry['src_sha256'] )
	) {
		return null;
	}

	$built_size   = 0;
	$built_sha256 = '';
	if ( 'script' === $type ) {
		$built_size   = isset( $entry['min_size'] ) && is_int( $entry['min_size'] ) ? $entry['min_size'] : 0;
		$built_sha256 = isset( $entry['min_sha256'] ) && is_string( $entry['min_sha256'] ) ? $entry['min_sha256'] : '';
	} else {
		$suffix = substr( $built_rel, strlen( substr( $source_rel, 0, -4 ) ) );
		if ( isset( $entry['variants'][ $suffix ] ) && is_array( $entry['variants'][ $suffix ] ) ) {
			$meta         = $entry['variants'][ $suffix ];
			$built_size   = isset( $meta['size'] ) && is_int( $meta['size'] ) ? $meta['size'] : 0;
			$built_sha256 = isset( $meta['sha256'] ) && is_string( $meta['sha256'] ) ? $meta['sha256'] : '';
		}
	}

	if ( $built_size <= 0 || 1 !== preg_match( '/^[0-9a-f]{64}$/D', $built_sha256 ) ) {
		return null;
	}

	$src_path   = rtrim( $dir, '/\\' ) . '/' . $source_rel;
	$built_path = rtrim( $dir, '/\\' ) . '/' . $built_rel;
	if ( ! is_file( $src_path ) || ! is_readable( $src_path ) || ! is_file( $built_path ) || ! is_readable( $built_path ) ) {
		return null;
	}

	// Verify both source and built files on disk match the manifest SHA-256 exactly.
	// Any local edit, untracked patch, or stale build causes immediate fallback to local.
	if (
		filesize( $src_path ) !== $entry['src_size']
		|| filesize( $built_path ) !== $built_size
		|| ! hash_equals( $entry['src_sha256'], snowlight_cdn_file_sha256( $src_path ) )
		|| ! hash_equals( $built_sha256, snowlight_cdn_file_sha256( $built_path ) )
	) {
		return null;
	}

	$sri = snowlight_cdn_format_sri( $built_sha256 );
	if ( '' === $sri ) {
		return null;
	}

	$cdn_url            = $status['base_url'] . '/' . ltrim( $built_rel, '/' );
	$local_fallback_url = '' !== $ver ? add_query_arg( 'ver', $ver, $local_url ) : $local_url;

	return array(
		'cdn_url'   => $cdn_url,
		'local_url' => $local_fallback_url,
		'sri'       => $sri,
		// jsDelivr URLs are version-pinned via @vX.Y.Z so omitting ?ver keeps canonical immutable URLs.
		'ver'       => 'jsdelivr' === $status['mode'] ? null : $ver,
		'mode'      => $status['mode'],
	);
}

/**
 * Per-request registry of assets actually queued via CDN.
 *
 * @param string      $action 'add', 'get', 'has_any', or 'reset'.
 * @param string      $type   'style' or 'script'.
 * @param string      $handle WordPress asset handle.
 * @param array|null  $entry  Descriptor array when adding.
 * @return mixed
 */
function snowlight_cdn_registry( string $action, string $type = '', string $handle = '', ?array $entry = null ) {
	static $items = array(
		'style'  => array(),
		'script' => array(),
	);

	if ( 'reset' === $action ) {
		$items = array(
			'style'  => array(),
			'script' => array(),
		);
		return null;
	}
	if ( 'add' === $action && isset( $items[ $type ] ) && '' !== $handle && is_array( $entry ) ) {
		$items[ $type ][ $handle ] = $entry;
		return $entry;
	}
	if ( 'get' === $action ) {
		return $items[ $type ][ $handle ] ?? null;
	}
	if ( 'has_any' === $action ) {
		return ! empty( $items['style'] ) || ! empty( $items['script'] );
	}
	return $items;
}

/**
 * Injects W3C SRI `integrity`, `crossorigin="anonymous"`, and same-origin fallback attributes
 * onto CDN-delivered `<script>` tags. Never emits inline `onerror` handlers.
 *
 * @param string $tag    Rendered script tag HTML.
 * @param string $handle Script handle.
 * @param string $src    Enqueued script src URL.
 * @return string
 */
function snowlight_cdn_script_loader_tag( $tag, $handle, $src ) {
	if ( ! is_string( $tag ) || ! is_string( $handle ) || ! is_string( $src ) ) {
		return $tag;
	}
	$entry = snowlight_cdn_registry( 'get', 'script', $handle );
	if ( ! is_array( $entry ) || empty( $entry['cdn_url'] ) || empty( $entry['sri'] ) || empty( $entry['local_url'] ) ) {
		return $tag;
	}
	if ( $src !== $entry['cdn_url'] && 0 !== strpos( $src, $entry['cdn_url'] . '?' ) ) {
		return $tag;
	}
	if ( false !== stripos( $tag, 'integrity=' ) ) {
		return $tag;
	}

	$attrs = sprintf(
		' integrity="%s" crossorigin="anonymous" data-sl-cdn-fallback="%s" data-sl-cdn-handle="%s"',
		esc_attr( $entry['sri'] ),
		esc_url( $entry['local_url'] ),
		esc_attr( $handle )
	);

	return (string) preg_replace( '/<script\b/i', '<script' . $attrs, $tag, 1 );
}
add_filter( 'script_loader_tag', 'snowlight_cdn_script_loader_tag', 20, 3 );

/**
 * Injects W3C SRI `integrity`, `crossorigin="anonymous"`, and same-origin fallback attributes
 * onto CDN-delivered `<link rel="stylesheet">` tags. Never emits inline `onerror` handlers.
 *
 * @param string $html   Rendered link tag HTML.
 * @param string $handle Style handle.
 * @param string $href   Enqueued style href URL.
 * @param string $media  Media attribute.
 * @return string
 */
function snowlight_cdn_style_loader_tag( $html, $handle, $href, $media ) {
	unset( $media );
	if ( ! is_string( $html ) || ! is_string( $handle ) || ! is_string( $href ) ) {
		return $html;
	}
	$entry = snowlight_cdn_registry( 'get', 'style', $handle );
	if ( ! is_array( $entry ) || empty( $entry['cdn_url'] ) || empty( $entry['sri'] ) || empty( $entry['local_url'] ) ) {
		return $html;
	}
	if ( $href !== $entry['cdn_url'] && 0 !== strpos( $href, $entry['cdn_url'] . '?' ) ) {
		return $html;
	}
	if ( false !== stripos( $html, 'integrity=' ) ) {
		return $html;
	}

	$attrs = sprintf(
		' integrity="%s" crossorigin="anonymous" data-sl-cdn-fallback="%s" data-sl-cdn-handle="%s"',
		esc_attr( $entry['sri'] ),
		esc_url( $entry['local_url'] ),
		esc_attr( $handle )
	);

	return (string) preg_replace( '/<link\b/i', '<link' . $attrs, $html, 1 );
}
add_filter( 'style_loader_tag', 'snowlight_cdn_style_loader_tag', 20, 4 );

/**
 * Returns the compact, CSP-friendly capture-phase CDN fallback script source.
 * Uses only same-origin fallback URLs, avoids eval/inline handlers, prevents duplicate retries
 * and double execution, and preserves stylesheet cascade position.
 *
 * @return string
 */
function snowlight_cdn_fallback_script_source(): string {
	return '(function(){if(window.__slCdnFb)return;window.__slCdnFb=1;var seen=Object.create(null);function safeLocal(raw){try{var u=new URL(raw,location.href);return u.origin===location.origin&&(u.protocol==="https:"||u.protocol==="http:")?u.href:"";}catch(e){return "";}}document.addEventListener("error",function(ev){var el=ev&&ev.target;if(!el||!el.getAttribute)return;var tag=el.tagName;if(tag!=="SCRIPT"&&tag!=="LINK")return;var fb=el.getAttribute("data-sl-cdn-fallback");if(!fb||el.getAttribute("data-sl-cdn-retried")==="1")return;var handle=el.getAttribute("data-sl-cdn-handle")||fb;var key=tag+":"+handle;if(seen[key])return;var localUrl=safeLocal(fb);if(!localUrl)return;seen[key]=1;el.setAttribute("data-sl-cdn-retried","1");if(tag==="LINK"){var link=document.createElement("link");link.rel="stylesheet";link.href=localUrl;if(el.media)link.media=el.media;link.setAttribute("data-sl-cdn-recovered","1");if(el.parentNode)el.parentNode.insertBefore(link,el.nextSibling);return;}if(window.__slCdnRan&&window.__slCdnRan[handle])return;var s=document.createElement("script");s.defer=true;s.src=localUrl;s.setAttribute("data-sl-cdn-recovered","1");if(el.parentNode)el.parentNode.insertBefore(s,el.nextSibling);else(document.body||document.head).appendChild(s);},true);})();';
}

/**
 * Prints the capture-phase CDN fallback listener right before enqueued styles/scripts
 * ONLY when at least one asset on the current page is actually being served via CDN.
 */
function snowlight_cdn_print_fallback_script(): void {
	if ( is_admin() || ! snowlight_cdn_registry( 'has_any' ) ) {
		return;
	}
	wp_print_inline_script_tag(
		snowlight_cdn_fallback_script_source(),
		array( 'id' => 'snowlight-cdn-fallback' )
	);
}
add_action( 'wp_head', 'snowlight_cdn_print_fallback_script', 5 );
