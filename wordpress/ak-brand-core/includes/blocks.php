<?php
/**
 * Editor blocks. Every page is built from blocks in the page editor: the
 * texts, videos, images and links live in the page, not in the theme.
 * These blocks are rendered on the server so the design stays consistent
 * while the content stays editable.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/* ── Helpers ───────────────────────────────────────────────────────── */

/**
 * Inline HTML allowed in block texts written with the editor's RichText.
 */
function ak_bk_inline( string $html ): string {
	$html = preg_replace( '/\*(.+?)\*/u', '<em>$1</em>', $html ); // *word* → italic accent.
	return wp_kses(
		(string) $html,
		array(
			'em'     => array(),
			'strong' => array(),
			'br'     => array(),
			'span'   => array( 'class' => true ),
			'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
		)
	);
}

function ak_bk_arrow( string $class = 'btn__arrow' ): string {
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
}

/**
 * A link button, or nothing when label or URL is empty.
 */
function ak_bk_button( string $label, string $url, string $variant = 'accent', bool $arrow = true ): string {
	if ( '' === trim( wp_strip_all_tags( $label ) ) || '' === trim( $url ) ) {
		return '';
	}
	$external = str_starts_with( $url, 'http' ) && ! str_contains( $url, (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return '<a class="btn btn--' . esc_attr( $variant ) . '" href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . ' data-magnetic>' . ak_bk_inline( $label ) . ( $arrow ? ak_bk_arrow() : '' ) . '</a>';
}

/**
 * Attributes of the first block of a type inside a post's content (cached).
 *
 * @return array<string,mixed>
 */
function ak_bk_first_block_attrs( int $post_id, string $name ): array {
	static $cache = array();
	$key = $post_id . '|' . $name;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	// These blocks hold no other blocks, so their one line can be read without taking the whole page apart.
	$found = array();
	$post  = get_post( $post_id );
	if ( $post && post_password_required( $post ) ) {
		return $found; // Kept behind a password: its cards and headings are too, until the visitor has typed it.
	}
	if ( preg_match( '#<!-- wp:' . preg_quote( $name, '#' ) . ' (\{.*?\}) /-->#s', (string) get_post_field( 'post_content', $post_id ), $m ) ) {
		$found = (array) json_decode( $m[1], true );
	}
	$cache[ $key ] = $found;
	return $found;
}

/**
 * An image tag for an attachment id, or a plain <img> for a URL.
 *
 * @param array<string,string> $attrs Extra attributes.
 */
function ak_bk_image( int $id, string $url, string $sizes = '100vw', array $attrs = array(), string $size = 'large' ): string {
	$attrs = array_merge( array( 'sizes' => $sizes, 'loading' => 'lazy', 'decoding' => 'async' ), $attrs );
	if ( $id && wp_attachment_is_image( $id ) ) {
		return wp_get_attachment_image( $id, $size, false, $attrs );
	}
	if ( '' !== $url ) {
		$out = '<img src="' . esc_url( $url ) . '"';
		foreach ( $attrs as $k => $v ) {
			if ( 'sizes' !== $k ) {
				$out .= ' ' . esc_attr( $k ) . '="' . esc_attr( (string) $v ) . '"';
			}
		}
		return $out . '>';
	}
	return '';
}

/* ── Cards shared by blocks and templates ──────────────────────────── */

/**
 * Card data for a project.
 *
 * @return array<string,mixed>
 */
function ak_brand_card_data( WP_Post $post ): array {
	$types  = get_the_terms( $post, 'ak_project_type' );
	$types  = is_array( $types ) ? $types : array();
	$date   = (string) get_post_meta( $post->ID, 'ak_date', true );
	$ts     = $date ? strtotime( $date . ' 23:59:59 ' . wp_timezone_string() ) : 0;
	$status = (string) get_post_meta( $post->ID, 'ak_status', true );
	$tag    = $status ?: ( $ts && $ts >= time() ? ak_brand_word( 'upcoming' ) : (string) get_post_meta( $post->ID, 'ak_year', true ) );
	return array(
		'title' => (string) get_post_meta( $post->ID, 'ak_short_title', true ) ?: get_the_title( $post ),
		'kind'  => (string) get_post_meta( $post->ID, 'ak_kind', true ) ?: ( $types ? $types[0]->name : '' ),
		'place' => (string) get_post_meta( $post->ID, 'ak_location', true ),
		'tag'   => $tag,
		'types' => implode( ' ', wp_list_pluck( $types, 'slug' ) ),
		'text'  => get_the_excerpt( $post ),
		'image' => (int) get_post_thumbnail_id( $post ),
	);
}

function ak_brand_card( WP_Post $post, string $class = '', string $sizes = '(max-width: 900px) 92vw, 46vw', bool $hidden = false, string $tag = 'h3' ): string {
	$c    = ak_brand_card_data( $post );
	$place = '' !== $c['place'] && preg_match( '/(^|\W)' . preg_quote( $c['place'], '/' ) . '$/iu', $c['kind'] ) ? '' : $c['place']; // “Runway platform · London” already says where.
	$meta  = implode( ' · ', array_filter( array( $c['kind'], $place ) ) );
	ob_start();
	?>
	<article class="card <?php echo esc_attr( $class ); ?>" data-types="<?php echo esc_attr( $c['types'] ); ?>"<?php echo $hidden ? ' hidden' : ''; ?>>
		<a class="card__link" href="<?php echo esc_url( get_permalink( $post ) ); ?>">
			<?php $screens = ak_bk_first_block_attrs( $post->ID, 'ak/screens' ); ?>
			<?php $stage = $screens ? ak_bk_screens_stage( $screens, $sizes ) : ''; ?>
			<div class="card__media<?php echo $stage ? ' card__media--screens' : ''; ?>" data-reveal<?php echo $stage && preg_match( '/^#[0-9a-f]{3,8}$/i', (string) ( $screens['accent'] ?? '' ) ) ? ' style="--glow:' . esc_attr( $screens['accent'] ) . '"' : ''; ?>>
				<?php echo $stage ?: ak_bk_image( $c['image'], '', $sizes, array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $c['tag'] ) : ?><span class="card__tag"><?php echo esc_html( $c['tag'] ); ?></span><?php endif; ?>
			</div>
			<div class="card__body">
				<?php if ( $meta ) : ?><p class="card__meta"><?php echo esc_html( $meta ); ?></p><?php endif; ?>
				<<?php echo tag_escape( $tag ); ?> class="card__title"><?php echo esc_html( $c['title'] ); ?></<?php echo tag_escape( $tag ); ?>>
				<p class="card__text"><?php echo esc_html( $c['text'] ); ?></p>
			</div>
		</a>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * An entry of the journal. The lead one opens the Journal page: a large card
 * whose photograph is asked for at once, as it stands on the first screen.
 */
function ak_brand_post_card( WP_Post $post, string $tag = 'h3', bool $lead = false ): string {
	$cats  = get_the_category( $post->ID );
	$image = $lead
		? ak_bk_image( (int) get_post_thumbnail_id( $post ), '', '(max-width: 1200px) 92vw, 42vw', array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high' ) )
		: ak_bk_image( (int) get_post_thumbnail_id( $post ), '', '(max-width: 900px) 92vw, 30vw', array( 'alt' => '' ), 'medium_large' );
	ob_start();
	?>
	<article class="post-card<?php echo $lead ? ' post-card--lead' : ''; ?>">
		<a class="post-card__link" href="<?php echo esc_url( get_permalink( $post ) ); ?>">
			<div class="post-card__media"<?php echo $lead ? '' : ' data-reveal'; ?>>
				<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<p class="post-card__meta"><time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_date( 'j M Y', $post ) ); ?></time><?php echo $cats ? ' · ' . esc_html( $cats[0]->name ) : ''; ?></p>
			<<?php echo tag_escape( $tag ); ?> class="post-card__title"><?php echo esc_html( get_the_title( $post ) ); ?></<?php echo tag_escape( $tag ); ?>>
			<p class="post-card__text"><?php echo esc_html( get_the_excerpt( $post ) ); ?></p>
		</a>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * The still under a reel film while it loads: a responsive photo from the
 * media library, so a phone gets a phone-sized file.
 *
 * @param array<string,mixed> $clip A film of the hero reel.
 * @param bool                $url  Only the address, for the films that play later.
 */
function ak_bk_poster( array $clip, bool $url = false ): string {
	$id   = (int) ( $clip['posterId'] ?? 0 );
	$full = (string) ( $clip['poster'] ?? '' );
	if ( $url ) {
		return ( $id ? (string) wp_get_attachment_image_url( $id, 'large' ) : '' ) ?: $full;
	}
	$focus = (string) ( $clip['focus'] ?? '' );
	$attrs = array( 'class' => 'hero__poster', 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high' );
	if ( preg_match( '/^[\d.]+% [\d.]+%$/', $focus ) ) {
		$attrs['style'] = 'object-position:' . $focus;
	}
	return $id || $full ? ak_bk_image( $id, $full, '(max-aspect-ratio: 16/9) 178vh, 100vw', $attrs, 'full' ) : ''; // It covers the screen: on a tall one it is as wide as the height asks for.
}

/**
 * A silent film with its still underneath. The still is an ordinary photo: a
 * phone gets a phone-sized file, and further down a page it waits its turn.
 *
 * @param string $film   Address of the film.
 * @param int    $id     Still, from the media library.
 * @param string $still  Its address, when the id is unknown.
 * @param string $sizes  How wide it is shown.
 * @param string $focus  object-position, or ''.
 * @param bool   $first  Whether it is on the first screen.
 */
function ak_bk_film( string $film, int $id, string $still, string $sizes, string $focus = '', bool $first = false ): string {
	$style = $focus ? array( 'style' => 'object-position:' . $focus ) : array();
	$id    = $id ?: ak_bk_photo_id( $still );
	return ( $id || $still ? ak_bk_image( $id, $still, $sizes, $style + array( 'alt' => '' ) + ( $first ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array() ), 'full' ) : '' )
		. '<video muted loop playsinline preload="none" data-autoplay data-src="' . esc_url( $film ) . '"' . ( $focus ? ' style="object-position:' . esc_attr( $focus ) . '"' : '' ) . '></video>';
}

/** The media library's id for a photo address, looked up once and remembered. */
function ak_bk_photo_id( string $url ): int {
	if ( '' === $url ) {
		return 0;
	}
	$known = (array) get_option( 'akbrand_photo_ids', array() );
	if ( ! isset( $known[ $url ] ) ) {
		$known[ $url ] = attachment_url_to_postid( (string) preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $url ) ) ?: attachment_url_to_postid( $url );
		update_option( 'akbrand_photo_ids', array_slice( $known, -200, null, true ), true );
	}
	return (int) $known[ $url ];
}
foreach ( array( 'add_attachment', 'delete_attachment' ) as $ak_action ) {
	add_action(
		$ak_action,
		static function (): void {
			delete_option( 'akbrand_photo_ids' );
		}
	);
}
unset( $ak_action );

/* ── Render callbacks ──────────────────────────────────────────────── */

/**
 * Page header: eyebrow, display heading, lead, an optional question and an
 * optional photograph or silent film behind it.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_page_header( array $a ): string {
	$size  = in_array( $a['size'] ?? '', array( 'large', 'compact', 'article', 'cover' ), true ) ? $a['size'] : 'large';
	$video = 'video' === ( $a['mediaType'] ?? '' ) && ! empty( $a['mediaUrl'] );
	$image = ! $video && ( ! empty( $a['mediaId'] ) || ! empty( $a['mediaUrl'] ) );
	$media = '';
	$focus = ak_brand_focus_from_point( $a['focus'] ?? null ) ?: ak_brand_focus( (int) ( $a['mediaId'] ?? 0 ) );
	if ( $video ) {
		$media = ak_bk_film( (string) $a['mediaUrl'], 0, (string) ( $a['posterUrl'] ?? '' ), '(max-aspect-ratio: 16/9) 178vh, 100vw', $focus, true );
	} elseif ( $image ) {
		$img_attrs = array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '' );
		if ( $focus ) {
			$img_attrs['style'] = 'object-position:' . $focus;
		}
		$media = ak_bk_image( (int) ( $a['mediaId'] ?? 0 ), (string) ( $a['mediaUrl'] ?? '' ), '100vw', $img_attrs, 'full' );
	}
	$heading = (string) ( $a['heading'] ?? '' );
	if ( '' === trim( wp_strip_all_tags( $heading ) ) && is_singular() ) {
		$heading = esc_html( get_the_title() );
	}
	$heading = ak_bk_inline( $heading );
	if ( is_search() && str_contains( $heading, '{search}' ) ) {
		$heading = str_replace( '{search}', esc_html( get_search_query( false ) ), $heading ); // The “Search results” pattern.
	}
	ob_start();
	?>
	<header class="page-head page-head--<?php echo esc_attr( $size ); ?><?php echo $media ? ' page-head--media' : ''; ?> ak-full">
		<?php if ( $media ) : ?>
			<div class="page-head__media" aria-hidden="true" data-parallax="12"><?php echo $media; // phpcs:ignore WordPress.Security.EscapeOutput ?><div class="page-head__scrim"></div></div>
		<?php endif; ?>
		<div class="wrap page-head__inner">
			<?php if ( ! empty( $a['eyebrow'] ) ) : ?>
				<p class="eyebrow" data-rise><?php echo ak_bk_inline( (string) $a['eyebrow'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<?php endif; ?>
			<h1 class="display page-head__title" data-split><?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
			<?php if ( ! empty( $a['lede'] ) || ! empty( $a['question'] ) ) : ?>
				<div class="page-head__foot" data-rise>
					<?php if ( ! empty( $a['lede'] ) ) : ?><p class="lede"><?php echo ak_bk_inline( (string) $a['lede'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
					<?php if ( ! empty( $a['question'] ) ) : ?>
						<p class="page-head__q"><?php if ( ! empty( $a['questionLabel'] ) ) : ?><span><?php echo esc_html( wp_strip_all_tags( (string) $a['questionLabel'] ) ); ?></span><?php endif; ?><?php echo ak_bk_inline( (string) $a['question'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>
	<?php
	return (string) ob_get_clean();
}

/**
 * Hero: the reel and the kinetic headline.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_hero( array $a ): string {
	$clips = array_values( array_filter( (array) ( $a['clips'] ?? array() ), static fn( $c ) => ! empty( $c['video'] ) || ! empty( $c['poster'] ) ) );
	$total = count( $clips );
	$line  = static function ( string $phrase, int $times = 4 ): string {
		$one  = '<span class="kinetic__phrase">' . $phrase . '</span><i class="kinetic__slash">/</i>';
		$half = str_repeat( $one, $times );
		return '<span class="kinetic__track">' . $half . $half . '</span>';
	};
	$rows  = array_filter( array( 1 => $a['row1'] ?? '', 2 => $a['row2'] ?? '', 3 => $a['row3'] ?? '' ), static fn( $r ) => '' !== trim( wp_strip_all_tags( (string) $r ) ) );
	$plain = trim( implode( ' ', array_map( static fn( $r ) => wp_strip_all_tags( (string) $r ), $rows ) ) );
	$stats = array_values( array_filter( (array) ( $a['stats'] ?? array() ), static fn( $s ) => ! empty( $s['value'] ) || ! empty( $s['label'] ) ) );
	ob_start();
	?>
	<section class="hero ak-full" id="top" data-hero>
		<div class="hero__media" aria-hidden="true">
			<?php echo $clips ? ak_bk_poster( $clips[0] ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php foreach ( $clips as $i => $clip ) : ?>
				<?php $film = (string) ( $clip['video'] ?? '' ); ?>
				<video class="hero__clip<?php echo 0 === $i ? ' is-on' : ''; ?>"<?php echo ! empty( $clip['focus'] ) && preg_match( '/^[\d.]+% [\d.]+%$/', (string) $clip['focus'] ) ? ' style="object-position:' . esc_attr( (string) $clip['focus'] ) . '"' : ''; ?> muted loop playsinline preload="<?php echo 0 === $i ? 'auto' : 'none'; ?>"
					<?php if ( $i ) : ?>data-poster="<?php echo esc_url( ak_bk_poster( $clip, true ) ); ?>" <?php endif; ?>data-src="<?php echo esc_url( $film ); ?>" data-src-sm="<?php echo esc_url( (string) ( $clip['videoSm'] ?? '' ) ?: $film ); ?>"
					data-label="<?php echo esc_attr( wp_strip_all_tags( (string) ( $clip['label'] ?? '' ) ) ); ?>" data-kind="<?php echo esc_attr( wp_strip_all_tags( (string) ( $clip['kind'] ?? '' ) ) ); ?>"></video>
			<?php endforeach; ?>
			<div class="hero__scrim"></div>
		</div>
		<svg class="shape shape--gyro" viewBox="0 0 120 120" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width=".8"><ellipse cx="60" cy="60" rx="54" ry="18"/><ellipse cx="60" cy="60" rx="54" ry="18" transform="rotate(60 60 60)"/><ellipse cx="60" cy="60" rx="54" ry="18" transform="rotate(120 60 60)"/><circle cx="60" cy="60" r="3" fill="currentColor"/></g></svg>
		<svg class="shape shape--cube" viewBox="0 0 100 100" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width=".8"><path d="M50 8 88 30v40L50 92 12 70V30Z"/><path d="M50 8v42m0 0 38-20M50 50 12 30m38 20v42"/></g></svg>
		<div class="hero__inner">
			<div class="hero__meta wrap" data-rise>
				<?php if ( ! empty( $a['slate'] ) ) : ?>
					<p class="slate"><span class="rec" aria-hidden="true"></span><?php if ( ! empty( $a['rec'] ) ) : ?><?php echo esc_html( wp_strip_all_tags( (string) $a['rec'] ) ); ?> <span class="slate__sep">/</span> <?php endif; ?><?php echo ak_bk_inline( (string) $a['slate'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
				<?php if ( $total ) : ?>
					<div class="hero__reel" aria-hidden="true">
						<span class="hero__num" data-reel-num>01</span>
						<span class="hero__of">/ <?php echo esc_html( str_pad( (string) $total, 2, '0', STR_PAD_LEFT ) ); ?></span>
						<span class="hero__label" data-reel-label><?php echo esc_html( wp_strip_all_tags( (string) ( $clips[0]['label'] ?? '' ) ) ); ?></span>
						<span class="hero__kind" data-reel-kind><?php echo esc_html( wp_strip_all_tags( (string) ( $clips[0]['kind'] ?? '' ) ) ); ?></span>
						<span class="hero__bar"><span data-reel-bar></span></span>
					</div>
				<?php endif; ?>
			</div>
			<h1 class="kinetic">
				<span class="sr-only"><?php echo esc_html( $plain ); ?></span>
				<?php
				$speeds = array( 1 => array( -1, 0.6 ), 2 => array( 1, 0.42 ), 3 => array( -1, 0.78 ) );
				foreach ( $rows as $n => $row ) :
					?>
					<span class="kinetic__row<?php echo 2 === $n ? '' : ' kinetic__row--outline'; ?>" data-dir="<?php echo esc_attr( (string) $speeds[ $n ][0] ); ?>" data-speed="<?php echo esc_attr( (string) $speeds[ $n ][1] ); ?>" aria-hidden="true"><?php echo $line( ak_bk_inline( (string) $row ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<?php endforeach; ?>
			</h1>
			<div class="hero__intro wrap">
				<div class="hero__lede" data-rise>
					<?php if ( ! empty( $a['pillText'] ) ) : ?>
						<?php if ( ! empty( $a['pillUrl'] ) ) : ?>
							<a class="pill" href="<?php echo esc_url( (string) $a['pillUrl'] ); ?>"><span class="pill__dot" aria-hidden="true"></span><?php echo ak_bk_inline( (string) $a['pillText'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
						<?php else : ?>
							<p class="pill"><span class="pill__dot" aria-hidden="true"></span><?php echo ak_bk_inline( (string) $a['pillText'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( ! empty( $a['lede'] ) ) : ?><p class="hero__text"><?php echo ak_bk_inline( (string) $a['lede'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
					<div class="hero__ctas">
						<?php echo ak_bk_button( (string) ( $a['primaryLabel'] ?? '' ), (string) ( $a['primaryUrl'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php echo ak_bk_button( (string) ( $a['secondaryLabel'] ?? '' ), (string) ( $a['secondaryUrl'] ?? '' ), 'ghost', false ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</div>
				<?php if ( $stats ) : ?>
					<dl class="stats" data-rise>
						<?php foreach ( $stats as $s ) : ?>
							<div class="stat">
								<dt><?php echo esc_html( wp_strip_all_tags( (string) ( $s['label'] ?? '' ) ) ); ?></dt>
								<?php if ( is_numeric( $s['value'] ?? '' ) ) : ?>
									<dd><span data-count="<?php echo esc_attr( (string) $s['value'] ); ?>"><?php echo esc_html( (string) $s['value'] ); ?></span><?php echo esc_html( (string) ( $s['suffix'] ?? '' ) ); ?></dd>
								<?php else : ?>
									<dd><?php echo str_replace( '+', '<em>+</em>', esc_html( (string) ( $s['value'] ?? '' ) . ( $s['suffix'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></dd>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Marquee band.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_marquee( array $a ): string {
	$items = array_values( array_filter( array_map( strval(...), array_filter( (array) ( $a['items'] ?? array() ), is_scalar(...) ) ), static fn( $i ) => '' !== trim( $i ) ) );
	if ( ! $items ) {
		return '';
	}
	$row = '';
	foreach ( $items as $item ) {
		$row .= '<span class="band__item">' . ak_bk_inline( $item ) . '</span><span class="band__dot" aria-hidden="true">✦</span>';
	}
	$variant = 'outline' === ( $a['variant'] ?? '' ) ? ' band--outline' : '';
	$speed   = max( 10, min( 120, (int) ( $a['speed'] ?? 42 ) ) );
	return '<div class="band ak-full' . $variant . '" role="presentation"><div class="band__strip"><div class="band__track" style="animation-duration:' . $speed . 's" aria-hidden="true">' . $row . $row . '</div></div>'
		. '<ul class="sr-only">' . implode( '', array_map( static fn( $i ) => '<li>' . esc_html( wp_strip_all_tags( $i ) ) . '</li>', $items ) ) . '</ul></div>';
}

/**
 * Services: the child pages of the Services page, each with the question and
 * lead from its own page header.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_services( array $a ): string {
	$slug = (string) ( $a['parent'] ?? 'services' );
	if ( 'services' === $slug ) {
		$pages = ak_brand_service_pages();
	} else {
		$parent = get_page_by_path( $slug );
		$pages  = $parent ? (array) get_pages( array( 'parent' => $parent->ID, 'sort_column' => 'menu_order', 'post_status' => 'publish' ) ) : array();
	}
	$current = is_page() ? get_queried_object_id() : 0;
	$blank   = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
	$items   = '';
	$n       = 0;
	foreach ( $pages as $page ) {
		++$n;
		if ( ! empty( $a['excludeCurrent'] ) && $page->ID === $current ) {
			continue;
		}
		$h     = ak_bk_first_block_attrs( $page->ID, 'ak/page-header' );
		$q     = wp_strip_all_tags( (string) ( $h['question'] ?? '' ) );
		$line  = wp_strip_all_tags( (string) ( $h['lede'] ?? '' ) ) ?: get_the_excerpt( $page );
		$img   = ! empty( $h['mediaId'] ) ? wp_get_attachment_image_url( (int) $h['mediaId'], 'medium_large' ) : ( $h['mediaUrl'] ?? '' );
		$name  = ak_brand_short_title( $page );
		$first = '' === $items && $current && $page->post_parent === $current; // On the Services page this photograph is on a phone's first screen.
		$photo = ak_bk_image( (int) ( $h['mediaId'] ?? 0 ), (string) ( $h['mediaUrl'] ?? '' ), '(max-width: 700px) 92vw, (max-width: 1100px) 46vw, 30vw', array( 'alt' => '' ) + ( $first ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array() ), 'medium_large' );
		$wall  = ak_brand_is_wall( (int) ( $h['mediaId'] ?? 0 ) ) ? ' svc__photo--wall' : '';
		$skip  = $first ? '<source media="(min-width: 901px) and (hover: hover)" srcset="' . $blank . '">' : ''; // A computer does not fetch what it does not show.
		$items .= '<li class="svc__item"' . ( $first ? '' : ' data-rise' ) . '><a class="svc__link" href="' . esc_url( get_permalink( $page ) ) . '" data-svc-img="' . esc_url( (string) $img ) . '">'
			. ( $photo ? '<picture class="svc__photo' . $wall . '" hidden>' . $skip . $photo . '</picture>' : '' ) // The theme shows it where there is no pointer to follow.
			. '<span class="svc__num">' . esc_html( str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) ) . '</span>'
			. '<span class="svc__name">' . esc_html( $name ) . '</span>'
			. '<span class="svc__q">' . esc_html( $q ) . '</span>'
			. '<span class="svc__line">' . esc_html( $line ) . '</span>'
			. ak_bk_arrow( 'svc__arrow' ) . '</a></li>';
	}
	if ( '' === $items ) {
		return '';
	}
	return '<div class="ak-services ak-wide"><ol class="svc" data-svc>' . $items . '</ol><div class="svc__float" aria-hidden="true" data-svc-float><img alt="" src="' . $blank . '" decoding="async"></div></div>';
}

/**
 * Projects matching the block's choices.
 *
 * @param array<string,mixed> $a Attributes.
 * @return WP_Post[]
 */
function ak_bk_work_query( array $a ): array {
	$args = array(
		'post_type'      => 'ak_project',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, min( 60, (int) ( $a['count'] ?? 6 ) ) ),
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'no_found_rows'  => true,
		'has_password'   => false,
	);
	$ids = array_values( array_filter( array_map( absint(...), (array) ( $a['ids'] ?? array() ) ) ) );
	if ( $ids ) {
		$args['post__in']       = $ids;
		$args['orderby']        = 'post__in';
		$args['posts_per_page'] = count( $ids );
		return get_posts( $args );
	}
	$tax = array();
	foreach ( array( 'types' => 'ak_project_type', 'disciplines' => 'ak_capability' ) as $key => $taxonomy ) {
		$slugs = array_filter( array_map( sanitize_title(...), array_map( trim(...), explode( ',', (string) ( $a[ $key ] ?? '' ) ) ) ) );
		if ( $slugs ) {
			$tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $slugs );
		}
	}
	if ( $tax ) {
		$args['tax_query'] = count( $tax ) > 1 ? array_merge( array( 'relation' => 'OR' ), $tax ) : $tax; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( ! empty( $a['featured'] ) ) {
		$args['meta_query'] = array( array( 'key' => 'ak_featured', 'value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return get_posts( $args );
}

/**
 * Rows that always end where the page ends. Websites stand two in a row, tall
 * cards three; when one or two tall ones would be left over, the last ones
 * become wide pairs. "is-alone" marks the odd one out where cards stand in
 * twos. The filter in the theme's main.js does the same sum.
 *
 * @param WP_Post[] $projects Cards that are shown.
 * @return array<int,string> Classes by project id.
 */
function ak_bk_card_widths( array $projects ): array {
	$sites = array();
	$tall  = array();
	foreach ( $projects as $p ) {
		if ( has_term( 'website', 'ak_project_type', $p ) ) {
			$sites[] = $p->ID;
		} else {
			$tall[] = $p->ID;
		}
	}
	$wide = array( 0, 4, 2 )[ count( $tall ) % 3 ];
	$out  = $wide ? array_fill_keys( array_slice( $tall, -$wide ), 'is-wide' ) : array();
	foreach ( array( $sites, $tall ) as $set ) {
		if ( count( $set ) % 2 ) {
			$out[ end( $set ) ] = trim( ( $out[ end( $set ) ] ?? '' ) . ' is-alone' );
		}
	}
	return $out;
}

/**
 * Work: projects as a grid with filters, a horizontal rail, or feature cards.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_work( array $a ): string {
	$projects = ak_bk_work_query( $a );
	if ( ! $projects ) {
		return '';
	}
	ak_brand_prime_cards( $projects );
	$layout = in_array( $a['layout'] ?? 'grid', array( 'grid', 'rail', 'feature' ), true ) ? $a['layout'] : 'grid';
	$more   = ak_bk_button( (string) ( $a['moreLabel'] ?? '' ), (string) ( $a['moreUrl'] ?? '' ), 'ghost' );

	if ( 'rail' === $layout ) {
		$cards = '';
		foreach ( $projects as $p ) {
			$cards .= ak_brand_card( $p, 'card--rail', '(max-width: 900px) 80vw, 34vw' );
		}
		$end = '';
		if ( ! empty( $a['moreUrl'] ) ) {
			$end = '<a class="work__more" href="' . esc_url( (string) $a['moreUrl'] ) . '"><span class="display">' . ak_bk_inline( (string) ( $a['moreLabel'] ?: ak_brand_word( 'all_work' ) ) ) . '</span>' . ak_bk_arrow( 'work__more-arrow' ) . '</a>';
		}
		return '<div class="work ak-full" data-rail><div class="work__viewport"><div class="work__track" data-rail-track>' . $cards . $end . '</div></div></div>';
	}

	if ( 'feature' === $layout ) {
		$out = '';
		foreach ( $projects as $p ) {
			$h     = ak_bk_first_block_attrs( $p->ID, 'ak/page-header' );
			$facts = array_slice( (array) ( ak_bk_first_block_attrs( $p->ID, 'ak/facts' )['items'] ?? array() ), 0, 3 );
			$c     = ak_brand_card_data( $p );
			$media = 'video' === ( $h['mediaType'] ?? '' ) && ! empty( $h['mediaUrl'] )
				? ak_bk_film( (string) $h['mediaUrl'], 0, (string) ( $h['posterUrl'] ?? '' ), '(max-width: 900px) 92vw, 46vw', ak_brand_focus( (int) ( $h['mediaId'] ?? 0 ) ) )
				: '';
			$site  = $media ? array() : ak_bk_first_block_attrs( $p->ID, 'ak/screens' );
			$stage = $site ? ak_bk_screens_stage( $site, '(max-width: 900px) 80vw, 33vw' ) : '';
			$glow  = $stage && preg_match( '/^#[0-9a-f]{3,8}$/i', (string) ( $site['accent'] ?? '' ) ) ? ' style="--glow:' . esc_attr( $site['accent'] ) . '"' : '';
			$media = $media ?: ( $stage ?: ak_bk_image( $c['image'], '', '(max-width: 900px) 92vw, 46vw', array( 'alt' => '' ) ) );
			$dl    = '';
			foreach ( $facts as $f ) {
				$dl .= '<div><dt>' . esc_html( wp_strip_all_tags( (string) ( $f['label'] ?? '' ) ) ) . '</dt><dd>' . esc_html( wp_strip_all_tags( (string) ( $f['value'] ?? '' ) ) ) . '</dd></div>';
			}
			$out .= '<article class="platform" data-rise><a class="platform__link" href="' . esc_url( get_permalink( $p ) ) . '">'
				. '<div class="platform__media' . ( $stage ? ' card__media--screens' : '' ) . '" aria-hidden="true"' . $glow . '>' . $media . '</div><div class="platform__body">'
				. ( $c['kind'] ? '<p class="platform__kind">' . esc_html( $c['kind'] ) . '</p>' : '' )
				. '<h3 class="platform__name">' . esc_html( $c['title'] ) . '</h3>'
				. '<p class="platform__note">' . esc_html( $c['text'] ) . '</p>'
				. ( $dl ? '<dl class="platform__facts">' . $dl . '</dl>' : '' )
				. ( ! empty( $a['goLabel'] ) ? '<span class="platform__go">' . esc_html( wp_strip_all_tags( (string) $a['goLabel'] ) ) . ak_bk_arrow( 'link-arrow__icon' ) . '</span>' : '' ) . '</div></a></article>';
		}
		return '<div class="platforms__big ak-wide">' . $out . '</div>' . ( $more ? '<p class="ak-more ak-wide">' . $more . '</p>' : '' );
	}

	// Grid, optionally with filter chips (?type=website preselects one).
	$columns = 3 === (int) ( $a['columns'] ?? 2 ) ? ' card-grid--3' : '';
	$chosen  = isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_title( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display filter only.
	$chips   = '';
	if ( ! empty( $a['showFilters'] ) ) {
		$present = array();
		foreach ( $projects as $p ) {
			foreach ( (array) get_the_terms( $p, 'ak_project_type' ) as $t ) {
				if ( $t instanceof WP_Term ) {
					$present[ $t->slug ] = $t;
				}
			}
		}
		$place = static fn( WP_Term $t ): int => (int) get_term_meta( $t->term_id, 'ak_order', true ) ?: 99;
		uasort( $present, static fn( $x, $y ) => $place( $x ) <=> $place( $y ) );
		if ( ! isset( $present[ $chosen ] ) ) {
			$chosen = '';
		}
		$chips = '<div class="filters" role="group" aria-label="' . esc_attr( ak_brand_word( 'filter' ) ) . '" data-filters>'
			. '<button type="button" class="filter' . ( '' === $chosen ? ' is-on' : '' ) . '" aria-pressed="' . ( '' === $chosen ? 'true' : 'false' ) . '" data-filter="*">' . esc_html( wp_strip_all_tags( (string) ( $a['allLabel'] ?? '' ) ) ?: ak_brand_word( 'all' ) ) . '</button>';
		foreach ( $present as $slug => $term ) {
			$on     = $slug === $chosen;
			$chips .= '<button type="button" class="filter' . ( $on ? ' is-on' : '' ) . '" aria-pressed="' . ( $on ? 'true' : 'false' ) . '" data-filter="' . esc_attr( $slug ) . '">' . esc_html( wp_specialchars_decode( $term->name ) ) . '</button>';
		}
		$chips .= '</div>';
	}
	if ( ! $columns ) {
		// Websites first, two in a row; photographs after them, three in a row.
		$sites    = array_filter( $projects, static fn( $p ) => has_term( 'website', 'ak_project_type', $p ) );
		$projects = array_merge( $sites, array_udiff( $projects, $sites, static fn( $x, $y ) => $x->ID <=> $y->ID ) );
	}
	$hidden = static fn( WP_Post $p ): bool => '' !== $chosen && ! has_term( $chosen, 'ak_project_type', $p );
	$widths = $columns ? array() : ak_bk_card_widths( array_filter( $projects, static fn( $p ) => ! $hidden( $p ) ) );
	$cards  = '';
	foreach ( $projects as $p ) {
		$half   = ! $columns && ( isset( $widths[ $p->ID ] ) || has_term( 'website', 'ak_project_type', $p ) );
		$cards .= ak_brand_card( $p, $widths[ $p->ID ] ?? '', $half ? '(max-width: 900px) 92vw, 46vw' : '(max-width: 900px) 92vw, 30vw', $hidden( $p ), $chips ? 'h2' : 'h3' );
	}
	return '<div class="ak-work ak-wide">' . $chips . '<div class="card-grid' . $columns . '" data-filter-grid>' . $cards . '</div>'
		. ( $chips ? '<p class="filters__empty" hidden data-filter-empty>' . ak_bk_inline( (string) ( $a['emptyText'] ?? '' ) ) . '</p>' : '' )
		. ( $more ? '<p class="ak-more">' . $more . '</p>' : '' ) . '</div>';
}

/**
 * A website shown in a browser window and on a phone, from two plain
 * screenshots. Used by the Website screens block and by website cards; on a
 * card the browser window also knows the address of the film of the site being
 * scrolled, which main.js asks for only when the pointer rests on the card.
 *
 * @param array<string,mixed> $a     Block attributes.
 * @param string              $sizes sizes attribute for the desktop screenshot.
 * @param bool                $describe Whether the pictures need their own alt text.
 */
function ak_bk_screens_stage( array $a, string $sizes = '(max-width: 1520px) 66vw, 1000px', bool $describe = false, bool $first = false ): string {
	// On a card the title names the picture; on the project's own page the alt text from the media library does.
	$alt   = static fn( string $key ): array => array( 'alt' => $describe ? (string) get_post_meta( (int) ( $a[ $key ] ?? 0 ), '_wp_attachment_image_alt', true ) : '' );
	$desk  = ak_bk_image( (int) ( $a['desktopId'] ?? 0 ), (string) ( $a['desktopUrl'] ?? '' ), $sizes, $alt( 'desktopId' ) + ( $first ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array() ), 'full' );
	$phone = ak_bk_image( (int) ( $a['mobileId'] ?? 0 ), (string) ( $a['mobileUrl'] ?? '' ), '(max-width: 1520px) 18vw, 300px', $alt( 'mobileId' ) + ( $first ? array( 'loading' => 'eager' ) : array() ), 'large' );
	if ( '' === $desk && '' === $phone ) {
		return '';
	}
	$domain = wp_strip_all_tags( (string) ( $a['domain'] ?? '' ) );
	$film   = $describe || false === ( $a['film'] ?? true ) ? '' : (string) ( ( empty( $a['filmId'] ) ? '' : wp_get_attachment_url( (int) $a['filmId'] ) ) ?: ( $a['filmUrl'] ?? '' ) );
	$out    = '<div class="screens__stage' . ( $phone ? '' : ' screens__stage--desktop' ) . ( $desk ? '' : ' screens__stage--phone' ) . '">';
	if ( $desk ) {
		$out .= '<figure class="screens__browser"><div class="screens__bar" aria-hidden="true"><i></i><i></i><i></i><span>' . esc_html( $domain ) . '</span></div><div class="screens__view"' . ( $film ? ' data-film="' . esc_url( $film ) . '"' : '' ) . '>' . $desk . '</div></figure>';
	}
	if ( $phone ) {
		$out .= '<figure class="screens__phone"><div class="screens__screen">' . $phone . '</div></figure>';
	}
	return $out . '</div>';
}

/**
 * Website screens block.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_screens( array $a ): string {
	static $shown = false; // The first one on a project's page is what its visitor waits for.
	$first = ! $shown && is_singular( 'ak_project' );
	$shown = true;
	$stage = ak_bk_screens_stage( $a, '(max-width: 1520px) 66vw, 1000px', true, $first );
	$pages = array_values( array_filter( (array) ( $a['pages'] ?? array() ), static fn( $p ) => ! empty( $p['url'] ) ) );
	$more  = array_values( array_filter( (array) ( $a['phones'] ?? array() ), static fn( $p ) => ! empty( $p['url'] ) ) );
	if ( '' === $stage && ! $pages && ! $more ) {
		return '';
	}
	$domain = wp_strip_all_tags( (string) ( $a['domain'] ?? '' ) );
	$glow   = preg_match( '/^#[0-9a-f]{3,8}$/i', (string) ( $a['accent'] ?? '' ) ) ? ' style="--glow:' . esc_attr( $a['accent'] ) . '"' : '';
	$out    = '<div class="screens ak-wide"' . $glow . '>' . $stage;
	$number = 0;
	$zoom   = static function ( array $p, string $sizes, string $size ) use ( $domain, &$number ): string {
		$full = ! empty( $p['id'] ) ? (string) wp_get_attachment_url( (int) $p['id'] ) : (string) $p['url'];
		return '<a class="screens__zoom" href="' . esc_url( $full ) . '" aria-label="' . esc_attr( ak_brand_word( 'enlarge' ) . ': ' . trim( $domain . ' ' . ( ++$number ) ) ) . '">' . ak_bk_image( (int) ( $p['id'] ?? 0 ), (string) $p['url'], $sizes, array( 'alt' => '' ), $size ) . '</a>';
	};
	if ( $pages ) {
		$out .= '<div class="screens__pages">';
		foreach ( $pages as $p ) {
			$out .= '<figure class="screens__browser"><div class="screens__bar" aria-hidden="true"><i></i><i></i><i></i><span>' . esc_html( $domain ) . '</span></div><div class="screens__view">' . $zoom( $p, '(max-width: 900px) 92vw, 640px', 'full' ) . '</div></figure>';
		}
		$out .= '</div>';
	}
	if ( $more ) {
		$out .= '<div class="screens__phones">';
		foreach ( $more as $p ) {
			$out .= '<figure class="screens__phone"><div class="screens__screen">' . $zoom( $p, '(max-width: 900px) 45vw, 300px', 'large' ) . '</div></figure>';
		}
		$out .= '</div>';
	}
	return $out . '</div>';
}

/**
 * Task, work, result.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_case( array $a ): string {
	$parts = '';
	foreach ( array( 'task', 'work', 'result' ) as $key ) {
		$text = trim( (string) ( $a[ $key ] ?? '' ) );
		if ( '' !== wp_strip_all_tags( $text ) ) {
			$parts .= '<div class="case__part" data-rise><h2 class="eyebrow">' . esc_html( wp_strip_all_tags( (string) ( $a[ $key . 'Label' ] ?? '' ) ) ) . '</h2><p>' . ak_bk_inline( $text ) . '</p></div>';
		}
	}
	$numbers = '';
	foreach ( (array) ( $a['numbers'] ?? array() ) as $n ) {
		if ( ! empty( $n['value'] ) ) {
			$numbers .= '<div><dt>' . esc_html( wp_strip_all_tags( (string) ( $n['label'] ?? '' ) ) ) . '</dt><dd>' . esc_html( wp_strip_all_tags( (string) $n['value'] ) ) . '</dd></div>';
		}
	}
	if ( '' === $parts . $numbers ) {
		return '';
	}
	return '<section class="case ak-wide">' . ( $parts ? '<div class="case__parts">' . $parts . '</div>' : '' ) . ( $numbers ? '<dl class="case__numbers" data-rise>' . $numbers . '</dl>' : '' ) . '</section>';
}

/**
 * The founders' shared photograph.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_founders( array $a ): string {
	$id    = (int) ( $a['imageId'] ?? 0 );
	$focus = ak_brand_focus( $id );
	$attrs = array( 'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	if ( $focus ) {
		$attrs['style'] = 'object-position:' . $focus;
	}
	$size  = (array) wp_get_attachment_metadata( $id );
	$tall  = ! empty( $size['width'] ) && $size['height'] > $size['width'] * 1.1; // An upright photograph stands beside the two texts, a wide one above them.
	$image = ak_bk_image( $id, (string) ( $a['imageUrl'] ?? '' ), $tall ? '(max-width: 900px) 92vw, 38vw' : '(max-width: 1560px) 94vw, 1470px', $attrs, 'full' );
	if ( '' === $image ) {
		return '';
	}
	$caption = trim( (string) ( $a['caption'] ?? '' ) );
	return '<figure class="founders' . ( $tall ? ' founders--tall' : '' ) . ' ak-wide"><div class="founders__photo" data-reveal>' . $image . '</div>' . ( '' !== $caption ? '<figcaption>' . ak_bk_inline( $caption ) . '</figcaption>' : '' ) . '</figure>';
}

/**
 * Facts: a row of label/value pairs, with an optional link.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_facts( array $a ): string {
	$items = array_values( array_filter( (array) ( $a['items'] ?? array() ), static fn( $i ) => ! empty( $i['label'] ) && ! empty( $i['value'] ) ) );
	if ( ! $items && empty( $a['linkUrl'] ) ) {
		return '';
	}
	$dl = '';
	foreach ( $items as $i ) {
		$dl .= '<div><dt>' . esc_html( wp_strip_all_tags( (string) $i['label'] ) ) . '</dt><dd>' . ak_bk_inline( (string) $i['value'] ) . '</dd></div>';
	}
	$link = '';
	if ( ! empty( $a['linkUrl'] ) ) {
		$label = (string) ( $a['linkLabel'] ?? '' ) ?: (string) wp_parse_url( (string) $a['linkUrl'], PHP_URL_HOST );
		$link  = '<a class="link-arrow" href="' . esc_url( (string) $a['linkUrl'] ) . '" target="_blank" rel="noopener">' . esc_html( wp_strip_all_tags( $label ) ) . ak_bk_arrow( 'link-arrow__icon' ) . '</a>';
	}
	return '<div class="facts ak-wide" data-rise><dl class="facts__list">' . $dl . '</dl>' . $link . '</div>';
}

/**
 * Event: upcoming until its date, then "latest".
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_event( array $a ): string {
	$date = (string) ( $a['date'] ?? '' );
	$ts   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? strtotime( $date . ' 23:59:59 ' . wp_timezone_string() ) : 0;
	if ( ! $ts || empty( $a['title'] ) ) {
		return '';
	}
	$upcoming = $ts >= time();
	$poster   = ! empty( $a['poster'] );
	$image    = ak_bk_image( (int) ( $a['imageId'] ?? 0 ), (string) ( $a['imageUrl'] ?? '' ), $poster ? '(max-width: 1560px) 94vw, 1470px' : '(max-width: 900px) 92vw, 40vw', array( 'alt' => $poster ? (string) get_post_meta( (int) ( $a['imageId'] ?? 0 ), '_wp_attachment_image_alt', true ) : '' ), $poster ? 'full' : 'large' );
	$tall     = $poster && ! empty( $a['phoneId'] ) ? wp_get_attachment_image_src( (int) $a['phoneId'], 'full' ) : false;
	if ( $image && $tall ) {
		$set   = wp_get_attachment_image_srcset( (int) $a['phoneId'], 'full' ) ?: $tall[0];
		$image = '<picture><source media="(max-width: 600px)" srcset="' . esc_attr( $set ) . '" sizes="92vw" width="' . (int) $tall[1] . '" height="' . (int) $tall[2] . '">' . $image . '</picture>';
	}
	$eyebrow  = $upcoming ? ( $a['eyebrowUpcoming'] ?? '' ) : ( $a['eyebrowPast'] ?? '' );
	$primary  = $upcoming ? ak_bk_button( (string) ( $a['primaryLabel'] ?? '' ), (string) ( $a['primaryUrl'] ?? '' ) ) : ak_bk_button( (string) ( $a['pastLabel'] ?? '' ), (string) ( $a['pastUrl'] ?? '' ) );
	$here     = is_page() && trailingslashit( (string) ( $a['secondaryUrl'] ?? '' ) ) === trailingslashit( wp_make_link_relative( (string) get_permalink( get_queried_object_id() ) ) );
	$second   = $here ? '' : ak_bk_button( (string) ( $a['secondaryLabel'] ?? '' ), (string) ( $a['secondaryUrl'] ?? '' ), 'ghost', false ); // No button to the page one is on.
	$note     = ! $upcoming && ! empty( $a['notePast'] ) ? (string) $a['notePast'] : (string) ( $a['note'] ?? '' );
	ob_start();
	?>
	<section class="event<?php echo $poster ? ' event--poster' : ''; ?> ak-full" id="<?php echo esc_attr( (string) ( $a['anchor'] ?? '' ) ?: 'event' ); ?>">
		<div class="wrap event__grid">
			<div class="event__media" data-reveal><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<div class="event__body">
				<p class="eyebrow" data-rise><?php echo ak_bk_inline( trim( $eyebrow . ( ! empty( $a['label'] ) ? ' — ' . $a['label'] : '' ), ' —' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<h2 class="event__title display" data-split><?php echo ak_bk_inline( (string) $a['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h2>
				<div class="event__when" data-rise>
					<span class="event__day"><?php echo esc_html( wp_date( 'j', $ts ) ); ?></span>
					<span class="event__month"><?php echo esc_html( wp_date( 'F Y', $ts ) ); ?><?php if ( ! empty( $a['venue'] ) ) : ?><br><?php echo esc_html( wp_strip_all_tags( (string) $a['venue'] ) ); ?><?php endif; ?></span>
				</div>
				<?php if ( '' !== $note ) : ?><p class="lede" data-rise><?php echo ak_bk_inline( $note ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
				<?php if ( $primary || $second ) : ?><div class="event__ctas" data-rise><?php echo $primary . $second; // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Brief form.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_brief( array $a ): string {
	static $n = 0;
	++$n;
	$need = (string) ( $a['service'] ?? '' );
	if ( '' === $need && isset( $_GET['need'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preselects a checkbox only.
		$need = sanitize_key( wp_unslash( $_GET['need'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	$form = ak_brand_brief_form(
		array(
			'compact' => ! empty( $a['compact'] ),
			'service' => $need,
			'id'      => 1 === $n ? 'brief' : 'brief-' . $n,
			'source'  => (string) ( $a['source'] ?? '' ),
			'texts'   => $a,
		)
	);
	return '<div class="ak-brief">' . $form . '</div>';
}

/**
 * Latest journal entries.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_journal( array $a ): string {
	$args = array( 'posts_per_page' => max( 1, min( 12, (int) ( $a['count'] ?? 3 ) ) ), 'ignore_sticky_posts' => true, 'has_password' => false );
	if ( ! empty( $a['category'] ) ) {
		$args['category_name'] = sanitize_title( (string) $a['category'] );
	}
	if ( is_singular( 'post' ) ) {
		$args['post__not_in'] = array( get_queried_object_id() );
	}
	$posts = get_posts( $args );
	if ( ! $posts ) {
		return '';
	}
	ak_brand_prime_cards( $posts );
	return '<div class="post-grid ak-wide">' . implode( '', array_map( ak_brand_post_card(...), $posts ) ) . '</div>';
}

/**
 * The entries of the page being viewed: search results, a project type or
 * the journal (with its categories), and the page numbers.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_listing( array $a ): string {
	// The theme before 3.3.0 adds the list to the Journal page itself.
	if ( is_singular() || is_404() || is_admin() || function_exists( 'ak_studio_reel' ) ) {
		return '';
	}
	$text = static fn( string $k ): string => wp_strip_all_tags( (string) ( $a[ $k ] ?? '' ) );
	$out  = '';
	if ( ! empty( $a['showCategories'] ) && ! is_search() && ! is_tax() ) {
		$cats    = get_categories( array( 'hide_empty' => true ) );
		$journal = (int) get_option( 'page_for_posts' );
		$chip    = static fn( string $url, string $label, bool $on ): string => '<a class="filter' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $url ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		if ( count( $cats ) > 1 ) {
			$out .= '<nav class="filters" aria-label="' . esc_attr( ak_brand_word( 'categories' ) ) . '">' . $chip( $journal ? (string) get_permalink( $journal ) : home_url( '/' ), $text( 'allLabel' ) ?: ak_brand_word( 'all' ), is_home() );
			foreach ( $cats as $c ) {
				$out .= $chip( get_category_link( $c ), $c->name, is_category( $c->term_id ) );
			}
			$out .= '</nav>';
		}
	}
	if ( ! have_posts() ) {
		return $out . '<p class="ak-wide">' . ak_bk_inline( (string) ( $a['emptyText'] ?? '' ) ) . '</p>';
	}
	$items = '';
	$widths = is_tax() ? ak_bk_card_widths( $GLOBALS['wp_query']->posts ) : array();
	$count  = count( $GLOBALS['wp_query']->posts );
	$lead   = ! empty( $a['leadFirst'] ) && is_home() && ! is_paged() && $count > 2; // The newest entry opens the journal; its older pages and categories are even lists.
	if ( ! is_search() ) {
		ak_brand_prime_cards( $GLOBALS['wp_query']->posts );
	}
	while ( have_posts() ) {
		the_post();
		$post = get_post();
		if ( is_search() ) {
			$type   = array( 'page' => 'type_page', 'post' => 'type_post', 'ak_project' => 'type_work' )[ $post->post_type ] ?? '';
			$items .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . ( $type ? '<span class="results__type">' . esc_html( ak_brand_word( $type ) ) . '</span>' : '' )
				. '<span class="results__title">' . esc_html( get_the_title( $post ) ) . '</span><span class="results__text">' . esc_html( get_the_excerpt( $post ) ) . '</span></a></li>';
		} elseif ( 'ak_project' === $post->post_type ) {
			$items .= ak_brand_card( $post, $widths[ $post->ID ] ?? '', '(max-width: 900px) 92vw, 46vw', false, 'h2' );
		} else {
			$items .= ak_brand_post_card( $post, 'h2', $lead && '' === $items );
		}
	}
	wp_reset_postdata();
	if ( is_search() ) {
		$out .= '<ul class="results ak-wide">' . $items . '</ul>';
	} elseif ( is_tax() ) {
		$out .= '<div class="ak-work ak-wide"><div class="card-grid">' . $items . '</div></div>';
	} else {
		$out .= '<div class="post-grid post-grid--list' . ( $lead ? ' post-grid--lead' : '' ) . ' ak-wide"' . ( $lead ? ' style="--rows:' . (int) ceil( ( $count - 1 ) / 2 ) . '"' : '' ) . '>' . $items . '</div>';
	}
	return $out . get_the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => esc_html( $text( 'newerLabel' ) ), 'next_text' => esc_html( $text( 'olderLabel' ) ) ) );
}

/**
 * The next project, in the order set under Work (the last one leads to the first).
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_next_project( array $a ): string {
	if ( ! is_singular( 'ak_project' ) ) {
		return '';
	}
	$ids = get_posts( array( 'post_type' => 'ak_project', 'posts_per_page' => 200, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ), 'fields' => 'ids', 'no_found_rows' => true, 'has_password' => false ) );
	$pos = array_search( get_queried_object_id(), $ids, true );
	if ( false === $pos || count( $ids ) < 2 ) {
		return '';
	}
	$next  = get_post( $ids[ ( $pos + 1 ) % count( $ids ) ] );
	$label = wp_strip_all_tags( (string) ( $a['label'] ?? '' ) );
	// A website stands beside its name in a browser window: a name on top of a page of text cannot be read.
	$screens = ak_bk_first_block_attrs( $next->ID, 'ak/screens' );
	$stage   = $screens ? ak_bk_screens_stage( array( 'film' => false ) + $screens, '(max-width: 900px) 78vw, 38vw' ) : '';
	$glow    = $stage && preg_match( '/^#[0-9a-f]{3,8}$/i', (string) ( $screens['accent'] ?? '' ) ) ? ' style="--glow:' . esc_attr( $screens['accent'] ) . '"' : '';
	return '<nav class="next-project' . ( $stage ? ' next-project--site' : '' ) . ' ak-full" aria-label="' . esc_attr( $label ?: ak_brand_word( 'next_work' ) ) . '"><a href="' . esc_url( get_permalink( $next ) ) . '">'
		. '<div class="next-project__media' . ( $stage ? ' card__media--screens' : '' ) . '" aria-hidden="true"' . $glow . '>' . ( $stage ?: ak_bk_image( (int) get_post_thumbnail_id( $next ), '', '100vw', array( 'alt' => '' ) ) ) . '</div>'
		. '<div class="wrap next-project__inner">' . ( $label ? '<p class="eyebrow">' . esc_html( $label ) . '</p>' : '' )
		. '<p class="display next-project__title">' . esc_html( ak_brand_card_data( $next )['title'] ) . '</p></div></a></nav>';
}

/**
 * The outlined name across the footer and the last line. {year}, {company},
 * {name} and {promise} are filled in; {company} is the legal name, number and
 * registered office once they are in Settings → AK Studio.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_site_end( array $a ): string {
	$number  = ak_brand_studio( 'company_number' );
	$address = preg_replace( '/\s*\n\s*/', ', ', trim( ak_brand_studio( 'registered_addr' ) ) );
	$company = array_filter(
		array(
			ak_brand_studio( 'legal_name' ) ?: ak_brand_studio( 'name' ),
			$number ? str_replace( '%s', $number, ak_brand_word( 'company_no' ) ) : '',
			$address ? str_replace( '%s', $address, ak_brand_word( 'registered' ) ) : '',
		)
	);
	$fill = static fn( string $k ): string => strtr(
		ak_bk_inline( (string) ( $a[ $k ] ?? '' ) ),
		array(
			'{year}'    => esc_html( wp_date( 'Y' ) ),
			'{company}' => esc_html( implode( ' · ', $company ) ),
			'{name}'    => esc_html( ak_brand_studio( 'name' ) ),
			'{promise}' => esc_html( ak_brand_studio( 'promise' ) ),
		)
	);
	$word  = $fill( 'word' );
	$plain = trim( html_entity_decode( wp_strip_all_tags( $word ), ENT_QUOTES ) );
	// The stylesheet sets the name as wide as the page: on one line, or on a phone with its longest word on a line.
	$size = sprintf( '--chars:%d;--longest:%d', mb_strlen( $plain ), max( array_map( mb_strlen( ... ), explode( ' ', $plain ) ) ) );
	return ( '' !== $plain ? '<div class="site-foot__word" aria-hidden="true"><span style="' . $size . '">' . $word . '</span></div>' : '' )
		. '<div class="wrap site-foot__base"><p>' . $fill( 'left' ) . '</p><p>' . $fill( 'right' ) . '</p></div>';
}

/**
 * The cookie question. Hidden until the script in consent.php shows it.
 *
 * @param array<string,mixed> $a Attributes.
 */
function ak_bk_render_cookie_banner( array $a ): string {
	return '<div class="consent" role="region" aria-label="' . esc_attr( wp_strip_all_tags( (string) ( $a['label'] ?? '' ) ) ) . '" hidden data-consent>'
		. '<p class="consent__text">' . ak_bk_inline( (string) ( $a['text'] ?? '' ) ) . '</p><div class="consent__actions">'
		. '<button type="button" class="btn btn--sm btn--ghost" data-consent-choice="denied">' . esc_html( wp_strip_all_tags( (string) ( $a['decline'] ?? '' ) ) ?: 'No' ) . '</button>'
		. '<button type="button" class="btn btn--sm btn--accent" data-consent-choice="granted">' . esc_html( wp_strip_all_tags( (string) ( $a['accept'] ?? '' ) ) ?: 'OK' ) . '</button></div></div>';
}

/* ── Registration ──────────────────────────────────────────────────── */

add_filter(
	'block_categories_all',
	static fn( $cats ) => array_merge( array( array( 'slug' => 'ak', 'title' => __( 'AK Studio', 'ak-brand-core' ), 'icon' => null ) ), $cats ),
	10
);

/**
 * @return array<string,array<string,mixed>>
 */
function ak_bk_definitions(): array {
	$s = array( 'type' => 'string', 'default' => '' );
	$b = static fn( bool $d = false ) => array( 'type' => 'boolean', 'default' => $d );
	$n = static fn( int $d = 0 ) => array( 'type' => 'number', 'default' => $d );
	$t = static fn( string $d ) => array( 'type' => 'string', 'default' => $d );
	$arr = array( 'type' => 'array', 'default' => array() );
	return array(
		'page-header' => array(
			'title'       => __( 'Page header', 'ak-brand-core' ),
			'description' => __( 'Eyebrow, large heading, lead and an optional photo or silent film.', 'ak-brand-core' ),
			'icon'        => 'heading',
			'attributes'  => array( 'eyebrow' => $s, 'heading' => $s, 'lede' => $s, 'question' => $s, 'questionLabel' => array( 'type' => 'string', 'default' => 'The question' ), 'mediaId' => $n(), 'mediaUrl' => $s, 'mediaType' => array( 'type' => 'string', 'default' => 'image' ), 'posterUrl' => $s, 'size' => array( 'type' => 'string', 'default' => 'large' ), 'focus' => array( 'type' => 'object' ) ),
			'render'      => 'ak_bk_render_page_header',
		),
		'hero'        => array(
			'title'       => __( 'Hero reel', 'ak-brand-core' ),
			'description' => __( 'Full-screen films behind a moving three-line headline, with buttons and numbers.', 'ak-brand-core' ),
			'icon'        => 'format-video',
			'attributes'  => array( 'rec' => $t( 'REC' ), 'slate' => $s, 'row1' => $s, 'row2' => $s, 'row3' => $s, 'pillText' => $s, 'pillUrl' => $s, 'lede' => $s, 'primaryLabel' => $s, 'primaryUrl' => $s, 'secondaryLabel' => $s, 'secondaryUrl' => $s, 'clips' => $arr, 'stats' => $arr ),
			'render'      => 'ak_bk_render_hero',
		),
		'marquee'     => array(
			'title'       => __( 'Moving band', 'ak-brand-core' ),
			'description' => __( 'Words that scroll across an orange band.', 'ak-brand-core' ),
			'icon'        => 'leftright',
			'attributes'  => array( 'items' => $arr, 'variant' => array( 'type' => 'string', 'default' => 'band' ), 'speed' => $n( 42 ) ),
			'render'      => 'ak_bk_render_marquee',
		),
		'services'    => array(
			'title'       => __( 'Services list', 'ak-brand-core' ),
			'description' => __( 'The pages under Services, each with its question and lead. Edit a service on its own page.', 'ak-brand-core' ),
			'icon'        => 'list-view',
			'attributes'  => array( 'parent' => array( 'type' => 'string', 'default' => 'services' ), 'excludeCurrent' => $b( true ) ),
			'render'      => 'ak_bk_render_services',
		),
		'work'        => array(
			'title'       => __( 'Work', 'ak-brand-core' ),
			'description' => __( 'Projects as a grid with filters, a moving rail or large feature cards.', 'ak-brand-core' ),
			'icon'        => 'portfolio',
			'attributes'  => array( 'layout' => array( 'type' => 'string', 'default' => 'grid' ), 'types' => $s, 'disciplines' => $s, 'ids' => $arr, 'count' => $n( 6 ), 'columns' => $n( 2 ), 'featured' => $b(), 'showFilters' => $b(), 'moreLabel' => $s, 'moreUrl' => $s, 'allLabel' => $t( 'All' ), 'emptyText' => $t( 'Nothing here yet.' ), 'goLabel' => $t( 'See the project' ) ),
			'render'      => 'ak_bk_render_work',
		),
		'screens'     => array(
			'title'       => __( 'Website screens', 'ak-brand-core' ),
			'description' => __( 'A website in a browser window and on a phone, from two ordinary screenshots — plus more pages if you like. The frames are drawn by the site.', 'ak-brand-core' ),
			'icon'        => 'desktop',
			'attributes'  => array( 'domain' => $s, 'desktopId' => $n(), 'desktopUrl' => $s, 'mobileId' => $n(), 'mobileUrl' => $s, 'pages' => $arr, 'phones' => $arr, 'accent' => $s, 'auto' => $b( true ), 'paths' => $s, 'filmId' => $n(), 'filmUrl' => $s, 'film' => $b( true ) ),
			'render'      => 'ak_bk_render_screens',
		),
		'facts'       => array(
			'title'       => __( 'Facts', 'ak-brand-core' ),
			'description' => __( 'A row of short facts — when, where, our part — with a link.', 'ak-brand-core' ),
			'icon'        => 'editor-table',
			'attributes'  => array( 'items' => $arr, 'linkLabel' => $s, 'linkUrl' => $s ),
			'render'      => 'ak_bk_render_facts',
		),
		'case'        => array(
			'title'       => __( 'Task, work, result', 'ak-brand-core' ),
			'description' => __( 'The story of a project in three short parts, with the result in numbers. Parts left empty are not shown.', 'ak-brand-core' ),
			'icon'        => 'yes-alt',
			'attributes'  => array( 'taskLabel' => $t( 'The task' ), 'task' => $s, 'workLabel' => $t( 'What we did' ), 'work' => $s, 'resultLabel' => $t( 'The result' ), 'result' => $s, 'numbers' => $arr ),
			'render'      => 'ak_bk_render_case',
		),
		'founders'    => array(
			'title'       => __( 'Founders’ photograph', 'ak-brand-core' ),
			'description' => __( 'One shared photograph of the founders. Until it is chosen the page shows their letters instead.', 'ak-brand-core' ),
			'icon'        => 'groups',
			'attributes'  => array( 'imageId' => $n(), 'imageUrl' => $s, 'caption' => $s ),
			'render'      => 'ak_bk_render_founders',
		),
		'event'       => array(
			'title'       => __( 'Event', 'ak-brand-core' ),
			'description' => __( 'A dated event with an image. Shows as upcoming until the date, then as the latest.', 'ak-brand-core' ),
			'icon'        => 'calendar-alt',
			'attributes'  => array( 'eyebrowUpcoming' => array( 'type' => 'string', 'default' => 'Next on stage' ), 'eyebrowPast' => array( 'type' => 'string', 'default' => 'Latest season' ), 'label' => $s, 'title' => $s, 'date' => $s, 'venue' => $s, 'note' => $s, 'notePast' => $s, 'imageId' => $n(), 'imageUrl' => $s, 'poster' => $b(), 'phoneId' => $n(), 'phoneUrl' => $s, 'address' => $s, 'primaryLabel' => $s, 'primaryUrl' => $s, 'pastLabel' => $s, 'pastUrl' => $s, 'secondaryLabel' => $s, 'secondaryUrl' => $s, 'anchor' => $s ),
			'render'      => 'ak_bk_render_event',
		),
		'brief'       => array(
			'title'       => __( 'Project brief form', 'ak-brand-core' ),
			'description' => __( 'The form clients use to start a project. Briefs arrive under Briefs in the dashboard.', 'ak-brand-core' ),
			'icon'        => 'email-alt',
			'attributes'  => array( 'compact' => $b(), 'service' => $s, 'source' => $s ) + array_map( static fn( $x ) => $t( $x[1] ), ak_brand_brief_texts() ),
			'render'      => 'ak_bk_render_brief',
		),
		'journal'     => array(
			'title'       => __( 'Latest journal entries', 'ak-brand-core' ),
			'description' => __( 'The newest posts as cards.', 'ak-brand-core' ),
			'icon'        => 'welcome-write-blog',
			'attributes'  => array( 'count' => $n( 3 ), 'category' => $s ),
			'render'      => 'ak_bk_render_journal',
		),
		'listing'     => array(
			'title'       => __( 'List of entries (automatic)', 'ak-brand-core' ),
			'description' => __( 'The entries or search results that belong to this page, with page numbers. Category pages of the journal use the texts set on the Journal page.', 'ak-brand-core' ),
			'icon'        => 'excerpt-view',
			'attributes'  => array( 'showCategories' => $b( true ), 'leadFirst' => $b( true ), 'allLabel' => $t( 'All' ), 'emptyText' => $t( 'Nothing published here yet.' ), 'newerLabel' => $t( 'Newer' ), 'olderLabel' => $t( 'Older' ) ),
			'render'      => 'ak_bk_render_listing',
		),
		'next-project' => array(
			'title'       => __( 'Next project', 'ak-brand-core' ),
			'description' => __( 'A large link to the next project in the order set under Work.', 'ak-brand-core' ),
			'icon'        => 'arrow-right-alt',
			'attributes'  => array( 'label' => $t( 'Next project' ) ),
			'render'      => 'ak_bk_render_next_project',
		),
		'site-end'    => array(
			'title'       => __( 'Footer: large name and last line', 'ak-brand-core' ),
			'description' => __( 'The outlined name across the footer, and the line under it.', 'ak-brand-core' ),
			'icon'        => 'minus',
			'attributes'  => array( 'word' => $t( 'A<em>K</em> Brand Development Studio' ), 'left' => $t( '© {year} {company}' ), 'right' => $t( 'From the initial idea to international presence.' ) ),
			'render'      => 'ak_bk_render_site_end',
		),
		'cookie-banner' => array(
			'title'       => __( 'Cookie banner', 'ak-brand-core' ),
			'description' => __( 'What the cookie question says. When it appears is set in Settings → AK Studio.', 'ak-brand-core' ),
			'icon'        => 'privacy',
			'attributes'  => array( 'label' => $t( 'Cookie choice' ), 'text' => $t( 'We use analytics cookies to see which pages are useful. They are only set if you accept. <a href="/cookie-policy/">Cookie policy</a>' ), 'decline' => $t( 'No thanks' ), 'accept' => $t( 'Accept analytics' ) ),
			'render'      => 'ak_bk_render_cookie_banner',
		),
	);
}

add_action(
	'init',
	static function () {
		wp_register_script(
			'ak-blocks',
			plugins_url( 'assets/blocks.js', AK_BRAND_CORE_FILE ),
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data', 'wp-core-data', 'wp-server-side-render', 'wp-plugins', 'wp-editor', 'wp-hooks' ),
			AK_BRAND_CORE_VERSION,
			true
		);
		wp_register_style( 'ak-blocks-editor', plugins_url( 'assets/blocks-editor.css', AK_BRAND_CORE_FILE ), array(), AK_BRAND_CORE_VERSION );

		foreach ( ak_bk_definitions() as $slug => $def ) {
			$render = $def['render'];
			register_block_type(
				'ak/' . $slug,
				array(
					'api_version'           => 3,
					'title'                 => $def['title'],
					'description'           => $def['description'],
					'category'              => 'ak',
					'icon'                  => $def['icon'],
					'attributes'            => $def['attributes'],
					'supports'              => array( 'html' => false, 'anchor' => false, 'customClassName' => true ),
					'editor_script_handles' => array( 'ak-blocks' ),
					'editor_style_handles'  => array( 'ak-blocks-editor' ),
					'render_callback'       => static fn( $attributes ) => $render( (array) $attributes ),
				)
			);
		}

		// Styles for core blocks, chosen in the editor's Styles panel.
		$styles = array(
			'core/paragraph' => array( 'eyebrow' => 'Eyebrow', 'lead' => 'Lead', 'plate' => 'Letter plate', 'ghost' => 'Giant outlined word (behind the text)' ),
			'core/heading'   => array( 'display' => 'Display', 'display-xl' => 'Display XL' ),
			'core/list'      => array( 'steps' => 'Steps', 'steps-row' => 'Steps in a row', 'cards' => 'Cards', 'timeline' => 'Timeline', 'marquee' => 'Marquee', 'credits' => 'Credits' ),
			'core/group'     => array( 'section' => 'Section', 'statement' => 'Statement (a photo beside, or the letters A K)', 'panel' => 'Panel', 'cta' => 'Call to action', 'founder' => 'Founder' ),
			'core/columns'   => array( 'split' => 'Split (first column stays in view)' ),
			'core/gallery'   => array( 'masonry' => 'Masonry with lightbox' ),
			'core/video'     => array( 'film' => 'Film with play button', 'silent' => 'Silent film, plays by itself' ),
		);
		foreach ( $styles as $block => $list ) {
			foreach ( $list as $name => $label ) {
				register_block_style( $block, array( 'name' => $name, 'label' => $label ) );
			}
		}
	}
);

/* Editor-only data: project and term lists for the Work block's pickers. */
add_action(
	'enqueue_block_editor_assets',
	static function () {
		$types = get_terms( array( 'taxonomy' => 'ak_project_type', 'hide_empty' => false ) );
		$disc  = get_terms( array( 'taxonomy' => 'ak_capability', 'hide_empty' => false ) );
		wp_localize_script(
			'ak-blocks',
			'akBlocks',
			array(
				'types'       => is_array( $types ) ? array_map( static fn( $t ) => array( 'slug' => $t->slug, 'name' => $t->name ), $types ) : array(),
				'disciplines' => is_array( $disc ) ? array_map( static fn( $t ) => array( 'slug' => $t->slug, 'name' => $t->name ), $disc ) : array(),
				'services'    => array_values( ak_brand_brief_services( '' ) ),
				'brief'       => array_map( static fn( $k, $x ) => array( 'key' => $k, 'label' => $x[0], 'group' => $x[2] ?? '' ), array_keys( ak_brand_brief_texts() ), ak_brand_brief_texts() ),
			)
		);
	}
);
