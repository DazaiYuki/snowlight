<?php
/**
 * The header template for Snowlight.
 *
 * @package Snowlight
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php
    $snowlight_share = snowlight_home_share_enabled();
    $snowlight_buffer_level = ob_get_level();
    if ( $snowlight_share ) ob_start();
    wp_head();
    if ( $snowlight_share && ob_get_level() === $snowlight_buffer_level + 1 ) {
        $snowlight_head = ob_get_flush();
        snowlight_home_share_meta( $snowlight_head );
        unset( $snowlight_head );
    }
    ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
$snowlight_is_front_hero      = snowlight_has_front_hero();
$snowlight_logged_in          = is_user_logged_in();
$snowlight_show_account       = $snowlight_logged_in || ! snowlight_hero_sanitize_checkbox( get_theme_mod( 'snowlight_hide_guest_login', false ) );
$snowlight_section_label      = snowlight_get_section_label();
$snowlight_site_name          = trim( (string) get_bloginfo( 'name', 'display' ) );
$snowlight_description        = trim( (string) get_bloginfo( 'description', 'display' ) );
$snowlight_logo_html = '';
if ( has_custom_logo() ) {
    $snowlight_logo_html = get_custom_logo();
} elseif ( $snowlight_icon_id = snowlight_inherited_site_icon_id() ) {
    $snowlight_icon_html = wp_get_attachment_image( $snowlight_icon_id, 'thumbnail', false, array(
        'class' => 'custom-logo', 'alt' => '', 'sizes' => '48px', 'decoding' => 'async',
    ) );
    if ( $snowlight_icon_html ) {
        $snowlight_logo_html = '<a class="custom-logo-link" href="' . esc_url( home_url( '/' ) ) . '" rel="home" aria-label="' . esc_attr( $snowlight_site_name ) . '">' . $snowlight_icon_html . '</a>';
    }
}
$snowlight_hero_data          = array(
	'image_id'  => 0,
	'post_id'   => 0,
	'is_custom' => false,
);
$snowlight_hero_featured_id   = 0;
$snowlight_is_sole_featured   = false;
$snowlight_hero_custom_title  = '';
$snowlight_hero_title         = '';
$snowlight_hero_repeats_brand = false;
snowlight_rendered_hero_data( 'reset' );
if ( $snowlight_is_front_hero ) {
	$snowlight_is_custom_slideshow = false;
	$snowlight_hero_data           = snowlight_get_hero_data( $snowlight_is_custom_slideshow );
	snowlight_rendered_hero_data( 'store', $snowlight_hero_data );
	$snowlight_hero_title_raw    = get_theme_mod( 'snowlight_hero_title', '' );
	$snowlight_hero_custom_title = is_string( $snowlight_hero_title_raw ) ? trim( sanitize_text_field( $snowlight_hero_title_raw ) ) : '';
	if ( empty( $snowlight_hero_data['is_custom'] ) && ! empty( $snowlight_hero_data['post_id'] ) ) {
		$snowlight_hero_featured_id = absint( $snowlight_hero_data['post_id'] );
		global $wp_query;
		$snowlight_is_sole_featured = is_home() && $wp_query instanceof WP_Query &&
			1 === count( $wp_query->posts ) &&
			$wp_query->posts[0] instanceof WP_Post &&
			absint( $wp_query->posts[0]->ID ) === $snowlight_hero_featured_id;

	} else {
		$snowlight_hero_title = $snowlight_hero_custom_title;
		if ( '' === $snowlight_hero_title ) {
			$snowlight_hero_title = $snowlight_site_name;
		}
		$snowlight_hero_repeats_brand = ( snowlight_hero_show_text() && '' !== $snowlight_site_name && $snowlight_hero_title === $snowlight_site_name && ! $snowlight_is_custom_slideshow );
	}
}
?>
<a class="skip-link screen-reader-text" href="<?php echo $snowlight_is_sole_featured ? '#snowlight-featured-hero' : '#content'; ?>"><?php esc_html_e( '跳至正文', 'snowlight' ); ?></a>
<header class="site-header site-header--reference-home<?php echo $snowlight_is_front_hero ? '' : ' site-header--reference-inner'; ?><?php echo $snowlight_show_account ? '' : ' sl-no-account'; ?>">
	<div class="site-container site-header__inner">
		<div class="site-brand<?php echo $snowlight_logo_html ? ' site-brand--has-logo' : ''; ?>">
			<?php if ( $snowlight_logo_html ) : ?>
				<?php echo wp_kses_post( $snowlight_logo_html ); ?>
			<?php endif; ?>
			<p class="site-title<?php echo $snowlight_hero_repeats_brand ? ' site-title--hero-duplicate' : ''; ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo esc_html( get_bloginfo( 'name', 'display' ) ); ?></a>
			</p>
			<?php if ( ! $snowlight_is_front_hero && '' !== trim( $snowlight_section_label ) ) : ?>
				<span class="site-section-label"><?php echo $snowlight_section_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<?php endif; ?>
			<?php
			if ( $snowlight_description || is_customize_preview() ) :
				?>
				<p class="site-tagline"><?php echo esc_html( $snowlight_description ); ?></p>
			<?php endif; ?>
		</div>

		<input type="checkbox" id="snowlight-nav-toggle" class="site-nav-checkbox screen-reader-text" aria-label="<?php esc_attr_e( '切换导航菜单', 'snowlight' ); ?>">
		<label for="snowlight-nav-toggle" class="site-nav-toggle" aria-hidden="true">
			<span class="sl-ref-burger" aria-hidden="true">
					<span class="sl-ref-burger__bar"></span>
					<span class="sl-ref-burger__bar"></span>
					<span class="sl-ref-burger__bar"></span>
			</span>
			<span class="site-nav-toggle__label"><?php esc_html_e( '菜单', 'snowlight' ); ?></span>
		</label>

		<nav class="site-nav" aria-label="<?php esc_attr_e( '主导航', 'snowlight' ); ?>">
			<div class="site-nav__capsule">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'site-menu',
						'fallback_cb'    => 'snowlight_nav_fallback',
						'depth'          => 3,
					)
				);
				?>
			</div>
			<div class="site-search site-header__action">
				<input class="sl-search-native-toggle" type="checkbox" id="snowlight-search-disclosure">
				<label class="sl-search-native-label" for="snowlight-search-disclosure">
					<span class="sl-search-open__icon" aria-hidden="true"></span>
					<span class="screen-reader-text"><?php esc_html_e( '搜索文章', 'snowlight' ); ?></span>
				</label>
				<?php get_search_form( array( 'aria_label' => __( '搜索文章', 'snowlight' ) ) ); ?>
			</div>
		</nav>
			<?php if ( $snowlight_show_account ) : ?>
			<?php
			$snowlight_user_label   = '';
			$snowlight_user_mark    = '';
			$snowlight_user_avatar  = '';
			$snowlight_redirect_url = home_url( '/' );
			if ( $snowlight_logged_in ) {
				$snowlight_user       = wp_get_current_user();
				$snowlight_avatar_url = function_exists( 'snowlight_get_user_avatar_url' )
					? snowlight_get_user_avatar_url( (int) $snowlight_user->ID, 96, array( 'default' => '404' ) )
					: '';
				if ( '' !== $snowlight_avatar_url ) {
					$snowlight_user_avatar = sprintf(
						'<img src="%s" alt="" width="96" height="96" class="sl-ref-account__photo" loading="eager" decoding="async" referrerpolicy="no-referrer">',
						esc_url( $snowlight_avatar_url )
					);
				}
				$snowlight_user_label = '' !== trim( (string) $snowlight_user->display_name )
					? trim( (string) $snowlight_user->display_name )
					: trim( (string) $snowlight_user->user_login );
				if ( '' !== $snowlight_user_label ) {
					$snowlight_user_mark = function_exists( 'mb_substr' )
						? mb_substr( $snowlight_user_label, 0, 1, 'UTF-8' )
						: substr( $snowlight_user_label, 0, 1 );
					$snowlight_user_mark = function_exists( 'mb_strtoupper' )
						? mb_strtoupper( $snowlight_user_mark, 'UTF-8' )
						: strtoupper( $snowlight_user_mark );
				}
			}
			$snowlight_account_aria = $snowlight_logged_in && '' !== $snowlight_user_label
				? sprintf(
					/* translators: %s: current user display name. */
					__( '账户：%s', 'snowlight' ),
					$snowlight_user_label
				)
				: __( '账户', 'snowlight' );
			?>
			<details class="sl-ref-account">
				<summary class="sl-ref-account__trigger" aria-label="<?php echo esc_attr( $snowlight_account_aria ); ?>">
					<span class="sl-ref-account__avatar" aria-hidden="true">
						<?php if ( '' !== $snowlight_user_mark ) : ?>
							<span class="sl-ref-account__initial"><?php echo esc_html( $snowlight_user_mark ); ?></span>
						<?php else : ?>
							<svg class="sl-ref-account__icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
								<circle cx="12" cy="8.25" r="3.75"></circle>
								<path d="M5 19.25a7 7 0 0 1 14 0"></path>
							</svg>
						<?php endif; ?>
						<?php echo $snowlight_user_avatar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized above. ?>
					</span>
				</summary>
				<div class="sl-ref-account__panel" role="group" aria-label="<?php esc_attr_e( '账户面板', 'snowlight' ); ?>">
					<div class="sl-ref-account__profile">
						<span class="sl-ref-account__badge" aria-hidden="true">
							<?php if ( '' !== $snowlight_user_mark ) : ?>
								<span class="sl-ref-account__initial"><?php echo esc_html( $snowlight_user_mark ); ?></span>
							<?php else : ?>
								<svg class="sl-ref-account__icon" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
									<circle cx="12" cy="8.25" r="3.75"></circle>
									<path d="M5 19.25a7 7 0 0 1 14 0"></path>
								</svg>
							<?php endif; ?>
							<?php echo $snowlight_user_avatar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized above. ?>
						</span>
						<?php if ( $snowlight_logged_in ) : ?>
							<p class="sl-ref-account__name"><?php echo esc_html( '' !== $snowlight_user_label ? $snowlight_user_label : __( '当前账户', 'snowlight' ) ); ?></p>
							<p class="sl-ref-account__status"><?php esc_html_e( '已登录', 'snowlight' ); ?></p>
						<?php else : ?>
							<p class="sl-ref-account__status"><?php esc_html_e( '未登录', 'snowlight' ); ?></p>
						<?php endif; ?>
					</div>
					<div class="sl-ref-account__actions">
						<?php if ( $snowlight_logged_in ) : ?>
							<?php if ( current_user_can( 'read' ) ) : ?>
								<a class="sl-ref-account__btn sl-ref-account__btn--primary" href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( '后台', 'snowlight' ); ?></a>
							<?php endif; ?>
							<a class="sl-ref-account__btn sl-ref-account__btn--<?php echo current_user_can( 'read' ) ? 'secondary' : 'primary'; ?>" href="<?php echo esc_url( wp_logout_url( $snowlight_redirect_url ) ); ?>"><?php esc_html_e( '退出登录', 'snowlight' ); ?></a>
						<?php else : ?>
							<a class="sl-ref-account__btn sl-ref-account__btn--primary" href="<?php echo esc_url( wp_login_url( $snowlight_redirect_url ) ); ?>"><?php esc_html_e( '登录', 'snowlight' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</details>
			<?php endif; ?>
	</div>
</header>

<?php
if ( $snowlight_is_front_hero ) :
	$snowlight_rendered_custom_hero = snowlight_render_custom_front_hero(
		array(
			'hero_data' => $snowlight_hero_data,
			'hero_featured_id' => $snowlight_hero_featured_id,
			'is_sole_featured' => $snowlight_is_sole_featured,
			'hero_custom_title' => $snowlight_hero_custom_title,
			'hero_title' => $snowlight_hero_title,
			'hero_repeats_brand' => $snowlight_hero_repeats_brand,
			'site_name' => $snowlight_site_name,
			'description' => $snowlight_description,
		)
	);
	if ( ! $snowlight_rendered_custom_hero ) :
	$snowlight_hero_id = $snowlight_hero_data['image_id'] > 0 || ! empty($snowlight_hero_data['media']) ? $snowlight_hero_data['image_id'] : snowlight_get_hero_image_id( $snowlight_hero_data );
	if ( $snowlight_hero_featured_id > 0 && $snowlight_hero_id > 0 ) :
		$snowlight_featured_permalink = get_permalink( $snowlight_hero_featured_id );
		$snowlight_featured_title_raw = trim( wp_strip_all_tags( (string) get_the_title( $snowlight_hero_featured_id ) ) );
		if ( '' === $snowlight_featured_title_raw ) {
			$snowlight_featured_title_raw = __( '（无标题）', 'snowlight' );
		}
		$snowlight_featured_kicker = '';
		if ( '' !== $snowlight_hero_custom_title && $snowlight_hero_custom_title !== $snowlight_site_name ) {
			$snowlight_featured_kicker = $snowlight_hero_custom_title;
		}
		$snowlight_featured_aria_label = sprintf(
			/* translators: %s: featured article title. */
			__( '精选：%s', 'snowlight' ),
			$snowlight_featured_title_raw
		);
		?>
		<section class="site-hero site-hero--featured" aria-label="<?php echo esc_attr( $snowlight_featured_aria_label ); ?>">
			<?php
			echo wp_get_attachment_image(
				$snowlight_hero_id,
				'full',
				false,
				array(
					'class'         => 'site-hero__image',
					'alt'           => '',
					'sizes'         => '100vw',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'decoding'      => 'async',
				)
			);
			?>
			<div class="site-hero__scrim" aria-hidden="true"></div>
			<div class="site-hero__content site-hero__content--featured">
				<div class="site-hero__eyebrow">
					<span class="site-hero__badge"><?php esc_html_e( '精选', 'snowlight' ); ?></span>
					<?php if ( '' !== $snowlight_featured_kicker ) : ?>
						<span class="site-hero__kicker"><?php echo esc_html( $snowlight_featured_kicker ); ?></span>
					<?php endif; ?>
				</div>
				<?php if ( $snowlight_is_sole_featured ) : ?>
				<h1 class="site-hero__title">
					<a id="snowlight-featured-hero" class="site-hero__link" href="<?php echo esc_url( $snowlight_featured_permalink ); ?>"><?php echo esc_html( $snowlight_featured_title_raw ); ?></a>
				</h1>
				<?php else : ?>
				<p class="site-hero__title">
					<a class="site-hero__link" href="<?php echo esc_url( $snowlight_featured_permalink ); ?>"><?php echo esc_html( $snowlight_featured_title_raw ); ?></a>
				</p>
				<?php endif; ?>
			</div>
		</section>
	<?php else : ?>
		<section class="site-hero" aria-label="<?php echo esc_attr( snowlight_hero_show_text() && '' !== $snowlight_hero_title ? $snowlight_hero_title : __( '首页头图', 'snowlight' ) ); ?>">
			<?php if ( $snowlight_hero_id > 0 || ! empty($snowlight_hero_data['media']) ) : ?>
				<?php
				echo snowlight_gallery_image( $snowlight_hero_data['media'] ?? null,
					$snowlight_hero_id,
					'full',
					false,
					array(
						'class'         => 'site-hero__image',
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
			<div class="site-hero__scrim" aria-hidden="true"></div>
			<div class="site-hero__content">
				<p class="site-hero__title"><?php echo esc_html( $snowlight_hero_title ); ?></p>
				<?php if ( $snowlight_hero_repeats_brand && '' !== $snowlight_description ) : ?>
					<p class="site-hero__tagline"><?php echo esc_html( $snowlight_description ); ?></p>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>
	<?php endif; ?>
<?php endif; ?>

<main id="content" class="site-main" tabindex="-1">
	<div class="site-container">
