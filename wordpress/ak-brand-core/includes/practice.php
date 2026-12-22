<?php
/**
 * The studio's services: the six disciplines projects are filed under, and
 * the choices of the brief form. The services themselves — names, questions,
 * texts, photographs — are the pages under Services.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Six disciplines, in the order a founder asks the questions. Used to create
 * the terms once; afterwards they are renamed under Work → Disciplines.
 *
 * @return array<string,string> slug => name
 */
function ak_brand_disciplines(): array {
	return array(
		'strategy'   => 'Brand strategy',
		'identity'   => 'Identity & creative direction',
		'image'      => 'Photo & film',
		'experience' => 'Fashion shows & events',
		'digital'    => 'Websites & digital',
		'visibility' => 'PR & promotion',
	);
}

/**
 * The published pages under Services.
 *
 * @return WP_Post[]
 */
function ak_brand_service_pages(): array {
	static $pages = null;
	if ( null === $pages ) {
		$parent = get_page_by_path( 'services' );
		$pages  = $parent ? (array) get_pages( array( 'parent' => $parent->ID, 'sort_column' => 'menu_order', 'post_status' => 'publish' ) ) : array();
	}
	return $pages;
}

/** A page's name in lists: its Short title, or its title. */
function ak_brand_short_title( WP_Post $page ): string {
	return (string) get_post_meta( $page->ID, 'ak_short_title', true ) ?: get_the_title( $page );
}

/**
 * Choices of the brief form: the pages under Services, plus a runway in
 * London (its label is a text of the form block; empty hides it).
 *
 * @return array<string,string> value => label
 */
function ak_brand_brief_services( ?string $runway = null ): array {
	$out = array();
	foreach ( ak_brand_service_pages() as $page ) {
		$out[ $page->post_name ] = ak_brand_short_title( $page );
	}
	$runway = trim( wp_strip_all_tags( $runway ?? ak_brand_brief_texts()['runwayLabel'][1] ) );
	if ( '' !== $runway ) {
		$out['runway'] = $runway;
	}
	return (array) apply_filters( 'ak_brand_brief_services', $out );
}
