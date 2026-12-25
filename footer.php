<?php
/**
 * The footer template for Snowlight.
 *
 * @package Snowlight
 */

$snowlight_footer_content = snowlight_sanitize_footer_content( get_theme_mod('snowlight_footer_content','') );
$snowlight_footer_note = get_theme_mod( 'snowlight_footer_note', '' );
$snowlight_footer_note = is_string( $snowlight_footer_note ) ? trim( $snowlight_footer_note ) : '';
$snowlight_footer_logo_id = snowlight_sanitize_footer_logo_id( get_theme_mod( 'snowlight_footer_logo_id', 0 ) );
$snowlight_footer_logo_html = $snowlight_footer_logo_id ? wp_get_attachment_image(
	$snowlight_footer_logo_id,
	array( 64, 64 ),
	false,
	array( 'class' => 'site-footer__brand-logo', 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '40px' )
) : '';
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
$snowlight_has_note    = '' !== $snowlight_footer_note || '' !== $snowlight_footer_content;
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
									<?php if ( $snowlight_footer_logo_html ) : ?>
										<span class="site-footer__brand-mark site-footer__brand-mark--custom" aria-hidden="true"><?php echo wp_kses_post( $snowlight_footer_logo_html ); ?></span>
									<?php else : ?>
										<span class="site-footer__brand-mark site-footer__brand-mark--default" aria-hidden="true">
											<svg class="site-footer__brand-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
												<path d="M12 9.4L14.25 10.7V13.3L12 14.6L9.75 13.3V10.7Z" fill="currentColor" fill-opacity=".14" stroke-width="1.35"/>
												<path d="M12 2.5V9.4M12 14.6V21.5M9.75 5.1L12 6.4L14.25 5.1M9.75 18.9L12 17.6L14.25 18.9"/>
												<path d="M12 2.5V9.4M12 14.6V21.5M9.75 5.1L12 6.4L14.25 5.1M9.75 18.9L12 17.6L14.25 18.9" transform="rotate(60 12 12)"/>
												<path d="M12 2.5V9.4M12 14.6V21.5M9.75 5.1L12 6.4L14.25 5.1M9.75 18.9L12 17.6L14.25 18.9" transform="rotate(120 12 12)"/>
											</svg>
										</span>
									<?php endif; ?>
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
				<?php if ( '' !== $snowlight_footer_note ) : ?>
					<p class="site-footer__note"><?php echo esc_html( $snowlight_footer_note ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $snowlight_footer_content ) : ?>
				<div class="site-footer__custom"><?php echo snowlight_sanitize_footer_content( wpautop($snowlight_footer_content) ); // Sanitized allowlist. ?></div>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
