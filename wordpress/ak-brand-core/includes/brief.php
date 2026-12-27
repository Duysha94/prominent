<?php
/**
 * The project brief: the form, its handler, and where briefs live afterwards.
 *
 * Every brief is saved in the dashboard (Briefs) before any email is sent, so
 * a mail-server problem never loses a lead. Every word of the form, its
 * messages included, is a text of the Project brief form block.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

const AK_BRIEF_STATUSES = array(
	'new'     => 'New',
	'replied' => 'Replied',
	'won'     => 'Won',
	'closed'  => 'Closed',
);

add_action( 'init', 'ak_brand_register_brief' );

function ak_brand_register_brief(): void {
	register_post_type(
		'ak_brief',
		array(
			'labels'          => array(
				'name'          => __( 'Briefs', 'ak-brand-core' ),
				'singular_name' => __( 'Brief', 'ak-brand-core' ),
				'edit_item'     => __( 'Brief', 'ak-brand-core' ),
				'all_items'     => __( 'All briefs', 'ak-brand-core' ),
				'search_items'  => __( 'Search briefs', 'ak-brand-core' ),
				'not_found'     => __( 'No briefs yet. They arrive here from the form on the site.', 'ak-brand-core' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_position'   => 22,
			'menu_icon'       => 'dashicons-email-alt',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array(
				'create_posts'       => 'do_not_allow',
				'edit_posts'         => 'edit_others_posts',
				'edit_others_posts'  => 'edit_others_posts',
				'delete_posts'       => 'edit_others_posts',
				'publish_posts'      => 'edit_others_posts',
				'read_private_posts' => 'edit_others_posts',
			),
			'map_meta_cap'    => true,
		)
	);
}

/* ── Texts ─────────────────────────────────────────────────────────── */

/**
 * Every text of the form: editor label, text as shipped, and the group it is
 * edited in ("" = typed straight into the form in the editor).
 *
 * @return array<string,array{0:string,1:string,2?:string}>
 */
function ak_brand_brief_texts(): array {
	return array(
		'nameLabel'           => array( 'Name', 'Your name' ),
		'emailLabel'          => array( 'Email', 'Email' ),
		'brandLabel'          => array( 'Brand (empty hides the field)', 'Brand or company' ),
		'linkLabel'           => array( 'Website (empty hides the field)', 'Website or Instagram' ),
		'phoneLabel'          => array( 'Phone (empty hides the field)', 'Phone or WhatsApp' ),
		'timelineLabel'       => array( 'Date (empty hides the field)', 'Key date or deadline' ),
		'needsLabel'          => array( 'Question above the services', 'What do you need?' ),
		'runwayLabel'         => array( 'Extra choice after the services (empty hides it)', 'A runway show in London' ),
		'messageLabel'        => array( 'Message', 'Tell us about the brand and what you need' ),
		'consentText'         => array( 'Consent', 'I agree that the studio may use these details to reply to my enquiry, as described in the <a href="/privacy-policy/">privacy policy</a>.' ),
		'submitLabel'         => array( 'Button', 'Send the brief' ),
		'note'                => array( 'Note next to the button', 'We reply by email. No newsletters, no sharing.' ),
		'linkPlaceholder'     => array( 'Example in the website field', '@yourbrand', 'examples' ),
		'timelinePlaceholder' => array( 'Example in the date field', 'e.g. a show in February', 'examples' ),
		'doneTitle'           => array( 'Heading', 'Thank you — your brief is with us.', 'done' ),
		'doneText'            => array( 'Text', 'We read every brief ourselves and will reply by email. If something is urgent, write to {email}.', 'done' ),
		'sending'             => array( 'Button while sending', 'Sending…', 'messages' ),
		'errorFields'         => array( 'Some fields need attention', 'Please check the highlighted fields.', 'messages' ),
		'errorName'           => array( 'No name', 'Please tell us your name.', 'messages' ),
		'errorEmail'          => array( 'Wrong email', 'Please enter a valid email address.', 'messages' ),
		'errorMessage'        => array( 'Message too short', 'Please tell us a little about the brand and what you need.', 'messages' ),
		'errorLinks'          => array( 'Too many links', 'Please include no more than five links.', 'messages' ),
		'errorConsent'        => array( 'Consent not ticked', 'Please confirm we may use your details to reply.', 'messages' ),
		'errorSpam'           => array( 'Spam check not passed', 'The spam check did not go through. Please wait a moment for it to finish and send again.', 'messages' ),
		'errorLimit'          => array( 'Too many briefs in a row', 'Several briefs have just arrived from this connection. Please try again in an hour, or email us at {email}.', 'messages' ),
		'errorExpired'        => array( 'Page open for too long', 'This form has expired. Please reload the page and send it again.', 'messages' ),
		'errorFailed'         => array( 'Not sent', 'Something went wrong and the brief was not sent. Please try again, or email us at {email}.', 'messages' ),
	);
}

/**
 * One text of a form: what was typed in its block, or the text as shipped.
 *
 * @param array<string,mixed> $texts Block attributes.
 */
function ak_brand_brief_text( array $texts, string $key ): string {
	return isset( $texts[ $key ] ) ? (string) $texts[ $key ] : ak_brand_brief_texts()[ $key ][1];
}

/**
 * The same as plain text with {email} filled in, for messages and attributes.
 *
 * @param array<string,mixed> $texts Block attributes.
 */
function ak_brand_brief_message( array $texts, string $key ): string {
	$text = trim( wp_strip_all_tags( ak_brand_brief_text( $texts, $key ) ) );
	return str_replace( '{email}', ak_brand_studio( 'email' ), '' !== $text ? $text : ak_brand_brief_texts()[ $key ][1] );
}

/* ── Rendering ─────────────────────────────────────────────────────── */

/**
 * Signed timestamp: proves the form was rendered by this site, and when.
 */
function ak_brand_brief_token(): string {
	$t = (string) time();
	return $t . '.' . substr( hash_hmac( 'sha256', $t, wp_salt( 'nonce' ) ), 0, 20 );
}

/* ── Spam protection: Cloudflare Turnstile ─────────────────────────────
   Uses the Simple Cloudflare Turnstile plugin when it is set up (the same
   keys and settings as its [cf7_simple_turnstile] tag for Contact Form 7),
   otherwise the keys in Settings → AK Studio. Without keys the form relies
   on its honeypot, signed timestamp and limits, and the automatic reply
   does not repeat what the visitor typed. */

/**
 * 'plugin', 'own' or '' when Turnstile is not configured.
 */
function ak_brand_turnstile_mode(): string {
	if ( function_exists( 'cfturnstile_field_show' ) && function_exists( 'cfturnstile_check' ) && get_option( 'cfturnstile_key' ) && get_option( 'cfturnstile_secret' ) ) {
		return 'plugin';
	}
	return ak_brand_studio( 'turnstile_site' ) && ak_brand_studio( 'turnstile_secret' ) ? 'own' : '';
}

/**
 * The Turnstile widget for one form.
 */
function ak_brand_turnstile_field( string $form_id ): string {
	$mode = ak_brand_turnstile_mode();
	if ( 'plugin' === $mode ) {
		ob_start();
		cfturnstile_field_show( '', '', 'ak-brief', '-' . sanitize_html_class( $form_id ) );
		return '<div class="brief__human">' . ob_get_clean() . '</div>';
	}
	if ( 'own' === $mode ) {
		wp_enqueue_script( 'ak-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Cloudflare serves the current version.
		return '<div class="brief__human"><div class="cf-turnstile" data-sitekey="' . esc_attr( ak_brand_studio( 'turnstile_site' ) ) . '" data-theme="dark" data-action="ak-brief" data-refresh-expired="auto"></div></div>';
	}
	return '';
}

/**
 * Whether the submitted Turnstile token is good (true when Turnstile is off).
 */
function ak_brand_turnstile_passed(): bool {
	$mode = ak_brand_turnstile_mode();
	if ( 'plugin' === $mode ) {
		$check = cfturnstile_check();
		return ! empty( $check['success'] );
	}
	if ( 'own' === $mode ) {
		$token = isset( $_POST['cf-turnstile-response'] ) && is_string( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified with Cloudflare below.
		if ( '' === $token || strlen( $token ) > 2048 ) {
			return false;
		}
		$res = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array(
					'secret'   => ak_brand_studio( 'turnstile_secret' ),
					'response' => $token,
					'remoteip' => ak_brand_visitor_ip(),
				),
			)
		);
		$data = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
		return is_array( $data ) && ! empty( $data['success'] );
	}
	return true;
}

/**
 * The brief form.
 *
 * @param array<string,mixed> $args compact (bool), service (preselected value), source (label), id, texts (block attributes).
 */
function ak_brand_brief_form( array $args = array() ): string {
	$args     = wp_parse_args( $args, array( 'compact' => false, 'service' => '', 'id' => 'brief', 'source' => '', 'texts' => array() ) );
	$texts    = (array) $args['texts'];
	$id       = sanitize_html_class( (string) $args['id'] );
	$compact  = (bool) $args['compact'];
	$services = ak_brand_brief_services( ak_brand_brief_text( $texts, 'runwayLabel' ) );
	$sent     = isset( $_GET['brief'] ) && 'sent' === $_GET['brief']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	$f        = static fn( string $name ): string => $id . '-' . $name;
	$t        = static fn( string $key ): string => ak_bk_inline( ak_brand_brief_text( $texts, $key ) );
	$privacy  = get_privacy_policy_url();
	$consent  = $privacy ? str_replace( 'href="/privacy-policy/"', 'href="' . esc_url( $privacy ) . '"', $t( 'consentText' ) ) : $t( 'consentText' );
	$email    = antispambot( ak_brand_studio( 'email' ) );
	$email    = '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
	$js       = array();
	foreach ( array( 'sending', 'errorFields', 'errorName', 'errorEmail', 'errorMessage', 'errorConsent', 'errorFailed' ) as $key ) {
		$js[ $key ] = ak_brand_brief_message( $texts, $key );
	}

	$field = static function ( string $name, string $key, string $type, string $attrs, bool $required = false ) use ( $f, $t ): string {
		$label = $t( $key );
		if ( '' === trim( wp_strip_all_tags( $label ) ) ) {
			if ( ! $required ) {
				return ''; // An emptied label takes an optional field off the form.
			}
			$label = esc_html( ak_brand_brief_texts()[ $key ][1] );
		}
		return '<p class="field"><label for="' . esc_attr( $f( $name ) ) . '">' . $label . ( $required ? ' <span aria-hidden="true">*</span>' : '' ) . '</label>'
			. '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $f( $name ) ) . '" name="ak_' . esc_attr( $name ) . '" ' . $attrs . ( $required ? ' required' : '' ) . '></p>';
	};
	$hint  = static fn( string $key ): string => ' placeholder="' . esc_attr( wp_strip_all_tags( ak_brand_brief_text( $texts, $key ) ) ) . '"';

	wp_enqueue_script( 'ak-brief' );

	ob_start();
	?>
	<form class="brief<?php echo $compact ? ' brief--compact' : ''; ?>" id="<?php echo esc_attr( $id ); ?>-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-brief data-texts="<?php echo esc_attr( (string) wp_json_encode( $js ) ); ?>">
		<div class="brief__done" role="status" tabindex="-1" <?php echo $sent ? '' : 'hidden'; ?> data-brief-done>
			<p class="brief__done-title"><?php echo $t( 'doneTitle' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<p><?php echo str_replace( '{email}', $email, $t( 'doneText' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		</div>
		<div class="brief__body" <?php echo $sent ? 'hidden' : ''; ?> data-brief-body>
			<input type="hidden" name="action" value="ak_brief">
			<input type="hidden" name="ak_t" value="<?php echo esc_attr( ak_brand_brief_token() ); ?>">
			<input type="hidden" name="ak_page" value="<?php echo esc_attr( (string) ( is_singular() ? get_queried_object_id() : 0 ) ); ?>">
			<input type="hidden" name="ak_source" value="<?php echo esc_attr( $args['source'] ? (string) $args['source'] : ( is_singular() ? get_the_title() : wp_get_document_title() ) ); ?>">
			<div class="brief__trap" aria-hidden="true"><label for="<?php echo esc_attr( $f( 'website2' ) ); ?>">Leave empty</label><input type="text" id="<?php echo esc_attr( $f( 'website2' ) ); ?>" name="ak_website2" tabindex="-1" autocomplete="off"></div>

			<div class="brief__error" role="alert" tabindex="-1" hidden data-brief-error></div>

			<div class="brief__grid">
				<?php
				// phpcs:disable WordPress.Security.EscapeOutput -- built from escaped parts above.
				echo $field( 'name', 'nameLabel', 'text', 'autocomplete="name" maxlength="120"', true );
				echo $field( 'email', 'emailLabel', 'email', 'autocomplete="email" maxlength="190" inputmode="email"', true );
				if ( ! $compact ) {
					echo $field( 'brand', 'brandLabel', 'text', 'autocomplete="organization" maxlength="160"' );
					echo $field( 'link', 'linkLabel', 'text', 'maxlength="300"' . $hint( 'linkPlaceholder' ) );
					echo $field( 'phone', 'phoneLabel', 'tel', 'autocomplete="tel" maxlength="40"' );
					echo $field( 'timeline', 'timelineLabel', 'text', 'maxlength="160"' . $hint( 'timelinePlaceholder' ) );
				}
				// phpcs:enable
				?>
			</div>

			<?php if ( $services ) : ?>
				<fieldset class="brief__chips">
					<legend><?php echo $t( 'needsLabel' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></legend>
					<?php foreach ( $services as $value => $label ) : ?>
						<label class="chip"><input type="checkbox" name="ak_services[]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $args['service'], $value ); ?>><span><?php echo esc_html( $label ); ?></span></label>
					<?php endforeach; ?>
				</fieldset>
			<?php endif; ?>

			<p class="field field--wide">
				<label for="<?php echo esc_attr( $f( 'message' ) ); ?>"><?php echo $t( 'messageLabel' ) ?: esc_html( ak_brand_brief_texts()['messageLabel'][1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span aria-hidden="true">*</span></label>
				<textarea id="<?php echo esc_attr( $f( 'message' ) ); ?>" name="ak_message" rows="<?php echo $compact ? 4 : 6; ?>" required maxlength="5000"></textarea>
			</p>

			<p class="field field--check">
				<label><input type="checkbox" name="ak_consent" value="1" required><span><?php echo $consent; // phpcs:ignore WordPress.Security.EscapeOutput ?></span></label>
			</p>

			<?php echo ak_brand_turnstile_field( (string) $args['id'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- widget markup from the Turnstile plugin or escaped above. ?>

			<div class="brief__submit">
				<button type="submit" class="btn btn--accent" data-magnetic><span data-brief-label><?php echo $t( 'submitLabel' ) ?: esc_html( ak_brand_brief_texts()['submitLabel'][1] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php echo ak_bk_arrow(); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				<?php if ( $t( 'note' ) ) : ?><p class="brief__note"><?php echo $t( 'note' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
			</div>
		</div>
	</form>
	<?php
	return (string) ob_get_clean();
}

add_shortcode(
	'ak_brief',
	static function ( $atts ) {
		$atts = shortcode_atts( array( 'compact' => '', 'service' => '', 'id' => 'brief' ), $atts, 'ak_brief' );
		return ak_brand_brief_form(
			array(
				'compact' => '1' === (string) $atts['compact'],
				'service' => sanitize_key( $atts['service'] ),
				'id'      => sanitize_html_class( $atts['id'] ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_register_script( 'ak-brief', plugins_url( 'assets/brief.js', AK_BRAND_CORE_FILE ), array(), AK_BRAND_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

/* ── Handling ──────────────────────────────────────────────────────── */

/**
 * The visitor's address. Behind a proxy or CDN every visitor arrives from the
 * proxy's address, so a forwarded address is used — but only when the
 * connection really comes from a private network or from Cloudflare, as
 * anyone can send the header.
 */
function ak_brand_visitor_ip(): string {
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$public = static fn( string $x ): bool => false !== filter_var( $x, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	$header = static fn( string $h ): string => isset( $_SERVER[ $h ] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) ) ) : '';
	$local  = false !== filter_var( $ip, FILTER_VALIDATE_IP ) && ! $public( $ip );
	if ( ( $local || ak_brand_is_cloudflare( $ip ) ) && $public( $header( 'HTTP_CF_CONNECTING_IP' ) ) ) {
		return $header( 'HTTP_CF_CONNECTING_IP' );
	}
	if ( $local ) {
		// The last public address is the one the site's own proxy saw.
		foreach ( array_reverse( array_map( trim(...), explode( ',', $header( 'HTTP_X_FORWARDED_FOR' ) ) ) ) as $hop ) {
			if ( $public( $hop ) ) {
				return $hop;
			}
		}
	}
	return $ip;
}

/** The visitor's connection: their address, or, with IPv6, the network it is in, as one line has billions of addresses. */
function ak_brand_visitor_line(): string {
	$ip  = ak_brand_visitor_ip();
	$bin = str_contains( $ip, ':' ) && filter_var( $ip, FILTER_VALIDATE_IP ) ? (string) inet_pton( $ip ) : '';
	return '' === $bin ? $ip : inet_ntop( substr( $bin, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
}

/**
 * Whether an address belongs to Cloudflare (cloudflare.com/ips).
 */
function ak_brand_is_cloudflare( string $ip ): bool {
	$ranges = array( '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32' );
	$bin    = filter_var( $ip, FILTER_VALIDATE_IP ) ? (string) inet_pton( $ip ) : '';
	foreach ( $ranges as $range ) {
		[ $net, $bits ] = explode( '/', $range );
		$net   = (string) inet_pton( $net );
		$bytes = intdiv( (int) $bits, 8 );
		$rest  = (int) $bits % 8;
		if ( '' === $bin || strlen( $net ) !== strlen( $bin ) || 0 !== strncmp( $bin, $net, $bytes ) ) {
			continue;
		}
		$mask = 0xff << ( 8 - $rest ) & 0xff;
		if ( 0 === $rest || ( ord( $bin[ $bytes ] ) & $mask ) === ( ord( $net[ $bytes ] ) & $mask ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Count something once more within a time window; false once it is over the limit.
 */
function ak_brand_brief_count( string $what, int $max, int $seconds ): bool {
	$key   = 'ak_brief_' . substr( hash_hmac( 'sha256', $what, wp_salt( 'auth' ) ), 0, 20 );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return false;
	}
	set_transient( $key, $count + 1, $seconds );
	return true;
}

/**
 * Limits against floods, counted only for complete briefs that passed the
 * spam check: 3 an hour per email address, 15 an hour per connection (an
 * office, a hotel or a mobile network can share one).
 */
function ak_brand_brief_within_limit( string $email ): bool {
	return ak_brand_brief_count( 'mail|' . strtolower( $email ), 3, HOUR_IN_SECONDS )
		&& ak_brand_brief_count( 'ip|' . ak_brand_visitor_line(), 15, HOUR_IN_SECONDS );
}

/** One automatic reply a day per email address, and never a flood of them to many: 40 an hour in all. */
function ak_brand_brief_may_reply( string $email ): bool {
	return ak_brand_brief_count( 'reply|' . strtolower( $email ), 1, DAY_IN_SECONDS ) && ak_brand_brief_count( 'replies', 40, HOUR_IN_SECONDS );
}

/**
 * The automatic reply as a letter. Its text, heading and button are edited in
 * Settings → AK Studio → Project briefs; what the visitor typed is only ever
 * shown as text.
 *
 * @param array<string,string>               $vars Placeholder => value.
 * @param array<int,array{0:string,1:string}> $rows What was asked for, for {summary}.
 * @return array<string,mixed>
 */
function ak_brand_brief_reply_letter( array $vars, array $rows ): array {
	$safe  = array_map( static fn( string $v ): string => ak_brand_letter_words( $v, false ), $vars );
	$quote = array( '{message}' => array( array( 'quote', $vars['{message}'] ) ) );
	$quote['{summary}'] = array_merge( $rows ? array( array( 'rows', $rows ) ) : array(), '' !== $vars['{message}'] ? $quote['{message}'] : array() );
	$body  = ak_brand_brief_reply_body( ak_brand_studio( 'reply_body' ), array( '{summary}' => $vars['{summary}'] ? '{summary}' : '', '{message}' => $vars['{message}'] ? '{message}' : '' ) );
	$parts = array();
	foreach ( preg_split( '/\n[ \t]*\n\s*/', trim( $body ) ) ?: array() as $i => $chunk ) {
		$chunk = trim( $chunk );
		if ( isset( $quote[ $chunk ] ) ) {
			array_push( $parts, ...$quote[ $chunk ] );
		} elseif ( 0 === $i && mb_strlen( $chunk ) < 80 && ! str_contains( $chunk, "\n" ) ) {
			$parts[] = array( 'lead', str_replace( ' ,', ',', strtr( $chunk, $vars ) ) ); // “Hello {name},”
		} elseif ( ! str_starts_with( strtr( $chunk, $vars ), $vars['{studio}'] . "\n" ) ) { // The signature: the foot of every letter has it.
			$parts[] = array( 'html', str_replace( ' ,', ',', strtr( ak_brand_letter_words( $chunk ), $safe ) ) );
		}
	}
	$work  = get_page_by_path( 'work' );
	$label = trim( ak_brand_studio( 'reply_button' ) );
	if ( $work && preg_match( '/\p{L}/u', $label ) ) {
		$parts[] = array( 'button', $label, (string) get_permalink( $work ) );
	}
	return array(
		'kicker' => ak_brand_studio( 'reply_kicker' ),
		'title'  => ak_brand_studio( 'reply_title' ),
		'parts'  => $parts,
		'why'    => ak_brand_studio( 'reply_why' ),
		'plain'  => ak_brand_brief_reply_body( ak_brand_studio( 'reply_body' ), $vars ),
	);
}

/** A name safe to repeat in an email: no addresses, no links, a sensible length. */
function ak_brand_plain_name( string $name ): string {
	return preg_match( '#[/@:]|www\.|\.\w{2,}#i', $name ) ? '' : mb_substr( $name, 0, 60 );
}

/**
 * The automatic reply with its placeholders filled in. When there is nothing
 * to quote, the sentence that introduces the quote ("…this is what you sent us:")
 * goes too, and "Hello ," loses its stray space.
 *
 * @param array<string,string> $vars Placeholder => value.
 */
function ak_brand_brief_reply_body( string $body, array $vars ): string {
	$body = str_replace( "\r", '', $body );
	foreach ( array( '{summary}', '{message}' ) as $quote ) {
		if ( '' === $vars[ $quote ] ) {
			$body = preg_replace( '/(?:[^\n]*:[ \t]*\n+)?' . preg_quote( $quote, '/' ) . '\n*/', '', $body );
		}
	}
	return str_replace( ' ,', ',', strtr( (string) $body, $vars ) );
}

add_action( 'admin_post_nopriv_ak_brief', 'ak_brand_handle_brief' );
add_action( 'admin_post_ak_brief', 'ak_brand_handle_brief' );

/**
 * Validate, save, notify, respond.
 */
function ak_brand_handle_brief(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form; protected by a signed timestamp, honeypot and rate limit instead of a nonce so page caching cannot break it.
	$ajax   = ! empty( $_POST['ak_ajax'] );
	$fail   = static function ( string $message, array $fields = array(), int $code = 400, array $more = array() ) use ( $ajax ) {
		if ( $ajax ) {
			wp_send_json( array( 'ok' => false, 'message' => $message, 'fields' => $fields ) + $more, $code );
		}
		wp_die( esc_html( $message ), esc_html__( 'Brief not sent', 'ak-brand-core' ), array( 'response' => $code, 'back_link' => true ) );
	};
	// The messages and the list of choices are texts of the form block on the page it was sent from.
	$page   = isset( $_POST['ak_page'] ) ? absint( $_POST['ak_page'] ) : 0;
	$texts  = $page && 'publish' === get_post_status( $page ) ? ak_bk_first_block_attrs( $page, 'ak/brief' ) : array();
	$say    = static fn( string $key ): string => ak_brand_brief_message( $texts, $key );
	$back   = static fn(): string => add_query_arg( 'brief', 'sent', wp_get_referer() ?: home_url( '/' ) ) . '#brief-form';
	$get    = static fn( string $k, int $max = 300 ): string => isset( $_POST[ $k ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ), 0, $max ) : '';

	// Bots fill the hidden field; humans never see it. Pretend success.
	if ( ! empty( $_POST['ak_website2'] ) ) {
		$ajax ? wp_send_json( array( 'ok' => true ) ) : wp_safe_redirect( $back() );
		exit;
	}

	// Signed timestamp: rendered here, at least 3 seconds ago, within 30 days.
	$token = isset( $_POST['ak_t'] ) ? sanitize_text_field( wp_unslash( $_POST['ak_t'] ) ) : '';
	$parts = explode( '.', $token );
	$valid = 2 === count( $parts ) && hash_equals( substr( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), 0, 20 ), $parts[1] );
	$age   = $valid ? time() - (int) $parts[0] : -1;
	if ( ! $valid || $age < 3 || $age > 30 * DAY_IN_SECONDS ) {
		$fail( $say( 'errorExpired' ), array(), 400, array( 'token' => ak_brand_brief_token() ) ); // The page may have been stored for weeks: brief.js tries once more with this one.
	}

	$name     = $get( 'ak_name', 120 );
	$email    = isset( $_POST['ak_email'] ) && is_string( $_POST['ak_email'] ) ? sanitize_email( wp_unslash( $_POST['ak_email'] ) ) : '';
	$brand    = $get( 'ak_brand', 160 );
	$link     = $get( 'ak_link', 300 );
	$phone    = $get( 'ak_phone', 40 );
	$timeline = $get( 'ak_timeline', 160 );
	$source   = $get( 'ak_source', 200 );
	$message  = isset( $_POST['ak_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['ak_message'] ) ), 0, 5000 ) : '';
	$allowed  = ak_brand_brief_services( ak_brand_brief_text( $texts, 'runwayLabel' ) );
	$services = isset( $_POST['ak_services'] ) && is_array( $_POST['ak_services'] ) ? array_values( array_intersect( array_map( sanitize_key(...), wp_unslash( $_POST['ak_services'] ) ), array_keys( $allowed ) ) ) : array();
	$consent  = ! empty( $_POST['ak_consent'] );
	// phpcs:enable

	$errors = array();
	if ( '' === $name ) {
		$errors['ak_name'] = $say( 'errorName' );
	}
	if ( ! is_email( $email ) ) {
		$errors['ak_email'] = $say( 'errorEmail' );
	}
	if ( mb_strlen( trim( $message ) ) < 10 ) {
		$errors['ak_message'] = $say( 'errorMessage' );
	}
	if ( ! $consent ) {
		$errors['ak_consent'] = $say( 'errorConsent' );
	}
	if ( preg_match_all( '#https?://#i', $message ) > 5 ) {
		$errors['ak_message'] = $say( 'errorLinks' );
	}
	if ( $errors ) {
		$fail( $say( 'errorFields' ), $errors, 422 );
	}
	if ( ! ak_brand_turnstile_passed() ) {
		$fail( $say( 'errorSpam' ), array(), 403 );
	}
	if ( ! ak_brand_brief_within_limit( $email ) ) {
		$fail( $say( 'errorLimit' ), array(), 429 );
	}

	$labels = array_map( static fn( $s ) => $allowed[ $s ], $services );
	$title  = $name . ( $brand ? ' — ' . $brand : '' );
	$id     = wp_insert_post(
		array(
			'post_type'    => 'ak_brief',
			'post_status'  => 'private',
			'post_title'   => $title,
			'post_content' => $message,
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		$fail( $say( 'errorFailed' ), array(), 500 );
	}
	$meta = array(
		'_ak_name'     => $name,
		'_ak_email'    => $email,
		'_ak_brand'    => $brand,
		'_ak_link'     => $link,
		'_ak_phone'    => $phone,
		'_ak_timeline' => $timeline,
		'_ak_services' => implode( ',', $services ),
		'_ak_source'   => $source,
		'_ak_status'   => 'new',
		'_ak_consent'  => gmdate( 'c' ),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}

	// Notify the studio. Reply goes straight to the client.
	$to      = ak_brand_studio( 'brief_to' ) ?: ak_brand_studio( 'email' );
	$subject = sprintf( /* translators: 1: name/brand, 2: services */ __( 'New brief: %1$s%2$s', 'ak-brand-core' ), $title, $labels ? ' (' . implode( ', ', $labels ) . ')' : '' );
	$lines   = array(
		__( 'Name', 'ak-brand-core' )        => $name,
		__( 'Email', 'ak-brand-core' )       => $email,
		__( 'Brand', 'ak-brand-core' )       => $brand,
		__( 'Link', 'ak-brand-core' )        => $link,
		__( 'Phone', 'ak-brand-core' )       => $phone,
		__( 'Needs', 'ak-brand-core' )       => implode( ', ', $labels ),
		__( 'Key date', 'ak-brand-core' )    => $timeline,
		__( 'Sent from', 'ak-brand-core' )   => $source,
	);
	$plain = '';
	$rows  = array();
	foreach ( array_filter( $lines, static fn( string $v ): bool => '' !== $v ) as $k => $v ) {
		$plain .= $k . ': ' . $v . "\n";
		$rows[] = array(
			$k,
			$v,
			match ( $v ) { // Only what the form has checked is a link: the rest is somebody's typing.
				$email  => 'mailto:' . $email,
				$phone  => preg_match( '/\d{6}/', (string) preg_replace( '/\D/', '', $phone ) ) ? 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) : '',
				default => '',
			},
		);
	}
	$edit = admin_url( 'post.php?post=' . $id . '&action=edit' );
	$sent = ak_brand_letter_send(
		$to,
		$subject,
		array(
			'kicker' => __( 'New brief', 'ak-brand-core' ),
			'title'  => str_replace( '*', '', $title ),
			'parts'  => array(
				array( 'quote', $message ),
				array( 'rows', $rows ),
				array( 'button', __( 'Open the brief', 'ak-brand-core' ), $edit ),
				array( 'note', __( 'Reply to this letter and your answer goes straight to the client.', 'ak-brand-core' ) ),
			),
			'plain'  => $plain . "\n" . $message . "\n\n— " . $edit . "\n",
		),
		array( 'Reply-To: ' . trim( (string) preg_replace( '/[^\p{L}\p{M}\p{N} .\'’-]+/u', ' ', ak_brand_plain_name( $name ) ) ) . ' <' . $email . '>' )
	);
	update_post_meta( $id, '_ak_mailed', $sent ? 1 : 0 );

	// Automatic reply to the client, from the studio.
	if ( 'off' !== ak_brand_studio( 'reply_on' ) && ak_brand_brief_may_reply( $email ) ) {
		$studio  = ak_brand_studio( 'name' );
		$from    = ak_brand_studio( 'email' );
		$facts   = array_filter(
			array(
				$brand ? __( 'Brand', 'ak-brand-core' ) . ': ' . $brand : '',
				$labels ? __( 'Needs', 'ak-brand-core' ) . ': ' . implode( ', ', $labels ) : '',
				$timeline ? __( 'Key date', 'ak-brand-core' ) . ': ' . $timeline : '',
			)
		);
		// What the visitor typed is quoted back only after the spam check has confirmed a person:
		// otherwise the form could be used to send someone else's text to any address.
		$checked = '' !== ak_brand_turnstile_mode();
		$summary = $checked ? trim( implode( "\n", $facts ) . "\n\n" . $message ) : ( $labels ? __( 'Needs', 'ak-brand-core' ) . ': ' . implode( ', ', $labels ) : '' );
		$vars    = array(
			'{name}'    => $checked ? $name : ak_brand_plain_name( $name ),
			'{brand}'   => $checked ? $brand : '',
			'{needs}'   => implode( ', ', $labels ),
			'{date}'    => $checked ? $timeline : '',
			'{message}' => $checked ? $message : '',
			'{summary}' => $summary,
			'{studio}'  => $studio,
			'{email}'   => $from,
		);
		$headers = array( 'Reply-To: ' . $studio . ' <' . $to . '>' );
		$host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( $from && $host && str_ends_with( strtolower( $from ), '@' . preg_replace( '/^www\./', '', strtolower( $host ) ) ) ) {
			$headers[] = 'From: ' . $studio . ' <' . $from . '>';
		}
		$rows    = array_filter(
			array(
				array( __( 'Brand', 'ak-brand-core' ), $checked ? $brand : '' ),
				array( __( 'Needs', 'ak-brand-core' ), implode( ', ', $labels ) ),
				array( __( 'Key date', 'ak-brand-core' ), $checked ? $timeline : '' ),
			),
			static fn( array $row ): bool => '' !== $row[1]
		);
		$replied = ak_brand_letter_send( $email, strtr( ak_brand_studio( 'reply_subject' ), $vars ), ak_brand_brief_reply_letter( $vars, array_values( $rows ) ), $headers );
		update_post_meta( $id, '_ak_replied', $replied ? 1 : 0 );
	}

	/**
	 * Fires after a brief is saved (e.g. to push it to a CRM).
	 *
	 * @param int                 $id   Brief post ID.
	 * @param array<string,mixed> $meta Saved fields.
	 */
	do_action( 'ak_brand_brief_received', $id, $meta );

	if ( $ajax ) {
		wp_send_json( array( 'ok' => true ) );
	}
	wp_safe_redirect( $back() );
	exit;
}

/* ── Dashboard ─────────────────────────────────────────────────────── */

add_filter(
	'manage_ak_brief_posts_columns',
	static fn() => array(
		'cb'        => '<input type="checkbox">',
		'title'     => __( 'Brief', 'ak-brand-core' ),
		'ak_email'  => __( 'Email', 'ak-brand-core' ),
		'ak_needs'  => __( 'Needs', 'ak-brand-core' ),
		'ak_status' => __( 'Status', 'ak-brand-core' ),
		'date'      => __( 'Received', 'ak-brand-core' ),
	)
);

add_action(
	'manage_ak_brief_posts_custom_column',
	static function ( $column, $post_id ) {
		switch ( $column ) {
			case 'ak_email':
				$e = (string) get_post_meta( $post_id, '_ak_email', true );
				echo '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>';
				if ( '0' === (string) get_post_meta( $post_id, '_ak_mailed', true ) ) {
					echo '<br><span style="color:#b32d2e">' . esc_html__( 'Email notification failed', 'ak-brand-core' ) . '</span>';
				}
				break;
			case 'ak_needs':
				$all = ak_brand_brief_services();
				$s   = array_filter( explode( ',', (string) get_post_meta( $post_id, '_ak_services', true ) ) );
				echo esc_html( implode( ', ', array_map( static fn( $k ) => $all[ $k ] ?? $k, $s ) ) ?: '—' );
				break;
			case 'ak_status':
				$st = (string) get_post_meta( $post_id, '_ak_status', true ) ?: 'new';
				echo '<strong>' . esc_html( AK_BRIEF_STATUSES[ $st ] ?? $st ) . '</strong>';
				break;
		}
	},
	10,
	2
);

/* Count of new briefs next to the menu item. */
add_action(
	'admin_menu',
	static function () {
		global $menu;
		$new = get_posts(
			array(
				'post_type'      => 'ak_brief',
				'post_status'    => 'private',
				'meta_key'       => '_ak_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => 'new', // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 50,
				'no_found_rows'  => true,
			)
		);
		if ( ! $new || ! is_array( $menu ) ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=ak_brief' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . count( $new ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);

add_action(
	'add_meta_boxes_ak_brief',
	static function () {
		remove_meta_box( 'submitdiv', 'ak_brief', 'side' );
		add_meta_box( 'ak-brief-details', __( 'Brief', 'ak-brand-core' ), 'ak_brand_render_brief_box', 'ak_brief', 'normal', 'high' );
		add_meta_box( 'ak-brief-status', __( 'Status', 'ak-brand-core' ), 'ak_brand_render_brief_status', 'ak_brief', 'side', 'high' );
	}
);

function ak_brand_render_brief_box( WP_Post $post ): void {
	$all     = ak_brand_brief_services();
	$rows    = array(
		__( 'Name', 'ak-brand-core' )      => get_post_meta( $post->ID, '_ak_name', true ),
		__( 'Email', 'ak-brand-core' )     => get_post_meta( $post->ID, '_ak_email', true ),
		__( 'Brand', 'ak-brand-core' )     => get_post_meta( $post->ID, '_ak_brand', true ),
		__( 'Link', 'ak-brand-core' )      => get_post_meta( $post->ID, '_ak_link', true ),
		__( 'Phone', 'ak-brand-core' )     => get_post_meta( $post->ID, '_ak_phone', true ),
		__( 'Needs', 'ak-brand-core' )     => implode( ', ', array_map( static fn( $k ) => $all[ $k ] ?? $k, array_filter( explode( ',', (string) get_post_meta( $post->ID, '_ak_services', true ) ) ) ) ),
		__( 'Key date', 'ak-brand-core' )  => get_post_meta( $post->ID, '_ak_timeline', true ),
		__( 'Sent from', 'ak-brand-core' ) => get_post_meta( $post->ID, '_ak_source', true ),
		__( 'Consent', 'ak-brand-core' )   => get_post_meta( $post->ID, '_ak_consent', true ),
	);
	echo '<table class="widefat striped"><tbody>';
	foreach ( $rows as $label => $value ) {
		if ( '' === (string) $value ) {
			continue;
		}
		echo '<tr><th style="width:9em">' . esc_html( $label ) . '</th><td>';
		if ( is_email( (string) $value ) ) {
			echo '<a href="mailto:' . esc_attr( $value ) . '?subject=' . rawurlencode( 'Re: your brief to ' . ak_brand_studio( 'name' ) ) . '">' . esc_html( $value ) . '</a>';
		} else {
			echo esc_html( (string) $value );
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<h3>' . esc_html__( 'Message', 'ak-brand-core' ) . '</h3><div style="white-space:pre-wrap;font-size:14px;line-height:1.6">' . esc_html( $post->post_content ) . '</div>';
}

function ak_brand_render_brief_status( WP_Post $post ): void {
	wp_nonce_field( 'ak_brief_status', 'ak_brief_nonce' );
	$current = (string) get_post_meta( $post->ID, '_ak_status', true ) ?: 'new';
	echo '<select name="ak_status" class="widefat">';
	foreach ( AK_BRIEF_STATUSES as $value => $label ) {
		echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select><p class="description">' . esc_html__( 'Briefs not marked “Won” are deleted automatically after the retention period set in Settings → AK Studio.', 'ak-brand-core' ) . '</p>';
	echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save status', 'ak-brand-core' ) . '</button> ';
	echo '<a class="submitdelete deletion" href="' . esc_url( get_delete_post_link( $post->ID, '', true ) ) . '">' . esc_html__( 'Delete permanently', 'ak-brand-core' ) . '</a></p>';
	echo '<input type="hidden" name="post_status" value="private">';
}

add_action(
	'save_post_ak_brief',
	static function ( $post_id ) {
		if ( ! isset( $_POST['ak_brief_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ak_brief_nonce'] ) ), 'ak_brief_status' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$status = isset( $_POST['ak_status'] ) ? sanitize_key( wp_unslash( $_POST['ak_status'] ) ) : 'new';
		update_post_meta( $post_id, '_ak_status', array_key_exists( $status, AK_BRIEF_STATUSES ) ? $status : 'new' );
	}
);

add_filter(
	'display_post_states',
	static fn( $states, $post ) => 'ak_brief' === $post->post_type ? array() : $states,
	10,
	2
);

/* Keep briefs private whatever the edit screen sends. */
add_filter(
	'wp_insert_post_data',
	static function ( $data ) {
		if ( 'ak_brief' === $data['post_type'] && ! in_array( $data['post_status'], array( 'private', 'trash', 'auto-draft' ), true ) ) {
			$data['post_status'] = 'private';
		}
		return $data;
	}
);

/* A visible warning when the mail server is not delivering notifications. */
add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$failed = get_posts(
			array(
				'post_type'      => 'ak_brief',
				'post_status'    => 'private',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- once somebody has answered the brief, the warning goes.
					array( 'key' => '_ak_mailed', 'value' => '0' ),
					array( 'key' => '_ak_status', 'value' => 'new' ),
				),
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'date_query'     => array( array( 'after' => '14 days ago' ) ),
			)
		);
		if ( $failed ) {
			echo '<div class="notice notice-warning"><p>' . wp_kses_post( sprintf( /* translators: %s: briefs admin URL */ __( 'A recent brief was saved but its email notification could not be sent. Read it under <a href="%s">Briefs</a>, and set up an SMTP plugin so notifications reach your inbox.', 'ak-brand-core' ), esc_url( admin_url( 'edit.php?post_type=ak_brief' ) ) ) ) . '</p></div>';
		}
	}
);

/* ── Retention and personal data ───────────────────────────────────── */

add_action( 'ak_brand_daily', 'ak_brand_prune_briefs' );

function ak_brand_prune_briefs(): void {
	$months = max( 1, (int) ak_brand_studio( 'brief_retain' ) );
	$old    = get_posts(
		array(
			'post_type'      => 'ak_brief',
			'post_status'    => array( 'private', 'trash' ),
			'fields'         => 'ids',
			'posts_per_page' => 200,
			'date_query'     => array( array( 'before' => $months . ' months ago' ) ),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array( 'key' => '_ak_status', 'value' => 'won', 'compare' => '!=' ),
				array( 'key' => '_ak_status', 'compare' => 'NOT EXISTS' ),
			),
		)
	);
	foreach ( $old as $id ) {
		wp_delete_post( $id, true );
	}
}

/**
 * @param string $email Address to look up.
 * @return int[]
 */
function ak_brand_briefs_by_email( string $email ): array {
	return get_posts(
		array(
			'post_type'      => 'ak_brief',
			'post_status'    => array( 'private', 'trash' ),
			'fields'         => 'ids',
			'posts_per_page' => 100,
			'meta_key'       => '_ak_email', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

add_filter(
	'wp_privacy_personal_data_exporters',
	static function ( $exporters ) {
		$exporters['ak-brief'] = array(
			'exporter_friendly_name' => __( 'Project briefs', 'ak-brand-core' ),
			'callback'               => static function ( $email ) {
				$items = array();
				foreach ( ak_brand_briefs_by_email( $email ) as $id ) {
					$data = array( array( 'name' => __( 'Message', 'ak-brand-core' ), 'value' => get_post_field( 'post_content', $id ) ) );
					foreach ( array( '_ak_name' => 'Name', '_ak_email' => 'Email', '_ak_brand' => 'Brand', '_ak_link' => 'Link', '_ak_phone' => 'Phone', '_ak_timeline' => 'Key date', '_ak_services' => 'Needs' ) as $k => $label ) {
						$data[] = array( 'name' => $label, 'value' => (string) get_post_meta( $id, $k, true ) );
					}
					$items[] = array( 'group_id' => 'ak-briefs', 'group_label' => __( 'Project briefs', 'ak-brand-core' ), 'item_id' => 'brief-' . $id, 'data' => $data );
				}
				return array( 'data' => $items, 'done' => true );
			},
		);
		return $exporters;
	}
);

add_filter(
	'wp_privacy_personal_data_erasers',
	static function ( $erasers ) {
		$erasers['ak-brief'] = array(
			'eraser_friendly_name' => __( 'Project briefs', 'ak-brand-core' ),
			'callback'             => static function ( $email ) {
				$ids = ak_brand_briefs_by_email( $email );
				foreach ( $ids as $id ) {
					wp_delete_post( $id, true );
				}
				return array( 'items_removed' => count( $ids ) > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $erasers;
	}
);
