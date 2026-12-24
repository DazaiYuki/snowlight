<?php
/**
 * Native search form presentation.
 *
 * @package Snowlight
 */
$snowlight_search_id  = wp_unique_id( 'snowlight-search-' );
$snowlight_aria_label = ( isset( $args['aria_label'] ) && is_string( $args['aria_label'] ) ) ? trim( $args['aria_label'] ) : '';
$snowlight_search_author = 0;
if ( is_search() && is_author() ) {
	$snowlight_author_object = get_queried_object();
	$snowlight_author_query  = (string) get_query_var( 'author', '' );
	$snowlight_author_slug   = (string) get_query_var( 'author_name', '' );
	if ( $snowlight_author_object instanceof WP_User && (
		(string) $snowlight_author_object->ID === $snowlight_author_query
		|| ( '' === $snowlight_author_query && '' !== $snowlight_author_slug && $snowlight_author_object->user_nicename === $snowlight_author_slug )
	) ) {
		$snowlight_search_author = absint( $snowlight_author_object->ID );
	}
}
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo '' !== $snowlight_aria_label ? ' aria-label="' . esc_attr( $snowlight_aria_label ) . '"' : ''; ?>>
	<?php if ( $snowlight_search_author > 0 ) : ?>
		<input type="hidden" name="author" value="<?php echo esc_attr( (string) $snowlight_search_author ); ?>">
	<?php endif; ?>
	<label for="<?php echo esc_attr( $snowlight_search_id ); ?>">
		<span class="screen-reader-text"><?php esc_html_e( '搜索文章', 'snowlight' ); ?></span>
		<input id="<?php echo esc_attr( $snowlight_search_id ); ?>" type="search" enterkeyhint="search" class="search-field" name="s" value="<?php echo esc_attr( trim( (string) get_search_query( false ) ) ); ?>" placeholder="<?php esc_attr_e( '搜索文章…', 'snowlight' ); ?>">
	</label>
	<input type="submit" class="search-submit" value="<?php esc_attr_e( '搜索', 'snowlight' ); ?>">
</form>
