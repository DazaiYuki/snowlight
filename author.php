<?php
/**
 * Author archive template for Snowlight.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_template_part( 'index', null, array( 'snowlight_author_profile' => ! is_search() ) );
