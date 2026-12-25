<?php
/**
 * Website screenshots that keep themselves up to date.
 *
 * A web host has no browser, so the pictures are taken by a small robot in the
 * studio's GitHub repository (site-shots/): once a day it opens every website
 * in the portfolio, compares it with its last picture and photographs it again
 * when it has changed, together with a short film of its home page being
 * scrolled, which plays on the project's card under the pointer. This file is the other half: it tells the robot which
 * websites there are, and once a day brings new pictures into the media
 * library and onto the projects. A project whose pictures were chosen by hand
 * is left alone (Website screens block → Keep up to date).
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/* ── What the robot asks for: the list of websites ─────────────────── */

/**
 * Published projects with a Website screens block that keeps itself up to date.
 *
 * @return array<int,array{id:int,domain:string,attrs:array<string,mixed>}>
 */
function ak_brand_shot_projects(): array {
	$out   = array();
	$posts = get_posts( array( 'post_type' => 'ak_project', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 200, 'orderby' => 'menu_order', 'order' => 'ASC', 's' => 'wp:ak/screens', 'search_columns' => array( 'post_content' ), 'suppress_filters' => false ) );
	foreach ( $posts as $post ) {
		$attrs  = ak_bk_first_block_attrs( $post->ID, 'ak/screens' );
		$domain = ak_brand_shot_domain( (string) ( $attrs['domain'] ?? '' ) );
		if ( $domain && false !== ( $attrs['auto'] ?? true ) ) {
			$out[] = array( 'id' => $post->ID, 'domain' => $domain, 'attrs' => $attrs );
		}
	}
	return $out;
}

/** "https://www.Example.co.uk/en" => "www.example.co.uk", '' when it is not an address. */
function ak_brand_shot_domain( string $text ): string {
	$text = strtolower( trim( (string) preg_replace( '#^https?://|/.*$#i', '', trim( wp_strip_all_tags( $text ) ) ) ) );
	return preg_match( '/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/', $text ) ? $text : '';
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'ak-brand/v1',
			'/sites',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true', // The same addresses are on the public project pages.
				'callback'            => static function () {
					$list = array();
					foreach ( ak_brand_shot_projects() as $p ) {
						$paths            = array_filter( array_map( trim(...), preg_split( '/\R/', (string) ( $p['attrs']['paths'] ?? '' ) ) ), static fn( $x ) => str_starts_with( $x, '/' ) );
						$list[ $p['domain'] ] = array( 'domain' => $p['domain'], 'pages' => array_slice( array_values( $paths ), 0, 2 ) );
					}
					return array_values( $list );
				},
			)
		);
	}
);

/* ── Bringing new pictures in ──────────────────────────────────────── */

/** Pictures come only over a protected connection, so nobody can put in others on the way. */
function ak_brand_shots_source_ok( string $source ): bool {
	return (bool) apply_filters( 'ak_brand_shots_source_ok', str_starts_with( $source, 'https://' ), $source );
}

/**
 * The robot's report.
 *
 * @return array{checked:string,wall:array<string,mixed>,sites:array<string,array<string,mixed>>}|WP_Error
 */
function ak_brand_shots_report() {
	$source = (string) ak_brand_studio( 'shots_source' );
	if ( ! ak_brand_shots_source_ok( $source ) ) {
		return new WP_Error( 'ak_shots_off', __( 'Automatic screenshots are switched off in Settings → AK Studio, or their address there does not begin with https://.', 'ak-brand-core' ) );
	}
	$res  = wp_safe_remote_get( $source, array( 'timeout' => 15, 'limit_response_size' => MB_IN_BYTES ) );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	if ( 404 === $code ) {
		return new WP_Error( 'ak_shots_none', __( 'The robot has not taken any pictures yet.', 'ak-brand-core' ) );
	}
	$data = 200 === $code ? json_decode( (string) wp_remote_retrieve_body( $res ), true ) : null;
	if ( ! is_array( $data ) || ! is_array( $data['sites'] ?? null ) ) {
		/* translators: %s: reason */
		return new WP_Error( 'ak_shots_unread', sprintf( __( 'The robot’s report could not be read (%s).', 'ak-brand-core' ), is_wp_error( $res ) ? $res->get_error_message() : $code ) );
	}
	$sites = array();
	foreach ( $data['sites'] as $site ) {
		$domain = ak_brand_shot_domain( is_array( $site ) ? (string) ( $site['domain'] ?? '' ) : '' );
		if ( $domain ) {
			$sites[ $domain ] = $site;
		}
	}
	// Websites whose host does not let the robot in start with the pictures that came with the plugin.
	foreach ( (array) wp_json_file_decode( AK_BRAND_CORE_DIR . 'assets/shots/manifest.json', array( 'associative' => true ) ) as $domain => $shots ) {
		if ( empty( $sites[ $domain ]['shots'] ) && is_array( $shots ) ) {
			$sites[ $domain ] = array_merge( array( 'ok' => true ), $sites[ $domain ] ?? array(), array( 'shots' => $shots ) );
		}
	}
	return array( 'checked' => (string) ( $data['checked'] ?? '' ), 'wall' => is_array( $data['wall'] ?? null ) ? $data['wall'] : array(), 'sites' => $sites );
}

/**
 * One picture from the robot, or its film, in the media library.
 *
 * @param array<string,mixed> $shot   Its line in the report.
 * @param string              $domain Website.
 * @param string              $view   desktop, desktop-2, phone …, film or wall.
 * @return int Attachment id, 0 when the picture is not usable.
 */
function ak_brand_shot_import( array $shot, string $domain, string $view ): int {
	$sha  = (string) ( $shot['sha256'] ?? '' );
	$file = (string) ( $shot['file'] ?? '' );
	$film = 'film' === $view;
	if ( ! preg_match( '/^[0-9a-f]{64}$/', $sha ) || ! preg_match( '#^[a-z0-9.-]+/[a-z0-9-]+\.' . ( $film ? 'mp4' : 'jpg' ) . '$#', $file ) || str_contains( $file, '..' ) ) {
		return 0;
	}
	$known = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_ak_shot', 'meta_value' => $sha ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $known ) {
		return (int) $known[0];
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$tmp = wp_tempnam( $file );
	$own = AK_BRAND_CORE_DIR . 'assets/shots/' . $file;
	if ( is_readable( $own ) ) {
		$got = copy( $own, $tmp );
	} else {
		$res = wp_safe_remote_get( trailingslashit( dirname( (string) ak_brand_studio( 'shots_source' ) ) ) . $file, array( 'timeout' => 30, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 6 * MB_IN_BYTES ) );
		$got = ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res );
	}
	$same = $got && hash_file( 'sha256', $tmp ) === $sha;
	$dim  = $same && ! $film ? wp_getimagesize( $tmp ) : false;
	$fine = $film
		? $same && 'ftyp' === file_get_contents( $tmp, false, null, 4, 4 ) // An MP4 says so in its first bytes.
		: $dim && 'image/jpeg' === $dim['mime'] && $dim[0] >= 300 && $dim[0] <= 6000 && $dim[1] <= 6000;
	if ( ! $fine ) {
		wp_delete_file( $tmp );
		return 0;
	}
	$title = match ( true ) {
		'wall' === $view                  => __( 'Websites designed and built by the studio', 'ak-brand-core' ),
		/* translators: %s: website address */
		$film                             => sprintf( __( '%s, scrolled from top to bottom', 'ak-brand-core' ), $domain ),
		/* translators: %s: website address */
		str_starts_with( $view, 'phone' ) => sprintf( __( '%s on a phone', 'ak-brand-core' ), $domain ),
		/* translators: %s: website address */
		default                           => sprintf( __( '%s on a computer', 'ak-brand-core' ), $domain ),
	};
	$name  = 'wall' === $view ? 'websites-wall.jpg' : 'site-' . str_replace( '.', '-', $domain ) . '-' . $view . ( $film ? '.mp4' : '.jpg' );
	$id   = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_ak_shot', $sha );
	if ( ! $film ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $title );
	}
	return (int) $id;
}

/**
 * Put new pictures on the projects.
 *
 * @return array{error:string,updated:string[],left:int} left = websites that did not fit into the time and wait for the next call.
 */
function ak_brand_shots_sync( int $seconds = 20 ): array {
	$out    = array( 'error' => '', 'updated' => array(), 'left' => 0 );
	$report = ak_brand_shots_report();
	$state  = (array) get_option( 'akbrand_shots', array() );
	if ( is_wp_error( $report ) ) {
		$out['error']   = $report->get_error_message();
		$state['error'] = $out['error'];
		update_option( 'akbrand_shots', $state, false );
		return $out;
	}
	$until = microtime( true ) + $seconds;
	$sites = array();
	foreach ( ak_brand_shot_projects() as $p ) {
		$site  = $report['sites'][ $p['domain'] ] ?? null;
		$shots = is_array( $site['shots'] ?? null ) ? $site['shots'] : array();
		$sites[ $p['domain'] ] = array(
			'checked' => (string) ( $site['checked'] ?? '' ),
			'changed' => (string) ( $site['changed'] ?? '' ),
			'ok'      => ! $site || ! empty( $site['ok'] ),
			'note'    => sanitize_text_field( (string) ( $site['note'] ?? ( $site ? '' : __( 'The robot will photograph this website on its next round.', 'ak-brand-core' ) ) ) ),
			'hint'    => sanitize_text_field( (string) ( $site['hint'] ?? '' ) ),
		);
		if ( ! isset( $shots['desktop'], $shots['phone'] ) ) {
			continue;
		}
		$stamp = md5( '2' . wp_json_encode( array_map( static fn( $s ) => $s['sha256'] ?? '', $shots ) ) ); // 2: with films, since 3.8.0.
		if ( get_post_meta( $p['id'], '_ak_shots', true ) === $stamp ) {
			continue;
		}
		if ( microtime( true ) > $until ) {
			++$out['left'];
			continue;
		}
		$done = ak_brand_shots_apply( $p, $shots );
		if ( 'all' === $done ) {
			update_post_meta( $p['id'], '_ak_shots', $stamp );
			$out['updated'][] = $p['domain'];
		} else {
			$sites[ $p['domain'] ]['note'] = $done ? __( 'The pictures are new, but the film did not download. It will be tried again tomorrow.', 'ak-brand-core' ) : __( 'The new pictures did not download. They will be tried again tomorrow.', 'ak-brand-core' );
		}
	}
	$wall = (int) ( $state['wall'] ?? 0 );
	if ( $report['wall'] && ! $out['left'] ) {
		$wall = ak_brand_shots_wall( $report['wall'], $wall );
	}
	update_option( 'akbrand_shots', array( 'error' => '', 'fetched' => time(), 'checked' => $report['checked'], 'wall' => $wall, 'sites' => $sites ), false );
	return $out;
}

/**
 * One project: import its pictures and film, then change the block and the featured image.
 *
 * @param array{id:int,domain:string,attrs:array<string,mixed>} $p     Project.
 * @param array<string,array<string,mixed>>                    $shots Pictures by view.
 * @return string all, pictures (without the film), or '' when nothing changed.
 */
function ak_brand_shots_apply( array $p, array $shots ): string {
	$new = array();
	foreach ( array( 'desktop', 'desktop-2', 'desktop-3', 'phone', 'phone-2', 'phone-3', 'film' ) as $view ) {
		if ( is_array( $shots[ $view ] ?? null ) ) {
			$new[ $view ] = ak_brand_shot_import( $shots[ $view ], $p['domain'], $view );
		}
	}
	if ( empty( $new['desktop'] ) || empty( $new['phone'] ) ) {
		return ''; // Both or nothing: a computer and a phone always show the same site.
	}
	$pick = static function ( string ...$views ) use ( $new ): array {
		$ids = array_filter( array_map( static fn( $v ) => $new[ $v ] ?? 0, $views ) );
		return array_values( array_map( static fn( $id ) => array( 'id' => $id, 'url' => (string) wp_get_attachment_url( $id ) ), $ids ) );
	};
	$set  = array(
		'desktopId'  => $new['desktop'],
		'desktopUrl' => (string) wp_get_attachment_url( $new['desktop'] ),
		'mobileId'   => $new['phone'],
		'mobileUrl'  => (string) wp_get_attachment_url( $new['phone'] ),
		'pages'      => $pick( 'desktop-2', 'desktop-3' ),
		'phones'     => $pick( 'phone-2', 'phone-3' ),
		'filmId'     => $new['film'] ?? 0, // A site of a single screen has none.
		'filmUrl'    => empty( $new['film'] ) ? '' : (string) wp_get_attachment_url( $new['film'] ),
	);
	$post = get_post( $p['id'] );
	$done = false;
	$text = (string) preg_replace_callback(
		'#(<!-- wp:ak/screens )(\{.*?\})( /-->)#s',
		static function ( $m ) use ( $p, $set, &$done ) {
			$attrs = json_decode( $m[2], true );
			if ( $done || ! is_array( $attrs ) || ak_brand_shot_domain( (string) ( $attrs['domain'] ?? '' ) ) !== $p['domain'] ) {
				return $m[0];
			}
			$done = true;
			return $m[1] . serialize_block_attributes( array_merge( $attrs, $set ) ) . $m[3];
		},
		$post->post_content
	);
	if ( ! $done ) {
		return '';
	}
	$old = array_merge( array( (int) ( $p['attrs']['desktopId'] ?? 0 ), (int) ( $p['attrs']['mobileId'] ?? 0 ), (int) ( $p['attrs']['filmId'] ?? 0 ) ), array_map( intval(...), wp_list_pluck( (array) ( $p['attrs']['pages'] ?? array() ), 'id' ) ), array_map( intval(...), wp_list_pluck( (array) ( $p['attrs']['phones'] ?? array() ), 'id' ) ) );

	$filtered = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	kses_remove_filters(); // The daily run has no user; the text is the page's own.
	ak_brand_upgrade_save( $post, array( 'post_content' => $text ) );
	if ( $filtered ) {
		kses_init_filters();
	}
	if ( in_array( (int) get_post_thumbnail_id( $post ), array_merge( array( 0 ), $old ), true ) ) {
		set_post_thumbnail( $post, $new['desktop'] );
	}
	// The robot's own earlier pictures go; pictures somebody uploaded stay in the library.
	foreach ( array_diff( array_filter( $old ), $new ) as $id ) {
		if ( get_post_meta( $id, '_ak_shot', true ) && ! ak_brand_shot_shown( $id ) ) {
			wp_delete_attachment( $id, true );
		}
	}
	return isset( $new['film'] ) && ! $new['film'] ? 'pictures' : 'all';
}

/**
 * The wall of websites behind some headings: the one that came with the launch
 * content, or an earlier one from the robot, gives way to the new one. A
 * heading with a picture of your own is not touched.
 *
 * @param array<string,mixed> $shot The picture's line in the report.
 * @param int                 $last The wall in use now, 0 before the first one.
 * @return int The wall in use from now on.
 */
function ak_brand_shots_wall( array $shot, int $last ): int {
	$seed = (array) get_option( 'akbrand_seed_media', array() );
	$old  = array_filter( array( $last, (int) ( $seed['web-wall.jpg'] ?? 0 ) ) );
	$new  = $old ? ak_brand_shot_import( $shot, 'wall', 'wall' ) : 0;
	if ( ! $new || $new === $last ) {
		return $last;
	}
	$url      = (string) wp_get_attachment_url( $new );
	$filtered = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	kses_remove_filters();
	foreach ( ak_brand_upgrade_find( 'wp:ak/page-header' ) as $post ) {
		$text = (string) preg_replace_callback(
			'#(<!-- wp:ak/page-header )(\{.*?\})( /-->)#s',
			static function ( $m ) use ( $old, $new, $url ) {
				$attrs = json_decode( $m[2], true );
				return is_array( $attrs ) && in_array( (int) ( $attrs['mediaId'] ?? 0 ), $old, true )
					? $m[1] . serialize_block_attributes( array_merge( $attrs, array( 'mediaId' => $new, 'mediaUrl' => $url ) ) ) . $m[3]
					: $m[0];
			},
			$post->post_content
		);
		ak_brand_upgrade_save( $post, array( 'post_content' => $text ) );
		if ( in_array( (int) get_post_thumbnail_id( $post ), $old, true ) ) {
			set_post_thumbnail( $post, $new );
		}
	}
	if ( $filtered ) {
		kses_init_filters();
	}
	if ( $last && get_post_meta( $last, '_ak_shot', true ) && ! ak_brand_shot_shown( $last ) ) {
		wp_delete_attachment( $last, true );
	}
	return $new;
}

/** Whether a picture is the wall of websites, the first one or the robot's. */
function ak_brand_is_wall( int $id ): bool {
	return $id && in_array( $id, array( (int) ( get_option( 'akbrand_shots' )['wall'] ?? 0 ), ak_brand_seed_attachment( 'web-wall.jpg' ) ), true );
}

/** Whether a picture is still on some page, or stands for some project. */
function ak_brand_shot_shown( int $id ): bool {
	global $wpdb;
	$file = '%/' . $wpdb->esc_like( wp_basename( (string) get_attached_file( $id ) ) ) . '%';
	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type NOT IN ('revision','attachment') LIMIT 1", $file ) )
		|| (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s LIMIT 1", (string) $id ) );
	// phpcs:enable
}

add_action(
	'ak_brand_daily',
	static function () {
		if ( '' !== (string) ak_brand_studio( 'shots_source' ) ) {
			$res = ak_brand_shots_sync( 40 );
			if ( $res['left'] && ! wp_next_scheduled( 'ak_brand_shots_more' ) ) {
				wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'ak_brand_shots_more' );
			}
		}
	}
);
add_action(
	'ak_brand_shots_more',
	static function () {
		$res = ak_brand_shots_sync( 40 );
		if ( $res['left'] && $res['updated'] ) {
			wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'ak_brand_shots_more' );
		}
	}
);

/* ── The screen: Work → Website screenshots ────────────────────────── */

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'edit.php?post_type=ak_project', __( 'Website screenshots', 'ak-brand-core' ), __( 'Website screenshots', 'ak-brand-core' ), 'edit_others_posts', 'ak-site-shots', 'ak_brand_shots_page' );
	}
);

add_action(
	'wp_ajax_ak_site_shots',
	static function () {
		check_ajax_referer( 'ak_site_shots', 'nonce' );
		if ( ! current_user_can( 'edit_others_posts' ) || ! current_user_can( 'upload_files' ) ) {
			wp_send_json( array( 'error' => __( 'Not allowed.', 'ak-brand-core' ) ), 403 );
		}
		wp_send_json( ak_brand_shots_sync( 12 ) );
	}
);

/** Where the robot can be started by hand, when it lives in a GitHub repository. */
function ak_brand_shots_robot_url(): string {
	return preg_match( '#^https://raw\.githubusercontent\.com/([\w.-]+)/([\w.-]+)/#', (string) ak_brand_studio( 'shots_source' ), $m ) ? "https://github.com/{$m[1]}/{$m[2]}/actions/workflows/site-shots.yml" : '';
}

function ak_brand_shots_page(): void {
	$state = (array) get_option( 'akbrand_shots', array() );
	$known = (array) ( $state['sites'] ?? array() );
	$robot = ak_brand_shots_robot_url();
	$ago   = static function ( $when ): string {
		$t = is_numeric( $when ) ? (int) $when : strtotime( (string) $when );
		/* translators: %s: time span */
		return $t ? sprintf( __( '%s ago', 'ak-brand-core' ), human_time_diff( $t ) ) : '—';
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Website screenshots', 'ak-brand-core' ); ?></h1>
		<p style="max-width:46rem"><?php esc_html_e( 'Once a day a robot opens every website in your portfolio on a computer and on a phone. When a website has changed, it takes new pictures and films the home page being scrolled, and this site puts them on the project by itself. The film plays on the project’s card while the pointer rests on it. A new project with an address in its Website screens block joins the round automatically.', 'ak-brand-core' ); ?></p>
		<?php if ( ! empty( $state['error'] ) ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $state['error'] ); ?></p></div>
		<?php endif; ?>
		<p>
			<button type="button" class="button button-primary" data-get><?php esc_html_e( 'Get the latest pictures', 'ak-brand-core' ); ?></button>
			<?php if ( $robot ) : ?>
				<a class="button" href="<?php echo esc_url( $robot ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Check all websites now (GitHub → Run workflow)', 'ak-brand-core' ); ?></a>
			<?php endif; ?>
			<span role="status" data-status style="margin-left:.5em"></span>
		</p>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Project', 'ak-brand-core' ); ?></th><th><?php esc_html_e( 'Computer', 'ak-brand-core' ); ?></th><th><?php esc_html_e( 'Phone', 'ak-brand-core' ); ?></th><th><?php esc_html_e( 'Film', 'ak-brand-core' ); ?></th><th><?php esc_html_e( 'Last check', 'ak-brand-core' ); ?></th><th><?php esc_html_e( 'Last change', 'ak-brand-core' ); ?></th><th><?php esc_html_e( 'State', 'ak-brand-core' ); ?></th></tr></thead>
			<tbody>
			<?php
			$projects = ak_brand_shot_projects();
			foreach ( $projects as $p ) :
				$s   = (array) ( $known[ $p['domain'] ] ?? array() );
				$pic = static fn( string $k, int $w ): string => (int) ( $p['attrs'][ $k ] ?? 0 ) ? wp_get_attachment_image( (int) $p['attrs'][ $k ], 'medium', false, array( 'style' => "width:{$w}px;height:75px;object-fit:cover;object-position:top" ) ) : '—';
				?>
				<tr>
					<td><strong><a href="<?php echo esc_url( (string) get_edit_post_link( $p['id'] ) ); ?>"><?php echo esc_html( get_the_title( $p['id'] ) ); ?></a></strong><br><a href="<?php echo esc_url( 'https://' . $p['domain'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $p['domain'] ); ?></a></td>
					<td><?php echo $pic( 'desktopId', 120 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo $pic( 'mobileId', 36 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo empty( $p['attrs']['filmUrl'] ) ? '—' : '<a href="' . esc_url( (string) $p['attrs']['filmUrl'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Watch', 'ak-brand-core' ) . '</a>'; ?></td>
					<td><?php echo esc_html( $ago( $s['checked'] ?? '' ) ); ?></td>
					<td><?php echo esc_html( $ago( $s['changed'] ?? '' ) ); ?></td>
					<td><?php echo ! empty( $s['ok'] ) || ! $s ? '' : '<span style="color:#b32d2e">●</span> '; ?><?php echo esc_html( ( $s['note'] ?? '' ) ?: ( ! empty( $s['checked'] ) ? __( 'Up to date', 'ak-brand-core' ) : __( 'Waiting for the first check', 'ak-brand-core' ) ) ); ?><?php echo ! empty( $s['hint'] ) ? '<br><small>' . esc_html( $s['hint'] ) . '</small>' : ''; ?></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $projects ) : ?>
				<tr><td colspan="7"><?php esc_html_e( 'No project has a Website screens block with an address yet.', 'ak-brand-core' ); ?></td></tr>
			<?php endif; ?>
			</tbody>
		</table>
		<p style="max-width:46rem"><?php esc_html_e( 'To use your own pictures for a project, open it and choose them in the Website screens block; that project is then left alone. “Keep up to date” in the block’s sidebar brings the robot back.', 'ak-brand-core' ); ?></p>
	</div>
	<script>
	(() => {
		const btn = document.querySelector('[data-get]'), out = document.querySelector('[data-status]');
		btn.addEventListener('click', async () => {
			btn.disabled = true;
			const done = [];
			try {
				for (let i = 0; i < 40; i++) {
					out.textContent = `Working… ${done.length ? done.length + ' updated' : ''}`;
					const res = await (await fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'ak_site_shots', nonce: <?php echo wp_json_encode( wp_create_nonce( 'ak_site_shots' ) ); ?> }) })).json();
					if (res.error) throw new Error(res.error);
					done.push(...res.updated);
					if (!res.left || !res.updated.length) break;
				}
				out.textContent = done.length ? `Updated: ${done.join(', ')}.` : 'Everything is already up to date.';
				if (done.length) setTimeout(() => location.reload(), 1200);
			} catch (e) {
				out.textContent = e.message;
			}
			btn.disabled = false;
		});
	})();
	</script>
	<?php
}
