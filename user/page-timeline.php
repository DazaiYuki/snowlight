<?php
/**
 * Template Name: 时间轴归档（兼容）
 * Template Post Type: page
 *
 * Legacy Iro 3.0.1 timeline page wrapper.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_template_part(
	'inc/legacy-archive-page',
	null,
	array(
		'layout' => 'timeline',
	)
);
