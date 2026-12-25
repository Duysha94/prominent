<?php
/**
 * Settings → Connections: whether Yoast SEO, W3 Total Cache and Cloudflare are
 * set up the way this site needs, what is left to do, and three buttons: set up
 * W3 Total Cache, clear the stored pages, test the site as a visitor gets it.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/** Version of the installed AK Studio theme; empty when it is not here. */
function ak_brand_theme_version(): string {
	$theme = wp_get_theme( 'ak-studio' );
	return $theme->exists() ? (string) $theme->get( 'Version' ) : '';
}

/* The theme and this plugin are released together, under one number. */
add_action(
	'admin_notices',
	static function () {
		$theme = ak_brand_theme_version();
		if ( '' === $theme || AK_BRAND_CORE_VERSION === $theme || ! current_user_can( 'update_themes' ) ) {
			return;
		}
		$older = version_compare( $theme, AK_BRAND_CORE_VERSION, '<' );
		echo '<div class="notice notice-warning"><p>' . esc_html(
			sprintf(
				/* translators: 1: theme version, 2: plugin version, 3: what to update, 4: version to update it to */
				__( 'The AK Studio theme is %1$s and AK Brand Core is %2$s. They are made as a pair: update the %3$s to %4$s.', 'ak-brand-core' ),
				$theme,
				AK_BRAND_CORE_VERSION,
				$older ? __( 'theme', 'ak-brand-core' ) : __( 'plugin', 'ak-brand-core' ),
				$older ? AK_BRAND_CORE_VERSION : $theme
			)
		) . '</p></div>';
	}
);

/**
 * One line of the screen.
 *
 * @param string $state ok (in order), todo (needs the owner) or info (their choice).
 * @return array{state:string,name:string,text:string,url:string,link:string}
 */
function ak_brand_line( string $state, string $name, string $text, string $url = '', string $link = '' ): array {
	return compact( 'state', 'name', 'text', 'url', 'link' );
}

/** @return array<int,array<string,string>> */
function ak_brand_lines_base(): array {
	$theme = ak_brand_theme_version();
	$daily = (int) wp_next_scheduled( 'ak_brand_daily' );
	$late  = $daily && $daily < time() - 2 * HOUR_IN_SECONDS;
	return array(
		AK_BRAND_CORE_VERSION === $theme
			? ak_brand_line( 'ok', 'AK Studio + AK Brand Core', sprintf( 'Theme and plugin are both %s.', $theme ) )
			: ak_brand_line( 'todo', 'AK Studio + AK Brand Core', sprintf( 'The plugin is %s and the theme is %s. Install the two files of the same version.', AK_BRAND_CORE_VERSION, $theme ?: 'not installed' ), admin_url( 'themes.php' ), 'Themes' ),
		ak_brand_line( 'ok', 'WordPress and PHP', sprintf( 'WordPress %s, PHP %s.', get_bloginfo( 'version' ), PHP_VERSION ) ),
		$late
			? ak_brand_line( 'todo', 'Scheduled tasks', 'They are late. WordPress runs them when a page is built, and stored pages are not built. Ask the hosting to open wp-cron.php every 15 minutes.', site_url( 'wp-cron.php' ), 'The address' )
			: ak_brand_line( 'ok', 'Scheduled tasks', sprintf( 'They run on time. The next day on which a date on the site passes: %s.', wp_date( 'j F Y', ak_brand_next_turn() ) ) ),
	);
}

/** @return array<int,array<string,string>> */
function ak_brand_lines_yoast(): array {
	if ( ! defined( 'WPSEO_VERSION' ) ) {
		return array( ak_brand_line( 'todo', 'Yoast SEO', 'Not active. Until it is, this plugin gives search engines the titles, descriptions and structured data itself.', admin_url( 'plugins.php' ), 'Plugins' ) );
	}
	$premium = defined( 'WPSEO_PREMIUM_VERSION' ) ? ' Premium ' . WPSEO_PREMIUM_VERSION . ' is active: related keyphrases and synonyms are checked in the editor.' : ' Premium is not active: related keyphrases and synonyms are saved and appear with it.';
	$titles  = (array) get_option( 'wpseo_titles', array() );
	$lines   = array( ak_brand_line( 'ok', 'Yoast SEO', 'Version ' . WPSEO_VERSION . '.' . $premium ) );
	$lines[] = str_starts_with( (string) get_option( 'akbrand_seo_core' ), AK_BRAND_SEO_CORE . ' yoast' )
		? ak_brand_line( 'ok', 'Titles, descriptions, keyphrases', 'Written into Yoast for every page, project, entry and section.', admin_url( 'options-general.php?page=ak-seo-core' ), 'SEO core' )
		: ak_brand_line( 'todo', 'Titles, descriptions, keyphrases', 'Not written into Yoast yet.', admin_url( 'options-general.php?page=ak-seo-core' ), 'Fill them in' );
	$lines[] = '0' === (string) get_option( 'blog_public' )
		? ak_brand_line( 'todo', 'Search engines', 'WordPress asks them not to show this site. Untick “Discourage search engines” when the site is ready.', admin_url( 'options-reading.php' ), 'Reading settings' )
		: ak_brand_line( 'ok', 'Search engines', 'They are allowed in.' );
	$lines[] = ! empty( ( (array) get_option( 'wpseo', array() ) )['enable_xml_sitemap'] )
		? ak_brand_line( 'ok', 'Sitemap', 'Pages, projects, entries and their pictures. Give this address to Google Search Console and Bing Webmaster Tools.', home_url( '/sitemap_index.xml' ), 'Open the sitemap' )
		: ak_brand_line( 'todo', 'Sitemap', 'Switched off in Yoast.', admin_url( 'admin.php?page=wpseo_page_settings#/site-features' ), 'Site features' );
	$lines[] = ! empty( $titles['company_name'] ) && ! empty( $titles['company_logo_id'] )
		? ak_brand_line( 'ok', 'The studio for Google', 'Name, logo, contacts, founders, own brands and places of work go into Yoast’s structured data. Edit them in Settings → AK Studio.', admin_url( 'options-general.php?page=ak-studio' ), 'AK Studio' )
		: ak_brand_line( 'todo', 'The studio for Google', 'Yoast has no name or logo of the studio.', admin_url( 'admin.php?page=wpseo_page_settings#/site-representation' ), 'Site representation' );
	return $lines;
}

/** @return array<int,array<string,string>> */
function ak_brand_lines_w3tc(): array {
	if ( ! defined( 'W3TC_VERSION' ) || ! function_exists( 'w3tc_config' ) ) {
		return array( ak_brand_line( 'todo', 'W3 Total Cache', 'Not active. With it a page is built once and then handed out ready-made.', admin_url( 'plugin-install.php?s=W3+Total+Cache&tab=search&type=term' ), 'Find it' ) );
	}
	$config = w3tc_config();
	$pages  = defined( 'WP_CACHE' ) && WP_CACHE && $config->get_boolean( 'pgcache.enabled' );
	$lines  = array(
		ak_brand_line( 'ok', 'W3 Total Cache', 'Version ' . W3TC_VERSION . '. Its stored pages are cleared after every change on the site.' ),
		$pages
			? ak_brand_line( 'ok', 'Page cache', 'On.' )
			: ak_brand_line( 'todo', 'Page cache', 'Off, so every visitor waits while the page is built. The button below switches it on.' ),
	);
	$extra = array_keys(
		array_filter(
			array(
				'Minify'                                                 => $config->get_boolean( 'minify.enabled' ),
				'Lazy Load Images'                                       => $config->get_boolean( 'lazyload.enabled' ),
				'Database Cache'                                         => $config->get_boolean( 'dbcache.enabled' ),
				'Object Cache on disk'                                   => $config->get_boolean( 'objectcache.enabled' ) && 'file' === $config->get_string( 'objectcache.engine' ),
				'Browser Cache → Prevent caching after settings change' => $config->get_boolean( 'browsercache.cssjs.replace' ) || $config->get_boolean( 'browsercache.other.replace' ),
				'Browser Cache → headers for HTML'                       => $config->get_boolean( 'browsercache.html.cache.control' ) || $config->get_boolean( 'browsercache.html.expires' ),
			)
		)
	);
	$lines[] = $extra
		? ak_brand_line( 'info', 'Not needed here', implode( ', ', $extra ) . '. The site already does this itself, or it slows the site down. The button below switches it off.' )
		: ak_brand_line( 'ok', 'Other settings', 'Nothing doubles the work the site already does.' );
	$lines[] = $config->get_boolean( 'pgcache.prime.enabled' ) && wp_next_scheduled( 'w3_pgcache_prime' )
		? ak_brand_line( 'ok', 'Pages made in advance', 'After a clearing W3 Total Cache builds the pages again from the sitemap, before a visitor asks.' )
		: ak_brand_line( 'info', 'Pages made in advance', 'Off: the first visitor after an edit waits for the page to be built. The button below switches it on.' );
	return $lines;
}

/** @return array<int,array<string,string>> */
function ak_brand_lines_cloudflare(): array {
	$through = isset( $_SERVER['HTTP_CF_RAY'] );
	$plugin  = defined( 'CLOUDFLARE_PLUGIN_DIR' );
	$linked  = $plugin && ( defined( 'CLOUDFLARE_API_KEY' ) ? CLOUDFLARE_API_KEY : get_option( 'cloudflare_api_key' ) );
	$is_on   = static fn( string $setting ): bool => ! in_array( ( (array) get_option( $setting, array() ) )['value'] ?? 'off', array( 'off', false, '' ), true );
	$clears  = $linked && ( $is_on( 'plugin_specific_cache' ) || $is_on( 'automatic_platform_optimization' ) );
	$w3tc    = function_exists( 'w3tc_config' ) && w3tc_config()->is_extension_active( 'cloudflare' );
	$screen  = admin_url( 'options-general.php?page=cloudflare' );
	$lines   = array(
		$through
			? ak_brand_line( 'ok', 'Cloudflare', 'This site is opened through Cloudflare, and visitors’ real addresses are used to stop floods of briefs.' )
			: ak_brand_line( 'info', 'Cloudflare', 'You have opened this screen past Cloudflare. If the domain is there, check that its cloud is orange in Cloudflare → DNS.' ),
	);
	if ( ! $plugin ) {
		$lines[] = $w3tc
			? ak_brand_line( 'ok', 'Clearing', 'W3 Total Cache is connected to Cloudflare and clears it.' )
			: ak_brand_line( 'todo', 'Clearing', 'Install the plugin named Cloudflare and sign in to it. Then an edit clears Cloudflare’s copies too.', admin_url( 'plugin-install.php?s=cloudflare&tab=search&type=term' ), 'Find it' );
	} elseif ( ! $linked ) {
		$lines[] = ak_brand_line( 'todo', 'Clearing', 'The Cloudflare plugin is active but not signed in.', $screen, 'Sign in' );
	} elseif ( ! $clears ) {
		$lines[] = ak_brand_line( 'todo', 'Clearing', 'The Cloudflare plugin is signed in. Switch on “Automatic Cache Management” in it, or old pages stay after an edit.', $screen, 'Cloudflare' );
	} else {
		$lines[] = ak_brand_line( 'ok', 'Clearing', 'After every change Cloudflare is cleared, once the server’s own copies are gone.' );
	}
	if ( $linked ) {
		$lines[] = $is_on( 'automatic_platform_optimization' )
			? ak_brand_line( 'ok', 'Whole pages at Cloudflare', 'Automatic Platform Optimization is on: a page comes from the data centre nearest to the visitor.' )
			: ak_brand_line( 'info', 'Whole pages at Cloudflare', 'Cloudflare keeps pictures, styles and scripts; the pages themselves come from this server’s store. That is all a free plan needs: Automatic Platform Optimization, a paid extra there, would keep the pages at Cloudflare too.' );
	}
	if ( $w3tc && $linked ) {
		$lines[] = ak_brand_line( 'info', 'Two connections', 'Both the Cloudflare plugin and W3 Total Cache are connected to Cloudflare. One is enough: switch off the Cloudflare extension of W3 Total Cache.', admin_url( 'admin.php?page=w3tc_extensions' ), 'Extensions' );
	}
	$lines[] = '' !== ak_brand_turnstile_mode()
		? ak_brand_line( 'ok', 'Turnstile', 'The brief form is checked for robots.' )
		: ak_brand_line( 'todo', 'Turnstile', 'No keys, so robots are stopped only by the form’s own traps. Make a free widget in Cloudflare → Turnstile and add its two keys.', admin_url( 'options-general.php?page=ak-studio#akbrand-turnstile_site' ), 'Add the keys' );
	return $lines;
}

/**
 * Open the home page twice, the way a visitor would, and say where the answer came from.
 *
 * @return string[]
 */
function ak_brand_test_site(): array {
	$out = array();
	foreach ( array( 'First visit', 'Second visit' ) as $visit ) {
		$start  = microtime( true );
		$answer = wp_remote_get( home_url( '/' ), array( 'timeout' => 15, 'user-agent' => 'Mozilla/5.0 (AK Studio self-check)', 'headers' => array( 'Accept' => 'text/html' ) ) );
		$time   = number_format_i18n( microtime( true ) - $start, 2 );
		if ( is_wp_error( $answer ) ) {
			return array( 'The site did not answer itself: ' . $answer->get_error_message() );
		}
		$from = array();
		$edge = (string) wp_remote_retrieve_header( $answer, 'cf-cache-status' );
		if ( '' !== $edge ) {
			$from[] = 'Cloudflare: ' . $edge . ( 'HIT' === strtoupper( $edge ) ? ' (ready-made at Cloudflare)' : '' );
		} elseif ( '' !== (string) wp_remote_retrieve_header( $answer, 'cf-ray' ) ) {
			$from[] = 'through Cloudflare';
		}
		if ( preg_match( '/Page Caching using ([^\r\n]*)/', wp_remote_retrieve_body( $answer ), $m ) ) {
			$from[] = 'W3 Total Cache: ' . trim( $m[1] );
		}
		$out[] = sprintf( '%s: answer %d in %s s. %s', $visit, wp_remote_retrieve_response_code( $answer ), $time, implode( '; ', $from ) );
	}
	return $out;
}

/* ── The screen and its buttons ────────────────────────────────────── */

add_action(
	'admin_menu',
	static function () {
		add_options_page( __( 'Connections', 'ak-brand-core' ), __( 'Connections', 'ak-brand-core' ), 'manage_options', 'ak-connections', 'ak_brand_connections_page' );
	}
);

add_action(
	'admin_post_ak_connections',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'ak-brand-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ak_connections' );
		$say = match ( sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ) ) {
			'w3tc'  => array( ak_brand_w3tc_apply() ?: 'W3 Total Cache is set up for this site. Your previous settings are kept: the button “Put back” returns them.' ),
			'back'  => array( ak_brand_w3tc_apply( (array) get_option( 'akbrand_w3tc_before', array() ) ) ?: 'The previous settings of W3 Total Cache are back.' ),
			'clear' => ( static function () {
				ak_brand_pages_changed();
				return array( 'The stored pages are cleared.' );
			} )(),
			'test'  => ak_brand_test_site(),
			default => array(),
		};
		set_transient( 'ak_connections_' . get_current_user_id(), $say, MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=ak-connections' ) );
		exit;
	}
);

/** One form with one button. */
function ak_brand_button( string $action, string $what, string $label, string $kind = 'secondary' ): void {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0"><input type="hidden" name="action" value="' . esc_attr( $action ) . '"><input type="hidden" name="do" value="' . esc_attr( $what ) . '">';
	wp_nonce_field( $action, '_wpnonce', false );
	echo '<button class="button button-' . esc_attr( $kind ) . '">' . esc_html( $label ) . '</button></form>';
}

/** @param array<int,array<string,string>> $lines */
function ak_brand_lines_table( string $title, array $lines ): void {
	$signs = array( 'ok' => array( 'yes-alt', '#007017', 'In order' ), 'todo' => array( 'warning', '#b32d2e', 'To do' ), 'info' => array( 'info', '#996800', 'Your choice' ) );
	echo '<h2>' . esc_html( $title ) . '</h2><table class="widefat striped" style="max-width:980px"><tbody>';
	foreach ( $lines as $line ) {
		[ $icon, $colour, $word ] = $signs[ $line['state'] ];
		echo '<tr><td style="width:24px"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" style="color:' . esc_attr( $colour ) . '" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html( $word ) . '</span></td>';
		echo '<th scope="row" style="width:220px;text-align:left">' . esc_html( $line['name'] ) . '</th><td>' . esc_html( $line['text'] );
		echo $line['url'] ? ' <a href="' . esc_url( $line['url'] ) . '">' . esc_html( $line['link'] ) . '</a>' : '';
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

function ak_brand_connections_page(): void {
	$say = get_transient( 'ak_connections_' . get_current_user_id() );
	delete_transient( 'ak_connections_' . get_current_user_id() );
	$groups = array( 'This site' => ak_brand_lines_base(), 'Yoast SEO' => ak_brand_lines_yoast(), 'W3 Total Cache' => ak_brand_lines_w3tc(), 'Cloudflare' => ak_brand_lines_cloudflare() );
	$button = static fn( string $what, string $label, string $kind = 'secondary' ) => ak_brand_button( 'ak_connections', $what, $label, $kind );
	echo '<div class="wrap"><h1>' . esc_html__( 'Connections', 'ak-brand-core' ) . '</h1>';
	if ( is_array( $say ) && $say ) {
		echo '<div class="notice notice-info"><p>' . implode( '<br>', array_map( esc_html( ... ), $say ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<p>' . esc_html__( 'How Yoast SEO, W3 Total Cache and Cloudflare work with this site. A change to any page, project, shared text, menu or setting clears the stored pages by itself.', 'ak-brand-core' ) . '</p>';
	foreach ( $groups as $title => $lines ) {
		ak_brand_lines_table( $title, $lines );
		if ( 'W3 Total Cache' === $title && defined( 'W3TC_VERSION' ) ) {
			echo '<div style="margin-top:12px">';
			$button( 'w3tc', __( 'Set up W3 Total Cache for this site', 'ak-brand-core' ), 'primary' );
			if ( get_option( 'akbrand_w3tc_before' ) ) {
				$button( 'back', __( 'Put back my previous settings', 'ak-brand-core' ) );
			}
			echo '</div>';
		}
	}
	echo '<h2>' . esc_html__( 'By hand', 'ak-brand-core' ) . '</h2><div>';
	$button( 'clear', __( 'Clear the stored pages', 'ak-brand-core' ) );
	$button( 'test', __( 'Test the home page', 'ak-brand-core' ) );
	echo '</div></div>';
}
