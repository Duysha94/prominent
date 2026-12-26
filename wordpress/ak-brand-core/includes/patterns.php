<?php
/**
 * Synced patterns: every text of the site that belongs to no single page —
 * footer, page not found, search, the end of an entry or project, the cookie
 * banner — as ordinary blocks, edited once under Appearance → Patterns
 * (each is linked from Settings → AK Studio). The theme only places them.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return array<string,array{title:string,where:string,content:string}>
 */
function ak_brand_seed_patterns(): array {
	$link = static fn( string $label, string $url ): string => '<a href="' . esc_url( $url ) . '">' . $label . '</a>';
	$search = '<!-- wp:search {"label":"Search the site","showLabel":false,"placeholder":"Search the site","buttonText":"Search"} /-->' . "\n\n";
	$cta    = ak_b_pattern( 'cta' );
	return array(
		'cta'    => array(
			'title'   => 'Call to action',
			'where'   => 'closes most pages, entries and project types',
			'content' => ak_b_styled_group(
				ak_b_display( 'Ready when <em>you are.</em>' ) .
				ak_b_lead( 'Send a brief — a few lines are enough. We read every one ourselves and reply with questions, a time to talk, or a proposal.' ) .
				ak_b_buttons( array( array( 'Start a project', '/contact/' ) ) ),
				'cta'
			),
		),
		'event'  => array(
			'title'   => 'Next season',
			'where'   => 'the event on the Home page and on Show in London',
			'content' => ak_b_ak( 'event', ak_brand_season() ),
		),
		'founders' => array(
			'title'   => 'Founders’ photograph',
			'where'   => 'one photograph for Home and Studio; until it is chosen both show the letters A and K',
			'content' => ak_b_ak( 'founders', ak_brand_founders_photo() ),
		),
		'footer' => array(
			'title'   => 'Site footer',
			'where'   => 'the footer of every page; the heading that leads to the form is left out where the page itself ends with the form or a call to action',
			'content' =>
				ak_b_eyebrow( 'Start a project' ) .
				ak_b_display( '<a href="/contact/">Have a brand <em>in mind?</em></a>', 2, 'display-xl' ) .
				ak_b_columns(
					array(
						ak_b_eyebrow( 'Studio' ) .
						ak_b_p( '<strong>[ak_studio_email]</strong>' ) .
						ak_b_p( 'London, United Kingdom' ) .
						ak_b_list( array( 'Instagram', 'Facebook', 'LinkedIn' ) ),
						ak_b_eyebrow( 'Services' ) .
						ak_b_list(
							array(
								$link( 'Brand strategy', '/services/brand-strategy/' ),
								$link( 'Identity &amp; creative direction', '/services/brand-identity/' ),
								$link( 'Websites &amp; digital', '/services/website-development/' ),
								$link( 'Photo &amp; film', '/services/photo-video-production/' ),
								$link( 'Shows &amp; events', '/services/fashion-show-production/' ),
								$link( 'PR &amp; promotion', '/services/pr-and-promotion/' ),
							)
						),
						ak_b_eyebrow( 'Our own projects' ) .
						ak_b_list(
							array(
								$link( 'London Fashion Day', 'https://londonfashionday.co.uk/' ),
								$link( 'Odessa Fashion Day', 'https://ofd.org.ua/' ),
								$link( 'KEKA', 'https://keka.design/' ),
								$link( 'PROMINENT Magazine', 'https://prominentmagazine.co.uk/' ),
							)
						),
						ak_b_eyebrow( 'Site' ) .
						ak_b_list(
							array(
								$link( 'Work', '/work/' ),
								$link( 'Journal', '/journal/' ),
								$link( 'Privacy Policy', '/privacy-policy/' ),
								$link( 'Cookie Policy', '/cookie-policy/' ),
								'<a href="#cookie-settings" data-consent-open>Cookie settings</a>',
							)
						),
					)
				),
		),
		'footer-end' => array(
			'title'   => 'Site footer — last line',
			'where'   => 'the large name and the line at the very bottom',
			'content' => ak_b_ak( 'site-end', array( 'right' => ak_brand_studio( 'promise' ) ) ),
		),
		'not-found' => array(
			'title'   => 'Page not found (404)',
			'where'   => 'what visitors see at an address that does not exist',
			'content' =>
				ak_b_eyebrow( 'Error 404' ) .
				ak_b_display( 'Lost <em>backstage.</em>', 1, 'display-xl' ) .
				ak_b_lead( 'This page has moved or never existed. The show goes on here:' ) .
				ak_b_buttons( array( array( 'Home', '/' ), array( 'Work', '/work/', 'is-style-outline' ), array( 'Start a project', '/contact/', 'is-style-outline' ) ) ) .
				$search .
				ak_b_p( '404', 'is-style-ghost' ),
		),
		'search' => array(
			'title'   => 'Search results',
			'where'   => 'the search page; {search} stands for the words searched for',
			'content' =>
				ak_b_ak( 'page-header', array( 'eyebrow' => 'Search', 'heading' => 'Results for “{search}”', 'size' => 'compact' ) ) .
				ak_b_section(
					$search .
					ak_b_ak( 'listing', array( 'showCategories' => false, 'newerLabel' => 'Previous', 'olderLabel' => 'Next', 'emptyText' => 'Nothing matched. Try another word, or start from <a href="/work/">the work</a>.' ) )
				),
		),
		'post-end' => array(
			'title'   => 'End of a journal entry',
			'where'   => 'under every journal entry',
			'content' =>
				ak_b_section(
					ak_b_eyebrow( 'Keep reading' ) .
					ak_b_display( 'More from <em>the journal.</em>' ) .
					ak_b_ak( 'journal', array( 'count' => 3 ) ) .
					ak_b_buttons( array( array( 'All entries', '/journal/', 'is-style-outline' ) ) )
				) . $cta,
		),
		'project-end' => array(
			'title'   => 'End of a project',
			'where'   => 'under every project',
			'content' => ak_b_ak( 'next-project', array( 'label' => 'Next project' ) ),
		),
		'consent' => array(
			'title'   => 'Cookie banner',
			'where'   => 'the question about analytics cookies',
			'content' => ak_b_ak( 'cookie-banner', array( 'text' => 'We use analytics cookies to see which pages are useful. They are only set if you accept. <a href="/cookie-policy/">Cookie policy</a>', 'decline' => 'No thanks', 'accept' => 'Accept analytics' ) ),
		),
	);
}

/**
 * The season on the poster: London Fashion Day, Season 9.
 *
 * @return array<string,mixed> Attributes of the Event block.
 */
function ak_brand_season(): array {
	$alt   = 'Poster: The next chapter, Season 9, London Fashion Day, Porchester Hall, 25 April 2027. The dark silhouette of a woman on red.';
	$wide  = ak_brand_import_file( AK_BRAND_CORE_DIR . 'assets/season-9.jpg', 'lfd-s9-poster.jpg', array( 'alt' => $alt ) );
	$phone = ak_brand_import_file( AK_BRAND_CORE_DIR . 'assets/season-9-phone.jpg', 'lfd-s9-poster-phone.jpg', array( 'alt' => $alt ) );
	return array(
		'eyebrowUpcoming' => 'Next on stage',
		'eyebrowPast'     => 'Latest season',
		'label'           => 'London Fashion Day',
		'title'           => 'Season 9. <em>The next chapter.</em>',
		'date'            => '2027-04-25',
		'venue'           => 'Porchester Hall, London',
		'address'         => 'Porchester Road, London W2 5HS',
		'note'            => 'London Fashion Day, our own runway platform, returns to Porchester Hall. Applications for designers are open, and the number of runway slots is limited.',
		'notePast'        => 'London Fashion Day, our own runway platform, returned to Porchester Hall. Designers who want to show at a future season can start with us.',
		'imageId'         => $wide,
		'imageUrl'        => (string) wp_get_attachment_url( $wide ),
		'poster'          => true,
		'phoneId'         => $phone,
		'phoneUrl'        => (string) wp_get_attachment_url( $phone ),
		'primaryLabel'    => 'Apply as a designer',
		'primaryUrl'      => 'https://londonfashionday.co.uk/designers-reg/',
		'pastLabel'       => 'See the season',
		'pastUrl'         => 'https://londonfashionday.co.uk/seasons/season-9/',
		'secondaryLabel'  => 'How a show works',
		'secondaryUrl'    => '/show-in-london/',
		'anchor'          => 'season',
	);
}

/**
 * The photograph of the founders, brought into the media library.
 *
 * @return array<string,mixed> Attributes of the block.
 */
function ak_brand_founders_photo(): array {
	$id = ak_brand_import_file( AK_BRAND_CORE_DIR . 'assets/founders.jpg', 'ak-founders.jpg', array( 'alt' => 'Andrii Karakushan and Kostiantyn Lieontiev, the founders of AK Brand Development Studio, together on the runway between two rows of guests.' ) );
	return $id ? array( 'imageId' => $id, 'imageUrl' => (string) wp_get_attachment_url( $id ) ) : array();
}

/**
 * Create the shared texts that do not exist yet. One that has been edited is
 * left alone, and one that was moved to the bin stays there (its place on the
 * site is then empty).
 *
 * @return string[] What was done.
 */
function ak_brand_install_patterns(): array {
	$log = array();
	foreach ( array_keys( ak_brand_seed_patterns() ) as $key ) {
		$pattern  = ak_brand_seed_patterns()[ $key ]; // Read again each time: later ones refer to the ones before.
		$ids      = get_option( 'akbrand_patterns', array() );
		$ids      = is_array( $ids ) ? $ids : array();
		$existing = ! empty( $ids[ $key ] ) ? get_post( (int) $ids[ $key ] ) : null;
		$existing = $existing && 'wp_block' === $existing->post_type ? $existing : null;
		if ( $existing && 'trash' === $existing->post_status ) {
			$log[] = 'Pattern “' . $pattern['title'] . '”: kept in the bin';
			continue;
		}
		[ $id, $verb ] = ak_brand_seed_upsert(
			array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_title'   => $pattern['title'],
				'post_name'    => 'ak-' . $key,
				'post_content' => $pattern['content'],
			),
			'pattern:' . $key,
			$existing
		);
		$ids[ $key ] = $id;
		update_option( 'akbrand_patterns', $ids, true ); // Asked for on every page.
		$log[] = 'Pattern “' . $pattern['title'] . '”: ' . $verb;
	}
	return $log;
}

/**
 * A synced pattern's id by key.
 */
function ak_brand_pattern_id( string $key ): int {
	$ids = get_option( 'akbrand_patterns', array() );
	$id  = is_array( $ids ) ? (int) ( $ids[ $key ] ?? 0 ) : 0;
	return $id && 'wp_block' === get_post_type( $id ) ? $id : 0;
}

/**
 * Rendered HTML of a synced pattern (blocks and shortcodes), for templates.
 * Until the pattern has been created, the text as shipped is used.
 */
function ak_brand_render_pattern( string $key ): string {
	$ids = get_option( 'akbrand_patterns', array() );
	$id  = ak_brand_pattern_id( $key );
	if ( $id ) {
		$source = 'publish' === get_post_status( $id ) ? (string) get_post_field( 'post_content', $id ) : '';
	} else {
		$source = is_array( $ids ) && ! empty( $ids[ $key ] ) ? '' : ( ak_brand_seed_patterns()[ $key ]['content'] ?? '' );
	}
	if ( '' === $source ) {
		return '';
	}
	if ( 'footer' === $key && ak_brand_page_calls() ) {
		$source = ak_brand_without_call( $source );
	}
	$html = do_shortcode( do_blocks( $source ) );
	if ( 'footer' === $key ) {
		// "Instagram", "Facebook", "LinkedIn" and "TikTok" lines link to the studio's profiles set in Settings → AK Studio. Without an address the line is not shown.
		foreach ( array( 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok' ) as $field => $label ) {
			$url = ak_brand_studio( $field );
			$link = $url ? '<li><a href="' . esc_url( $url ) . '" rel="me noopener" target="_blank">' . esc_html( $label ) . '</a></li>' : '';
			$html = (string) preg_replace( '#<li>\s*' . preg_quote( $label, '#' ) . '\s*</li>#i', $link, $html );
		}
		$html = (string) preg_replace( '#<ul class="wp-block-list">\s*</ul>#', '', $html );
	}
	return $html;
}

/**
 * Whether the page on screen already asks for a project right above the
 * footer: it has the form, or it ends with a call to action. A project does
 * not count, the next project stands between its call and the footer.
 */
function ak_brand_page_calls(): bool {
	$call = is_tax() ? ak_brand_pattern_id( 'cta' ) : 0; // A list of projects ends with the shared call.
	$page = $call ? get_post( $call ) : ( is_singular() ? get_queried_object() : null );
	if ( ! $page instanceof WP_Post ) {
		return false;
	}
	if ( has_block( 'ak/brief', $page ) ) {
		return true;
	}
	if ( 'ak_project' === $page->post_type ) {
		return false;
	}
	$end = 'post' === $page->post_type ? ak_brand_pattern_id( 'post-end' ) : 0;
	return ak_brand_ends_with_call( $end ? get_post( $end ) : $page );
}

/** Whether the last block a visitor sees is a call to action that leads to the form. */
function ak_brand_ends_with_call( WP_Post $post, int $depth = 0 ): bool {
	if ( 'publish' !== $post->post_status || $depth > 3 ) {
		return false;
	}
	$shown = array_filter( parse_blocks( $post->post_content ), static fn( $b ) => null !== $b['blockName'] && false !== ( $b['attrs']['metadata']['blockVisibility'] ?? true ) );
	$last  = end( $shown );
	if ( ! $last ) {
		return false;
	}
	if ( 'core/block' === $last['blockName'] ) {
		$shared = get_post( (int) ( $last['attrs']['ref'] ?? 0 ) );
		return $shared instanceof WP_Post && ak_brand_ends_with_call( $shared, $depth + 1 );
	}
	return str_contains( $last['attrs']['className'] ?? '', 'is-style-cta' ) && ak_brand_leads_to_form( serialize_block( $last ) );
}

/** Whether a piece of a page has a link to a page with the form. */
function ak_brand_leads_to_form( string $html ): bool {
	static $known = array(); // The call and the footer usually have the same link.
	preg_match_all( '/<a\s[^>]*href="([^"]+)"/', $html, $links );
	foreach ( $links[1] as $link ) {
		if ( ! isset( $known[ $link ] ) ) {
			$target         = url_to_postid( str_starts_with( $link, '/' ) ? home_url( $link ) : html_entity_decode( $link ) );
			$known[ $link ] = $target && has_block( 'ak/brief', $target );
		}
		if ( $known[ $link ] ) {
			return true;
		}
	}
	return false;
}

/**
 * The footer for a page that already asks for a project: a heading that leads
 * to the form, and the small line above it, would ask for the same thing twice.
 */
function ak_brand_without_call( string $source ): string {
	$blocks = array_values( array_filter( parse_blocks( $source ), static fn( $b ) => null !== $b['blockName'] ) );
	foreach ( $blocks as $i => $block ) {
		if ( 'core/heading' !== $block['blockName'] || ! ak_brand_leads_to_form( $block['innerHTML'] ) ) {
			continue;
		}
		unset( $blocks[ $i ] );
		if ( str_contains( $blocks[ $i - 1 ]['attrs']['className'] ?? '', 'is-style-eyebrow' ) ) {
			unset( $blocks[ $i - 1 ] );
		}
	}
	return serialize_blocks( $blocks );
}

/* On views built from a shared text, the admin bar leads straight to it. */
add_action(
	'admin_bar_menu',
	static function ( WP_Admin_Bar $bar ) {
		$key = is_404() ? 'not-found' : ( is_search() ? 'search' : '' );
		$id  = $key && ! is_admin() ? ak_brand_pattern_id( $key ) : 0;
		$url = $id ? get_edit_post_link( $id ) : '';
		if ( $url ) {
			$bar->add_node( array( 'id' => 'edit', 'title' => esc_html__( 'Edit this text', 'ak-brand-core' ), 'href' => $url ) );
		}
	},
	81
);
