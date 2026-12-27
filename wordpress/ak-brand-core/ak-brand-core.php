<?php
/**
 * Plugin Name:       AK Brand Core
 * Plugin URI:        https://akbrand.studio
 * Description:       Everything the AK Brand Development Studio site knows and edits, independent of the theme: the page blocks, the shared texts (footer, 404, search, cookie banner), the project model, the brief form and its inbox, search and sharing data, the photo sizes kept in the media library, the work with Yoast SEO, W3 Total Cache and Cloudflare, and the protection of the sign-in and the files.
 * Version:           3.12.0
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * Author:            AK Brand Development Studio
 * Author URI:        https://akbrand.studio
 * Update URI:        https://akbrand.studio/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ak-brand-core
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'AK_BRAND_CORE_VERSION', '3.12.0' );
define( 'AK_BRAND_CORE_FILE', __FILE__ );
define( 'AK_BRAND_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once AK_BRAND_CORE_DIR . 'includes/studio.php';
require_once AK_BRAND_CORE_DIR . 'includes/letters.php';
require_once AK_BRAND_CORE_DIR . 'includes/practice.php';
require_once AK_BRAND_CORE_DIR . 'includes/content-model.php';
require_once AK_BRAND_CORE_DIR . 'includes/brief.php';
require_once AK_BRAND_CORE_DIR . 'includes/seo.php';
require_once AK_BRAND_CORE_DIR . 'includes/seo-core.php';
require_once AK_BRAND_CORE_DIR . 'includes/consent.php';
require_once AK_BRAND_CORE_DIR . 'includes/focus.php';
require_once AK_BRAND_CORE_DIR . 'includes/blocks.php';
require_once AK_BRAND_CORE_DIR . 'includes/markup.php';
require_once AK_BRAND_CORE_DIR . 'includes/patterns.php';
require_once AK_BRAND_CORE_DIR . 'includes/library.php';
require_once AK_BRAND_CORE_DIR . 'includes/sizes.php';
require_once AK_BRAND_CORE_DIR . 'includes/upgrade.php';
require_once AK_BRAND_CORE_DIR . 'includes/upgrade-texts.php';
require_once AK_BRAND_CORE_DIR . 'includes/shots.php';
require_once AK_BRAND_CORE_DIR . 'includes/speed.php';
require_once AK_BRAND_CORE_DIR . 'includes/cache.php';
require_once AK_BRAND_CORE_DIR . 'includes/connections.php';
require_once AK_BRAND_CORE_DIR . 'includes/security.php';
require_once AK_BRAND_CORE_DIR . 'includes/security-files.php';
require_once AK_BRAND_CORE_DIR . 'includes/security-watch.php';

/**
 * Rewrite rules for /work/ exist only once the post type is registered,
 * so flush on activation after registering, and on deactivation after removing.
 */
register_activation_hook(
	__FILE__,
	static function () {
		ak_brand_register_content_model();
		ak_brand_register_brief();
		ak_brand_seed_capabilities();
		if ( ! wp_next_scheduled( 'ak_brand_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ak_brand_daily' );
		}
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		foreach ( array( 'ak_brand_daily', 'ak_brand_new_day', 'ak_brand_shots_more' ) as $task ) {
			wp_clear_scheduled_hook( $task );
		}
		flush_rewrite_rules();
	}
);

/* Keep the daily housekeeping scheduled even if activation was skipped (e.g. a mu-plugin copy). */
add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( 'ak_brand_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ak_brand_daily' );
		}
	},
	20
);

/* Settings link on the Plugins screen. */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=ak-studio' ) ) . '">' . esc_html__( 'Settings', 'ak-brand-core' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'upload.php?page=ak-photo-copies' ) ) . '">' . esc_html__( 'Photo copies', 'ak-brand-core' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'options-general.php?page=ak-connections' ) ) . '">' . esc_html__( 'Connections', 'ak-brand-core' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'options-general.php?page=ak-security' ) ) . '">' . esc_html__( 'Security', 'ak-brand-core' ) . '</a>'
		);
		return $links;
	}
);
