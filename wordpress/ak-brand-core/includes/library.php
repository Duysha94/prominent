<?php
/**
 * Content the plugins bring to the site: finding what was imported, and
 * creating or refreshing it without ever overwriting someone's edits.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Attachment id for a launch file by its name (0 when it is not in the library).
 */
function ak_brand_seed_attachment( string $file ): int {
	$map = get_option( 'akbrand_seed_media', array() );
	$id  = is_array( $map ) && isset( $map[ $file ] ) ? (int) $map[ $file ] : 0;
	return $id && get_post( $id ) ? $id : 0;
}

/**
 * Create or update one seeded post. Returns [id, verb].
 *
 * @param array<string,mixed> $data     wp_insert_post data (without ID).
 * @param string              $key      Seed key.
 * @param WP_Post|null        $existing Existing post at the same address.
 * @param bool                $replace  Replace an existing post not created by the installer.
 * @return array{0:int,1:string}
 */
function ak_brand_seed_upsert( array $data, string $key, ?WP_Post $existing, bool $replace = false ): array {
	$src     = md5( (string) ( $data['post_content'] ?? '' ) . '|' . ( $data['post_excerpt'] ?? '' ) . '|' . ( $data['post_title'] ?? '' ) );
	$as_saved = static function ( int $id ): string {
		$p = get_post( $id );
		return $p ? md5( $p->post_content . '|' . $p->post_excerpt . '|' . $p->post_title ) : '';
	};
	$stamp   = static function ( int $id ) use ( $key, $src, $as_saved ) {
		update_post_meta( $id, '_ak_seed_key', $key );
		update_post_meta( $id, '_ak_seed_src', $src );
		update_post_meta( $id, '_ak_seed_hash', $as_saved( $id ) );
	};

	if ( ! $existing ) {
		$id = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		$stamp( (int) $id );
		return array( (int) $id, 'created' );
	}

	$owned = (bool) get_post_meta( $existing->ID, '_ak_seed_key', true );
	if ( $owned ) {
		if ( (string) get_post_meta( $existing->ID, '_ak_seed_src', true ) === $src ) {
			return array( $existing->ID, 'up to date' );
		}
		$installed = (string) get_post_meta( $existing->ID, '_ak_seed_hash', true );
		if ( $installed && $installed !== $as_saved( $existing->ID ) ) {
			return array( $existing->ID, 'kept (edited by you)' );
		}
	} elseif ( ! $replace && ! in_array( $existing->post_status, array( 'draft', 'auto-draft' ), true ) ) {
		// Published content that predates the installer is never overwritten silently.
		// Unpublished drafts (such as WordPress's sample privacy page) are fair game.
		return array( $existing->ID, 'kept (already existed)' );
	}

	$data['ID'] = $existing->ID;
	$id         = wp_update_post( wp_slash( $data ), true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}
	if ( ! $owned ) {
		// A page built with Elementor would otherwise keep showing the builder's layout.
		delete_post_meta( $existing->ID, '_elementor_edit_mode' );
		delete_post_meta( $existing->ID, '_wp_page_template' );
	}
	$stamp( $existing->ID );
	return array( $existing->ID, $owned ? 'updated' : 'replaced' );
}

/**
 * Bring one file into the media library, tagged with its key so it is never
 * imported twice. The file is copied; the original stays where it is.
 *
 * @param array{alt?:string,caption?:string} $about Alt text and caption.
 * @return int Attachment id, 0 on failure.
 */
function ak_brand_import_file( string $src, string $key, array $about = array() ): int {
	$known = ak_brand_seed_attachment( $key );
	if ( $known || ! is_readable( $src ) ) {
		return $known;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$tmp = wp_tempnam( $key );
	if ( ! $tmp || ! copy( $src, $tmp ) ) {
		return 0;
	}
	$title = ucfirst( (string) preg_replace( '/\.\w+$/', '', str_replace( '-', ' ', $key ) ) );
	$id    = media_handle_sideload( array( 'name' => $key, 'tmp_name' => $tmp ), 0, $title, array( 'post_excerpt' => $about['caption'] ?? '' ) );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	if ( ! empty( $about['alt'] ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $about['alt'] );
	}
	update_post_meta( $id, '_ak_seed_key', $key );
	update_post_meta( $id, '_ak_seed_file_hash', md5_file( $src ) );
	$map         = get_option( 'akbrand_seed_media', array() );
	$map         = is_array( $map ) ? $map : array();
	$map[ $key ] = $id;
	update_option( 'akbrand_seed_media', $map, false );
	return (int) $id;
}
