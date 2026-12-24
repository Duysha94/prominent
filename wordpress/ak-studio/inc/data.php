<?php
/**
 * The theme reads the studio's details from AK Brand Core and degrades to a
 * readable minimum when the plugin is off — it never stores them itself.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

function ak_studio_has_core(): bool {
	return function_exists( 'ak_brand_studio' );
}

/**
 * A studio detail (name, email, city, legal_name …), see AK Brand Core.
 */
function ak_studio_get( string $key ): string {
	if ( ak_studio_has_core() ) {
		return ak_brand_studio( $key );
	}
	$fallback = array(
		'name'    => get_bloginfo( 'name' ),
		'promise' => get_bloginfo( 'description' ),
		'email'   => get_option( 'admin_email' ),
	);
	return (string) ( $fallback[ $key ] ?? '' );
}

/**
 * What a first visitor sees: dark, light, auto (as their device) or only-dark.
 */
function ak_studio_look(): string {
	$look = ak_studio_get( 'look' );
	return in_array( $look, array( 'dark', 'light', 'auto', 'only-dark' ), true ) ? $look : 'dark';
}

/**
 * A small word of the interface (menu, close, “min read”…), edited in
 * Settings → AK Studio → Small words.
 */
function ak_studio_word( string $key ): string {
	if ( function_exists( 'ak_brand_word' ) ) {
		return ak_brand_word( $key );
	}
	$plain = array( 'menu' => 'Menu', 'close' => 'Close', 'skip' => 'Skip to content', 'main_menu' => 'Main menu', 'min_read' => '%d min', 'all_work' => '←', 'play' => 'Play', 'stop_motion' => 'Pause the motion', 'start_motion' => 'Play the motion', 'prev_image' => 'Previous', 'next_image' => 'Next', 'to_light' => 'Switch to light mode', 'to_dark' => 'Switch to dark mode' );
	return $plain[ $key ] ?? '';
}
