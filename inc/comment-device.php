<?php
/**
 * Optional coarse comment metadata from the existing WordPress user agent.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Restrict the Customizer checkbox and stored theme mods to real enabled values.
 *
 * @param mixed $value Checkbox value.
 * @return bool
 */
function snowlight_sanitize_comment_device_checkbox( $value ) {
	return true === $value || 1 === $value || '1' === $value;
}

/**
 * Registers native settings; options are enabled by default and can be individually disabled.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function snowlight_comment_device_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'snowlight_comment_device',
		array(
			'title'       => __( 'Comments' ),
			'description' => __( '从 WordPress 已保存的浏览器标识推断大致类别，可能不准确。不显示版本、具体型号、IP 或位置，也不会额外收集信息。', 'snowlight' ),
			'priority'    => 127,
		)
	);

	$settings = array(
		'snowlight_comment_show_avatar'  => __( 'Show Avatars' ),
		'snowlight_comment_show_browser' => __( '显示浏览器类别', 'snowlight' ),
		'snowlight_comment_show_os'      => __( '显示操作系统类别', 'snowlight' ),
	);

	foreach ( $settings as $setting => $label ) {
		$wp_customize->add_setting(
			$setting,
			array(
				'type'              => 'theme_mod',
				'default'           => true,
				'sanitize_callback' => 'snowlight_sanitize_comment_device_checkbox',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$setting,
			array(
				'label'       => $label,
				'description' => 'snowlight_comment_show_avatar' === $setting ? __( '还需在 WordPress 的“设置 → 讨论”中启用头像。', 'snowlight' ) : '',
				'section'     => 'snowlight_comment_device',
				'type'    => 'checkbox',
			)
		);
	}
}
add_action( 'customize_register', 'snowlight_comment_device_customize_register' );

/**
 * Provides enabled, coarse, unverified UA families, never the original UA.
 *
 * This is intentionally not a complete user-agent parser. Ambiguous and
 * unrecognized values are omitted; no additional data is collected or stored.
 *
 * @param WP_Comment $comment Existing comment.
 * @return array[] Stable icon IDs and translated browser and OS labels.
 */
function snowlight_comment_device_items( WP_Comment $comment ): array {
	$show_browser = snowlight_sanitize_comment_device_checkbox( get_theme_mod( 'snowlight_comment_show_browser', true ) );
	$show_os      = snowlight_sanitize_comment_device_checkbox( get_theme_mod( 'snowlight_comment_show_os', true ) );

	if ( ! $show_browser && ! $show_os ) {
		return array();
	}
	if ( '1' !== (string) $comment->comment_approved || ! in_array( $comment->comment_type, array( '', 'comment' ), true ) ) {
		return array();
	}

	$agent = $comment->comment_agent;
	if ( ! is_string( $agent ) || strlen( $agent ) > 512 || 0 !== strpos( $agent, 'Mozilla/5.0 ' )
		|| preg_match( '/[^\x20-\x7e]|[<>]/', $agent )
		|| preg_match( '/bot\b|crawler|spider|headless|phantomjs|curl\/|wget\//i', $agent ) ) {
		return array();
	}

	// A browser's UA is a declaration, not a verified device identity.
	$browser = array();
	$os      = array();

	if ( $show_browser ) {
		if ( preg_match( '/(?:;\s*wv\b|\bAndroid\b.*\bVersion\/4\.0\b.*\bChrome\/|\b(?:Electron|MicroMessenger|MQQBrowser|QQBrowser|QQ|FBAN|FBAV|Instagram|Line|Weibo|Vivaldi|YaBrowser|UCBrowser|Quark|DuckDuckGo|MiuiBrowser|HuaweiBrowser|SeaMonkey|PaleMoon|Waterfox)\b)/i', $agent ) ) {
			// Embedded clients and identifiable alternative families are not mislabeled.
			$browser = array();
		} elseif ( preg_match( '/\bEdg(?:e|A|iOS)?\/[0-9]/i', $agent ) ) {
			$browser = array( 'icon' => 'edge', 'label' => __( 'Edge', 'snowlight' ) );
		} elseif ( preg_match( '/\b(?:OPR|OPiOS|Opera)\/[0-9]/i', $agent ) ) {
			$browser = array( 'icon' => 'opera', 'label' => __( 'Opera', 'snowlight' ) );
		} elseif ( preg_match( '/\bSamsungBrowser\/[0-9]/i', $agent ) ) {
			$browser = array( 'icon' => 'samsung', 'label' => __( 'Samsung Internet', 'snowlight' ) );
		} elseif ( preg_match( '/\b(?:Firefox|FxiOS)\/[0-9]/i', $agent ) ) {
			$browser = array( 'icon' => 'firefox', 'label' => __( 'Firefox', 'snowlight' ) );
		} elseif ( preg_match( '/\b(?:Chrome|CriOS)\/[0-9]/i', $agent ) ) {
			$browser = array( 'icon' => 'chrome', 'label' => __( 'Chrome', 'snowlight' ) );
		} elseif ( preg_match( '/\bVersion\/[0-9].*\bSafari\/[0-9]/i', $agent ) ) {
			$browser = array( 'icon' => 'safari', 'label' => __( 'Safari', 'snowlight' ) );
		}
	}

	if ( preg_match( '/\bWindows Phone\b/i', $agent ) ) {
		$os = array( 'icon' => 'windows', 'label' => __( 'Windows Phone', 'snowlight' ) );
	} elseif ( preg_match( '/\biPad\b/i', $agent ) ) {
		$os = array( 'icon' => 'ios', 'label' => __( 'iPadOS / iOS', 'snowlight' ) );
	} elseif ( preg_match( '/\b(?:iPhone|iPod)\b/i', $agent ) ) {
		$os = array( 'icon' => 'ios', 'label' => __( 'iOS', 'snowlight' ) );
	} elseif ( preg_match( '/\bAndroid\b/i', $agent ) ) {
		$os = array( 'icon' => 'android', 'label' => __( 'Android', 'snowlight' ) );
	} elseif ( preg_match( '/\bCrOS\b/i', $agent ) ) {
		$os = array( 'icon' => 'chromeos', 'label' => __( 'ChromeOS', 'snowlight' ) );
	} elseif ( preg_match( '/\bWindows NT\b/i', $agent ) ) {
		$os = array( 'icon' => 'windows', 'label' => __( 'Windows', 'snowlight' ) );
	} elseif ( preg_match( '/\bMacintosh\b.*\bMac OS X\b/i', $agent ) ) {
		$os = array( 'icon' => 'macos', 'label' => __( 'macOS', 'snowlight' ) );
	} elseif ( preg_match( '/\bX11;\s*Linux\b/i', $agent ) ) {
		$os = array( 'icon' => 'linux', 'label' => __( 'Linux', 'snowlight' ) );
	}

	return array_values(
		array_filter(
			array( $show_browser ? $browser : array(), $show_os ? $os : array() ),
			static function ( $item ) { return ! empty( $item ); }
		)
	);
}

/**
 * Backward-compatible plain label list; icons never depend on translated text.
 *
 * @param WP_Comment $comment Existing comment.
 * @return string[]
 */
function snowlight_comment_device_meta( WP_Comment $comment ): array {
	return array_column( snowlight_comment_device_items( $comment ), 'label' );
}

/**
 * Fixed local decorative icons. Every shape and color is authored here;
 * no user-agent text is ever inserted in SVG markup.
 *
 * @param string $id Stable internal icon ID.
 * @return string
 */
function snowlight_comment_device_icon( string $id ): string {
	// Original inline pictograms. Browser and OS labels remain the accessible text.
	static $icons = array(
		'chrome'   => '<circle cx="8" cy="8" r="6.5" fill="#459e62"/><path fill="#e5b03a" d="M13.32 4.27A6.5 6.5 0 0 1 8 14.5l2.81-4.87L8 8V4.4Z"/><path fill="#d8544b" d="M2.37 4.75A6.5 6.5 0 0 1 13.63 4.75H8V8L5.19 9.63Z"/><circle cx="8" cy="8" r="3.25" fill="#f7fafc"/><circle cx="8" cy="8" r="2.4" fill="#3a86cc"/>',
		'edge'     => '<path fill="#2279bd" d="M8 1.5A6.5 6.5 0 1 0 13.4 11.6c-1.7 1-3.8 1.1-5.6.5-2.1-.6-3.1-2.2-2.7-4.1.4-1.8 2.1-3.2 4.3-3.2Z"/><path fill="#2fa98a" d="M1.7 9.6A6.5 6.5 0 1 1 14.4 9.1c-1.2.4-2.8.5-4.3.1 1-.7 1.3-1.8.8-2.9-.7-1.4-2.4-2-4.3-1.7-2.4.4-4.1 2.2-4.9 5Z"/>',
		'firefox'  => '<circle cx="8.5" cy="7.4" r="4.3" fill="#6452b5"/><path fill="#df6b2c" d="M4.9 2.3A6.5 6.5 0 1 0 13.3 4.3c-.2 1.7-.7 3.4-1.6 4.7-1.1 1.6-2.4 2.5-3.9 2.5-2 0-3.4-1.7-3.2-3.9.2-1.1 1.3-1.8 2.9-1.8-1.5-.9-2.2-2.1-2.6-3.5Z"/><path fill="#f0b43e" d="M13.3 4.3a6.5 6.5 0 0 1 1 5.3c-.9 1.6-2.4 2.8-4.5 3.2 1.8-1 2.7-2.6 2.5-4.7-.1-1.4.3-2.7 1-3.8Z"/>',
		'safari'   => '<circle cx="8" cy="8" r="6.5" fill="#3a89cf"/><circle cx="8" cy="8" r="5.5" fill="#509ce0"/><path fill="none" stroke="#d9ecff" stroke-width=".8" stroke-linecap="round" d="M8 2.8v1.1m0 8.2v1.1M2.8 8h1.1m8.2 0h1.1"/><path fill="#f7fafc" d="m11.7 4.3-2.5 4.9-4.9 2.5 2.5-4.9Z"/><path fill="#dc5456" d="m11.7 4.3-2.5 4.9-2.4-2.4Z"/><circle cx="8" cy="8" r=".75" fill="#2f6ea8"/>',
		'opera'    => '<path fill="#dc4650" d="M8 1.5a6 6.5 0 1 0 0 13 6 6.5 0 1 0 0-13Zm0 2.3a2.7 4.2 0 1 1 0 8.4 2.7 4.2 0 1 1 0-8.4Z"/><path fill="#b82f3c" d="M8 1.5a6 6.5 0 0 1 0 13 4.1 6.5 0 0 0 0-13Z"/>',
		'samsung'  => '<ellipse cx="8" cy="8" rx="6.5" ry="2.15" fill="none" stroke="#8574df" stroke-width="1.25" transform="rotate(-24 8 8)"/><circle cx="8" cy="8" r="5" fill="#5a48b0"/><path fill="#7563ca" d="M4.46 11.54A5 5 0 0 1 11.54 4.46a7 7 0 0 0-7.08 7.08Z"/><g fill="none" stroke-linecap="round" transform="rotate(-24 8 8)"><path stroke="#8574df" stroke-width="1.25" d="M2.2 8.97a6.5 2.15 0 0 0 11.6 0"/><path stroke="#efeaff" stroke-width=".9" d="M3.9 9.67a6.5 2.15 0 0 0 8.2 0"/></g>',
		'windows'  => '<rect x="2.2" y="2.2" width="5.2" height="5.2" rx="1" fill="#2c84cb"/><rect x="8.6" y="2.2" width="5.2" height="5.2" rx="1" fill="#469bdf"/><rect x="2.2" y="8.6" width="5.2" height="5.2" rx="1" fill="#3a92d8"/><rect x="8.6" y="8.6" width="5.2" height="5.2" rx="1" fill="#5aaae8"/>',
		'macos'    => '<rect x="2.2" y="2.2" width="11.6" height="11.6" rx="2.6" fill="#73a1dd"/><path fill="#dceafb" d="M8.6 2.2h2.6a2.6 2.6 0 0 1 2.6 2.6v6.4a2.6 2.6 0 0 1-2.6 2.6H8.4c-.3-1.6-.3-3.4.1-5.1H7.1c.2-2.2.7-4.4 1.5-6.5Z"/><rect x="2.2" y="2.2" width="11.6" height="11.6" rx="2.6" fill="none" stroke="#4875b5" stroke-width=".9"/><path fill="none" stroke="#365c91" stroke-width=".8" stroke-linecap="round" stroke-linejoin="round" d="M8.5 2.7c-.7 1.9-1.2 4-1.4 6h1.3"/><path fill="none" stroke="#1e3557" stroke-width="1.15" stroke-linecap="round" d="M5.2 5.4v1.4m5.6-1.4v1.4M5.1 10.5q2.9 2.1 5.8 0"/>',
		'linux'    => '<path fill="#405166" d="M8 1.6c2.6 0 4.2 1.8 4.2 4.5 0 1.4 1.2 2.9 1.3 4.6.1 1.4-.7 2.2-1.6 2.1-.6 1-2.1 1.5-3.9 1.5s-3.3-.5-3.9-1.5c-.9.1-1.7-.7-1.6-2.1.1-1.7 1.3-3.2 1.3-4.6C3.8 3.4 5.4 1.6 8 1.6Z"/><ellipse cx="8" cy="10.2" rx="3.1" ry="3.4" fill="#f3f6fa"/><circle cx="6.4" cy="5" r="1.1" fill="#f8fafc"/><circle cx="9.6" cy="5" r="1.1" fill="#f8fafc"/><circle cx="6.6" cy="5.1" r=".55" fill="#222e3e"/><circle cx="9.4" cy="5.1" r=".55" fill="#222e3e"/><path fill="#ebaa38" d="M6.6 6.6q1.4-.6 2.8 0L8 8.3Z"/><ellipse cx="5.2" cy="13.7" rx="1.9" ry="1" fill="#ebaa38"/><ellipse cx="10.8" cy="13.7" rx="1.9" ry="1" fill="#ebaa38"/>',
		'android'  => '<path fill="none" stroke="#4ca662" stroke-width="1.2" stroke-linecap="round" d="M5.3 6.4L3.8 3.4m6.9 3l1.5-3"/><path fill="#4ca662" d="M2 11a6 5.6 0 0 1 12 0v.5a1.1 1.1 0 0 1-1.1 1.1H3.1A1.1 1.1 0 0 1 2 11.5Z"/><path fill="#3c8f51" d="M2 11.2v.3a1.1 1.1 0 0 0 1.1 1.1h9.8a1.1 1.1 0 0 0 1.1-1.1v-.3Z"/><circle cx="5.6" cy="8.9" r=".95" fill="#f7fcf8"/><circle cx="10.4" cy="8.9" r=".95" fill="#f7fcf8"/>',
		'ios'      => '<rect x="3.7" y="1.5" width="8.6" height="13" rx="2.1" fill="#475a73"/><rect x="4.8" y="2.6" width="6.4" height="10.8" rx="1.2" fill="#649cd8"/><path fill="#a4cbf4" d="M6 2.6h4a1.2 1.2 0 0 1 1.2 1.2v3.6L4.8 9.6V3.8A1.2 1.2 0 0 1 6 2.6Z"/><rect x="6.7" y="3.5" width="2.6" height=".95" rx=".48" fill="#2b3c52"/><path fill="none" stroke="#f4f8ff" stroke-width=".95" stroke-linecap="round" d="M6.6 12.1h2.8"/>',
		'chromeos' => '<rect x="2.5" y="3" width="11" height="7.6" rx="1.2" fill="#475569" /><rect x="3.5" y="4" width="9" height="5.6" rx="0.5" fill="#F8FAFC" /><circle cx="8" cy="6.8" r="2" fill="#34A853" /><path d="M6.3 5.8 A2 2 0 0 1 9.7 5.8 L8 6.8 Z" fill="#EA4335" /><path d="M9.7 5.8 A2 2 0 0 1 8 8.8 L8 6.8 Z" fill="#FBBC05" /><circle cx="8" cy="6.8" r="0.9" fill="#4285F4" stroke="#FFFFFF" stroke-width="0.35" /><path d="M1.5 11.4 L14.5 11.4 L13.8 12.9 C13.6 13.2 13.3 13.4 13 13.4 L3 13.4 C2.7 13.4 2.4 13.2 2.2 12.9 Z" fill="#94A3B8" />',
		'unknown'  => '<circle cx="8" cy="8" r="6" fill="none" stroke="#94A3B8" stroke-width="1.3" /><ellipse cx="8" cy="8" rx="2.8" ry="6" fill="none" stroke="#94A3B8" stroke-width="1.2" /><path d="M2.3 8 L13.7 8 M3.1 5 L12.9 5 M3.1 11 L12.9 11" fill="none" stroke="#94A3B8" stroke-width="1.1" />',
	);

	if ( ! isset( $icons[ $id ] ) ) {
		return '';
	}

	return '<svg class="sl-comment-device-icon" aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 16 16">' . $icons[ $id ] . '</svg>';
}
