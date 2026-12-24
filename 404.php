<?php
/**
 * The template for displaying 404 pages (not found).
 *
 * @package Snowlight
 */

get_header();
?>

<section class="error-404 not-found">
	<div class="error-404__panel">
		<h1 class="error-404__title">
			<span class="error-404__number">404</span>
			<span><?php esc_html_e( '页面未找到', 'snowlight' ); ?></span>
		</h1>
		<p class="error-404__hint"><?php esc_html_e( '抱歉，访问的页面不存在或已被移除，可以尝试搜索站内内容。', 'snowlight' ); ?></p>
		<div class="error-404__search">
			<?php get_search_form( array( 'aria_label' => __( '搜索站内文章', 'snowlight' ) ) ); ?>
		</div>
		<div class="error-404__actions">
			<a class="sl-home-link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( '返回首页', 'snowlight' ); ?></a>
		</div>
	</div>
</section>

<?php
get_footer();
