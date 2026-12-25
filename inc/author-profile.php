<?php
/**
 * Native author profile archive header for Snowlight.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp_query;

$snowlight_author_profile_user = get_queried_object();
if ( ! $snowlight_author_profile_user instanceof WP_User ) {
	return;
}

$snowlight_author_profile_id = absint( $snowlight_author_profile_user->ID );
if ( $snowlight_author_profile_id <= 0 ) {
	return;
}

$snowlight_author_profile_name = isset( $snowlight_author_profile_user->display_name ) && is_string( $snowlight_author_profile_user->display_name )
	? trim( $snowlight_author_profile_user->display_name )
	: '';
if ( '' === $snowlight_author_profile_name ) {
	$snowlight_author_profile_name = __( '作者', 'snowlight' );
}

$snowlight_author_profile_bio_raw = isset( $snowlight_author_profile_user->description ) && is_string( $snowlight_author_profile_user->description )
	? $snowlight_author_profile_user->description
	: '';
$snowlight_author_profile_bio     = trim( wp_strip_all_tags( preg_replace( "~<br\s*/?>|</p>~i", "\n", str_replace( array( "\r\n", "\r" ), "\n", $snowlight_author_profile_bio_raw ) ) ?? '' ) );
if ( '' !== $snowlight_author_profile_bio ) {
	$snowlight_author_profile_bio_collapsed = preg_replace( "/\n{3,}/", "\n\n", $snowlight_author_profile_bio );
	if ( is_string( $snowlight_author_profile_bio_collapsed ) ) {
		$snowlight_author_profile_bio = $snowlight_author_profile_bio_collapsed;
	}
}

// Only public, author-entered profile fields; never expose login or email.
$snowlight_author_profile_site = '';
$snowlight_author_profile_host = '';
$snowlight_author_profile_site_raw = trim( (string) $snowlight_author_profile_user->user_url );
$snowlight_author_profile_site_parts = wp_parse_url( $snowlight_author_profile_site_raw );
if ( is_array( $snowlight_author_profile_site_parts )
	&& isset( $snowlight_author_profile_site_parts['scheme'], $snowlight_author_profile_site_parts['host'] )
	&& in_array( strtolower( $snowlight_author_profile_site_parts['scheme'] ), array( 'https', 'http' ), true )
	&& ! isset( $snowlight_author_profile_site_parts['user'] )
	&& ! isset( $snowlight_author_profile_site_parts['pass'] )
) {
	$snowlight_author_profile_site = esc_url_raw( $snowlight_author_profile_site_raw, array( 'https', 'http' ) );
	$snowlight_author_profile_host = (string) $snowlight_author_profile_site_parts['host'];
}
$snowlight_author_profile_show_avatar = (bool) get_option( 'show_avatars' );
$snowlight_author_profile_initial = function_exists( 'grapheme_substr' )
	? grapheme_substr( $snowlight_author_profile_name, 0, 1 )
	: wp_html_excerpt( $snowlight_author_profile_name, 1, '' );
if ( ! is_string( $snowlight_author_profile_initial ) ) $snowlight_author_profile_initial = '';

if ( ! isset( $snowlight_get_author_avatar_url ) || ! is_callable( $snowlight_get_author_avatar_url ) ) {
	require get_theme_file_path( 'inc/author-avatar.php' );
}

$snowlight_author_profile_avatar_url = ( isset( $snowlight_get_author_avatar_url ) && is_callable( $snowlight_get_author_avatar_url ) )
	? (string) $snowlight_get_author_avatar_url( $snowlight_author_profile_id, 128 )
	: '';

$snowlight_author_profile_has_posts = isset( $snowlight_has_list_posts )
	? (bool) $snowlight_has_list_posts
	: have_posts();

$snowlight_author_profile_count_label = '';
if (
	! is_user_logged_in()
	&& isset( $wp_query )
	&& $wp_query instanceof WP_Query
	&& $wp_query->is_main_query()
	&& $wp_query->is_author()
	&& ! $wp_query->is_404()
	&& ! $wp_query->is_search()
	&& ! $wp_query->is_date()
	&& ! $wp_query->is_category()
	&& ! $wp_query->is_tag()
	&& ! $wp_query->is_tax()
	&& ! $wp_query->is_singular()
	&& empty( $wp_query->query_vars['no_found_rows'] )
	&& (int) $wp_query->get_queried_object_id() === $snowlight_author_profile_id
) {
	$snowlight_author_profile_post_type       = $wp_query->get( 'post_type' );
	$snowlight_author_profile_post_status     = $wp_query->get( 'post_status' );
	$snowlight_author_profile_qv_author       = $wp_query->get( 'author' );
	$snowlight_author_profile_qv_offset       = $wp_query->get( 'offset' );
	$snowlight_author_profile_tax_queries     = ( isset( $wp_query->tax_query ) && $wp_query->tax_query instanceof WP_Tax_Query && is_array( $wp_query->tax_query->queries ) )
		? $wp_query->tax_query->queries
		: array();
	$snowlight_author_profile_meta_queries    = ( isset( $wp_query->meta_query ) && $wp_query->meta_query instanceof WP_Meta_Query && is_array( $wp_query->meta_query->queries ) )
		? $wp_query->meta_query->queries
		: array();
	$snowlight_author_profile_valid_post_type = (
		'' === $snowlight_author_profile_post_type
		|| 'post' === $snowlight_author_profile_post_type
		|| array( 'post' ) === $snowlight_author_profile_post_type
	);
	$snowlight_author_profile_valid_status    = (
		'' === $snowlight_author_profile_post_status
		|| 'publish' === $snowlight_author_profile_post_status
		|| array( 'publish' ) === $snowlight_author_profile_post_status
	);
	$snowlight_author_profile_valid_author    = (
		'' === $snowlight_author_profile_qv_author
		|| 0 === $snowlight_author_profile_qv_author
		|| '0' === $snowlight_author_profile_qv_author
		|| (
			(
				is_int( $snowlight_author_profile_qv_author )
				|| ( is_string( $snowlight_author_profile_qv_author ) && 1 === preg_match( '/^[1-9][0-9]*\z/', $snowlight_author_profile_qv_author ) )
			)
			&& (int) $snowlight_author_profile_qv_author === $snowlight_author_profile_id
		)
	);
	$snowlight_author_profile_valid_offset    = (
		'' === $snowlight_author_profile_qv_offset
		|| 0 === $snowlight_author_profile_qv_offset
		|| '0' === $snowlight_author_profile_qv_offset
	);
	$snowlight_author_profile_valid_password  = (
		! isset( $wp_query->query_vars['has_password'] )
		|| '' === $wp_query->query_vars['has_password']
	);
	$snowlight_author_profile_unfiltered      = (
		$snowlight_author_profile_valid_post_type
		&& $snowlight_author_profile_valid_status
		&& $snowlight_author_profile_valid_author
		&& $snowlight_author_profile_valid_offset
		&& $snowlight_author_profile_valid_password
		&& empty( $wp_query->get( 'author__in' ) )
		&& empty( $wp_query->get( 'author__not_in' ) )
		&& empty( $wp_query->get( 'post__in' ) )
		&& empty( $wp_query->get( 'post__not_in' ) )
		&& '' === (string) $wp_query->get( 's' )
		&& empty( $snowlight_author_profile_tax_queries )
		&& empty( $snowlight_author_profile_meta_queries )
		&& empty( $wp_query->date_query )
	);

	if ( $snowlight_author_profile_unfiltered && isset( $wp_query->found_posts ) ) {
		$snowlight_author_profile_found_raw = $wp_query->found_posts;
		$snowlight_author_profile_found_ok  = (
			( is_int( $snowlight_author_profile_found_raw ) && $snowlight_author_profile_found_raw >= 0 )
			|| ( is_string( $snowlight_author_profile_found_raw ) && 1 === preg_match( '/^(?:0|[1-9][0-9]*)\z/', $snowlight_author_profile_found_raw ) )
		);
		if ( $snowlight_author_profile_found_ok ) {
			$snowlight_author_profile_found      = (int) $snowlight_author_profile_found_raw;
			$snowlight_author_profile_post_count = isset( $wp_query->post_count ) && is_int( $wp_query->post_count ) ? max( 0, $wp_query->post_count ) : 0;
			if (
				$snowlight_author_profile_found >= $snowlight_author_profile_post_count
				&& ( $snowlight_author_profile_found > 0 || ! is_paged() )
			) {
				$snowlight_author_profile_count_label = sprintf(
					/* translators: %s: number of public posts by this author. */
					__( '%s 篇公开文章', 'snowlight' ),
					number_format_i18n( $snowlight_author_profile_found )
				);
			}
		}
	}
}
?>
<header class="author-profile<?php echo '' === $snowlight_author_profile_bio ? ' author-profile--no-bio' : ''; ?><?php echo ! $snowlight_author_profile_show_avatar ? ' author-profile--no-avatar' : ''; ?>">
	<div class="author-profile__band" aria-hidden="true"><span class="author-profile__drift"></span></div>
	<div class="author-profile__body">
		<div class="author-profile__identity">
			<?php if ( $snowlight_author_profile_show_avatar ) : ?>
				<div class="author-profile__avatar<?php echo '' !== $snowlight_author_profile_avatar_url ? ' author-profile__avatar--image' : ' author-profile__avatar--placeholder'; ?>" aria-hidden="true">
					<span class="author-profile__initial"><?php echo esc_html( $snowlight_author_profile_initial ); ?></span>
					<?php if ( '' !== $snowlight_author_profile_avatar_url ) : ?>
						<img class="author-profile__avatar-img" src="<?php echo esc_url( $snowlight_author_profile_avatar_url ); ?>" alt="" width="104" height="104" decoding="async" fetchpriority="low" referrerpolicy="no-referrer">
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="author-profile__content">
				<p class="author-profile__eyebrow"><?php esc_html_e( '作者主页', 'snowlight' ); ?></p>
				<h1 class="author-profile__name"><?php echo esc_html( $snowlight_author_profile_name ); ?></h1>
				<?php if ( '' !== $snowlight_author_profile_site ) : ?>
					<a class="author-profile__website" href="<?php echo esc_url( $snowlight_author_profile_site ); ?>" target="_blank" rel="noopener noreferrer nofollow ugc">
						<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 3.1 3.8 6.1 3.8 9s-1.3 5.9-3.8 9c-2.5-3.1-3.8-6.1-3.8-9S9.5 6.1 12 3z"/></svg>
						<span><?php echo esc_html( $snowlight_author_profile_host ); ?></span><span class="screen-reader-text"><?php esc_html_e( '个人网站（新窗口）', 'snowlight' ); ?></span>
						<svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M7 17 17 7M7 7h10v10"/></svg>
					</a>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $snowlight_author_profile_count_label ) : ?>
				<div class="author-profile__stat">
					<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
					<span><?php echo esc_html( $snowlight_author_profile_count_label ); ?></span>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $snowlight_author_profile_bio ) : ?>
			<div class="author-profile__about" aria-labelledby="sl-author-about">
				<h2 id="sl-author-about" class="author-profile__about-title"><?php esc_html_e( '个人简介', 'snowlight' ); ?></h2>
				<div class="author-profile__bio"><?php echo wp_kses_post( wpautop( esc_html( $snowlight_author_profile_bio ) ) ); ?></div>
			</div>
		<?php endif; ?>
	</div>
</header>
<?php if ( $snowlight_author_profile_has_posts ) : ?>
	<div class="author-posts-heading">
		<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg>
		<h2 class="author-posts-heading__title"><?php esc_html_e( '发布的文章', 'snowlight' ); ?></h2>
	</div>
<?php endif; ?>
