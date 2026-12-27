<?php
/**
 * Every letter the site sends, in one design: the logo and the heading on
 * near-black, the text on a sheet a shade lighter, the orange button. Dark in
 * every mail program, as the site is. The studio's own
 * letters are put together from parts; the plain ones of WordPress and of other
 * plugins (a new password, a new account…) are dressed on their way out.
 * Each letter also carries a plain-text version of itself.
 *
 * Mail programs know little of today's CSS, so this is tables and inline styles.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

const AK_BRAND_LETTER_SANS    = "Archivo,'Helvetica Neue',Helvetica,Arial,sans-serif";
const AK_BRAND_LETTER_DISPLAY = "Archivo,'Avenir Next Condensed','Arial Narrow','Roboto Condensed',sans-serif-condensed,Arial,sans-serif";
const AK_BRAND_LETTER_SERIF   = "'Instrument Serif',Georgia,'Times New Roman',serif";

/**
 * Send a letter made of parts.
 *
 * @param string|string[]     $to      Address.
 * @param array<string,mixed> $letter  See ak_brand_letter_html(); 'plain' is its text version, put together from the parts when missing.
 * @param string[]            $headers More headers.
 */
function ak_brand_letter_send( string|array $to, string $subject, array $letter, array $headers = array() ): bool {
	$html = ak_brand_letter_html( $letter );
	ak_brand_letter_plain( $html, (string) ( $letter['plain'] ?? ak_brand_letter_text( $letter ) ) );
	return wp_mail( $to, $subject, $html, array_merge( $headers, array( 'Content-Type: text/html; charset=UTF-8' ) ), array(), ak_brand_letter_embeds() );
}

/** The logo travels inside the letter: it shows at once, and nothing is fetched from the site. */
function ak_brand_letter_embeds(): array {
	return array( 'ak-logo' => AK_BRAND_CORE_DIR . 'assets/letter-logo.png' );
}

/** Remembers the plain version of a letter until it is on its way; with one argument, gives it back. */
function ak_brand_letter_plain( string $html, ?string $text = null ): string {
	static $kept = array();
	$key = md5( $html );
	if ( null !== $text ) {
		$kept = array( $key => $text ); // One letter at a time.
	}
	return $kept[ $key ] ?? '';
}
add_action(
	'phpmailer_init',
	static function ( $mailer ): void {
		$text = ak_brand_letter_plain( (string) $mailer->Body ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		if ( '' !== $text ) {
			$mailer->AltBody = $text; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		}
	}
);

/* Plain letters of WordPress and of other plugins. One that comes with a design of its own keeps it. */
add_filter(
	'wp_mail',
	static function ( $mail ) {
		$headers = $mail['headers'] ?? array();
		$headers = is_array( $headers ) ? $headers : explode( "\n", str_replace( "\r", '', (string) $headers ) );
		$types   = preg_grep( '/^\s*content-type\s*:/i', $headers );
		$text    = $mail['message'] ?? '';
		if (
			! is_string( $text ) || '' === trim( $text )
			|| preg_grep( '#text/html|multipart/#i', $types )
			|| preg_match( '#^\s*<(?:!doctype|html|table|div|body|p)\b#i', $text )
			|| 'text/plain' !== apply_filters( 'wp_mail_content_type', 'text/plain' ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WordPress's own.
			|| ! apply_filters( 'ak_brand_dress_letter', true, $mail )
		) {
			return $mail;
		}
		try {
			$html = ak_brand_letter_html( ak_brand_letter_from_text( (string) ( $mail['subject'] ?? '' ), $text ) );
		} catch ( Throwable ) {
			return $mail; // A plain letter is better than none.
		}
		ak_brand_letter_plain( $html, $text );
		$mail['message'] = $html;
		$mail['headers'] = array_merge( array_filter( array_diff_key( $headers, $types ), static fn( $line ): bool => '' !== trim( (string) $line ) ), array( 'Content-Type: text/html; charset=UTF-8' ) );
		$mail['embeds']  = array_merge( (array) ( $mail['embeds'] ?? array() ), ak_brand_letter_embeds() );
		return $mail;
	},
	999
);

/**
 * A plain letter taken apart: the heading from its subject, "Label: value" lines
 * as a list, an address on a line of its own as a button.
 *
 * @return array<string,mixed>
 */
function ak_brand_letter_from_text( string $subject, string $text ): array {
	$home    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$parts   = array();
	$button  = false;
	$rows    = array();
	$flush   = static function () use ( &$parts, &$rows ): void {
		if ( $rows ) {
			$parts[] = array( 'rows', $rows );
			$rows    = array();
		}
	};
	foreach ( preg_split( '/\n[ \t]*\n\s*/', trim( str_replace( "\r", '', $text ) ) ) ?: array() as $chunk ) {
		$chunk = trim( $chunk );
		if ( '' === $chunk ) {
			continue;
		}
		if ( preg_match( '#^<?(https?://[^\s<>"]+)>?$#i', $chunk, $m ) ) {
			$flush();
			if ( ! $button && strtolower( (string) wp_parse_url( $m[1], PHP_URL_HOST ) ) === strtolower( $home ) ) {
				$parts[] = array( 'button', ak_brand_letter_button_label( $m[1] ), $m[1] );
				$parts[] = array( 'note', 'Or open this address: ' . $m[1] );
				$button  = true;
			} else {
				$parts[] = array( 'text', $m[1] );
			}
			continue;
		}
		$lines = explode( "\n", $chunk );
		$pairs = preg_grep( '#^[\p{Lu}][\p{L}\p{N} ’\'()-]{0,28}: \S#u', $lines );
		if ( count( $pairs ) === count( $lines ) ) {
			foreach ( $lines as $line ) {
				list( $label, $value ) = explode( ': ', $line, 2 );
				$rows[]                = array( $label, trim( $value ) );
			}
			continue;
		}
		$flush();
		$parts[] = array( 'text', $chunk );
	}
	$flush();
	return array(
		'kicker' => (string) wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'title'  => trim( (string) preg_replace( '/^\s*\[[^\]]*\]\s*/', '', $subject ) ),
		'parts'  => $parts,
	);
}

/** What the button of a WordPress letter does, told by its address. */
function ak_brand_letter_button_label( string $url ): string {
	return match ( true ) {
		str_contains( $url, 'action=rp' )            => 'Set the password',
		str_contains( $url, 'action=confirmaction' ) => 'Confirm the request',
		str_contains( $url, 'adminhash=' ), str_contains( $url, 'newuseremail=' ) => 'Confirm the address',
		str_contains( $url, 'page=ak-security' )     => 'Open the security screen',
		str_contains( $url, 'wp-login.php' )         => 'Sign in',
		str_contains( $url, '/wp-admin' )            => 'Open the dashboard',
		default                                      => 'Open the page',
	};
}

/**
 * The text version of a letter made of parts.
 *
 * @param array<string,mixed> $letter Letter.
 */
function ak_brand_letter_text( array $letter ): string {
	$out = array( str_replace( '*', '', (string) ( $letter['title'] ?? '' ) ) );
	foreach ( $letter['parts'] ?? array() as $part ) {
		$out[] = match ( $part[0] ) {
			'rows'   => implode( "\n", array_map( static fn( array $row ): string => $row[0] . ': ' . $row[1], $part[1] ) ),
			'button' => $part[1] . ":\n" . $part[2],
			'html'   => trim( wp_specialchars_decode( wp_strip_all_tags( str_replace( '<br>', "\n", $part[1] ) ), ENT_QUOTES ) ),
			default  => (string) $part[1],
		};
	}
	$out[] = ak_brand_studio( 'name' ) . "\n" . implode( ' · ', array_filter( array( ak_brand_studio( 'city' ), ak_brand_studio( 'email' ) ) ) );
	return implode( "\n\n", array_filter( $out ) ) . "\n";
}

/** Plain text as HTML: line breaks stay, web addresses become links. */
function ak_brand_letter_words( string $text, bool $links = true ): string {
	$out = '';
	foreach ( preg_split( '#(https?://[^\s<>"]*[^\s<>"\'.,;:!?)])#i', $text, -1, PREG_SPLIT_DELIM_CAPTURE ) ?: array() as $i => $piece ) {
		$safe = htmlspecialchars( $piece, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
		$out .= $i % 2 && $links ? '<a href="' . esc_url( $piece, array( 'http', 'https' ) ) . '" style="color:#f1ece2;text-decoration:underline;word-break:break-all">' . $safe . '</a>' : $safe;
	}
	return str_replace( "\n", '<br>', $out );
}

/**
 * The letter itself.
 *
 * @param array<string,mixed> $letter {
 *     @type string $kicker The small line above the heading.
 *     @type string $title  Heading; words between *asterisks* are set in the orange italic.
 *     @type array  $parts  In order: [ 'lead'|'text'|'note', words ], [ 'html', safe HTML ], [ 'quote', words as they were typed ],
 *                          [ 'rows', [ [ label, value, link? ], … ] ], [ 'button', label, address ].
 *     @type string $why    Small print at the very end.
 * }
 * @param string $logo Where the logo comes from; the preview in the dashboard has its own.
 */
function ak_brand_letter_html( array $letter, string $logo = 'cid:ak-logo' ): string {
	$esc     = static fn( string $text ): string => htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	$sans    = 'font-family:' . AK_BRAND_LETTER_SANS;
	$title   = trim( (string) ( $letter['title'] ?? '' ) );
	$long    = mb_strlen( $title ) > 46;
	$heading = (string) preg_replace( '#\*([^*]+)\*#', '<em style="font-family:' . AK_BRAND_LETTER_SERIF . ';font-weight:400;font-style:italic;font-stretch:100%;text-transform:none;letter-spacing:-0.01em;color:#f37021">$1</em>', $esc( $title ) );
	$studio  = ak_brand_studio( 'name' );
	$email   = ak_brand_studio( 'email' );
	$site    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$insta   = ak_brand_studio( 'instagram' );
	$link    = static fn( string $url, string $label ): string => '<a href="' . esc_url( $url, array( 'http', 'https', 'mailto' ) ) . '" style="color:#b0a99d;text-decoration:underline">' . $esc( $label ) . '</a>';
	$body    = '';
	$preview = '';
	foreach ( $letter['parts'] ?? array() as $part ) {
		$words = is_string( $part[1] ) ? $part[1] : '';
		if ( '' === $preview && in_array( $part[0], array( 'text', 'html' ), true ) ) {
			$preview = wp_html_excerpt( str_replace( "\n", ' ', wp_specialchars_decode( str_replace( '<br>', ' ', $words ), ENT_QUOTES ) ), 110, '…' );
		}
		$body .= match ( $part[0] ) {
			'lead'   => '<p style="margin:0 0 18px;' . $sans . ';font-size:20px;line-height:1.4;font-weight:600;color:#f1ece2">' . $esc( $words ) . '</p>',
			'text'   => '<p style="margin:0 0 18px;' . $sans . ';font-size:16px;line-height:1.6;color:#ddd6ca">' . ak_brand_letter_words( $words ) . '</p>',
			'html'   => '<p style="margin:0 0 18px;' . $sans . ';font-size:16px;line-height:1.6;color:#ddd6ca">' . $words . '</p>',
			'note'   => '<p style="margin:0 0 18px;' . $sans . ';font-size:14px;line-height:1.5;color:#b0a99d;word-break:break-word">' . ak_brand_letter_words( $words ) . '</p>',
			'quote'  => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px"><tr><td style="padding:2px 0 2px 18px;border-left:2px solid #f37021;' . $sans . ';font-size:16px;line-height:1.6;color:#ddd6ca;word-break:break-word">' . ak_brand_letter_words( $words, false ) . '</td></tr></table>',
			'rows'   => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 26px;border-top:1px solid #34302b">' . implode( '', array_map( static fn( array $row ): string => '<tr><td class="l" valign="top" width="120" style="padding:12px 16px 12px 0;border-bottom:1px solid #34302b;' . $sans . ';font-size:14px;line-height:1.5;color:#b0a99d">' . $esc( $row[0] ) . '</td><td valign="top" style="padding:12px 0;border-bottom:1px solid #34302b;' . $sans . ';font-size:16px;line-height:1.4;color:#f1ece2;word-break:break-word">' . ( empty( $row[2] ) ? str_replace( "\n", '<br>', $esc( $row[1] ) ) : '<a href="' . esc_url( $row[2], array( 'http', 'https', 'mailto', 'tel' ) ) . '" style="color:#f1ece2;text-decoration:underline">' . $esc( $row[1] ) . '</a>' ) . '</td></tr>', $part[1] ) ) . '</table>',
			'button' => '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px"><tr><td bgcolor="#f37021" style="border-radius:999px;background:#f37021"><a href="' . esc_url( $part[2], array( 'http', 'https' ) ) . '" style="display:inline-block;padding:15px 28px;' . $sans . ';font-size:16px;line-height:1.2;font-weight:600;color:#0d0c0b;text-decoration:none">' . $esc( $words ) . '</a></td></tr></table>',
			default  => '',
		};
	}
	$foot = implode( ' &nbsp;·&nbsp; ', array_filter( array( $esc( ak_brand_studio( 'city' ) ), $email ? $link( 'mailto:' . $email, $email ) : '', $site ? $link( home_url( '/' ), (string) preg_replace( '/^www\./', '', $site ) ) : '', $insta ? $link( $insta, 'Instagram' ) : '' ) ) );
	$why  = (string) ( $letter['why'] ?? '' );
	$font = esc_url( get_theme_file_uri( 'assets/fonts/' ) );

	ob_start();
	?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="dark">
<meta name="supported-color-schemes" content="dark">
<meta name="format-detection" content="telephone=no, date=no, address=no">
<title><?php echo $esc( str_replace( '*', '', $title ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></title>
<!--[if !mso]><!-->
<style>
@font-face{font-family:Archivo;src:url(<?php echo $font; // phpcs:ignore WordPress.Security.EscapeOutput ?>archivo-latin-wdth-normal.woff2) format("woff2");font-weight:400 900;font-stretch:62% 100%}
@font-face{font-family:"Instrument Serif";src:url(<?php echo $font; // phpcs:ignore WordPress.Security.EscapeOutput ?>instrument-serif-latin-400-italic.woff2) format("woff2");font-style:italic}
</style>
<!--<![endif]-->
<style>
:root{color-scheme:dark;supported-color-schemes:dark}
body{margin:0;padding:0;-webkit-text-size-adjust:100%}
</style>
<style>
@media (min-width:601px){.h1{font-size:48px!important}}
@media (max-width:600px){.pd{padding-left:22px!important;padding-right:22px!important}.ot{padding:0!important}.h1{font-size:36px!important}.h2{font-size:25px!important}.l{width:88px!important}}
</style>
</head>
<body style="margin:0;padding:0;background:#0d0c0b">
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all"><?php echo $esc( $preview ) . str_repeat( '&nbsp;&zwnj;', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#0d0c0b" style="background:#0d0c0b"><tr><td class="ot" align="center" style="padding:32px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px">
<tr><td class="pd" bgcolor="#0d0c0b" style="padding:30px 40px 34px;background:#0d0c0b">
<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="text-decoration:none"><img src="<?php echo $esc( $logo ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" width="128" height="68" alt="<?php echo $esc( $studio ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" style="display:block;border:0;width:128px;height:68px;<?php echo esc_attr( $sans ); ?>;font-size:16px;font-weight:700;color:#f1ece2"></a>
<?php if ( ! empty( $letter['kicker'] ) ) : ?>
<p style="margin:44px 0 0;<?php echo esc_attr( $sans ); ?>;font-size:14px;line-height:1.4;font-weight:500;color:#ddd6ca"><span style="color:#f37021">—</span>&nbsp; <?php echo $esc( $letter['kicker'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
<?php endif; ?>
<h1 class="<?php echo $long ? 'h2' : 'h1'; ?>" style="margin:12px 0 0;font-family:<?php echo esc_attr( AK_BRAND_LETTER_DISPLAY ); ?>;font-stretch:70%;font-weight:800;color:#f1ece2;word-break:break-word;<?php echo $long ? 'font-size:28px;line-height:1.15;letter-spacing:-0.005em' : 'font-size:40px;line-height:1.02;letter-spacing:-0.01em;word-spacing:0.05em;text-transform:uppercase'; ?>"><?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></h1>
</td></tr>
<tr><td class="pd" bgcolor="#161412" style="padding:34px 40px 18px;background:#161412">
<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- every part is escaped where it is made. ?>
</td></tr>
<tr><td class="pd" bgcolor="#161412" style="padding:22px 40px 30px;background:#161412;border-top:1px solid #34302b">
<p style="margin:0 0 4px;<?php echo esc_attr( $sans ); ?>;font-size:14px;line-height:1.6;font-weight:600;color:#f1ece2"><?php echo $esc( $studio ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
<p style="margin:0;<?php echo esc_attr( $sans ); ?>;font-size:14px;line-height:1.7;color:#b0a99d"><?php echo $foot; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
<?php if ( '' !== $why ) : ?>
<p style="margin:14px 0 0;<?php echo esc_attr( $sans ); ?>;font-size:13px;line-height:1.5;color:#b0a99d"><?php echo $esc( $why ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
<?php endif; ?>
</td></tr>
</table>
</td></tr></table>
</body>
</html>
	<?php
	return trim( (string) ob_get_clean() );
}

/* The look of the letters, for Settings → AK Studio → Project briefs. Nothing is sent. */
add_action(
	'admin_post_ak_letter',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'ak-brand-core' ), 403 );
		}
		check_admin_referer( 'ak_letter' );
		$message = 'We are opening a small jewellery studio in Marylebone in the spring and need a name, an identity and a website.';
		$rows    = array( array( 'Brand', 'Example Studio' ), array( 'Needs', 'Brand strategy, Websites & digital' ), array( 'Key date', 'March' ) );
		$vars    = array(
			'{name}'    => 'Anna Example',
			'{brand}'   => $rows[0][1],
			'{needs}'   => $rows[1][1],
			'{date}'    => $rows[2][1],
			'{message}' => $message,
			'{summary}' => $message,
			'{studio}'  => ak_brand_studio( 'name' ),
			'{email}'   => ak_brand_studio( 'email' ),
		);
		$letter  = 'brief' === sanitize_key( wp_unslash( $_GET['which'] ?? '' ) )
			? array(
				'kicker' => __( 'New brief', 'ak-brand-core' ),
				'title'  => 'Anna Example — Example Studio',
				'parts'  => array(
					array( 'quote', $message ),
					array( 'rows', array( array( 'Name', 'Anna Example' ), array( 'Email', 'anna@example.com', 'mailto:anna@example.com' ), ...$rows ) ),
					array( 'button', __( 'Open the brief', 'ak-brand-core' ), admin_url( 'edit.php?post_type=ak_brief' ) ),
					array( 'note', __( 'Reply to this letter and your answer goes straight to the client.', 'ak-brand-core' ) ),
				),
			)
			: ak_brand_brief_reply_letter( $vars, $rows );
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo ak_brand_letter_html( $letter, plugins_url( 'assets/letter-logo.png', AK_BRAND_CORE_FILE ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped where it is made.
		exit;
	}
);
