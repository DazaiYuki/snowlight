<?php
/** Media Library galleries and optional browser-loaded HTTPS image sources. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function snowlight_gallery_source( $value ) {
    return in_array( $value, array( 'media', 'gallery', 'external' ), true ) ? $value : 'media';
}
function snowlight_wallpaper_sanitize_source( $value ) {
    return in_array( $value, array( 'media', 'gallery', 'external', 'follow_hero', 'follow_hero_compact' ), true ) ? $value : 'media';
}
function snowlight_wallpaper_filter( $value ) {
    return in_array( $value, array( 'light', 'dim', 'dots', 'scanlines', 'grid', 'diagonal', 'vignette' ), true ) ? $value : 'none';
}
function snowlight_wallpaper_get_source() {
    return snowlight_wallpaper_sanitize_source( get_theme_mod( 'snowlight_wallpaper_source', 'media' ) );
}
function snowlight_wallpaper_is_follow_mode_selected() {
    return in_array( snowlight_wallpaper_get_source(), array( 'follow_hero', 'follow_hero_compact' ), true );
}
function snowlight_wallpaper_is_follow_mode_active() {
    return snowlight_wallpaper_is_follow_mode_selected() && function_exists( 'snowlight_hero_get_style' ) && 'cinematic' === snowlight_hero_get_style();
}

function snowlight_gallery_external_url( $value ) {
    if ( ! is_string( $value ) ) return '';
    $value = trim( $value );
    if ( '' === $value || strlen( $value ) > 2048 || preg_match( '~[\x00-\x20\x7f<>"\x27\\\\{},;]|%(?:0[0-9a-f]|1[0-9a-f]|20|22|25|27|2c|3[bce]|5[cbd]|7[bd])~i', $value ) ) return '';
    $parts = wp_parse_url( $value );
    if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['fragment'] ) || ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] ) ) return '';
    $host = strtolower( $parts['host'] );
    if ( ! preg_match( '~^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$~D', $host ) || preg_match( '~\.(?:localhost|local|internal|test|invalid|home|lan)$~D', $host ) || preg_match( '~\.svgz?$~i', rawurldecode( $parts['path'] ?? '' ) ) ) return '';
    return esc_url_raw( $value, array( 'https' ) ) === $value ? $value : '';
}

function snowlight_gallery_allowed_mime_map( $scope = 'hero' ) {
    if ( 'wallpaper' === $scope ) {
        return function_exists( 'snowlight_wallpaper_allowed_mimes' ) ? snowlight_wallpaper_allowed_mimes() : array(
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'avif'         => 'image/avif',
        );
    }
    return array(
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png'          => 'image/png',
        'webp'         => 'image/webp',
        'avif'         => 'image/avif',
        'gif'          => 'image/gif',
    );
}

function snowlight_gallery_is_allowed_local_file( $file_path, $allowed_map ) {
    if ( ! is_string( $file_path ) || '' === $file_path || ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
        return false;
    }
    $allowed_mimes = array_values( $allowed_map );
    $checked       = wp_check_filetype_and_ext( $file_path, wp_basename( $file_path ), $allowed_map );
    if ( ! is_array( $checked ) || empty( $checked['ext'] ) || empty( $checked['type'] ) || ! in_array( $checked['type'], $allowed_mimes, true ) ) {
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

/**
 * Validates a WordPress Media Library attachment URL (same-origin HTTP/HTTPS or public HTTPS CDN).
 * Never performs remote network I/O. Allows valid query strings and %20 encoded spaces.
 */
function snowlight_gallery_validate_media_url( $url, $scope = 'hero' ) {
    $scope = ( 'wallpaper' === $scope ) ? 'wallpaper' : 'hero';
    if ( ! is_string( $url ) || '' === $url || strlen( $url ) > 2048 ) {
        return '';
    }
    if ( 1 !== preg_match( '//u', $url ) ) {
        return '';
    }
    if (
        1 === preg_match( '/[\x00-\x20\x7F"\'()<>\\\\{};]/', $url ) ||
        1 === preg_match( '/[\x{0080}-\x{009F}\x{2028}\x{2029}]/u', $url ) ||
        false !== strpos( $url, '/*' ) ||
        false !== strpos( $url, '*/' ) ||
        1 === preg_match( '/%(?:0[0-9a-f]|1[0-9a-f]|22|27|28|29|3[bce]|5c|60|7[bdf])/i', $url )
    ) {
        return '';
    }
    if ( 1 !== preg_match( '~^([a-zA-Z][a-zA-Z0-9+.-]*)://([^/?#]+)(/[^#]*)?$~', $url, $m ) ) {
        return '';
    }
    if ( false !== strpos( $m[2], '@' ) || ':' === substr( $m[2], -1 ) ) {
        return '';
    }
    $parts = wp_parse_url( $url );
    if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['fragment'] ) ) {
        return '';
    }
    $scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
    $host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
    $port   = snowlight_wallpaper_normalize_port( $scheme, isset( $parts['port'] ) ? $parts['port'] : null );
    $path   = isset( $parts['path'] ) ? (string) $parts['path'] : '';
    if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host || 0 === $port || '' === $path || '/' !== $path[0] ) {
        return '';
    }
    $decoded_path = rawurldecode( $path );
    if ( 1 !== preg_match( '//u', $decoded_path ) || 1 === preg_match( '/[\x00-\x1F\x7F\\\\]/', $decoded_path ) ) {
        return '';
    }
    foreach ( array( $path, $decoded_path ) as $check_path ) {
        foreach ( explode( '/', $check_path ) as $segment ) {
            if ( '.' === $segment || '..' === $segment ) {
                return '';
            }
        }
    }
    if ( 1 === preg_match( '~\.svgz?$~i', $decoded_path ) ) {
        return '';
    }
    if ( 'wallpaper' === $scope && 1 === preg_match( '~\.gif$~i', $decoded_path ) ) {
        return '';
    }

    $home_parts  = wp_parse_url( home_url( '/' ) );
    $home_scheme = ( is_array( $home_parts ) && isset( $home_parts['scheme'] ) ) ? strtolower( (string) $home_parts['scheme'] ) : '';
    $home_host   = ( is_array( $home_parts ) && isset( $home_parts['host'] ) ) ? strtolower( (string) $home_parts['host'] ) : '';
    $home_port   = snowlight_wallpaper_normalize_port( $home_scheme, ( is_array( $home_parts ) && isset( $home_parts['port'] ) ) ? $home_parts['port'] : null );

    $same_origin = ( '' !== $home_host && $home_port > 0 && $scheme === $home_scheme && $host === $home_host && $port === $home_port );
    if ( ! $same_origin ) {
        if ( 'https' !== $scheme || 443 !== $port || strlen( $host ) > 253 ) {
            return '';
        }
        if ( false !== filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP ) ) {
            return '';
        }
        if (
            1 !== preg_match( '~^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$~D', $host ) ||
            1 === preg_match( '~(?:^|\.)(?:localhost|local|localdomain|internal|intranet|test|invalid|home|lan|arpa)$~D', $host )
        ) {
            return '';
        }
    }

    return esc_url_raw( $url, array( 'http', 'https' ) ) === $url ? $url : '';
}

/**
 * Validates a publicly displayable WordPress Media Library raster attachment ID.
 * Supports local uploads and offloaded/CDN attachments without remote requests or reading outside uploads.
 */
function snowlight_gallery_validate_attachment_id( $id, $scope = 'hero' ) {
    $scope         = ( 'wallpaper' === $scope ) ? 'wallpaper' : 'hero';
    $attachment_id = function_exists( 'snowlight_wallpaper_parse_id' )
        ? snowlight_wallpaper_parse_id( $id )
        : snowlight_sanitize_hero_image_id( $id );
    if ( $attachment_id <= 0 ) {
        return 0;
    }

    $post = get_post( $attachment_id );
    if ( ! ( $post instanceof WP_Post ) || 'attachment' !== $post->post_type || ! in_array( $post->post_status, array( 'inherit', 'publish' ), true ) || ! empty( $post->post_password ) ) {
        return 0;
    }
    if ( $post->post_parent > 0 ) {
        $parent = get_post( $post->post_parent );
        if ( ! ( $parent instanceof WP_Post ) || 'publish' !== $parent->post_status || ! empty( $parent->post_password ) || ! is_post_type_viewable( $parent->post_type ) ) {
            return 0;
        }
    }
    if ( ! wp_attachment_is_image( $attachment_id ) ) {
        return 0;
    }

    $allowed_map   = snowlight_gallery_allowed_mime_map( $scope );
    $allowed_mimes = array_values( $allowed_map );
    $post_mime     = get_post_mime_type( $attachment_id );
    if ( ! is_string( $post_mime ) || ! in_array( $post_mime, $allowed_mimes, true ) ) {
        return 0;
    }

    $raw_meta = get_post_meta( $attachment_id, '_wp_attached_file', true );
    if ( is_string( $raw_meta ) && '' !== $raw_meta ) {
        if ( false !== strpos( $raw_meta, "\0" ) || 1 === preg_match( '~(?:^|[\\\\/])\.\.(?:[\\\\/]|$)~', $raw_meta ) || 1 === preg_match( '~^[a-zA-Z][a-zA-Z0-9+.-]*://~', $raw_meta ) ) {
            return 0;
        }
    }

    $attached_file = get_attached_file( $attachment_id, true );
    if ( is_string( $attached_file ) && '' !== $attached_file ) {
        if ( false !== strpos( $attached_file, "\0" ) || 1 === preg_match( '~(?:^|[\\\\/])\.\.(?:[\\\\/]|$)~', $attached_file ) || 1 === preg_match( '~^[a-zA-Z][a-zA-Z0-9+.-]*://~', $attached_file ) ) {
            return 0;
        }
        $upload_dir = wp_get_upload_dir();
        if ( ! is_array( $upload_dir ) || ! empty( $upload_dir['error'] ) || empty( $upload_dir['basedir'] ) ) {
            return 0;
        }
        $base_norm = rtrim( wp_normalize_path( (string) $upload_dir['basedir'] ), '/' ) . '/';
        $file_norm = wp_normalize_path( $attached_file );
        if ( 0 !== strpos( $file_norm, $base_norm ) ) {
            return 0;
        }
        if ( is_link( $attached_file ) || file_exists( $attached_file ) ) {
            $base_real = realpath( (string) $upload_dir['basedir'] );
            $file_real = realpath( $attached_file );
            if ( false === $base_real || false === $file_real ) {
                return 0;
            }
            $base_real_prefix = rtrim( wp_normalize_path( $base_real ), '/' ) . '/';
            $file_real_norm   = wp_normalize_path( $file_real );
            if ( 0 !== strpos( $file_real_norm, $base_real_prefix ) ) {
                return 0;
            }
            if ( ! snowlight_gallery_is_allowed_local_file( $file_real, $allowed_map ) ) {
                return 0;
            }
        } else {
            $ext = strtolower( (string) pathinfo( $file_norm, PATHINFO_EXTENSION ) );
            if ( '' !== $ext ) {
                $allowed_exts = array();
                foreach ( array_keys( $allowed_map ) as $ext_group ) {
                    foreach ( explode( '|', $ext_group ) as $e ) {
                        $allowed_exts[] = $e;
                    }
                }
                if ( ! in_array( $ext, $allowed_exts, true ) ) {
                    return 0;
                }
            }
        }
    }

    $image_src = wp_get_attachment_image_src( $attachment_id, 'full' );
    if ( ! is_array( $image_src ) || empty( $image_src[0] ) || ! is_string( $image_src[0] ) ) {
        return 0;
    }
    if ( '' === snowlight_gallery_validate_media_url( $image_src[0], $scope ) ) {
        return 0;
    }

    return $attachment_id;
}

function snowlight_gallery_valid_id( $id, $scope = 'hero' ) {
    return snowlight_gallery_validate_attachment_id( $id, $scope );
}

function snowlight_gallery_attachment_url( $id, $scope = 'hero', $size = 'full' ) {
    $id = snowlight_gallery_valid_id( $id, $scope );
    if ( ! $id ) {
        return '';
    }
    $src = wp_get_attachment_image_src( $id, $size );
    if ( is_array( $src ) && ! empty( $src[0] ) && is_string( $src[0] ) ) {
        $valid = snowlight_gallery_validate_media_url( $src[0], $scope );
        if ( '' !== $valid ) {
            return $valid;
        }
    }
    if ( 'full' !== $size ) {
        $full_src = wp_get_attachment_image_src( $id, 'full' );
        if ( is_array( $full_src ) && ! empty( $full_src[0] ) && is_string( $full_src[0] ) ) {
            return snowlight_gallery_validate_media_url( $full_src[0], $scope );
        }
    }
    return '';
}

function snowlight_gallery_csv( $raw, $scope = 'hero' ) {
    if ( ! is_string( $raw ) || strlen( $raw ) > 1000 ) return null;
    $trimmed = trim( $raw );
    if ( '' === $trimmed ) return '';
    if ( ! preg_match( '/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D', $trimmed ) ) return null;
    $ids = array_values( array_unique( explode( ',', $trimmed ) ) );
    if ( count( $ids ) > 60 ) return null;
    foreach ( $ids as $id ) {
        if ( (string) (int) $id !== $id || ! snowlight_gallery_valid_id( $id, $scope ) || ! current_user_can( 'read_post', (int) $id ) ) {
            return null;
        }
    }
    return implode( ',', $ids );
}
function snowlight_gallery_csv_hero( $raw ) {
    return snowlight_gallery_csv( $raw, 'hero' );
}
function snowlight_gallery_csv_wallpaper( $raw ) {
    return snowlight_gallery_csv( $raw, 'wallpaper' );
}

/** Keep the editor's playback options in step with the front-end image pools. */
function snowlight_gallery_orientation( $id ) {
    $w = 0;
    $h = 0;
    $m = wp_get_attachment_metadata( $id );
    if ( is_array( $m ) && ! empty( $m['width'] ) && ! empty( $m['height'] ) ) {
        $w = (int) $m['width'];
        $h = (int) $m['height'];
    } else {
        $src = wp_get_attachment_image_src( $id, 'full' );
        if ( is_array( $src ) && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
            $w = (int) $src[1];
            $h = (int) $src[2];
        }
    }
    return ( $w > 0 && $h > 0 && ( (float) $w / (float) $h ) < 0.9 ) ? 'long' : 'wide';
}

function snowlight_gallery_reindex( $scope ) {
    if ( ! in_array( $scope, array( 'hero', 'wallpaper' ), true ) ) return;
    $csv = get_theme_mod( "snowlight_{$scope}_gallery_ids", '' );
    $index = array( 'csv' => $csv, 'wide' => array(), 'long' => array() );
    foreach ( explode( ',', (string) $csv ) as $id ) {
        $id = snowlight_gallery_valid_id( $id, $scope );
        if ( ! $id ) continue;
        $bucket = snowlight_gallery_orientation( $id );
        $index[ $bucket ][] = $id;
    }
    set_theme_mod( "snowlight_{$scope}_gallery_index", $index );
}

function snowlight_gallery_pick( $scope, $orientation, $fallback = true ) {
    if ( ! in_array( $scope, array( 'hero', 'wallpaper' ), true ) || ! in_array( $orientation, array( 'wide', 'long' ), true ) || 'gallery' !== get_theme_mod( "snowlight_{$scope}_source", 'media' ) ) return 0;
    $index = get_theme_mod( "snowlight_{$scope}_gallery_index", array() );
    if ( ! is_array( $index ) || ( $index['csv'] ?? null ) !== get_theme_mod( "snowlight_{$scope}_gallery_ids", '' ) ) return 0;
    $buckets = array( $orientation );
    if ( $fallback ) $buckets[] = 'wide' === $orientation ? 'long' : 'wide';
    foreach ( $buckets as $key ) {
        $ids = isset( $index[ $key ] ) && is_array( $index[ $key ] ) ? array_slice( $index[ $key ], 0, 60 ) : array();
        shuffle( $ids );
        foreach ( array_slice( $ids, 0, 6 ) as $id ) {
            if ( $valid = snowlight_gallery_valid_id( $id, $scope ) ) {
                return $valid;
            }
        }
    }
    return 0;
}

function snowlight_gallery_media( $scope ) {
    $source = get_theme_mod( "snowlight_{$scope}_source", 'media' );
    if ( 'external' === $source ) {
        $desktop = snowlight_gallery_external_url( get_theme_mod( "snowlight_{$scope}_external_url", '' ) );
        $mobile  = snowlight_gallery_external_url( get_theme_mod( "snowlight_{$scope}_external_mobile_url", '' ) );
        if ( $desktop || $mobile ) {
            return array( 'desktop' => $desktop ?: $mobile, 'mobile' => $mobile ?: $desktop, 'id' => 0, 'mobile_id' => 0 );
        }
    } elseif ( 'gallery' === $source ) {
        static $picks = array();
        $csv       = (string) get_theme_mod( "snowlight_{$scope}_gallery_ids", '' );
        $index     = get_theme_mod( "snowlight_{$scope}_gallery_index", array() );
        $cache_key = $scope . '|' . $csv . '|' . md5( wp_json_encode( $index ) );
        if ( array_key_exists( $cache_key, $picks ) ) {
            return $picks[ $cache_key ];
        }
        // Sample each orientation once. A missing orientation reuses the
        // original pick, rather than drawing a second image from that pool.
        if ( 'hero' === $scope && snowlight_wallpaper_is_follow_mode_active() ) {
            $matched = snowlight_wallpaper_pick_gallery_media( 'hero', true );
            if ( $matched ) return $picks[ $cache_key ] = $matched;
        }
        $id     = snowlight_gallery_pick( $scope, 'wide', false );
        $mobile = snowlight_gallery_pick( $scope, 'long', false ) ?: $id;
        $id     = $id ?: $mobile;
        if ( count( $picks ) > 16 ) {
            $picks = array();
        }
        $picks[ $cache_key ] = $id ? array( 'id' => $id, 'mobile_id' => $mobile ) : null;
        return $picks[ $cache_key ];
    }
    return null;
}

function snowlight_gallery_safe_srcset( $attachment_id, $size, $scope = 'hero' ) {
    $raw = wp_get_attachment_image_srcset( $attachment_id, $size );
    if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
        return '';
    }
    $valid = array();
    $entries = preg_split( '/,\s+/', trim( $raw ) );
    if ( ! is_array( $entries ) ) {
        return '';
    }
    foreach ( $entries as $entry ) {
        $entry = trim( $entry );
        if ( '' === $entry ) {
            continue;
        }
        $parts = preg_split( '/\s+/', $entry );
        if ( ! is_array( $parts ) || empty( $parts[0] ) ) {
            continue;
        }
        $url = snowlight_gallery_validate_media_url( $parts[0], $scope );
        if ( '' === $url ) {
            continue;
        }
        if ( isset( $parts[1] ) && preg_match( '/^(?:[1-9]\d*w|[0-9]+(?:\.[0-9]+)?x)$/D', $parts[1] ) ) {
            $valid[] = $url . ' ' . $parts[1];
        } else {
            $valid[] = $url;
        }
    }
    return implode( ', ', $valid );
}

function snowlight_gallery_image( $media, $fallback_id, $size, $icon, $attrs, $scope = 'hero' ) {
    if ( ! is_array( $media ) ) {
        return $fallback_id > 0 ? wp_get_attachment_image( $fallback_id, $size, $icon, $attrs ) : '';
    }
    $srcset     = '';
    $has_widths = false;
    $img        = '';
    if ( ! empty( $media['id'] ) ) {
        $img = wp_get_attachment_image( $media['id'], $size, false, $attrs );
        if ( ! empty( $media['mobile_id'] ) && $media['mobile_id'] !== $media['id'] ) {
            $srcset = snowlight_gallery_safe_srcset( $media['mobile_id'], $size, $scope );
            if ( '' !== $srcset ) {
                $has_widths = ( false !== strpos( $srcset, 'w' ) );
            } else {
                $srcset = snowlight_gallery_attachment_url( $media['mobile_id'], $scope, 'medium_large' );
            }
        }
    } elseif ( ! empty( $media['desktop'] ) ) {
        $img = '<img src="' . esc_url( $media['desktop'], array( 'https' ) ) . '" referrerpolicy="no-referrer"';
        foreach ( array( 'class', 'alt', 'loading', 'fetchpriority', 'decoding' ) as $attr ) {
            if ( isset( $attrs[ $attr ] ) ) {
                $img .= ' ' . $attr . '="' . esc_attr( $attrs[ $attr ] ) . '"';
            }
        }
        $img .= '>';
        if ( ! empty( $media['mobile'] ) && $media['mobile'] !== $media['desktop'] ) {
            $srcset = $media['mobile'];
        }
    }
    if ( '' === $img ) {
        return '';
    }
    if ( '' !== $srcset ) {
        $sizes_attr = $has_widths ? ' sizes="100vw"' : '';
        $img = '<picture class="sl-hero-picture"><source media="(max-width: 768px)" srcset="' . esc_attr( $srcset ) . '"' . $sizes_attr . '>' . $img . '</picture>';
    }
    if ( 'hero' === $scope && ! empty( $media['id'] ) && 'gallery' === get_theme_mod( 'snowlight_hero_source' )
        && in_array( $attrs['class'] ?? '', array( 'site-hero__image', 'sl-hero-cinematic__image', 'sl-hero-editorial__image' ), true ) ) {
        $config = snowlight_wallpaper_build_gallery_config( 'hero', 'cover', $attrs['fetchpriority'] ?? 'high' );
        if ( $config ) {
            $config['hero'] = $attrs['class'];
            $config['sizes'] = $attrs['sizes'] ?? '100vw';
            return snowlight_gallery_markup( $config, $img, true );
        }
    }
    return $img;
}

add_action( 'rest_api_init', static function() {
    register_rest_route( 'snowlight/v1', '/gallery', array(
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'args' => array(
            'pool' => array( 'default' => 'hero', 'enum' => array( 'hero', 'wallpaper' ) ),
            'orientation' => array( 'default' => 'wide', 'enum' => array( 'wide', 'long' ) ),
            'format' => array( 'default' => 'redirect', 'enum' => array( 'redirect', 'json' ) ),
        ),
        'callback' => static function( $request ) {
            $pool = $request['pool'];
            $id   = snowlight_gallery_pick( $pool, $request['orientation'] );
            $url  = $id ? snowlight_gallery_attachment_url( $id, $pool, 'full' ) : '';
            if ( ! $url ) {
                return new WP_REST_Response( array( 'code' => 'gallery_unavailable' ), 404, array( 'Cache-Control' => 'no-store' ) );
            }
            return 'json' === $request['format']
                ? new WP_REST_Response( array( 'url' => $url ), 200, array( 'Cache-Control' => 'no-store' ) )
                : new WP_REST_Response( null, 302, array( 'Location' => $url, 'Cache-Control' => 'no-store' ) );
        },
    ) );
} );

require_once __DIR__ . '/wallpaper-layout.php';
