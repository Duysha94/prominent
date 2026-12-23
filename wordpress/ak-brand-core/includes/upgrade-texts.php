<?php
/**
 * Texts of 3.5.0: a section of advice or credit on every project page, service
 * headings that name the service, and captions that do not repeat the page's title.
 * Run by an update and by the launch installer; what someone has edited stays.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return string[]
 */
function ak_brand_upgrade_texts(): array {
	$added    = array();
	$tidied   = 0;
	$sections = get_option( 'akbrand_sections_added' ) ? array() : require AK_BRAND_CORE_DIR . 'data/sections.php';
	$captions = ak_brand_upgrade_captions();
	foreach ( array_unique( array_merge( array_keys( $sections ), array_keys( $captions ) ) ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'ak_project' );
		if ( ! $post ) {
			continue;
		}
		$content = $post->post_content;
		foreach ( $captions[ $slug ] ?? array() as $c ) {
			list( $file, $old, $new ) = $c;
			$photo   = '' === $file ? '' : '<img src="[^"]*/' . preg_quote( $file, '#' ) . '[^"]*"[^>]*/></a>';
			$content = (string) preg_replace( '#(' . $photo . '<figcaption[^>]*>[^<]*?)' . preg_quote( $old, '#' ) . '</figcaption>#u', '$1' . $new . '</figcaption>', $content, '' === $file ? -1 : 1 );
		}
		$tidied += $content !== $post->post_content ? 1 : 0;
		if ( isset( $sections[ $slug ] ) && ! str_contains( $content, $sections[ $slug ][0] ) ) {
			list( $heading, $opening, $points, $closing ) = $sections[ $slug ];
			$section = ak_b_section( ak_b_h( $heading ) . ak_b_p( $opening ) . ( $points ? ak_b_list( $points ) : '' ) . ak_b_p( $closing ) );
			$cta     = ak_b_pattern( 'cta' );
			$at      = '' !== $cta ? strrpos( $content, trim( $cta ) ) : false;
			$content = false === $at ? rtrim( $content ) . "\n\n" . $section : substr( $content, 0, $at ) . $section . substr( $content, $at );
			$added[] = $slug;
		}
		ak_brand_upgrade_save( $post, array( 'post_content' => $content ) );
	}
	if ( $added ) {
		update_option( 'akbrand_sections_added', 1, false );
	}

	$headings = 0;
	foreach (
		array(
			'brand-strategy'          => array( 'What a brand strategy includes', 'How a brand strategy project runs' ),
			'brand-identity'          => array( 'What a brand identity includes', 'How an identity is designed' ),
			'website-development'     => array( 'What website development includes', 'How a website is built' ),
			'photo-video-production'  => array( 'What photo and video production includes', 'How a shoot runs' ),
			'fashion-show-production' => array( 'What fashion show production includes', 'How a show is produced' ),
			'pr-and-promotion'        => array( 'What fashion PR includes', 'How a campaign runs' ),
		) as $slug => $new
	) {
		$page = get_page_by_path( 'services/' . $slug );
		if ( $page && ak_brand_upgrade_save( $page, array( 'post_content' => strtr( $page->post_content, array( '>What you get</h2>' => '>' . $new[0] . '</h2>', '>How it runs</h2>' => '>' . $new[1] . '</h2>' ) ) ) ) ) {
			++$headings;
		}
	}

	// Three first frames of films came without a description.
	foreach ( array( 'lfd-s7-campaign.jpg' => 'Model on Regent Street at sunrise.', 'lfd-s7-runway.jpg' => 'Models on the runway of London Fashion Day Season 7.', 'lfd-westminster.jpg' => 'Model in red tulle on Westminster Bridge.' ) as $file => $alt ) {
		foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 3, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_wp_attached_file', 'value' => '/' . $file, 'compare' => 'LIKE' ) ) ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery -- once, in an update.
			if ( '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			}
		}
	}

	$log = array();
	if ( $added ) {
		$log[] = sprintf( 'A new section of text with links to your services was added to %d project pages. Edit or delete it like any other block.', count( $added ) );
	}
	if ( $tidied || $headings ) {
		$log[] = sprintf( 'Captions that repeated the page’s title were shortened on %1$d projects; section headings now name the service on %2$d service pages.', $tidied, $headings );
	}
	return $log;
}

/**
 * Captions to shorten: project => photo file ('' for all), the end of the old caption, the new one.
 *
 * @return array<string,array<int,array{0:string,1:string,2:string}>>
 */
function ak_brand_upgrade_captions(): array {
	$shot  = 'London Fashion Day Season 7 campaign shoot, Regent Street, London. Photo: Natalia Wise.';
	$look  = 'London Fashion Day Season 8 campaign. Look by Gabrielle Nitu (LCCA). Photo: Mariana Zabramna.';
	$photo = ' Photo: Mariana Zabramna.';
	return array(
		'london-fashion-day'           => array(
			array( '', 'Kostiantyn Lieontiev, founder of London Fashion Day, opening Season 7.', 'Kostiantyn Lieontiev, the founder, opening Season 7.' ),
			array( '', 'London College of Contemporary Arts showcase at London Fashion Day Season 6, “The Art of Being”, St John’s Church, Hyde Park.', 'London College of Contemporary Arts, Season 6 runway.' ),
			array( '', ' at London Fashion Day Season 5, “HUMAN”, St John’s Church, Hyde Park.', ', Season 5 runway.' ),
			array( '', 'London Fashion Day campaign film, Westminster.', 'Campaign film, Westminster.' ),
			array( '', ' at London Fashion Day Season 7, St John’s Church, Hyde Park.', ', Season 7 runway.' ),
			array( '', 'Kostiantyn Lieontiev producing London Fashion Day Season 6.', 'Kostiantyn Lieontiev, producing the show.' ),
		),
		'odessa-fashion-day'           => array(
			array( '', 'Odessa Fashion Day Season 32, “ONE OF A KIND”, Luxury Gallery, Odesa.', 'Season 32, Luxury Gallery, Odesa.' ),
			array( '', 'Odessa Fashion Day Season 31, “UNYIELDING”, Londonska Hotel, Odesa.', 'Season 31, Londonska Hotel, Odesa.' ),
			array( '', 'Odessa Fashion Day Season 31, “UNYIELDING”, Luxury Gallery, Odesa.', 'Season 31, Luxury Gallery, Odesa.' ),
			array( '', 'Odessa Fashion Day Fashion Talk, Odesa.', 'Fashion Talk with designers and guests.' ),
		),
		'london-fashion-day-season-5'  => array( array( '', ' at London Fashion Day Season 5, “HUMAN”, St John’s Church, Hyde Park.', ', Season 5 runway.' ) ),
		'london-fashion-day-season-6'  => array( array( '', ' at London Fashion Day Season 6, “The Art of Being”, St John’s Church, Hyde Park.', ', Season 6 runway.' ), array( '', 'Kostiantyn Lieontiev producing London Fashion Day Season 6.', 'Kostiantyn Lieontiev, producing the show.' ) ),
		'london-fashion-day-season-7'  => array(
			array( '', ' at London Fashion Day Season 7, St John’s Church, Hyde Park.', ', Season 7 runway.' ),
			array( 'lfd-s7-campaign-sunrise', $shot, 'Regent Street at sunrise. Photo: Natalia Wise.' ),
			array( 'lfd-s7-campaign-on-set', $shot, 'On the set of the campaign film. Photo: Natalia Wise.' ),
			array( 'lfd-s7-campaign-crossing', $shot, 'Regent Street in the early morning. Photo: Natalia Wise.' ),
			array( '', 'Backstage at London Fashion Day Season 7.', 'Backstage, before the first look.' ),
		),
		'london-fashion-day-season-8'  => array(
			array( 'lfd-s8-campaign-profile', $look, 'The campaign look by Gabrielle Nitu, LCCA.' . $photo ),
			array( 'lfd-s8-campaign-close-up', $look, 'Graphic make-up by @makeup.byandzelika.' . $photo ),
			array( 'lfd-s8-campaign-seated', $look, 'White satin in blue studio light.' . $photo ),
			array( 'lfd-s8-campaign-detail', $look, 'The sculptural collar, close up.' . $photo ),
			array( 'lfd-s8-campaign-fringe', $look, 'Fringed sleeves, arms spread wide.' . $photo ),
			array( 'lfd-s8-campaign-movement', $look, 'The gown in movement, one arm raised.' . $photo ),
			array( 'lfd-s8-campaign-standing', $look, 'The full look: collar, sleeves and gown.' . $photo ),
		),
		'odessa-fashion-day-season-31' => array( array( '', 'Odessa Fashion Day Season 31, “UNYIELDING”, Luxury Gallery, Odesa.', 'Day one, Luxury Gallery, Odesa.' ), array( '', 'Odessa Fashion Day Season 31, “UNYIELDING”, Londonska Hotel, Odesa.', 'Day two, Londonska Hotel, Odesa.' ), array( '', 'Odessa Fashion Day Season 31 campaign film.', 'A frame from the campaign film.' ) ),
		'odessa-fashion-day-season-32' => array( array( '', 'Odessa Fashion Day Season 32, “ONE OF A KIND”, Luxury Gallery, Odesa.', 'Season 32 runway, Luxury Gallery.' ), array( '', 'Odessa Fashion Day Fashion Talk, Odesa.', 'Fashion Talk with designers and guests.' ) ),
		'summer-weekend-by-ofd-2026'   => array( array( '', 'SUMMER WEEKEND by OFD 2026, Botanical Garden of Odesa I. I. Mechnikov National University.', 'The second day, Botanical Garden, Odesa.' ), array( '', 'SUMMER WEEKEND by OFD 2026 opening at MarAmax Academy, Odesa.', 'Opening night at MarAmax Academy.' ) ),
		'campaign-film-westminster'    => array( array( '', 'London Fashion Day campaign film, Westminster Bridge.', 'Westminster Bridge at sunrise.' ), array( 'still-lfd-westminster-15', 'London Fashion Day campaign film, Westminster.', 'Tulle, wind and Big Ben.' ), array( 'still-lfd-westminster-17', 'London Fashion Day campaign film, Westminster.', 'In front of the Houses of Parliament.' ) ),
	);
}
