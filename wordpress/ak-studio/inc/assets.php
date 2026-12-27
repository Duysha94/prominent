<?php
/**
 * Styles, fonts and the motion script, all shipped with the theme — no CDN.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function () {
		$v = AK_STUDIO_VERSION;

		wp_enqueue_style( 'ak-studio', get_theme_file_uri( 'assets/css/main.css' ), array(), $v );

		wp_enqueue_script( 'ak-studio', get_theme_file_uri( 'assets/js/main.js' ), array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'ak-studio',
			'akStudio',
			array(
				'close' => ak_studio_word( 'close' ),
				'prev'  => ak_studio_word( 'prev_image' ),
				'next'  => ak_studio_word( 'next_image' ),
				'play'  => ak_studio_word( 'play' ),
				'stop'  => ak_studio_word( 'stop_motion' ),
				'go'    => ak_studio_word( 'start_motion' ),
				'lenis' => get_theme_file_uri( 'assets/vendor/lenis.min.js' ) . '?ver=1.3.27', // Fetched by main.js on computers only.
			)
		);

		wp_dequeue_style( 'classic-theme-styles' );
	},
	20
);

/* The display faces are needed for the first paint. */
add_action(
	'wp_head',
	static function () {
		foreach ( array( 'archivo-latin-wdth-normal.woff2', 'instrument-serif-latin-400-italic.woff2' ) as $font ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( 'assets/fonts/' . $font ) )
			);
		}
	},
	1
);

/* Script is running: entrance styles may hide things until they animate in. */
add_action(
	'wp_head',
	static function () {
		echo "<script data-cfasync=\"false\">document.documentElement.classList.add('js')</script>\n";
	},
	0
);

/* After the stylesheet, so the browser already knows the fonts it is asked about. */
add_action(
	'wp_head',
	static function () {
		echo "<script data-cfasync=\"false\">(function(h,f){var on=function(){h.add('fonts-in')};if(f&&f.load){Promise.all([f.load('820 1em Archivo'),f.load('italic 400 1em \"Instrument Serif\"')]).then(on,on)}setTimeout(on,1500)})(document.documentElement.classList,document.fonts)</script>\n";
	},
	99
);

/* The still of a silent film waits until the page has loaded, so it never holds up the first screen. main.js puts it in place. */
add_filter(
	'render_block_core/video',
	static fn( string $html ): string => str_contains( $html, 'is-style-silent' ) ? str_replace( ' poster="', ' data-poster="', $html ) : $html
);
