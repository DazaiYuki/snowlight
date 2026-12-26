<?php
/**
 * The template for displaying all single posts.
 *
 * @package Snowlight
 */

get_header();

while ( have_posts() ) :
	the_post();
	$snowlight_has_cover = has_post_thumbnail() && ! post_password_required();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
		<header class="<?php echo esc_attr( $snowlight_has_cover ? 'entry-header entry-header--cover' : 'entry-header' ); ?>">
			<?php if ( $snowlight_has_cover ) : ?>
				<div class="entry-featured entry-hero__media">
					<?php
					the_post_thumbnail(
						'large',
						array(
							'class'         => 'entry-featured__image entry-hero__image',
							'sizes'         => '100vw',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'decoding'      => 'async',
						)
					);
					?>
				</div>
				<div class="entry-hero__scrim" aria-hidden="true"></div>
			<?php endif; ?>
			<div class="entry-header__inner">
				<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
				<?php
				$snowlight_author_id   = (int) get_post_field( 'post_author', get_the_ID(), 'raw' );
				$snowlight_author_user = $snowlight_author_id ? get_userdata( $snowlight_author_id ) : false;
				$snowlight_author_name = '';
				$snowlight_author_url  = '';
				$snowlight_author_avatar = '';
				$snowlight_show_author_box = $snowlight_author_user && ! post_password_required()
					&& 'post' === get_post_type() && get_theme_mod( 'snowlight_post_author_box', true );

				if ( $snowlight_author_user ) {
					// WordPress can default both public names and the archive slug to the login.
					$snowlight_login = (string) $snowlight_author_user->user_login;
					foreach ( array( get_the_author(), $snowlight_author_user->nickname ) as $snowlight_public_name ) {
						$snowlight_public_name = trim( wp_strip_all_tags( (string) $snowlight_public_name ) );
						if ( '' !== $snowlight_public_name && 0 !== strcasecmp( $snowlight_public_name, $snowlight_login ) && ! is_email( $snowlight_public_name ) ) {
							$snowlight_author_name = $snowlight_public_name;
							break;
						}
					}
					if ( '' === $snowlight_author_name ) {
						$snowlight_author_name = __( '作者', 'snowlight' );
					} else {
						$snowlight_archive = get_author_posts_url( $snowlight_author_id );
						$snowlight_path    = rawurldecode( (string) wp_parse_url( $snowlight_archive, PHP_URL_PATH ) );
						if ( ! in_array( sanitize_title( $snowlight_login ), explode( '/', strtolower( $snowlight_path ) ), true ) ) {
							$snowlight_author_url = wp_validate_redirect( $snowlight_archive, '' );
						}
					}
					if ( ! post_password_required() && get_option( 'show_avatars' ) ) {
						// Resolve once, at twice the larger rendered size for high-density displays.
						$snowlight_author_avatar = snowlight_get_user_avatar_url( $snowlight_author_id, $snowlight_show_author_box ? 96 : 28 );
					}
				}
				?>
				<div class="entry-meta">
					<?php if ( '' !== $snowlight_author_name ) : ?>
						<?php if ( '' !== $snowlight_author_url ) : ?>
							<?php if ( '' !== $snowlight_author_avatar ) : ?>
								<a class="entry-author entry-author__link entry-author--has-avatar" href="<?php echo esc_url( $snowlight_author_url ); ?>" rel="author">
									<img class="entry-author__avatar" src="<?php echo esc_url( $snowlight_author_avatar ); ?>" alt="" width="20" height="20" decoding="async" fetchpriority="low" aria-hidden="true" referrerpolicy="no-referrer">
									<span class="entry-author__name"><?php echo esc_html( $snowlight_author_name ); ?></span>
								</a>
							<?php else : ?>
								<a class="entry-author entry-author__link" href="<?php echo esc_url( $snowlight_author_url ); ?>" rel="author"><?php echo esc_html( $snowlight_author_name ); ?></a>
							<?php endif; ?>
						<?php elseif ( '' !== $snowlight_author_avatar ) : ?>
							<span class="entry-author entry-author--has-avatar">
								<img class="entry-author__avatar" src="<?php echo esc_url( $snowlight_author_avatar ); ?>" alt="" width="20" height="20" decoding="async" fetchpriority="low" aria-hidden="true" referrerpolicy="no-referrer">
								<span class="entry-author__name"><?php echo esc_html( $snowlight_author_name ); ?></span>
							</span>
						<?php else : ?>
							<span class="entry-author"><?php echo esc_html( $snowlight_author_name ); ?></span>
						<?php endif; ?>
					<?php endif; ?>
					<time class="entry-date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<?php snowlight_reader_render( snowlight_reader_meta( (int) get_the_ID(), snowlight_reader_counts( array( (int) get_the_ID() ) ) ), 'entry-views' ); ?>
				</div>
			</div>
		</header>

		<div class="entry-content">
			<?php
			snowlight_ai_render_summary();
		the_content();
		snowlight_annotation_render();

			wp_link_pages(
				array(
					'before' => '<nav class="page-links" aria-label="' . esc_attr__( '文章分页', 'snowlight' ) . '"><span>' . esc_html__( '页码：', 'snowlight' ) . '</span>',
					'after'  => '</nav>',
				)
			);
			?>
		</div>

		<?php
		$snowlight_categories = get_the_category_list( ' ' );
		$snowlight_tags       = get_the_tag_list( '', ' ' );
		if ( is_wp_error( $snowlight_tags ) ) {
			$snowlight_tags = '';
		}
		if ( $snowlight_categories || $snowlight_tags ) :
			?>
			<footer class="entry-footer">
				<?php if ( $snowlight_categories ) : ?>
					<div class="entry-terms entry-terms--categories" role="group" aria-label="<?php esc_attr_e( '分类', 'snowlight' ); ?>">
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<path d="M3 8.5h18M5.5 4.5H10l2 2h6.5A2.5 2.5 0 0 1 21 9v8a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17V7a2.5 2.5 0 0 1 2.5-2.5Z"/>
						</svg>
						<div class="entry-terms__links"><?php echo wp_kses_post( $snowlight_categories ); ?></div>
					</div>
				<?php endif; ?>
				<?php if ( $snowlight_tags ) : ?>
					<div class="entry-terms entry-terms--tags" role="group" aria-label="<?php esc_attr_e( '标签', 'snowlight' ); ?>">
						<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<path d="M3.5 5.5a2 2 0 0 1 2-2h6.7a2 2 0 0 1 1.4.6l7 7a2 2 0 0 1 0 2.8l-6.7 6.7a2 2 0 0 1-2.8 0l-7-7a2 2 0 0 1-.6-1.4Z"/>
							<circle cx="8.5" cy="8.5" r="1.25"/>
						</svg>
						<div class="entry-terms__links"><?php echo wp_kses_post( $snowlight_tags ); ?></div>
					</div>
				<?php endif; ?>
			</footer>
		<?php endif; ?>

		<?php
		if ( $snowlight_show_author_box ) :
			$snowlight_author_bio = (string) get_the_author_meta( 'description', $snowlight_author_id );
			$snowlight_author_bio = preg_replace( '~<br\s*/?>|</p>~i', "\n", $snowlight_author_bio );
			$snowlight_author_bio = trim( wp_strip_all_tags( str_replace( array( "\r\n", "\r" ), "\n", $snowlight_author_bio ) ) );
			$snowlight_author_bio = preg_replace( "/\n{3,}/", "\n\n", $snowlight_author_bio );
			?>
			<aside class="entry-author-panel" aria-label="<?php esc_attr_e( '作者简介', 'snowlight' ); ?>">
				<?php if ( '' !== $snowlight_author_avatar ) : ?>
					<span class="entry-author-panel__avatar entry-author-panel__avatar--fallback" aria-hidden="true">
						<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
							<circle cx="12" cy="8" r="4"/>
							<path d="M4 20c1.8-3.4 4.8-5 8-5s6.2 1.6 8 5"/>
						</svg>
						<img class="entry-author-panel__photo" src="<?php echo esc_url( $snowlight_author_avatar ); ?>" alt="" width="48" height="48" loading="lazy" decoding="async" fetchpriority="low" referrerpolicy="no-referrer">
					</span>
				<?php endif; ?>
				<div class="entry-author-panel__copy">
					<div class="entry-author-panel__header">
						<?php if ( __( '作者', 'snowlight' ) !== $snowlight_author_name ) : ?>
							<span class="entry-author-panel__label"><?php esc_html_e( '作者', 'snowlight' ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $snowlight_author_url ) : ?>
							<a class="entry-author-panel__name" href="<?php echo esc_url( $snowlight_author_url ); ?>" rel="author"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: author display name. */ __( '查看作者 %s 的文章归档', 'snowlight' ), $snowlight_author_name ) ); ?>">
								<?php echo esc_html( $snowlight_author_name ); ?>
								<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<path d="m9.5 5.5 6.5 6.5-6.5 6.5"/>
								</svg>
							</a>
						<?php else : ?>
							<span class="entry-author-panel__name"><?php echo esc_html( $snowlight_author_name ); ?></span>
						<?php endif; ?>
					</div>
					<?php if ( '' !== $snowlight_author_bio ) : ?>
						<p class="entry-author-panel__bio"><?php echo esc_html( $snowlight_author_bio ); ?></p>
					<?php endif; ?>
				</div>
			</aside>
		<?php endif; ?>
	</article>

	<?php
	$snowlight_prev_post = get_previous_post();
	$snowlight_next_post = get_next_post();
	$snowlight_nav_links = array();
	if ( $snowlight_prev_post instanceof WP_Post ) {
		$snowlight_nav_links[] = array(
			'class' => 'post-nav__item post-nav__item--prev',
			'rel'   => 'prev',
			'label' => __( '上一篇', 'snowlight' ),
			'arrow' => 'M19 12H5m6-6-6 6 6 6',
			'post'  => $snowlight_prev_post,
		);
	}
	if ( $snowlight_next_post instanceof WP_Post ) {
		$snowlight_nav_links[] = array(
			'class' => 'post-nav__item post-nav__item--next',
			'rel'   => 'next',
			'label' => __( '下一篇', 'snowlight' ),
			'arrow' => 'M5 12h14m-6-6 6 6-6 6',
			'post'  => $snowlight_next_post,
		);
	}
	if ( $snowlight_nav_links ) :
		$snowlight_nav_meta_ids = array();
		foreach ( $snowlight_nav_links as $snowlight_nav_index => $snowlight_nav_item ) {
			$snowlight_nav_post      = $snowlight_nav_item['post'];
			$snowlight_nav_can_thumb = (
				$snowlight_nav_post instanceof WP_Post
				&& 'publish' === get_post_status( $snowlight_nav_post )
				&& is_post_type_viewable( $snowlight_nav_post->post_type )
				&& '' === (string) $snowlight_nav_post->post_password
				&& ! post_password_required( $snowlight_nav_post )
			);
			$snowlight_nav_links[ $snowlight_nav_index ]['can_thumb'] = $snowlight_nav_can_thumb;
			$snowlight_nav_links[ $snowlight_nav_index ]['thumb_id']  = 0;
			if ( $snowlight_nav_can_thumb && (int) $snowlight_nav_post->ID > 0 ) {
				$snowlight_nav_post_id                            = (int) $snowlight_nav_post->ID;
				$snowlight_nav_meta_ids[ $snowlight_nav_post_id ] = $snowlight_nav_post_id;
			}
		}

		if ( count( $snowlight_nav_meta_ids ) > 1 && function_exists( 'update_postmeta_cache' ) ) {
			update_postmeta_cache( array_values( $snowlight_nav_meta_ids ) );
		}

		$snowlight_nav_thumb_ids = array();
		foreach ( $snowlight_nav_links as $snowlight_nav_index => $snowlight_nav_item ) {
			if ( ! $snowlight_nav_item['can_thumb'] ) {
				continue;
			}
			$snowlight_nav_post = $snowlight_nav_item['post'];
			if ( has_post_thumbnail( $snowlight_nav_post ) ) {
				$snowlight_nav_thumb_id = (int) get_post_thumbnail_id( $snowlight_nav_post );
				if ( $snowlight_nav_thumb_id > 0 ) {
					$snowlight_nav_links[ $snowlight_nav_index ]['thumb_id'] = $snowlight_nav_thumb_id;
					$snowlight_nav_thumb_ids[ $snowlight_nav_thumb_id ]      = $snowlight_nav_thumb_id;
				}
			}
		}

		if ( count( $snowlight_nav_thumb_ids ) > 1 && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( array_values( $snowlight_nav_thumb_ids ), false, true );
		}
		?>
		<nav class="post-nav" aria-labelledby="post-nav-heading">
			<h2 class="post-nav__heading" id="post-nav-heading"><?php echo esc_html__( '继续阅读', 'snowlight' ); ?></h2>
			<div class="post-nav__grid<?php echo 1 === count( $snowlight_nav_links ) ? ' post-nav__grid--single' : ''; ?>">
				<?php foreach ( $snowlight_nav_links as $snowlight_nav_item ) : ?>
					<?php
					$snowlight_nav_post  = $snowlight_nav_item['post'];
					$snowlight_nav_title = get_the_title( $snowlight_nav_post );
					if ( '' === $snowlight_nav_title ) {
						$snowlight_nav_title = __( '无标题文章', 'snowlight' );
					}

					$snowlight_nav_thumb_url    = '';
					$snowlight_nav_thumb_width  = 0;
					$snowlight_nav_thumb_height = 0;

					$snowlight_nav_thumb_id = (int) $snowlight_nav_item['thumb_id'];
					if ( $snowlight_nav_thumb_id > 0 ) {
						$snowlight_nav_thumb_src = wp_get_attachment_image_src( $snowlight_nav_thumb_id, 'medium' );
						if (
							is_array( $snowlight_nav_thumb_src )
							&& ! empty( $snowlight_nav_thumb_src[0] )
							&& ! empty( $snowlight_nav_thumb_src[1] )
							&& ! empty( $snowlight_nav_thumb_src[2] )
							&& absint( $snowlight_nav_thumb_src[1] ) <= 480
							&& absint( $snowlight_nav_thumb_src[2] ) <= 480
						) {
							$snowlight_nav_thumb_valid = snowlight_wallpaper_validate_local_url( $snowlight_nav_thumb_src[0] );
							if ( is_string( $snowlight_nav_thumb_valid ) && '' !== $snowlight_nav_thumb_valid ) {
								$snowlight_nav_thumb_url = $snowlight_nav_thumb_valid;
							}

							if ( '' !== $snowlight_nav_thumb_url ) {
								$snowlight_nav_thumb_width  = absint( $snowlight_nav_thumb_src[1] );
								$snowlight_nav_thumb_height = absint( $snowlight_nav_thumb_src[2] );
							}
						}
					}

					$snowlight_nav_link_class = $snowlight_nav_item['class'];
					if ( '' !== $snowlight_nav_thumb_url ) {
						$snowlight_nav_link_class .= ' post-nav__item--has-media';
					}
					?>
					<a class="<?php echo esc_attr( $snowlight_nav_link_class ); ?>" href="<?php echo esc_url( get_permalink( $snowlight_nav_post ) ); ?>" rel="<?php echo esc_attr( $snowlight_nav_item['rel'] ); ?>">
						<?php if ( '' !== $snowlight_nav_thumb_url ) : ?>
							<span class="post-nav__media" aria-hidden="true">
								<img
									class="post-nav__thumb"
									src="<?php echo esc_url( $snowlight_nav_thumb_url ); ?>"
									alt=""
									width="<?php echo esc_attr( (string) $snowlight_nav_thumb_width ); ?>"
									height="<?php echo esc_attr( (string) $snowlight_nav_thumb_height ); ?>"
									loading="lazy"
									decoding="async"
								/>
							</span>
						<?php endif; ?>
						<span class="post-nav__label">
							<?php if ( 'prev' === $snowlight_nav_item['rel'] ) : ?>
								<svg class="post-nav__arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="<?php echo esc_attr( $snowlight_nav_item['arrow'] ); ?>"/></svg>
							<?php endif; ?>
							<span><?php echo esc_html( $snowlight_nav_item['label'] ); ?></span>
							<?php if ( 'next' === $snowlight_nav_item['rel'] ) : ?>
								<svg class="post-nav__arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="<?php echo esc_attr( $snowlight_nav_item['arrow'] ); ?>"/></svg>
							<?php endif; ?>
						</span>
						<span class="post-nav__title"><?php echo esc_html( $snowlight_nav_title ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</nav>
	<?php endif; ?>

	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;

get_footer();
