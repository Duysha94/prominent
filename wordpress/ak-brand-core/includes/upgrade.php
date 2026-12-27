<?php
/**
 * What an update changes in the database: once, in the dashboard, after the
 * plugin's files have been replaced. Pages keep every edit made to them — a
 * sentence is changed only where it still reads exactly as it was shipped,
 * and each change leaves a revision to go back to.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	static function () {
		if ( get_option( 'akbrand_core_version' ) === AK_BRAND_CORE_VERSION || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		ak_brand_upgrade();
	}
);

/**
 * Bring the site's content up to this version. Safe to run again.
 *
 * @return string[] What was done.
 */
function ak_brand_upgrade(): array {
	$lock = (int) get_option( 'akbrand_upgrade_lock' );
	if ( $lock > time() - 5 * MINUTE_IN_SECONDS ) {
		return array();
	}
	update_option( 'akbrand_upgrade_lock', time(), false );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- not allowed on some hosts.
	}
	kses_remove_filters(); // The blocks written here are the plugin's own.
	$log = array();
	try {
		$log = array_merge( ak_brand_upgrade_founders_photo(), ak_brand_upgrade_patterns(), ak_brand_upgrade_films(), ak_brand_upgrade_journal(), ak_brand_upgrade_dates(), ak_brand_upgrade_season(), ak_brand_upgrade_founders(), ak_brand_upgrade_case(), ak_brand_upgrade_statement(), ak_brand_upgrade_reel(), ak_brand_upgrade_showreel(), ak_brand_upgrade_look(), ak_brand_upgrade_instagram(), ak_brand_upgrade_own(), ak_brand_upgrade_covers(), ak_brand_upgrade_reach(), ak_brand_upgrade_texts(), ak_brand_seo_run() );
		if ( '' !== (string) ak_brand_studio( 'shots_source' ) && ! wp_next_scheduled( 'ak_brand_shots_more' ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'ak_brand_shots_more' ); // Fresh pictures of the websites at once, not tomorrow.
		}
		wp_set_option_autoload( 'akbrand_patterns', true ); // Every page needs it.
		update_option( 'akbrand_core_version', AK_BRAND_CORE_VERSION );
		if ( $log ) {
			update_option( 'akbrand_upgrade_log', $log, false );
		}
	} catch ( Throwable $e ) {
		$log[] = 'Stopped: ' . $e->getMessage();
	}
	kses_init();
	delete_option( 'akbrand_upgrade_lock' );
	return $log;
}

/* Say once what the update did. */
add_action(
	'admin_notices',
	static function () {
		$log = get_option( 'akbrand_upgrade_log' );
		if ( ! is_array( $log ) || ! $log || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html( sprintf( /* translators: %s: version */ __( 'AK Brand Core %s is ready.', 'ak-brand-core' ), AK_BRAND_CORE_VERSION ) ) . '</strong></p><ul class="ul-disc">';
		foreach ( $log as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul></div>';
		delete_option( 'akbrand_upgrade_log' );
	}
);

/**
 * Save new content, keeping the record of whether someone has edited the page since it was installed.
 */
function ak_brand_upgrade_save( WP_Post $post, array $changes ): bool {
	$stamp   = static fn( WP_Post $p ): string => md5( $p->post_content . '|' . $p->post_excerpt . '|' . $p->post_title );
	$as_made = (string) get_post_meta( $post->ID, '_ak_seed_hash', true ) === $stamp( $post );
	$changes = array_filter( $changes, static fn( $v, $k ) => $post->$k !== $v, ARRAY_FILTER_USE_BOTH );
	if ( ! $changes || is_wp_error( wp_update_post( wp_slash( array( 'ID' => $post->ID ) + $changes ), true ) ) ) {
		return false;
	}
	if ( $as_made ) {
		update_post_meta( $post->ID, '_ak_seed_hash', $stamp( get_post( $post->ID ) ) );
	}
	return true;
}

/**
 * Pages, projects, entries and patterns whose content contains a string.
 *
 * @return WP_Post[]
 */
function ak_brand_upgrade_find( string $needle ): array {
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('page','post','ak_project','wp_block') AND post_status NOT IN ('trash','auto-draft') AND ( post_content LIKE %s OR post_excerpt LIKE %s )", '%' . $wpdb->esc_like( $needle ) . '%', '%' . $wpdb->esc_like( $needle ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return array_values( array_filter( array_map( get_post(...), $ids ) ) );
}

/**
 * @return string[]
 */
function ak_brand_upgrade_patterns(): array {
	$made = count( preg_grep( '/: created$/', ak_brand_install_patterns() ) );
	return $made ? array( sprintf( 'Texts that used to be in the theme are now blocks you can edit (%d). They are listed in Settings → AK Studio.', $made ) ) : array();
}

/**
 * Films of the first screen: from the theme's folder to the media library.
 * They stay in the theme only until it is updated too; where that has already
 * happened, the longer films in the library take their place.
 *
 * @return string[]
 */
function ak_brand_upgrade_films(): array {
	$folder = '/themes/ak-studio/assets/media/';
	$posts  = ak_brand_upgrade_find( $folder );
	if ( ! $posts ) {
		return array();
	}
	$known = array( // The film in the theme => its name in the library, and what to use when the file is gone.
		'lfd-s7-campaign'  => array( 'lfd-s7-campaign', 'lfd-s7-campaign-film' ),
		'lfd-s7-runway'    => array( 'lfd-s7-runway', 'lfd-s6-runway-loop' ),
		'ofd-s31-campaign' => array( 'ofd-s31-campaign-loop', 'ofd-s31-campaign-loop' ),
		'lfd-westminster'  => array( 'lfd-westminster', 'lfd-westminster-film' ),
	);
	$source  = get_theme_root() . '/ak-studio/assets/media/';
	$missing = 0;
	$find    = static function ( string $url ) use ( $known, $source, $folder, &$missing ): ?array {
		if ( ! preg_match( '#' . preg_quote( $folder, '#' ) . '([\w-]+?)(-sm)?\.(mp4|jpg)$#', $url, $m ) || ! isset( $known[ $m[1] ] ) ) {
			return null;
		}
		$tail = $m[2] . '.' . $m[3];
		$id   = ak_brand_import_file( $source . $m[1] . $tail, $known[ $m[1] ][0] . $tail );
		if ( ! $id ) {
			++$missing;
			$id = '' === $m[2] ? ak_brand_seed_attachment( $known[ $m[1] ][1] . $tail ) : 0;
			if ( ! $id && '' === $m[2] ) {
				return null;
			}
		}
		return array( $id, $id ? (string) wp_get_attachment_url( $id ) : '' );
	};
	$moved = 0;
	foreach ( $posts as $post ) {
		$content = (string) preg_replace_callback(
			'#(<!-- wp:ak/hero )(\{.*?\})( /-->)#s',
			static function ( $m ) use ( $find, &$moved ) {
				$attrs = json_decode( $m[2], true );
				if ( ! is_array( $attrs ) ) {
					return $m[0];
				}
				foreach ( (array) ( $attrs['clips'] ?? array() ) as $i => $clip ) {
					foreach ( array( 'video', 'videoSm', 'poster' ) as $field ) {
						$new = $find( (string) ( $clip[ $field ] ?? '' ) );
						if ( $new ) {
							$attrs['clips'][ $i ][ $field ]          = $new[1];
							$attrs['clips'][ $i ][ $field . 'Id' ] = $new[0];
							++$moved;
						}
					}
				}
				return $m[1] . serialize_block_attributes( $attrs ) . $m[3];
			},
			$post->post_content
		);
		// The same files used anywhere else on the page.
		$content = (string) preg_replace_callback(
			'#https?://[^"\'\s\\\\]+' . preg_quote( $folder, '#' ) . '[\w-]+\.(?:mp4|jpg)#',
			static function ( $m ) use ( $find ) {
				$new = $find( $m[0] );
				return $new && $new[1] ? $new[1] : $m[0];
			},
			$content
		);
		ak_brand_upgrade_save( $post, array( 'post_content' => $content ) );
	}
	$log = $moved ? array( 'The films of the first screen moved from the theme to the media library.' ) : array();
	if ( $missing ) {
		$log[] = 'The theme was updated before this plugin, so some short films were gone and the first screen now plays the longer ones from the library. You can choose others in the Home page’s first block.';
	}
	return $log;
}

/**
 * The list of entries on the Journal page becomes a block, so its words can be edited there.
 *
 * @return string[]
 */
function ak_brand_upgrade_journal(): array {
	$page = get_post( (int) get_option( 'page_for_posts' ) );
	if ( ! $page || 'page' !== $page->post_type || '' === trim( $page->post_content ) || has_block( 'ak/listing', $page ) ) {
		return array();
	}
	$done = ak_brand_upgrade_save( $page, array( 'post_content' => rtrim( $page->post_content ) . "\n\n" . ak_b_section( ak_b_ak( 'listing' ) ) ) );
	return $done ? array( 'The list of entries on the Journal page is now a block with its own texts.' ) : array();
}

/**
 * Sentences that announced November 2026, now that it has happened. Shipped wording => new wording.
 *
 * @return array<string,string>
 */
function ak_brand_upgrade_sentences(): array {
	return array(
		'the runway platform our studio manages, returns with twelve fashion voices.' => 'the runway platform our studio manages, brought twelve fashion voices to Porchester Hall.',
		'— takes place on 8 November 2026 at the historic Porchester Hall' => '— took place on 8 November 2026 at the historic Porchester Hall',
		'Sterling Law is the season’s exclusive partner' => 'Sterling Law was the season’s exclusive partner',
		'Season 33 takes place on 6–8 November 2026' => 'Season 33 took place on 6–8 November 2026',
		'On 8 November London Fashion Day, the platform our studio manages, moves to a 1929 hall in Westminster' => 'On 8 November London Fashion Day, the platform our studio manages, moved to a 1929 hall in Westminster',
		'— LFD Season 8 — takes place on Sunday 8 November 2026' => '— LFD Season 8 — took place on Sunday 8 November 2026',
		'The day opens with LCCA students' => 'The day opened with LCCA students',
		'Guests choose their shows and request tickets on the <a href="https://londonfashionday.co.uk/guest-registration/">official guest registration page</a>.' => 'Registration for new seasons is on the <a href="https://londonfashionday.co.uk/">London Fashion Day website</a>.',
	);
}

/**
 * @return string[]
 */
function ak_brand_upgrade_dates(): array {
	if ( current_time( 'Y-m-d' ) <= '2026-11-08' ) {
		return array();
	}
	$titles = ak_brand_upgrade_words( ak_brand_upgrade_sentences() );

	// The search description of the journal entry about the season.
	$old  = 'LFD Season 8: London Fashion Day returns to Porchester Hall on 8 November 2026 with twelve fashion voices, the PAST. PRESENT. NEXT. concept and tickets.';
	$new  = 'LFD Season 8: London Fashion Day at Porchester Hall on 8 November 2026 — twelve fashion voices and the PAST. PRESENT. NEXT. concept.';
	ak_brand_upgrade_metadesc( $old, $new );
	return $titles ? array( 'Sentences that still announced the November 2026 seasons are now in the past tense on: ' . implode( ', ', $titles ) . '. The previous wording is in each page’s revisions.' ) : array();
}

/**
 * Replace sentences wherever they still read as shipped.
 *
 * @param array<string,string> $pairs Shipped wording => new wording.
 * @return string[] Titles of what was changed.
 */
function ak_brand_upgrade_words( array $pairs ): array {
	$posts = array();
	foreach ( array_keys( $pairs ) as $old ) {
		foreach ( ak_brand_upgrade_find( $old ) as $post ) {
			$posts[ $post->ID ] = $post;
		}
	}
	$titles = array();
	foreach ( $posts as $post ) {
		// A new wording that begins with the old one must not be added to itself.
		$todo = array_filter( $pairs, static fn( $new, $old ) => ! str_contains( $new, $old ) || ! str_contains( $post->post_content . $post->post_excerpt, $new ), ARRAY_FILTER_USE_BOTH );
		if ( $todo && ak_brand_upgrade_save( $post, array( 'post_content' => strtr( $post->post_content, $todo ), 'post_excerpt' => strtr( $post->post_excerpt, $todo ) ) ) ) {
			$titles[] = $post->post_title;
		}
	}
	return $titles;
}

/** The same for a search description. */
function ak_brand_upgrade_metadesc( string $old, string $new ): void {
	$with = get_posts( array( 'post_type' => array( 'page', 'post', 'ak_project' ), 'post_status' => 'any', 'numberposts' => 5, 'meta_key' => '_yoast_wpseo_metadesc', 'meta_value' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $with as $post ) {
		update_post_meta( $post->ID, '_yoast_wpseo_metadesc', $new );
		$seeded = get_post_meta( $post->ID, '_ak_seo_seed', true );
		if ( is_array( $seeded ) && isset( $seeded['metadesc'] ) ) {
			$seeded['metadesc'] = $new;
			update_post_meta( $post->ID, '_ak_seo_seed', $seeded );
		}
	}
}

/**
 * Season 8 has passed: where a page still shows it, the shared "Next season" takes its place.
 *
 * @return string[]
 */
function ak_brand_upgrade_season(): array {
	$ref   = ak_b_pattern( 'event' );
	$pages = array();
	foreach ( $ref && ak_brand_season_ahead() ? ak_brand_upgrade_find( '<!-- wp:ak/event ' ) : array() as $post ) {
		$content = (string) preg_replace_callback(
			'#<!-- wp:ak/event (\{.*?\}) /-->\n*#s',
			static function ( $m ) use ( $ref ) {
				$a = json_decode( $m[1], true );
				return is_array( $a ) && '2026-11-08' === ( $a['date'] ?? '' ) ? $ref : $m[0];
			},
			$post->post_content
		);
		if ( ak_brand_upgrade_save( $post, array( 'post_content' => $content ) ) ) {
			$pages[] = $post->post_title;
		}
	}
	return $pages ? array( 'Season 9 of London Fashion Day, 25 April 2027, is now on: ' . implode( ', ', $pages ) . '. It is one shared text — “Next season” in Settings → AK Studio — so the next change is made once.' ) : array();
}

/**
 * A place for one photograph of the founders, above their names on Home and Studio.
 *
 * @return string[]
 */
function ak_brand_upgrade_founders(): array {
	$id   = ak_brand_pattern_id( 'founders' );
	$ref  = ak_b_pattern( 'founders' );
	$done = 0;
	foreach ( $id ? ak_brand_upgrade_find( 'is-style-founder' ) : array() as $post ) {
		$text = $post->post_content;
		$cols = strrpos( substr( $text, 0, (int) strpos( $text, 'is-style-founder' ) ), '<!-- wp:columns' );
		if ( 'page' === $post->post_type && false !== $cols && ! str_contains( $text, '{"ref":' . $id . '}' ) ) {
			$done += (int) ak_brand_upgrade_save( $post, array( 'post_content' => substr( $text, 0, $cols ) . $ref . substr( $text, $cols ) ) );
		}
	}
	return $done ? array( 'Home and Studio have a place for one photograph of the founders: Settings → AK Studio → “Founders’ photograph”. Until it is chosen, the letters stay.' ) : array();
}

/**
 * The photograph itself, unless one has been chosen already.
 *
 * @return string[]
 */
function ak_brand_upgrade_founders_photo(): array {
	$post = get_post( ak_brand_pattern_id( 'founders' ) );
	if ( ! $post || get_option( 'akbrand_founders_photo' ) ) {
		return array();
	}
	update_option( 'akbrand_founders_photo', 1, false );
	$done = 0;
	$text = (string) preg_replace_callback(
		'#<!-- wp:ak/founders (\{.*?\} )?/-->#s',
		static function ( $m ) use ( &$done ) {
			$a = (array) json_decode( trim( $m[1] ?? '' ), true );
			if ( ! empty( $a['imageId'] ) || ! empty( $a['imageUrl'] ) ) {
				return $m[0];
			}
			$photo = ak_brand_founders_photo();
			$done  = $photo ? 1 : 0;
			return $photo ? rtrim( ak_b_ak( 'founders', $photo + $a ) ) : $m[0];
		},
		$post->post_content
	);
	return $done && ak_brand_upgrade_save( $post, array( 'post_content' => $text ) ) ? array( 'The photograph of the founders is on Home and Studio. To change it: Settings → AK Studio → “Founders’ photograph”.' ) : array();
}

/**
 * Projects get the block "Task, work, result" after their facts. It is not shown until it is filled in.
 *
 * @return string[]
 */
function ak_brand_upgrade_case(): array {
	$done = 0;
	foreach ( get_option( 'akbrand_case_added' ) ? array() : ak_brand_upgrade_find( '<!-- wp:ak/facts' ) as $post ) {
		if ( 'ak_project' !== $post->post_type || has_block( 'ak/case', $post ) ) {
			continue;
		}
		$text  = (string) preg_replace( '#<!-- wp:ak/facts (?:\{.*?\} )?/-->\n*#s', '$0' . ak_b_ak( 'case' ), $post->post_content, 1 );
		$done += (int) ak_brand_upgrade_save( $post, array( 'post_content' => $text ) );
	}
	update_option( 'akbrand_case_added', 1, false );
	return $done ? array( sprintf( 'Projects have a new block, “Task, work, result” (%d). Fill it in where you have the story and the numbers; visitors do not see it before that.', $done ) ) : array();
}

/**
 * The studio's reel on the Studio page, right after its heading. Once: removed, it stays removed.
 *
 * @return string[]
 */
function ak_brand_upgrade_reel(): array {
	$post = get_page_by_path( 'about' );
	if ( ! $post || get_option( 'akbrand_reel_added' ) ) {
		return array();
	}
	if ( preg_match( '#ak-studio-(?:film|reel|showreel)#', $post->post_content ) ) {
		update_option( 'akbrand_reel_added', 1, false ); // A new site has it from the start.
		return array();
	}
	$reel = ak_b_reel();
	if ( '' === $reel || ! preg_match( '#^\s*<!-- wp:ak/page-header (?:\{.*?\} )?/-->\s*#s', $post->post_content, $m ) ) {
		return array();
	}
	update_option( 'akbrand_reel_added', 1, false );
	$text = $m[0] . $reel . substr( $post->post_content, strlen( $m[0] ) );
	return ak_brand_upgrade_save( $post, array( 'post_content' => $text ) ) ? array( 'The Studio page opens with the studio’s reel, one minute without sound. To change it, open the page, select the film and choose Replace.' ) : array();
}

/**
 * The studio's reel in its present cut takes the place of the earlier ones (3.9 and 3.11). A film chosen by hand stays.
 *
 * @return string[] What was done.
 */
function ak_brand_upgrade_showreel(): array {
	$ours  = '#src="[^"]*/ak-studio-(?:show)?reel(?:-\d+)?\.mp4"#';
	$posts = array_filter( ak_brand_upgrade_find( 'ak-studio-' ), static fn( WP_Post $post ): bool => 1 === preg_match( $ours, $post->post_content ) );
	if ( ! $posts || ! preg_match( '#<!-- wp:video \{"id":(\d+).*?<video[^>]*? poster="([^"]+)"[^>]*? src="([^"]+)"#s', ak_b_reel(), $new ) ) {
		return array();
	}
	$done = 0;
	foreach ( $posts as $post ) {
		$text = (string) preg_replace_callback(
			'#<!-- wp:video (\{.*?\}) -->.*?<!-- /wp:video -->#s',
			static fn( array $m ): string => preg_match( $ours, $m[0] ) ? (string) preg_replace(
				array( '#^(<!-- wp:video \{[^>]*?"id":)\d+#', '#(src=")[^"]*/ak-studio-(?:show)?reel(?:-\d+)?\.mp4#', '#(poster=")[^"]*/ak-studio-(?:show)?reel(?:-\d+)?\.webp#' ),
				array( '${1}' . $new[1], '${1}' . $new[3], '${1}' . $new[2] ),
				$m[0]
			) : $m[0],
			$post->post_content
		);
		$done += (int) ( $text !== $post->post_content && ak_brand_upgrade_save( $post, array( 'post_content' => $text ) ) );
	}
	return $done ? array( 'The studio’s reel on the Studio page has white letters and the site’s own typeface. Its earlier cuts are still in the media library as “Ak studio reel” and “Ak studio showreel”; you can delete them.' ) : array();
}

/**
 * The site has one look again, the dark one: the cookie policy no longer names
 * what the switch used to keep in the browser, and its settings go.
 *
 * @return string[]
 */
function ak_brand_upgrade_look(): array {
	$saved = get_option( 'akbrand_studio' );
	$old   = array( 'look' => 1, 'w_to_light' => 1, 'w_to_dark' => 1 );
	if ( is_array( $saved ) && array_intersect_key( $saved, $old ) ) {
		update_option( 'akbrand_studio', array_diff_key( $saved, $old ) );
	}
	$post = get_page_by_path( 'cookie-policy' );
	if ( ! $post || ! str_contains( $post->post_content, '<code>ak-theme</code>' ) ) {
		return array();
	}
	$text = (string) preg_replace( '#<!-- wp:list-item -->\s*<li><code>ak-theme</code>(?:(?!</li>).)*</li>\s*<!-- /wp:list-item -->\s*#s', '', $post->post_content, 1 );
	$text = str_replace( 'Last updated 24 December 2026.', 'Last updated 27 December 2026.', $text );
	return $text !== $post->post_content && ak_brand_upgrade_save( $post, array( 'post_content' => $text ) ) ? array( 'The site has one look, the dark one. The Cookie Policy no longer mentions the light and dark switch.' ) : array();
}

/**
 * The studio's Instagram: the footer and the search data read it from
 * Settings → AK Studio, Yoast has a field of its own. Once, and an address
 * written there by hand stays.
 *
 * @return string[]
 */
function ak_brand_upgrade_instagram(): array {
	$url = ak_brand_studio( 'instagram' );
	if ( '' === $url || get_option( 'akbrand_instagram' ) ) {
		return array();
	}
	update_option( 'akbrand_instagram', 1, false );
	$yoast = get_option( 'wpseo_social' );
	if ( is_array( $yoast ) && empty( $yoast['instagram_url'] ) ) {
		$yoast['instagram_url'] = $url;
		update_option( 'wpseo_social', $yoast );
	}
	return array( sprintf( 'The studio’s Instagram, %s, is linked in the footer and passed to search engines. To change it, go to Settings → AK Studio.', $url ) );
}

/**
 * A photograph from a shoot beside “You bring the idea” on the home page,
 * where the letters A and K stood on their own. Once, and only if nobody has
 * put a picture there already.
 *
 * @return string[]
 */
function ak_brand_upgrade_statement(): array {
	$post  = get_post( (int) get_option( 'page_on_front' ) );
	$photo = ak_b_image( AK_BRAND_STATEMENT_PHOTO );
	if ( ! $post || '' === $photo || get_option( 'akbrand_statement_photo' ) ) {
		return array();
	}
	update_option( 'akbrand_statement_photo', 1, false );
	$text = (string) preg_replace_callback(
		'#(<!-- wp:group \{[^\n]*?is-style-statement[^\n]*? -->)(.*?)(</div>\s*<!-- /wp:group -->)#s',
		static fn( $m ) => preg_match( '#<!-- wp:(group|image|video|cover|media-text|gallery|columns)\b#', $m[2] ) ? $m[0] : $m[1] . rtrim( $m[2] ) . "\n\n" . rtrim( $photo ) . $m[3],
		$post->post_content,
		1
	);
	return ak_brand_upgrade_save( $post, array( 'post_content' => $text ) ) ? array( 'Home has a photograph beside “What we do”. To change it, open the page, select the photograph and choose Replace.' ) : array();
}

/**
 * The studio owns four projects, not two platforms: London Fashion Day, Odessa
 * Fashion Day, the label KEKA and PROMINENT Magazine. Once, and only where the
 * pages still read as shipped.
 *
 * @return string[]
 */
function ak_brand_upgrade_own(): array {
	if ( get_option( 'akbrand_own_added' ) ) {
		return array();
	}
	$own = array();
	foreach ( array( 'london-fashion-day', 'odessa-fashion-day', 'keka', 'prominent-magazine' ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'ak_project' );
		if ( $post && 'publish' === $post->post_status ) {
			$own[ $slug ] = $post;
		}
	}
	if ( count( $own ) < 4 ) {
		return array();
	}
	update_option( 'akbrand_own_added', 1, false );

	$titles = ak_brand_upgrade_words( ak_brand_upgrade_own_sentences() );
	foreach ( ak_brand_upgrade_own_descriptions() as $old => $new ) {
		ak_brand_upgrade_metadesc( $old, $new );
	}

	// The large cards on the Home page: the four, in this order.
	$ids = array_values( wp_list_pluck( $own, 'ID' ) );
	foreach ( ak_brand_upgrade_find( '"layout":"feature"' ) as $post ) {
		$content = (string) preg_replace_callback(
			'#<!-- wp:ak/work (\{.*?\}) /-->#s',
			static function ( $m ) use ( $ids ) {
				$a = json_decode( $m[1], true );
				if ( ! is_array( $a ) || 'feature' !== ( $a['layout'] ?? '' ) || 'platform' !== ( $a['types'] ?? '' ) || ! empty( $a['ids'] ) ) {
					return $m[0];
				}
				unset( $a['types'] );
				$a['ids']   = $ids;
				$a['count'] = count( $ids );
				return '<!-- wp:ak/work ' . serialize_block_attributes( $a ) . ' /-->';
			},
			$post->post_content
		);
		$content = str_replace( '>Platforms we manage</p>', '>Our own projects</p>', $content );
		if ( ak_brand_upgrade_save( $post, array( 'post_content' => $content ) ) ) {
			$titles[] = $post->post_title;
		}
	}

	// The list in the footer.
	$footer = get_post( ak_brand_pattern_id( 'footer' ) );
	if ( $footer && ! str_contains( $footer->post_content, 'keka.design' ) ) {
		$item    = static fn( string $name, string $url ): string => "\n\n<!-- wp:list-item -->\n<li><a href=\"{$url}\">{$name}</a></li>\n<!-- /wp:list-item -->";
		$content = (string) preg_replace( '#<li><a href="https://ofd\.org\.ua/"[^>]*>[^<]*</a></li>\s*<!-- /wp:list-item -->#', '$0' . $item( 'KEKA', 'https://keka.design/' ) . $item( 'PROMINENT Magazine', 'https://prominentmagazine.co.uk/' ), $footer->post_content, 1, $n );
		if ( $n && ak_brand_upgrade_save( $footer, array( 'post_content' => str_replace( '>Platforms we manage</p>', '>Our own projects</p>', $content ) ) ) ) {
			$titles[] = $footer->post_title;
		}
	}

	// Short facts for the cards, and PROMINENT among the brands on the Work page.
	$facts = array(
		'keka'               => array(
			array( 'Shown at' => 'London Fashion Day; Fashion For Freedom, Milan Fashion Week 2025', 'Our part' => 'Direction of positioning, campaigns and runway; website design and development' ),
			array( 'Collection' => 'TRACE', 'Sizing' => 'Unisex', 'Shown in' => '4 cities', 'Runways' => 'London Fashion Day; Fashion For Freedom, Milan; Georgia Fashion Week, Tbilisi; Odessa Fashion Day', 'Our part' => 'Our own label: positioning, campaigns, runway and website' ),
		),
		'prominent-magazine' => array(
			array( 'What' => 'London fashion and culture magazine', 'Our part' => 'Design, development and editorial platform' ),
			array( 'Home' => 'London', 'Sections' => '6', 'Covers' => 'Fashion & culture', 'Our part' => 'Our own magazine: design, development and editorial platform' ),
		),
	);
	foreach ( $facts as $slug => [ $was, $now ] ) {
		$post    = get_post( $own[ $slug ]->ID );
		$content = (string) preg_replace_callback(
			'#<!-- wp:ak/facts (\{.*?\}) /-->#s',
			static function ( $m ) use ( $was, $now ) {
				$a = json_decode( $m[1], true );
				if ( ! is_array( $a ) || wp_list_pluck( (array) ( $a['items'] ?? array() ), 'value', 'label' ) !== $was ) {
					return $m[0];
				}
				$a['items'] = array_map( static fn( $label, $value ) => array( 'label' => $label, 'value' => $value ), array_keys( $now ), $now );
				return '<!-- wp:ak/facts ' . serialize_block_attributes( $a ) . ' /-->';
			},
			$post->post_content
		);
		if ( ak_brand_upgrade_save( $post, array( 'post_content' => $content ) ) ) {
			$titles[] = $post->post_title;
		}
	}
	// KEKA's gallery ended with a collage of the previous website; a runway photograph stands there now.
	$photo = ak_brand_seed_attachment( 'lfd-s7-keka.jpg' );
	$keka  = get_post( $own['keka']->ID );
	if ( $photo && ! str_contains( $keka->post_content, 'wp-image-' . $photo . '"' ) ) {
		$large = (string) wp_get_attachment_image_url( $photo, 'large' );
		$block = sprintf(
			"<!-- wp:image {\"id\":%1\$d,\"sizeSlug\":\"large\",\"linkDestination\":\"media\"} -->\n<figure class=\"wp-block-image size-large\"><a href=\"%2\$s\"><img src=\"%3\$s\" alt=\"%4\$s\" class=\"wp-image-%1\$d\"/></a><figcaption class=\"wp-element-caption\">%5\$s</figcaption></figure>\n<!-- /wp:image -->",
			$photo,
			esc_url( (string) wp_get_attachment_url( $photo ) ),
			esc_url( $large ),
			esc_attr( (string) get_post_meta( $photo, '_wp_attachment_image_alt', true ) ),
			esc_html( wp_get_attachment_caption( $photo ) )
		);
		$content = (string) preg_replace_callback( '#<!-- wp:image (?:(?!<!-- /wp:image).)*?/web-keka-mobile[^"]*"(?:(?!<!-- /wp:image).)*<!-- /wp:image -->#s', static fn() => $block, $keka->post_content, 1 );
		if ( ak_brand_upgrade_save( $keka, array( 'post_content' => $content ) ) ) {
			$titles[] = $keka->post_title;
		}
	}
	if ( term_exists( 'brand', 'ak_project_type' ) ) {
		wp_set_object_terms( $own['prominent-magazine']->ID, 'brand', 'ak_project_type', true );
	}
	return $titles ? array( 'London Fashion Day, Odessa Fashion Day, KEKA and PROMINENT Magazine are now shown together as the studio’s own projects: ' . implode( ', ', array_unique( $titles ) ) . '. The previous wording is in each page’s revisions.' ) : array();
}

/**
 * @return array<string,string> Shipped wording => new wording.
 */
function ak_brand_upgrade_own_sentences(): array {
	return array(
		'The studio manages two runway platforms — London Fashion Day and Odessa Fashion Day: 8 seasons in London, 33 in Odesa and SUMMER WEEKEND by OFD since 2015. Every service we offer, we use there first.' => 'Two runway platforms, a fashion label and a magazine belong to the studio: London Fashion Day, Odessa Fashion Day, KEKA and PROMINENT. Every service we offer, we use there first.',
		'shoots and campaigns we have directed, and the runway platforms we manage.' => 'shoots and campaigns we have directed, and the runway platforms, fashion label and magazine we own.',
		'Websites we built, shoots we directed and runway platforms we manage — the work of AK Brand Development Studio.' => 'Websites we built, shoots we directed, and the runway platforms, fashion label and magazine we own — the work of AK Brand Development Studio.',
		'under one roof — and manages the runway platforms London Fashion Day and Odessa Fashion Day.' => 'under one roof — and has four projects of its own: the runway platforms <a href="/work/london-fashion-day/">London Fashion Day</a> and <a href="/work/odessa-fashion-day/">Odessa Fashion Day</a>, the fashion label <a href="/work/keka/">KEKA</a> and <a href="/work/prominent-magazine/">PROMINENT Magazine</a>.',
		'and the magazines PROMINENT, Fashion Frontier and COOL’BABA, whose websites we built.' => 'our own PROMINENT Magazine, and the magazines Fashion Frontier and COOL’BABA, whose websites we built.',
		'eight seasons since 2023, managed by the studio.' => 'eight seasons since 2023, owned and managed by the studio.',
		'a summer edition since 2015, managed by the studio.' => 'a summer edition since 2015, owned and managed by the studio.',
		'A label that ignores gender, age and convention — on the runway in London and Milan, and being developed for the international market.' => 'Our own fashion label, beyond gender, age and convention — on the runway in London, Milan, Tbilisi and Odesa.',
		'KEKA is a fashion label with a philosophy that goes beyond gender, age and traditional norms.' => 'KEKA is the studio’s own fashion label, with a philosophy that goes beyond gender, age and traditional norms.',
		'reimagining Tudor echoes as a contemporary cultural and political statement.' => 'reimagining Tudor echoes as a contemporary cultural and political statement. In 2026 its TRACE collection was shown at London Fashion Day, at Georgia Fashion Week in Tbilisi and at Odessa Fashion Day.',
		'A film-led brand site for the fashion label KEKA, with lookbooks, news and a store on the way.' => 'A film-led brand site for our own fashion label KEKA, with lookbooks, news and a store on the way.',
		'A London fashion and culture magazine: collections, designer interviews, jewellery and beauty.' => 'Our own London magazine of fashion and culture: collections, designer interviews, jewellery and beauty.',
		'PROMINENT is a London fashion and culture magazine covering runway collections, designer interviews, jewellery, beauty and the people shaping creative life.' => 'PROMINENT is the studio’s own London magazine of fashion and culture, covering runway collections, designer interviews, jewellery, beauty and the people shaping creative life.',
	);
}

/**
 * @return array<string,string> Shipped search descriptions => new ones.
 */
function ak_brand_upgrade_own_descriptions(): array {
	return array(
		'AK Brand Development Studio is an independent London studio founded by Andrii Karakushan and Kostiantyn Lieontiev, who manage London and Odessa Fashion Day.' => 'AK Brand Development Studio, London: founded by Andrii Karakushan and Kostiantyn Lieontiev. Home of London and Odessa Fashion Day, KEKA and PROMINENT.',
		'KEKA, a fashion brand beyond gender, age and convention: on the runway in London and Milan, with positioning, campaigns and website by our studio.' => 'KEKA, our own fashion brand beyond gender, age and convention: on the runway in London, Milan, Tbilisi and Odesa, with campaigns and website by our studio.',
		'A fashion magazine website for PROMINENT, the London fashion and culture magazine: collections, designer interviews, jewellery and beauty.' => 'A fashion magazine website for PROMINENT, our own London fashion and culture magazine: collections, designer interviews, jewellery and beauty.',
	);
}

/** Whether the season this version brings is still to come. */
function ak_brand_season_ahead(): bool {
	return current_time( 'Y-m-d' ) <= '2027-04-25';
}

/**
 * Website projects: the featured image is the screenshot itself, not a second picture made from it.
 *
 * @return string[]
 */
function ak_brand_upgrade_covers(): array {
	$map  = get_option( 'akbrand_seed_media', array() );
	$done = 0;
	foreach ( is_array( $map ) ? $map : array() as $file => $id ) {
		if ( ! preg_match( '/^(web-[\w-]+)-cover\.jpg$/', (string) $file, $m ) ) {
			continue;
		}
		$shot = ak_brand_seed_attachment( $m[1] . '-desktop.jpg' );
		if ( ! $shot ) {
			continue;
		}
		foreach ( get_posts( array( 'post_type' => 'ak_project', 'post_status' => 'any', 'numberposts' => 20, 'meta_key' => '_thumbnail_id', 'meta_value' => (int) $id ) ) as $project ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			set_post_thumbnail( $project, $shot );
			++$done;
		}
	}
	return $done ? array( sprintf( '%d website projects now use their screenshot as the featured image. The pictures they used before can be deleted in Media → Photo copies.', $done ) ) : array();
}

/**
 * The studio is in London and works online with the whole of Europe: the pages say so,
 * and each opens with the words people search for.
 *
 * @return string[]
 */
function ak_brand_upgrade_reach(): array {
	if ( get_option( 'akbrand_reach_added' ) ) {
		return array();
	}
	$titles = ak_brand_upgrade_words(
		array(
			'"slate":"London — Brand development studio"' => '"slate":"Branding agency — London, Europe, Ukraine, online"',
			'We do all of it under one roof, as a branding agency in London.' => 'We do all of it under one roof, as a branding agency based in London and working online across the UK, Europe and Ukraine.',
			'One London studio, one team, from the first idea to international presence.' => 'One London studio, one team, working across the UK, Europe and Ukraine.',
			'Our brand development services run in one studio in London.' => 'Our brand development services are run from one studio in London, in person and online, for clients across the UK, Europe and Ukraine.',
			'The studio is in London. We have managed shows and directed campaigns in London, Odesa, Paris, Dubai, Vienna and Milan, and we work with clients wherever they are.' => 'The studio is in London, and we work online with clients across the UK, Europe and Ukraine. We have managed shows and directed campaigns in London, Odesa, Paris, Dubai, Vienna and Milan.',
			'>A brand strategy agency in London</h2>' => '>A brand strategy agency for the UK, Europe and Ukraine</h2>',
			'AK Brand Development Studio is a brand strategy agency in London for new businesses, relaunches and founders who want' => 'AK Brand Development Studio is a London-based brand strategy agency for new businesses, relaunches and founders across the UK, Europe and Ukraine who want',
			'>Brand identity design in London</h2>' => '>Brand identity design, wherever your brand lives</h2>',
			'We do brand identity design in London for fashion labels, beauty and lifestyle businesses, shops, salons and founders:' => 'We do brand identity design for fashion labels, beauty and lifestyle businesses, shops, salons and founders across the UK, Europe and Ukraine:',
			'>Website design in London</h2>' => '>Website development for brands, shops and salons</h2>',
			'We do website design in London for brands, shops, salons and studios:' => 'We do website design and website development from London for brands, shops, salons and studios across the UK, Europe and Ukraine:',
			'>Photo and film production in London</h2>' => '>Photo and video production in London, Ukraine and across Europe</h2>',
			'Our photo and film production in London covers fashion campaigns, lookbooks, product shoots and brand films, with concept,' => 'Our photo and video production covers fashion campaigns, lookbooks, product shoots and brand films, with concept,',
			'>Fashion show production in London</h2>' => '>Fashion show production in London, Odesa and beyond</h2>',
			'Our fashion show production in London is run by the team that manages London Fashion Day:' => 'Our fashion show production is run by the team that manages London Fashion Day and Odessa Fashion Day:',
			'>A fashion PR agency in London</h2>' => '>A fashion PR agency for the UK, Europe and Ukraine</h2>',
			'We work as a fashion PR agency in London for labels, designers, beauty and lifestyle brands:' => 'We work as a fashion PR agency for labels, designers, beauty and lifestyle brands across the UK, Europe and Ukraine:',
			'Our portfolio: websites we have designed and built,' => 'Our creative agency portfolio: websites we have designed and built,',
			'The studio is in London and works with clients wherever they are.' => 'The studio is in London and works online with clients across the UK, Europe and Ukraine.',
			'A website for Wolax Interiors, who design, manufacture and install bespoke furniture' => 'A website for Wolax Interiors, a company that designs, manufactures and installs bespoke furniture',
			'The home of KEKA, a fashion label that treats clothing' => 'The brand website of KEKA, a fashion label that treats clothing',
			'Ultimate Trend Store — an online destination for modern fashion:' => 'Ultimate Trend Store is an online store for modern fashion:',
			'An editorial design built on large type and full-height images,' => 'The fashion magazine’s website is an editorial design built on large type and full-height images,',
			'Fashion Frontier brings UK and global fashion news, runway reports, designer profiles and culture stories — independent and London-based.' => 'Fashion Frontier is an independent fashion news website from London: UK and global news, runway reports, designer profiles and culture stories.',
			'The online home of London Fashion Day — and the system behind every season.' => 'The London Fashion Day website is the platform’s home online and the system behind every season.',
			'A bilingual home for Odessa Fashion Day: news in Ukrainian and English,' => 'A bilingual website for Odessa Fashion Day: news in Ukrainian and English,',
			'Season 8 asks what we inherit,' => 'London Fashion Day Season 8 asks what we inherit,',
			'Season 7 treated clothing as a language' => 'London Fashion Day Season 7 treated clothing as a language',
			'Under the theme The Art of Being, Season 6 argued' => 'Under the theme The Art of Being, London Fashion Day Season 6 argued',
			'HUMAN — a declaration of freedom, self-expression and authenticity that brings the person,' => 'HUMAN, the theme of London Fashion Day Season 5, is a declaration of freedom, self-expression and authenticity that brings the person,',
			'ONE OF A KIND: a conversation about the person' => 'Odessa Fashion Day Season 32 was called ONE OF A KIND: a conversation about the person',
			'UNYIELDING: resilience, strength and creative movement forward despite the challenges of today.' => 'Odessa Fashion Day Season 31 was called UNYIELDING: resilience, strength and creative movement forward despite the challenges of today.',
			'KEKA is the studio’s own fashion label, with a philosophy' => 'KEKA is the studio’s own fashion brand, with a philosophy',
			'London Fashion Day, the runway platform our studio manages, returns to Porchester Hall.' => 'London Fashion Day, our own runway platform, returns to Porchester Hall.',
			'London Fashion Day, the runway platform our studio manages, returned to Porchester Hall.' => 'London Fashion Day, our own runway platform, returned to Porchester Hall.',
			'The online home of the runway platform our studio manages, with registration' => 'The online home of our own runway platform, with registration',
			'Our studio manages London Fashion Day — the independent runway platform for emerging and independent designers. Here is how a place works, and how we can help you arrive ready.' => 'A runway show in London for emerging and independent designers: our studio owns and runs London Fashion Day. Here is how a place works, and how we can help you arrive ready.',
			'The work before the logo: what your brand is,' => 'Brand strategy is the work before the logo: what your brand is,',
			'How your brand looks and sounds — designed to hold up on a sign, a label, a website and a six-second ad.' => 'Brand identity design: how your brand looks and sounds, made to hold up on a sign, a label, a website and a six-second ad.',
			'Websites, online stores and booking sites — fast on a phone, clear on the first screen and easy for you to update.' => 'Website development, from brand sites to online stores and booking — fast on a phone, clear on the first screen and easy for you to update.',
			'Campaigns, lookbooks, product shoots and films — concept, casting, crew and post-production,' => 'Photo and video production for campaigns, lookbooks, product shoots and films — concept, casting, crew and post-production,',
			'Runway shows, presentations, product launches and events — by the team that manages London Fashion Day and Odessa Fashion Day.' => 'Fashion show production, presentations, product launches and events — by the team that runs London Fashion Day and Odessa Fashion Day.',
			'Press, partnerships and paid campaigns — two disciplines with equal weight:' => 'Fashion PR, partnerships and paid campaigns — two disciplines with equal weight:',
			'Six services, one team. Take a single service,' => 'Six brand development services, one team. Take a single service,',
			'The more we know, the better the first answer. Tell us about your business, the date you’re working towards and what you need — we read every brief ourselves.' => 'Start a project with a few lines about your business, the date you’re working towards and what you need. We read every brief ourselves, and the more we know, the better the first answer.',
			'the independent runway platform our studio manages — how selection works' => 'our own independent runway platform — how selection works',
			', which our studio also manages, has presented Ukrainian designers' => ', which our studio also owns and runs, has presented Ukrainian designers',
			'London Fashion Day, the platform our studio manages, moved to a 1929 hall' => 'London Fashion Day, our own runway platform, moved to a 1929 hall',
			'</a>, the runway platform our studio manages. It was first held in 2015;' => '</a>, our own runway platform. It was first held in 2015;',
		)
	);
	if ( ! $titles ) {
		return array();
	}
	update_option( 'akbrand_reach_added', 1, false );
	return array( sprintf( 'The pages now say that you work across the UK, Europe and Ukraine, online too, and use the words people search for: %s. Sentences you had changed yourself stayed as they were.', implode( ', ', $titles ) ) );
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'ak-brand upgrade',
		/** Run the content part of an update from the command line. */
		static function () {
			foreach ( ak_brand_upgrade() as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( 'Content is at version ' . get_option( 'akbrand_core_version' ) . '.' );
		}
	);
}
