<?php
/**
 * What the front page's 3D stage (assets/js/stage.js, built from
 * wordpress/stage/src) needs beyond the page itself: where its script is, the
 * campaign photograph behind the statement, and small photographs from the
 * studio's projects for the archive wall. Everything else, words and pictures
 * alike, it reads from the blocks on the page.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

function ak_studio_stage_data( string $version ): array {
	return (array) apply_filters(
		'ak_studio_stage_data',
		array(
			'src'      => add_query_arg( 'ver', $version, get_theme_file_uri( 'assets/js/stage.js' ) ),
			'backdrop' => ak_studio_stage_backdrop(),
			'archive'  => ak_studio_stage_archive(),
		)
	);
}

/** A tall campaign photograph with room beside the figure; empty when the site has none. */
function ak_studio_stage_backdrop(): string {
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'name'           => 'lfd-s8-campaign-movement',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $found ? (string) wp_get_attachment_image_url( $found[0], '2048x2048' ) : '';
}

/** Small photographs from the shoots and shows, a few from each project. */
function ak_studio_stage_archive(): array {
	if ( ! post_type_exists( 'ak_project' ) ) {
		return array();
	}
	$key  = 'ak_stage_archive_' . md5( wp_cache_get_last_changed( 'posts' ) );
	$urls = get_transient( 'ak_stage_archive' );
	if ( is_array( $urls ) && ( $urls['key'] ?? '' ) === $key ) {
		return $urls['list'];
	}
	$sets     = array();
	$projects = get_posts( array( 'post_type' => 'ak_project', 'post_status' => 'publish', 'posts_per_page' => 40, 'orderby' => 'menu_order date' ) );
	foreach ( $projects as $project ) {
		if ( has_term( 'website', 'ak_project_type', $project ) ) {
			continue;
		}
		preg_match_all( '/wp-image-(\d+)/', $project->post_content, $m );
		$set = array();
		foreach ( array_unique( $m[1] ) as $id ) {
			$img = wp_get_attachment_image_src( (int) $id, 'medium' );
			if ( $img && $img[2] > $img[1] ) {
				$set[] = $img[0];
			}
		}
		if ( $set ) {
			$sets[] = $set;
		}
	}
	/* One from each project in turn, so neighbours on the wall differ. */
	$list = array();
	for ( $i = 0; $i < 12 && count( $list ) < 36; $i++ ) {
		foreach ( $sets as $set ) {
			if ( isset( $set[ $i ] ) && ! in_array( $set[ $i ], $list, true ) ) {
				$list[] = $set[ $i ];
			}
		}
	}
	$list = array_slice( $list, 0, 36 );
	set_transient( 'ak_stage_archive', array( 'key' => $key, 'list' => $list ), DAY_IN_SECONDS );
	return $list;
}
