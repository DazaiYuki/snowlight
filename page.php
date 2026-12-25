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
	$snowlight_page_layout = '';
	if ( ! is_front_page() ) {
		if ( is_page_template( 'page-reading.php' ) ) {
			$snowlight_page_layout = 'reading';
		} elseif ( is_page_template( 'page-showcase.php' ) ) {
			$snowlight_page_layout = 'showcase';
		} elseif ( is_page_template( 'page-editorial.php' ) ) {
			$snowlight_page_layout = 'editorial';
		}
	}

	$snowlight_page_cover  = '';
	$snowlight_entry_class = 'entry';
	if ( '' !== $snowlight_page_layout ) {
		$snowlight_entry_class .= ' entry--page-' . $snowlight_page_layout;
		if ( ! post_password_required() && has_post_thumbnail() ) {
			$snowlight_page_thumb_id = (int) get_post_thumbnail_id();
			if ( $snowlight_page_thumb_id > 0 && wp_attachment_is_image( $snowlight_page_thumb_id ) ) {
				if ( 'reading' === $snowlight_page_layout ) {
					$snowlight_cover_attr = array(
						'class'         => 'entry-featured__image entry-page-reading__image',
						'sizes'         => '(max-width: 767px) calc(100vw - 2rem), 700px',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					);
				} elseif ( 'showcase' === $snowlight_page_layout ) {
					$snowlight_cover_attr = array(
						'class'         => 'entry-featured__image entry-hero__image entry-page-showcase__image',
						'sizes'         => '100vw',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					);
				} else {
					$snowlight_cover_attr = array(
						'class'         => 'entry-featured__image entry-page-editorial__image',
						'sizes'         => '(max-width: 767px) calc(100vw - 2rem), (max-width: 1120px) 46vw, 500px',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					);
				}
				$snowlight_page_cover = wp_get_attachment_image( $snowlight_page_thumb_id, 'large', false, $snowlight_cover_attr );
			}
		}
	} elseif ( ! is_front_page() && has_post_thumbnail() && ! post_password_required() ) {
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
	<article id="post-<?php the_ID(); ?>" <?php post_class( $snowlight_entry_class ); ?>>
		<?php if ( 'reading' === $snowlight_page_layout ) : ?>
			<header class="entry-header entry-header--page-reading<?php echo '' !== $snowlight_page_cover ? ' entry-header--has-media' : ''; ?>">
				<div class="entry-header__inner">
					<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
				</div>
				<?php if ( '' !== $snowlight_page_cover ) : ?>
					<div class="entry-featured entry-page-reading__media">
						<?php echo $snowlight_page_cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
			</header>
		<?php elseif ( 'showcase' === $snowlight_page_layout ) : ?>
			<?php if ( '' !== $snowlight_page_cover ) : ?>
				<header class="entry-header entry-header--cover entry-header--page-cover entry-header--page-showcase entry-header--has-media">
					<div class="entry-featured entry-hero__media">
						<?php echo $snowlight_page_cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
					<div class="entry-hero__scrim" aria-hidden="true"></div>
					<div class="entry-header__inner">
						<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
					</div>
				</header>
			<?php else : ?>
				<header class="entry-header entry-header--page-showcase">
					<div class="entry-header__inner">
						<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
					</div>
				</header>
			<?php endif; ?>
		<?php elseif ( 'editorial' === $snowlight_page_layout ) : ?>
			<header class="entry-header entry-header--page-editorial<?php echo '' !== $snowlight_page_cover ? ' entry-header--has-media' : ''; ?>">
				<div class="entry-header__inner">
					<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
				</div>
				<?php if ( '' !== $snowlight_page_cover ) : ?>
					<div class="entry-featured entry-page-editorial__media">
						<?php echo $snowlight_page_cover; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>
			</header>
		<?php elseif ( '' !== $snowlight_page_cover ) : ?>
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
