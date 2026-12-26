<?php
/**
 * Snowlight theme functions and definitions.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/palettes.php';
require_once get_template_directory() . '/inc/comment-device.php';
require_once get_template_directory() . '/inc/reader-count.php';
require_once get_template_directory() . '/inc/image-viewer.php';
require_once get_template_directory() . '/inc/ai-secret.php';
require_once get_template_directory() . '/inc/comment-captcha.php';
require_once get_template_directory() . '/inc/click-check.php';
require_once get_template_directory() . '/inc/login-design.php';
require_once get_template_directory() . '/inc/login-guard.php';
require_once get_template_directory() . '/inc/login-captcha.php';
require_once get_template_directory() . '/inc/login-captcha-ui.php';
require_once get_template_directory() . '/inc/passkeys.php';
require_once get_template_directory() . '/inc/passkey-ui.php';
require_once get_template_directory() . '/inc/ai-editor.php';
require_once get_template_directory() . '/inc/ai-summary.php';
require_once get_template_directory() . '/inc/ai-annotations.php';
if ( is_admin() ) {
    require_once get_template_directory() . '/inc/admin-settings.php';
    require_once get_template_directory() . '/inc/settings-backup.php';
    require_once get_template_directory() . '/inc/settings-share.php';
    require_once get_template_directory() . '/inc/ai-summary-admin.php';
    require_once get_template_directory() . '/inc/ai-manage.php';
    require_once get_template_directory() . '/inc/user-avatar-admin.php';
}
require_once get_template_directory() . '/inc/hero-styles.php';
require_once get_template_directory() . '/inc/hero-options.php';
require_once get_template_directory() . '/inc/gallery.php';
require_once get_template_directory() . '/inc/showcase.php';
require_once get_template_directory() . '/inc/static-cdn.php';

/** The front-end account menu already offers dashboard and logout. Preserve the toolbar in wp-admin. */
add_filter( 'show_admin_bar', static function ( $show ) {
    if ( is_admin() || is_customize_preview() ) return $show;
    return get_theme_mod( 'snowlight_show_front_admin_bar', false ) ? $show : false;
}, 20 );

/** Use the native site icon as a display-only fallback; never write a custom logo setting. */
function snowlight_sanitize_registered_avatar_source( $value ) {
    return is_string( $value ) && in_array( $value, array( 'gravatar', 'local' ), true ) ? $value : 'prefer_local';
}

require_once get_template_directory() . '/inc/avatars.php';

function snowlight_inherited_site_icon_id() {
    if ( ! get_theme_mod( 'snowlight_use_site_icon_as_logo', true ) ) return 0;
    $id = absint( get_option( 'site_icon', 0 ) );
    return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

require_once get_template_directory() . '/inc/theme-updates.php';

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 */
function snowlight_content_width() {
	$GLOBALS['content_width'] = 720;
}
add_action( 'after_setup_theme', 'snowlight_content_width', 0 );

/**
 * Sets up theme defaults and registers support for various WordPress features.
 */
function snowlight_setup() {
	load_theme_textdomain( 'snowlight', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary' => esc_html__( '主导航', 'snowlight' ),
			'footer'  => esc_html__( '页脚导航', 'snowlight' ),
		)
	);
}
add_action( 'after_setup_theme', 'snowlight_setup' );

/**
 * Returns a filemtime-based cache-busting version string with a safe fallback.
 *
 * @param string $path     Absolute filesystem path to the asset file.
 * @param string $fallback Fallback version string when the file cannot be stat'd.
 * @return string
 */
function snowlight_asset_version( $path, $fallback = '' ) {
	if ( is_string( $path ) && '' !== $path && is_file( $path ) && is_readable( $path ) ) {
		$mtime = filemtime( $path );
		if ( false !== $mtime ) {
			return (string) $mtime;
		}
	}

	return (string) $fallback;
}

/**
 * Loads and caches the optional offline CSS manifest for a theme directory.
 *
 * @param string $dir Absolute path to the theme directory.
 * @return array|null
 */
function snowlight_css_manifest( $dir ) {
	static $cache = array();
	$key          = rtrim( (string) $dir, '/\\' );
	if ( array_key_exists( $key, $cache ) ) {
		return $cache[ $key ];
	}

	$manifest_path = $key . '/assets/css-manifest.php';
	$files         = null;
	if ( is_file( $manifest_path ) && is_readable( $manifest_path ) ) {
		$loaded = include $manifest_path;
		if (
			is_array( $loaded ) &&
			isset( $loaded['schema'], $loaded['files'] ) &&
			1 === $loaded['schema'] &&
			is_array( $loaded['files'] )
		) {
			$files = $loaded['files'];
		}
	}

	$cache[ $key ] = $files;
	return $files;
}

/**
 * Use optional offline-built, same-directory CSS assets when fresh.
 * SCRIPT_DEBUG and missing/stale artifacts fall back to readable source.
 * Listing variant prunes only native comment-area selectors, in original order.
 */
function snowlight_enqueue_optimized_style( $handle, $relative, $deps, $fallback, $child = false, $listing = false ) {
	$relative = ltrim( str_replace( '\\', '/', (string) $relative ), '/' );
	$dir      = rtrim( get_template_directory(), '/\\' );
	$uri      = rtrim( get_template_directory_uri(), '/' );
	if ( $child ) {
		$child_dir = rtrim( get_stylesheet_directory(), '/\\' );
		if ( 'style.css' === $relative || is_file( $child_dir . '/' . $relative ) ) {
			$dir = $child_dir;
			$uri = rtrim( get_stylesheet_directory_uri(), '/' );
		}
	}

	$path           = $dir . '/' . $relative;
	$default_url    = $uri . '/' . $relative;
	$url            = ( $child && 'style.css' === $relative ) ? get_stylesheet_uri() : $default_url;
	$ver            = null;
	$built_relative = '';

	$can_optimize = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG )
		&& $url === $default_url
		&& strlen( $relative ) > 4
		&& '.css' === substr( $relative, -4 )
		&& '.min.css' !== substr( $relative, -8 )
		&& is_file( $path )
		&& is_readable( $path );

	if ( $can_optimize ) {
		$manifest = snowlight_css_manifest( $dir );
		if ( is_array( $manifest ) && isset( $manifest[ $relative ] ) && is_array( $manifest[ $relative ] ) ) {
			$entry     = $manifest[ $relative ];
			$src_size  = filesize( $path );
			$src_mtime = filemtime( $path );
			if (
				false !== $src_size &&
				false !== $src_mtime &&
				isset( $entry['src_size'], $entry['variants'] ) &&
				is_int( $entry['src_size'] ) &&
				$src_size === $entry['src_size'] &&
				is_array( $entry['variants'] )
			) {
				if ( 'singular' === $listing ) {
					$variants = array( '.singular.min.css', '.min.css' );
				} else {
					$variants = $listing ? array( '.listing.min.css', '.min.css' ) : array( '.min.css' );
				}
				foreach ( $variants as $suffix ) {
					if ( ! isset( $entry['variants'][ $suffix ] ) || ! is_array( $entry['variants'][ $suffix ] ) ) {
						continue;
					}
					$meta      = $entry['variants'][ $suffix ];
					$candidate = substr( $relative, 0, -4 ) . $suffix;
					$actual    = $dir . '/' . $candidate;
					if ( ! isset( $meta['size'] ) || ! is_int( $meta['size'] ) || ! is_file( $actual ) || ! is_readable( $actual ) ) {
						continue;
					}
					$min_size  = filesize( $actual );
					$min_mtime = filemtime( $actual );
					if (
						false !== $min_size &&
						false !== $min_mtime &&
						$min_size === $meta['size'] &&
						$min_mtime >= $src_mtime
					) {
						$path           = $actual;
						$url            = $uri . '/' . $candidate;
						$built_relative = $candidate;
						if ( isset( $meta['ver'] ) && is_string( $meta['ver'] ) && '' !== $meta['ver'] ) {
							$ver = $meta['ver'];
						}
						break;
					}
				}
			}
		}
	}

	$resolved_ver = null !== $ver ? $ver : snowlight_asset_version( $path, $fallback );
	if ( ! $child && '' !== $built_relative && function_exists( 'snowlight_cdn_resolve_asset' ) ) {
		$cdn = snowlight_cdn_resolve_asset( 'style', (string) $handle, $relative, $built_relative, $url, (string) $resolved_ver, $dir, true );
		if ( is_array( $cdn ) ) {
			snowlight_cdn_registry( 'add', 'style', (string) $handle, $cdn );
			wp_enqueue_style( $handle, $cdn['cdn_url'], $deps, $cdn['ver'] );
			return;
		}
	}

	wp_enqueue_style( $handle, $url, $deps, $resolved_ver );
}

/**
 * Loads and caches the optional offline JS manifest for a theme directory.
 *
 * @param string $dir Absolute path to the theme directory.
 * @return array|null
 */
function snowlight_js_manifest( $dir ) {
	static $cache = array();
	$key          = rtrim( (string) $dir, '/\\' );
	if ( array_key_exists( $key, $cache ) ) {
		return $cache[ $key ];
	}

	$manifest_path = $key . '/assets/js-manifest.php';
	$files         = null;
	if ( is_file( $manifest_path ) && is_readable( $manifest_path ) ) {
		$loaded = include $manifest_path;
		if (
			is_array( $loaded ) &&
			isset( $loaded['schema'], $loaded['files'] ) &&
			1 === $loaded['schema'] &&
			is_array( $loaded['files'] )
		) {
			$files = $loaded['files'];
		}
	}

	$cache[ $key ] = $files;
	return $files;
}

/**
 * Use optional offline-built, same-directory JS assets when fresh.
 * SCRIPT_DEBUG and missing/stale artifacts fall back to readable source.
 *
 * @param string     $handle   Registered script handle.
 * @param string     $relative Theme-relative path to the source .js file.
 * @param string[]   $deps     Script dependencies.
 * @param string     $fallback Fallback version string.
 * @param array|bool $args     Script loading strategy/footer args passed to wp_enqueue_script().
 */
function snowlight_enqueue_optimized_script( $handle, $relative, $deps = array(), $fallback = '', $args = array() ) {
	$relative = ltrim( str_replace( '\\', '/', (string) $relative ), '/' );
	$dir      = rtrim( get_template_directory(), '/\\' );
	$uri      = rtrim( get_template_directory_uri(), '/\\' );
	$path           = $dir . '/' . $relative;
	$url            = $uri . '/' . $relative;
	$ver            = null;
	$built_relative = '';

	$can_optimize = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG )
		&& strlen( $relative ) > 3
		&& '.js' === substr( $relative, -3 )
		&& '.min.js' !== substr( $relative, -7 )
		&& is_file( $path )
		&& is_readable( $path );

	if ( $can_optimize ) {
		$manifest = snowlight_js_manifest( $dir );
		if ( is_array( $manifest ) && isset( $manifest[ $relative ] ) && is_array( $manifest[ $relative ] ) ) {
			$entry     = $manifest[ $relative ];
			$src_size  = filesize( $path );
			$src_mtime = filemtime( $path );
			$candidate = substr( $relative, 0, -3 ) . '.min.js';
			$actual    = $dir . '/' . $candidate;
			if (
				false !== $src_size &&
				false !== $src_mtime &&
				isset( $entry['src_size'], $entry['min_size'], $entry['ver'] ) &&
				is_int( $entry['src_size'] ) &&
				$entry['src_size'] > 0 &&
				is_int( $entry['min_size'] ) &&
				$entry['min_size'] > 0 &&
				is_string( $entry['ver'] ) &&
				'' !== $entry['ver'] &&
				$src_size === $entry['src_size'] &&
				is_file( $actual ) &&
				is_readable( $actual )
			) {
				$min_size  = filesize( $actual );
				$min_mtime = filemtime( $actual );
				if (
					false !== $min_size &&
					false !== $min_mtime &&
					$min_size === $entry['min_size'] &&
					$min_mtime >= $src_mtime
				) {
					$path           = $actual;
					$url            = $uri . '/' . $candidate;
					$ver            = $entry['ver'];
					$built_relative = $candidate;
				}
			}
		}
	}

	$resolved_ver = null !== $ver ? $ver : snowlight_asset_version( $path, $fallback );
	if ( '' !== $built_relative && function_exists( 'snowlight_cdn_resolve_asset' ) ) {
		$cdn = snowlight_cdn_resolve_asset( 'script', (string) $handle, $relative, $built_relative, $url, (string) $resolved_ver, $dir, true );
		if ( is_array( $cdn ) ) {
			snowlight_cdn_registry( 'add', 'script', (string) $handle, $cdn );
			wp_enqueue_script( $handle, $cdn['cdn_url'], $deps, $cdn['ver'], $args );
			return;
		}
	}

	wp_enqueue_script( $handle, $url, $deps, $resolved_ver, $args );
}

/**
 * Enqueues the theme stylesheet.
 */
function snowlight_enqueue_assets() {
	$parent_version     = (string) wp_get_theme( get_template() )->get( 'Version' );
	$stylesheet_version = (string) wp_get_theme()->get( 'Version' );

	snowlight_enqueue_optimized_style( 'snowlight-site', 'assets/css/site.css', array(), $parent_version );
	snowlight_enqueue_optimized_style( 'snowlight-phase1', 'style.css', array( 'snowlight-site' ), $stylesheet_version, true );
	if (
		is_singular() &&
		comments_open() &&
		get_option( 'thread_comments' ) &&
		! post_password_required() &&
		post_type_supports( (string) get_post_type(), 'comments' ) &&
		(int) get_comments_number() > 0
	) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'snowlight_enqueue_assets' );

/**
 * Fallback callback for the primary navigation menu using published pages.
 *
 * @param array $args Arguments passed by wp_nav_menu().
 */
function snowlight_nav_fallback( $args ) {
	$pages = wp_list_pages(
		array(
			'echo'     => 0,
			'title_li' => '',
		)
	);

	if ( '' === trim( $pages ) ) {
		return;
	}

	$pages      = str_replace( array( "class='children'", 'class="children"' ), 'class="sub-menu"', $pages );
	$menu_class = ! empty( $args['menu_class'] ) ? $args['menu_class'] : 'site-menu';

	echo '<ul class="' . esc_attr( $menu_class ) . '">' . $pages . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Returns a safe post title with a fallback when the title is empty.
 *
 * @param int|WP_Post|null $post Optional post ID or WP_Post object.
 * @return string
 */
function snowlight_get_post_title( $post = null ) {
	$title = get_the_title( $post );
	if ( '' === trim( $title ) ) {
		return esc_html__( '（无标题）', 'snowlight' );
	}

	return esc_html( wp_strip_all_tags( $title ) );
}

/**
 * Customizes the excerpt ellipsis.
 *
 * @return string
 */
function snowlight_excerpt_more() {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'snowlight_excerpt_more' );

/**
 * Restricts the optional homepage cover display mode to supported choices.
 */
function snowlight_sanitize_hero_display( $value ) {
	if ( is_string( $value ) && in_array( $value, array( 'auto', 'branding' ), true ) ) {
		return $value;
	}
	return 'auto';
}

/**
 * Returns a valid positive attachment ID, or 0 for malformed inputs.
 *
 * @param mixed $value Candidate attachment ID.
 * @return int
 */
function snowlight_sanitize_hero_image_id( $value ) {
	if ( is_int( $value ) ) {
		return $value > 0 ? $value : 0;
	}
	if ( is_string( $value ) && preg_match( '/^[0-9]+$/D', $value ) ) {
		$image_id = (int) $value;
		return $image_id > 0 && (string) $image_id === ltrim( $value, '0' ) ? $image_id : 0;
	}
	return 0;
}

/**
 * Registers optional phase 1 Customizer controls for the homepage hero.
 *
 * @param WP_Customize_Manager $wp_customize Theme Customizer object.
 */
function snowlight_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'snowlight_hero',
		array(
			'title'    => __( '首页头图', 'snowlight' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'snowlight_hero_image',
		array(
			'default'           => 0,
			'sanitize_callback' => 'snowlight_hero_sanitize_attachment_id',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'snowlight_hero_image',
			array(
				'label'     => __( '头图媒体', 'snowlight' ),
				'description' => __( '已设置轮播幻灯片时，此项不生效。', 'snowlight' ),
				'section'   => 'snowlight_hero',
				'priority' => 15,
				'mime_type' => 'image',
			)
		)
	);

	$wp_customize->add_setting(
		'snowlight_hero_title',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_title',
		array(
			'label'   => __( '头图短标题', 'snowlight' ),
			'description' => __( '已设置轮播幻灯片时，此项不生效。', 'snowlight' ),
			'section' => 'snowlight_hero',
			'priority' => 20,
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'snowlight_hero_display',
		array(
			'type'              => 'theme_mod',
			'default'           => 'auto',
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_sanitize_hero_display',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_display',
		array(
			'label'       => __( '头图展示模式', 'snowlight' ),
			'description' => __( '自定义上传头图仍独立生效；选择“站点封面”时沿用首页已有查询中的文章配图，且不会将该文章从列表中隐藏。', 'snowlight' ),
			'section'     => 'snowlight_hero',
			'priority' => 10,
			'type'        => 'select',
			'choices'     => array(
				'auto'     => __( '自动精选文章', 'snowlight' ),
				'branding' => __( '站点封面', 'snowlight' ),
			),
		)
	);
}

add_action( 'customize_register', 'snowlight_customize_register' );

/**
 * Prime attachment metadata before scanning the main query for hero media.
 *
 * @param WP_Query $query The query whose thumbnails will be used.
 */
function snowlight_prime_query_thumbnails( $query ) {
	if ( ! ( $query instanceof WP_Query ) || ! empty( $query->thumbnails_cached ) || empty( $query->posts ) ) {
		return;
	}
	foreach ( $query->posts as $candidate_post ) {
		if ( ! ( $candidate_post instanceof WP_Post ) ) {
			return;
		}
	}
	update_post_thumbnail_cache( $query );
}

/**
 * Resolves homepage hero media and optional auto-featured post from the main query.
 *
 * @param bool|null $is_slideshow Optional. Receives whether an active custom slideshow produced the result.
 * @return array{image_id:int,post_id:int,is_custom:bool}
 */
function snowlight_get_hero_data( &$is_slideshow = null ) {
	$is_slideshow       = false;
	$slideshow_override = snowlight_hero_get_slideshow_override_data();
	if ( is_array( $slideshow_override ) ) {
		$is_slideshow = true;
		return $slideshow_override;
	}
	$hero_source = snowlight_gallery_source( get_theme_mod( 'snowlight_hero_source', 'media' ) );
	if ( 'gallery' === $hero_source || 'external' === $hero_source ) {
		$gallery_media = snowlight_gallery_media( 'hero' );
		if ( $gallery_media ) {
			return array(
				'image_id'  => $gallery_media['id'],
				'post_id'   => 0,
				'is_custom' => true,
				'media'     => $gallery_media,
			);
		}
	} else {
		$custom_hero_id = snowlight_hero_sanitize_attachment_id( apply_filters( 'snowlight_hero_image_id', get_theme_mod( 'snowlight_hero_image', 0 ) ) );
		if ( $custom_hero_id > 0 ) {
			return array(
				'image_id'  => $custom_hero_id,
				'post_id'   => 0,
				'is_custom' => true,
			);
		}
	}

	if ( is_home() && is_front_page() && ! is_paged() ) {
		global $wp_query;
		if ( $wp_query instanceof WP_Query && ! empty( $wp_query->posts ) ) {
			snowlight_prime_query_thumbnails( $wp_query );
			$hero_display = snowlight_sanitize_hero_display( get_theme_mod( 'snowlight_hero_display', 'auto' ) );
			foreach ( $wp_query->posts as $candidate_post ) {
				if (
					$candidate_post instanceof WP_Post &&
					'publish' === get_post_status( $candidate_post ) &&
					! post_password_required( $candidate_post ) &&
					has_post_thumbnail( $candidate_post )
				) {
					$thumb_id = absint( get_post_thumbnail_id( $candidate_post ) );
					if ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) && get_permalink( $candidate_post ) ) {
						return array(
							'image_id'  => $thumb_id,
							// Only remove an article from the list when its link appears in the cover.
							'post_id'   => 'branding' === $hero_display || ! snowlight_hero_show_text() ? 0 : absint( $candidate_post->ID ),
							'is_custom' => false,
						);
					}
				}
			}
		}
	}

	return array(
		'image_id'  => 0,
		'post_id'   => 0,
		'is_custom' => false,
	);
}

/**
 * Hands off resolved front-page hero data from header.php to index.php for the
 * same WP_Query instance without caching across queries or option filter changes.
 *
 * @param string     $action    'reset', 'store', or 'consume'.
 * @param array|null $hero_data Resolved hero data array when $action is 'store'.
 * @return array|null
 */
function snowlight_rendered_hero_data( $action = 'consume', $hero_data = null ) {
	static $stored = null;
	if ( 'reset' === $action ) {
		$stored = null;
		return null;
	}

	global $wp_query;
	$query = ( $wp_query instanceof WP_Query ) ? $wp_query : null;
	$posts = ( null !== $query && isset( $query->posts ) ) ? $query->posts : null;
	if ( 'store' === $action ) {
		$stored = ( is_array( $hero_data ) && null !== $query )
			? array(
				'query' => $query,
				'posts' => $posts,
				'data'  => $hero_data,
			)
			: null;
		return $hero_data;
	}

	$result = ( is_array( $stored ) && null !== $query && $stored['query'] === $query && $stored['posts'] === $posts )
		? $stored['data']
		: null;
	$stored = null;
	return $result;
}

/**
 * Resolves the same-origin WordPress attachment ID for the homepage hero.
 * Keeps compatibility by falling back to the first queried post with a featured image.
 *
 * @param array|null $hero_data Optional pre-resolved result from snowlight_get_hero_data().
 * @return int
 */
function snowlight_get_hero_image_id( $hero_data = null ) {
	if ( ! is_array( $hero_data ) || ! isset( $hero_data['image_id'] ) || ! is_int( $hero_data['image_id'] ) ) {
		$hero_data = snowlight_get_hero_data();
	}
	if ( $hero_data['image_id'] > 0 ) {
		return $hero_data['image_id'];
	}

	global $wp_query;
	if ( $wp_query instanceof WP_Query && ! empty( $wp_query->posts ) ) {
		snowlight_prime_query_thumbnails( $wp_query );
		foreach ( $wp_query->posts as $candidate_post ) {
			if (
				$candidate_post instanceof WP_Post &&
				'publish' === get_post_status( $candidate_post ) &&
				! post_password_required( $candidate_post ) &&
				has_post_thumbnail( $candidate_post )
			) {
				$thumb_id = absint( get_post_thumbnail_id( $candidate_post ) );
				if ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) {
					return $thumb_id;
				}
			}
		}
	}

	return 0;
}

/**
 * Returns plain archive eyebrow and title strings from existing query data.
 *
 * @return array{eyebrow:string,title:string}
 */
function snowlight_get_archive_heading() {
	$queried = get_queried_object();
	$eyebrow = __( '归档', 'snowlight' );
	$title   = '';

	if ( is_category() ) {
		$eyebrow = __( '分类', 'snowlight' );
		$title   = ( $queried instanceof WP_Term && '' !== trim( (string) $queried->name ) ) ? $queried->name : single_cat_title( '', false );
	} elseif ( is_tag() ) {
		$eyebrow = __( '标签', 'snowlight' );
		$title   = ( $queried instanceof WP_Term && '' !== trim( (string) $queried->name ) ) ? $queried->name : single_tag_title( '', false );
	} elseif ( is_tax() ) {
		$tax     = ( $queried instanceof WP_Term ) ? get_taxonomy( $queried->taxonomy ) : false;
		$eyebrow = ( $tax && ! empty( $tax->labels->singular_name ) ) ? $tax->labels->singular_name : __( '归档', 'snowlight' );
		$title   = single_term_title( '', false );
		if ( '' === trim( (string) $title ) && $queried instanceof WP_Term ) {
			$title = $queried->name;
		}
	} elseif ( is_author() ) {
		$eyebrow = __( '作者', 'snowlight' );
		$title   = ( $queried instanceof WP_User && '' !== trim( (string) $queried->display_name ) ) ? $queried->display_name : get_the_author();
	} elseif ( is_date() ) {
		$eyebrow = __( '日期归档', 'snowlight' );
		if ( is_year() ) {
			$title = get_the_date( _x( 'Y 年', 'yearly archive date format', 'snowlight' ) );
		} elseif ( is_month() ) {
			$title = get_the_date( _x( 'Y 年 n 月', 'monthly archive date format', 'snowlight' ) );
		} elseif ( is_day() ) {
			$title = get_the_date();
		} else {
			$title = wp_strip_all_tags( get_the_archive_title() );
		}
	} elseif ( is_post_type_archive() ) {
		$title = post_type_archive_title( '', false );
	} else {
		$title = wp_strip_all_tags( get_the_archive_title() );
	}

	if ( '' === trim( wp_strip_all_tags( (string) $title ) ) ) {
		$title = wp_strip_all_tags( get_the_archive_title() );
	}

	return array(
		'eyebrow' => (string) $eyebrow,
		'title'   => (string) $title,
	);
}

/**
 * Returns the concise section label shown in the compact mobile header.
 *
 * @return string
 */
function snowlight_get_section_label() {
	if ( is_search() ) {
		return esc_html__( '搜索', 'snowlight' );
	}
	if ( is_category() || is_tag() || is_archive() ) {
		$archive_heading = snowlight_get_archive_heading();
		return esc_html( $archive_heading['title'] );
	}
	if ( is_single() ) {
		return esc_html__( '文章', 'snowlight' );
	}

	return esc_html( get_bloginfo( 'name' ) );
}

function snowlight_sanitize_article_auto_toc( $value ) {
	if ( true === $value || 1 === $value || '1' === $value ) {
		return true;
	}
	if ( false === $value || 0 === $value || '0' === $value ) {
		return false;
	}
	return true;
}

function snowlight_article_auto_toc_enabled() {
	return snowlight_sanitize_article_auto_toc(
		get_theme_mod( 'snowlight_article_auto_toc', true )
	);
}

function snowlight_customize_reading_register( $wp_customize ) {
	if ( ! $wp_customize->get_section( 'snowlight_reading' ) ) {
		$wp_customize->add_section(
			'snowlight_reading',
			array(
				'title'    => __( '阅读', 'snowlight' ),
				'priority' => 125,
			)
		);
	}

	$wp_customize->add_setting(
		'snowlight_article_auto_toc',
		array(
			'type'              => 'theme_mod',
			'default'           => true,
			'transport'         => 'refresh',
			'capability'        => 'edit_theme_options',
			'sanitize_callback' => 'snowlight_sanitize_article_auto_toc',
		)
	);

	$wp_customize->add_control(
		'snowlight_article_auto_toc',
		array(
			'section'     => 'snowlight_reading',
			'label'       => __( '自动生成文章目录', 'snowlight' ),
			'description' => __( '默认开启，单篇内容包含至少 4 个可用的 H2/H3 标题时生成目录。关闭后仅停用主题自动目录，不影响手动目录或标题锚点链接。', 'snowlight' ),
			'type'        => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'snowlight_customize_reading_register' );

function snowlight_sanitize_glass_strength( $value ) {
	return is_string( $value ) && in_array( $value, array( 'off', 'light', 'medium', 'high' ), true ) ? $value : 'medium';
}

function snowlight_appearance_class( $classes ) {
	if ( apply_filters( 'snowlight_use_apple_appearance', true ) ) {
		$classes[] = 'snowlight--apple';
	}
	if ( snowlight_has_front_hero() ) {
		$classes[] = 'snowlight--has-hero';
	}
	if ( is_singular() && ! snowlight_article_auto_toc_enabled() ) {
		$classes[] = 'sl-auto-toc-disabled';
	} elseif ( is_singular() && 'left' === get_theme_mod( 'snowlight_toc_side', 'right' ) ) {
		$classes[] = 'sl-toc-left';
	}
	$classes[] = 'sl-glass-' . snowlight_sanitize_glass_strength( get_theme_mod( 'snowlight_glass_strength', 'medium' ) );
	return $classes;
}
add_filter( 'body_class', 'snowlight_appearance_class' );

// Keep the user's explicit choice independent of the system preference.
function snowlight_restore_scheme() {
	wp_print_inline_script_tag(
		'(()=>{try{const slMode=localStorage.getItem("snowlight.scheme");if(slMode==="dark"||slMode==="light"){document.documentElement.dataset.slScheme=slMode}}catch(e){}})();'
	);
}
add_action( 'wp_head', 'snowlight_restore_scheme', 2 );
// Match the initial page canvas to the theme while stylesheet assets arrive.
add_action( 'wp_head', static function () {
	echo '<meta name="color-scheme" content="light dark">' . "\n";
	echo '<style id="sl-first-paint">html{color-scheme:light dark;background:var(--sl-bg,#f4f8fb)}@media(prefers-color-scheme:dark){html{background:var(--sl-bg,#121820)}}html[data-sl-scheme="light"]{color-scheme:light;background:var(--sl-bg,#f4f8fb)}html[data-sl-scheme="dark"]{color-scheme:dark;background:var(--sl-bg,#121820)}</style>' . "\n";
}, 1 );

/**
 * Only the exact parent standard singular templates may use the pruned bundle.
 * Child/plugin templates and Customizer always retain the full stylesheet.
 */
function snowlight_use_singular_styles() {
	if ( ! ( is_singular( 'post' ) || ( is_page() && ! is_front_page() ) ) ||
		is_page_template() || is_customize_preview() || empty( $GLOBALS['template'] ) ||
		! is_string( $GLOBALS['template'] ) ) return false;
	$dir = wp_normalize_path( trailingslashit( get_template_directory() ) );
	if ( ! in_array( wp_normalize_path( $GLOBALS['template'] ), array( $dir . 'single.php', $dir . 'page.php' ), true ) ) return false;
	return (bool) apply_filters( 'snowlight_use_singular_styles', true );
}

function snowlight_interaction_assets() {
	$parent_version = (string) wp_get_theme( get_template() )->get( 'Version' );
	// Core list routes render index.php, not the native comment composer.
	// Plugins that inject singular content can opt out; custom archives remain conservative.
	$list_route = is_home() || is_author() || is_category() || is_tag() || is_date() || is_search();
	$listing = $list_route && ! is_singular() && ! is_customize_preview() && apply_filters( 'snowlight_use_listing_styles', true );
	$variant = $listing ? true : ( snowlight_use_singular_styles() ? 'singular' : false );
	snowlight_enqueue_optimized_style( 'snowlight-reading', 'assets/reading.css', array( 'snowlight-phase1' ), $parent_version, false, $variant );
	snowlight_enqueue_optimized_script(
		'snowlight-reading',
		'assets/reading.js',
		array(),
		$parent_version,
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
	wp_localize_script(
		'snowlight-reading',
		'snowlightReadingI18n',
		array(
			/* translators: %s: parent menu item label. */
			'submenuLabel'   => __( '%s 子菜单', 'snowlight' ),
			'submenuGeneric' => __( '子菜单', 'snowlight' ),
			'loading'        => __( '正在加载…', 'snowlight' ),
			'tocTitle'       => __( '目录', 'snowlight' ),
			'tocAriaLabel'   => __( '文章目录', 'snowlight' ),
			/* translators: %s: article title. */
			'islandExpand'   => __( '展开导航菜单：%s', 'snowlight' ),
			'search'         => __( '搜索', 'snowlight' ),
			'searchPosts'    => __( '搜索文章', 'snowlight' ),
			'closeSearch'    => __( '关闭搜索', 'snowlight' ),
			'closeToc'       => __( '关闭目录', 'snowlight' ),
			'tableLabel'     => is_singular() ? ( WP_Block_Type_Registry::get_instance()->get_registered( 'core/table' )->title ?? '' ) : '',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'snowlight_interaction_assets', 20 );

/**
 * Only enqueue route-specific enhancements when their server-rendered markup is active.
 */
function snowlight_route_assets() {
	$parent_version = (string) wp_get_theme( get_template() )->get( 'Version' );
	if ( wp_style_is( 'snowlight-reading', 'enqueued' ) ) {
		snowlight_enqueue_optimized_style( 'snowlight-home-nav', 'assets/css/home-nav.css', array( 'snowlight-reading' ), $parent_version );
	}

	global $wp_query;
	$load_more_has_next = $wp_query instanceof WP_Query && max( 1, absint( get_query_var( 'paged' ) ) ) < (int) $wp_query->max_num_pages;
	if ( wp_script_is( 'snowlight-reading', 'enqueued' ) && snowlight_is_home_load_more_enabled() && $load_more_has_next ) {
		snowlight_enqueue_optimized_script(
			'snowlight-load-more',
			'assets/load-more.js',
			array( 'snowlight-reading' ),
			$parent_version,
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'snowlight_route_assets', 25 );

function snowlight_reading_controls() {
	?>
	<div class="sl-tools" hidden>
		<button type="button" class="sl-tools__btn sl-tools__top" hidden aria-hidden="true" tabindex="-1" aria-label="<?php esc_attr_e( '回到顶部', 'snowlight' ); ?>">
			<svg aria-hidden="true" focusable="false" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
				<path d="M8.5 6.25h7"/>
				<path d="m6.5 14.75 5.5-5 5.5 5"/>
				<path d="M12 9.75v8.75"/>
			</svg>
		</button>
		<button type="button" class="sl-tools__btn sl-tools__appearance" aria-controls="sl-appearance" aria-expanded="false" aria-label="<?php esc_attr_e( '阅读外观', 'snowlight' ); ?>">
			<svg aria-hidden="true" focusable="false" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
				<circle cx="12" cy="12" r="7.25"/>
				<path fill="currentColor" stroke="none" d="M15.182 8.818a4.5 4.5 0 0 1-6.364 6.364Z"/>
			</svg>
		</button>
		<fieldset id="sl-appearance" class="sl-tools__panel" hidden>
			<legend><?php esc_html_e( '阅读外观', 'snowlight' ); ?></legend>
			<label><input type="radio" name="sl-scheme" value="auto" checked> <?php esc_html_e( '跟随系统', 'snowlight' ); ?></label>
			<label><input type="radio" name="sl-scheme" value="light"> <?php esc_html_e( '浅色', 'snowlight' ); ?></label>
			<label><input type="radio" name="sl-scheme" value="dark"> <?php esc_html_e( '深色', 'snowlight' ); ?></label>
		</fieldset>
	</div>
	<?php
}
add_action( 'wp_footer', 'snowlight_reading_controls', 5 );

/**
 * Sanitize the optional plain-text footer note.
 *
 * @param string $value Raw Customizer setting value.
 * @return string Sanitized plain-text note with line breaks preserved.
 */
/** A small, portable footer editor: no scripts, embed, style or shortcode execution. */
function snowlight_sanitize_footer_content( $value ) {
    if ( ! is_string( $value ) || strlen( $value ) > 12000 ) return '';
    return trim( wp_kses( $value, array(
        'p'=>array(), 'br'=>array(), 'strong'=>array(), 'b'=>array(), 'em'=>array(), 'i'=>array(),
        'small'=>array(), 'span'=>array(), 'ul'=>array(), 'ol'=>array(), 'li'=>array(),
        'a'=>array('href'=>true,'title'=>true,'rel'=>true),
        'img'=>array('src'=>true,'alt'=>true,'width'=>true,'height'=>true,'loading'=>true,'decoding'=>true),
    ), array('http','https','mailto') ) );
}
function snowlight_sanitize_footer_note( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}

	return trim( sanitize_textarea_field( $value ) );
}

/**
 * Register the optional footer note Customizer setting.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
 */
function snowlight_sanitize_footer_logo_id( $value ) {
	return snowlight_hero_sanitize_attachment_id( $value );
}

function snowlight_customize_register_footer( $wp_customize ) {
	$wp_customize->add_section(
		'snowlight_footer',
		array(
			'title'    => __( '页脚设置', 'snowlight' ),
			'priority' => 160,
		)
	);

	$wp_customize->add_setting(
		'snowlight_footer_logo_id',
		array(
			'type' => 'theme_mod',
			'default' => 0,
			'transport' => 'refresh',
			'sanitize_callback' => 'snowlight_sanitize_footer_logo_id',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'snowlight_footer_logo_id',
			array(
				'label' => __( '页脚图标', 'snowlight' ),
				'description' => __( '从媒体库选择或上传图片（PNG、JPG、WebP、GIF、AVIF）；留空使用默认雪花。', 'snowlight' ),
				'section' => 'snowlight_footer',
				'mime_type' => 'image',
			)
		)
	);

	$wp_customize->add_setting(
		'snowlight_footer_note',
		array(
			'type'              => 'theme_mod',
			'default'           => '',
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_sanitize_footer_note',
		)
	);

	$wp_customize->add_control(
		'snowlight_footer_note',
		array(
			'label'       => __( '页脚备注', 'snowlight' ),
			'description' => __( '可选纯文本备注，如备案号、许可证或版权补充说明。支持换行，不支持 HTML；留空则不显示。', 'snowlight' ),
			'section'     => 'snowlight_footer',
			'type'        => 'textarea',
		)
	);
}
add_action( 'customize_register', 'snowlight_customize_register_footer' );

/**
 * Sanitize the home pagination mode theme mod against a strict allowlist.
 *
 * Safely handles arbitrary or malformed stored values (including arrays and objects).
 *
 * @param mixed $value Raw theme mod value.
 * @return string Validated pagination mode: 'numeric' or 'load_more'.
 */
if ( ! function_exists( 'snowlight_sanitize_pagination_mode' ) ) {
	function snowlight_sanitize_pagination_mode( $value ) {
		if ( ! is_string( $value ) ) {
			return 'numeric';
		}

		$allowed = array( 'numeric', 'load_more' );

		return in_array( $value, $allowed, true ) ? $value : 'numeric';
	}
}

/**
 * Retrieve the validated home pagination mode theme mod.
 *
 * @return string 'numeric' (default) or 'load_more'.
 */
if ( ! function_exists( 'snowlight_get_pagination_mode' ) ) {
	function snowlight_get_pagination_mode() {
		return snowlight_sanitize_pagination_mode( get_theme_mod( 'snowlight_pagination_mode', 'numeric' ) );
	}
}

/**
 * Determine whether the home "Load older articles" pagination mode is active.
 *
 * Applies strictly to the blog posts home (is_home(), including a static posts page)
 * and never affects archive or search views.
 *
 * @return bool
 */
if ( ! function_exists( 'snowlight_is_home_load_more_enabled' ) ) {
	function snowlight_is_home_load_more_enabled() {
		return is_home() && ! is_archive() && ! is_search() && 'load_more' === snowlight_get_pagination_mode();
	}
}

/**
 * Register Customizer controls for Snowlight home pagination mode.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager instance.
 * @return void
 */
if ( ! function_exists( 'snowlight_customize_register_pagination' ) ) {
	function snowlight_customize_register_pagination( $wp_customize ) {
		if ( ! ( $wp_customize instanceof WP_Customize_Manager ) ) {
			return;
		}

		$section_id = 'snowlight_pagination';

		if ( ! $wp_customize->get_section( $section_id ) ) {
			$wp_customize->add_section(
				$section_id,
				array(
					'title'       => __( '分页设置', 'snowlight' ),
					'description' => __( '设置首页文章列表的翻页交互方式，归档与搜索页保持数字分页。', 'snowlight' ),
					'priority'    => 130,
				)
			);
		}

		$wp_customize->add_setting(
			'snowlight_pagination_mode',
			array(
				'type'              => 'theme_mod',
				'default'           => 'numeric',
				'transport'         => 'refresh',
				'capability'        => 'edit_theme_options',
				'sanitize_callback' => 'snowlight_sanitize_pagination_mode',
			)
		);

		$wp_customize->add_control(
			'snowlight_pagination_mode',
			array(
				'label'       => __( '首页分页样式', 'snowlight' ),
				'description' => __( '默认保持数字分页；选择“更早的文章”后，仅首页支持无刷新追加旧文章。', 'snowlight' ),
				'section'     => $section_id,
				'type'        => 'select',
				'choices'     => array(
					'numeric'   => __( '数字分页（默认）', 'snowlight' ),
					'load_more' => __( '“更早的文章”按钮（无刷新追加）', 'snowlight' ),
				),
			)
		);
	}
}
add_action( 'customize_register', 'snowlight_customize_register_pagination', 20 );

/**
 * Optional frontend site wallpaper (local media attachment only).
 */
if ( ! function_exists( 'snowlight_wallpaper_allowed_mimes' ) ) {
    function snowlight_wallpaper_allowed_mimes() {
        return array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'avif'         => 'image/avif',
        );
    }
}

if ( ! function_exists( 'snowlight_wallpaper_parse_id' ) ) {
    function snowlight_wallpaper_parse_id( $value ) {
        if ( is_int( $value ) ) {
            return $value > 0 ? $value : 0;
        }

        if ( is_string( $value ) ) {
            $trimmed = trim( $value );
            if ( 1 === preg_match( '/^[1-9]\d{0,18}$/', $trimmed ) ) {
                $id = (int) $trimmed;
                return ( $id > 0 && (string) $id === $trimmed ) ? $id : 0;
            }
        }

        return 0;
    }
}

if ( ! function_exists( 'snowlight_wallpaper_normalize_port' ) ) {
    function snowlight_wallpaper_normalize_port( $scheme, $port ) {
        if ( null === $port || '' === $port ) {
            if ( 'http' === $scheme ) {
                return 80;
            }
            if ( 'https' === $scheme ) {
                return 443;
            }
            return 0;
        }

        if ( is_int( $port ) || ( is_string( $port ) && 1 === preg_match( '/^\d+$/', $port ) ) ) {
            $port_int = (int) $port;
            if ( $port_int >= 1 && $port_int <= 65535 ) {
                return $port_int;
            }
        }

        return 0;
    }
}

if ( ! function_exists( 'snowlight_wallpaper_has_unsafe_chars' ) ) {
    function snowlight_wallpaper_has_unsafe_chars( $url ) {
        if ( ! is_string( $url ) || '' === $url ) {
            return true;
        }

        if ( 1 === preg_match( '/[\x00-\x20\x7F"\'()<>\\\\]/', $url ) ) {
            return true;
        }

        if ( 1 !== preg_match( '//u', $url ) || 1 === preg_match( '/[\x{0080}-\x{009F}\x{2028}\x{2029}]/u', $url ) ) {
            return true;
        }

        return false;
    }
}

if ( ! function_exists( 'snowlight_wallpaper_is_allowed_local_file' ) ) {
    function snowlight_wallpaper_is_allowed_local_file( $file_path ) {
        if ( ! is_string( $file_path ) || '' === $file_path || ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
            return false;
        }

        $allowed_map   = snowlight_wallpaper_allowed_mimes();
        $allowed_mimes = array_values( $allowed_map );
        $checked       = wp_check_filetype_and_ext( $file_path, wp_basename( $file_path ), $allowed_map );

        if (
            ! is_array( $checked )
            || empty( $checked['ext'] )
            || empty( $checked['type'] )
            || ! in_array( $checked['type'], $allowed_mimes, true )
        ) {
            return false;
        }

        if ( function_exists( 'wp_get_image_mime' ) ) {
            $detected_mime = wp_get_image_mime( $file_path );
            if ( ! is_string( $detected_mime ) || ! in_array( $detected_mime, $allowed_mimes, true ) ) {
                return false;
            }
        }

        return true;
    }
}

if ( ! function_exists( 'snowlight_wallpaper_validate_local_url' ) ) {
    function snowlight_wallpaper_validate_local_url( $url ) {
        if ( snowlight_wallpaper_has_unsafe_chars( $url ) ) {
            return '';
        }

        if ( 1 !== preg_match( '~^([a-zA-Z][a-zA-Z0-9+.-]*)://([^/?#]+)(/.*)$~', $url, $url_matches ) ) {
            return '';
        }

        if ( false !== strpos( $url_matches[2], '@' ) || ':' === substr( $url_matches[2], -1 ) ) {
            return '';
        }

        $parts = wp_parse_url( $url );
        if (
            ! is_array( $parts )
            || isset( $parts['user'] )
            || isset( $parts['pass'] )
            || isset( $parts['query'] )
            || isset( $parts['fragment'] )
        ) {
            return '';
        }

        $scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
        $host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
        $port   = snowlight_wallpaper_normalize_port( $scheme, isset( $parts['port'] ) ? $parts['port'] : null );
        $path   = isset( $parts['path'] ) ? (string) $parts['path'] : '';

        if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host || 0 === $port || '' === $path ) {
            return '';
        }

        $home_parts = wp_parse_url( home_url( '/' ) );
        if ( ! is_array( $home_parts ) ) {
            return '';
        }

        $home_scheme = isset( $home_parts['scheme'] ) ? strtolower( (string) $home_parts['scheme'] ) : '';
        $home_host   = isset( $home_parts['host'] ) ? strtolower( (string) $home_parts['host'] ) : '';
        $home_port   = snowlight_wallpaper_normalize_port( $home_scheme, isset( $home_parts['port'] ) ? $home_parts['port'] : null );

        if (
            ! in_array( $home_scheme, array( 'http', 'https' ), true )
            || '' === $home_host
            || 0 === $home_port
            || $scheme !== $home_scheme
            || $host !== $home_host
            || $port !== $home_port
        ) {
            return '';
        }

        $upload_dir = wp_get_upload_dir();
        if (
            ! is_array( $upload_dir )
            || ! empty( $upload_dir['error'] )
            || empty( $upload_dir['baseurl'] )
            || empty( $upload_dir['basedir'] )
        ) {
            return '';
        }

        $base_url = (string) $upload_dir['baseurl'];
        if ( snowlight_wallpaper_has_unsafe_chars( $base_url ) ) {
            return '';
        }

        if ( 1 !== preg_match( '~^([a-zA-Z][a-zA-Z0-9+.-]*)://([^/?#]+)(/.*)?$~', $base_url, $base_matches ) ) {
            return '';
        }

        if ( false !== strpos( $base_matches[2], '@' ) || ':' === substr( $base_matches[2], -1 ) ) {
            return '';
        }

        $base_parts = wp_parse_url( $base_url );
        if (
            ! is_array( $base_parts )
            || isset( $base_parts['user'] )
            || isset( $base_parts['pass'] )
            || isset( $base_parts['query'] )
            || isset( $base_parts['fragment'] )
        ) {
            return '';
        }

        $base_scheme = isset( $base_parts['scheme'] ) ? strtolower( (string) $base_parts['scheme'] ) : '';
        $base_host   = isset( $base_parts['host'] ) ? strtolower( (string) $base_parts['host'] ) : '';
        $base_port   = snowlight_wallpaper_normalize_port( $base_scheme, isset( $base_parts['port'] ) ? $base_parts['port'] : null );
        $base_path   = isset( $base_parts['path'] ) ? (string) $base_parts['path'] : '/';

        if ( $base_scheme !== $home_scheme || $base_host !== $home_host || $base_port !== $home_port ) {
            return '';
        }

        $base_prefix = '/' . trim( $base_path, '/' );
        if ( '/' !== $base_prefix ) {
            $base_prefix .= '/';
        }

        if (
            0 !== strpos( $path, $base_prefix )
            || strlen( $path ) <= strlen( $base_prefix )
            || '/' === substr( $path, -1 )
            || false !== strpos( $path, '//' )
        ) {
            return '';
        }

        $decoded_path = rawurldecode( $path );
        if (
            1 !== preg_match( '//u', $decoded_path )
            || 1 === preg_match( '/[\x00-\x1F\x7F\\\\]/', $decoded_path )
            || false !== strpos( $decoded_path, '//' )
        ) {
            return '';
        }

        foreach ( array( $path, $decoded_path ) as $check_path ) {
            foreach ( explode( '/', $check_path ) as $segment ) {
                if ( '.' === $segment || '..' === $segment ) {
                    return '';
                }
            }
        }

        $decoded_base_prefix = rawurldecode( $base_prefix );
        if ( 0 !== strpos( $decoded_path, $decoded_base_prefix ) ) {
            return '';
        }

        $relative_fs   = substr( $decoded_path, strlen( $decoded_base_prefix ) );
        $base_dir_real = realpath( (string) $upload_dir['basedir'] );
        if ( false === $base_dir_real || '' === $relative_fs ) {
            return '';
        }

        $candidate_real = realpath( rtrim( (string) $upload_dir['basedir'], '/\\' ) . '/' . $relative_fs );
        if ( false === $candidate_real || ! is_file( $candidate_real ) || ! is_readable( $candidate_real ) ) {
            return '';
        }

        $base_dir_prefix = rtrim( str_replace( '\\', '/', $base_dir_real ), '/' ) . '/';
        $candidate_norm  = str_replace( '\\', '/', $candidate_real );
        if ( 0 !== strpos( $candidate_norm, $base_dir_prefix ) ) {
            return '';
        }

        if ( ! snowlight_wallpaper_is_allowed_local_file( $candidate_real ) ) {
            return '';
        }

        return $url;
    }
}

if ( ! function_exists( 'snowlight_sanitize_wallpaper_id' ) ) {
    function snowlight_sanitize_wallpaper_id( $value ) {
        return snowlight_gallery_validate_attachment_id( $value, 'wallpaper' );
    }
}

if ( ! function_exists( 'snowlight_sanitize_wallpaper_intensity' ) ) {
    function snowlight_sanitize_wallpaper_intensity( $value ) {
        $allowed = array( 'subtle', 'medium', 'strong' );
        if ( is_string( $value ) && in_array( $value, $allowed, true ) ) {
            return $value;
        }

        return 'subtle';
    }
}

if ( ! function_exists( 'snowlight_build_wallpaper_data' ) ) {
    function snowlight_build_wallpaper_data( $media, $attachment_id, $intensity, $is_synced_front = false ) {
        if ( is_array( $media ) && ! empty( $media['desktop'] ) ) {
            $desktop = snowlight_gallery_external_url( $media['desktop'] );
            $mobile  = ! empty( $media['mobile'] ) ? snowlight_gallery_external_url( $media['mobile'] ) : '';
            if ( '' === $desktop && '' === $mobile ) {
                return null;
            }
            $desktop = '' !== $desktop ? $desktop : $mobile;
            $mobile  = '' !== $mobile ? $mobile : $desktop;
            return array(
                'id'              => 0,
                'mobile_id'       => 0,
                'media'           => array(
                    'desktop'   => $desktop,
                    'mobile'    => $mobile,
                    'id'        => 0,
                    'mobile_id' => 0,
                ),
                'small'           => $mobile,
                'medium'          => $desktop,
                'large'           => $desktop,
                'ratio'           => 0.5625,
                'intensity'       => $intensity,
                'is_synced_front' => (bool) $is_synced_front,
            );
        }

        $attachment_id = snowlight_sanitize_wallpaper_id( $attachment_id );
        if ( $attachment_id <= 0 ) {
            return null;
        }

        $original_url = snowlight_gallery_attachment_url( $attachment_id, 'wallpaper', 'full' );
        if ( '' === $original_url ) {
            return null;
        }

        $mobile_id = ( is_array( $media ) && ! empty( $media['mobile_id'] ) )
            ? snowlight_gallery_valid_id( $media['mobile_id'], 'wallpaper' )
            : 0;
        if ( $mobile_id <= 0 ) {
            $mobile_id = $attachment_id;
        }

        $small_src  = wp_get_attachment_image_src( $mobile_id, 'medium_large' );
        $medium_src = wp_get_attachment_image_src( $attachment_id, '1536x1536' );

        $small_url  = ( is_array( $small_src ) && ! empty( $small_src[0] ) )
            ? snowlight_gallery_validate_media_url( $small_src[0], 'wallpaper' )
            : '';
        $medium_url = ( is_array( $medium_src ) && ! empty( $medium_src[0] ) )
            ? snowlight_gallery_validate_media_url( $medium_src[0], 'wallpaper' )
            : '';

        if ( '' === $small_url ) {
            $small_url = ( $mobile_id !== $attachment_id )
                ? ( snowlight_gallery_attachment_url( $mobile_id, 'wallpaper', 'full' ) ?: $original_url )
                : $original_url;
            $small_src = null;
        }

        if ( '' === $medium_url ) {
            $medium_url = $original_url;
            $medium_src = null;
        }

        $ratios = array();
        $meta   = wp_get_attachment_metadata( $attachment_id );
        if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) && (int) $meta['width'] > 0 && (int) $meta['height'] > 0 ) {
            $ratios[] = (float) $meta['height'] / (float) $meta['width'];
        } else {
            $full_src = wp_get_attachment_image_src( $attachment_id, 'full' );
            if ( is_array( $full_src ) && ! empty( $full_src[1] ) && ! empty( $full_src[2] ) && (int) $full_src[1] > 0 && (int) $full_src[2] > 0 ) {
                $ratios[] = (float) $full_src[2] / (float) $full_src[1];
            } else {
                $local_file = get_attached_file( $attachment_id, true );
                $upload_dir = wp_get_upload_dir();
                if (
                    is_string( $local_file ) &&
                    '' !== $local_file &&
                    is_array( $upload_dir ) &&
                    empty( $upload_dir['error'] ) &&
                    ! empty( $upload_dir['basedir'] ) &&
                    0 === strpos( wp_normalize_path( $local_file ), rtrim( wp_normalize_path( (string) $upload_dir['basedir'] ), '/' ) . '/' ) &&
                    is_file( $local_file ) &&
                    is_readable( $local_file ) &&
                    function_exists( 'wp_getimagesize' )
                ) {
                    $size_info = wp_getimagesize( $local_file );
                    if ( is_array( $size_info ) && ! empty( $size_info[0] ) && ! empty( $size_info[1] ) && (int) $size_info[0] > 0 && (int) $size_info[1] > 0 ) {
                        $ratios[] = (float) $size_info[1] / (float) $size_info[0];
                    }
                }
            }
        }

        foreach ( array( $small_src, $medium_src ) as $candidate_src ) {
            if ( is_array( $candidate_src ) && ! empty( $candidate_src[1] ) && ! empty( $candidate_src[2] ) && (int) $candidate_src[1] > 0 && (int) $candidate_src[2] > 0 ) {
                $ratios[] = (float) $candidate_src[2] / (float) $candidate_src[1];
            }
        }

        $ratio = ! empty( $ratios ) ? min( $ratios ) : 0.5625;
        $ratio = max( 0.15, min( 2.5, $ratio ) );

        $normalized_media = ( $mobile_id !== $attachment_id )
            ? array( 'id' => $attachment_id, 'mobile_id' => $mobile_id )
            : null;

        return array(
            'id'              => $attachment_id,
            'mobile_id'       => $mobile_id,
            'media'           => $normalized_media,
            'small'           => $small_url,
            'medium'          => $medium_url,
            'large'           => $original_url,
            'ratio'           => $ratio,
            'intensity'       => $intensity,
            'is_synced_front' => (bool) $is_synced_front,
        );
    }
}

if ( ! function_exists( 'snowlight_get_wallpaper_data' ) ) {
    function snowlight_get_wallpaper_data() {
        static $cache = array();
        $source     = snowlight_wallpaper_get_source();
        $intensity  = snowlight_sanitize_wallpaper_intensity( get_theme_mod( 'snowlight_wallpaper_intensity', 'subtle' ) );
        $is_front   = ( is_front_page() && ! is_paged() );
        $hero_style = snowlight_hero_get_style();

        $key_parts = array(
            'source'     => $source,
            'intensity'  => $intensity,
            'is_front'   => $is_front ? 1 : 0,
            'hero_style' => $hero_style,
        );
        if ( snowlight_wallpaper_is_follow_mode_selected() ) {
            $hero_source             = snowlight_gallery_source( get_theme_mod( 'snowlight_hero_source', 'media' ) );
            $key_parts['hero_src']   = $hero_source;
            $key_parts['hero_img']   = (int) apply_filters( 'snowlight_hero_image_id', get_theme_mod( 'snowlight_hero_image', 0 ) );
            $key_parts['hero_gal']   = (string) get_theme_mod( 'snowlight_hero_gallery_ids', '' );
            $key_parts['hero_idx']   = get_theme_mod( 'snowlight_hero_gallery_index', array() );
            $key_parts['hero_ext']   = (string) get_theme_mod( 'snowlight_hero_external_url', '' );
            $key_parts['hero_ext_m'] = (string) get_theme_mod( 'snowlight_hero_external_mobile_url', '' );
            $key_parts['hero_disp']  = snowlight_sanitize_hero_display( get_theme_mod( 'snowlight_hero_display', 'auto' ) );
            if ( $is_front && is_home() ) {
                global $wp_query;
                $key_parts['q'] = ( $wp_query instanceof WP_Query ) ? spl_object_id( $wp_query ) : 0;
                $key_parts['p'] = ( $wp_query instanceof WP_Query && ! empty( $wp_query->posts ) )
                    ? wp_list_pluck( $wp_query->posts, 'ID' )
                    : array();
            }
        } elseif ( 'media' === $source ) {
            $key_parts['wp_id'] = (int) get_theme_mod( 'snowlight_wallpaper_id', 0 );
        } elseif ( 'gallery' === $source ) {
            $key_parts['wp_gal'] = (string) get_theme_mod( 'snowlight_wallpaper_gallery_ids', '' );
            $key_parts['wp_idx'] = get_theme_mod( 'snowlight_wallpaper_gallery_index', array() );
        } elseif ( 'external' === $source ) {
            $key_parts['wp_ext']   = (string) get_theme_mod( 'snowlight_wallpaper_external_url', '' );
            $key_parts['wp_ext_m'] = (string) get_theme_mod( 'snowlight_wallpaper_external_mobile_url', '' );
        }

        $cache_key = md5( wp_json_encode( $key_parts ) );
        if ( array_key_exists( $cache_key, $cache ) ) {
            return $cache[ $cache_key ];
        }
        if ( count( $cache ) > 16 ) {
            $cache = array();
        }

        $result = null;
        if ( snowlight_wallpaper_is_follow_mode_selected() ) {
            if ( 'cinematic' === $hero_style ) {
                if ( $is_front ) {
                    $hero_data = snowlight_get_hero_data();
                    if ( ! empty( $hero_data['media'] ) && ! empty( $hero_data['media']['desktop'] ) ) {
                        $result = snowlight_build_wallpaper_data( $hero_data['media'], 0, $intensity, true );
                    } elseif ( ! empty( $hero_data['image_id'] ) ) {
                        $result = snowlight_build_wallpaper_data( $hero_data['media'] ?? null, (int) $hero_data['image_id'], $intensity, true );
                    }
                    if ( is_array( $result ) ) {
                        if ( empty( $hero_data['is_custom'] ) ) {
                            $result['featured_id'] = (int) ( $hero_data['post_id'] ?? 0 );
                        } elseif (
                            'gallery' === snowlight_gallery_source( get_theme_mod( 'snowlight_hero_source', 'media' ) ) &&
                            empty( $hero_data['media']['desktop'] ) &&
                            ! empty( $hero_data['media']['id'] ) &&
                            empty( $hero_data['slides'] )
                        ) {
                            $result['gallery_pool'] = 'hero';
                        }
                    }
                } else {
                    $hero_source = snowlight_gallery_source( get_theme_mod( 'snowlight_hero_source', 'media' ) );
                    if ( 'gallery' === $hero_source || 'external' === $hero_source ) {
                        $hero_media = snowlight_gallery_media( 'hero' );
                        if ( is_array( $hero_media ) ) {
                            $result = snowlight_build_wallpaper_data( $hero_media, (int) ( $hero_media['id'] ?? 0 ), $intensity, false );
                        }
                        if ( ! is_array( $result ) && 'gallery' === $hero_source ) {
                            $fallback_media = snowlight_wallpaper_pick_gallery_media( 'hero', true );
                            if ( is_array( $fallback_media ) ) {
                                $result = snowlight_build_wallpaper_data( $fallback_media, (int) ( $fallback_media['id'] ?? 0 ), $intensity, false );
                            }
                        }
                        if ( is_array( $result ) && 'gallery' === $hero_source ) {
                            $result['gallery_pool'] = 'hero';
                        }
                    } else {
                        $hero_id = apply_filters( 'snowlight_hero_image_id', get_theme_mod( 'snowlight_hero_image', 0 ) );
                        if ( $hero_id ) {
                            $result = snowlight_build_wallpaper_data( null, $hero_id, $intensity, false );
                        }
                    }
                }
            }
        } elseif ( 'gallery' === $source || 'external' === $source ) {
            $media = snowlight_gallery_media( 'wallpaper' );
            if ( is_array( $media ) ) {
                $result = snowlight_build_wallpaper_data( $media, (int) ( $media['id'] ?? 0 ), $intensity, false );
                if ( is_array( $result ) && 'gallery' === $source ) {
                    $result['gallery_pool'] = 'wallpaper';
                }
            }
        } else {
            $result = snowlight_build_wallpaper_data( null, get_theme_mod( 'snowlight_wallpaper_id', 0 ), $intensity, false );
        }

        $cache[ $cache_key ] = $result;
        return $result;
    }
}

if ( ! function_exists( 'snowlight_is_front_hero_wallpaper_synced' ) ) {
    function snowlight_is_front_hero_wallpaper_synced() {
        if ( ! is_front_page() || is_paged() ) {
            return false;
        }
        $wallpaper = snowlight_get_wallpaper_data();
        return is_array( $wallpaper ) && ! empty( $wallpaper['is_synced_front'] );
    }
}

// A fixed decorative background isn't always the largest visible content.
// In compact mode reserve high priority for exactly one leading content image.
function snowlight_compact_image_priority() {
    global $wp_query;
    if ( ! is_front_page() || is_paged() || 'follow_hero_compact' !== snowlight_wallpaper_get_source()
        || ! snowlight_is_front_hero_wallpaper_synced() ) return '';
    $sections = snowlight_showcase_get_renderable_sections( 'before_posts' );
    if ( $sections ) return ! empty( $sections[0]['cards'][0]['image_url'] ) ? 'showcase' : '';
    if ( ! is_home() || empty( $wp_query->posts ) ) return '';
    $wallpaper = snowlight_get_wallpaper_data();
    foreach ( $wp_query->posts as $first ) {
        if ( (int) $first->ID === ( $wallpaper['featured_id'] ?? 0 ) ) continue;
        return ! post_password_required( $first ) && has_post_thumbnail( $first ) ? 'post' : '';
    }
    return '';
}

if ( ! function_exists( 'snowlight_render_synced_wallpaper_stage' ) ) {
    function snowlight_render_synced_wallpaper_stage() {
        $wallpaper = snowlight_get_wallpaper_data();
        if ( ! is_array( $wallpaper ) ) {
            return;
        }
        snowlight_render_wallpaper_stage( $wallpaper );
    }
}
add_action( 'wp_body_open', 'snowlight_render_synced_wallpaper_stage', 5 );

/** Hide intensity until an allowed wallpaper or dynamic source is active; retain saved value. */
function snowlight_wallpaper_customizer_has_image( $control ) {
	if ( in_array( snowlight_wallpaper_get_source(), array( 'gallery', 'external', 'follow_hero', 'follow_hero_compact' ), true ) ) {
		return true;
	}
	$setting = $control->manager->get_setting( 'snowlight_wallpaper_id' );
	$value = $setting ? $setting->value() : get_theme_mod( 'snowlight_wallpaper_id', 0 );
	return snowlight_sanitize_wallpaper_id( $value ) > 0;
}

if ( ! function_exists( 'snowlight_wallpaper_customize_register' ) ) {
    function snowlight_wallpaper_customize_register( $wp_customize ) {
        $wp_customize->add_section(
            'snowlight_wallpaper',
            array(
                'title'       => __( '站点壁纸', 'snowlight' ),
                'description' => __( '可选的前端背景壁纸。仅允许站点媒体库中的 JPEG、PNG、WebP 或 AVIF 图片，未设置时保持默认纯色背景。', 'snowlight' ),
                'priority'    => 45,
            )
        );

        $wp_customize->add_setting(
            'snowlight_wallpaper_id',
            array(
                'type'              => 'theme_mod',
                'default'           => 0,
                'sanitize_callback' => 'snowlight_sanitize_wallpaper_id',
                'transport'         => 'refresh',
            )
        );

        if ( class_exists( 'WP_Customize_Media_Control' ) ) {
            $wp_customize->add_control(
                new WP_Customize_Media_Control(
                    $wp_customize,
                    'snowlight_wallpaper_id',
                    array(
                        'label'       => __( '背景壁纸图片', 'snowlight' ),
                        'description' => __( '仅支持媒体库中的 JPEG、PNG、WebP 或 AVIF 图片（不支持 SVG 与 GIF）。', 'snowlight' ),
                        'section'     => 'snowlight_wallpaper',
                        'settings'    => 'snowlight_wallpaper_id',
                        'mime_type'   => 'image',
                        'priority'    => 10,
                    )
                )
            );
        }

        $wp_customize->add_setting(
            'snowlight_wallpaper_intensity',
            array(
                'type'              => 'theme_mod',
                'default'           => 'subtle',
                'sanitize_callback' => 'snowlight_sanitize_wallpaper_intensity',
                'transport'         => 'refresh',
            )
        );

        $wp_customize->add_control(
            'snowlight_wallpaper_intensity',
            array(
                'label'       => __( '壁纸显色强度', 'snowlight' ),
                'description' => __( '控制背景壁纸在浅色与深色模式下的柔和程度，各档位均保持正文高可读性。', 'snowlight' ),
                'section'     => 'snowlight_wallpaper',
                'type'        => 'select',
                'choices'     => array(
                    'subtle' => __( '柔和（默认）', 'snowlight' ),
                    'medium' => __( '适中', 'snowlight' ),
                    'strong' => __( '较强（仍保持高可读）', 'snowlight' ),
                ),
                'priority'    => 20,
                'active_callback' => 'snowlight_wallpaper_customizer_has_image',
            )
        );
    }
}
add_action( 'customize_register', 'snowlight_wallpaper_customize_register' );

if ( ! function_exists( 'snowlight_wallpaper_body_class' ) ) {
    function snowlight_wallpaper_body_class( $classes ) {
        $wallpaper = snowlight_get_wallpaper_data();
        if ( ! is_array( $wallpaper ) ) {
            return $classes;
        }

        return array_merge( $classes, snowlight_wallpaper_get_body_classes( $wallpaper ) );
    }
}
add_filter( 'body_class', 'snowlight_wallpaper_body_class' );

if ( ! function_exists( 'snowlight_enqueue_wallpaper_style' ) ) {
    function snowlight_enqueue_wallpaper_style() {
        if ( ! wp_style_is( 'snowlight-reading', 'enqueued' ) ) {
            return;
        }

        $wallpaper = snowlight_get_wallpaper_data();
        if ( ! is_array( $wallpaper ) ) {
            return;
        }

        // All wallpaper URLs are rendered once via the unified stage; avoid duplicate CSS URL requests.
        $css = sprintf(
            'body.sl-has-wallpaper{--sl-wallpaper-ratio:%s;}',
            sprintf( '%.4F', $wallpaper['ratio'] )
        );

        wp_add_inline_style( 'snowlight-reading', $css );
    }
}
add_action( 'wp_enqueue_scripts', 'snowlight_enqueue_wallpaper_style', 30 );


if ( ! function_exists( 'snowlight_enqueue_archive_styles' ) ) {
  function snowlight_enqueue_archive_styles() {
    if ( is_admin() || ! ( is_author() || is_category() || is_tag() ) || ! wp_style_is( 'snowlight-reading', 'enqueued' ) ) {
      return;
    }
    $file = trailingslashit( get_template_directory() ) . 'assets/archives.css';
    if ( ! is_readable( $file ) ) {
      return;
    }
    $theme      = wp_get_theme( get_template() );
    $parent_ver = $theme->exists() ? (string) $theme->get( 'Version' ) : '';
    $fallback   = '' !== $parent_ver ? $parent_ver : false;
    if ( function_exists( 'snowlight_asset_version' ) ) {
      $ver = snowlight_asset_version( $file, $fallback );
    } else {
      $mtime = filemtime( $file );
      $ver   = false !== $mtime ? (string) $mtime : $fallback;
    }
    snowlight_enqueue_optimized_style( 'snowlight-archives', 'assets/archives.css', array( 'snowlight-reading', 'snowlight-phase1' ), $ver );
  }
}
add_action( 'wp_enqueue_scripts', 'snowlight_enqueue_archive_styles', 26 );

/**
 * Enqueue progressive-enhancement comment thread collapsing script on singular views
 * with visible comments when threaded comments are enabled.
 */
function snowlight_enqueue_comment_threads_script() {
	if ( ! is_singular() || post_password_required() ) {
		return;
	}

	if ( ! get_option( 'thread_comments' ) ) {
		return;
	}

	if ( ! post_type_supports( (string) get_post_type(), 'comments' ) || (int) get_comments_number() <= 0 ) {
		return;
	}

	$parent_version = (string) wp_get_theme( get_template() )->get( 'Version' );

	snowlight_enqueue_optimized_script(
		'snowlight-comment-threads',
		'assets/comment-threads.js',
		array(),
		$parent_version,
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);

	wp_localize_script(
		'snowlight-comment-threads',
		'snowlightCommentThreads',
		array(
			/* translators: %d: total number of rendered replies in the thread. */
			'expandLabel'       => __( '共%d条回复，点击查看', 'snowlight' ),
			'collapseLabel'     => __( '收起回复', 'snowlight' ),
			'expandedStatus'    => __( '已展开全部回复', 'snowlight' ),
			'collapsedStatus'   => __( '已收起部分回复', 'snowlight' ),
			'activeReplyStatus' => __( '当前正在回复此条评论，已保持展开', 'snowlight' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'snowlight_enqueue_comment_threads_script' );

// Compatibility with the native bookmark-based Iro friend-link page.
require_once get_template_directory() . '/inc/friend-links.php';

/** Share artwork is independent of the visual hero, wallpaper and their preloads. */
function snowlight_home_share_data( $id ) {
    $id = absint( $id );
    $file = $id ? get_post( $id ) : null;
    if ( ! $file || 'attachment' !== $file->post_type || ! in_array( $file->post_status, array( 'inherit', 'publish' ), true )
        || $file->post_password || ! wp_attachment_is_image( $id )
        || ! in_array( get_post_mime_type( $id ), array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif' ), true ) ) return false;
    if ( $file->post_parent ) {
        $parent = get_post( $file->post_parent );
        if ( ! $parent || ! is_post_publicly_viewable( $parent ) || $parent->post_password ) return false;
    }
    $image = wp_get_attachment_image_src( $id, 'full' );
    if ( ! $image || (int) $image[1] < 1 || (int) $image[2] < 1 ) return false;
    $url = wp_parse_url( $image[0] );
    if ( empty( $url['host'] ) || ! in_array( $url['scheme'] ?? '', array( 'https', 'http' ), true )
        || array_intersect( array_keys( $url ), array( 'user', 'pass', 'fragment' ) )
        || ! filter_var( $image[0], FILTER_VALIDATE_URL ) ) return false;
    return $image;
}

function snowlight_sanitize_home_share_image( $value ) {
    return snowlight_home_share_data( $value ) ? absint( $value ) : 0;
}

function snowlight_home_share_enabled() {
    if ( ! get_theme_mod( 'snowlight_home_share_image' ) || ! is_front_page() || is_paged() || get_query_var( 'page' ) > 1
        || is_preview() || is_feed() || is_embed() || ( is_singular() && ( ! is_post_publicly_viewable( get_queried_object() ) || get_queried_object()->post_password ) ) ) return false;
    if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' )
        || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'SLIM_SEO_VER' ) ) return false;
    return apply_filters( 'snowlight_home_share_enabled', true );
}

// Inspect only the head on an opted-in homepage. Never duplicate another publisher's social metadata.
function snowlight_home_share_meta( $head ) {
    if ( preg_match( '~(?:og:image|twitter:image|primaryImageOfPage|property\s*=\s*["\']?og:|name\s*=\s*["\']?twitter:card)~i', $head ) ) return;
    $image = snowlight_home_share_data( get_theme_mod( 'snowlight_home_share_image' ) );
    if ( ! $image ) return;
    printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image[0] ) );
    printf( '<meta property="og:image:width" content="%d">' . "\n", (int) $image[1] );
    printf( '<meta property="og:image:height" content="%d">' . "\n", (int) $image[2] );
    printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image[0] ) );
}
