<?php
/**
 * Photo sizes. WordPress makes its own six sizes of every photo; this site
 * needs no others. Sizes asked for by themes and plugins are not created for
 * new photos, and those six are saved as WebP, which is about half the
 * weight (Settings → AK Studio → Photos). Media → Photo copies shows the extra
 * files earlier themes left behind and deletes them on request, and converts
 * the photos that are already in the library.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

const AK_BRAND_CORE_SIZES = array( 'thumbnail', 'medium', 'medium_large', 'large', '1536x1536', '2048x2048' );

add_filter(
	'intermediate_image_sizes_advanced',
	static function ( $sizes ) {
		return 'all' === ak_brand_studio( 'sizes' ) ? $sizes : array_intersect_key( (array) $sizes, array_flip( AK_BRAND_CORE_SIZES ) );
	},
	99
);

/**
 * The smaller sizes of a JPEG are saved as WebP. The photo itself, and the
 * scaled or turned version WordPress makes of some photos, stay JPEG: that is
 * what is shared on social networks and sent to print. A server that cannot
 * write WebP keeps making JPEG; WordPress checks that itself.
 */
add_filter(
	'image_editor_output_format',
	static function ( $formats, $filename = '' ) {
		$filename = (string) $filename;
		if ( 'off' === ak_brand_studio( 'webp' ) || preg_match( '/-(scaled|rotated|e\d+)\.\w+$/', $filename ) || ( '' !== $filename && ak_brand_photo_itself() === $filename ) ) {
			ak_brand_photo_itself( '' );
			return $formats;
		}
		$formats['image/jpeg'] = 'image/webp';
		return $formats;
	},
	10,
	2
);

/**
 * Right after asking for the threshold, WordPress asks in which format to keep
 * the uploaded photo itself. Any answer but "its own" would add a second
 * full-size file next to it.
 */
add_filter(
	'big_image_size_threshold',
	static function ( $threshold, $size = null, $file = '' ) {
		ak_brand_photo_itself( (string) $file );
		return $threshold;
	},
	10,
	3
);

function ak_brand_photo_itself( ?string $file = null ): string {
	static $current = '';
	if ( null !== $file ) {
		$current = $file;
	}
	return $current;
}

function ak_brand_webp_possible(): bool {
	return 'off' !== ak_brand_studio( 'webp' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
}

/**
 * Convert the smaller sizes of a few photos to WebP: make the new files, point
 * the pages that name an old file to the new one, then delete the old files.
 * Stops after some seconds so that no server cuts it off half-way.
 *
 * @return array{next:int,left:int,photos:int,before:int,after:int,failed:int} next = last id seen, 0 when finished.
 */
function ak_brand_webp_batch( int $after ): array {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$until = microtime( true ) + 8;
	$ids   = array_map( intval(...), $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type = 'image/jpeg' AND ID > %d ORDER BY ID", $after ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out   = array( 'next' => 0, 'left' => count( $ids ), 'photos' => 0, 'before' => 0, 'after' => 0, 'failed' => 0 );
	foreach ( $ids as $id ) {
		$out['next'] = $id;
		--$out['left'];
		$done = ak_brand_webp_convert( $id );
		if ( $done ) {
			++$out['photos'];
			$out['before'] += $done['before'];
			$out['after']  += $done['after'];
		} elseif ( null === $done ) {
			++$out['failed'];
		}
		if ( microtime( true ) > $until ) {
			break;
		}
	}
	if ( ! $out['left'] ) {
		$out['next'] = 0;
	}
	return $out;
}

/**
 * One photo.
 *
 * @return array{before:int,after:int}|false|null Bytes; false when there is nothing to do, null when it did not work.
 */
function ak_brand_webp_convert( int $id ) {
	global $wpdb;
	$main = get_attached_file( $id );
	$meta = wp_get_attachment_metadata( $id, true );
	if ( ! $main || ! file_exists( $main ) || empty( $meta['sizes'] ) ) {
		return false;
	}
	if ( file_exists( preg_replace( '/\.\w+$/', '.webp', $main ) ) ) {
		return null; // Another photo of the same name is a WebP already; its files must not be overwritten.
	}
	$dir = dirname( $main );
	$old = array();
	foreach ( $meta['sizes'] as $name => $size ) {
		if ( in_array( $name, AK_BRAND_CORE_SIZES, true ) && 'image/jpeg' === ( $size['mime-type'] ?? '' ) && ! empty( $size['file'] ) ) {
			$old[ $name ] = $size;
		}
	}
	if ( ! $old ) {
		return false;
	}
	$editor = wp_get_image_editor( $main );
	if ( is_wp_error( $editor ) ) {
		return null;
	}
	$make = array_intersect_key( wp_get_registered_image_subsizes(), $old );
	$new  = $editor->multi_resize( $make );
	$sum  = array( 'before' => 0, 'after' => 0 );
	$swap = array();
	foreach ( $old as $name => $size ) {
		$path = path_join( $dir, wp_basename( $size['file'] ) );
		if ( empty( $new[ $name ]['file'] ) || 'image/webp' !== ( $new[ $name ]['mime-type'] ?? '' ) ) {
			continue;
		}
		$sum['before'] += file_exists( $path ) ? (int) filesize( $path ) : 0;
		$sum['after']  += (int) filesize( path_join( $dir, $new[ $name ]['file'] ) );
		$meta['sizes'][ $name ] = $new[ $name ];
		$swap[ $size['file'] ]  = $new[ $name ]['file'];
	}
	if ( ! $swap ) {
		return null;
	}
	wp_update_attachment_metadata( $id, $meta );

	$folder = trailingslashit( dirname( (string) get_post_meta( $id, '_wp_attached_file', true ) ) );
	$folder = './' === $folder ? '' : $folder;
	$pairs  = array();
	foreach ( $swap as $from => $to ) {
		$pairs[ '/' . $folder . $from ] = '/' . $folder . $to;
	}
	foreach ( array_keys( $pairs ) as $from ) {
		$posts = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_content LIKE %s", '%' . $wpdb->esc_like( $from ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $posts as $post_id ) {
			$post = get_post( (int) $post_id );
			$text = strtr( $post->post_content, $pairs );
			$same = md5( $post->post_content . '|' . $post->post_excerpt . '|' . $post->post_title ) === get_post_meta( $post->ID, '_ak_seed_hash', true );
			$wpdb->update( $wpdb->posts, array( 'post_content' => $text ), array( 'ID' => $post->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the text is the same; only a file name changes.
			clean_post_cache( $post->ID );
			if ( $same ) {
				update_post_meta( $post->ID, '_ak_seed_hash', md5( $text . '|' . $post->post_excerpt . '|' . $post->post_title ) );
			}
		}
	}
	$keep = array( wp_basename( $main ), (string) ( $meta['original_image'] ?? '' ) );
	$keep = array_merge( $keep, wp_list_pluck( $meta['sizes'], 'file' ) );
	foreach ( array_keys( $swap ) as $file ) {
		if ( ! in_array( $file, $keep, true ) && ! ak_brand_file_in_use( $file ) ) {
			ak_brand_delete_copy( path_join( $dir, $file ) );
		}
	}
	ak_brand_pages_changed();
	return $sum;
}

/**
 * The extra copies of one photo: files listed under a size that is not
 * WordPress's own. A file that also serves one of WordPress's sizes, or the
 * photo itself, is never listed.
 *
 * @return array<string,string> size name => file name
 */
function ak_brand_extra_copies( int $id ): array {
	$meta = wp_get_attachment_metadata( $id, true );
	if ( empty( $meta['sizes'] ) || ! is_array( $meta['sizes'] ) ) {
		return array();
	}
	$keep  = array( basename( (string) ( $meta['file'] ?? '' ) ), (string) ( $meta['original_image'] ?? '' ) );
	$extra = array();
	foreach ( $meta['sizes'] as $name => $size ) {
		if ( in_array( $name, AK_BRAND_CORE_SIZES, true ) ) {
			$keep[] = (string) ( $size['file'] ?? '' );
		} elseif ( ! empty( $size['file'] ) ) {
			$extra[ $name ] = (string) $size['file'];
		}
	}
	return array_filter( $extra, static fn( $file ) => ! in_array( $file, $keep, true ) );
}

/** Delete one copy, and the twin that image optimisers such as EWWW keep next to it (photo.jpg.webp). */
function ak_brand_delete_copy( string $path ): void {
	ak_brand_pages_changed(); // A stored page may still name the file.
	wp_delete_file( $path );
	if ( file_exists( $path . '.webp' ) ) {
		wp_delete_file( $path . '.webp' );
	}
}

/**
 * Whether a page, a builder layout or a setting links to this exact file.
 */
function ak_brand_file_in_use( string $file ): bool {
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $file ) . '%';
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type <> 'revision' LIMIT 1", $like ) )
		|| (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_value LIKE %s AND meta_key <> '_wp_attachment_metadata' LIMIT 1", $like ) )
		|| (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT LIKE %s LIMIT 1", $like, $wpdb->esc_like( '_transient' ) . '%' ) );
	// phpcs:enable
}

/**
 * Look through a batch of photos; delete their extra copies when asked to.
 *
 * @return array{next:int,photos:int,files:int,bytes:int,used:int} next = last id seen, 0 when finished.
 */
function ak_brand_copies_batch( int $after, bool $delete ): array {
	global $wpdb;
	$ids = array_map( intval(...), $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE %s AND ID > %d ORDER BY ID LIMIT 40", 'image/%', $after ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out = array( 'next' => 0, 'photos' => 0, 'files' => 0, 'bytes' => 0, 'used' => 0 );
	foreach ( $ids as $id ) {
		$out['next'] = $id;
		$extra       = ak_brand_extra_copies( $id );
		$main        = get_attached_file( $id );
		if ( ! $extra || ! $main ) {
			continue;
		}
		$meta  = wp_get_attachment_metadata( $id, true );
		$found = array();
		foreach ( $extra as $name => $file ) {
			$path = path_join( dirname( $main ), wp_basename( $file ) );
			if ( isset( $found[ $file ] ) ) {
				unset( $meta['sizes'][ $name ] ); // Two sizes, one file.
				continue;
			}
			if ( ! file_exists( $path ) ) {
				unset( $meta['sizes'][ $name ] );
				continue;
			}
			if ( ak_brand_file_in_use( $file ) ) {
				++$out['used'];
				continue;
			}
			$found[ $file ] = true;
			++$out['files'];
			$out['bytes'] += (int) filesize( $path ) + ( file_exists( $path . '.webp' ) ? (int) filesize( $path . '.webp' ) : 0 );
			if ( $delete ) {
				ak_brand_delete_copy( $path );
				unset( $meta['sizes'][ $name ] );
			}
		}
		if ( $found ) {
			++$out['photos'];
		}
		if ( $delete ) {
			wp_update_attachment_metadata( $id, $meta );
		}
	}
	if ( count( $ids ) < 40 ) {
		$out['next'] = 0;
	}
	return $out;
}

/**
 * Pictures imported with the launch content that nothing on the site uses any more.
 *
 * @return array<int,string> attachment id => file name
 */
function ak_brand_unused_launch_pictures(): array {
	global $wpdb;
	$map = get_option( 'akbrand_seed_media', array() );
	$out = array();
	foreach ( is_array( $map ) ? $map : array() as $file => $id ) {
		$id = (int) $id;
		if ( ! wp_attachment_is_image( $id ) || in_array( $file, array( 'ak-share.jpg', 'ak-site-icon.png' ), true ) || (int) get_option( 'site_icon' ) === $id ) {
			continue;
		}
		$name = preg_replace( '/(-scaled)?\.\w+$/', '', wp_basename( (string) get_attached_file( $id ) ) );
		$as   = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s LIMIT 1", (string) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$own  = $wpdb->esc_like( $name ) . '%';
		$use  = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment') AND post_content LIKE %s LIMIT 1", '%/' . $own ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			|| $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE post_id <> %d AND meta_value LIKE %s LIMIT 1", $id, '%/' . $own ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( '' !== $name && ! $as && ! $use ) {
			$out[ $id ] = (string) $file;
		}
	}
	return $out;
}

add_action(
	'admin_post_ak_unused_pictures',
	static function () {
		check_admin_referer( 'ak_unused_pictures' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'ak-brand-core' ), 403 );
		}
		$chosen = isset( $_POST['ids'] ) ? array_map( absint(...), (array) wp_unslash( $_POST['ids'] ) ) : array();
		foreach ( array_intersect( $chosen, array_keys( ak_brand_unused_launch_pictures() ) ) as $id ) {
			wp_delete_attachment( $id, true );
		}
		wp_safe_redirect( admin_url( 'upload.php?page=ak-photo-copies&done=1' ) );
		exit;
	}
);

add_action(
	'admin_menu',
	static function () {
		add_media_page( __( 'Photo copies', 'ak-brand-core' ), __( 'Photo copies', 'ak-brand-core' ), 'manage_options', 'ak-photo-copies', 'ak_brand_copies_page' );
	}
);

add_action(
	'wp_ajax_ak_photo_copies',
	static function () {
		check_ajax_referer( 'ak_photo_copies', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json( array( 'error' => __( 'Not allowed.', 'ak-brand-core' ) ), 403 );
		}
		if ( isset( $_POST['webp'] ) ) {
			wp_send_json( ak_brand_webp_possible() ? ak_brand_webp_batch( isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0 ) : array( 'error' => __( 'this server cannot write WebP files', 'ak-brand-core' ) ) );
		}
		wp_send_json( ak_brand_copies_batch( isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0, isset( $_POST['delete'] ) ) );
	}
);

function ak_brand_copies_page(): void {
	$unused = ak_brand_unused_launch_pictures();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Photo copies', 'ak-brand-core' ); ?></h1>
		<p style="max-width:46rem"><?php esc_html_e( 'WordPress keeps up to six smaller sizes of each photo, so a phone does not download the large file. Everything beyond those was made for a theme or plugin. This page finds such extra files. Your original photos and WordPress’s own sizes are never touched, and a copy that some page links to directly is kept.', 'ak-brand-core' ); ?></p>
		<p>
			<button type="button" class="button button-primary" data-look><?php esc_html_e( 'Look for extra copies', 'ak-brand-core' ); ?></button>
			<button type="button" class="button" data-clean hidden><?php esc_html_e( 'Delete the extra copies', 'ak-brand-core' ); ?></button>
		</p>
		<p role="status" data-result></p>
		<h2><?php esc_html_e( 'Lighter files', 'ak-brand-core' ); ?></h2>
		<?php if ( ak_brand_webp_possible() ) : ?>
			<p style="max-width:46rem"><?php esc_html_e( 'New photos get their six sizes as WebP: the same picture at about half the weight. This converts the photos that are already here and replaces their old JPEG sizes. The photos you uploaded stay as they are. Make a backup first, and keep this page open until it has finished.', 'ak-brand-core' ); ?></p>
			<p><button type="button" class="button" data-webp><?php esc_html_e( 'Convert to WebP', 'ak-brand-core' ); ?></button></p>
			<p role="status" data-webp-result></p>
		<?php else : ?>
			<p><?php esc_html_e( 'WebP is switched off in Settings → AK Studio, or this server cannot write it.', 'ak-brand-core' ); ?></p>
		<?php endif; ?>
		<h2><?php esc_html_e( 'Launch pictures no page uses', 'ak-brand-core' ); ?></h2>
		<?php if ( ! $unused ) : ?>
			<p><?php esc_html_e( 'None: every picture that came with the site is in use.', 'ak-brand-core' ); ?></p>
		<?php else : ?>
			<p style="max-width:46rem"><?php esc_html_e( 'These came with the site and appear nowhere now. Tick the ones you do not need; deleting cannot be undone.', 'ak-brand-core' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ak_unused_pictures">
				<?php wp_nonce_field( 'ak_unused_pictures' ); ?>
				<ul style="display:flex;flex-wrap:wrap;gap:16px">
					<?php foreach ( $unused as $id => $file ) : ?>
						<li style="width:170px"><label><?php echo wp_get_attachment_image( $id, 'medium', false, array( 'style' => 'width:170px;height:110px;object-fit:cover;display:block;margin-bottom:6px' ) ); ?><input type="checkbox" name="ids[]" value="<?php echo (int) $id; ?>"> <?php echo esc_html( $file ); ?></label></li>
					<?php endforeach; ?>
				</ul>
				<p><button class="button" type="submit"><?php esc_html_e( 'Delete the ticked pictures', 'ak-brand-core' ); ?></button></p>
			</form>
		<?php endif; ?>
	</div>
	<script>
	(() => {
		const nonce = <?php echo wp_json_encode( wp_create_nonce( 'ak_photo_copies' ) ); ?>;
		const look = document.querySelector('[data-look]'), clean = document.querySelector('[data-clean]'), out = document.querySelector('[data-result]');
		const mb = (b) => (b / 1048576).toFixed(1) + ' MB';
		const run = async (del) => {
			look.disabled = clean.disabled = true;
			const sum = { photos: 0, files: 0, bytes: 0, used: 0 };
			let after = 0;
			try {
				do {
					const body = new URLSearchParams({ action: 'ak_photo_copies', nonce, after });
					if (del) body.append('delete', '1');
					const res = await (await fetch(ajaxurl, { method: 'POST', body, credentials: 'same-origin' })).json();
					if (res.error || typeof res.next !== 'number') throw new Error(res.error || 'No answer');
					Object.keys(sum).forEach((k) => { sum[k] += res[k]; });
					after = res.next;
					out.textContent = `${del ? 'Deleted' : 'Found'} so far: ${sum.files} files, ${mb(sum.bytes)}…`;
				} while (after);
				const kept = sum.used ? ` ${sum.used} more are linked from a page and stay.` : '';
				out.textContent = del
					? `Done: ${sum.files} extra files deleted, ${mb(sum.bytes)} freed.${kept}`
					: (sum.files ? `${sum.files} extra files of ${sum.photos} photos, ${mb(sum.bytes)}.${kept}` : `No extra copies.${kept}`);
				clean.hidden = del || !sum.files;
			} catch (e) {
				out.textContent = `Stopped: ${e.message}. Nothing is lost; run it again to continue.`;
			}
			look.disabled = clean.disabled = false;
		};
		const webp = document.querySelector('[data-webp]'), report = document.querySelector('[data-webp-result]');
		if (webp) webp.addEventListener('click', async () => {
			if (!window.confirm('Convert the smaller sizes of every photo to WebP? The photos themselves stay.')) return;
			webp.disabled = true;
			const sum = { photos: 0, before: 0, after: 0, failed: 0 };
			let after = 0;
			try {
				do {
					const res = await (await fetch(ajaxurl, { method: 'POST', body: new URLSearchParams({ action: 'ak_photo_copies', nonce, after, webp: 1 }), credentials: 'same-origin' })).json();
					if (res.error || typeof res.next !== 'number') throw new Error(res.error || 'No answer');
					Object.keys(sum).forEach((k) => { sum[k] += res[k]; });
					after = res.next;
					report.textContent = `Converted ${sum.photos} photos; ${res.left} left to look at…`;
				} while (after);
				report.textContent = (sum.photos ? `Done: ${sum.photos} photos, ${mb(sum.before)} became ${mb(sum.after)}.` : 'Nothing to convert.') + (sum.failed ? ` ${sum.failed} could not be converted and stay as they were.` : '');
			} catch (e) {
				report.textContent = `Stopped: ${e.message}. Nothing is lost; run it again to continue.`;
			}
			webp.disabled = false;
		});
		look.addEventListener('click', () => run(false));
		clean.addEventListener('click', () => { if (window.confirm('Delete the extra copies? The photos themselves stay.')) run(true); });
	})();
	</script>
	<?php
}
