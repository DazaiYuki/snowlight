<?php
/**
 * Unified user avatar resolution, third-party avatar plugin detection,
 * and built-in local user avatars.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SNOWLIGHT_LOCAL_AVATAR_META_KEY' ) ) {
	define( 'SNOWLIGHT_LOCAL_AVATAR_META_KEY', '_snowlight_local_avatar' );
}
if ( ! defined( 'SNOWLIGHT_LOCAL_AVATAR_DERIVED_FOR_META' ) ) {
	define( 'SNOWLIGHT_LOCAL_AVATAR_DERIVED_FOR_META', '_snowlight_avatar_derived_for' );
}
if ( ! defined( 'SNOWLIGHT_LOCAL_AVATAR_SOURCE_ID_META' ) ) {
	define( 'SNOWLIGHT_LOCAL_AVATAR_SOURCE_ID_META', '_snowlight_avatar_source_id' );
}

/**
 * Allowed raster MIME map for local user avatars (explicitly excludes SVG).
 *
 * @return array<string, string>
 */
function snowlight_avatar_allowed_mimes(): array {
	return array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'webp'         => 'image/webp',
		'gif'          => 'image/gif',
		'avif'         => 'image/avif',
	);
}

/**
 * Returns the list of well-known WordPress avatar plugins to detect.
 * Extensible via the `snowlight_known_avatar_plugins` filter.
 *
 * @return array<string, array{label:string,classes?:string[],functions?:string[],plugins?:string[]}>
 */
function snowlight_known_avatar_plugins(): array {
	$known = array(
		'simple-local-avatars'  => array(
			'label'     => 'Simple Local Avatars',
			'classes'   => array( 'Simple_Local_Avatars' ),
			'functions' => array( 'get_simple_local_avatar' ),
			'plugins'   => array( 'simple-local-avatars/simple-local-avatars.php' ),
		),
		'one-user-avatar'       => array(
			'label'     => 'One User Avatar / WP User Avatar',
			'classes'   => array( 'WP_User_Avatar', 'WP_User_Avatar_Setup', 'One_User_Avatar' ),
			'functions' => array( 'wpua_has_gravatar', 'get_wp_user_avatar' ),
			'plugins'   => array( 'one-user-avatar/one-user-avatar.php', 'wp-user-avatar/wp-user-avatar.php' ),
		),
		'user-profile-picture'  => array(
			'label'     => 'User Profile Picture',
			'classes'   => array( 'User_Profile_Picture', 'Metronet_Profile_Picture' ),
			'functions' => array( 'mt_profile_img' ),
			'plugins'   => array( 'metronet-profile-picture/metronet-profile-picture.php', 'user-profile-picture/user-profile-picture.php' ),
		),
		'avatar-manager'        => array(
			'label'     => 'Avatar Manager',
			'classes'   => array(),
			'functions' => array( 'avatar_manager_get_avatar' ),
			'plugins'   => array( 'avatar-manager/avatar-manager.php' ),
		),
		'basic-user-avatars'    => array(
			'label'     => 'Basic User Avatars',
			'classes'   => array( 'Basic_User_Avatars', 'basic_user_avatars' ),
			'functions' => array( 'basic_user_avatars' ),
			'plugins'   => array( 'basic-user-avatars/init.php', 'basic-user-avatars/basic-user-avatars.php' ),
		),
		'local-profile-pics'    => array(
			'label'     => 'Local Profile Pics',
			'classes'   => array( 'Local_Profile_Pics' ),
			'functions' => array(),
			'plugins'   => array( 'local-profile-pics/local-profile-pics.php' ),
		),
		'wp-user-profile-avatar' => array(
			'label'     => 'WP User Profile Avatar',
			'classes'   => array( 'WP_User_Profile_Avatar' ),
			'functions' => array( 'get_wpupa_url' ),
			'plugins'   => array( 'wp-user-profile-avatar/wp-user-profile-avatar.php' ),
		),
		'avatar-privacy'        => array(
			'label'     => 'Avatar Privacy',
			'classes'   => array( 'Avatar_Privacy\\Core' ),
			'functions' => array(),
			'plugins'   => array( 'avatar-privacy/avatar-privacy.php' ),
		),
		'buddypress'            => array(
			'label'     => 'BuddyPress',
			'classes'   => array(),
			'functions' => array( 'bp_core_fetch_avatar' ),
			'plugins'   => array( 'buddypress/bp-loader.php' ),
		),
		'ultimate-member'       => array(
			'label'     => 'Ultimate Member',
			'classes'   => array(),
			'functions' => array( 'um_get_user_avatar_url' ),
			'plugins'   => array( 'ultimate-member/ultimate-member.php' ),
		),
		'profilepress'          => array(
			'label'     => 'ProfilePress',
			'classes'   => array(),
			'functions' => array( 'ppress_get_avatar_url' ),
			'plugins'   => array( 'wp-user-avatar/wp-user-avatar.php' ),
		),
	);

	$filtered = apply_filters( 'snowlight_known_avatar_plugins', $known );
	return is_array( $filtered ) ? $filtered : $known;
}

/**
 * Returns active plugin basenames across single-site and multisite installations.
 *
 * @return string[]
 */
function snowlight_active_plugin_basenames(): array {
	// Use Core's valid plugin list, including network activations but excluding stale rows.
	if ( function_exists( 'wp_get_active_and_valid_plugins' ) ) {
		$files = wp_get_active_and_valid_plugins();
		if ( is_multisite() ) $files = array_merge( $files, wp_get_active_network_plugins() );
		return array_values( array_unique( array_map( 'plugin_basename', $files ) ) );
	}
	$active = get_option( 'active_plugins', array() );
	$list   = is_array( $active ) ? array_values( array_filter( $active, 'is_string' ) ) : array();

	if ( function_exists( 'is_multisite' ) && is_multisite() ) {
		$network = get_site_option( 'active_sitewide_plugins', array() );
		if ( is_array( $network ) ) {
			foreach ( array_keys( $network ) as $basename ) {
				if ( is_string( $basename ) ) {
					$list[] = $basename;
				}
			}
		}
	}

	return array_values( array_unique( $list ) );
}

/**
 * Reflects a WordPress hook callback to determine whether it belongs to WordPress core,
 * SnowLight itself, or an external third-party provider.
 *
 * @param callable|mixed $callback Registered hook callback.
 * @return array{file:string,label:string,internal:bool,is_snowlight:bool,is_core:bool}
 */
function snowlight_reflect_avatar_callback( $callback ): array {
	$file     = '';
	$label    = '';
	$internal = false;

	try {
		if ( is_string( $callback ) ) {
			$label = $callback;
			if ( false !== strpos( $callback, '::' ) ) {
				list( $class_name, $method_name ) = explode( '::', $callback, 2 );
				if ( method_exists( $class_name, $method_name ) ) {
					$ref      = new ReflectionMethod( $class_name, $method_name );
					$internal = $ref->isInternal();
					$file     = (string) $ref->getFileName();
				}
			} elseif ( function_exists( $callback ) ) {
				$ref      = new ReflectionFunction( $callback );
				$internal = $ref->isInternal();
				$file     = (string) $ref->getFileName();
			}
		} elseif ( is_array( $callback ) && 2 === count( $callback ) ) {
			$target = $callback[0];
			$method = (string) $callback[1];
			$class  = is_object( $target ) ? get_class( $target ) : ( is_string( $target ) ? $target : '' );
			$label  = '' !== $class ? $class . '::' . $method : $method;
			if ( '' !== $class && method_exists( $target, $method ) ) {
				$ref      = new ReflectionMethod( $target, $method );
				$internal = $ref->isInternal();
				$file     = (string) $ref->getFileName();
			}
		} elseif ( $callback instanceof Closure ) {
			$ref      = new ReflectionFunction( $callback );
			$internal = $ref->isInternal();
			$file     = (string) $ref->getFileName();
			$label    = 'closure@' . basename( $file ) . ':' . $ref->getStartLine();
		} elseif ( is_object( $callback ) && method_exists( $callback, '__invoke' ) ) {
			$ref      = new ReflectionMethod( $callback, '__invoke' );
			$internal = $ref->isInternal();
			$file     = (string) $ref->getFileName();
			$label    = get_class( $callback ) . '::__invoke';
		}
	} catch ( Throwable $e ) {
		// Leave reflection metadata empty on unreflectable callbacks.
	}

	$norm_file = '' !== $file ? wp_normalize_path( $file ) : '';
	$theme_dir = wp_normalize_path( trailingslashit( get_template_directory() ) );

	$is_snowlight = ( 0 === strpos( $label, 'snowlight_' ) )
		|| ( '' !== $norm_file && 0 === strpos( $norm_file, $theme_dir ) );

	$core_prefixes = array();
	if ( defined( 'ABSPATH' ) ) {
		$inc_dir = defined( 'WPINC' ) ? WPINC : 'wp-includes';
		$core_prefixes[] = wp_normalize_path( trailingslashit( ABSPATH . $inc_dir ) );
		$core_prefixes[] = wp_normalize_path( trailingslashit( ABSPATH . 'wp-admin' ) );
	}

	$is_core = false;
	if ( '' !== $norm_file ) {
		foreach ( $core_prefixes as $prefix ) {
			if ( 0 === strpos( $norm_file, $prefix ) ) {
				$is_core = true;
				break;
			}
		}
	}

	return array(
		'file'         => $norm_file,
		'label'        => $label,
		'internal'     => $internal,
		'is_snowlight' => $is_snowlight,
		'is_core'      => $is_core,
	);
}

/**
 * WPJAM Basic bundles a mixed avatar metadata / Gravatar acceleration hook.
 * Recognize only its official avatar_data wrapper and its nested URL rewrite;
 * never blanket-ignore WPJAM hooks or suppress genuine avatar providers.
 */
function snowlight_wpjam_avatar_hook_kind( string $hook, $callback, array $info ): string {
	if ( ! defined( 'WPJAM_BASIC_PLUGIN_DIR' ) || ! class_exists( 'WPJAM_Basic', false ) ) {
		return '';
	}
	$root = realpath( WPJAM_BASIC_PLUGIN_DIR );
	$file = ! empty( $info['file'] ) ? realpath( $info['file'] ) : false;
	if ( false === $root || false === $file ) {
		return '';
	}
	$root = rtrim( wp_normalize_path( $root ), '/' ) . '/';
	$file = wp_normalize_path( $file );
	try {
		$method = new ReflectionMethod( 'WPJAM_Basic', 'avatar_data' );
		if ( wp_normalize_path( (string) realpath( $method->getFileName() ) ) !== $root . 'components/wpjam-basic.php' ) {
			return '';
		}
		if ( 'get_avatar_url' === $hook && $callback instanceof Closure && $file === $root . 'components/wpjam-basic.php' ) {
			$ref = new ReflectionFunction( $callback );
			$scope = $ref->getClosureScopeClass();
			if ( $scope && 'WPJAM_Basic' === $scope->getName()
				&& $ref->getStartLine() >= $method->getStartLine() && $ref->getEndLine() <= $method->getEndLine() ) {
				return 'mirror';
			}
		}
		if ( 'pre_get_avatar_data' !== $hook ) {
			return '';
		}
		if ( 'WPJAM_Basic::avatar_data' === $info['label'] && $file === $root . 'components/wpjam-basic.php' ) {
			return 'meta';
		}
		if ( is_object( $callback ) && 'WPJAM_Hook' === get_class( $callback ) && $file === $root . 'includes/class-wpjam-api.php' ) {
			// Read the wrapper's stored arguments without invoking plugin callbacks.
			$property = new ReflectionProperty( $callback, 'args' );
			$property->setAccessible( true );
			$args = $property->getValue( $callback );
			$target = is_array( $args ) ? ( $args['callback'] ?? null ) : null;
			if ( ( $args['op'] ?? null ) === '+' && ( $target === array( 'WPJAM_Basic', 'avatar_data' ) || 'WPJAM_Basic::avatar_data' === $target ) ) {
				return 'meta';
			}
		}
	} catch ( Throwable $e ) {
		// Changed plugin internals: keep the usual external-provider handling.
	}
	return '';
}

/** True only if the verified, mixed WPJAM avatar callback is actually installed. */
function snowlight_wpjam_avatar_meta_active(): bool {
	global $wp_filter;
	if ( ! defined( 'WPJAM_BASIC_PLUGIN_DIR' ) || ! isset( $wp_filter['pre_get_avatar_data'] ) ) {
		return false;
	}
	$hook = $wp_filter['pre_get_avatar_data'];
	$groups = is_object( $hook ) && isset( $hook->callbacks ) ? $hook->callbacks : $hook;
	foreach ( (array) $groups as $callbacks ) {
		foreach ( (array) $callbacks as $entry ) {
			if ( is_array( $entry ) && isset( $entry['function'] )
				&& 'meta' === snowlight_wpjam_avatar_hook_kind( 'pre_get_avatar_data', $entry['function'], snowlight_reflect_avatar_callback( $entry['function'] ) ) ) {
				return true;
			}
		}
	}
	return false;
}

/** WPJAM can provide an existing avatar for a particular user/comment, not every user. */
function snowlight_wpjam_has_avatar_meta( $identifier ): bool {
	if ( ! snowlight_wpjam_avatar_meta_active() ) {
		return false;
	}
	if ( $identifier instanceof WP_Comment ) {
		$comment_avatar = get_comment_meta( $identifier->comment_ID, 'avatarurl', true );
		if ( is_string( $comment_avatar ) && '' !== trim( $comment_avatar ) ) {
			return true;
		}
	}
	$user_id = snowlight_avatar_verified_user_id( $identifier );
	$avatar = $user_id > 0 ? get_user_meta( $user_id, 'avatarurl', true ) : '';
	return is_string( $avatar ) && '' !== trim( $avatar );
}

/** Preserve the historical native setting as local-first with WordPress fallback. */
function snowlight_avatar_source_mode(): string {
	$mode = get_theme_mod( 'snowlight_registered_avatar_source', 'prefer_local' );
	return in_array( $mode, array( 'prefer_local', 'gravatar', 'local' ), true ) ? $mode : 'prefer_local';
}

/**
 * Finds external (non-core, non-SnowLight) callbacks registered on the specified avatar hooks.
 *
 * @param string[] $hooks Hook names to inspect.
 * @return array{hook:string,label:string,file:string}|null
 */
function snowlight_find_external_avatar_hook( array $hooks ): ?array {
	global $wp_filter;
	if ( ! is_array( $wp_filter ) ) {
		return null;
	}

	$ignored = apply_filters( 'snowlight_ignored_avatar_hook_callbacks', array() );
	if ( ! is_array( $ignored ) ) {
		$ignored = array();
	}

	foreach ( $hooks as $hook ) {
		if ( ! isset( $wp_filter[ $hook ] ) ) {
			continue;
		}
		$hook_obj  = $wp_filter[ $hook ];
		$callbacks = array();
		if ( is_object( $hook_obj ) && isset( $hook_obj->callbacks ) && is_array( $hook_obj->callbacks ) ) {
			$callbacks = $hook_obj->callbacks;
		} elseif ( is_array( $hook_obj ) ) {
			$callbacks = $hook_obj;
		}

		foreach ( $callbacks as $priority_group ) {
			if ( ! is_array( $priority_group ) ) {
				continue;
			}
			foreach ( $priority_group as $entry ) {
				if ( ! is_array( $entry ) || ! isset( $entry['function'] ) ) {
					continue;
				}
				$info = snowlight_reflect_avatar_callback( $entry['function'] );
				if ( '' !== snowlight_wpjam_avatar_hook_kind( $hook, $entry['function'], $info ) ) {
					continue;
				}
				if ( $info['is_snowlight'] || $info['is_core'] || $info['internal'] ) {
					continue;
				}
				if ( '' !== $info['label'] && in_array( $info['label'], $ignored, true ) ) {
					continue;
				}
				if ( '' === $info['file'] && '' === $info['label'] ) {
					continue;
				}
				return array(
					'hook'  => $hook,
					'label' => $info['label'],
					'file'  => $info['file'],
				);
			}
		}
	}

	return null;
}

/**
 * Detects whether an active third-party avatar plugin or external avatar provider is present.
 * Never misclassifies WordPress core default hooks or SnowLight's own hooks.
 * Extensible via `snowlight_known_avatar_plugins`, `snowlight_ignored_avatar_hook_callbacks`,
 * and `snowlight_has_external_avatar_plugin`.
 *
 * @return array{detected:bool,source:string,name:string}
 */
function snowlight_detect_external_avatar_provider(): array {
	$result = array(
		'detected' => false,
		'source'   => '',
		'name'     => '',
	);

	$active_plugins = snowlight_active_plugin_basenames();
	foreach ( snowlight_known_avatar_plugins() as $slug => $spec ) {
		if ( ! is_array( $spec ) ) {
			continue;
		}
		$label = isset( $spec['label'] ) && is_string( $spec['label'] ) ? $spec['label'] : (string) $slug;

		if ( ! empty( $spec['classes'] ) && is_array( $spec['classes'] ) ) {
			foreach ( $spec['classes'] as $class_name ) {
				if ( is_string( $class_name ) && '' !== $class_name && class_exists( $class_name, false ) ) {
					$result = array(
						'detected' => true,
						'source'   => 'plugin:' . $slug,
						'name'     => $label,
					);
					break 2;
				}
			}
		}

		if ( ! empty( $spec['functions'] ) && is_array( $spec['functions'] ) ) {
			foreach ( $spec['functions'] as $func_name ) {
				if ( is_string( $func_name ) && '' !== $func_name && function_exists( $func_name ) ) {
					$result = array(
						'detected' => true,
						'source'   => 'plugin:' . $slug,
						'name'     => $label,
					);
					break 2;
				}
			}
		}

		if ( ! empty( $spec['plugins'] ) && is_array( $spec['plugins'] ) && ! empty( $active_plugins ) ) {
			foreach ( $spec['plugins'] as $basename ) {
				if ( is_string( $basename ) && in_array( $basename, $active_plugins, true ) ) {
					$result = array(
						'detected' => true,
						'source'   => 'plugin:' . $slug,
						'name'     => $label,
					);
					break 2;
				}
			}
		}
	}

	if ( ! $result['detected'] ) {
		$hook_match = snowlight_find_external_avatar_hook(
			array( 'pre_get_avatar', 'pre_get_avatar_data', 'get_avatar_data', 'get_avatar_url', 'get_avatar' )
		);
		if ( null !== $hook_match ) {
			$result = array(
				'detected' => true,
				'source'   => 'hook:' . $hook_match['hook'],
				'name'     => '' !== $hook_match['label'] ? $hook_match['label'] : $hook_match['hook'],
			);
		}
	}

	$filtered = (bool) apply_filters( 'snowlight_has_external_avatar_plugin', $result['detected'], $result );
	if ( $filtered !== $result['detected'] ) {
		$result['detected'] = $filtered;
		if ( $filtered && '' === $result['source'] ) {
			$result['source'] = 'filter';
			$result['name']   = __( '第三方头像提供者', 'snowlight' );
		} elseif ( ! $filtered ) {
			$result['source'] = '';
			$result['name']   = '';
		}
	}

	return $result;
}

/**
 * Convenience boolean wrapper for external avatar plugin detection.
 *
 * @return bool
 */
function snowlight_has_external_avatar_plugin(): bool {
	$info = snowlight_detect_external_avatar_provider();
	return ! empty( $info['detected'] );
}

/**
 * Parses an HTTP(S) origin with normalized port.
 *
 * @param string $url Candidate URL.
 * @return array{scheme:string,host:string,port:int,path:string}|null
 */
function snowlight_avatar_parse_origin( string $url ): ?array {
	if ( '' === $url || 1 === preg_match( '/[\x00-\x20\x7f]/', $url ) ) {
		return null;
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return null;
	}
	$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
	$host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
	if ( ( 'http' !== $scheme && 'https' !== $scheme ) || '' === $host ) {
		return null;
	}
	$port = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
	if ( $port < 1 || $port > 65535 ) {
		return null;
	}
	return array(
		'scheme' => $scheme,
		'host'   => $host,
		'port'   => $port,
		'path'   => isset( $parts['path'] ) ? (string) $parts['path'] : '/',
	);
}

/**
 * Returns same-origin uploads origin and base path for validating local avatar URLs.
 *
 * @return array{origin:array{scheme:string,host:string,port:int,path:string},uploads_path:string}|null
 */
function snowlight_avatar_uploads_context(): ?array {
	$home_origin = snowlight_avatar_parse_origin( home_url( '/' ) );
	if ( null === $home_origin ) {
		return null;
	}
	// A media CDN may filter baseurl/url while leaving the real uploads directory intact.
	// Use the native WordPress mapping as a fallback, never invent a URL from a CDN host.
	// _wp_upload_dir honors the site's configured upload path, constants and multisite layout.
	$filtered = wp_get_upload_dir();
	$native   = function_exists( '_wp_upload_dir' ) ? _wp_upload_dir() : null;
	foreach ( array( $filtered, $native ) as $uploads_dir ) {
		if ( ! is_array( $uploads_dir ) || ! empty( $uploads_dir['error'] ) || empty( $uploads_dir['baseurl'] ) || ! is_string( $uploads_dir['baseurl'] ) || empty( $uploads_dir['basedir'] ) || ! is_string( $uploads_dir['basedir'] ) ) {
			continue;
		}
		$baseurl = rtrim( $uploads_dir['baseurl'], '/' );
		$parts = wp_parse_url( $baseurl );
		$uploads_origin = snowlight_avatar_parse_origin( $baseurl );
		if ( null === $uploads_origin || ! is_array( $parts ) || isset( $parts['query'] ) || isset( $parts['fragment'] )
			|| $home_origin['scheme'] !== $uploads_origin['scheme'] || $home_origin['host'] !== $uploads_origin['host'] || $home_origin['port'] !== $uploads_origin['port']
			|| preg_match( '~[\\\\%?#"\x27<>]~', $baseurl ) ) {
			continue;
		}
		$path = rtrim( $uploads_origin['path'], '/' ) . '/';
		if ( strpos( $path, '//' ) !== false || preg_match( '~/(?:\.{1,2})(?:/|$)~', $path ) ) {
			continue;
		}
		return array(
			'origin'       => $uploads_origin,
			'uploads_path' => $path,
			'baseurl'      => $baseurl,
			'basedir'      => $uploads_dir['basedir'],
		);
	}
	return null;
}

/**
 * Validates that a URL points strictly to a same-origin raster image under the site's uploads directory.
 * Rejects queries, fragments, percent-encoding, traversal segments, SVG, and non-raster files.
 *
 * @param mixed $url Candidate avatar URL.
 * @return string Validated URL or empty string.
 */
function snowlight_validate_local_avatar_url( $url ): string {
	$ctx = snowlight_avatar_uploads_context();
	if ( null === $ctx || ! is_string( $url ) || '' === $url ) {
		return '';
	}
	if (
		false !== strpos( $url, '?' )
		|| false !== strpos( $url, '#' )
		|| false !== strpos( $url, '\\' )
		|| false !== strpos( $url, '%' )
		|| 1 === preg_match( '/["\'<>]/', $url )
	) {
		return '';
	}

	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		return '';
	}

	$parsed = snowlight_avatar_parse_origin( $url );
	$origin = $ctx['origin'];
	if (
		null === $parsed
		|| $parsed['scheme'] !== $origin['scheme']
		|| $parsed['host'] !== $origin['host']
		|| $parsed['port'] !== $origin['port']
	) {
		return '';
	}

	$uploads_path = $ctx['uploads_path'];
	$path         = $parsed['path'];
	if ( 0 !== strpos( $path, $uploads_path ) || strlen( $path ) <= strlen( $uploads_path ) ) {
		return '';
	}

	$check = $path;
	for ( $i = 0; $i < 3; $i++ ) {
		if ( false !== strpos( $check, '\\' ) || false !== strpos( $check, "\0" ) ) {
			return '';
		}
		foreach ( explode( '/', ltrim( $check, '/' ) ) as $seg ) {
			if ( '' === $seg || '.' === $seg || '..' === $seg ) {
				return '';
			}
		}
		$decoded = rawurldecode( $check );
		if ( $decoded === $check ) {
			break;
		}
		$check = $decoded;
	}

	$filename = (string) pathinfo( $path, PATHINFO_FILENAME );
	$ext      = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
	if ( '' === $filename || ! in_array( $ext, array( 'png', 'jpg', 'jpeg', 'webp', 'gif', 'avif' ), true ) ) {
		return '';
	}

	return $url;
}

/**
 * Verifies a local file resides strictly inside uploads basedir and has a valid raster MIME.
 *
 * @param string $file_path Absolute path to local file.
 * @return bool
 */
function snowlight_validate_local_avatar_file( string $file_path ): bool {
	if ( '' === $file_path || ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
		return false;
	}

	$uploads = snowlight_avatar_uploads_context();
	if ( ! is_array( $uploads ) || empty( $uploads['basedir'] ) ) {
		return false;
	}

	$base_real = realpath( (string) $uploads['basedir'] );
	$file_real = realpath( $file_path );
	if ( false === $base_real || false === $file_real ) {
		return false;
	}

	$base_prefix = rtrim( str_replace( '\\', '/', $base_real ), '/' ) . '/';
	$file_norm   = str_replace( '\\', '/', $file_real );
	if ( 0 !== strpos( $file_norm, $base_prefix ) ) {
		return false;
	}

	$allowed_map   = snowlight_avatar_allowed_mimes();
	$allowed_mimes = array_values( $allowed_map );
	$checked       = wp_check_filetype_and_ext( $file_real, wp_basename( $file_real ), $allowed_map );

	if (
		! is_array( $checked )
		|| empty( $checked['ext'] )
		|| empty( $checked['type'] )
		|| ! in_array( $checked['type'], $allowed_mimes, true )
	) {
		return false;
	}

	if ( function_exists( 'wp_get_image_mime' ) ) {
		$detected = wp_get_image_mime( $file_real );
		if ( ! is_string( $detected ) || ! in_array( $detected, $allowed_mimes, true ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Resolve a same-origin image URL from a verified local file and WordPress's
 * actual uploads filesystem/URL mapping. Never use a rewritten attachment URL,
 * reconstruct a URL from an external host, or fetch a remote file.
 */
function snowlight_avatar_local_file_url( string $file_path ): string {
	if ( ! snowlight_validate_local_avatar_file( $file_path ) ) {
		return '';
	}
	$context = snowlight_avatar_uploads_context();
	$base = $context ? realpath( $context['basedir'] ) : false;
	$file = realpath( $file_path );
	if ( false === $base || false === $file ) {
		return '';
	}
	$prefix = rtrim( wp_normalize_path( $base ), '/' ) . '/';
	$normalized = wp_normalize_path( $file );
	if ( 0 !== strpos( $normalized, $prefix ) ) {
		return '';
	}
	$relative = substr( $normalized, strlen( $prefix ) );
	if ( '' === $relative || preg_match( '~[\x00-\x20\x7f%?#"\x27<>\\\\]~', $relative ) ) {
		return '';
	}
	return snowlight_validate_local_avatar_url( $context['baseurl'] . '/' . $relative );
}

/** Prefer verified local generated sizes, then the original local attachment. */
function snowlight_avatar_attachment_local_url( int $attachment_id, array $sizes = array() ): string {
	$file = get_attached_file( $attachment_id, true );
	if ( ! is_string( $file ) || '' === snowlight_avatar_local_file_url( $file ) ) {
		return '';
	}
	$metadata = wp_get_attachment_metadata( $attachment_id );
	foreach ( $sizes as $size ) {
		if ( 'full' === $size ) {
			return snowlight_avatar_local_file_url( $file );
		}
		$name = is_array( $metadata ) ? ( $metadata['sizes'][ $size ]['file'] ?? '' ) : '';
		if ( ! is_string( $name ) || '' === $name || wp_basename( $name ) !== $name || false !== strpos( $name, '\\\\' ) ) {
			continue;
		}
		$url = snowlight_avatar_local_file_url( dirname( $file ) . DIRECTORY_SEPARATOR . $name );
		if ( '' !== $url ) {
			return $url;
		}
	}
	return snowlight_avatar_local_file_url( $file );
}

/**
 * Parses a strict positive integer ID, rejecting floats, whitespace, and malformed strings.
 *
 * @param mixed $value Candidate ID.
 * @return int
 */
function snowlight_parse_positive_int( $value ): int {
	if ( is_int( $value ) ) {
		return $value > 0 ? $value : 0;
	}
	if ( is_string( $value ) && 1 === preg_match( '/^[1-9][0-9]{0,18}$/D', $value ) ) {
		$id = (int) $value;
		return ( $id > 0 && (string) $id === $value ) ? $id : 0;
	}
	return 0;
}

/**
 * Validates that an attachment ID is a live, publicly readable, local raster image inside uploads.
 *
 * @param mixed $value            Candidate attachment ID.
 * @param bool  $require_read_cap Whether to also enforce `current_user_can( 'read_post', $id )`.
 * @return int Valid attachment ID or 0.
 */
function snowlight_validate_local_avatar_attachment( $value, bool $require_read_cap = false ): int {
	$attachment_id = snowlight_parse_positive_int( $value );
	if ( $attachment_id <= 0 ) {
		return 0;
	}

	$post = get_post( $attachment_id );
	if (
		! ( $post instanceof WP_Post )
		|| 'attachment' !== $post->post_type
		|| ! in_array( $post->post_status, array( 'inherit', 'publish' ), true )
		|| ! empty( $post->post_password )
	) {
		return 0;
	}

	if ( $require_read_cap && ! current_user_can( 'read_post', $attachment_id ) ) {
		return 0;
	}

	if ( (int) $post->post_parent > 0 ) {
		$parent = get_post( (int) $post->post_parent );
		if (
			! ( $parent instanceof WP_Post )
			|| 'publish' !== $parent->post_status
			|| ! empty( $parent->post_password )
			|| ! is_post_type_viewable( $parent->post_type )
		) {
			return 0;
		}
	}

	$allowed_mimes = array_values( snowlight_avatar_allowed_mimes() );
	$post_mime     = get_post_mime_type( $attachment_id );
	if ( ! is_string( $post_mime ) || ! in_array( $post_mime, $allowed_mimes, true ) ) {
		return 0;
	}

	$attached_file = get_attached_file( $attachment_id, true );
	if ( ! is_string( $attached_file ) || ! snowlight_validate_local_avatar_file( $attached_file ) ) {
		return 0;
	}

	$url = snowlight_avatar_local_file_url( $attached_file );
	if ( '' === $url ) {
		return 0;
	}

	$width  = 0;
	$height = 0;
	$meta   = wp_get_attachment_metadata( $attachment_id );
	if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		$width  = (int) $meta['width'];
		$height = (int) $meta['height'];
	} elseif ( function_exists( 'wp_getimagesize' ) ) {
		$size_info = wp_getimagesize( $attached_file );
		if ( is_array( $size_info ) && ! empty( $size_info[0] ) && ! empty( $size_info[1] ) ) {
			$width  = (int) $size_info[0];
			$height = (int) $size_info[1];
		}
	}

	if ( $width < 1 || $height < 1 || $width > 16000 || $height > 16000 ) {
		return 0;
	}

	return $attachment_id;
}

/**
 * Returns the validated SnowLight local avatar attachment ID stored for a registered user.
 *
 * @param int $user_id WordPress user ID.
 * @return int Attachment ID or 0.
 */
function snowlight_get_local_user_avatar_id( int $user_id ): int {
	if ( $user_id <= 0 ) {
		return 0;
	}
	$raw = get_user_meta( $user_id, SNOWLIGHT_LOCAL_AVATAR_META_KEY, true );
	return snowlight_validate_local_avatar_attachment( $raw, false );
}

/**
 * Returns the validated same-origin URL for a user's SnowLight local avatar attachment.
 *
 * @param int $user_id WordPress user ID.
 * @param int $size    Desired pixel size.
 * @return string
 */
function snowlight_get_local_user_avatar_url( int $user_id, int $size = 96 ): string {
	$attachment_id = snowlight_get_local_user_avatar_id( $user_id );
	if ( $attachment_id <= 0 ) {
		return '';
	}

	$candidates = $size <= 150
		? array( 'thumbnail', 'medium', 'full' )
		: array( 'medium', 'full', 'thumbnail' );

	return snowlight_avatar_attachment_local_url( $attachment_id, $candidates );
}

/**
 * Extracts a verified user ID from a WordPress avatar identifier.
 * Never resolves an unverified raw email string or guest comment email.
 *
 * @param mixed $id_or_email Identifier passed to WordPress avatar hooks.
 * @return int Registered user ID or 0.
 */
function snowlight_avatar_verified_user_id( $id_or_email ): int {
	if ( is_int( $id_or_email ) ) {
		return $id_or_email > 0 ? $id_or_email : 0;
	}
	if ( is_string( $id_or_email ) && 1 === preg_match( '/^[1-9][0-9]{0,18}$/D', $id_or_email ) ) {
		return (int) $id_or_email;
	}
	if ( $id_or_email instanceof WP_User ) {
		return max( 0, (int) $id_or_email->ID );
	}
	if ( $id_or_email instanceof WP_Post ) {
		return max( 0, (int) $id_or_email->post_author );
	}
	if ( $id_or_email instanceof WP_Comment ) {
		return max( 0, (int) $id_or_email->user_id );
	}
	return 0;
}

/**
 * Injects SnowLight's built-in local user avatar into WordPress avatar data
 * only when no external avatar plugin is active and the identifier maps to a verified user ID.
 *
 * @param array $args        Avatar arguments.
 * @param mixed $id_or_email Avatar identifier.
 * @return array
 */
function snowlight_pre_get_avatar_data_local( $args, $id_or_email ) {
	if ( ! is_array( $args ) || 'gravatar' === snowlight_avatar_source_mode() || snowlight_has_external_avatar_plugin() || snowlight_wpjam_has_avatar_meta( $id_or_email ) ) {
		return $args;
	}

	if ( ! empty( $args['url'] ) ) {
		return $args;
	}

	$user_id = snowlight_avatar_verified_user_id( $id_or_email );
	if ( $user_id <= 0 ) {
		return $args;
	}

	$size = isset( $args['size'] ) ? max( 16, min( 512, (int) $args['size'] ) ) : 96;
	$url  = snowlight_get_local_user_avatar_url( $user_id, $size );
	if ( '' !== $url ) {
		$args['url']          = $url;
		$args['found_avatar'] = true;
	}

	return $args;
}
add_filter( 'pre_get_avatar_data', 'snowlight_pre_get_avatar_data_local', 10, 2 );

/**
 * Extracts a safe `src` attribute from an `<img>` tag produced by a legacy `get_avatar` plugin filter.
 *
 * @param string $html Avatar HTML markup.
 * @return string
 */
function snowlight_extract_avatar_img_src( string $html ): string {
	if ( '' === $html || false === stripos( $html, '<img' ) ) {
		return '';
	}
	if ( 1 === preg_match( '/<img\b[^>]*\bsrc\s*=\s*(?:"([^"]+)"|\'([^\']+)\')/i', $html, $matches ) ) {
		$raw = '' !== $matches[1] ? $matches[1] : ( $matches[2] ?? '' );
		return html_entity_decode( trim( $raw ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
	return '';
}

/**
 * Validates an avatar URL under the current registered-avatar source mode.
 *
 * @param mixed $url            Candidate URL.
 * @param bool  $allow_external Whether external HTTPS URLs are permitted (`native` mode).
 * @return string
 */
function snowlight_validate_resolved_avatar_url( $url, bool $allow_external ): string {
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}

	$local = snowlight_validate_local_avatar_url( $url );
	if ( '' !== $local ) {
		return $local;
	}

	if ( $allow_external && function_exists( 'snowlight_gallery_external_url' ) ) {
		return snowlight_gallery_external_url( $url );
	}

	return '';
}

/**
 * Resolves a registered user's frontend avatar URL consistently across all theme locations:
 * header account, single author header/bio, author archive, post cards, and registered comments.
 *
 * Priority:
 * 1. Active third-party avatar plugin (via `pre_get_avatar_data`, `get_avatar_data`, `get_avatar_url`, or `get_avatar`).
 * 2. SnowLight built-in local user avatar (only when no third-party plugin is active).
 * 3. WordPress native avatar (when mode is `native`), including existing plugin filters.
 * 4. Empty string (caller displays safe initial / local SVG fallback).
 *
 * @param int   $user_id WordPress user ID.
 * @param int   $size    Desired pixel size.
 * @param array $options Optional overrides (`default` string).
 * @return string
 */
function snowlight_get_user_avatar_url( int $user_id, int $size = 64, array $options = array() ): string {
	static $resolving = false;

	if ( $user_id <= 0 || ! get_option( 'show_avatars' ) ) {
		return '';
	}

	$size           = $size > 0 ? min( 256, $size ) : 64;
	$mode = snowlight_avatar_source_mode();
	$allow_external = 'local' !== $mode;
	$default        = isset( $options['default'] ) && is_string( $options['default'] ) && '' !== $options['default']
		? $options['default']
		: ( $allow_external ? (string) get_option( 'avatar_default', 'mystery' ) : 'blank' );

	$has_external_plugin = snowlight_has_external_avatar_plugin();
	$has_wpjam_avatar = snowlight_wpjam_has_avatar_meta( $user_id );
	$has_local_avatar = 'gravatar' !== $mode && ! $has_external_plugin && snowlight_get_local_user_avatar_id( $user_id ) > 0;

	// In local-only mode without an active plugin or built-in local avatar, skip calling external avatar generation.
	if ( ! $allow_external && ! $has_external_plugin && ! $has_wpjam_avatar && ! $has_local_avatar ) {
		return '';
	}

	$url = get_avatar_url(
		$user_id,
		array(
			'size'    => $size,
			'default' => $default,
		)
	);

	// Support legacy plugins that filter only `pre_get_avatar` / `get_avatar` HTML and not `get_avatar_url`.
	if (
		! $resolving
		&& $has_external_plugin
		&& null !== snowlight_find_external_avatar_hook( array( 'pre_get_avatar', 'get_avatar' ) )
		&& '' === snowlight_validate_local_avatar_url( $url )
	) {
		$resolving = true;
		try {
			$html = get_avatar( $user_id, $size, $default, '', array( 'size' => $size ) );
			if ( is_string( $html ) && '' !== $html ) {
				$html_src = snowlight_extract_avatar_img_src( $html );
				if ( '' !== $html_src ) {
					$html_valid = snowlight_validate_resolved_avatar_url( $html_src, $allow_external );
					if ( '' !== $html_valid ) {
						return $html_valid;
					}
				}
			}
		} finally {
			$resolving = false;
		}
	}

	return snowlight_validate_resolved_avatar_url( $url, $allow_external );
}

/**
 * Follow WordPress's comment avatar path in both native-enabled modes, including
 * approved guests and per-comment plugin metadata. The local-only mode never
 * returns an external URL; a guest's unverified email never resolves our user meta.
 */
function snowlight_get_comment_avatar_url( $comment, int $size = 64 ): string {
	if ( ! ( $comment instanceof WP_Comment ) || ! get_option( 'show_avatars' ) || '1' !== (string) $comment->comment_approved ) {
		return '';
	}
	$comment_type = isset( $comment->comment_type ) ? (string) $comment->comment_type : '';
	$user_id = isset( $comment->user_id ) ? (int) $comment->user_id : 0;
	if ( ! in_array( $comment_type, array( '', 'comment' ), true ) || $user_id < 0 ) {
		return '';
	}
	$mode = snowlight_avatar_source_mode();
	$allow_external = 'local' !== $mode;
	$has_provider = snowlight_has_external_avatar_plugin() || snowlight_wpjam_has_avatar_meta( $comment );
	$has_local = $user_id > 0 && 'gravatar' !== $mode && snowlight_get_local_user_avatar_id( $user_id ) > 0;
	if ( ! $allow_external && ! $has_provider && ! $has_local ) {
		return '';
	}
	$url = get_avatar_url( $comment, array( 'size' => $size > 0 ? min( 256, $size ) : 64, 'default' => '404' ) );
	$resolved = snowlight_validate_resolved_avatar_url( $url, $allow_external );

	// Native Gravatar from a guest email is allowed, but WordPress or another
	// filter must not turn it into the verified user's SnowLight local image.
	if ( 0 === $user_id && '' !== snowlight_validate_local_avatar_url( $resolved )
		&& is_string( $comment->comment_author_email ) && '' !== trim( $comment->comment_author_email ) ) {
		$matching_user = get_user_by( 'email', $comment->comment_author_email );
		if ( $matching_user instanceof WP_User ) {
			$local_id = snowlight_get_local_user_avatar_id( (int) $matching_user->ID );
			if ( $local_id > 0 ) {
				foreach ( array( 'thumbnail', 'medium', 'full' ) as $image_size ) {
					if ( $resolved === snowlight_avatar_attachment_local_url( $local_id, array( $image_size ) ) ) {
						// Explicit, trusted per-comment metadata is not an email-based lookup.
						$explicit = snowlight_wpjam_avatar_meta_active() ? get_comment_meta( $comment->comment_ID, 'avatarurl', true ) : '';
						if ( ! is_string( $explicit ) || '' === trim( $explicit ) ) {
							return '';
						}
					}
				}
			}
		}
	}
	return $resolved;
}
