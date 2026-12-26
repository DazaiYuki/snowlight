<?php
/**
 * Optional homepage hero styles (Cinematic Full Image, Editorial Split, and Notification/Event Slideshow).
 *
 * Keeps the existing classic default hero and settings untouched unless opted in.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SNOWLIGHT_HERO_SLIDES_MIN', 3 );
define( 'SNOWLIGHT_HERO_SLIDES_MAX', 5 );
define( 'SNOWLIGHT_HERO_INTERVAL_MIN', 4 );
define( 'SNOWLIGHT_HERO_INTERVAL_MAX', 15 );
define( 'SNOWLIGHT_HERO_INTERVAL_DEFAULT', 6 );

/**
 * Returns supported homepage hero style keys.
 *
 * @return array<string, string>
 */
function snowlight_hero_get_style_choices() {
	return array(
		'classic'   => __( '经典默认（保持现有头图）', 'snowlight' ),
		'cinematic' => __( '电影感全幅图', 'snowlight' ),
		'editorial' => __( '编辑分栏式', 'snowlight' ),
		'slideshow' => __( '公告 / 活动轮播', 'snowlight' ),
	);
}

/**
 * Allowed raster MIME types for Media Library hero images.
 *
 * @return string[]
 */
function snowlight_hero_allowed_image_mimes() {
	return array(
		'image/jpeg',
		'image/png',
		'image/webp',
		'image/avif',
		'image/gif',
	);
}

/**
 * Sanitizes the selected hero style.
 *
 * @param mixed $value Candidate style value.
 * @return string
 */
function snowlight_hero_sanitize_style( $value ) {
	$choices = snowlight_hero_get_style_choices();
	if ( is_string( $value ) && isset( $choices[ $value ] ) ) {
		return $value;
	}
	return 'classic';
}

/**
 * Sanitizes the configured slide count, constrained strictly to 3–5.
 *
 * @param mixed $value Candidate slide count.
 * @return int
 */
function snowlight_hero_sanitize_slide_count( $value ) {
	if ( ! is_numeric( $value ) ) {
		return SNOWLIGHT_HERO_SLIDES_MIN;
	}
	$count = (int) $value;
	if ( $count < SNOWLIGHT_HERO_SLIDES_MIN ) {
		return SNOWLIGHT_HERO_SLIDES_MIN;
	}
	if ( $count > SNOWLIGHT_HERO_SLIDES_MAX ) {
		return SNOWLIGHT_HERO_SLIDES_MAX;
	}
	return $count;
}

/**
 * Sanitizes automatic transition interval in seconds (4–15s).
 *
 * @param mixed $value Candidate interval in seconds.
 * @return int
 */
function snowlight_hero_sanitize_interval( $value ) {
	if ( ! is_numeric( $value ) ) {
		return SNOWLIGHT_HERO_INTERVAL_DEFAULT;
	}
	$seconds = (int) $value;
	if ( $seconds < SNOWLIGHT_HERO_INTERVAL_MIN ) {
		return SNOWLIGHT_HERO_INTERVAL_DEFAULT;
	}
	if ( $seconds > SNOWLIGHT_HERO_INTERVAL_MAX ) {
		return SNOWLIGHT_HERO_INTERVAL_MAX;
	}
	return $seconds;
}

/**
 * Sanitizes a checkbox value to boolean.
 *
 * @param mixed $value Candidate boolean.
 * @return bool
 */
function snowlight_hero_sanitize_checkbox( $value ) {
	if ( is_scalar( $value ) ) {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}
	return false;
}

/** Older installations have no saved value and keep their existing captions. */
function snowlight_hero_show_text(): bool {
	return snowlight_hero_sanitize_checkbox( get_theme_mod( 'snowlight_hero_show_text', true ) );
}

/** Without an image or copy, use the normal header instead of an empty cover. */
function snowlight_has_front_hero(): bool {
	if ( ! is_front_page() || is_paged() ) {
		return false;
	}
	if ( snowlight_hero_show_text() ) {
		return true;
	}
	$data = snowlight_get_hero_data( $slideshow );
	return $slideshow || ! empty( $data['media'] ) || snowlight_get_hero_image_id( $data ) > 0;
}

/**
 * Internal bounded single-line text sanitizer.
 *
 * @param mixed $value      Candidate text.
 * @param int   $max_length Maximum UTF-8 character length.
 * @return string
 */
function snowlight_hero_sanitize_bounded_text( $value, $max_length ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$clean = trim( sanitize_text_field( $value ) );
	if ( '' === $clean ) {
		return '';
	}
	if ( $max_length > 0 ) {
		$clean = function_exists( 'mb_substr' )
			? mb_substr( $clean, 0, $max_length, 'UTF-8' )
			: substr( $clean, 0, $max_length );
	}
	return trim( $clean );
}

/**
 * Sanitizes short badge / CTA text (max 40 chars).
 *
 * @param mixed $value Candidate text.
 * @return string
 */
function snowlight_hero_sanitize_short_text( $value ) {
	return snowlight_hero_sanitize_bounded_text( $value, 40 );
}

/**
 * Sanitizes slide or hero titles (max 140 chars).
 *
 * @param mixed $value Candidate title.
 * @return string
 */
function snowlight_hero_sanitize_title_text( $value ) {
	return snowlight_hero_sanitize_bounded_text( $value, 140 );
}

/**
 * Sanitizes slide or hero subtitles (max 240 chars).
 *
 * @param mixed $value Candidate subtitle.
 * @return string
 */
function snowlight_hero_sanitize_subtitle_text( $value ) {
	return snowlight_hero_sanitize_bounded_text( $value, 240 );
}

/**
 * Sanitizes a hero or slide URL, restricting to safe http/https links or relative paths.
 *
 * @param mixed $value Candidate URL.
 * @return string
 */
function snowlight_hero_sanitize_url( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = trim( $value );
	if ( '' === $value ) {
		return '';
	}
	// Resolve root-relative paths (e.g. "/events/") while rejecting protocol-relative "//" and "/\".
	if ( '/' === $value[0] ) {
		if ( strlen( $value ) > 1 && ( '/' === $value[1] || '\\' === $value[1] ) ) {
			return '';
		}
		$value = home_url( $value );
	} elseif ( ! preg_match( '#^https?://#i', $value ) ) {
		return '';
	}
	$sanitized = esc_url_raw( $value, array( 'http', 'https' ) );
	if ( ! is_string( $sanitized ) || '' === $sanitized ) {
		return '';
	}
	$parts = wp_parse_url( $sanitized );
	if (
		! is_array( $parts ) ||
		empty( $parts['scheme'] ) ||
		! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ||
		empty( $parts['host'] ) ||
		preg_match( '/[\s%]/', $parts['host'] )
	) {
		return '';
	}
	return $sanitized;
}

/**
 * Validates and constrains an attachment ID to a live, non-trashed raster image in the WP Media Library.
 *
 * @param mixed $value Candidate attachment ID.
 * @return int
 */
function snowlight_hero_sanitize_attachment_id( $value ) {
	if ( function_exists( 'snowlight_gallery_validate_attachment_id' ) ) {
		return snowlight_gallery_validate_attachment_id( $value, 'hero' );
	}
	$attachment_id = snowlight_sanitize_hero_image_id( $value );
	if ( $attachment_id <= 0 ) {
		return 0;
	}
	$attachment = get_post( $attachment_id );
	if ( ! ( $attachment instanceof WP_Post ) || 'attachment' !== $attachment->post_type ) {
		return 0;
	}
	if ( ! in_array( $attachment->post_status, array( 'inherit', 'publish' ), true ) || ! empty( $attachment->post_password ) ) {
		return 0;
	}
	if ( $attachment->post_parent > 0 ) {
		$parent = get_post( $attachment->post_parent );
		if (
			! ( $parent instanceof WP_Post ) ||
			'publish' !== $parent->post_status ||
			! empty( $parent->post_password ) ||
			! is_post_type_viewable( $parent->post_type )
		) {
			return 0;
		}
	}
	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return 0;
	}
	$mime_type = get_post_mime_type( $attachment_id );
	if ( ! is_string( $mime_type ) || ! in_array( $mime_type, snowlight_hero_allowed_image_mimes(), true ) ) {
		return 0;
	}
	$image_src = wp_get_attachment_image_src( $attachment_id, 'full' );
	if ( ! is_array( $image_src ) || empty( $image_src[0] ) || ! is_string( $image_src[0] ) ) {
		return 0;
	}
	return $attachment_id;
}

/**
 * Returns the active homepage hero style.
 *
 * @return string
 */
function snowlight_hero_get_style() {
	return snowlight_hero_sanitize_style( get_theme_mod( 'snowlight_hero_style', 'classic' ) );
}

/**
 * Returns the configured slideshow slot count (3–5).
 *
 * @return int
 */
function snowlight_hero_get_slide_count() {
	return snowlight_hero_sanitize_slide_count( get_theme_mod( 'snowlight_hero_slide_count', SNOWLIGHT_HERO_SLIDES_MIN ) );
}

/**
 * Returns the configured slideshow interval in seconds (4–15).
 *
 * @return int
 */
function snowlight_hero_get_slideshow_interval() {
	return snowlight_hero_sanitize_interval( get_theme_mod( 'snowlight_hero_slideshow_interval', SNOWLIGHT_HERO_INTERVAL_DEFAULT ) );
}

/**
 * Returns whether slideshow autoplay is enabled in Customizer.
 *
 * @return bool
 */
function snowlight_hero_is_slideshow_autoplay() {
	return snowlight_hero_sanitize_checkbox( get_theme_mod( 'snowlight_hero_slideshow_autoplay', true ) );
}

/**
 * Returns sanitized configured slides within the constrained 3–5 slot limit.
 *
 * A slide is included when it has a valid WP Media Library raster image or a non-empty title.
 *
 * @return array<int, array{image_id:int,badge:string,title:string,subtitle:string,link:string}>
 */
function snowlight_hero_get_slides() {
	$slot_count = snowlight_hero_get_slide_count();
	$raw_ids    = array();

	for ( $i = 1; $i <= $slot_count; $i++ ) {
		$candidate_id = snowlight_sanitize_hero_image_id( get_theme_mod( "snowlight_hero_slide_{$i}_image", 0 ) );
		if ( $candidate_id > 0 ) {
			$raw_ids[] = $candidate_id;
		}
	}

	if ( ! empty( $raw_ids ) && function_exists( '_prime_post_caches' ) ) {
		_prime_post_caches( array_values( array_unique( $raw_ids ) ), false, true );
	}

	$slides    = array();
	$show_text = snowlight_hero_show_text();
	for ( $i = 1; $i <= $slot_count; $i++ ) {
		$image_id = snowlight_hero_sanitize_attachment_id( get_theme_mod( "snowlight_hero_slide_{$i}_image", 0 ) );
		$badge    = snowlight_hero_sanitize_short_text( get_theme_mod( "snowlight_hero_slide_{$i}_badge", '' ) );
		$title    = snowlight_hero_sanitize_title_text( get_theme_mod( "snowlight_hero_slide_{$i}_title", '' ) );
		$subtitle = snowlight_hero_sanitize_subtitle_text( get_theme_mod( "snowlight_hero_slide_{$i}_subtitle", '' ) );
		$link     = snowlight_hero_sanitize_url( get_theme_mod( "snowlight_hero_slide_{$i}_link", '' ) );

		$media = snowlight_gallery_media( "hero_slide_{$i}" );
		if ( ! $show_text ) {
			$badge = $title = $subtitle = $link = '';
		}
		if ( $image_id <= 0 && ! $media && '' === $title ) {
			continue;
		}

		$slides[] = array(
			'image_id' => $image_id,
			'media' => $media,
			'badge'    => $badge,
			'title'    => $title,
			'subtitle' => $subtitle,
			'link'     => $link,
		);
	}

	return $slides;
}

/**
 * Checks whether the front-page hero is actively rendering custom slideshow slides.
 *
 * @return bool
 */
function snowlight_hero_is_custom_slideshow_active() {
	if ( ! is_front_page() || is_paged() ) {
		return false;
	}
	if ( 'slideshow' !== snowlight_hero_get_style() ) {
		return false;
	}
	return ! empty( snowlight_hero_get_slides() );
}

/**
 * Returns hero-data override when a custom slideshow is active so index.php does not
 * erroneously suppress an unrendered auto-featured post from the homepage article list.
 *
 * Returns null for classic, cinematic, editorial, and unconfigured slideshow fallback,
 * preserving original featured-post resolution, suppression, and skip-link targets.
 *
 * @return array{image_id:int,post_id:int,is_custom:bool}|null
 */
function snowlight_hero_get_slideshow_override_data() {
	if ( ! is_front_page() || is_paged() ) {
		return null;
	}
	if ( 'slideshow' !== snowlight_hero_get_style() ) {
		return null;
	}
	$slides = snowlight_hero_get_slides();
	if ( empty( $slides ) ) {
		return null;
	}

	$first_image_id = ! empty( $slides[0]['image_id'] ) ? absint( $slides[0]['image_id'] ) : 0;

	return array(
		'image_id'  => $first_image_id,
		'post_id'   => 0,
		'is_custom' => true,
	);
}

/**
 * Active callback: true when Customizer style is cinematic or editorial.
 *
 * @param WP_Customize_Control $control Customizer control instance.
 * @return bool
 */
function snowlight_hero_customizer_is_enhanced_single( $control ) {
	$setting = $control->manager->get_setting( 'snowlight_hero_style' );
	$style   = $setting ? snowlight_hero_sanitize_style( $setting->value() ) : snowlight_hero_get_style();
	return in_array( $style, array( 'cinematic', 'editorial' ), true );
}

/**
 * Active callback: true when Customizer style is slideshow.
 *
 * @param WP_Customize_Control $control Customizer control instance.
 * @return bool
 */
function snowlight_hero_customizer_is_slideshow( $control ) {
	$setting = $control->manager->get_setting( 'snowlight_hero_style' );
	$style   = $setting ? snowlight_hero_sanitize_style( $setting->value() ) : snowlight_hero_get_style();
	return 'slideshow' === $style;
}

/** Autoplay interval is only relevant when the slideshow actually rotates. */
function snowlight_hero_customizer_is_slideshow_autoplay( $control ) {
	if ( ! snowlight_hero_customizer_is_slideshow( $control ) ) {
		return false;
	}
	$setting = $control->manager->get_setting( 'snowlight_hero_slideshow_autoplay' );
	return snowlight_hero_sanitize_checkbox( $setting ? $setting->value() : get_theme_mod( 'snowlight_hero_slideshow_autoplay', true ) );
}


/**
 * Active callback: true when slideshow is selected and the control's slide slot is within slide_count.
 *
 * @param WP_Customize_Control $control Customizer control instance.
 * @return bool
 */
function snowlight_hero_customizer_is_slide_slot_active( $control ) {
	if ( ! snowlight_hero_customizer_is_slideshow( $control ) ) {
		return false;
	}
	if ( ! preg_match( '/^snowlight_hero_slide_([1-5])_/', (string) $control->id, $matches ) ) {
		return false;
	}
	$slot          = (int) $matches[1];
	$count_setting = $control->manager->get_setting( 'snowlight_hero_slide_count' );
	$slide_count   = $count_setting ? snowlight_hero_sanitize_slide_count( $count_setting->value() ) : snowlight_hero_get_slide_count();
	return $slot <= $slide_count;
}

/**
 * Registers homepage hero style and slideshow controls in the existing `snowlight_hero` Customizer section.
 *
 * @param WP_Customize_Manager $wp_customize Theme Customizer manager.
 */
function snowlight_hero_styles_customize_register( $wp_customize ) {
	if ( ! $wp_customize->get_section( 'snowlight_hero' ) ) {
		return;
	}

	$wp_customize->add_setting(
		'snowlight_hero_style',
		array(
			'type'              => 'theme_mod',
			'default'           => 'classic',
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_hero_sanitize_style',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_style',
		array(
			'label'       => __( '头图样式', 'snowlight' ),
			'description' => __( '默认为经典样式，保持现有头图与设置不变；可切换为电影感全幅图、编辑分栏式或公告 / 活动轮播。', 'snowlight' ),
			'section'     => 'snowlight_hero',
			'priority'    => 5,
			'type'        => 'select',
			'choices'     => snowlight_hero_get_style_choices(),
		)
	);

	// Optional copy / CTA controls for cinematic and editorial layouts (non-featured cover mode).
	$wp_customize->add_setting(
		'snowlight_hero_subtitle',
		array(
			'type'              => 'theme_mod',
			'default'           => '',
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_hero_sanitize_subtitle_text',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_subtitle',
		array(
			'label'           => __( '头图副标题 / 导语（可选）', 'snowlight' ),
			'description'     => __( '用于电影感全幅图或编辑分栏式的自定义封面；自动精选文章时默认提取文章摘要。', 'snowlight' ),
			'section'         => 'snowlight_hero',
			'priority'        => 22,
			'type'            => 'textarea',
			'active_callback' => 'snowlight_hero_customizer_is_enhanced_single',
		)
	);

	$wp_customize->add_setting(
		'snowlight_hero_cta_url',
		array(
			'type'              => 'theme_mod',
			'default'           => '',
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_hero_sanitize_url',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_cta_url',
		array(
			'label'           => __( '头图链接 URL（可选）', 'snowlight' ),
			'description'     => __( '仅在非自动精选文章模式下生效，支持 http(s) 链接或站内相对路径（如 /about/）。', 'snowlight' ),
			'section'         => 'snowlight_hero',
			'priority'        => 24,
			'type'            => 'text',
			'input_attrs' => array( 'inputmode' => 'url' ),
			'active_callback' => 'snowlight_hero_customizer_is_enhanced_single',
		)
	);

	$wp_customize->add_setting(
		'snowlight_hero_cta_label',
		array(
			'type'              => 'theme_mod',
			'default'           => '',
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_hero_sanitize_short_text',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_cta_label',
		array(
			'label'           => __( '头图按钮文案（可选）', 'snowlight' ),
			'description'     => __( '留空时链接直接作用于标题；填写后显示独立行动按钮。', 'snowlight' ),
			'section'         => 'snowlight_hero',
			'priority'        => 26,
			'type'            => 'text',
			'active_callback' => 'snowlight_hero_customizer_is_enhanced_single',
		)
	);

	// Slideshow global settings.
	$slide_count_choices = array();
	for ( $n = SNOWLIGHT_HERO_SLIDES_MIN; $n <= SNOWLIGHT_HERO_SLIDES_MAX; $n++ ) {
		$slide_count_choices[ $n ] = sprintf(
			/* translators: %d: number of slideshow slides. */
			__( '%d 张', 'snowlight' ),
			$n
		);
	}

	$wp_customize->add_setting(
		'snowlight_hero_slide_count',
		array(
			'type'              => 'theme_mod',
			'default'           => SNOWLIGHT_HERO_SLIDES_MIN,
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_hero_sanitize_slide_count',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_slide_count',
		array(
			'label'           => __( '轮播张数（3–5 张）', 'snowlight' ),
			'description'     => __( '限制为 3 至 5 张幻灯片；未配置图片与标题的空槽位不会渲染。', 'snowlight' ),
			'section'         => 'snowlight_hero',
			'priority'        => 30,
			'type'            => 'select',
			'choices'         => $slide_count_choices,
			'active_callback' => 'snowlight_hero_customizer_is_slideshow',
		)
	);

	$wp_customize->add_setting(
		'snowlight_hero_slideshow_autoplay',
		array(
			'type'              => 'theme_mod',
			'default'           => true,
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_hero_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_slideshow_autoplay',
		array(
			'label'           => __( '启用自动轮播', 'snowlight' ),
			'description'     => __( '系统开启“减少动态效果”、悬停、聚焦、标签页隐藏或用户主动操作时将自动暂停。', 'snowlight' ),
			'section'         => 'snowlight_hero',
			'priority'        => 32,
			'type'            => 'checkbox',
			'active_callback' => 'snowlight_hero_customizer_is_slideshow',
		)
	);

	$wp_customize->add_setting(
		'snowlight_hero_slideshow_interval',
		array(
			'type'              => 'theme_mod',
			'default'           => SNOWLIGHT_HERO_INTERVAL_DEFAULT,
			'transport'         => 'refresh',
			'sanitize_callback' => 'snowlight_hero_sanitize_interval',
		)
	);
	$wp_customize->add_control(
		'snowlight_hero_slideshow_interval',
		array(
			'label'           => __( '自动切换间隔（秒）', 'snowlight' ),
			'description'     => __( '可设置 4–15 秒。', 'snowlight' ),
			'section'         => 'snowlight_hero',
			'priority'        => 34,
			'type'            => 'number',
			'input_attrs'     => array(
				'min'  => SNOWLIGHT_HERO_INTERVAL_MIN,
				'max'  => SNOWLIGHT_HERO_INTERVAL_MAX,
				'step' => 1,
			),
			'active_callback' => 'snowlight_hero_customizer_is_slideshow_autoplay',
		)
	);

	// Per-slide settings (constrained to slots 1..5).
	for ( $i = 1; $i <= SNOWLIGHT_HERO_SLIDES_MAX; $i++ ) {
		$base_priority = 40 + ( ( $i - 1 ) * 10 );

		$wp_customize->add_setting(
			"snowlight_hero_slide_{$i}_image",
			array(
				'type'              => 'theme_mod',
				'default'           => 0,
				'transport'         => 'refresh',
				'sanitize_callback' => 'snowlight_hero_sanitize_attachment_id',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				"snowlight_hero_slide_{$i}_image",
				array(
					'label'           => sprintf(
						/* translators: %d: slide number. */
						__( '幻灯片 %d：媒体库图片', 'snowlight' ),
						$i
					),
					'section'         => 'snowlight_hero',
					'priority'        => $base_priority,
					'mime_type'       => 'image',
					'active_callback' => 'snowlight_hero_customizer_is_slide_slot_active',
				)
			)
		);

		$wp_customize->add_setting(
			"snowlight_hero_slide_{$i}_badge",
			array(
				'type'              => 'theme_mod',
				'default'           => '',
				'transport'         => 'refresh',
				'sanitize_callback' => 'snowlight_hero_sanitize_short_text',
			)
		);
		$wp_customize->add_control(
			"snowlight_hero_slide_{$i}_badge",
			array(
				'label'           => sprintf(
					/* translators: %d: slide number. */
					__( '幻灯片 %d：标签（可选，如公告 / 活动）', 'snowlight' ),
					$i
				),
				'section'         => 'snowlight_hero',
				'priority'        => $base_priority + 1,
				'type'            => 'text',
				'active_callback' => 'snowlight_hero_customizer_is_slide_slot_active',
			)
		);

		$wp_customize->add_setting(
			"snowlight_hero_slide_{$i}_title",
			array(
				'type'              => 'theme_mod',
				'default'           => '',
				'transport'         => 'refresh',
				'sanitize_callback' => 'snowlight_hero_sanitize_title_text',
			)
		);
		$wp_customize->add_control(
			"snowlight_hero_slide_{$i}_title",
			array(
				'label'           => sprintf(
					/* translators: %d: slide number. */
					__( '幻灯片 %d：标题', 'snowlight' ),
					$i
				),
				'section'         => 'snowlight_hero',
				'priority'        => $base_priority + 2,
				'type'            => 'text',
				'active_callback' => 'snowlight_hero_customizer_is_slide_slot_active',
			)
		);

		$wp_customize->add_setting(
			"snowlight_hero_slide_{$i}_subtitle",
			array(
				'type'              => 'theme_mod',
				'default'           => '',
				'transport'         => 'refresh',
				'sanitize_callback' => 'snowlight_hero_sanitize_subtitle_text',
			)
		);
		$wp_customize->add_control(
			"snowlight_hero_slide_{$i}_subtitle",
			array(
				'label'           => sprintf(
					/* translators: %d: slide number. */
					__( '幻灯片 %d：副标题', 'snowlight' ),
					$i
				),
				'section'         => 'snowlight_hero',
				'priority'        => $base_priority + 3,
				'type'            => 'textarea',
				'active_callback' => 'snowlight_hero_customizer_is_slide_slot_active',
			)
		);

		$wp_customize->add_setting(
			"snowlight_hero_slide_{$i}_link",
			array(
				'type'              => 'theme_mod',
				'default'           => '',
				'transport'         => 'refresh',
				'sanitize_callback' => 'snowlight_hero_sanitize_url',
			)
		);
		$wp_customize->add_control(
			"snowlight_hero_slide_{$i}_link",
			array(
				'label'           => sprintf(
					/* translators: %d: slide number. */
					__( '幻灯片 %d：跳转链接（可选）', 'snowlight' ),
					$i
				),
				'section'         => 'snowlight_hero',
				'priority'        => $base_priority + 4,
				'type'            => 'text',
			'input_attrs' => array( 'inputmode' => 'url' ),
				'active_callback' => 'snowlight_hero_customizer_is_slide_slot_active',
			)
		);
	}
}
add_action( 'customize_register', 'snowlight_hero_styles_customize_register', 20 );

/**
 * Adds a scoped hero style body class only on the front page when a non-classic style is active.
 *
 * @param string[] $classes Existing body classes.
 * @return string[]
 */
function snowlight_hero_styles_body_class( $classes ) {
	if ( ! in_array( 'snowlight--has-hero', $classes, true ) ) {
		return $classes;
	}
	$style = snowlight_hero_get_style();
	if ( 'slideshow' === $style && empty( snowlight_hero_get_slides() ) ) {
		$style = 'cinematic';
	}
	if ( 'classic' !== $style ) {
		$classes[] = 'snowlight--hero-style-' . sanitize_html_class( $style );
	}
	return $classes;
}
add_filter( 'body_class', 'snowlight_hero_styles_body_class', 20 );

/**
 * Enqueues hero style CSS and carousel JS strictly on the front page when opted in.
 */
function snowlight_hero_styles_enqueue_assets() {
	if ( ! is_front_page() || is_paged() ) {
		return;
	}

	$style = snowlight_hero_get_style();
	if ( 'classic' === $style ) {
		return;
	}

	$parent_version = (string) wp_get_theme( get_template() )->get( 'Version' );
	$css_deps = array();
	foreach ( array( 'snowlight-phase1', 'snowlight-home-nav' ) as $dep_handle ) {
		if ( wp_style_is( $dep_handle, 'enqueued' ) ) {
			$css_deps[] = $dep_handle;
		}
	}

	snowlight_enqueue_optimized_style( 'snowlight-hero-styles', 'assets/css/hero-styles.css', $css_deps, $parent_version );

	if ( 'slideshow' === $style && count( snowlight_hero_get_slides() ) > 1 ) {
		snowlight_enqueue_optimized_script(
			'snowlight-hero-carousel',
			'assets/js/hero-carousel.js',
			array(),
			$parent_version,
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);
		wp_localize_script(
			'snowlight-hero-carousel',
			'snowlightHeroCarouselI18n',
			array(
				'carouselRole'       => _x( '轮播', 'carousel role description', 'snowlight' ),
				'slideRole'          => _x( '幻灯片', 'slide role description', 'snowlight' ),
				'pauseLabel'         => __( '暂停自动轮播', 'snowlight' ),
				'playLabel'          => __( '开始自动轮播', 'snowlight' ),
				'pausedStatus'       => __( '已暂停自动轮播', 'snowlight' ),
				'playingStatus'      => __( '已开启自动轮播', 'snowlight' ),
				/* translators: 1: current slide number, 2: total number of slides, 3: slide title. */
				'slideStatus'        => __( '第 %1$d 张，共 %2$d 张：%3$s', 'snowlight' ),
				/* translators: 1: current slide number, 2: total number of slides. */
				'slideStatusNoTitle' => __( '第 %1$d 张，共 %2$d 张', 'snowlight' ),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'snowlight_hero_styles_enqueue_assets', 30 );

/**
 * Retrieves trimmed alt text for a Media Library attachment.
 *
 * @param int $attachment_id Attachment ID.
 * @return string
 */
function snowlight_hero_get_attachment_alt( $attachment_id ) {
	if ( $attachment_id <= 0 ) {
		return '';
	}
	$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
	return is_string( $alt ) ? trim( $alt ) : '';
}

/**
 * Safely extracts a plain-text excerpt for an auto-featured post without running Loop filters.
 *
 * @param int $post_id Featured post ID.
 * @return string
 */
function snowlight_hero_get_post_subtitle( $post_id ) {
	$post_obj = get_post( $post_id );
	if ( ! ( $post_obj instanceof WP_Post ) || post_password_required( $post_obj ) ) {
		return '';
	}
	$raw = '' !== trim( (string) $post_obj->post_excerpt )
		? (string) $post_obj->post_excerpt
		: strip_shortcodes( (string) $post_obj->post_content );
	$raw = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $raw ) ) );
	if ( '' === $raw ) {
		return '';
	}
	return wp_html_excerpt( $raw, 110, '…' );
}

/**
 * Resolves the unified view model for single-hero styles (cinematic, editorial, or empty-slideshow fallback).
 *
 * @param array<string, mixed> $context Hero context computed in header.php.
 * @return array<string, mixed>
 */
function snowlight_hero_resolve_single_model( $context ) {
	$hero_data        = isset( $context['hero_data'] ) && is_array( $context['hero_data'] ) ? $context['hero_data'] : snowlight_get_hero_data();
	$hero_featured_id = ! empty( $context['hero_featured_id'] ) ? absint( $context['hero_featured_id'] ) : 0;
	$is_sole_featured = ! empty( $context['is_sole_featured'] );
	$custom_title     = isset( $context['hero_custom_title'] ) ? (string) $context['hero_custom_title'] : '';
	$hero_title       = isset( $context['hero_title'] ) ? (string) $context['hero_title'] : '';
	$site_name        = isset( $context['site_name'] ) ? (string) $context['site_name'] : '';
	$description      = isset( $context['description'] ) ? (string) $context['description'] : '';

	$hero_id = ! empty( $hero_data['image_id'] )
		? snowlight_hero_sanitize_attachment_id( $hero_data['image_id'] )
		: 0;
	if ( $hero_id <= 0 && empty( $hero_data['media'] ) ) {
		$hero_id = snowlight_hero_sanitize_attachment_id( snowlight_get_hero_image_id( $hero_data ) );
	}

	if ( $hero_featured_id > 0 ) {
		$permalink      = get_permalink( $hero_featured_id );
		$featured_title = trim( wp_strip_all_tags( (string) get_the_title( $hero_featured_id ) ) );
		if ( '' === $featured_title ) {
			$featured_title = __( '（无标题）', 'snowlight' );
		}
		$kicker     = ( '' !== $custom_title && $custom_title !== $site_name ) ? $custom_title : '';
		$aria_label = sprintf(
			/* translators: %s: featured article title. */
			__( '精选：%s', 'snowlight' ),
			$featured_title
		);

		return array(
			'image_id'         => $hero_id,
		'media' => $hero_data['media'] ?? null,
			'image_alt'        => snowlight_hero_get_attachment_alt( $hero_id ),
			'is_featured'      => true,
			'is_sole_featured' => $is_sole_featured,
			'badge'            => __( '精选', 'snowlight' ),
			'kicker'           => $kicker,
			'title'            => $featured_title,
			'subtitle'         => snowlight_hero_get_post_subtitle( $hero_featured_id ),
			'link_url'         => is_string( $permalink ) ? $permalink : '',
			'cta_label'        => '',
			'aria_label'       => $aria_label,
		);
	}

	$title    = '' !== $hero_title ? $hero_title : $site_name;
	$subtitle = snowlight_hero_sanitize_subtitle_text( get_theme_mod( 'snowlight_hero_subtitle', '' ) );
	if ( '' === $subtitle && '' !== $description ) {
		$subtitle = $description;
	}
	$cta_url   = snowlight_hero_sanitize_url( get_theme_mod( 'snowlight_hero_cta_url', '' ) );
	$cta_label = snowlight_hero_sanitize_short_text( get_theme_mod( 'snowlight_hero_cta_label', '' ) );
	$kicker    = ( '' !== $site_name && $title !== $site_name ) ? $site_name : '';

	return array(
		'image_id'         => $hero_id,
		'media' => $hero_data['media'] ?? null,
		'image_alt'        => snowlight_hero_get_attachment_alt( $hero_id ),
		'is_featured'      => false,
		'is_sole_featured' => false,
		'badge'            => '',
		'kicker'           => $kicker,
		'title'            => $title,
		'subtitle'         => $subtitle,
		'link_url'         => $cta_url,
		'cta_label'        => $cta_label,
		'aria_label'       => snowlight_hero_show_text() && '' !== $title ? $title : __( '首页头图', 'snowlight' ),
	);
}

/**
 * Outputs a decorative inline arrow SVG.
 */
function snowlight_hero_render_arrow_svg() {
	echo '<svg class="sl-hero__arrow" viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4.5 10h11"></path><path d="m10.5 5 5 5-5 5"></path></svg>';
}

/**
 * Renders shared eyebrow, title (preserving sole-featured h1 & skip target), subtitle, and optional CTA.
 *
 * @param array<string, mixed> $model Resolved single-hero model.
 */
function snowlight_hero_render_copy_block( $model ) {
	$has_link     = '' !== $model['link_url'];
	$use_cta_link = $has_link && ! $model['is_sole_featured'] && '' !== $model['cta_label'];
	?>
	<?php if ( '' !== $model['badge'] || '' !== $model['kicker'] ) : ?>
		<div class="sl-hero__eyebrow">
			<?php if ( '' !== $model['badge'] ) : ?>
				<span class="sl-hero__badge"><?php echo esc_html( $model['badge'] ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $model['kicker'] ) : ?>
				<span class="sl-hero__kicker"><?php echo esc_html( $model['kicker'] ); ?></span>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $model['title'] ) : ?>
		<?php if ( $model['is_sole_featured'] ) : ?>
			<h1 class="sl-hero__title"<?php echo ! $has_link ? ' id="snowlight-featured-hero" tabindex="-1"' : ''; ?>>
				<?php if ( $has_link ) : ?>
					<a id="snowlight-featured-hero" class="sl-hero__link" href="<?php echo esc_url( $model['link_url'] ); ?>">
						<span><?php echo esc_html( $model['title'] ); ?></span>
						<?php snowlight_hero_render_arrow_svg(); ?>
					</a>
				<?php else : ?>
					<?php echo esc_html( $model['title'] ); ?>
				<?php endif; ?>
			</h1>
		<?php elseif ( $has_link && ! $use_cta_link ) : ?>
			<p class="sl-hero__title">
				<a class="sl-hero__link" href="<?php echo esc_url( $model['link_url'] ); ?>">
					<span><?php echo esc_html( $model['title'] ); ?></span>
					<?php snowlight_hero_render_arrow_svg(); ?>
				</a>
			</p>
		<?php else : ?>
			<p class="sl-hero__title"><?php echo esc_html( $model['title'] ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( '' !== $model['subtitle'] ) : ?>
		<p class="sl-hero__subtitle"><?php echo esc_html( $model['subtitle'] ); ?></p>
	<?php endif; ?>

	<?php if ( $use_cta_link || ( $has_link && '' === $model['title'] ) ) : ?>
		<div class="sl-hero__actions">
			<a class="sl-hero__cta" href="<?php echo esc_url( $model['link_url'] ); ?>">
				<span><?php echo esc_html( '' !== $model['cta_label'] ? $model['cta_label'] : __( '查看详情', 'snowlight' ) ); ?></span>
				<?php if ( '' !== $model['title'] ) : ?>
					<span class="screen-reader-text"><?php echo esc_html( '：' . $model['title'] ); ?></span>
				<?php endif; ?>
				<?php snowlight_hero_render_arrow_svg(); ?>
			</a>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Renders the modern cinematic full-bleed image hero.
 *
 * @param array<string, mixed> $model Resolved hero model.
 */
function snowlight_hero_render_cinematic( $model ) {
	$synced_backdrop = function_exists( 'snowlight_is_front_hero_wallpaper_synced' ) && snowlight_is_front_hero_wallpaper_synced();
	$section_classes = 'site-hero site-hero--cinematic';
	if ( ! empty( $model['is_featured'] ) ) {
		$section_classes .= ' site-hero--featured';
	}
	if ( $synced_backdrop ) {
		$section_classes .= ' site-hero--synced-backdrop';
	}
	?>
	<section class="<?php echo esc_attr( $section_classes ); ?>" aria-label="<?php echo esc_attr( $model['aria_label'] ); ?>">
		<?php if ( ! $synced_backdrop && ( ! empty( $model['image_id'] ) || ! empty( $model['media'] ) ) ) : ?>
			<?php
			echo snowlight_gallery_image( $model['media'] ?? null,
				$model['image_id'],
				'full',
				false,
				array(
					'class'         => 'sl-hero-cinematic__image',
					'alt'           => '',
					'sizes'         => '100vw',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'decoding'      => 'async',
				)
			);
			?>
		<?php endif; ?>
		<?php if ( snowlight_hero_show_text() ) : ?>
		<div class="sl-hero-cinematic__scrim" aria-hidden="true"></div>
		<div class="site-container sl-hero-cinematic__inner">
			<div class="sl-hero-cinematic__copy">
				<?php snowlight_hero_render_copy_block( $model ); ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if ( $synced_backdrop ) : ?>
			<a class="sl-fullscreen-cover-next sl-cover-next-icon" href="#content" aria-label="<?php esc_attr_e( '向下阅读', 'snowlight' ); ?>">
				<svg class="sl-cover-next-chevron" viewBox="0 0 20 20" width="22" height="22" aria-hidden="true" focusable="false" fill="none" stroke-linecap="round" stroke-linejoin="round"><defs><path id="sl-cover-next-v" d="M4.5 7 10 12.5 15.5 7"/></defs><use class="sl-cover-next-chevron__under" href="#sl-cover-next-v" stroke="#081018" stroke-opacity=".72" stroke-width="4.2"/><use class="sl-cover-next-chevron__fg" href="#sl-cover-next-v" stroke="currentColor" stroke-width="2.1"/></svg>
			</a>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Renders the editorial split hero.
 *
 * @param array<string, mixed> $model Resolved hero model.
 */
function snowlight_hero_render_editorial( $model ) {
	$has_media       = (! empty( $model['image_id'] ) || ! empty( $model['media'] ));
	$show_text       = snowlight_hero_show_text();
	$section_classes = 'site-hero site-hero--editorial';
	if ( ! $show_text ) {
		$section_classes .= ' site-hero--image-only';
	}
	if ( ! empty( $model['is_featured'] ) ) {
		$section_classes .= ' site-hero--featured';
	}
	if ( ! $has_media ) {
		$section_classes .= ' site-hero--editorial-no-media';
	}
	?>
	<section class="<?php echo esc_attr( $section_classes ); ?>" aria-label="<?php echo esc_attr( $model['aria_label'] ); ?>">
		<div class="site-container sl-hero-editorial__inner">
			<?php if ( $show_text ) : ?>
			<div class="sl-hero-editorial__copy">
				<?php snowlight_hero_render_copy_block( $model ); ?>
			</div>
			<?php endif; ?>
			<?php if ( $has_media ) : ?>
				<div class="sl-hero-editorial__media">
					<div class="sl-hero-editorial__frame">
						<?php
						echo snowlight_gallery_image( $model['media'] ?? null,
							$model['image_id'],
							'full',
							false,
							array(
								'class'         => 'sl-hero-editorial__image',
								'alt'           => (string) $model['image_alt'],
								'sizes'         => ! $show_text ? '100vw' : '(min-width: 1120px) 488px, (min-width: 820px) calc(45.6vw - 1.425rem), (min-width: 768px) calc(100vw - 3rem), calc(100vw - 31px)',
								'loading'       => 'eager',
								'fetchpriority' => 'high',
								'decoding'      => 'async',
							)
						);
						?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/**
 * Renders the notification/event slideshow hero following W3C APG carousel accessibility.
 *
 * @param array<int, array{image_id:int,badge:string,title:string,subtitle:string,link:string}> $slides Validated slides.
 */
function snowlight_hero_render_slideshow( $slides ) {
	$total        = count( $slides );
	$is_multi     = $total > 1;
	$autoplay     = snowlight_hero_is_slideshow_autoplay();
	$interval_ms  = snowlight_hero_get_slideshow_interval() * 1000;
	$section_cls  = 'site-hero site-hero--slideshow sl-hero-carousel';
	if ( ! $is_multi ) {
		$section_cls .= ' sl-hero-carousel--single';
	}
	?>
	<section
		class="<?php echo esc_attr( $section_cls ); ?>"
		aria-label="<?php esc_attr_e( '站点公告与活动轮播', 'snowlight' ); ?>"
		<?php if ( $is_multi ) : ?>
			data-sl-carousel
			data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
			data-interval="<?php echo esc_attr( (string) $interval_ms ); ?>"
		<?php endif; ?>
	>
		<?php if ( $is_multi ) : ?>
			<div class="sl-hero-carousel__controls" data-sl-controls hidden>
				<div class="site-container sl-hero-carousel__controls-inner">
					<div class="sl-hero-carousel__actions">
						<button
							type="button"
							class="sl-hero-carousel__btn sl-hero-carousel__toggle"
							data-sl-toggle
							data-state="<?php echo $autoplay ? 'playing' : 'paused'; ?>"
							aria-label="<?php echo esc_attr( $autoplay ? __( '暂停自动轮播', 'snowlight' ) : __( '开始自动轮播', 'snowlight' ) ); ?>"
						>
							<svg class="sl-hero-carousel__icon sl-hero-carousel__icon--pause" viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false">
								<rect x="4.5" y="3.5" width="3.5" height="13" rx="1"></rect>
								<rect x="12" y="3.5" width="3.5" height="13" rx="1"></rect>
							</svg>
							<svg class="sl-hero-carousel__icon sl-hero-carousel__icon--play" viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false">
								<path d="M5.5 3.75a.75.75 0 0 1 1.14-.64l9.5 6.25a.75.75 0 0 1 0 1.28l-9.5 6.25A.75.75 0 0 1 5.5 16.25V3.75Z"></path>
							</svg>
						</button>
						<button
							type="button"
							class="sl-hero-carousel__btn sl-hero-carousel__prev"
							data-sl-prev
							aria-controls="sl-hero-slides"
							aria-label="<?php esc_attr_e( '上一张幻灯片', 'snowlight' ); ?>"
						>
							<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="m12.5 4.5-5.5 5.5 5.5 5.5"></path>
							</svg>
						</button>
						<button
							type="button"
							class="sl-hero-carousel__btn sl-hero-carousel__next"
							data-sl-next
							aria-controls="sl-hero-slides"
							aria-label="<?php esc_attr_e( '下一张幻灯片', 'snowlight' ); ?>"
						>
							<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="m7.5 4.5 5.5 5.5-5.5 5.5"></path>
							</svg>
						</button>
						<span class="sl-hero-carousel__counter" aria-hidden="true" data-sl-counter><?php echo esc_html( sprintf( '1 / %d', $total ) ); ?></span>
					</div>

					<div class="sl-hero-carousel__tabs" role="tablist" aria-label="<?php esc_attr_e( '选择幻灯片', 'snowlight' ); ?>" data-sl-tabs>
						<?php foreach ( $slides as $index => $slide ) : ?>
							<?php
							$num       = $index + 1;
							$is_first  = ( 0 === $index );
							$tab_label = '' !== $slide['title']
								? sprintf(
									/* translators: 1: slide number, 2: total slides, 3: slide title. */
									__( '第 %1$d 张，共 %2$d 张：%3$s', 'snowlight' ),
									$num,
									$total,
									$slide['title']
								)
								: sprintf(
									/* translators: 1: slide number, 2: total slides. */
									__( '第 %1$d 张，共 %2$d 张', 'snowlight' ),
									$num,
									$total
								);
							?>
							<button
								type="button"
								role="tab"
								id="<?php echo esc_attr( 'sl-hero-tab-' . $num ); ?>"
								class="sl-hero-carousel__tab"
								aria-selected="<?php echo $is_first ? 'true' : 'false'; ?>"
								aria-controls="<?php echo esc_attr( 'sl-hero-slide-' . $num ); ?>"
								tabindex="<?php echo $is_first ? '0' : '-1'; ?>"
								data-sl-tab
								data-slide-index="<?php echo esc_attr( (string) $index ); ?>"
							>
								<span class="screen-reader-text"><?php echo esc_html( $tab_label ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<p class="sl-hero-carousel__status screen-reader-text" aria-live="polite" aria-atomic="true" data-sl-status></p>
		<?php endif; ?>

		<div id="sl-hero-slides" class="sl-hero-carousel__slides" aria-live="off" data-sl-slides>
			<?php foreach ( $slides as $index => $slide ) : ?>
				<?php
				$num         = $index + 1;
				$is_first    = ( 0 === $index );
				$slide_label = '' !== $slide['title']
					? sprintf(
						/* translators: 1: slide number, 2: total slides, 3: slide title. */
						__( '第 %1$d 张，共 %2$d 张：%3$s', 'snowlight' ),
						$num,
						$total,
						$slide['title']
					)
					: sprintf(
						/* translators: 1: slide number, 2: total slides. */
						__( '第 %1$d 张，共 %2$d 张', 'snowlight' ),
						$num,
						$total
					);
				$has_text  = ( '' !== $slide['title'] || '' !== $slide['subtitle'] );
				$image_alt = $has_text ? '' : snowlight_hero_get_attachment_alt( $slide['image_id'] );
				?>
				<article
					id="<?php echo esc_attr( 'sl-hero-slide-' . $num ); ?>"
					class="sl-hero-carousel__slide"
					aria-label="<?php echo esc_attr( $slide_label ); ?>"
					data-sl-slide
					data-slide-index="<?php echo esc_attr( (string) $index ); ?>"
					data-slide-title="<?php echo esc_attr( $slide['title'] ); ?>"
					data-slide-tab="<?php echo esc_attr( 'sl-hero-tab-' . $num ); ?>"
					<?php echo $is_first ? 'data-slide-state="active"' : ''; ?>
				>
					<?php if ( (! empty( $slide['image_id'] ) || ! empty( $slide['media'] )) ) : ?>
						<?php
						$image_attrs = array(
							'class'    => 'sl-hero-carousel__image',
							'alt'      => $image_alt,
							'sizes'    => '100vw',
							'loading'  => $is_first ? 'eager' : 'lazy',
							'decoding' => 'async',
						);
						$image_attrs['fetchpriority'] = $is_first ? 'high' : 'low';
						echo snowlight_gallery_image( $slide['media'] ?? null, $slide['image_id'], 'full', false, $image_attrs );
						?>
					<?php endif; ?>
					<?php if ( snowlight_hero_show_text() ) : ?>
					<div class="sl-hero-carousel__scrim" aria-hidden="true"></div>
					<div class="site-container sl-hero-carousel__inner">
						<div class="sl-hero-carousel__copy">
							<?php if ( '' !== $slide['badge'] || $is_multi ) : ?>
								<div class="sl-hero__eyebrow">
									<?php if ( '' !== $slide['badge'] ) : ?>
										<span class="sl-hero__badge"><?php echo esc_html( $slide['badge'] ); ?></span>
									<?php endif; ?>
									<?php if ( $is_multi ) : ?>
										<span class="sl-hero__kicker" aria-hidden="true"><?php echo esc_html( sprintf( '%02d / %02d', $num, $total ) ); ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( '' !== $slide['title'] ) : ?>
								<?php if ( '' !== $slide['link'] ) : ?>
									<p class="sl-hero__title">
										<a class="sl-hero__link" href="<?php echo esc_url( $slide['link'] ); ?>">
											<span><?php echo esc_html( $slide['title'] ); ?></span>
											<?php snowlight_hero_render_arrow_svg(); ?>
										</a>
									</p>
								<?php else : ?>
									<p class="sl-hero__title"><?php echo esc_html( $slide['title'] ); ?></p>
								<?php endif; ?>
							<?php endif; ?>

							<?php if ( '' !== $slide['subtitle'] ) : ?>
								<p class="sl-hero__subtitle"><?php echo esc_html( $slide['subtitle'] ); ?></p>
							<?php endif; ?>

							<?php if ( '' === $slide['title'] && '' !== $slide['link'] ) : ?>
								<div class="sl-hero__actions">
									<a class="sl-hero__cta" href="<?php echo esc_url( $slide['link'] ); ?>">
										<span><?php esc_html_e( '查看详情', 'snowlight' ); ?></span>
										<span class="screen-reader-text"><?php echo esc_html( '：' . $slide_label ); ?></span>
										<?php snowlight_hero_render_arrow_svg(); ?>
									</a>
								</div>
							<?php endif; ?>
						</div>
					</div>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>

		<?php if ( $is_multi ) : ?>
			<noscript>
				<nav class="sl-hero-carousel__noscript-nav" aria-label="<?php esc_attr_e( '幻灯片快速跳转', 'snowlight' ); ?>">
					<div class="site-container sl-hero-carousel__noscript-inner">
						<?php foreach ( $slides as $index => $slide ) : ?>
							<?php
							$num        = $index + 1;
							$jump_label = '' !== $slide['title']
								? sprintf( '%d. %s', $num, $slide['title'] )
								: sprintf(
									/* translators: %d: slide number. */
									__( '幻灯片 %d', 'snowlight' ),
									$num
								);
							?>
							<a class="sl-hero-carousel__noscript-link" href="<?php echo esc_url( '#sl-hero-slide-' . $num ); ?>"><?php echo esc_html( $jump_label ); ?></a>
						<?php endforeach; ?>
					</div>
				</nav>
			</noscript>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Renders the opted-in custom homepage hero style.
 *
 * Returns false when `classic` is active so header.php renders the original hero untouched.
 *
 * @param array<string, mixed> $context Front-page hero context from header.php.
 * @return bool True if a custom hero style was rendered, false to fall back to default header.php markup.
 */
function snowlight_render_custom_front_hero( $context ) {
	$style = snowlight_hero_get_style();
	if ( 'classic' === $style ) {
		return false;
	}

	if ( 'cinematic' === $style ) {
		snowlight_hero_render_cinematic( snowlight_hero_resolve_single_model( $context ) );
		return true;
	}

	if ( 'editorial' === $style ) {
		snowlight_hero_render_editorial( snowlight_hero_resolve_single_model( $context ) );
		return true;
	}

	if ( 'slideshow' === $style ) {
		$slides = snowlight_hero_get_slides();
		if ( empty( $slides ) ) {
			snowlight_hero_render_cinematic( snowlight_hero_resolve_single_model( $context ) );
			return true;
		}
		snowlight_hero_render_slideshow( $slides );
		return true;
	}

	return false;
}
