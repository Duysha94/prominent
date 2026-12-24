<?php
/**
 * Speed: fewer trips to the database, fewer files on a page, and the next page
 * ready before it is asked for. Nothing here changes what a page shows.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fetch posts (photos, shared texts, projects) and their fields in one go, so
 * that showing them one by one afterwards asks the database nothing.
 *
 * @param array<int|string> $ids Post ids.
 */
function ak_brand_prime( array $ids ): void {
	static $seen = array();
	$ids = array_diff( array_unique( array_filter( array_map( absint(...), $ids ) ) ), $seen );
	if ( $ids ) {
		$seen = array_merge( $seen, array_values( $ids ) );
		_prime_post_caches( $ids, false, true );
	}
}

/**
 * Ids of photos, films and shared texts named in block markup.
 *
 * @return string[]
 */
function ak_brand_ids_in( string $content ): array {
	preg_match_all( '/"(?:id|ref|\w+Id)":(\d+)/', $content, $one );
	preg_match_all( '/"(?:ids|\w+Ids)":\[([\d,]+)\]/', $content, $many );
	return array_merge( $one[1], explode( ',', implode( ',', $many[1] ) ) );
}

/** Photos on the cards of these projects or stories: the cover, or the two website screens. */
function ak_brand_prime_cards( array $posts ): void {
	$ids = array();
	foreach ( $posts as $post ) {
		$ids[] = (int) get_post_thumbnail_id( $post );
		if ( 'ak_project' === $post->post_type ) {
			$screens = ak_bk_first_block_attrs( $post->ID, 'ak/screens' );
			array_push( $ids, (int) ( $screens['desktopId'] ?? 0 ), (int) ( $screens['mobileId'] ?? 0 ), (int) ( $screens['filmId'] ?? 0 ) );
		}
	}
	ak_brand_prime( $ids );
}

/* Before a page is built: its shared texts first, then every photo that it and they name. */
add_action(
	'template_redirect',
	static function () {
		if ( is_feed() || is_robots() ) {
			return;
		}
		$post   = is_singular() ? get_queried_object() : null;
		$needed = array_diff_key( (array) get_option( 'akbrand_patterns', array() ), is_404() ? array() : array( 'not-found' => 0 ), is_search() ? array() : array( 'search' => 0 ) );
		$inside = $post instanceof WP_Post ? $post->post_content : '';
		ak_brand_prime( array_merge( array_values( $needed ), ak_brand_ids_in( $inside ) ) );
		foreach ( $needed as $id ) {
			$inside .= (string) get_post_field( 'post_content', (int) $id );
		}
		$named = ak_brand_ids_in( $inside );
		$named[] = (int) get_theme_mod( 'custom_logo' );
		$named[] = (int) get_option( 'site_icon' );
		$named[] = (int) ( ( (array) get_option( 'akbrand_seed_media', array() ) )['ak-share.jpg'] ?? 0 );
		$named[] = (int) get_option( 'wp_page_for_privacy_policy' );
		$services = wp_list_pluck( ak_brand_service_pages(), 'ID' ); // Listed on the home page, in the footer and for search engines.
		update_postmeta_cache( $services );
		foreach ( str_contains( $inside, 'wp:ak/services' ) ? $services : array() as $id ) {
			$named[] = (int) ( ak_bk_first_block_attrs( $id, 'ak/page-header' )['mediaId'] ?? 0 );
		}
		ak_brand_prime( $named );
	},
	1
);

/* A link the pointer rests on is fetched ahead, so the next page opens at once. */
add_filter(
	'wp_speculation_rules_configuration',
	static fn( $config ) => is_array( $config ) ? array( 'mode' => 'prefetch', 'eagerness' => 'moderate' ) : $config
);

/* Contact Form 7 puts its script and styles on every page; here only where one of its forms is shown. */
add_filter( 'wpcf7_load_js', '__return_false' );
add_filter( 'wpcf7_load_css', '__return_false' );
add_action(
	'wpcf7_shortcode_callback',
	static function () {
		if ( ! wp_script_is( 'contact-form-7' ) && function_exists( 'wpcf7_enqueue_scripts' ) ) {
			wpcf7_enqueue_scripts();
			wpcf7_enqueue_styles();
		}
	}
);

/* The spam check (Cloudflare Turnstile) is fetched when the visitor comes near the form: see assets/brief.js. */
add_filter(
	'script_loader_tag',
	static function ( $tag, $handle ) {
		if ( in_array( $handle, array( 'cfturnstile', 'ak-turnstile' ), true ) && ! is_admin() && wp_script_is( 'ak-brief', 'enqueued' ) ) {
			return preg_replace( '#\ssrc=(["\'])(https://challenges\.cloudflare\.com/)#', ' data-ak-later=$1$2', $tag );
		}
		return $tag;
	},
	20,
	2
);

/* Colours, gradients and shadows of WordPress's own palette, which neither the site nor its editor offers. */
add_filter(
	'wp_theme_json_data_default',
	static function ( $json ) {
		$data = $json->get_data();
		$json->update_with(
			array(
				'version'  => $data['version'] ?? 3,
				'settings' => array(
					'color'  => array( 'gradients' => array(), 'duotone' => array() ),
					'shadow' => array( 'presets' => array() ),
				),
			)
		);
		return $json;
	}
);
