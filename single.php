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
				$snowlight_author_id   = (int) get_the_author_meta( 'ID' );
				$snowlight_author_name = trim( (string) get_the_author() );
				$snowlight_author_url  = ( $snowlight_author_id > 0 && '' !== $snowlight_author_name ) ? get_author_posts_url( $snowlight_author_id ) : '';

				$snowlight_author_avatar         = '';
				$snowlight_author_avatar_checked = false;
				if ( ! post_password_required() && $snowlight_author_id > 0 && '' !== $snowlight_author_name ) {
					$snowlight_author_avatar_checked = true;
					if ( (bool) get_option( 'show_avatars' ) ) {
						if ( ! isset( $snowlight_get_author_avatar_url ) || ! is_callable( $snowlight_get_author_avatar_url ) ) {
							require get_template_directory() . '/inc/author-avatar.php';
						}
						if ( isset( $snowlight_get_author_avatar_url ) && is_callable( $snowlight_get_author_avatar_url ) ) {
							$snowlight_author_avatar = trim( (string) $snowlight_get_author_avatar_url( $snowlight_author_id ) );
						}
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
		if ( $snowlight_categories || $snowlight_tags ) :
			?>
			<footer class="entry-footer">
				<?php if ( $snowlight_categories ) : ?>
					<p class="entry-terms">
						<?php
						printf(
							/* translators: %s: comma-separated category links. */
							esc_html__( '分类：%s', 'snowlight' ),
							wp_kses_post( $snowlight_categories )
						);
						?>
					</p>
				<?php endif; ?>
				<?php if ( $snowlight_tags ) : ?>
					<p class="entry-terms">
						<?php
						printf(
							/* translators: %s: comma-separated tag links. */
							esc_html__( '标签：%s', 'snowlight' ),
							wp_kses_post( $snowlight_tags )
						);
						?>
					</p>
				<?php endif; ?>
			</footer>
		<?php endif; ?>
		<?php
		if ( ! post_password_required() && ! empty( $snowlight_author_id ) && $snowlight_author_id > 0 ) :
			$snowlight_author_display_name = trim( (string) get_the_author_meta( 'display_name', $snowlight_author_id ) );
			$snowlight_author_bio          = trim( wp_strip_all_tags( (string) get_the_author_meta( 'description', $snowlight_author_id ), false ) );
			$snowlight_author_bio          = str_replace( array( "\r\n", "\r" ), "\n", $snowlight_author_bio );
			$snowlight_author_bio          = preg_replace( "/\n{3,}/", "\n\n", $snowlight_author_bio );
			if ( ! is_string( $snowlight_author_bio ) ) {
				$snowlight_author_bio = '';
			}

			if ( '' !== $snowlight_author_display_name && '' !== $snowlight_author_bio ) :
				$snowlight_author_panel_url = ! empty( $snowlight_author_url ) ? $snowlight_author_url : get_author_posts_url( $snowlight_author_id );
				if ( ! $snowlight_author_avatar_checked ) {
					$snowlight_author_avatar         = '';
					$snowlight_author_avatar_checked = true;
					if ( (bool) get_option( 'show_avatars' ) ) {
						if ( ! isset( $snowlight_get_author_avatar_url ) || ! is_callable( $snowlight_get_author_avatar_url ) ) {
							require get_template_directory() . '/inc/author-avatar.php';
						}
						if ( isset( $snowlight_get_author_avatar_url ) && is_callable( $snowlight_get_author_avatar_url ) ) {
							$snowlight_author_avatar = trim( (string) $snowlight_get_author_avatar_url( $snowlight_author_id ) );
						}
					}
				}
				?>
				<aside class="entry-author-panel" aria-label="<?php esc_attr_e( '作者简介', 'snowlight' ); ?>">
					<div class="entry-author-panel__header">
						<span class="entry-author-panel__avatar entry-author-panel__avatar--fallback" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<circle cx="12" cy="8" r="4"></circle>
									<path d="M4 20c1.8-3.4 4.8-5 8-5s6.2 1.6 8 5"></path>
								</svg>
                            <?php if ( '' !== $snowlight_author_avatar ) : ?>
                                <img class="entry-author-panel__photo" src="<?php echo esc_url( $snowlight_author_avatar ); ?>" alt="" width="36" height="36" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                            <?php endif; ?>
                        </span>

						<?php if ( '' !== $snowlight_author_panel_url ) : ?>
							<a
								class="entry-author-panel__name"
								href="<?php echo esc_url( $snowlight_author_panel_url ); ?>"
								rel="author"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: author display name. */ __( '查看作者 %s 的文章归档', 'snowlight' ), $snowlight_author_display_name ) ); ?>"
							><?php echo esc_html( $snowlight_author_display_name ); ?></a>
						<?php else : ?>
							<span class="entry-author-panel__name"><?php echo esc_html( $snowlight_author_display_name ); ?></span>
						<?php endif; ?>
					</div>
					<p class="entry-author-panel__bio"><?php echo esc_html( $snowlight_author_bio ); ?></p>
				</aside>
				<?php
			endif;
		endif;
		?>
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
			'arrow' => '←',
			'post'  => $snowlight_prev_post,
		);
	}
	if ( $snowlight_next_post instanceof WP_Post ) {
		$snowlight_nav_links[] = array(
			'class' => 'post-nav__item post-nav__item--next',
			'rel'   => 'next',
			'label' => __( '下一篇', 'snowlight' ),
			'arrow' => '→',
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
								<span class="post-nav__arrow" aria-hidden="true"><?php echo esc_html( $snowlight_nav_item['arrow'] ); ?></span>
							<?php endif; ?>
							<span><?php echo esc_html( $snowlight_nav_item['label'] ); ?></span>
							<?php if ( 'next' === $snowlight_nav_item['rel'] ) : ?>
								<span class="post-nav__arrow" aria-hidden="true"><?php echo esc_html( $snowlight_nav_item['arrow'] ); ?></span>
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
