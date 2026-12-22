<?php
/**
 * What the front page's 3D stage (assets/js/stage.js, built from
 * wordpress/stage/src) needs beyond the page itself: only where its script is.
 * Words, pictures and films it reads from the blocks on the page.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

function ak_studio_stage_data( string $version ): array {
	return (array) apply_filters(
		'ak_studio_stage_data',
		array( 'src' => add_query_arg( 'ver', $version, get_theme_file_uri( 'assets/js/stage.js' ) ) )
	);
}
