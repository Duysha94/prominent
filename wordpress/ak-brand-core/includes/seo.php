<?php
/**
 * Search and sharing: meta description, Open Graph and structured data.
 * Steps aside automatically when a dedicated SEO plugin is active.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/* The site is written in British English, whatever language the dashboard is in: the page, Yoast and shared links say so. */
add_filter( 'locale', static fn( $locale ) => is_admin() ? $locale : 'en_GB' );

function ak_brand_seo_plugin_active(): bool {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

/**
 * One-sentence description of the current view.
 */
function ak_brand_seo_description(): string {
	$text = ! ak_brand_seo_plugin_active() && ( is_singular() || is_home() ) ? (string) get_post_meta( get_queried_object_id(), '_yoast_wpseo_metadesc', true ) : '';
	if ( '' !== $text ) {
		return $text;
	}
	if ( is_front_page() ) {
		$front = (int) get_option( 'page_on_front' );
		$text  = $front ? get_post_field( 'post_excerpt', $front ) : '';
		$text  = $text ?: ak_brand_studio( 'description' );
	} elseif ( is_home() ) {
		$text = (string) get_post_field( 'post_excerpt', (int) get_option( 'page_for_posts' ) );
	} elseif ( is_post_type_archive( 'ak_project' ) ) {
		$text = __( 'Websites, shoots, shows and brands by AK Brand Development Studio.', 'ak-brand-core' );
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		$text = post_password_required( $post ) ? '' : ( has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 30, '…' ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$text = term_description();
	}
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );
	return $text ?: ak_brand_studio( 'description' );
}

/**
 * Share image for the current view.
 *
 * @return array{url:string,width:int,height:int}|null
 */
function ak_brand_seo_image(): ?array {
	$id = 0;
	if ( is_singular() && has_post_thumbnail() ) {
		$id = (int) get_post_thumbnail_id();
	}
	if ( ! $id && is_singular() ) {
		$h  = ak_bk_first_block_attrs( get_queried_object_id(), 'ak/page-header' );
		$id = 'video' === ( $h['mediaType'] ?? '' ) ? 0 : (int) ( $h['mediaId'] ?? 0 );
	}
	if ( ! $id ) {
		$id = ak_brand_seed_attachment( 'ak-share.jpg' );
	}
	if ( $id ) {
		$img = wp_get_attachment_image_src( $id, 'full' ); // The photo itself: a JPEG, which every social network accepts.
		if ( $img ) {
			return array( 'url' => $img[0], 'width' => (int) $img[1], 'height' => (int) $img[2] );
		}
	}
	return null;
}

/* Without an SEO plugin: the title and description written for Yoast still serve. */
add_filter(
	'pre_get_document_title',
	static function ( $title ) {
		if ( '' !== (string) $title || ak_brand_seo_plugin_active() || ! ( is_singular() || is_home() ) ) {
			return $title;
		}
		return esc_html( (string) get_post_meta( get_queried_object_id(), '_yoast_wpseo_title', true ) );
	}
);

add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( ak_brand_seo_plugin_active() ) {
			return $parts;
		}
		if ( is_front_page() ) {
			$parts['title']   = ak_brand_studio( 'name' );
			$parts['tagline'] = ak_brand_studio( 'tagline' );
		} elseif ( is_post_type_archive( 'ak_project' ) ) {
			$parts['title'] = __( 'Work', 'ak-brand-core' );
		}
		return $parts;
	}
);

add_action(
	'wp_head',
	static function () {
		if ( ak_brand_seo_plugin_active() || is_404() || is_search() ) {
			return;
		}
		$desc  = ak_brand_seo_description();
		$title = wp_get_document_title();
		$url   = is_singular() ? get_permalink() : ( is_front_page() ? home_url( '/' ) : ( is_post_type_archive( 'ak_project' ) ? get_post_type_archive_link( 'ak_project' ) : '' ) );
		if ( ( is_home() && ! is_front_page() ) || is_category() || is_tag() || is_tax() ) {
			$url = get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false ); // WordPress itself names an address only for single pages.
			$url = strtok( $url, '?' );
			echo "\n" . '<link rel="canonical" href="' . esc_url( $url ) . '">';
		}
		$img   = ak_brand_seo_image();
		echo "\n" . '<meta name="description" content="' . esc_attr( wp_html_excerpt( $desc, 300, '…' ) ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( ak_brand_studio( 'name' ) ) . '">' . "\n";
		echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( wp_html_excerpt( $desc, 300, '…' ) ) . '">' . "\n";
		echo '<meta property="og:locale" content="en_GB">' . "\n";
		if ( $url ) {
			echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		}
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img['url'] ) . '">' . "\n";
			echo '<meta property="og:image:width" content="' . (int) $img['width'] . '">' . "\n";
			echo '<meta property="og:image:height" content="' . (int) $img['height'] . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		if ( is_singular( 'post' ) ) {
			echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c' ) ) . '">' . "\n";
		}
	},
	2
);

/**
 * Where the studio works, for search engines: Settings → AK Studio, one place per line.
 *
 * @return array<int,array<string,string>>
 */
function ak_brand_area_served(): array {
	return array_map( static fn( $place ) => array( '@type' => 'Place', 'name' => $place ), array_values( array_filter( array_map( trim(...), preg_split( '/\R/', ak_brand_studio( 'area' ) ) ) ) ) );
}

/**
 * Structured data graph for the current view.
 *
 * @return array<int,array<string,mixed>>
 */
function ak_brand_schema_graph(): array {
	$home  = home_url( '/' );
	$orgid = $home . '#organization';
	$same  = array_values( array_filter( array( ak_brand_studio( 'instagram' ), ak_brand_studio( 'linkedin' ), ak_brand_studio( 'facebook' ), ak_brand_studio( 'tiktok' ) ) ) );
	$org   = array(
		'@type'       => 'Organization',
		'@id'         => $orgid,
		'name'        => ak_brand_studio( 'name' ),
		'url'         => $home,
		'email'       => ak_brand_studio( 'email' ),
		'description' => ak_brand_studio( 'description' ),
		'address'     => array( '@type' => 'PostalAddress', 'addressLocality' => ak_brand_studio( 'city' ), 'addressCountry' => 'GB' ),
		'areaServed'  => ak_brand_area_served(),
		'knowsAbout'  => array_values( array_map( ak_brand_short_title(...), ak_brand_service_pages() ) ),
	);
	foreach ( preg_split( '/\R/', ak_brand_studio( 'founders' ) ) as $line ) {
		[ $name, $role ] = array_map( trim(...), array_pad( explode( '|', $line, 2 ), 2, '' ) );
		if ( '' !== $name ) {
			$org['founder'][] = array_filter( array( '@type' => 'Person', 'name' => $name, 'jobTitle' => $role ) );
		}
	}
	foreach ( preg_split( '/\R/', ak_brand_studio( 'own' ) ) as $line ) {
		[ $name, $url ] = array_map( trim(...), array_pad( explode( '|', $line, 2 ), 2, '' ) );
		if ( '' !== $name ) {
			$org['brand'][] = array_filter( array( '@type' => 'Brand', 'name' => $name, 'url' => esc_url_raw( $url ) ) );
		}
	}
	if ( ak_brand_studio( 'phone' ) ) {
		$org['telephone'] = ak_brand_studio( 'phone' );
	}
	if ( ak_brand_studio( 'legal_name' ) ) {
		$org['legalName'] = ak_brand_studio( 'legal_name' );
	}
	if ( $same ) {
		$org['sameAs'] = $same;
	}
	if ( has_site_icon() ) {
		$org['logo'] = get_site_icon_url( 512 );
	}
	$graph = array(
		$org,
		array(
			'@type'     => 'WebSite',
			'@id'       => $home . '#website',
			'url'       => $home,
			'name'      => ak_brand_studio( 'name' ),
			'publisher' => array( '@id' => $orgid ),
			'inLanguage' => 'en-GB',
		),
	);

	$services = get_page_by_path( 'services' );
	if ( is_page() && $services && (int) wp_get_post_parent_id( get_queried_object_id() ) === (int) $services->ID ) {
		$graph[] = array(
			'@type'       => 'Service',
			'@id'         => get_permalink() . '#service',
			'name'        => get_the_title(),
			'serviceType' => get_the_title(),
			'description' => ak_brand_seo_description(),
			'url'         => get_permalink(),
			'provider'    => array( '@id' => $orgid ),
			'areaServed'  => ak_brand_area_served(),
		);
	}

	// The season to come, on its own page only (the home page shows the same one).
	$next = is_page() && ! is_front_page() ? ak_brand_next_event( get_queried_object_id() ) : array();
	if ( $next ) {
		$img     = (int) ( $next['imageId'] ?? 0 ) ? wp_get_attachment_image_url( (int) $next['imageId'], 'full' ) : '';
		$graph[] = array_filter(
			array(
				'@type'               => 'Event',
				'name'                => trim( wp_strip_all_tags( ( $next['label'] ?? '' ) . ' ' . $next['title'] ) ),
				'description'         => wp_strip_all_tags( (string) ( $next['note'] ?? '' ) ),
				'startDate'           => $next['date'],
				'eventStatus'         => 'https://schema.org/EventScheduled',
				'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
				'location'            => array(
					'@type'   => 'Place',
					'name'    => wp_strip_all_tags( (string) ( $next['venue'] ?? '' ) ),
					'address' => wp_strip_all_tags( (string) ( ( $next['address'] ?? '' ) ?: ( $next['venue'] ?? '' ) ) ),
				),
				'image'               => $img,
				'organizer'           => array( '@id' => $orgid ),
				'url'                 => get_permalink(),
			)
		);
	}

	if ( is_singular( 'ak_project' ) ) {
		$p   = ak_brand_project();
		$img = ak_brand_seo_image();
		if ( $p['date'] ) {
			$event = array(
				'@type'               => 'Event',
				'name'                => get_the_title(),
				'description'         => ak_brand_seo_description(),
				'startDate'           => $p['date'],
				'eventStatus'         => 'https://schema.org/EventScheduled',
				'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
				'location'            => array(
					'@type'   => 'Place',
					'name'    => $p['location'],
					'address' => array( '@type' => 'PostalAddress', 'addressLocality' => $p['location'], 'addressCountry' => 'London' === $p['location'] ? 'GB' : 'UA' ),
				),
				'organizer'           => array( '@id' => $orgid ),
				'url'                 => get_permalink(),
			);
			if ( $img ) {
				$event['image'] = $img['url'];
			}
			$graph[] = $event;
		} else {
			$graph[] = array(
				'@type'       => 'CreativeWork',
				'@id'         => get_permalink() . '#project',
				'name'        => get_the_title(),
				'description' => ak_brand_seo_description(),
				'url'         => get_permalink(),
				'creator'     => array( '@id' => $orgid ),
				'image'       => $img['url'] ?? null,
			);
		}
	}

	if ( is_singular( 'post' ) ) {
		$img     = ak_brand_seo_image();
		$graph[] = array(
			'@type'         => 'BlogPosting',
			'headline'      => get_the_title(),
			'description'   => ak_brand_seo_description(),
			'datePublished' => get_the_date( 'c' ),
			'dateModified'  => get_the_modified_date( 'c' ),
			'url'           => get_permalink(),
			'author'        => array( '@id' => $orgid ),
			'publisher'     => array( '@id' => $orgid ),
			'image'         => $img['url'] ?? null,
			'inLanguage'    => 'en-GB',
		);
	}

	return (array) apply_filters( 'ak_brand_schema_graph', $graph );
}

/**
 * The Event block of a page, typed there or shared, while its day is still ahead.
 *
 * @return array<string,mixed>
 */
function ak_brand_next_event( int $post_id ): array {
	$blocks = post_password_required( $post_id ) ? array() : parse_blocks( (string) get_post_field( 'post_content', $post_id ) );
	foreach ( $blocks as $block ) {
		if ( 'core/block' === $block['blockName'] && (int) ( $block['attrs']['ref'] ?? 0 ) === ak_brand_pattern_id( 'event' ) ) {
			$block = parse_blocks( (string) get_post_field( 'post_content', ak_brand_pattern_id( 'event' ) ) )[0] ?? $block;
		}
		if ( 'ak/event' === $block['blockName'] ) {
			$a = $block['attrs'];
			return ! empty( $a['title'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $a['date'] ?? '' ) ) && $a['date'] >= current_time( 'Y-m-d' ) ? $a : array();
		}
	}
	return array();
}

add_action(
	'wp_head',
	static function () {
		if ( ak_brand_seo_plugin_active() || is_404() ) {
			return;
		}
		$data = array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( ak_brand_schema_graph() ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
	},
	3
);

/* Sitemaps: no author pages (they would publish the admin login name), and no
   discipline listing, which has no address of its own. */
add_filter(
	'wp_sitemaps_add_provider',
	static fn( $provider, $name ) => 'users' === $name ? false : $provider,
	10,
	2
);
add_filter(
	'wp_sitemaps_taxonomies',
	static function ( $taxonomies ) {
		unset( $taxonomies['ak_capability'] );
		return $taxonomies;
	}
);

/* ── When Yoast SEO runs the site's search data ─────────────────────────
   Yoast keeps control, and gets the studio's own text where a page has
   nothing set in Yoast: the description (each page's excerpt), the home
   page title, a share image, and the Service and Event data. */

add_filter(
	'wpseo_metadesc',
	static fn( $desc ) => '' !== trim( (string) $desc ) || is_404() || is_search() ? $desc : wp_html_excerpt( ak_brand_seo_description(), 300, '…' )
);

/**
 * The home page title, unless one is set for it in Yoast.
 */
function ak_brand_yoast_front_title( mixed $title ): mixed {
	if ( ! is_front_page() ) {
		return $title;
	}
	$front = (int) get_option( 'page_on_front' );
	if ( $front && '' !== (string) get_post_meta( $front, '_yoast_wpseo_title', true ) ) {
		return $title;
	}
	return ak_brand_studio( 'name' ) . ' — ' . ak_brand_studio( 'tagline' );
}
add_filter( 'wpseo_title', 'ak_brand_yoast_front_title' );
add_filter( 'wpseo_opengraph_title', 'ak_brand_yoast_front_title' );

add_action(
	'wpseo_add_opengraph_images',
	static function ( $images ) {
		$img = $images->has_images() ? null : ak_brand_seo_image();
		if ( $img ) {
			$images->add_image_by_url( $img['url'] );
		}
	}
);

add_filter(
	'wpseo_schema_graph',
	static function ( $graph, $context = null ) {
		if ( ! is_array( $graph ) || is_404() ) {
			return $graph;
		}
		foreach ( ak_brand_schema_graph() as $piece ) {
			if ( in_array( $piece['@type'] ?? '', array( 'Service', 'Event', 'CreativeWork' ), true ) ) {
				$graph[] = array_filter( $piece );
			}
		}
		// An entry signed with a sign-in name is signed by the studio instead, on its page and in the API.
		$about  = $context->indexable ?? null;
		$author = is_singular( 'post' ) ? (int) get_queried_object()->post_author : ( 'post' === ( $about->object_type ?? '' ) ? (int) get_post_field( 'post_author', (int) $about->object_id ) : 0 );
		if ( $author && ak_brand_signs_itself( $author ) ) {
			$org   = array( '@id' => home_url( '/' ) . '#organization' );
			$graph = array_values( array_filter( $graph, static fn( $piece ) => ! in_array( 'Person', (array) ( $piece['@type'] ?? '' ), true ) ) );
			foreach ( $graph as $i => $piece ) {
				if ( isset( $piece['author'] ) ) {
					$graph[ $i ]['author'] = $org;
				}
			}
		}
		// A person who signs with their own name: without the address made of their sign-in name and the picture made of their e-mail.
		foreach ( $graph as $i => $piece ) {
			if ( in_array( 'Person', (array) ( $piece['@type'] ?? '' ), true ) ) {
				if ( str_contains( (string) ( $piece['url'] ?? '' ), '/author/' ) ) {
					unset( $graph[ $i ]['url'] );
				}
				if ( str_contains( (string) wp_json_encode( $piece['image'] ?? '' ), 'gravatar.com' ) ) {
					unset( $graph[ $i ]['image'] );
				}
			}
		}
		return $graph;
	},
	10,
	2
);

/* Yoast's own card of the studio, completed: founders, own brands, services, city and where it works. */
add_filter(
	'wpseo_schema_organization',
	static function ( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}
		$own = ak_brand_schema_graph()[0];
		return $data + array_filter( array_intersect_key( $own, array_flip( array( 'founder', 'brand', 'areaServed', 'knowsAbout', 'address', 'email', 'telephone', 'sameAs' ) ) ) );
	}
);

/* Breadcrumbs in search results: Home → Work → project and Home → Journal → category, not Home → project. */
add_filter(
	'wpseo_breadcrumb_links',
	static function ( $crumbs ) {
		if ( ! is_array( $crumbs ) || ! $crumbs ) {
			return $crumbs;
		}
		$above = is_singular( 'ak_project' ) || is_tax( 'ak_project_type' ) ? get_page_by_path( 'work' ) : null;
		if ( is_category() || is_tag() ) {
			$above = get_post( (int) get_option( 'page_for_posts' ) );
		}
		if ( $above && 'publish' === $above->post_status && ! in_array( $above->ID, array_column( $crumbs, 'id' ), true ) ) {
			array_splice( $crumbs, count( $crumbs ) > 1 ? 1 : 0, 0, array( array( 'url' => (string) get_permalink( $above ), 'text' => get_the_title( $above ), 'id' => $above->ID ) ) );
		}
		return $crumbs;
	}
);

/* Yoast's sitemap: no internal groupings without pages of their own, no authors. */
add_filter( 'wpseo_sitemap_exclude_taxonomy', static fn( $exclude, $taxonomy ) => in_array( $taxonomy, array( 'ak_capability', 'ak_relationship' ), true ) ? true : $exclude, 10, 2 );
add_filter( 'wpseo_sitemap_exclude_author', static fn() => array() );

/* …and with every photo of a page: Yoast finds only those written as plain images, not the ones inside the studio's blocks and shared texts. */
add_filter(
	'wpseo_sitemap_urlimages',
	static function ( $images, $post_id ) {
		$content = (string) get_post_field( 'post_content', $post_id );
		if ( preg_match_all( '/<!-- wp:block \{"ref":(\d+)/', $content, $shared ) ) {
			$content .= implode( '', array_map( static fn( $id ) => (string) get_post_field( 'post_content', (int) $id ), $shared[1] ) );
		}
		$ids = array_unique( array_filter( array_map( absint( ... ), ak_brand_ids_in( $content ) ) ) );
		ak_brand_prime( $ids );
		$known = array_column( $images, 'src' );
		foreach ( $ids as $id ) {
			$src = wp_attachment_is_image( $id ) ? (string) wp_get_attachment_url( $id ) : '';
			if ( '' !== $src && ! in_array( $src, $known, true ) ) {
				$known[]  = $src;
				$images[] = array( 'src' => $src );
			}
		}
		return $images;
	},
	10,
	2
);

/* Details changed in Settings → AK Studio follow into Yoast, unless Yoast has been given a different one by hand. */
add_action(
	'update_option_akbrand_studio',
	static function ( $old, $new ) {
		$defaults = ak_brand_studio_defaults();
		$value    = static fn( $from, string $key ): string => (string) ( ( is_array( $from ) ? $from[ $key ] ?? '' : '' ) ?: $defaults[ $key ] );
		$company  = static fn( $from ): string => $value( $from, 'legal_name' ) ?: $value( $from, 'name' );
		$pairs    = array(
			'wpseo_titles' => array( 'website_name' => 'name', 'org-description' => 'description', 'org-email' => 'email', 'org-phone' => 'phone' ),
			'wpseo_social' => array( 'facebook_site' => 'facebook', 'instagram_url' => 'instagram', 'linkedin_url' => 'linkedin' ),
		);
		foreach ( $pairs as $option => $fields ) {
			$yoast = get_option( $option );
			if ( ! defined( 'WPSEO_VERSION' ) || ! is_array( $yoast ) ) {
				continue;
			}
			$now = $yoast;
			foreach ( $fields as $theirs => $ours ) {
				if ( in_array( (string) ( $now[ $theirs ] ?? '' ), array( '', $value( $old, $ours ) ), true ) ) {
					$now[ $theirs ] = $value( $new, $ours );
				}
			}
			if ( 'wpseo_titles' === $option && in_array( (string) ( $now['company_name'] ?? '' ), array( '', $company( $old ) ), true ) ) {
				$now['company_name'] = $company( $new );
			}
			if ( 'wpseo_social' === $option ) {
				$others                   = array_diff( (array) ( $now['other_social_urls'] ?? array() ), array( $value( $old, 'tiktok' ), '' ) );
				$now['other_social_urls'] = array_values( array_unique( array_filter( array( ...$others, $value( $new, 'tiktok' ) ) ) ) );
			}
			if ( $now !== $yoast ) {
				update_option( $option, $now );
			}
		}
	},
	10,
	2
);

/* ── Names ───────────────────────────────────────────────────────────────
   Entries are signed with the name in the author's profile. Where that is
   still the sign-in name, or the author is gone, the studio signs instead,
   everywhere it shows. */

function ak_brand_signs_itself( int $user_id ): bool {
	$user = $user_id ? get_userdata( $user_id ) : false;
	return ! $user || in_array( mb_strtolower( $user->display_name ), array( mb_strtolower( $user->user_login ), mb_strtolower( $user->user_nicename ) ), true );
}

add_filter(
	'get_the_author_display_name',
	static fn( $name, $user_id = 0 ) => ! is_admin() && ak_brand_signs_itself( (int) $user_id ) ? ak_brand_studio( 'name' ) : $name,
	10,
	2
);
add_filter(
	'the_author',
	static function ( $name ) {
		$post = get_post();
		return ! is_admin() && $post && ak_brand_signs_itself( (int) $post->post_author ) ? ak_brand_studio( 'name' ) : $name;
	}
);
add_filter(
	'wpseo_meta_author',
	static fn( $name, $presentation = null ) => ak_brand_signs_itself( (int) ( $presentation->source->post_author ?? 0 ) ) ? ak_brand_studio( 'name' ) : $name,
	10,
	2
);
add_filter(
	'oembed_response_data',
	static function ( $data, $post ) {
		if ( ak_brand_signs_itself( (int) $post->post_author ) ) {
			$data['author_name'] = ak_brand_studio( 'name' );
		}
		$data['author_url'] = home_url( '/' );
		return $data;
	},
	20,
	2
);

/* The list of the site's users is for the people who work on it. */
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

/* There are no author pages: home, before WordPress can turn a number into a name. */
add_action(
	'template_redirect',
	static function () {
		if ( is_author() || '' !== (string) get_query_var( 'author' ) || '' !== (string) get_query_var( 'author_name' ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	0
);

/* The two groupings kept for the studio's own use stay out of search results; Yoast is told the same in its settings. */
add_filter(
	'wp_robots',
	static fn( $robots ) => is_tax( array( 'ak_capability', 'ak_relationship' ) ) ? array( 'noindex' => true, 'follow' => true ) : $robots,
	20
);

/* One feed, of the journal: comments are closed, so their feeds are always empty. And no tags that only describe WordPress itself. */
add_filter( 'feed_links_show_comments_feed', '__return_false' );
add_filter( 'feed_links_extra_show_post_comments_feed', '__return_false' );
add_filter( 'feed_links_extra_show_author_feed', '__return_false' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
add_filter( 'the_generator', '__return_empty_string' );
