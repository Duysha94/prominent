<?php
/**
 * Stored pages: W3 Total Cache keeps them on the server, Cloudflare keeps
 * them in front of it. A page of this site is made of more than its own text —
 * projects are listed on Home, Work and the services, the footer and the next
 * season are shared — so any change visitors can see clears every stored page:
 * once, at the end of the request, the server's copies first and Cloudflare's
 * after them, or Cloudflare would fetch the old page again.
 *
 * Without these two plugins nothing here does anything.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/** Content whose change visitors see. Briefs, form messages and drafts are not in the list. */
const AK_BRAND_PUBLIC_TYPES = array( 'page', 'post', 'ak_project', 'wp_block', 'nav_menu_item' );

/** Settings that show on pages: the studio's, WordPress's own and Yoast's. */
const AK_BRAND_PUBLIC_OPTIONS = array( 'akbrand_studio', 'akbrand_patterns', 'akbrand_core_version', 'blogname', 'blogdescription', 'blog_public', 'site_icon', 'show_on_front', 'page_on_front', 'page_for_posts', 'posts_per_page', 'permalink_structure', 'timezone_string', 'gmt_offset', 'date_format', 'WPLANG', 'wp_page_for_privacy_policy', 'theme_mods_ak-studio', 'wpseo_titles', 'wpseo_social', 'wpseo_taxonomy_meta', 'wpseo-premium-redirects-base', 'cfturnstile_key', 'cfturnstile_theme' );

/**
 * Something visitors can see has changed: clear the stored pages when this request ends.
 */
function ak_brand_pages_changed(): void {
	static $noted = false;
	if ( $noted ) {
		return;
	}
	$noted = true;
	add_action(
		'shutdown',
		static function () {
			if ( function_exists( 'w3tc_flush_posts' ) ) {
				w3tc_flush_posts();
			}
			ak_brand_plan_new_day();
		}
	);
	// W3 Total Cache does its own clearing at 100000.
	add_action(
		'shutdown',
		static function () {
			ak_brand_drop_young_pages();
			do_action( 'ak_brand_pages_cleared' );
		},
		100001
	);
}

/**
 * W3 Total Cache (Disk: Enhanced) goes on handing out a cleared page for half
 * a minute when the page was younger than that. Cloudflare would pick up the
 * old text in that time and keep it for days, so such pages end here at once.
 */
function ak_brand_drop_young_pages(): void {
	if ( ! defined( 'W3TC_CACHE_PAGE_ENHANCED_DIR' ) || ! is_dir( W3TC_CACHE_PAGE_ENHANCED_DIR ) ) {
		return;
	}
	try {
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( W3TC_CACHE_PAGE_ENHANCED_DIR, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( str_ends_with( $file->getFilename(), '_old' ) && $file->getMTime() > time() - MINUTE_IN_SECONDS && $file->isWritable() ) {
				touch( $file->getPathname(), 1 ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- its age is all that changes.
			}
		}
	} catch ( Exception $e ) {
		unset( $e ); // The folder changed while it was read: another request is clearing it too.
	}
}

/* The Cloudflare plugin clears its copies on the actions in this list, which it reads while it loads. */
add_filter( 'cloudflare_purge_everything_actions', static fn( $actions ) => array( ...(array) $actions, 'ak_brand_pages_cleared' ) );

/* “Purge all caches” in W3 Total Cache's menu clears Cloudflare too. */
add_action( 'w3tc_flush_all', ak_brand_pages_changed( ... ) );
add_action( 'w3tc_flush_posts', ak_brand_pages_changed( ... ) );

/* ── What counts as a change ───────────────────────────────────────── */

add_action(
	'transition_post_status',
	static function ( $to, $from, $post ) {
		if ( ( 'publish' === $to || 'publish' === $from ) && in_array( $post->post_type, AK_BRAND_PUBLIC_TYPES, true ) ) {
			ak_brand_pages_changed();
		}
	},
	10,
	3
);
add_action(
	'deleted_post',
	static function ( $id, $post ) {
		if ( 'publish' === $post->post_status && in_array( $post->post_type, AK_BRAND_PUBLIC_TYPES, true ) ) {
			ak_brand_pages_changed();
		}
	},
	10,
	2
);

/** A field changed by itself: a project's detail, a cover, a photo's focus or its description, a Yoast text. */
function ak_brand_field_changed( mixed $meta_id, int $post_id, string $key ): void {
	if ( ! in_array( $key, array( '_thumbnail_id', '_ak_focus', '_wp_attachment_image_alt' ), true ) && ! str_starts_with( $key, 'ak_' ) && ! str_starts_with( $key, '_yoast_wpseo_' ) ) {
		return;
	}
	$type = get_post_type( $post_id );
	if ( 'attachment' === $type || ( in_array( $type, AK_BRAND_PUBLIC_TYPES, true ) && 'publish' === get_post_status( $post_id ) ) ) {
		ak_brand_pages_changed();
	}
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $ak_action ) {
	add_action( $ak_action, ak_brand_field_changed( ... ), 10, 3 );
}

foreach ( array( 'updated_option', 'added_option' ) as $ak_action ) {
	add_action(
		$ak_action,
		static function ( $option ) {
			if ( in_array( $option, AK_BRAND_PUBLIC_OPTIONS, true ) ) {
				ak_brand_pages_changed();
			}
		}
	);
}

/* Photo captions, sections, menus, names of authors, and the site's own files. */
foreach ( array( 'attachment_updated', 'delete_attachment', 'created_term', 'edited_term', 'delete_term', 'wp_update_nav_menu', 'profile_update', 'switch_theme', 'customize_save_after', 'activated_plugin', 'deactivated_plugin', 'upgrader_process_complete' ) as $ak_action ) {
	add_action( $ak_action, static fn() => ak_brand_pages_changed(), 10, 0 );
}
unset( $ak_action );

/* ── A date that passes changes pages too ──────────────────────────── */

/**
 * The next moment at which a page reads differently though nobody edited it:
 * the day after a show ("next" becomes "latest"), or the new year in the footer.
 */
function ak_brand_next_turn(): int {
	global $wpdb;
	$today = current_time( 'Y-m-d' );
	$dates = array( current_time( 'Y' ) . '-12-31' );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	array_push( $dates, ...$wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'ak_date' AND m.meta_value >= %s AND p.post_status = 'publish'", $today ) ) );
	foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post','ak_project','wp_block') AND post_content LIKE %s", '%<!-- wp:ak/event %' ) ) as $content ) {
		preg_match_all( '#<!-- wp:ak/event \{[^\n]*?"date":"(\d{4}-\d{2}-\d{2})"#', $content, $found );
		array_push( $dates, ...$found[1] );
	}
	// phpcs:enable
	$dates = array_filter( $dates, static fn( $date ) => 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) && $date >= $today );
	return (int) strtotime( min( $dates ) . ' 23:59:59 ' . wp_timezone_string() ) + 1;
}

function ak_brand_plan_new_day(): void {
	$turn    = ak_brand_next_turn();
	$planned = wp_next_scheduled( 'ak_brand_new_day' );
	if ( $planned !== $turn && ( ! $planned || $planned > time() ) ) {
		wp_clear_scheduled_hook( 'ak_brand_new_day' );
		wp_schedule_single_event( $turn, 'ak_brand_new_day' );
	}
}
add_action( 'ak_brand_new_day', ak_brand_pages_changed( ... ) );
add_action( 'ak_brand_daily', ak_brand_plan_new_day( ... ) );

/* ── Pages that must not be stored ─────────────────────────────────── */

/* The page that thanks one visitor for their brief (it is used when JavaScript is off). */
add_action(
	'init',
	static function () {
		if ( isset( $_GET['brief'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only its presence.
			defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
			add_filter( 'cloudflare_use_cache', '__return_false' );
			nocache_headers();
		}
	},
	1
);

/* ── Options of the two services that would get in the way ─────────── */

/* Lazy loading of W3 Total Cache: not for the first picture of a page, which has to appear at once. */
add_filter( 'w3tc_lazyload_excludes', static fn( $words ) => array( ...(array) $words, 'fetchpriority="high"' ) );

/* Rocket Loader of Cloudflare holds scripts back until the page is drawn; the site's own already wait for their turn. */
add_filter(
	'wp_script_attributes',
	static function ( $attributes ) {
		if ( in_array( $attributes['id'] ?? '', array( 'ak-studio-js', 'ak-brief-js', 'ak-turnstile-js', 'cfturnstile-js' ), true ) ) {
			$attributes['data-cfasync'] = 'false';
		}
		return $attributes;
	}
);

/* ── The settings of W3 Total Cache that suit this site ────────────── */

/**
 * Setting => value. One stylesheet and two scripts, already small, need no
 * minifying; WordPress itself loads pictures late; and a page's own text must
 * not stay in the visitor's browser after an edit, so only files are kept there.
 *
 * @return array<string,bool|int|string>
 */
function ak_brand_w3tc_settings(): array {
	return array(
		'pgcache.enabled'                 => true,
		'pgcache.cache.home'              => true,
		'pgcache.cache.query'             => false,
		'pgcache.cache.404'               => false,
		'pgcache.reject.logged'           => true,
		'pgcache.lifetime'                => DAY_IN_SECONDS,
		'pgcache.prime.enabled'           => true,
		'pgcache.prime.sitemap'           => defined( 'WPSEO_VERSION' ) ? home_url( '/sitemap_index.xml' ) : home_url( '/wp-sitemap.xml' ),
		'pgcache.prime.interval'          => 900,
		'pgcache.prime.limit'             => 60,
		'pgcache.prime.post.enabled'      => true,
		'browsercache.enabled'            => true,
		'browsercache.cssjs.cache.control' => true,
		'browsercache.cssjs.cache.policy' => 'cache_public_maxage',
		'browsercache.other.cache.control' => true,
		'browsercache.other.cache.policy' => 'cache_public_maxage',
		'browsercache.html.cache.control' => false,
		'browsercache.html.expires'       => false,
		'browsercache.cssjs.replace'      => false,
		'browsercache.other.replace'      => false,
		'browsercache.security.referrer.policy' => false, // Browsers' own rule is the stricter one.
		'minify.enabled'                  => false,
		'dbcache.enabled'                 => false,
		'lazyload.enabled'                => false,
	);
}

/**
 * Write them, on request only. What was there before is kept, to go back to.
 *
 * @param array<string,mixed>|null $settings Values to write; the recommended ones when left out.
 * @return string An empty string, or what W3 Total Cache could not do.
 */
function ak_brand_w3tc_apply( ?array $settings = null ): string {
	if ( ! class_exists( 'W3TC\Config' ) || ! class_exists( 'W3TC\Dispatcher' ) ) {
		return __( 'W3 Total Cache is not active.', 'ak-brand-core' );
	}
	$config = new \W3TC\Config();
	$old    = new \W3TC\Config();
	$back   = null !== $settings;
	if ( ! $back ) {
		$settings = ak_brand_w3tc_settings();
		if ( ! $config->get_boolean( 'pgcache.enabled' ) ) {
			// Pages served by the web server itself where it reads .htaccess (Apache, LiteSpeed); by PHP elsewhere.
			$settings['pgcache.engine'] = preg_match( '/apache|litespeed/i', sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ?? '' ) ) ) ? 'file_generic' : 'file';
		}
		if ( $config->get_boolean( 'objectcache.enabled' ) && 'file' === $config->get_string( 'objectcache.engine' ) ) {
			$settings['objectcache.enabled'] = false; // Files are slower than the database it would spare; Redis or Memcached stay on.
		}
	}
	$before = array();
	foreach ( $settings as $key => $value ) {
		$before[ $key ] = $config->get( $key );
		$config->set( $key, $value );
	}
	try {
		$config->save();
		// What its own “Save” does: the rules in .htaccess and wp-config.php, then its scheduled tasks.
		$server = \W3TC\Dispatcher::component( 'Root_Environment' );
		$server->fix_in_wpadmin( $config, true );
		$server->fix_on_event( $config, 'config_change', $old );
	} catch ( Throwable $e ) {
		return wp_strip_all_tags( $e->getMessage() );
	} finally {
		if ( $back ) {
			delete_option( 'akbrand_w3tc_before' );
		} elseif ( false === get_option( 'akbrand_w3tc_before' ) ) {
			update_option( 'akbrand_w3tc_before', $before, false );
		}
		ak_brand_pages_changed();
	}
	return '';
}
