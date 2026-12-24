<?php
/**
 * Shared read-only legacy archive and timeline page renderer.
 *
 * Mirrors page.php native rendering and appends a paginated public post
 * archive after public, unlocked Page content.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sl_layout = ( isset( $args['layout'] ) && 'timeline' === $args['layout'] ) ? 'timeline' : 'archive';

$sl_current_page = get_queried_object();
$sl_page_is_public = (
	$sl_current_page instanceof WP_Post
	&& is_page()
	&& ! is_404()
	&& ! is_preview()
	&& 'page' === $sl_current_page->post_type
	&& 'publish' === get_post_status( $sl_current_page )
	&& ( ! function_exists( 'is_post_publicly_viewable' ) || is_post_publicly_viewable( $sl_current_page ) )
	&& ! post_password_required( $sl_current_page )
	&& ! empty( $GLOBALS['wp_query']->posts )
);

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public pagination parameter.
$sl_has_archive_param = array_key_exists( 'sl_archive_page', $_GET );
$sl_archive_page      = 1;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public pagination parameter.
if ( $sl_has_archive_param && is_scalar( $_GET['sl_archive_page'] ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$sl_raw_page = trim( (string) wp_unslash( $_GET['sl_archive_page'] ) );
	if ( 1 === preg_match( '/^[1-9]\d{0,8}$/', $sl_raw_page ) ) {
		$sl_archive_page = (int) $sl_raw_page;
	}
}

$sl_available_years  = array();
$sl_has_more_years   = false;
$sl_selected_year    = 0;
$sl_archive_query    = null;
$sl_max_pages        = 0;
$sl_is_out_of_range  = false;
$sl_canonical_filter = null;

if ( $sl_page_is_public ) {
	global $wpdb;
	$sl_posts_table = ( isset( $wpdb->posts ) && is_string( $wpdb->posts ) ) ? $wpdb->posts : '';
	if ( '' !== $sl_posts_table ) {
		$sl_year_format  = 'snowlight-year-filter';
		$sl_raw_years    = array();
		$sl_where_filter = static function ( $where, $parsed_args ) use ( $sl_year_format, $sl_posts_table ) {
			if (
				is_string( $where )
				&& is_array( $parsed_args )
				&& isset( $parsed_args['format'], $parsed_args['type'], $parsed_args['post_type'] )
				&& $sl_year_format === $parsed_args['format']
				&& 'yearly' === $parsed_args['type']
				&& 'post' === $parsed_args['post_type']
			) {
				return $where . " AND {$sl_posts_table}.post_password = ''";
			}

			return $where;
		};
		$sl_link_filter  = static function ( $link_html, $url, $text, $format ) use ( $sl_year_format, &$sl_raw_years ) {
			if ( $sl_year_format === $format && is_scalar( $text ) ) {
				$year_text = trim( (string) $text );
				if ( 1 === preg_match( '/^[1-9]\d{3}$/', $year_text ) ) {
					$sl_raw_years[] = (int) $year_text;
				}
			}

			return $link_html;
		};

		add_filter( 'getarchives_where', $sl_where_filter, 10, 2 );
		add_filter( 'get_archives_link', $sl_link_filter, 10, 4 );
		try {
			wp_get_archives(
				array(
					'type'            => 'yearly',
					'post_type'       => 'post',
					'order'           => 'DESC',
					'limit'           => 101,
					'echo'            => false,
					'show_post_count' => false,
					'format'          => $sl_year_format,
				)
			);
		} finally {
			remove_filter( 'getarchives_where', $sl_where_filter, 10 );
			remove_filter( 'get_archives_link', $sl_link_filter, 10 );
		}

		$sl_available_years = array_values( array_unique( $sl_raw_years, SORT_NUMERIC ) );
		rsort( $sl_available_years, SORT_NUMERIC );
		$sl_has_more_years = count( $sl_available_years ) > 100;
		if ( $sl_has_more_years ) {
			$sl_available_years = array_slice( $sl_available_years, 0, 100 );
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public year filter parameter.
	$sl_has_year_param = array_key_exists( 'sl_archive_year', $_GET );
	if ( $sl_has_year_param ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public year filter parameter.
		if ( is_scalar( $_GET['sl_archive_year'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$sl_raw_year = trim( (string) wp_unslash( $_GET['sl_archive_year'] ) );
			if ( 1 === preg_match( '/^[1-9]\d{3}$/', $sl_raw_year ) ) {
				$sl_candidate_year = (int) $sl_raw_year;
				if ( in_array( $sl_candidate_year, $sl_available_years, true ) ) {
					$sl_selected_year = $sl_candidate_year;
				}
			}
		}

		if ( 0 === $sl_selected_year ) {
			$sl_archive_page = 1;
		}
	}
}

if ( $sl_page_is_public && $sl_archive_page > 1 ) {
	$sl_publish_count   = wp_count_posts( 'post' );
	$sl_upper_bound     = max( 1, (int) ceil( (int) ( $sl_publish_count->publish ?? 0 ) / 24 ) );
	$sl_is_out_of_range = $sl_archive_page > $sl_upper_bound;
}

if ( $sl_page_is_public && ! $sl_is_out_of_range ) {
	$sl_permalink_structure = (string) get_option( 'permalink_structure' );
	$sl_query_args          = array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'has_password'           => false,
		'posts_per_page'         => 24,
		'paged'                  => $sl_archive_page,
		'orderby'                => array(
			'date' => 'DESC',
			'ID'   => 'DESC',
		),
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => false,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => ( false !== strpos( $sl_permalink_structure, '%category%' ) ),
		'lazy_load_term_meta'    => false,
	);
	if ( $sl_selected_year > 0 ) {
		$sl_query_args['year'] = $sl_selected_year;
	}
	$sl_archive_query = new WP_Query( $sl_query_args );

	$sl_max_pages       = max( 0, (int) $sl_archive_query->max_num_pages );
	$sl_is_out_of_range = ( $sl_archive_page > 1 && $sl_archive_page > $sl_max_pages );
}

if ( $sl_page_is_public ) {
	$sl_canonical_args = array();
	if ( $sl_selected_year > 0 ) {
		$sl_canonical_args['sl_archive_year'] = $sl_selected_year;
	}
	if ( $sl_archive_page > 1 && ! $sl_is_out_of_range ) {
		$sl_canonical_args['sl_archive_page'] = $sl_archive_page;
	}

	if ( ! empty( $sl_canonical_args ) ) {
		$sl_page_id          = (int) $sl_current_page->ID;
		$sl_canonical_filter = static function ( $canonical_url, $post ) use ( $sl_page_id, $sl_canonical_args ) {
			if (
				$post instanceof WP_Post
				&& (int) $post->ID === $sl_page_id
				&& (int) get_queried_object_id() === $sl_page_id
				&& is_string( $canonical_url )
				&& '' !== $canonical_url
			) {
				return add_query_arg( $sl_canonical_args, $canonical_url );
			}

			return $canonical_url;
		};
		add_filter( 'get_canonical_url', $sl_canonical_filter, 10, 2 );
	}
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'entry' ); ?>>
		<header class="entry-header">
			<h1 class="entry-title"><?php echo snowlight_get_post_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
		</header>

		<?php if ( has_post_thumbnail() && ! post_password_required() ) : ?>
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

		<div class="entry-content">
			<?php
			the_content();

			wp_link_pages(
				array(
					'before' => '<nav class="page-links" aria-label="' . esc_attr__( '页面分页', 'snowlight' ) . '"><span>' . esc_html__( '页码：', 'snowlight' ) . '</span>',
					'after'  => '</nav>',
				)
			);
			?>
		</div>

		<?php
		if (
			$sl_page_is_public
			&& ( $sl_archive_query instanceof WP_Query || $sl_is_out_of_range )
			&& (int) get_the_ID() === (int) $sl_current_page->ID
			&& 'publish' === get_post_status()
			&& ! post_password_required()
		) :
			$sl_base_url = get_permalink( $sl_current_page );
			if ( ! is_string( $sl_base_url ) || '' === $sl_base_url ) {
				$sl_base_url = home_url( '/' );
			}

			$sl_body_page = absint( get_query_var( 'page', 0 ) );
			if ( $sl_body_page >= 2 && isset( $GLOBALS['numpages'] ) && $sl_body_page <= (int) $GLOBALS['numpages'] ) {
				if ( ! get_option( 'permalink_structure' ) ) {
					$sl_base_url = add_query_arg( 'page', $sl_body_page, $sl_base_url );
				} else {
					$sl_base_url = trailingslashit( $sl_base_url ) . user_trailingslashit( $sl_body_page, 'single_paged' );
				}
			}

			$sl_all_years_url    = remove_query_arg( array( 'sl_archive_page', 'sl_archive_year' ), $sl_base_url );
			$sl_form_action      = $sl_all_years_url;
			$sl_form_hidden_args = array();
			$sl_base_query       = wp_parse_url( $sl_all_years_url, PHP_URL_QUERY );
			if ( is_string( $sl_base_query ) && '' !== $sl_base_query ) {
				$sl_parsed_query = array();
				parse_str( $sl_base_query, $sl_parsed_query );
				foreach ( array( 'page_id', 'page' ) as $sl_known_key ) {
					if ( isset( $sl_parsed_query[ $sl_known_key ] ) && is_scalar( $sl_parsed_query[ $sl_known_key ] ) ) {
						$sl_known_val = trim( (string) $sl_parsed_query[ $sl_known_key ] );
						if ( 1 === preg_match( '/^[1-9]\d{0,8}$/', $sl_known_val ) ) {
							$sl_form_hidden_args[ $sl_known_key ] = $sl_known_val;
						}
					}
				}
				if ( ! empty( $sl_parsed_query ) ) {
					$sl_form_action = remove_query_arg( array_keys( $sl_parsed_query ), $sl_all_years_url );
				}
			}

			$sl_build_archive_url = static function ( int $page_num ) use ( $sl_all_years_url, $sl_selected_year ): string {
				$query_args = array();
				if ( $sl_selected_year > 0 ) {
					$query_args['sl_archive_year'] = $sl_selected_year;
				}
				if ( $page_num > 1 ) {
					$query_args['sl_archive_page'] = $page_num;
				}
				if ( empty( $query_args ) ) {
					return $sl_all_years_url;
				}

				return add_query_arg( $query_args, $sl_all_years_url );
			};

			$sl_ym_format   = _x( 'Y年n月', 'archive year-month heading format', 'snowlight' );
			$sl_day_format  = _x( 'm-d', 'archive item date format', 'snowlight' );
			$sl_allowed_tag = array(
				'code'   => array(),
				'em'     => array(),
				'strong' => array(),
				'sub'    => array(),
				'sup'    => array(),
			);

			$sl_groups = array();
			if ( ! $sl_is_out_of_range && ! empty( $sl_archive_query->posts ) ) {
				// get_permalink() resolves each author for native %author% structures.
				// This archive intentionally does not call the_post(), so prime the same
				// native runtime cache only for the public items about to be rendered.
				if ( false !== strpos( $sl_permalink_structure, '%author%' ) && function_exists( 'update_post_author_caches' ) ) {
					$sl_author_cache_posts = array_filter(
						$sl_archive_query->posts,
						static function ( $sl_post ) {
							return $sl_post instanceof WP_Post && 'post' === $sl_post->post_type && 'publish' === $sl_post->post_status && '' === (string) $sl_post->post_password && (int) $sl_post->post_author > 0;
						}
					);
					if ( count( $sl_author_cache_posts ) > 1 ) {
						update_post_author_caches( $sl_author_cache_posts );
					}
				}
				foreach ( $sl_archive_query->posts as $sl_item ) {
					if (
						! ( $sl_item instanceof WP_Post )
						|| 'post' !== $sl_item->post_type
						|| 'publish' !== $sl_item->post_status
						|| '' !== (string) $sl_item->post_password
					) {
						continue;
					}

					$sl_item_url = get_permalink( $sl_item );
					if ( ! is_string( $sl_item_url ) || '' === $sl_item_url ) {
						continue;
					}

					$sl_dt       = get_post_datetime( $sl_item );
					$sl_ym_key   = $sl_dt ? $sl_dt->format( 'Y-m' ) : (string) mysql2date( 'Y-m', $sl_item->post_date, false );
					$sl_iso_date = $sl_dt ? $sl_dt->format( DATE_W3C ) : (string) mysql2date( 'Y-m-d', $sl_item->post_date, false );
					$sl_ym_label = (string) get_the_date( $sl_ym_format, $sl_item );
					$sl_day_text = (string) get_the_date( $sl_day_format, $sl_item );

					$sl_raw_title = (string) get_the_title( $sl_item );
					if ( '' === trim( wp_strip_all_tags( $sl_raw_title ) ) ) {
						$sl_safe_title = esc_html__( '（无标题）', 'snowlight' );
					} else {
						$sl_safe_title = wp_kses( $sl_raw_title, $sl_allowed_tag );
					}

					if ( ! isset( $sl_groups[ $sl_ym_key ] ) ) {
						$sl_groups[ $sl_ym_key ] = array(
							'id'    => sanitize_html_class( 'sl-archive-ym-' . $sl_ym_key ),
							'label' => $sl_ym_label,
							'items' => array(),
						);
					}

					$sl_groups[ $sl_ym_key ]['items'][] = array(
						'url'      => $sl_item_url,
						'iso_date' => $sl_iso_date,
						'day_text' => $sl_day_text,
						'title'    => $sl_safe_title,
					);
				}
			}

			$sl_section_label = ( 'timeline' === $sl_layout )
				? __( '时间轴归档', 'snowlight' )
				: __( '文章归档', 'snowlight' );
			?>
			<section class="sl-legacy-archive sl-legacy-archive--<?php echo esc_attr( $sl_layout ); ?>" aria-label="<?php echo esc_attr( $sl_section_label ); ?>">
				<?php if ( ! empty( $sl_available_years ) ) : ?>
					<?php
					$sl_year_select_id = 'sl-archive-year-' . (int) $sl_current_page->ID;
					$sl_year_note_id   = $sl_year_select_id . '-note';
					?>
					<form class="sl-legacy-archive__filter" method="get" action="<?php echo esc_url( $sl_form_action ); ?>">
						<?php foreach ( $sl_form_hidden_args as $sl_hidden_name => $sl_hidden_value ) : ?>
							<input type="hidden" name="<?php echo esc_attr( $sl_hidden_name ); ?>" value="<?php echo esc_attr( $sl_hidden_value ); ?>" />
						<?php endforeach; ?>
						<div class="sl-legacy-archive__filter-controls">
							<label class="sl-legacy-archive__filter-label" for="<?php echo esc_attr( $sl_year_select_id ); ?>">
								<?php echo esc_html__( '年份筛选', 'snowlight' ); ?>
							</label>
							<select
								class="sl-legacy-archive__filter-select"
								id="<?php echo esc_attr( $sl_year_select_id ); ?>"
								name="sl_archive_year"
								<?php if ( $sl_has_more_years ) : ?>
									aria-describedby="<?php echo esc_attr( $sl_year_note_id ); ?>"
								<?php endif; ?>
							>
								<option value=""<?php selected( 0, $sl_selected_year ); ?>>
									<?php echo esc_html__( '全部年份', 'snowlight' ); ?>
								</option>
								<?php foreach ( $sl_available_years as $sl_year_option ) : ?>
									<option value="<?php echo esc_attr( (string) $sl_year_option ); ?>"<?php selected( $sl_year_option, $sl_selected_year ); ?>>
										<?php echo esc_html( (string) $sl_year_option ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<button class="sl-legacy-archive__filter-submit" type="submit">
								<?php echo esc_html__( '筛选', 'snowlight' ); ?>
							</button>
							<?php if ( $sl_selected_year > 0 ) : ?>
								<a class="sl-legacy-archive__filter-reset" href="<?php echo esc_url( $sl_all_years_url ); ?>">
									<?php echo esc_html__( '全部年份', 'snowlight' ); ?>
								</a>
							<?php endif; ?>
						</div>
						<?php if ( $sl_has_more_years ) : ?>
							<p class="sl-legacy-archive__filter-note" id="<?php echo esc_attr( $sl_year_note_id ); ?>">
								<?php echo esc_html__( '更早年份可在“全部年份”中查看。', 'snowlight' ); ?>
							</p>
						<?php endif; ?>
					</form>
				<?php endif; ?>
				<?php if ( ! empty( $sl_groups ) ) : ?>
					<?php foreach ( $sl_groups as $sl_group ) : ?>
						<section class="sl-legacy-archive__group" aria-labelledby="<?php echo esc_attr( $sl_group['id'] ); ?>">
							<h2 class="sl-legacy-archive__month" id="<?php echo esc_attr( $sl_group['id'] ); ?>">
								<?php echo esc_html( $sl_group['label'] ); ?>
							</h2>
							<ul class="sl-legacy-archive__list">
								<?php foreach ( $sl_group['items'] as $sl_entry ) : ?>
									<li class="sl-legacy-archive__item">
										<a class="sl-legacy-archive__link" href="<?php echo esc_url( $sl_entry['url'] ); ?>">
											<time class="sl-legacy-archive__date" datetime="<?php echo esc_attr( $sl_entry['iso_date'] ); ?>">
												<?php echo esc_html( $sl_entry['day_text'] ); ?>
											</time>
											<span class="sl-legacy-archive__title"><?php echo $sl_entry['title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via wp_kses/esc_html above. ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endforeach; ?>

					<?php if ( $sl_max_pages > 1 ) : ?>
						<?php
						$sl_page_items = array();
						$sl_prev_num   = 0;
						$sl_visible_pages = array_unique( array( 1, max( 1, $sl_archive_page - 1 ), $sl_archive_page, min( $sl_max_pages, $sl_archive_page + 1 ), $sl_max_pages ) );
						sort( $sl_visible_pages, SORT_NUMERIC );
						foreach ( $sl_visible_pages as $sl_i ) {
							if ( $sl_prev_num > 0 ) {
								if ( 2 === ( $sl_i - $sl_prev_num ) ) {
									$sl_page_items[] = $sl_prev_num + 1;
								} elseif ( ( $sl_i - $sl_prev_num ) > 2 ) {
									$sl_page_items[] = null;
								}
							}
							$sl_page_items[] = $sl_i;
							$sl_prev_num     = $sl_i;
						}
						?>
						<nav class="sl-legacy-archive__pagination" aria-label="<?php echo esc_attr__( '归档分页', 'snowlight' ); ?>">
							<?php if ( $sl_archive_page > 1 ) : ?>
								<a class="sl-legacy-archive__page-link sl-legacy-archive__page-link--prev" href="<?php echo esc_url( $sl_build_archive_url( $sl_archive_page - 1 ) ); ?>" rel="prev">
									<?php echo esc_html__( '上一页', 'snowlight' ); ?>
								</a>
							<?php endif; ?>

							<?php foreach ( $sl_page_items as $sl_page_num ) : ?>
								<?php if ( null === $sl_page_num ) : ?>
									<span class="sl-legacy-archive__page-dots" aria-hidden="true">&hellip;</span>
								<?php elseif ( $sl_page_num === $sl_archive_page ) : ?>
									<span class="sl-legacy-archive__page-link is-current" aria-current="page">
										<?php echo esc_html( number_format_i18n( $sl_page_num ) ); ?>
									</span>
								<?php else : ?>
									<a class="sl-legacy-archive__page-link" href="<?php echo esc_url( $sl_build_archive_url( $sl_page_num ) ); ?>">
										<?php echo esc_html( number_format_i18n( $sl_page_num ) ); ?>
									</a>
								<?php endif; ?>
							<?php endforeach; ?>

							<?php if ( $sl_archive_page < $sl_max_pages ) : ?>
								<a class="sl-legacy-archive__page-link sl-legacy-archive__page-link--next" href="<?php echo esc_url( $sl_build_archive_url( $sl_archive_page + 1 ) ); ?>" rel="next">
									<?php echo esc_html__( '下一页', 'snowlight' ); ?>
								</a>
							<?php endif; ?>
						</nav>
					<?php endif; ?>
				<?php else : ?>
					<div class="sl-legacy-archive__empty">
						<p class="sl-legacy-archive__empty-text">
							<?php
							echo esc_html(
								$sl_is_out_of_range
									? __( '当前归档页超出范围，暂无可显示的文章。', 'snowlight' )
									: __( '暂无可显示的公开文章。', 'snowlight' )
							);
							?>
						</p>
						<?php if ( $sl_is_out_of_range || $sl_has_archive_param ) : ?>
							<a class="sl-legacy-archive__reset" href="<?php echo esc_url( $sl_build_archive_url( 1 ) ); ?>">
								<?php echo esc_html__( '返回第一页', 'snowlight' ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>
	</article>

	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
endwhile;

get_footer();

if ( null !== $sl_canonical_filter ) {
	remove_filter( 'get_canonical_url', $sl_canonical_filter, 10 );
}
