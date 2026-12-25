<?php
/**
 * Plugin Name:       AK Launch Content
 * Description:       The launch pages, projects, journal, photographs and films of AK Brand Development Studio, installed once under Tools → AK launch content. After that this plugin can be deleted: everything it installed stays in WordPress.
 * Version:           3.10.0
 * Requires at least: 7.2
 * Requires PHP:      8.4
 * Requires Plugins:  ak-brand-core
 * Author:            AK Brand Development Studio
 * Update URI:        https://akbrand.studio/
 * License:           GPL-2.0-or-later
 * Text Domain:       ak-brand-core
 *
 * @package AK_Launch_Content
 */

defined( 'ABSPATH' ) || exit;

define( 'AK_LAUNCH_VERSION', '3.10.0' );
define( 'AK_LAUNCH_DIR', plugin_dir_path( __FILE__ ) );

add_action(
	'plugins_loaded',
	static function () {
		if ( ! defined( 'AK_BRAND_CORE_VERSION' ) || AK_LAUNCH_VERSION !== AK_BRAND_CORE_VERSION ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( /* translators: %s: version */ __( 'AK Launch Content %1$s works with AK Brand Core of the same version. Install both from one set of files.', 'ak-brand-core' ), AK_LAUNCH_VERSION ) ) . '</p></div>';
				}
			);
			return;
		}
		foreach ( array( 'media-focus', 'media', 'pages', 'projects', 'posts', 'installer' ) as $file ) {
			require_once AK_LAUNCH_DIR . 'includes/' . $file . '.php';
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=ak-install' ) ) . '">' . esc_html__( 'Install the content', 'ak-brand-core' ) . '</a>' );
		return $links;
	}
);
