<?php
/**
 * The footer template for Snowlight.
 *
 * @package Snowlight
 */

$snowlight_footer_note = get_theme_mod( 'snowlight_footer_note', '' );
$snowlight_footer_note = is_string( $snowlight_footer_note ) ? trim( $snowlight_footer_note ) : '';
$snowlight_site_name   = trim( (string) get_bloginfo( 'name', 'display' ) );
$snowlight_site_desc   = trim( (string) get_bloginfo( 'description', 'display' ) );
$snowlight_footer_nav  = '';
if ( has_nav_menu( 'footer' ) ) {
	$snowlight_footer_nav_raw = wp_nav_menu(
		array(
			'theme_location' => 'footer',
			'container'      => false,
			'menu_class'     => 'site-footer__menu',
			'depth'          => 1,
			'fallback_cb'    => false,
			'echo'           => false,
		)
	);
	if ( is_string( $snowlight_footer_nav_raw ) && false !== strpos( $snowlight_footer_nav_raw, '<li' ) ) {
		$snowlight_footer_nav = $snowlight_footer_nav_raw;
	}
}
$snowlight_has_brand   = '' !== $snowlight_site_name || '' !== $snowlight_site_desc;
$snowlight_has_tagline = '' !== $snowlight_site_desc;
$snowlight_has_nav     = '' !== $snowlight_footer_nav;
$snowlight_has_note    = '' !== $snowlight_footer_note;
$snowlight_is_compact  = ! $snowlight_has_nav && ! $snowlight_has_tagline && ! $snowlight_has_note;

$snowlight_footer_classes = array( 'site-footer' );
if ( $snowlight_has_nav ) {
	$snowlight_footer_classes[] = 'site-footer--has-nav';
}
if ( $snowlight_has_tagline ) {
	$snowlight_footer_classes[] = 'site-footer--has-tagline';
}
if ( $snowlight_has_note ) {
	$snowlight_footer_classes[] = 'site-footer--has-note';
}
if ( $snowlight_is_compact ) {
	$snowlight_footer_classes[] = 'site-footer--compact';
}
?>	</div>
</main>

<footer class="<?php echo esc_attr( implode( ' ', $snowlight_footer_classes ) ); ?>">
	<div class="site-container site-footer__inner">
		<div class="site-footer__surface">
			<?php if ( $snowlight_has_brand || $snowlight_has_nav ) : ?>
				<div class="site-footer__top">
					<?php if ( $snowlight_has_brand ) : ?>
						<div class="site-footer__brand">
							<?php if ( '' !== $snowlight_site_name ) : ?>
								<a class="site-footer__brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
									<span class="site-footer__brand-mark" aria-hidden="true"></span>
									<span class="site-footer__brand-name"><?php echo esc_html( $snowlight_site_name ); ?></span>
								</a>
							<?php endif; ?>
							<?php if ( $snowlight_has_tagline ) : ?>
								<p class="site-footer__tagline"><?php echo esc_html( $snowlight_site_desc ); ?></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php if ( $snowlight_has_nav ) : ?>
						<nav class="site-footer__nav" aria-label="<?php esc_attr_e( '页脚导航', 'snowlight' ); ?>">
							<?php echo $snowlight_footer_nav; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</nav>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="site-footer__meta">
				<p class="site-copyright">
					<?php
					printf(
						/* translators: 1: current year, 2: site name. */
						esc_html__( '© %1$s %2$s', 'snowlight' ),
						esc_html( gmdate( 'Y' ) ),
						esc_html( get_bloginfo( 'name' ) )
					);
					?>
				</p>
				<?php snowlight_ga4_consent_control(); ?>
				<?php if ( $snowlight_has_note ) : ?>
					<p class="site-footer__note"><?php echo esc_html( $snowlight_footer_note ); ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
