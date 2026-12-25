<?php
/**
 * Once a day: are the files of the site the ones they should be? WordPress and
 * the plugins from its directory are compared with the lists WordPress.org
 * keeps, this plugin and its theme with the list they were packed with, and the
 * rest with how it was the day before. Programs among the uploads and
 * administrators nobody added are looked for too.
 *
 * It finds what a break-in leaves behind. Whoever can change every file of the
 * site can change this one as well, so it does not replace copies of the site.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

const AK_BRAND_PROGRAMS = '/\.(?:php\d?|phtml|phar|pht|phps)$/i';

/**
 * Files below a folder: path from the folder => full path.
 *
 * @return array<string,string>
 */
function ak_brand_files_in( string $dir, string $pattern = '' ): array {
	$out = array();
	if ( ! is_dir( $dir ) ) {
		return $out;
	}
	$dir   = untrailingslashit( wp_normalize_path( $dir ) );
	$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
	foreach ( $files as $file ) {
		if ( $file->isFile() && ( '' === $pattern || preg_match( $pattern, $file->getFilename() ) ) ) {
			$path                                   = wp_normalize_path( $file->getPathname() );
			$out[ substr( $path, strlen( $dir ) + 1 ) ] = $path;
		}
	}
	return $out;
}

/** The programs and scripts of a folder as one short sum. */
function ak_brand_folder_sum( string $dir ): string {
	$files = ak_brand_files_in( $dir, '/\.(?:php\d?|phtml|phar|js|mjs)$/i' );
	ksort( $files );
	$sum = hash_init( 'sha256' );
	foreach ( $files as $name => $path ) {
		hash_update( $sum, $name . "\0" . hash_file( 'sha256', $path ) . "\0" );
	}
	return hash_final( $sum );
}

/**
 * The list WordPress.org keeps of a plugin's files.
 *
 * @return array<string,array<string,mixed>>|null|false null: it does not know the plugin; false: no answer.
 */
function ak_brand_plugin_sums( string $slug, string $version ): array|null|false {
	$answer = wp_remote_get( 'https://downloads.wordpress.org/plugin-checksums/' . rawurlencode( $slug ) . '/' . rawurlencode( $version ) . '.json', array( 'timeout' => 20 ) );
	$code   = (int) wp_remote_retrieve_response_code( $answer );
	if ( 404 === $code ) {
		return null;
	}
	$data = 200 === $code ? json_decode( wp_remote_retrieve_body( $answer ), true ) : null;
	return is_array( $data['files'] ?? null ) && $data['files'] ? $data['files'] : false;
}

/**
 * Everything that is not as it should be. A “known” state is one the owner has
 * accepted or, for things without an original to compare with, the first one seen.
 *
 * @return array{findings:array<string,array{text:string,now:string}>,checked:string[],unsure:string[]}
 */
function ak_brand_files_look(): array {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/update.php';
	$known    = (array) get_option( 'akbrand_security_known', array() );
	$first    = empty( $known['since'] );
	$known   += array( 'since' => (string) time() );
	$findings = array();
	$checked  = array();
	$unsure   = array();
	$content  = wp_normalize_path( WP_CONTENT_DIR );

	// A thing that differs from its original, until the owner says it is theirs.
	$wrong = static function ( string $key, string $text, string $now ) use ( &$findings, $known ): void {
		if ( ( $known[ $key ] ?? '' ) !== $now ) {
			$findings[ $key ] = compact( 'text', 'now' );
		}
	};
	// A thing without an original: the first state is taken as good, a later one is shown.
	$same = static function ( string $key, string $text, string $now, bool $quiet = true ) use ( &$findings, &$known, $first ): void {
		if ( ! isset( $known[ $key ] ) && ( $first || $quiet ) ) {
			$known[ $key ] = $now;
		} elseif ( ( $known[ $key ] ?? '' ) !== $now ) {
			$findings[ $key ] = compact( 'text', 'now' );
		}
	};

	// 1. This plugin and its theme.
	$list = AK_BRAND_CORE_DIR . 'data/files.php';
	$own  = is_readable( $list ) ? (array) require $list : array();
	foreach ( array( 'plugin' => array( 'AK Brand Core', AK_BRAND_CORE_DIR, AK_BRAND_CORE_VERSION ), 'theme' => array( 'AK Studio', get_theme_root() . '/ak-studio/', ak_brand_theme_version() ) ) as $part => [ $name, $dir, $version ] ) {
		if ( empty( $own[ $part ] ) || $own['version'] !== $version ) {
			$unsure[] = $name;
			continue;
		}
		foreach ( $own[ $part ] as $path => $sum ) {
			if ( is_file( $dir . $path ) && ! hash_equals( $sum, (string) hash_file( 'sha256', $dir . $path ) ) ) {
				$wrong( $part . ':' . $path, sprintf( '%s: the file %s has been changed.', $name, $path ), (string) hash_file( 'sha256', $dir . $path ) );
			}
		}
		foreach ( array_diff_key( ak_brand_files_in( $dir, AK_BRAND_PROGRAMS ), $own[ $part ], array( 'data/files.php' => 1 ) ) as $path => $file ) {
			$wrong( $part . ':' . $path, sprintf( '%s: the program %s does not belong to it.', $name, $path ), (string) hash_file( 'sha256', $file ) );
		}
		$checked[] = $name;
	}

	// 2. WordPress.
	global $wp_local_package;
	$sums = get_core_checksums( wp_get_wp_version(), $wp_local_package ?? 'en_US' );
	if ( is_array( $sums ) ) {
		foreach ( $sums as $path => $sum ) {
			if ( ! str_starts_with( $path, 'wp-content/' ) && is_file( ABSPATH . $path ) && ! hash_equals( $sum, (string) md5_file( ABSPATH . $path ) ) ) {
				$wrong( 'core:' . $path, sprintf( 'WordPress: the file %s has been changed.', $path ), (string) md5_file( ABSPATH . $path ) );
			}
		}
		$there = array();
		foreach ( array( 'wp-admin', 'wp-includes' ) as $folder ) {
			foreach ( ak_brand_files_in( ABSPATH . $folder, AK_BRAND_PROGRAMS ) as $path => $file ) {
				$there[ $folder . '/' . $path ] = $file;
			}
		}
		foreach ( (array) glob( ABSPATH . '*.*' ) as $file ) {
			if ( is_file( $file ) && preg_match( AK_BRAND_PROGRAMS, $file ) && 'wp-config.php' !== basename( $file ) ) {
				$there[ basename( $file ) ] = $file;
			}
		}
		foreach ( array_diff_key( $there, $sums ) as $path => $file ) {
			$wrong( 'core:' . $path, sprintf( 'The program %s is not part of WordPress.', $path ), (string) md5_file( $file ) );
		}
		$checked[] = 'WordPress';
	} else {
		$unsure[] = 'WordPress (its directory did not answer)';
	}

	// 3. The other plugins.
	foreach ( get_plugins() as $file => $data ) {
		$slug = dirname( $file );
		if ( '.' === $slug ) {
			$same( 'plugin:' . $file . '@' . $data['Version'], sprintf( 'The plugin %s has changed without a new version.', $data['Name'] ), (string) hash_file( 'sha256', WP_PLUGIN_DIR . '/' . $file ) );
			continue;
		}
		if ( plugin_basename( AK_BRAND_CORE_FILE ) === $file ) {
			continue;
		}
		$dir  = WP_PLUGIN_DIR . '/' . $slug;
		$sums = ak_brand_plugin_sums( $slug, (string) $data['Version'] );
		if ( ! $sums ) {
			$unsure[] = $data['Name'];
			if ( null === $sums ) {
				$same( 'plugin:' . $slug . '@' . $data['Version'], sprintf( 'Files of the plugin %s have changed without a new version.', $data['Name'] ), ak_brand_folder_sum( $dir ) );
			}
			continue;
		}
		foreach ( ak_brand_files_in( $dir ) as $path => $full ) {
			$sum = $sums[ $path ]['sha256'] ?? null;
			if ( null === $sum ) {
				if ( preg_match( AK_BRAND_PROGRAMS, $path ) ) {
					$wrong( 'plugin:' . $slug . '/' . $path, sprintf( '%s: the program %s does not belong to it.', $data['Name'], $path ), (string) hash_file( 'sha256', $full ) );
				}
			} elseif ( ! preg_match( '/^readme\.(?:txt|md)$/i', $path ) && ! in_array( hash_file( 'sha256', $full ), (array) $sum, true ) ) {
				$wrong( 'plugin:' . $slug . '/' . $path, sprintf( '%s: the file %s has been changed.', $data['Name'], $path ), (string) hash_file( 'sha256', $full ) );
			}
		}
		$checked[] = $data['Name'];
	}

	// 4. The other themes.
	foreach ( wp_get_themes() as $slug => $theme ) {
		if ( 'ak-studio' !== $slug ) {
			$unsure[] = $theme->get( 'Name' );
			$same( 'theme:' . $slug . '@' . $theme->get( 'Version' ), sprintf( 'Files of the theme %s have changed without a new version.', $theme->get( 'Name' ) ), ak_brand_folder_sum( $theme->get_stylesheet_directory() ) );
		}
	}

	// 5. Programs WordPress runs by itself, and the settings file.
	$loose = array( ...(array) glob( $content . '/*.php' ), ...(array) glob( WPMU_PLUGIN_DIR . '/*.php' ) );
	foreach ( $loose as $file ) {
		if ( 'index.php' === basename( $file ) && filesize( $file ) < 40 ) {
			continue; // “Silence is golden.”
		}
		$path     = str_replace( trailingslashit( dirname( $content ) ), '', wp_normalize_path( $file ) );
		$original = dirname( $file ) === $content ? (array) glob( WP_PLUGIN_DIR . '/*/wp-content/' . basename( $file ) ) : array();
		if ( array_filter( $original, static fn( $twin ) => is_file( $twin ) && md5_file( $twin ) === md5_file( $file ) ) ) {
			continue; // A copy a plugin has put there, as it is in that plugin.
		}
		$unsure[] = $path;
		$same( 'loose:' . $path, sprintf( 'The program %s, which WordPress runs by itself, is new or has been changed.', $path ), (string) hash_file( 'sha256', $file ), false );
	}
	// Folders where no program is expected. Those left out here write files of their own all the time.
	foreach ( (array) glob( $content . '/*', GLOB_ONLYDIR ) as $dir ) {
		if ( in_array( basename( $dir ), array( 'plugins', 'themes', 'uploads', 'cache', 'upgrade', 'upgrade-temp-backup', 'w3tc-config', 'wflogs' ), true ) ) {
			continue;
		}
		foreach ( ak_brand_files_in( $dir, AK_BRAND_PROGRAMS ) as $path => $file ) {
			if ( ( 'mu-plugins' !== basename( $dir ) || str_contains( $path, '/' ) ) && ! str_ends_with( $path, '.l10n.php' ) ) {
				$path = 'wp-content/' . basename( $dir ) . '/' . $path;
				$same( 'loose:' . $path, sprintf( 'There is a new program in a folder that should have none: %s', $path ), '1', false );
			}
		}
	}
	foreach ( (array) glob( ABSPATH . '*', GLOB_ONLYDIR ) as $dir ) {
		if ( ! in_array( basename( $dir ), array( 'wp-admin', 'wp-includes', basename( $content ) ), true ) ) {
			$same( 'folder:' . basename( $dir ), sprintf( 'There is a new folder beside WordPress: %s', basename( $dir ) ), '1', false );
		}
	}
	$config = is_file( ABSPATH . 'wp-config.php' ) ? ABSPATH . 'wp-config.php' : dirname( ABSPATH ) . '/wp-config.php';
	if ( is_readable( $config ) ) {
		$same( 'config', 'The settings file wp-config.php has been changed.', (string) hash_file( 'sha256', $config ), false );
	}
	$before = '';
	foreach ( array( ABSPATH . '.htaccess', ABSPATH . '.user.ini', ABSPATH . 'php.ini' ) as $file ) {
		if ( is_readable( $file ) && preg_match_all( '/^.*auto_(?:prepend|append)_file.*$/mi', (string) file_get_contents( $file ), $m ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file.
			$before .= implode( "\n", $m[0] );
		}
	}
	$same( 'prepend', 'The server now runs another program before every page (auto_prepend_file).', hash( 'sha256', $before ), false );

	// 6. Programs among the photos.
	$uploads = wp_upload_dir( null, false )['basedir'];
	foreach ( ak_brand_files_in( $uploads, '/\.(?:php\d?|phtml|phar|pht|phps)(?:\.|$)/i' ) as $path => $file ) {
		// “Silence is golden”: a file with a comment and nothing else.
		$empty = filesize( $file ) < 1000 && preg_match( '~^\s*(?:<\?php\s*(?://[^\n?]*|/\*(?:(?!\*/)[^?])*\*/)?\s*(?:(?:exit|die);)?\s*(?:\?>)?\s*)?$~', (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file.
		if ( ! $empty ) {
			$wrong( 'uploads:' . $path, sprintf( 'There is a program among the uploads: %s', $path ), (string) hash_file( 'sha256', $file ) );
		}
	}
	$checked[] = 'Uploads';

	// 7. Administrators.
	foreach ( get_users( array( 'capability' => 'manage_options' ) ) as $user ) {
		$same( 'admin:' . $user->ID, sprintf( 'The account %s has the rights of an administrator, and nobody gave them in the dashboard.', $user->user_login ), '1', false );
	}

	update_option( 'akbrand_security_known', $known, false );
	return compact( 'findings', 'checked', 'unsure' );
}

/** Look, keep the answer for the Security screen, and write if there is something new. */
function ak_brand_files_check( bool $letter = true ): void {
	if ( file_exists( ABSPATH . '.maintenance' ) ) {
		return; // An update is being unpacked.
	}
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 240 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- not allowed on some hosts.
	}
	$patient = static fn( $args ) => array( 'timeout' => 20 ) + $args;
	add_filter( 'http_request_args', $patient );
	$look = ak_brand_files_look();
	remove_filter( 'http_request_args', $patient );
	$last = (array) get_option( 'akbrand_security_files', array() );
	$new  = array_diff_assoc( wp_list_pluck( $look['findings'], 'now' ), wp_list_pluck( (array) ( $last['findings'] ?? array() ), 'now' ) );
	update_option( 'akbrand_security_files', array( 'time' => time() ) + $look, false );
	if ( $new && $letter ) {
		$texts = wp_list_pluck( array_intersect_key( $look['findings'], $new ), 'text' );
		ak_brand_security_note( 1 === count( $new ) ? 'The daily look at the files found one thing that should not be so.' : sprintf( 'The daily look at the files found %d things that should not be so.', count( $new ) ), true, implode( "\n", array_slice( $texts, 0, 40 ) ) );
	}
}
add_action( 'ak_brand_daily', static fn() => ak_brand_files_check(), 99, 0 );

/** The owner knows these changes: they are as they should be from now on. */
function ak_brand_files_accept(): void {
	$last  = (array) get_option( 'akbrand_security_files', array() );
	$known = (array) get_option( 'akbrand_security_known', array() );
	foreach ( (array) ( $last['findings'] ?? array() ) as $key => $finding ) {
		$known[ $key ] = $finding['now'];
	}
	update_option( 'akbrand_security_known', $known, false );
	update_option( 'akbrand_security_files', array( 'findings' => array() ) + $last, false );
}
