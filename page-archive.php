<?php
/**
 * Legacy Iro 2.5.5 root archive page alias.
 *
 * Intentionally omits a picker header so migrated pages assigned to
 * page-archive.php keep resolving without duplicating editor choices.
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
		'layout' => 'archive',
	)
);
