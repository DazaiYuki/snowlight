<?php
/**
 * Optional legacy bookmark template. All data stays in native WordPress link records.
 * @package Snowlight
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function snowlight_friend_link_image( $url ) {
    if ( ! is_string( $url ) || '' === $url ) { return ''; }
    $home_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
    $image_host = wp_parse_url( $url, PHP_URL_HOST );
    $image_scheme = wp_parse_url( $url, PHP_URL_SCHEME );
    if ( ! $home_host || ! $image_host || strtolower( $home_host ) !== strtolower( $image_host ) || ! in_array( $image_scheme, array( 'http', 'https' ), true ) ) { return ''; }
    if ( is_ssl() && 'https' !== $image_scheme ) { return ''; }
    return esc_url( $url, array( 'http', 'https' ) );
}

function snowlight_render_friend_links() {
    $bookmarks = get_bookmarks( array( 'hide_invisible' => 1, 'orderby' => 'name', 'order' => 'ASC' ) );
    if ( ! $bookmarks ) { return; }
    $links = array();
    foreach ( $bookmarks as $bookmark ) {
        $href = esc_url( (string) $bookmark->link_url, array( 'http', 'https' ) );
        $name = trim( wp_strip_all_tags( (string) $bookmark->link_name ) );
        if ( ! $href || '' === $name ) { continue; }
        $links[ (int) $bookmark->link_id ] = array(
            'href' => $href,
            'name' => $name,
            'description' => trim( wp_strip_all_tags( (string) $bookmark->link_description ) ),
            'image' => snowlight_friend_link_image( (string) $bookmark->link_image ),
        );
    }
    if ( ! $links ) { return; }
    $terms = wp_get_object_terms( array_keys( $links ), 'link_category', array( 'fields' => 'all_with_object_id', 'orderby' => 'name' ) );
    $groups = array();
    $assigned = array();
    if ( ! is_wp_error( $terms ) ) {
        foreach ( $terms as $term ) {
            $id = (int) $term->object_id;
            if ( isset( $links[ $id ] ) ) {
                $groups[ $term->term_id ]['title'] = $term->name;
                $groups[ $term->term_id ]['description'] = $term->description;
                $groups[ $term->term_id ]['items'][ $id ] = $links[ $id ];
                $assigned[ $id ] = true;
            }
        }
    }
    $remaining = array_diff_key( $links, $assigned );
    if ( $remaining ) { $groups[0] = array( 'title' => __( '友情链接', 'snowlight' ), 'description' => '', 'items' => $remaining ); }
    echo '<div class="sl-friend-links">';
    foreach ( $groups as $group ) {
        echo '<section class="sl-friend-group"><h2 class="sl-friend-group__title">' . esc_html( $group['title'] ) . '</h2>';
        if ( '' !== $group['description'] ) { echo '<p class="sl-friend-group__description">' . esc_html( $group['description'] ) . '</p>'; }
        echo '<ul class="sl-friend-grid">';
        foreach ( $group['items'] as $link ) {
            echo '<li><a class="sl-friend-card" href="' . $link['href'] . '" rel="friend">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- URL escaped above.
            echo '<span class="sl-friend-card__icon" aria-hidden="true">' . esc_html( wp_html_excerpt( $link['name'], 1, '' ) );
            if ( $link['image'] ) { echo '<img alt="" width="44" height="44" loading="lazy" decoding="async" src="' . $link['image'] . '">'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- URL escaped in helper.
            echo '</span><span class="sl-friend-card__text"><strong>' . esc_html( $link['name'] ) . '</strong>';
            if ( '' !== $link['description'] ) { echo '<span class="sl-friend-card__description">' . esc_html( $link['description'] ) . '</span>'; }
            echo '</span><span class="sl-friend-card__arrow" aria-hidden="true">↗</span></a></li>';
        }
        echo '</ul></section>';
    }
    echo '</div>';
}
