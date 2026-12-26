<?php
/**
 * The main template file for Snowlight.
 *
 * @package Snowlight
 */

get_header();

$snowlight_listing_title       = '';
$snowlight_listing_description = '';
$snowlight_archive_eyebrow     = '';
$snowlight_archive_count       = '';
$snowlight_is_archive          = is_archive() && ! is_search();

$snowlight_compact_heading = is_home() && is_front_page() && ! is_paged();
$snowlight_featured_post_id = 0;
$snowlight_has_hero_image   = false;
if ( $snowlight_compact_heading ) {
	$snowlight_hero_data = snowlight_rendered_hero_data( 'consume' );
	if ( ! is_array( $snowlight_hero_data ) ) {
		$snowlight_hero_data = snowlight_get_hero_data();
	}
	$snowlight_has_hero_image = ! empty( $snowlight_hero_data['image_id'] ) || ! empty( $snowlight_hero_data['media'] );
	if ( $snowlight_has_hero_image && empty( $snowlight_hero_data['is_custom'] ) && ! empty( $snowlight_hero_data['post_id'] ) ) {
		$snowlight_featured_post_id = absint( $snowlight_hero_data['post_id'] );
	}
}

$snowlight_has_query_posts = have_posts();
$snowlight_has_list_posts  = $snowlight_has_query_posts;
if ( $snowlight_has_query_posts && $snowlight_featured_post_id > 0 && isset( $wp_query ) && $wp_query instanceof WP_Query && ! empty( $wp_query->posts ) ) {
	$snowlight_has_list_posts = false;
	$snowlight_skipped_check  = false;
	foreach ( $wp_query->posts as $snowlight_candidate_post ) {
		if ( ! $snowlight_skipped_check && $snowlight_candidate_post instanceof WP_Post && absint( $snowlight_candidate_post->ID ) === $snowlight_featured_post_id ) {
			$snowlight_skipped_check = true;
			continue;
		}
		$snowlight_has_list_posts = true;
		break;
	}
}

if ( $snowlight_compact_heading ) {
	$snowlight_listing_title = esc_html__( '文章', 'snowlight' );
} elseif ( is_search() ) {
	$snowlight_search_query = trim( (string) get_search_query( false ) );
	$snowlight_found_posts = ( isset( $wp_query ) && $wp_query instanceof WP_Query ) ? absint( $wp_query->found_posts ) : 0;
	$snowlight_listing_title = '' === $snowlight_search_query
		? esc_html__( '搜索站内文章', 'snowlight' )
		: sprintf( esc_html__( '搜索结果：%s', 'snowlight' ), esc_html( $snowlight_search_query ) );
	$snowlight_listing_description = sprintf(
		esc_html__( '共找到 %s 篇内容。', 'snowlight' ),
		esc_html( number_format_i18n( $snowlight_found_posts ) )
	);
	$snowlight_search_author = is_author() ? get_queried_object() : null;
	if ( $snowlight_search_author instanceof WP_User && (
		(string) $snowlight_search_author->ID === (string) get_query_var( 'author', '' )
		|| ( '' === (string) get_query_var( 'author', '' ) && $snowlight_search_author->user_nicename === (string) get_query_var( 'author_name', '' ) )
	) ) {
		$snowlight_listing_description .= ' <span class="listing-search-scope">' .
			sprintf( esc_html__( '作者：%s', 'snowlight' ), esc_html( $snowlight_search_author->display_name ) ) .
			' · <a href="' . esc_url( add_query_arg( 's', rawurlencode( $snowlight_search_query ), home_url( '/' ) ) ) . '">' .
			esc_html__( '搜索站内文章', 'snowlight' ) . '</a></span>';
	}
} elseif ( is_home() && is_front_page() ) {
	$snowlight_listing_title = esc_html__( '最新手记', 'snowlight' );
	$snowlight_listing_description = esc_html( get_bloginfo( 'description' ) );
} elseif ( $snowlight_is_archive ) {
	$snowlight_archive_heading = snowlight_get_archive_heading();
	$snowlight_archive_eyebrow = $snowlight_archive_heading['eyebrow'];
	$snowlight_listing_title   = esc_html( $snowlight_archive_heading['title'] );
	$snowlight_found_posts = ( isset( $wp_query ) && $wp_query instanceof WP_Query ) ? absint( $wp_query->found_posts ) : 0;
	$snowlight_archive_count = sprintf(
		/* translators: %s: number of matching posts. */
		__( '%s 篇', 'snowlight' ),
		number_format_i18n( $snowlight_found_posts )
	);
	$snowlight_listing_description = wp_kses_post( get_the_archive_description() );
	$snowlight_desc_plain          = trim( preg_replace( '/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', ' ', html_entity_decode( wp_strip_all_tags( $snowlight_listing_description ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ?? '' );
	$snowlight_title_plain         = trim( preg_replace( '/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', ' ', html_entity_decode( wp_strip_all_tags( $snowlight_listing_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ?? '' );
	if ( '' === $snowlight_desc_plain || 0 === strcasecmp( $snowlight_desc_plain, $snowlight_title_plain ) ) {
		$snowlight_listing_description = '';
	}
} elseif ( is_home() && ! is_front_page() ) {
	$snowlight_page_title          = single_post_title( '', false );
	$snowlight_listing_title       = '' !== trim( (string) $snowlight_page_title ) ? esc_html( $snowlight_page_title ) : esc_html( get_bloginfo( 'name' ) );
	$snowlight_listing_description = esc_html( get_bloginfo( 'description', 'display' ) );
} else {
	$snowlight_listing_title       = esc_html( get_bloginfo( 'name' ) );
	$snowlight_listing_description = esc_html( get_bloginfo( 'description', 'display' ) );
}
?>

<?php
if ( function_exists( 'snowlight_render_home_showcase' ) ) {
	snowlight_render_home_showcase( 'before_posts' );
}
?>

<?php if ( is_author() && isset( $args ) && is_array( $args ) && ! empty( $args['snowlight_author_profile'] ) && get_queried_object() instanceof WP_User && absint( get_queried_object_id() ) > 0 ) : ?>
	<?php require get_theme_file_path( 'inc/author-profile.php' ); ?>
<?php elseif ( $snowlight_has_list_posts || 0 === $snowlight_featured_post_id ) : ?>
	<header class="listing-header<?php echo $snowlight_is_archive ? ' listing-header--archive' : ''; ?>">
		<?php if ( $snowlight_is_archive ) : ?>
			<div class="listing-header__meta">
				<?php if ( '' !== $snowlight_archive_eyebrow ) : ?>
					<span class="listing-eyebrow"><?php echo esc_html( $snowlight_archive_eyebrow ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $snowlight_archive_count ) : ?>
					<span class="listing-count"><?php echo esc_html( $snowlight_archive_count ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<h1 id="sl-posts" class="listing-title">
			<?php if ( $snowlight_compact_heading ) : ?>
				<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false" fill="none">
					<path d="M3.5 1.5h11v15L9 12l-5.5 4.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
				</svg>
			<?php endif; ?>
			<?php echo $snowlight_listing_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</h1>
		<?php if ( '' !== trim( $snowlight_listing_description ) ) : ?>
			<div class="listing-description"><?php echo $snowlight_listing_description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<?php if ( is_search() ) : ?>
			<div class="listing-search">
				<?php get_search_form( array( 'aria_label' => __( '搜索站内文章', 'snowlight' ) ) ); ?>
			</div>
		<?php endif; ?>
	</header>
<?php endif; ?>

<?php if ( $snowlight_has_query_posts ) : ?>
	<?php if ( $snowlight_has_list_posts ) : ?>
		<?php
		$snowlight_reader_counts = snowlight_reader_counts( wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' ) );

		require get_template_directory() . '/inc/author-avatar.php';
		?>
		<div class="post-grid">
		<?php
		$snowlight_card_index       = 0;
		$snowlight_skipped_featured = false;
		$snowlight_has_list_image = false;
		$snowlight_compact_lead = 'post' === snowlight_compact_image_priority();
		while ( have_posts() ) :
			the_post();
			if ( ! $snowlight_skipped_featured && $snowlight_featured_post_id > 0 && absint( get_the_ID() ) === $snowlight_featured_post_id ) {
				$snowlight_skipped_featured = true;
				continue;
			}
			$snowlight_is_lead = ( 0 === $snowlight_card_index );
			++$snowlight_card_index;
			$snowlight_has_thumb = has_post_thumbnail() && ! post_password_required();
			// A text-only first card can leave the second card's image as the first visible LCP candidate.
			$snowlight_priority_image = ( $snowlight_compact_lead && $snowlight_is_lead )
				|| ( ! $snowlight_has_hero_image && ( $snowlight_is_lead || ( ! $snowlight_has_list_image && 2 === $snowlight_card_index ) ) );
			if ( $snowlight_has_thumb ) {
				$snowlight_has_list_image = true;
			}
			$snowlight_card_cats = get_the_category();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( $snowlight_has_thumb ? 'post-card post-card--with-media' : 'post-card post-card--no-media' ); ?>>
				<?php if ( $snowlight_has_thumb ) : ?>
					<div class="post-card__media" aria-hidden="true">
						<?php
						the_post_thumbnail(
							( $snowlight_is_lead || $snowlight_priority_image ) ? 'medium_large' : 'medium',
							array(
								'class'         => 'post-card__image',
								'alt'           => '',
								'sizes'         => '(min-width: 868px) 820px, (min-width: 768px) calc(100vw - 3rem), calc(100vw - 31px)',
								'loading'       => $snowlight_priority_image ? 'eager' : 'lazy',
								'fetchpriority' => $snowlight_priority_image ? 'high' : 'low',
								'decoding'      => 'async',
							)
						);
						?>
					</div>
				<?php endif; ?>
				<div class="post-card__body">
					<div class="post-card__meta">
						<?php
						$snowlight_author_id         = (int) get_the_author_meta( 'ID' );
						$snowlight_author_name       = trim( (string) get_the_author() );
						$snowlight_author_url        = $snowlight_author_id ? get_author_posts_url( $snowlight_author_id ) : '';
						$snowlight_author_avatar_url = ( '' !== $snowlight_author_name ) ? $snowlight_get_author_avatar_url( $snowlight_author_id ) : '';
						$snowlight_is_protected      = post_password_required();
						$snowlight_comment_num       = (int) get_comments_number();
						$snowlight_show_cmts         = ! $snowlight_is_protected && ( comments_open() || $snowlight_comment_num > 0 );
						$snowlight_comment_text      = number_format_i18n( $snowlight_comment_num );
						$snowlight_comment_url       = $snowlight_show_cmts ? get_comments_link() : '';
						$snowlight_reader_meta = $snowlight_is_protected ? null : snowlight_reader_meta( (int) get_the_ID(), $snowlight_reader_counts );
						?>
						<time class="post-card__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><svg class="post-card__date-icon" viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true" focusable="false"><circle cx="8" cy="8" r="6"/><path d="M8 4.5V8l2 1.5" stroke-linecap="round"/></svg><span class="post-card__date-text"><?php echo esc_html( get_the_date() ); ?></span><span class="post-card__date-compact"><?php echo esc_html( get_the_date( "Y-m-d" ) ); ?></span></time>
						<div class="post-card__meta-group">
							<?php if ( '' !== $snowlight_author_name ) : ?>
								<?php if ( $snowlight_author_url ) : ?>
									<a class="post-card__author" href="<?php echo esc_url( $snowlight_author_url ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '作者：%s', 'snowlight' ), $snowlight_author_name ) ); ?>">
										<?php if ( '' !== $snowlight_author_avatar_url ) : ?>
											<img class="post-card__author-avatar" src="<?php echo esc_url( $snowlight_author_avatar_url ); ?>" width="14" height="14" alt="" loading="lazy" decoding="async"  referrerpolicy="no-referrer"/>
										<?php else : ?>
											<svg class="post-card__meta-icon" viewBox="0 0 16 16" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 8a3.25 3.25 0 1 0 0-6.5A3.25 3.25 0 0 0 8 8Zm0 1.5c-3.04 0-5.5 1.72-5.5 3.85 0 .36.29.65.65.65h9.7c.36 0 .65-.29.65-.65 0-2.13-2.46-3.85-5.5-3.85Z"/></svg>
										<?php endif; ?>
										<span class="post-card__author-name"><?php echo esc_html( $snowlight_author_name ); ?></span>
									</a>
								<?php else : ?>
									<span class="post-card__author">
										<?php if ( '' !== $snowlight_author_avatar_url ) : ?>
											<img class="post-card__author-avatar" src="<?php echo esc_url( $snowlight_author_avatar_url ); ?>" width="14" height="14" alt="" loading="lazy" decoding="async"  referrerpolicy="no-referrer"/>
										<?php else : ?>
											<svg class="post-card__meta-icon" viewBox="0 0 16 16" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 8a3.25 3.25 0 1 0 0-6.5A3.25 3.25 0 0 0 8 8Zm0 1.5c-3.04 0-5.5 1.72-5.5 3.85 0 .36.29.65.65.65h9.7c.36 0 .65-.29.65-.65 0-2.13-2.46-3.85-5.5-3.85Z"/></svg>
										<?php endif; ?>
										<span class="screen-reader-text"><?php echo esc_html( sprintf( __( '作者：%s', 'snowlight' ), $snowlight_author_name ) ); ?></span>
										<span class="post-card__author-name" aria-hidden="true"><?php echo esc_html( $snowlight_author_name ); ?></span>
									</span>
								<?php endif; ?>
							<?php endif; ?>
							<?php if ( $snowlight_show_cmts && $snowlight_comment_url ) : ?>
								<a class="post-card__comments" href="<?php echo esc_url( $snowlight_comment_url ); ?>" aria-label="<?php $snowlight_cmt_label = sprintf( /* translators: %s: comment count */ _n( '%s 条评论', '%s 条评论', $snowlight_comment_num, 'snowlight' ), $snowlight_comment_text ); $snowlight_cmt_title = trim( wp_strip_all_tags( get_the_title() ) ); echo esc_attr( '' !== $snowlight_cmt_title ? sprintf( /* translators: 1: post title, 2: comment count text */ __( '%1$s：%2$s', 'snowlight' ), $snowlight_cmt_title, $snowlight_cmt_label ) : $snowlight_cmt_label ); ?>">
									<svg class="post-card__meta-icon" viewBox="0 0 16 16" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M2.5 3.25C2.5 2.56 3.06 2 3.75 2h8.5c.69 0 1.25.56 1.25 1.25v6.5c0 .69-.56 1.25-1.25 1.25H7.2l-3.06 2.38A.5.5 0 0 1 3.33 13v-2h-.08c-.41 0-.75-.34-.75-.75v-7Z"/></svg>
									<span class="post-card__comment-count"><?php echo esc_html( $snowlight_comment_text ); ?></span>
								</a>
							<?php endif; ?>
							<?php snowlight_reader_render( $snowlight_reader_meta, 'post-card__views' ); ?>
							<?php if ( ! empty( $snowlight_card_cats ) ) : ?>
								<a class="post-card__category" href="<?php echo esc_url( get_category_link( $snowlight_card_cats[0]->term_id ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '分类：%s', 'snowlight' ), $snowlight_card_cats[0]->name ) ); ?>">
									<svg class="post-card__category-icon" viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true" focusable="false"><path d="M2 4h4l1.5 1.5H14v7H2z" stroke-linejoin="round"/></svg><span class="post-card__category-name"><?php echo esc_html( $snowlight_card_cats[0]->name ); ?></span>
								</a>
							<?php endif; ?>
						</div>
					</div>
					<h2 class="post-card__title">
						<a href="<?php echo esc_url( get_permalink() ); ?>"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					</h2>
					<?php
					snowlight_ai_listing_excerpt_marker( get_the_ID(), '' );
					// The card has space for a useful native CJK excerpt. Respect plugin lengths
					// other than the WordPress default and never rewrite manual or cached AI text.
					$snowlight_card_excerpt_length = static function( $length ) {
						return 55 === (int) $length && function_exists( 'wp_get_word_count_type' ) && 0 === strpos( wp_get_word_count_type(), 'characters' ) ? 105 : $length;
					};
					add_filter( 'excerpt_length', $snowlight_card_excerpt_length, 99 );
					try {
						$snowlight_card_excerpt = get_the_excerpt();
					} finally {
						remove_filter( 'excerpt_length', $snowlight_card_excerpt_length, 99 );
					}
					$snowlight_card_text = apply_filters( 'the_excerpt', $snowlight_card_excerpt );
					$snowlight_cached_summary = snowlight_ai_listing_excerpt_marker( get_the_ID() );
					// Check the actual filtered text as well, so an overriding plugin cannot be mislabeled.
					$snowlight_excerpt_is_ai = '' !== $snowlight_cached_summary && snowlight_ai_plain( $snowlight_card_text ) === $snowlight_cached_summary;
					?>
					<?php if ( '' !== trim( wp_strip_all_tags( $snowlight_card_text ) ) ) : ?>
						<div class="post-card__excerpt<?php echo $snowlight_excerpt_is_ai ? ' post-card__excerpt--ai' : ''; ?>">
							<span class="post-card__summary-label">
								<?php if ( $snowlight_excerpt_is_ai ) : ?>
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 2l2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2z"/></svg>
								<?php else : ?>
									<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M2.5 4h11M2.5 8h9M2.5 12h6.5"/></svg>
								<?php endif; ?>
								<span><?php echo esc_html( $snowlight_excerpt_is_ai ? __( 'AI 摘要', 'snowlight' ) : __( '摘要', 'snowlight' ) ); ?></span>
							</span>
							<div class="post-card__summary-text"><?php echo $snowlight_card_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Standard WordPress the_excerpt filter output. ?></div>
						</div>
					<?php endif; ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
	<?php endif; ?>

	<?php
	if ( function_exists( 'snowlight_is_home_load_more_enabled' ) && snowlight_is_home_load_more_enabled() ) :
		global $wp_query;

		$sl_lm_max_pages    = ( $wp_query instanceof WP_Query ) ? max( 1, (int) $wp_query->max_num_pages ) : 1;
		$sl_lm_current_page = max( 1, absint( get_query_var( 'paged' ) ) );

		if ( $sl_lm_max_pages > 1 ) :
			$sl_lm_next_url  = ( $sl_lm_current_page < $sl_lm_max_pages ) ? get_next_posts_page_link( $sl_lm_max_pages ) : '';
			$sl_lm_prev_url  = ( $sl_lm_current_page > 1 ) ? get_previous_posts_page_link() : '';
			$sl_lm_is_last   = empty( $sl_lm_next_url );
			$sl_lm_status_id = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'sl-load-more-status-' ) : 'sl-load-more-status';
			?>
	<nav
		class="sl-load-more-nav<?php echo $sl_lm_is_last ? ' is-complete' : ''; ?>"
		aria-label="<?php echo esc_attr__( '文章分页导航', 'snowlight' ); ?>"
		data-sl-load-more="1"
		data-sl-current-page="<?php echo esc_attr( (string) $sl_lm_current_page ); ?>"
		data-sl-max-pages="<?php echo esc_attr( (string) $sl_lm_max_pages ); ?>"
		data-sl-label-idle="<?php echo esc_attr__( '更早的文章', 'snowlight' ); ?>"
		data-sl-label-loading="<?php echo esc_attr__( '正在加载…', 'snowlight' ); ?>"
		data-sl-status-loading="<?php echo esc_attr__( '正在加载更早的文章…', 'snowlight' ); ?>"
		data-sl-status-loaded="<?php echo esc_attr__( '已加载 %d 篇更早的文章', 'snowlight' ); ?>"
		data-sl-status-end="<?php echo esc_attr__( '已经到底了，没有更多文章了', 'snowlight' ); ?>"
		data-sl-status-error="<?php echo esc_attr__( '加载失败，再次点击将直接打开下一页', 'snowlight' ); ?>"
		data-sl-status-empty="<?php echo esc_attr__( '当前页暂无新文章，可继续点击加载更早的文章', 'snowlight' ); ?>"
	>
			<?php if ( ! empty( $sl_lm_prev_url ) || ! empty( $sl_lm_next_url ) ) : ?>
		<div class="sl-load-more-actions" data-sl-load-more-actions>
				<?php if ( ! empty( $sl_lm_prev_url ) ) : ?>
			<a class="sl-load-more-prev" href="<?php echo esc_url( $sl_lm_prev_url ); ?>" rel="prev">
					<?php echo esc_html__( '上一页', 'snowlight' ); ?>
			</a>
				<?php endif; ?>
				<?php if ( ! empty( $sl_lm_next_url ) ) : ?>
			<a class="sl-load-more-btn" href="<?php echo esc_url( $sl_lm_next_url ); ?>" data-sl-load-more-trigger rel="next">
					<?php echo esc_html__( '更早的文章', 'snowlight' ); ?>
			</a>
				<?php endif; ?>
		</div>
			<?php endif; ?>
		<p
			id="<?php echo esc_attr( $sl_lm_status_id ); ?>"
			class="sl-load-more-status<?php echo $sl_lm_is_last ? ' is-end' : ' sl-load-more-status--sr'; ?>"
			data-sl-load-more-status
			role="status"
			aria-live="polite"
			aria-atomic="true"
		><?php echo $sl_lm_is_last ? esc_html__( '已经到底了，没有更多文章了', 'snowlight' ) : ''; ?></p>
	</nav>
			<?php
		endif;
	else :
		the_posts_pagination(
			array(
				'mid_size'  => 1,
				'prev_text' => esc_html__( '上一页', 'snowlight' ),
				'next_text' => esc_html__( '下一页', 'snowlight' ),
			)
		);
	endif;
	?>
<?php else : ?>
	<section class="listing-empty">
		<p class="listing-empty__text">
			<?php
			if ( is_search() ) {
				esc_html_e( '可以尝试更简短或不同的关键词，或返回首页浏览最新内容。', 'snowlight' );
			} else {
				esc_html_e( '这里暂时还没有发布内容，可以先返回首页或搜索站内文章。', 'snowlight' );
			}
			?>
		</p>
		<?php if ( ! is_search() ) : ?>
			<div class="listing-empty__search">
				<?php
				get_search_form(
					array(
						'aria_label' => __( '搜索站内文章', 'snowlight' ),
					)
				);
				?>
			</div>
		<?php endif; ?>
		<div class="listing-empty__actions">
			<a class="sl-home-link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( '返回首页', 'snowlight' ); ?></a>
		</div>
	</section>
<?php endif; ?>

<?php
if ( function_exists( 'snowlight_render_home_showcase' ) ) {
	snowlight_render_home_showcase( 'after_posts' );
}
?>

<?php
get_footer();
