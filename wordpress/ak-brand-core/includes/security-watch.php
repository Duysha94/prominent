<?php
/**
 * What happens to the accounts, plugins and files of the site: a short record,
 * a letter about the serious part, and the screen Settings → Security, which
 * also says what is still open and what only the owner or the hosting can do.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/* ── The record and the letters ────────────────────────────────────── */

function ak_brand_alerts_to(): string {
	$to = (string) ak_brand_studio( 'alerts_to' );
	return is_email( $to ) ? $to : (string) get_option( 'admin_email' );
}

/**
 * Write down what has happened; the serious part goes out as a letter too.
 */
function ak_brand_security_note( string $what, bool $letter = false, string $more = '', ?WP_User $user = null ): void {
	$user = $user ?? wp_get_current_user();
	$who  = $user->exists() ? $user->user_login : ( wp_doing_cron() ? 'WordPress' : '' );
	$from = wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ? '' : ak_brand_visitor_ip();
	$log  = array_filter( (array) get_option( 'akbrand_security_log', array() ), static fn( $line ) => ( $line['time'] ?? 0 ) > time() - 90 * DAY_IN_SECONDS );
	array_unshift( $log, array( 'time' => time() ) + compact( 'what', 'who', 'from' ) );
	update_option( 'akbrand_security_log', array_slice( $log, 0, 150 ), false );
	if ( ! $letter || 'off' === ak_brand_studio( 'alerts' ) || ! ak_brand_brief_count( 'alerts', 20, DAY_IN_SECONDS ) ) {
		return;
	}
	$rows  = array_filter(
		array( array( 'Account', $who ), array( 'Address', $from ), array( 'Time', wp_date( 'j F Y, H:i T' ) ) ),
		static fn( array $row ): bool => '' !== $row[1]
	);
	$parts = array( array( 'rows', array_values( $rows ) ) );
	if ( preg_match( '/^Browser: (.+)$/s', $more, $m ) ) {
		$parts[0][1][] = array( 'Browser', $m[1] );
	} elseif ( '' !== $more ) {
		array_unshift( $parts, array( 'text', $more ) );
	}
	$parts[] = array( 'text', 'If this was you or someone you asked, there is nothing to do. If not, change the passwords of all administrators, then look at the accounts and at the record.' );
	$parts[] = array( 'button', 'Open the security screen', admin_url( 'options-general.php?page=ak-security' ) );
	ak_brand_letter_send( ak_brand_alerts_to(), sprintf( '[%s] Security: %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), wp_html_excerpt( $what, 90, '…' ) ), array( 'kicker' => 'Security of the site', 'title' => str_replace( '*', '', $what ), 'parts' => $parts ) );
}

/** A sign-in. The first one from a browser gets a letter when the account runs the site. */
function ak_brand_signed_in( WP_User $user ): void {
	if ( ! user_can( $user, 'edit_posts' ) ) {
		return;
	}
	if ( ! ak_brand_known_device( $user ) ) {
		$agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
		ak_brand_security_note( sprintf( 'The account %s signed in from a new device.', $user->user_login ), user_can( $user, 'manage_options' ), $agent ? 'Browser: ' . mb_substr( $agent, 0, 200 ) : '', $user );
	}
	ak_brand_remember_device( $user );
}
add_action(
	'wp_login',
	static function ( $login, $user = null ) {
		$second = $user instanceof WP_User && is_callable( array( 'Two_Factor_Core', 'is_user_using_two_factor' ) ) && Two_Factor_Core::is_user_using_two_factor( $user->ID );
		if ( $user instanceof WP_User && ! $second ) {
			ak_brand_signed_in( $user );
		}
	},
	10,
	2
);
/* With the plugin Two-Factor the password is only half of it: the code from the phone comes after. */
add_action( 'two_factor_user_authenticated', static fn( $user ) => $user instanceof WP_User && ak_brand_signed_in( $user ) );
/* Whoever is signed in already, on the day this version arrives or after changing the password here. */
add_action(
	'admin_init',
	static function () {
		$user = wp_get_current_user();
		if ( $user->exists() && ! wp_doing_ajax() && ! ak_brand_known_device( $user ) ) {
			ak_brand_remember_device( $user );
		}
	}
);

/* Accounts. */
function ak_brand_role_given( int $user_id, string $role ): void {
	static $told = array();
	$user        = get_userdata( $user_id );
	$rights      = get_role( $role );
	if ( ! $user || ! $rights || ! $rights->has_cap( 'manage_options' ) || isset( $told[ $user_id ] ) ) {
		return;
	}
	$told[ $user_id ] = true;
	$known            = (array) get_option( 'akbrand_security_known', array() );
	if ( ! empty( $known['since'] ) ) {
		update_option( 'akbrand_security_known', array( 'admin:' . $user_id => '1' ) + $known, false );
	}
	ak_brand_security_note( sprintf( 'The account %s is now an administrator.', $user->user_login ), true );
}
add_action( 'set_user_role', static fn( $id, $role, $old = array() ) => in_array( $role, (array) $old, true ) || ak_brand_role_given( (int) $id, (string) $role ), 10, 3 );
add_action( 'add_user_role', static fn( $id, $role ) => ak_brand_role_given( (int) $id, (string) $role ), 10, 2 );
add_action( 'delete_user', static fn( $id ) => ak_brand_security_note( sprintf( 'The account %s was deleted.', get_userdata( (int) $id )->user_login ?? $id ) ) );
add_action( 'after_password_reset', static fn( $user ) => ak_brand_security_note( sprintf( 'The account %s has a new password.', $user->user_login ), user_can( $user, 'manage_options' ) ) );
add_action(
	'wp_create_application_password',
	static fn( $id, $item ) => ak_brand_security_note( sprintf( 'A password for an app, “%s”, was made for the account %s. It opens the site without the usual sign-in.', $item['name'] ?? '', get_userdata( (int) $id )->user_login ?? $id ), true ),
	10,
	2
);

/* Plugins and themes. */
add_action(
	'upgrader_process_complete',
	static function ( $upgrader, $data ) {
		if ( 'install' === ( $data['action'] ?? '' ) && in_array( $data['type'] ?? '', array( 'plugin', 'theme' ), true ) && ! is_wp_error( $upgrader->result ?? null ) ) {
			$name = $upgrader->new_plugin_data['Name'] ?? $upgrader->new_theme_data['Name'] ?? '';
			ak_brand_security_note( sprintf( 'The %s %s was installed or replaced from a file.', $data['type'], $name ), true );
		}
	},
	10,
	2
);
$ak_plugin_name = static fn( $file ) => is_file( WP_PLUGIN_DIR . '/' . $file ) ? get_file_data( WP_PLUGIN_DIR . '/' . $file, array( 'Name' => 'Plugin Name' ) )['Name'] : $file;
add_action( 'activated_plugin', static fn( $file ) => ak_brand_security_note( sprintf( 'The plugin %s was switched on.', $ak_plugin_name( $file ) ) ) );
add_action( 'deactivated_plugin', static fn( $file ) => ak_brand_security_note( sprintf( 'The plugin %s was switched off.', $ak_plugin_name( $file ) ), plugin_basename( AK_BRAND_CORE_FILE ) === $file ) );
add_action( 'switch_theme', static fn( $name ) => ak_brand_security_note( sprintf( 'The theme is now %s.', $name ) ) );

/* Settings a break-in changes first. */
add_action( 'update_option_users_can_register', static fn( $old, $new ) => $new && ! $old && ak_brand_security_note( 'Anyone can now make an account on the site.', true ), 10, 2 );
add_action( 'update_option_default_role', static fn( $old, $new ) => $new !== $old && ak_brand_security_note( sprintf( 'New accounts now get the role “%s”.', $new ), 'subscriber' !== $new ), 10, 2 );
add_action( 'update_option_siteurl', static fn( $old, $new ) => $new !== $old && ak_brand_security_note( sprintf( 'The address of the site was changed to %s.', $new ), true ), 10, 2 );
add_action( 'update_option_home', static fn( $old, $new ) => $new !== $old && ak_brand_security_note( sprintf( 'The address of the home page was changed to %s.', $new ), true ), 10, 2 );
/* These two go out before the change is saved, so to the address that is valid until then. */
add_filter(
	'pre_update_option_admin_email',
	static function ( $new, $old ) {
		if ( $new !== $old && $old ) {
			ak_brand_security_note( sprintf( 'The administration email was changed to %s.', $new ), true );
		}
		return $new;
	},
	10,
	2
);
add_filter(
	'pre_update_option_akbrand_studio',
	static function ( $new, $old ) {
		$was = is_array( $old ) ? $old : array();
		$is  = is_array( $new ) ? $new : array();
		if ( ( $was['alerts'] ?? '' ) !== ( $is['alerts'] ?? '' ) && 'off' === ( $is['alerts'] ?? '' ) ) {
			ak_brand_security_note( 'The letters about security were switched off.', true );
		} elseif ( ( $was['alerts_to'] ?? '' ) !== ( $is['alerts_to'] ?? '' ) ) {
			ak_brand_security_note( sprintf( 'The letters about security now go to %s.', ( $is['alerts_to'] ?? '' ) ?: get_option( 'admin_email' ) ), true );
		}
		return $new;
	},
	10,
	2
);

/* ── What is in order and what is not ──────────────────────────────── */

/** @return array<int,array<string,string>> */
function ak_brand_lines_accounts(): array {
	$admins  = get_users( array( 'role' => 'administrator', 'fields' => array( 'ID', 'user_login' ) ) );
	$names   = implode( ', ', array_column( $admins, 'user_login' ) );
	$users   = admin_url( 'users.php?role=administrator' );
	$stopped = array_sum( array_filter( (array) get_option( 'akbrand_security_stopped', array() ), static fn( $day ) => $day > gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ), ARRAY_FILTER_USE_KEY ) );
	$second  = preg_grep( '/two-factor|2fa|two-step|wordfence|better-wp-security|really-simple-ssl|google-authenticator|passkey|defender-security|all-in-one-wp-security/i', (array) get_option( 'active_plugins', array() ) );
	$apps    = 0;
	foreach ( $admins as $admin ) {
		$apps += count( WP_Application_Passwords::get_user_application_passwords( (int) $admin->ID ) );
	}
	$lines = array(
		ak_brand_line( 'ok', 'Wrong passwords', 'Eight wrong tries stop a connection for 15 minutes, 40 for a day. The answer never says whether the name exists. ' . ( $stopped ? sprintf( 'Stopped in the last 30 days: %d.', $stopped ) : 'Nobody has had to be stopped yet.' ) ),
		$second
			? ak_brand_line( 'ok', 'Second step', 'A plugin for a second step at sign-in is active. Check that every administrator uses it.', $users, 'Accounts' )
			: ak_brand_line( 'todo', 'Second step', 'A stolen password is enough to get in. Install the free plugin Two-Factor and switch on the code from the phone in the profile of every administrator. Nothing else on this list helps as much.', admin_url( 'plugin-install.php?s=two-factor&tab=search&type=term' ), 'Find it' ),
		ak_brand_line( count( $admins ) > 3 ? 'todo' : 'info', 'Administrators', $names . '. Each of them can do everything. Delete the accounts nobody uses, and give people who only write the role Editor.', $users, 'Accounts' ),
	);
	if ( array_intersect( array_map( strtolower( ... ), array_column( $admins, 'user_login' ) ), array( 'admin', 'administrator', 'root', 'test' ) ) ) {
		$lines[] = ak_brand_line( 'todo', 'The name “admin”', 'It is the first name robots try. Make a new administrator with another name, sign in with it and delete the old one, giving its pages to the new account.', admin_url( 'user-new.php' ), 'New account' );
	}
	if ( get_option( 'users_can_register' ) ) {
		$lines[] = ak_brand_line( 'todo', 'Registration', 'Anyone can make an account. Untick “Anyone can register”.', admin_url( 'options-general.php' ), 'General settings' );
	}
	if ( $apps ) {
		$lines[] = ak_brand_line( 'info', 'Passwords for apps', sprintf( 'There are %d. Each opens the site past the second step. Delete those you do not know, in the profiles.', $apps ), $users, 'Accounts' );
	}
	$lines[] = 'off' === ak_brand_studio( 'alerts' )
		? ak_brand_line( 'info', 'Letters', 'Switched off.', admin_url( 'options-general.php?page=ak-studio' ), 'AK Studio' )
		: ak_brand_line( 'ok', 'Letters', sprintf( 'Sent to %s about new administrators, sign-ins from new devices, new plugins and changed files. Try it with the button below: if nothing arrives, the site needs a mail plugin (SMTP).', ak_brand_alerts_to() ), admin_url( 'options-general.php?page=ak-studio' ), 'Change' );
	return $lines;
}

/** @return array<int,array<string,string>> */
function ak_brand_lines_site(): array {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/update.php';
	$secure  = str_starts_with( home_url(), 'https://' ) && str_starts_with( site_url(), 'https://' );
	$waiting = array_keys(
		array_filter(
			array(
				'WordPress' => 'upgrade' === ( get_preferred_from_update_core()->response ?? '' ),
				'plugins'   => (bool) get_plugin_updates(),
				'themes'    => (bool) get_theme_updates(),
			)
		)
	);
	$all     = get_plugins();
	$idle    = array_column( array_filter( $all, static fn( $file ) => is_plugin_inactive( $file ), ARRAY_FILTER_USE_KEY ), 'Name' );
	$once    = array_filter( array_keys( $all ), static fn( $file ) => str_starts_with( $file, 'ak-launch-content/' ) );
	$forms   = is_plugin_active( 'contact-form-7/wp-contact-form-7.php' ) && ! get_posts( array( 'post_type' => 'any', 'post_status' => 'publish', 's' => 'contact-form-7', 'numberposts' => 1, 'fields' => 'ids' ) );
	$themes  = array_values( array_map( static fn( $t ) => $t->get( 'Name' ), array_diff_key( wp_get_themes(), array( get_stylesheet() => 1, get_template() => 1 ) ) ) );
	$salts   = array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' );
	$weak    = array_filter( $salts, static fn( $name ) => ! defined( $name ) || strlen( (string) constant( $name ) ) < 32 || 'put your unique phrase here' === constant( $name ) );
	$plugins = admin_url( 'plugins.php' );
	$lines   = array(
		$secure
			? ak_brand_line( 'ok', 'Protected connection', 'The site is opened by https.' )
			: ak_brand_line( 'todo', 'Protected connection', 'The addresses in the settings do not begin with https://.', admin_url( 'options-general.php' ), 'General settings' ),
		$waiting
			? ak_brand_line( 'todo', 'Updates', sprintf( 'Waiting: %s. Most break-ins use a hole an update has already closed.', implode( ', ', $waiting ) ), admin_url( 'update-core.php' ), 'Update' )
			: ak_brand_line( 'ok', 'Updates', 'Nothing is waiting. Switch on automatic updates for the plugins from the directory, and it stays so.', $plugins, 'Plugins' ),
		ak_brand_line( 'ok', 'Old doors', 'XML-RPC and the editor of theme and plugin code in the dashboard are closed.' ),
		$weak
			? ak_brand_line( 'todo', 'Secret keys', 'The secret keys in wp-config.php are missing or too short. Ask the hosting to put in new ones; everyone will have to sign in again.', 'https://api.wordpress.org/secret-key/1.1/salt/', 'New keys' )
			: ak_brand_line( 'ok', 'Secret keys', 'In place.' ),
	);
	if ( $once ) {
		$lines[] = ak_brand_line( 'todo', 'AK Launch Content', 'It fills a new, empty site once. Its work is done: delete it.', $plugins, 'Plugins' );
	}
	if ( $forms ) {
		$lines[] = ak_brand_line( 'todo', 'Contact Form 7', 'It is on, but no page has its form: this site has its own. Switch it off and delete it.', $plugins, 'Plugins' );
	}
	if ( $idle ) {
		$lines[] = ak_brand_line( 'info', 'Plugins that are off', implode( ', ', $idle ) . '. Their files stay on the server and can still be attacked. Delete those you do not need.', $plugins, 'Plugins' );
	}
	if ( count( $themes ) > 1 ) {
		$lines[] = ak_brand_line( 'info', 'Themes that are off', implode( ', ', $themes ) . '. Keep one theme of WordPress as a spare and delete the others.', admin_url( 'themes.php' ), 'Themes' );
	}
	if ( WP_DEBUG && WP_DEBUG_DISPLAY && '0' !== (string) ini_get( 'display_errors' ) && ini_get( 'display_errors' ) ) {
		$lines[] = ak_brand_line( 'todo', 'Error messages', 'Visitors can see them, with the inner addresses of the site. Set WP_DEBUG to false in wp-config.php.' );
	}
	$lines[] = '' !== ak_brand_turnstile_mode()
		? ak_brand_line( 'ok', 'Brief form', 'Cloudflare Turnstile checks that a person is writing. Floods are stopped.' )
		: ak_brand_line( 'info', 'Brief form', 'Floods are stopped. Cloudflare Turnstile, which is free, also stops robots that write slowly: put its two keys into the settings.', admin_url( 'options-general.php?page=ak-studio' ), 'AK Studio' );
	return $lines;
}

/** @return array<int,array<string,string>> */
function ak_brand_lines_server(): array {
	$doors = (array) get_option( 'akbrand_security_doors', array() );
	$state = $doors['state'] ?? '';
	$when  = empty( $doors['time'] ) ? '' : ' Tried on ' . wp_date( 'j F Y', (int) $doors['time'] ) . '.';
	return array(
		match ( $state ) {
			'closed' => ak_brand_line( 'ok', 'Programs among uploads', 'The server does not run them.' . $when ),
			'open'   => ak_brand_line( 'todo', 'Programs among uploads', 'If a program gets among the photos, the server will run it. The button below closes this.' . $when ),
			default  => ak_brand_line( 'info', 'Programs among uploads', '' === $state ? 'Not tried yet: press “Close the server’s doors”.' : 'The server did not give a clear answer. Ask the hosting to forbid running PHP in wp-content/uploads.' . $when ),
		},
		get_option( 'akbrand_security_rules' )
			? ak_brand_line( 'ok', 'Copies, logs, inner files', 'The rules in .htaccess refuse them to visitors.' )
			: ak_brand_line( 'info', 'Copies, logs, inner files', 'The button below adds rules that refuse them to visitors. If this server does not follow such rules, it takes them out again and says so.' ),
		ak_brand_line( 'info', 'Copies of the whole site', 'They are the way back from anything on this page. Keep one a day, away from this server, and try once whether it can be put back. Ask the hosting what it keeps and for how long.' ),
	);
}

/** @return array<int,array<string,string>> */
function ak_brand_lines_files(): array {
	$last = (array) get_option( 'akbrand_security_files', array() );
	if ( empty( $last['time'] ) ) {
		return array( ak_brand_line( 'info', 'Files', 'Not looked at yet. This happens once a day, or with the button below.' ) );
	}
	$lines = array( ak_brand_line( 'ok', 'Compared with the originals', implode( ', ', (array) $last['checked'] ) . '. ' . wp_date( 'j F Y, H:i', (int) $last['time'] ) . '.' ) );
	if ( $last['unsure'] ) {
		$lines[] = ak_brand_line( 'info', 'Compared with the day before', implode( ', ', array_unique( (array) $last['unsure'] ) ) . '. There is no public list of their files.' );
	}
	foreach ( array_slice( (array) $last['findings'], 0, 60 ) as $finding ) {
		$lines[] = ak_brand_line( 'todo', 'Look at this', (string) $finding['text'] );
	}
	return $lines;
}

/* ── The screen and its buttons ────────────────────────────────────── */

add_action(
	'admin_menu',
	static function () {
		add_options_page( __( 'Security', 'ak-brand-core' ), __( 'Security', 'ak-brand-core' ), 'manage_options', 'ak-security', 'ak_brand_security_page' );
	}
);

add_action(
	'admin_post_ak_security',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'ak-brand-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'ak_security' );
		$do  = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
		$say = '';
		if ( 'files' === $do ) {
			ak_brand_files_check( false );
			$found = count( (array) ( get_option( 'akbrand_security_files' )['findings'] ?? array() ) );
			$say   = $found ? sprintf( 'Things to look at: %d. They are listed under “Files”.', $found ) : 'All files are as they should be.';
		} elseif ( 'mine' === $do ) {
			ak_brand_files_accept();
			ak_brand_security_note( 'The changes found in the files were accepted as known.' );
			$say = 'Noted. These changes will not be shown again.';
		} elseif ( 'close' === $do ) {
			$say = ak_brand_doors_close();
			ak_brand_security_note( 'The rules for the server: ' . $say );
		} elseif ( 'open' === $do ) {
			$say = ak_brand_doors_open();
			ak_brand_security_note( $say, true );
		} elseif ( 'letter' === $do ) {
			$say = ak_brand_letter_send(
				ak_brand_alerts_to(),
				sprintf( '[%s] Security: a test letter', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				array(
					'kicker' => 'Security of the site',
					'title'  => 'The letters *arrive.*',
					'parts'  => array(
						array( 'text', 'This is a test. Letters about the security of the site arrive at this address.' ),
						array( 'button', 'Open the security screen', admin_url( 'options-general.php?page=ak-security' ) ),
					),
				)
			)
				? sprintf( 'A test letter has gone to %s. If it is not there in a few minutes, look in the spam folder; if it is not there either, the site needs a mail plugin (SMTP).', ak_brand_alerts_to() )
				: 'The server could not send a letter. The site needs a mail plugin (SMTP), for the briefs as well.';
		} elseif ( 'others' === $do ) {
			foreach ( get_users( array( 'fields' => 'ID' ) ) as $id ) {
				$sessions = WP_Session_Tokens::get_instance( (int) $id );
				if ( get_current_user_id() === (int) $id ) {
					$sessions->destroy_others( wp_get_session_token() );
				} else {
					$sessions->destroy_all();
				}
			}
			$say = 'Everyone is signed out except you in this browser.';
			ak_brand_security_note( 'All other sign-ins were ended.' );
		}
		set_transient( 'ak_security_' . get_current_user_id(), $say, MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=ak-security' ) );
		exit;
	}
);

function ak_brand_security_page(): void {
	$say = (string) get_transient( 'ak_security_' . get_current_user_id() );
	delete_transient( 'ak_security_' . get_current_user_id() );
	$button = static fn( string $what, string $label, string $kind = 'secondary' ) => ak_brand_button( 'ak_security', $what, $label, $kind );
	echo '<div class="wrap"><h1>' . esc_html__( 'Security', 'ak-brand-core' ) . '</h1>';
	if ( '' !== $say ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $say ) . '</p></div>';
	}
	echo '<p style="max-width:980px">' . esc_html__( 'What protects this site and what is still open. Red lines are worth doing today.', 'ak-brand-core' ) . '</p>';

	ak_brand_lines_table( __( 'Accounts and signing in', 'ak-brand-core' ), ak_brand_lines_accounts() );
	echo '<div style="margin-top:12px">';
	$button( 'letter', __( 'Send a test letter', 'ak-brand-core' ) );
	$button( 'others', __( 'Sign everyone else out', 'ak-brand-core' ) );
	echo '</div>';

	ak_brand_lines_table( __( 'The site', 'ak-brand-core' ), ak_brand_lines_site() );

	ak_brand_lines_table( __( 'Files', 'ak-brand-core' ), ak_brand_lines_files() );
	echo '<div style="margin-top:12px">';
	$button( 'files', __( 'Check the files now', 'ak-brand-core' ) );
	if ( ! empty( get_option( 'akbrand_security_files' )['findings'] ) ) {
		$button( 'mine', __( 'I made these changes myself', 'ak-brand-core' ) );
	}
	echo '</div>';

	ak_brand_lines_table( __( 'The server', 'ak-brand-core' ), ak_brand_lines_server() );
	echo '<div style="margin-top:12px">';
	$button( 'close', __( 'Close the server’s doors', 'ak-brand-core' ), get_option( 'akbrand_security_rules' ) ? 'secondary' : 'primary' );
	if ( get_option( 'akbrand_security_rules' ) ) {
		$button( 'open', __( 'Take the rules out', 'ak-brand-core' ) );
	}
	echo '</div><details style="max-width:980px"><summary>' . esc_html__( 'Rules for the hosting, if its server is nginx', 'ak-brand-core' ) . '</summary><p>' . esc_html__( 'Send this text to the support of the hosting and ask to add it to the settings of the site.', 'ak-brand-core' ) . '</p><textarea readonly rows="10" class="large-text code" aria-label="' . esc_attr__( 'Rules for nginx', 'ak-brand-core' ) . '">' . esc_textarea( ak_brand_door_rules_nginx() ) . '</textarea></details>';

	echo '<h2>' . esc_html__( 'What has happened', 'ak-brand-core' ) . '</h2>';
	$log = (array) get_option( 'akbrand_security_log', array() );
	if ( ! $log ) {
		echo '<p>' . esc_html__( 'Nothing yet. Sign-ins from new devices, new administrators, plugins and changed files are written here and kept for 90 days.', 'ak-brand-core' ) . '</p></div>';
		return;
	}
	echo '<table class="widefat striped" style="max-width:980px"><thead><tr><th scope="col">' . esc_html__( 'When', 'ak-brand-core' ) . '</th><th scope="col">' . esc_html__( 'What', 'ak-brand-core' ) . '</th><th scope="col">' . esc_html__( 'Who', 'ak-brand-core' ) . '</th><th scope="col">' . esc_html__( 'Address', 'ak-brand-core' ) . '</th></tr></thead><tbody>';
	foreach ( $log as $line ) {
		echo '<tr><td style="white-space:nowrap">' . esc_html( wp_date( 'j M Y, H:i', (int) $line['time'] ) ) . '</td><td>' . esc_html( $line['what'] ) . '</td><td>' . esc_html( $line['who'] ) . '</td><td>' . esc_html( $line['from'] ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}
