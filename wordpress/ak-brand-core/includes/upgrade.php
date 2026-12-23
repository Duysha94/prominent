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
		$log = array_merge( ak_brand_upgrade_patterns(), ak_brand_upgrade_films(), ak_brand_upgrade_journal(), ak_brand_upgrade_dates(), ak_brand_upgrade_season(), ak_brand_upgrade_founders(), ak_brand_upgrade_case(), ak_brand_upgrade_covers() );
		if ( function_exists( 'wp_set_option_autoload' ) ) {
			wp_set_option_autoload( 'akbrand_patterns', true ); // Every page needs it.
		}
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
	return array_values( array_filter( array_map( 'get_post', $ids ) ) );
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
	$pairs = ak_brand_upgrade_sentences();
	$posts = array();
	foreach ( array_keys( $pairs ) as $old ) {
		foreach ( ak_brand_upgrade_find( $old ) as $post ) {
			$posts[ $post->ID ] = $post;
		}
	}
	$titles = array();
	foreach ( $posts as $post ) {
		if ( ak_brand_upgrade_save( $post, array( 'post_content' => strtr( $post->post_content, $pairs ), 'post_excerpt' => strtr( $post->post_excerpt, $pairs ) ) ) ) {
			$titles[] = get_the_title( $post );
		}
	}

	// The search description of the journal entry about the season.
	$old  = 'LFD Season 8: London Fashion Day returns to Porchester Hall on 8 November 2026 with twelve fashion voices, the PAST. PRESENT. NEXT. concept and tickets.';
	$new  = 'LFD Season 8: London Fashion Day at Porchester Hall on 8 November 2026 — twelve fashion voices and the PAST. PRESENT. NEXT. concept.';
	$with = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 5, 'meta_key' => '_yoast_wpseo_metadesc', 'meta_value' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	foreach ( $with as $post ) {
		update_post_meta( $post->ID, '_yoast_wpseo_metadesc', $new );
		$seeded = get_post_meta( $post->ID, '_ak_seo_seed', true );
		if ( is_array( $seeded ) && isset( $seeded['metadesc'] ) ) {
			$seeded['metadesc'] = $new;
			update_post_meta( $post->ID, '_ak_seo_seed', $seeded );
		}
	}
	return $titles ? array( 'Sentences that still announced the November 2026 seasons are now in the past tense on: ' . implode( ', ', $titles ) . '. The previous wording is in each page’s revisions.' ) : array();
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
			$pages[] = get_the_title( $post );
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
		if ( 'page' === $post->post_type && false !== $cols && false === strpos( $text, '{"ref":' . $id . '}' ) ) {
			$done += (int) ak_brand_upgrade_save( $post, array( 'post_content' => substr( $text, 0, $cols ) . $ref . substr( $text, $cols ) ) );
		}
	}
	return $done ? array( 'Home and Studio have a place for one photograph of the founders: Settings → AK Studio → “Founders’ photograph”. Until it is chosen, the letters stay.' ) : array();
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
