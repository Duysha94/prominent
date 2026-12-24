<?php
/**
 * Small rendering helpers shared by the templates.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

function ak_studio_arrow( string $class = 'btn__arrow' ): string {
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>';
}

/** The page that lists the projects (0 when there is none). */
function ak_studio_work_page(): int {
	$page = get_page_by_path( 'work' );
	return $page && 'publish' === $page->post_status ? $page->ID : 0;
}

/** A link to a page under its own title, for the small line above a heading. */
function ak_studio_page_link( int $id ): string {
	return $id ? '<a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>' : '';
}

/**
 * The entries of the page being viewed, as a section. The words around them
 * ("All", "Older"…) are those of the list block on the given page.
 *
 * @param string $after HTML placed under the list.
 */
function ak_studio_listing( int $page_id = 0, string $after = '' ): void {
	echo '<section class="wp-block-group is-style-section">';
	if ( function_exists( 'ak_bk_first_block_attrs' ) ) {
		$attrs = $page_id ? ak_bk_first_block_attrs( $page_id, 'ak/listing' ) : array();
		echo render_block( array( 'blockName' => 'ak/listing', 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered block.
	} else {
		echo '<ul class="results ak-wide">';
		while ( have_posts() ) {
			the_post();
			printf( '<li><a href="%s"><span class="results__title">%s</span></a></li>', esc_url( get_permalink() ), esc_html( get_the_title() ) );
		}
		echo '</ul>';
		the_posts_pagination();
	}
	echo $after . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts by the templates.
}

/**
 * A responsive image.
 *
 * @param array<string,string> $attrs Extra attributes.
 */
function ak_studio_img( int $id, string $sizes = '100vw', array $attrs = array(), string $size = 'large' ): string {
	if ( ! $id ) {
		return '';
	}
	$attrs = array_merge( array( 'sizes' => $sizes, 'loading' => 'lazy', 'decoding' => 'async' ), $attrs );
	return wp_get_attachment_image( $id, $size, false, $attrs );
}

/**
 * Whether a post's content opens with its own header block (hero or page header),
 * in which case the template adds no title of its own.
 */
function ak_studio_opens_with_header( int $post_id = 0 ): bool {
	$post_id = $post_id ?: get_the_ID();
	if ( ! $post_id ) {
		return false;
	}
	foreach ( parse_blocks( (string) get_post_field( 'post_content', $post_id ) ) as $block ) {
		if ( empty( $block['blockName'] ) ) {
			continue;
		}
		return in_array( $block['blockName'], array( 'ak/hero', 'ak/page-header' ), true );
	}
	return false;
}

/**
 * A plain page header for views without a header block of their own
 * (journal entries, archives, search, pages started from scratch).
 *
 * @param array<string,string> $args eyebrow, heading (escaped HTML), lede, meta (HTML), size.
 */
function ak_studio_title_header( array $args = array() ): void {
	$args = wp_parse_args(
		$args,
		array(
			'eyebrow' => '',
			'heading' => esc_html( get_the_title() ),
			'lede'    => '',
			'meta'    => '',
			'size'    => 'compact',
		)
	);
	?>
	<header class="page-head page-head--<?php echo esc_attr( $args['size'] ); ?> ak-full">
		<div class="wrap page-head__inner">
			<?php if ( $args['eyebrow'] ) : ?>
				<p class="eyebrow" data-rise><?php echo wp_kses_post( $args['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h1 class="display page-head__title" data-split><?php echo wp_kses_post( $args['heading'] ); ?></h1>
			<?php if ( $args['lede'] || $args['meta'] ) : ?>
				<div class="page-head__foot" data-rise>
					<?php if ( $args['lede'] ) : ?><p class="lede"><?php echo esc_html( $args['lede'] ); ?></p><?php endif; ?>
					<?php echo wp_kses_post( $args['meta'] ); ?>
				</div>
			<?php endif; ?>
		</div>
	</header>
	<?php
}

/**
 * A text the studio edits once under Appearance → Patterns ("footer", "not-found"…).
 */
function ak_studio_pattern( string $key ): string {
	return function_exists( 'ak_brand_render_pattern' ) ? ak_brand_render_pattern( $key ) : '';
}

/**
 * The logo: the studio's full lockup — the orange AK mark with the name in
 * white, so it reads on the dark site. (A dark-text version for light
 * backgrounds is in assets/img/ak-logo-dark.svg.)
 */
function ak_studio_logo(): void {
	$svg = (string) file_get_contents( get_theme_file_path( 'assets/img/ak-logo-light.svg' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
	$svg = preg_replace( '#<title[^>]*>.*?</title>#', '', $svg );
	$svg = str_replace( array( ' role="img"', ' aria-labelledby="t"' ), array( ' aria-hidden="true" focusable="false"', '' ), $svg );
	echo '<a class="brand" href="' . esc_url( home_url( '/' ) ) . '" rel="home" aria-label="' . esc_attr( ak_studio_get( 'name' ) ) . '">';
	echo '<span class="brand__logo">' . $svg . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- the theme's own SVG.
	echo '</a>';
}

/**
 * The sun and the moon in the header: the visitor's own choice between the dark
 * and the light look. Settings → AK Studio → Light and dark can leave it out.
 */
function ak_studio_theme_button(): void {
	if ( 'only-dark' === ak_studio_look() ) {
		return;
	}
	printf(
		'<button class="theme-btn" type="button" data-theme-btn data-light="%1$s" data-dark="%2$s" aria-label="%1$s" title="%1$s">'
		. '<svg class="theme-btn__sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.8v2.4M12 18.8v2.4M2.8 12h2.4M18.8 12h2.4M5.5 5.5l1.7 1.7M16.8 16.8l1.7 1.7M5.5 18.5l1.7-1.7M16.8 7.2l1.7-1.7"/></svg>'
		. '<svg class="theme-btn__moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 14.2A8.2 8.2 0 0 1 9.8 4a8.2 8.2 0 1 0 10.2 10.2Z"/></svg></button>',
		esc_attr( ak_studio_word( 'to_light' ) ),
		esc_attr( ak_studio_word( 'to_dark' ) )
	);
}

/**
 * The header button: the first item of the "Header button" menu, or a link
 * to the contact page until that menu exists.
 */
function ak_studio_header_button(): void {
	$page  = get_page_by_path( 'contact' );
	$label = $page ? get_the_title( $page ) : '';
	$url   = $page ? (string) get_permalink( $page ) : '';
	$locs  = get_nav_menu_locations();
	if ( ! empty( $locs['cta'] ) ) {
		$items = wp_get_nav_menu_items( (int) $locs['cta'] );
		if ( $items ) {
			$label = $items[0]->title;
			$url   = $items[0]->url;
		} else {
			return;
		}
	}
	if ( '' === $label ) {
		return;
	}
	printf(
		'<a class="btn btn--accent btn--sm site-head__cta" href="%s" data-magnetic>%s%s</a>',
		esc_url( $url ),
		esc_html( $label ),
		ak_studio_arrow() // phpcs:ignore WordPress.Security.EscapeOutput
	);
}

/**
 * Reading time of the current entry, in minutes.
 */
function ak_studio_reading_time(): int {
	return max( 1, (int) round( preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}’\'-]*/u', wp_strip_all_tags( (string) get_the_content() ) ) / 220 ) );
}
