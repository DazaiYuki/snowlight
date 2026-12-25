<?php
/**
 * The template for displaying all pages.
 *
 * @package Snowlight
 */

get_header();

if ( function_exists( 'snowlight_render_home_showcase' ) ) {
	snowlight_render_home_showcase( 'before_posts' );
}

while ( have_posts() ) :
	the_post();
	$snowlight_page_cover = '';
	if ( ! is_front_page() && has_post_thumbnail() && ! post_password_required() ) {
		$snowlight_page_cover = get_the_post_thumbnail(
			get_the_ID(),
			'large',
			array(
				'class'         => 'entry-featured__image entry-hero__image',
				'sizes'         => '100vw',
				'loading'       => 'eager',
				'fetchpriority' => 'high',
				'decoding'      => 'async',
			)
		);
	}
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
		<?php if ( '' !== $snowlight_page_cover ) : ?>
			<header class="entry-header entry-header--cover entry-header--page-cover">
				<div class="entry-featured entry-hero__media">
					<?php echo $snowlight_page_cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
				<div class="entry-hero__scrim" aria-hidden="true"></div>
				<div class="entry-header__inner">
					<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
				</div>
			</header>
		<?php else : ?>
			<header class="entry-header">
				<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
			</header>

			<?php if ( is_front_page() && has_post_thumbnail() && ! post_password_required() ) : ?>
				<div class="entry-featured">
					<?php
					the_post_thumbnail(
						'large',
						array(
							'class' => 'entry-featured__image',
						)
					);
					?>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<div class="entry-content">
			<?php
			the_content();

			if ( is_page_template( array( 'page-links.php', 'user/page-links.php' ) ) && ! post_password_required() ) {
				snowlight_render_friend_links();
			}

			wp_link_pages(
				array(
					'before' => '<nav class="page-links" aria-label="' . esc_attr__( '页面分页', 'snowlight' ) . '"><span>' . esc_html__( '页码：', 'snowlight' ) . '</span>',
					'after'  => '</nav>',
				)
			);
			?>
		</div>
	</article>

	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;

if ( function_exists( 'snowlight_render_home_showcase' ) ) {
	snowlight_render_home_showcase( 'after_posts' );
}

get_footer();
