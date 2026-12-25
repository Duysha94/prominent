<?php
/**
 * Who gets in, and what the site tells strangers: a pause after wrong
 * passwords, one answer for right and wrong names, no old doors (XML-RPC, the
 * file editor), and the rules browsers follow for every page. What happens
 * here is noted, and the serious part is sent by e-mail (security-watch.php).
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/* ── Signing in ────────────────────────────────────────────────────── */

/** The name of the cookie that says “this account has signed in here before”. */
function ak_brand_known_cookie( int $user_id ): string {
	return 'ak_known_' . $user_id . '_' . COOKIEHASH;
}

/** Its content: valid until a day, for one account and its present password only. */
function ak_brand_known_value( WP_User $user, int $until ): string {
	return $until . '-' . hash_hmac( 'sha256', $user->ID . '|' . $until . '|' . substr( $user->user_pass, -16 ), wp_salt( 'auth' ) );
}

/** Whether this browser has signed in to the account before. */
function ak_brand_known_device( WP_User $user ): bool {
	$value = $_COOKIE[ ak_brand_known_cookie( $user->ID ) ] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared as a whole with the one valid value.
	$until = is_string( $value ) ? (int) $value : 0;
	return $until > time() && hash_equals( ak_brand_known_value( $user, $until ), $value );
}

function ak_brand_remember_device( WP_User $user ): void {
	if ( headers_sent() ) {
		return;
	}
	$until = time() + 180 * DAY_IN_SECONDS;
	setcookie(
		ak_brand_known_cookie( $user->ID ),
		ak_brand_known_value( $user, $until ),
		array( 'expires' => $until, 'path' => SITECOOKIEPATH ?: '/', 'domain' => (string) COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' )
	);
}

/**
 * What is counted for one try, how many wrong ones are allowed, and how long the
 * pause lasts. The owner's own browser is counted apart: strangers who try the
 * account from elsewhere cannot lock it out.
 *
 * @return array<string,array{int,int}>
 */
function ak_brand_signin_limits( ?WP_User $user ): array {
	if ( $user && ak_brand_known_device( $user ) ) {
		return array( 'known|' . $user->ID => array( 20, 15 * MINUTE_IN_SECONDS ) );
	}
	$line   = ak_brand_visitor_line();
	$limits = array(
		'line|' . $line => array( 8, 15 * MINUTE_IN_SECONDS ),
		'day|' . $line  => array( 40, DAY_IN_SECONDS ),
	);
	if ( $user ) {
		$limits[ 'user|' . $user->ID ] = array( 60, HOUR_IN_SECONDS );
	}
	return $limits;
}

function ak_brand_signin_key( string $what ): string {
	return 'ak_try_' . substr( hash_hmac( 'sha256', $what, wp_salt( 'auth' ) ), 0, 24 );
}

function ak_brand_signin_paused( ?WP_User $user ): bool {
	foreach ( ak_brand_signin_limits( $user ) as $what => [ $max ] ) {
		if ( (int) get_transient( ak_brand_signin_key( $what ) ) >= $max ) {
			return true;
		}
	}
	return false;
}

/** One more wrong password. The try that fills a limit is added to the month's count of stopped attacks. */
function ak_brand_signin_failed( ?WP_User $user ): void {
	foreach ( ak_brand_signin_limits( $user ) as $what => [ $max, $seconds ] ) {
		$key   = ak_brand_signin_key( $what );
		$count = (int) get_transient( $key ) + 1;
		set_transient( $key, $count, $seconds );
		if ( $count === $max ) {
			$days                        = array_slice( (array) get_option( 'akbrand_security_stopped', array() ), -40, null, true );
			$days[ gmdate( 'Y-m-d' ) ] = ( $days[ gmdate( 'Y-m-d' ) ] ?? 0 ) + 1;
			update_option( 'akbrand_security_stopped', $days, false );
		}
	}
}

/** The account a name or an e-mail address belongs to. */
function ak_brand_signin_user( mixed $name ): ?WP_User {
	$name = is_string( $name ) ? trim( $name ) : '';
	return '' === $name ? null : ( get_user_by( 'login', $name ) ?: ( get_user_by( 'email', $name ) ?: null ) );
}

/* The answer during a pause is the same for a right and a wrong password, so nothing is learned from trying on. */
add_filter(
	'authenticate',
	static function ( $result, $name ) {
		if ( '' === trim( (string) $name ) ) {
			return $result;
		}
		$user = ak_brand_signin_user( $name );
		if ( ! $user ) {
			password_verify( 'nobody', '$2y$12$MOUVZg3oBXtbCfw916p.I.YbHsv2tOiz7mbI/EQnyIpdfk9LEqh8e' ); // The hash of nothing, so that a name without an account takes as long as one with it.
		}
		return ak_brand_signin_paused( $user )
			? new WP_Error( 'ak_paused', __( 'Too many wrong attempts. Wait a while and try again, or set a new password with the link below.', 'ak-brand-core' ) )
			: $result;
	},
	PHP_INT_MAX,
	2
);
add_action(
	'wp_login_failed',
	static function ( $name, $error = null ) {
		if ( is_wp_error( $error ) && array_intersect( $error->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password', 'authentication_failed' ) ) ) {
			ak_brand_signin_failed( ak_brand_signin_user( $name ) );
		}
	},
	10,
	2
);

/* The same for the passwords of apps, which come with a request to the API. */
add_action(
	'application_password_failed_authentication',
	static function ( $error ) {
		if ( is_wp_error( $error ) && array_intersect( $error->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			ak_brand_signin_failed( ak_brand_signin_user( sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_USER'] ?? '' ) ) ) );
		}
	}
);
add_action(
	'wp_authenticate_application_password_errors',
	static function ( $error, $user ) {
		if ( ak_brand_signin_paused( $user ) ) {
			$error->add( 'ak_paused', __( 'Too many wrong attempts. Wait a while and try again.', 'ak-brand-core' ) );
		}
	},
	10,
	2
);

/* Whoever opens the letter with the link and sets a new password has shown who they are: the pause ends for them. */
add_action(
	'after_password_reset',
	static function ( $user ) {
		foreach ( array_keys( ak_brand_signin_limits( $user ) ) as $what ) {
			delete_transient( ak_brand_signin_key( $what ) );
		}
	}
);

/* One answer to a wrong name and to a wrong password. */
function ak_brand_same_error( mixed $errors ): mixed {
	$codes = is_wp_error( $errors ) ? array_intersect( $errors->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) : array();
	foreach ( $codes as $code ) {
		$errors->remove( $code );
	}
	if ( $codes ) {
		$errors->add( 'ak_wrong', __( '<strong>Error:</strong> The name or the password is wrong.', 'ak-brand-core' ), array( 'status' => 401 ) );
	}
	return $errors;
}
add_filter( 'wp_login_errors', ak_brand_same_error( ... ), 99 );
add_filter( 'rest_authentication_errors', ak_brand_same_error( ... ), 101 );
add_filter( 'shake_error_codes', static fn( $codes ) => array( ...(array) $codes, 'ak_wrong', 'ak_paused' ) );

/* “Lost your password?” does not say whether there is such an account, and cannot be used to fill a mailbox. */
add_filter(
	'lostpassword_errors',
	static function ( $errors, $user ) {
		if ( ! did_action( 'login_form_lostpassword' ) && ! did_action( 'login_form_retrievepassword' ) ) {
			return $errors;
		}
		$other = array_diff( $errors->get_error_codes(), array( 'invalid_email', 'invalidcombo' ) );
		if ( $other || ( $user && ak_brand_brief_count( 'reset|' . ak_brand_visitor_line(), 5, HOUR_IN_SECONDS ) ) ) {
			return $errors;
		}
		$to = isset( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ? sanitize_url( wp_unslash( $_REQUEST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- the same answer WordPress gives.
		wp_safe_redirect( $to ?: 'wp-login.php?checkemail=confirm' );
		exit;
	},
	PHP_INT_MAX,
	2
);

/* ── Old doors ─────────────────────────────────────────────────────── */

/* XML-RPC lets a robot try hundreds of passwords in one request. Nothing on this site uses it; Jetpack would. */
if ( ! defined( 'JETPACK__VERSION' ) ) {
	add_filter( 'xmlrpc_enabled', '__return_false' );
	add_filter( 'xmlrpc_methods', '__return_empty_array', PHP_INT_MAX );
}

/* The code of the site cannot be edited in the dashboard: whoever gets in would write their own there first. */
defined( 'DISALLOW_FILE_EDIT' ) || define( 'DISALLOW_FILE_EDIT', true );

/* ── What browsers are told ────────────────────────────────────────── */

/** @return array<string,string> */
function ak_brand_headers(): array {
	return (array) apply_filters(
		'ak_brand_headers',
		array(
			'Content-Security-Policy' => "base-uri 'self'; object-src 'none'; frame-ancestors 'self'", // No other site may show this one inside itself.
			'Permissions-Policy'      => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
			'X-Content-Type-Options'  => 'nosniff',
			'X-Frame-Options'         => 'SAMEORIGIN',
			'Referrer-Policy'         => 'strict-origin-when-cross-origin',
		)
	);
}

add_action(
	'template_redirect',
	static function () {
		if ( headers_sent() || is_embed() ) {
			return;
		}
		$sent = strtolower( implode( "\n", headers_list() ) );
		foreach ( ak_brand_headers() as $name => $value ) {
			if ( ! str_contains( $sent, strtolower( $name ) . ':' ) ) {
				header( $name . ': ' . $value );
			}
		}
	},
	0
);

/* ── Rules for the server ──────────────────────────────────────────── */

/**
 * Rules for Apache and LiteSpeed. Each refuses an address no visitor needs.
 *
 * @return string[]
 */
function ak_brand_door_rules(): array {
	$rules = array(
		'<IfModule mod_rewrite.c>',
		'RewriteEngine On',
		'# Nothing uploaded can run as a program.',
		'RewriteRule ^(?:.*/)?wp-content/(?:uploads|languages|cache|upgrade|upgrade-temp-backup)/.*\.(?:php\d?|phtml|phar|pht|phps|cgi|pl|py|sh|asp|aspx|jsp)(?:[./]|$) - [NC,F]',
		'# The inner files of WordPress are not addresses.',
		'RewriteRule ^(?:.*/)?wp-includes/(?!js/tinymce/wp-tinymce\.php$|ms-files\.php$).*\.php$ - [NC,F]',
		'RewriteRule ^(?:.*/)?wp-admin/(?:includes/|install\.php$|setup-config\.php$) - [NC,F]',
		'# Copies, logs and settings are not for visitors.',
		'RewriteRule ^(?!\.well-known/)(?:.*/)?\.(?!well-known/)[^/]+ - [F]',
		'RewriteRule (?:^|/)(?:wp-config[^/]*|readme\.html|license\.txt|[^/]+\.(?:sql|sqlite|bak|old|orig|save|swp|log|ini)(?:\.(?:gz|zip|bz2|xz))?)$ - [NC,F]',
	);
	if ( ! defined( 'JETPACK__VERSION' ) ) {
		$rules[] = 'RewriteRule ^(?:.*/)?xmlrpc\.php$ - [NC,F]';
	}
	$rules[] = '</IfModule>';
	$rules[] = '<IfModule mod_headers.c>';
	$rules[] = '<FilesMatch "\.html(?:_gzip|_br)?$">';
	foreach ( ak_brand_headers() as $name => $value ) {
		$rules[] = 'Header setifempty ' . $name . ' "' . $value . '"';
	}
	$rules[] = '</FilesMatch>';
	$rules[] = '</IfModule>';
	return $rules;
}

/** The same for nginx, whose rules only the hosting can change. */
function ak_brand_door_rules_nginx(): string {
	return implode(
		"\n",
		array(
			'location ~* /wp-content/(?:uploads|languages|cache|upgrade|upgrade-temp-backup)/.*\.(?:php\d?|phtml|phar|pht|phps|cgi|pl|py|sh)(?:[./]|$) { deny all; }',
			'location ~* /wp-includes/(?!js/tinymce/wp-tinymce\.php$|ms-files\.php$).*\.php$ { deny all; }',
			'location ~* /wp-admin/(?:includes/|install\.php$|setup-config\.php$) { deny all; }',
			'location ~ /\.(?!well-known/) { deny all; }',
			'location ~* (?:^|/)(?:wp-config[^/]*|readme\.html|license\.txt|[^/]+\.(?:sql|sqlite|bak|old|orig|save|swp|log|ini)(?:\.(?:gz|zip|bz2|xz))?)$ { deny all; }',
			'location = /xmlrpc.php { deny all; }',
			"add_header Content-Security-Policy \"base-uri 'self'; object-src 'none'; frame-ancestors 'self'\";",
			'add_header Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=()";',
		)
	);
}

/** The file with the rules of this site's folder. */
function ak_brand_door_file(): string {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	return get_home_path() . '.htaccess';
}

/**
 * Put a harmless program among the uploads for a second and ask for it over the web.
 *
 * @return string closed, open or unknown
 */
function ak_brand_door_test(): string {
	$dir   = wp_upload_dir( null, false );
	$name  = 'ak-probe-' . strtolower( wp_generate_password( 16, false ) ) . '.php';
	$file  = $dir['basedir'] . '/' . $name;
	$state = 'unknown';
	try {
		if ( false !== @file_put_contents( $file, '<?php echo "ak-" . strrev( "nar" );' ) ) { // phpcs:ignore -- one line, gone a moment later.
			$answer = wp_remote_get( $dir['baseurl'] . '/' . $name, array( 'timeout' => 10, 'redirection' => 0 ) );
			$body   = wp_remote_retrieve_body( $answer );
			$code   = (int) wp_remote_retrieve_response_code( $answer );
			$state  = match ( true ) {
				str_contains( $body, 'ak-ran' ) => 'open',
				in_array( $code, array( 401, 403, 404, 405, 410 ), true ), str_contains( $body, 'strrev(' ) => 'closed',
				default => 'unknown',
			};
		}
	} finally {
		if ( file_exists( $file ) ) {
			wp_delete_file( $file );
		}
	}
	update_option( 'akbrand_security_doors', array( 'state' => $state, 'time' => time() ), false );
	return $state;
}

/** What the home page answers, built anew and as a stored copy: the numbers, and whether a whole page has come. */
function ak_brand_home_answer(): string {
	$out = array();
	foreach ( array( add_query_arg( 'ak-check', wp_rand(), home_url( '/' ) ), home_url( '/' ) ) as $url ) {
		$answer = wp_remote_get( $url, array( 'timeout' => 15 ) );
		$out[]  = (int) wp_remote_retrieve_response_code( $answer ) . ( str_contains( wp_remote_retrieve_body( $answer ), '</html>' ) ? ' page' : '' );
	}
	return implode( ', ', $out );
}

/**
 * Write the rules, look whether the site still opens and whether they work, and take them out again if not.
 *
 * @return string What happened.
 */
function ak_brand_doors_close(): string {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$file   = ak_brand_door_file();
	$before = file_exists( $file ) ? (string) file_get_contents( $file ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file.
	$answer = ak_brand_home_answer();
	if ( '0, 0' === $answer ) {
		return __( 'The site cannot open itself from the server, so the rules cannot be tried and were not written. Send the rules below to the hosting.', 'ak-brand-core' );
	}
	if ( ! insert_with_markers( $file, 'AK Brand Core', ak_brand_door_rules() ) ) {
		return __( 'The file .htaccess cannot be written here. Send the rules below to the hosting.', 'ak-brand-core' );
	}
	$after = ak_brand_home_answer();
	if ( $after !== $answer ) {
		ak_brand_door_restore( $file, $before );
		return __( 'With the rules the site answered differently, so they were taken out again and nothing has changed. Send the rules below to the hosting.', 'ak-brand-core' );
	}
	$state = ak_brand_door_test();
	if ( 'closed' !== $state ) {
		ak_brand_door_restore( $file, $before );
		return 'open' === $state
			? __( 'This server does not follow rules written by WordPress, so they were taken out again. Send the rules below to the hosting: it can switch them on in a minute.', 'ak-brand-core' )
			: __( 'Something in front of the site answered in its place (a check of the hosting or of Cloudflare), so the rules could not be tried and were taken out again. Send the rules below to the hosting.', 'ak-brand-core' );
	}
	update_option( 'akbrand_security_rules', '1', false );
	return __( 'Closed: uploads cannot run as programs, and copies, logs and the inner files of WordPress are not given out.', 'ak-brand-core' );
}

function ak_brand_door_restore( string $file, ?string $before ): void {
	if ( null === $before ) {
		wp_delete_file( $file );
	} else {
		file_put_contents( $file, $before, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- the file as it was.
	}
}

function ak_brand_doors_open(): string {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$file = ak_brand_door_file();
	$text = file_exists( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions -- a local file.
	$left = preg_replace( '/\n*# BEGIN AK Brand Core\n.*?# END AK Brand Core\n?/s', "\n", $text );
	if ( is_string( $left ) && $left !== $text ) {
		ak_brand_door_restore( $file, ltrim( $left ) );
	}
	delete_option( 'akbrand_security_rules' );
	ak_brand_door_test();
	return __( 'The rules are taken out of .htaccess.', 'ak-brand-core' );
}
