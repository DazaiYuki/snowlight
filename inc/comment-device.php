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
	$chrome = '<path fill="#d8473c" d="M8 1a7 7 0 0 1 6.1 3.5H8a3.5 3.5 0 0 0-3.1 1.8L2 4.5A7 7 0 0 1 8 1Z"/><path fill="#e4ad27" d="M14.1 4.5A7 7 0 0 1 8 15l3.1-5.2A3.5 3.5 0 0 0 8 4.5Z"/><path fill="#33935c" d="M8 15A7 7 0 0 1 2 4.5l3 5.2a3.5 3.5 0 0 0 6 .1Z"/><circle cx="8" cy="8" r="3.25" fill="#267fc5" stroke="#fff" stroke-width=".7"/>';
	$icons = array(
		'chrome'   => $chrome,
		'chromeos' => '<circle cx="8" cy="8" r="6.4" fill="#4b82b7"/><path d="M8 1.8v4m5.4 5.3L10 9.2m-7.4 1.9L6 9.2" stroke="#e6f1ff" stroke-width="1.1"/><circle cx="8" cy="8" r="2.1" fill="#e6f1ff"/>',
		'windows'  => '<path fill="#147ac9" d="M1.5 1.5h6v6h-6zm7 0h6v6h-6zm-7 7h6v6h-6zm7 0h6v6h-6z"/>',
		'linux'    => '<ellipse cx="8" cy="8" rx="4.7" ry="6.5" fill="#17202d" stroke="currentColor" stroke-width=".55"/><ellipse cx="8" cy="10" rx="3" ry="3.6" fill="#f8fafc"/><circle cx="6.6" cy="4.9" r="1.05" fill="#fff"/><circle cx="9.4" cy="4.9" r="1.05" fill="#fff"/><circle cx="6.7" cy="5" r=".4" fill="#17202d"/><circle cx="9.3" cy="5" r=".4" fill="#17202d"/><path fill="#f4b43e" d="M6.7 6.3 8 8l1.3-1.7ZM3.1 13.2 6.6 12l.3 2.7H2.7zm9.8 0L9.4 12l-.3 2.7h4.2z"/>',
		'edge'     => '<path fill="#087cae" d="M14.5 9.4A6.5 6.5 0 1 1 12 2.8L9.8 5.5A3.7 3.7 0 0 0 4.2 8.8c0 2.2 2 3.4 4.2 3.4 2.7 0 4.6-1 6.1-2.8Z"/><path fill="#2aa879" d="M1.6 8.5C2 3.7 5 1.5 8.6 1.5c3.1 0 5.9 2.2 5.9 5.4H7.4c.6-1.3 1.6-2.1 2.8-2.6C5.9 3.8 3 5.3 1.6 8.5Z"/>',
		'firefox'  => '<circle cx="8" cy="8" r="6.1" fill="#6953b7"/><path fill="#ec7929" d="M4.1 1.7 5 4.5C1.7 6.7 2.9 12.3 7.8 12.9c3.2.4 5.7-1.8 5.8-4.6 0-1.1-.4-2.3-.8-3.2C16 9.4 13.4 15 8 15 1.9 15-1 8.9 2.1 4.6Z"/><path fill="#ffcb66" d="m10.3 2.1 2.5 1.8-1.3 3.2-2.2-1.8z"/>',
		'safari'   => '<circle cx="8" cy="8" r="6.7" fill="#4a9adb" stroke="#d7efff" stroke-width=".5"/><path d="m11.8 4.2-2.5 5.1L4.2 11.8 6.7 6.7Z" fill="#fff"/><path d="m11.8 4.2-5.1 2.5 2.6 2.6Z" fill="#dc4d51"/>',
		'opera'    => '<ellipse cx="8" cy="8" rx="5" ry="6.25" fill="none" stroke="#e34049" stroke-width="2.7"/>',
		'samsung'  => '<circle cx="8" cy="8" r="6.4" fill="#715ac7"/><path d="M2 8h12M8 2c-3 2-3 10 0 12m0-12c3 2 3 10 0 12" fill="none" stroke="#fff" stroke-width=".85"/>',
		'macos'    => '<rect x="1.6" y="1.6" width="12.8" height="12.8" rx="3" fill="#7795cd"/><path d="M4.8 4.5h6.4v7H4.8z" fill="#dce7fa"/><path d="M6 8h4m-2-2v4" stroke="#42669b" stroke-width=".8" stroke-linecap="round"/>',
		'ios'      => '<rect x="1.5" y="1.5" width="13" height="13" rx="3" fill="#668bc2"/><rect x="5" y="3.2" width="6" height="9.6" rx="1.2" fill="#e8f2ff"/><path d="M7.2 11h1.6" stroke="#42669b" stroke-width=".85" stroke-linecap="round"/>',
		'android'  => '<path d="M2.6 11.8v-3a5.4 5.4 0 0 1 10.8 0v3Z" fill="#4c9f56"/><path d="m4.7 4.4-1-1.9m7.6 1.9 1-1.9" stroke="#4c9f56" stroke-width="1.1" stroke-linecap="round"/><circle cx="5.8" cy="7.6" r=".7" fill="#fff"/><circle cx="10.2" cy="7.6" r=".7" fill="#fff"/>',
	);

	if ( ! isset( $icons[ $id ] ) ) {
		return '';
	}

	return '<svg class="sl-comment-device-icon" aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 16 16">' . $icons[ $id ] . '</svg>';
}
