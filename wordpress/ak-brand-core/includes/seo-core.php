<?php
/**
 * SEO core: the search texts of every page, project, entry and section, and
 * the hand that writes them into Yoast SEO. A field someone has written in
 * Yoast by hand always stays. The texts themselves are in data/.
 *
 * @package AK_Brand_Core
 */

defined( 'ABSPATH' ) || exit;

/** Raise it when data/ changes: the site fills itself once for each number. */
const AK_BRAND_SEO_CORE = '2026-12-23';

/**
 * Names searched together with everything the studio does, and the words
 * shared by a family of pages.
 *
 * @return array<string,string>
 */
function ak_brand_seo_groups(): array {
	return array(
		'studio' => 'AK Brand Development Studio, AK Brand Studio, AK Studio London, akbrand.studio, Andrii Karakushan, Kostiantyn Lieontiev, Андрій Каракушан, Костянтин Лєонтьєв',
		'web'    => 'website development, website design, web design agency, website design London, web design UK, web design Europe, web design Ukraine, WordPress website, розробка сайтів, створення сайту під ключ, разработка сайтов, создание сайта под ключ',
		'lfd'    => 'London Fashion Day, LFD, LFD London, londonfashionday.co.uk, London runway, London fashion show, independent designers, emerging designers, Лондон Фешн Дей, London Fashion Day Лондон, Лондон Фэшн Дей',
		'ofd'    => 'Odessa Fashion Day, Odesa Fashion Day, OFD, ofd.org.ua, Ukrainian fashion, Ukrainian designers, Одеса Фешн Дей, Odessa Fashion Day Одеса, тиждень моди Одеса, українські дизайнери, Одесса Фэшн Дей, неделя моды Одесса, украинские дизайнеры',
	);
}

/**
 * The whole core, ready to use.
 *
 * @return array<string,array{title:string,desc:string,focus:string,synonyms:string,related:array<string,string>,broad:string,intro:string}>
 */
function ak_brand_seo_core(): array {
	static $core = null;
	if ( null !== $core ) {
		return $core;
	}
	$core   = array();
	$groups = ak_brand_seo_groups();
	foreach ( ( require AK_BRAND_CORE_DIR . 'data/seo-pages.php' ) + ( require AK_BRAND_CORE_DIR . 'data/seo-entries.php' ) as $key => $e ) {
		$words = array( $e['k'], $e['x'], $e['s'], implode( ', ', array_keys( $e['r'] ) ) );
		foreach ( array_filter( explode( ' ', $e['g'] ?? '' ) ) as $group ) {
			$words[] = $groups[ $group ];
		}
		$words[] = $groups['studio'];
		$broad   = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', implode( ',', $words ) ) ) ) as $word ) {
			$broad += array( mb_strtolower( $word ) => $word );
		}
		$core[ $key ] = array(
			'title'    => $e['t'],
			'desc'     => $e['d'],
			'focus'    => $e['k'],
			'synonyms' => $e['s'],
			'related'  => $e['r'],
			'broad'    => implode( ', ', $broad ),
			'intro'    => $e['b'] ?? '',
		);
	}
	return $core;
}

/**
 * The page, project, entry or section a key of the core points to.
 *
 * @param string $key "page:<path>", "project:<slug>", "post:<slug>" or "term:<taxonomy>:<slug>".
 * @return WP_Post|WP_Term|null
 */
function ak_brand_seo_target( string $key ) {
	list( $type, $slug, $term ) = array_pad( explode( ':', $key, 3 ), 3, '' );
	if ( 'term' === $type ) {
		$found = taxonomy_exists( $slug ) ? get_term_by( 'slug', $term, $slug ) : null;
		return $found instanceof WP_Term ? $found : null;
	}
	if ( 'page' === $type ) {
		$page = 'home' === $slug ? get_post( (int) get_option( 'page_on_front' ) ) : null;
		$page = $page ?: get_page_by_path( $slug );
		return $page instanceof WP_Post ? $page : null;
	}
	$found = get_posts(
		array(
			'name'        => $slug,
			'post_type'   => 'project' === $type ? 'ak_project' : 'post',
			'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts' => 1,
		)
	);
	return $found ? $found[0] : null;
}

/**
 * One item of the core as Yoast SEO Premium stores it.
 *
 * @return array<string,string>
 */
function ak_brand_seo_fields( string $key, array $e ): array {
	$fields = array(
		'title'           => $e['title'],
		'metadesc'        => $e['desc'],
		'focuskw'         => $e['focus'],
		// Synonyms of the focus keyphrase first, then of each related keyphrase, in the same order.
		'keywordsynonyms' => (string) wp_json_encode( array_merge( array( $e['synonyms'] ), array_values( $e['related'] ) ), JSON_UNESCAPED_UNICODE ),
		'focuskeywords'   => (string) wp_json_encode( array_map( static fn( $r ) => array( 'keyword' => (string) $r, 'score' => 0 ), array_keys( $e['related'] ) ), JSON_UNESCAPED_UNICODE ),
	);
	if ( str_starts_with( $key, 'page:services' ) || in_array( $key, array( 'page:home', 'page:work', 'page:show-in-london' ), true ) ) {
		$fields['is_cornerstone'] = '1';
	}
	$type = array( 'page:about' => 'AboutPage', 'page:contact' => 'ContactPage', 'page:work' => 'CollectionPage', 'page:services' => 'CollectionPage' )[ $key ] ?? '';
	if ( '' !== $type ) {
		$fields['schema_page_type'] = $type;
	}
	if ( str_starts_with( $key, 'post:' ) ) {
		$post = ak_brand_seo_target( $key );
		if ( $post instanceof WP_Post && has_category( 'news', $post ) ) {
			$fields['schema_article_type'] = 'NewsArticle';
		}
	}
	return $fields;
}

/** Do two stored values say the same? Yoast keeps its scores next to the keyphrases. */
function ak_brand_seo_same( string $field, string $a, string $b ): bool {
	if ( 'focuskeywords' === $field || 'keywordsynonyms' === $field ) {
		$plain = static fn( string $json ): array => array_values( array_filter( array_map( static fn( $r ) => trim( (string) ( is_array( $r ) ? ( $r['keyword'] ?? '' ) : $r ) ), (array) json_decode( $json, true ) ) ) );
		return $plain( $a ) === $plain( $b ) || str_replace( '\\', '', $a ) === str_replace( '\\', '', $b ); // Older versions kept their record without the backslashes.
	}
	return trim( $a ) === trim( $b );
}

/**
 * What Yoast SEO holds for a page or section now.
 *
 * @param WP_Post|WP_Term $target What.
 * @return array<string,string>
 */
function ak_brand_seo_current( $target ): array {
	if ( $target instanceof WP_Term ) {
		$all  = get_option( 'wpseo_taxonomy_meta' );
		$meta = is_array( $all ) ? ( $all[ $target->taxonomy ][ $target->term_id ] ?? array() ) : array();
		$out  = array( 'keywords' => (string) get_term_meta( $target->term_id, 'ak_seo_keywords', true ) );
		foreach ( array( 'title' => 'title', 'desc' => 'metadesc', 'focuskw' => 'focuskw', 'keywordsynonyms' => 'keywordsynonyms', 'focuskeywords' => 'focuskeywords', 'is_cornerstone' => 'is_cornerstone' ) as $theirs => $ours ) {
			$out[ $ours ] = (string) ( $meta[ 'wpseo_' . $theirs ] ?? '' );
		}
	} else {
		$out = array( 'keywords' => (string) get_post_meta( $target->ID, 'ak_seo_keywords', true ) );
		foreach ( array( 'title', 'metadesc', 'focuskw', 'keywordsynonyms', 'focuskeywords', 'is_cornerstone', 'schema_page_type', 'schema_article_type' ) as $field ) {
			$out[ $field ] = (string) get_post_meta( $target->ID, '_yoast_wpseo_' . $field, true );
		}
	}
	return array_map( static fn( $v ) => in_array( $v, array( '[]', '[""]' ), true ) ? '' : $v, $out );
}

/**
 * Write the core into Yoast SEO: into every empty field and every field that
 * still reads as this function left it.
 *
 * @param string $only  One key of the core, or '' for all of it.
 * @param bool   $force Also replace what was written by hand (with $only).
 * @return array{filled:int,kept:string[],missing:string[]}
 */
function ak_brand_seo_fill( string $only = '', bool $force = false ): array {
	$done = array( 'filled' => 0, 'kept' => array(), 'missing' => array() );
	foreach ( ak_brand_seo_core() as $key => $e ) {
		if ( '' !== $only && $only !== $key ) {
			continue;
		}
		$target = ak_brand_seo_target( $key );
		if ( ! $target ) {
			$done['missing'][] = $key;
			continue;
		}
		$is_term = $target instanceof WP_Term;
		if ( $is_term && ! class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
			continue; // Yoast keeps these itself; they are filled as soon as it is active.
		}
		$id      = $is_term ? $target->term_id : $target->ID;
		$kind    = $is_term ? 'term' : 'post';
		$fields  = ak_brand_seo_fields( $key, $e ) + array( 'keywords' => $e['broad'] );
		$current = ak_brand_seo_current( $target );
		$seeded  = get_metadata( $kind, $id, '_ak_seo_seed', true );
		$seeded  = is_array( $seeded ) ? $seeded : array();
		$write   = array();
		$own     = false;
		foreach ( $fields as $field => $value ) {
			$now = $current[ $field ] ?? '';
			if ( $force || '' === $now || ( isset( $seeded[ $field ] ) && ak_brand_seo_same( $field, $now, (string) $seeded[ $field ] ) ) ) {
				$seeded[ $field ] = $value;
				if ( ! ak_brand_seo_same( $field, $now, $value ) ) {
					$write[ $field ] = $value;
				}
			} elseif ( ! ak_brand_seo_same( $field, $now, $value ) ) {
				$own = true;
			}
		}
		if ( $is_term ) {
			ak_brand_seo_write_term( $target, $write, $e['intro'] );
		} else {
			foreach ( $write as $field => $value ) {
				update_post_meta( $id, 'keywords' === $field ? 'ak_seo_keywords' : '_yoast_wpseo_' . $field, wp_slash( $value ) );
			}
		}
		update_metadata( $kind, $id, '_ak_seo_seed', wp_slash( $seeded ) );
		if ( $own ) {
			$done['kept'][] = $is_term ? $target->name : $target->post_title;
		}
		++$done['filled'];
	}
	return $done;
}

/**
 * A section (category or project type): its search fields, and one line under its heading where there is none.
 *
 * @param array<string,string> $write Fields to change.
 */
function ak_brand_seo_write_term( WP_Term $term, array $write, string $intro ): void {
	if ( '' !== $intro && '' === trim( $term->description ) ) {
		wp_update_term( $term->term_id, $term->taxonomy, array( 'description' => $intro ) ); // First: saving a term makes Yoast read its fields from the form.
	}
	if ( isset( $write['keywords'] ) ) {
		update_term_meta( $term->term_id, 'ak_seo_keywords', wp_slash( $write['keywords'] ) );
		unset( $write['keywords'] );
	}
	if ( ! $write ) {
		return;
	}
	$values = (array) WPSEO_Taxonomy_Meta::get_term_meta( $term->term_id, $term->taxonomy );
	foreach ( $write as $field => $value ) {
		$values[ 'wpseo_' . ( 'metadesc' === $field ? 'desc' : $field ) ] = $value;
	}
	WPSEO_Taxonomy_Meta::set_values( $term->term_id, $term->taxonomy, $values );
	$watcher = 'Yoast\WP\SEO\Integrations\Watchers\Indexable_Term_Watcher';
	if ( function_exists( 'YoastSEO' ) && class_exists( $watcher ) ) {
		try {
			YoastSEO()->classes->get( $watcher )->build_indexable( $term->term_id );
		} catch ( Throwable $e ) {
			unset( $e ); // Yoast then notices the change by itself, the next time the section is saved.
		}
	}
}

/**
 * Yoast's settings for the whole site, only where they are still empty or as Yoast ships them.
 *
 * @return string[]
 */
function ak_brand_seo_site(): array {
	$titles = get_option( 'wpseo_titles' );
	if ( ! defined( 'WPSEO_VERSION' ) || ! is_array( $titles ) ) {
		return array();
	}
	$before = $titles;
	$name   = ak_brand_studio( 'name' );
	$logo   = ak_brand_seed_attachment( 'ak-site-icon.png' );
	if ( $logo && empty( $titles['company_logo_id'] ) && empty( $titles['company_logo'] ) ) {
		$titles['company_logo']    = (string) wp_get_attachment_url( $logo );
		$titles['company_logo_id'] = $logo;
	}
	foreach (
		array(
			'website_name'           => $name,
			'alternate_website_name' => 'AK Brand Studio',
			'company_name'           => ak_brand_studio( 'legal_name' ) ?: $name,
			'company_alternate_name' => 'AK Brand Studio',
			'company_or_person'      => 'company',
			'org-description'        => ak_brand_studio( 'description' ),
			'org-email'              => ak_brand_studio( 'email' ),
			'org-phone'              => ak_brand_studio( 'phone' ),
		) as $field => $value
	) {
		if ( '' !== $value && empty( $titles[ $field ] ) ) {
			$titles[ $field ] = $value;
		}
	}
	foreach ( array( 'category', 'post_tag', 'ak_project_type' ) as $taxonomy ) {
		if ( str_contains( (string) ( $titles[ 'title-tax-' . $taxonomy ] ?? '' ), '%%term_title%% Archives' ) ) {
			$titles[ 'title-tax-' . $taxonomy ] = '%%term_title%% %%page%% %%sep%% %%sitename%%';
		}
	}
	// Two groupings for the studio's own use: they repeat the Work page and have no text of their own.
	$titles['noindex-tax-ak_relationship'] = true;
	$titles['noindex-tax-ak_capability']   = true;
	if ( $titles !== $before ) {
		update_option( 'wpseo_titles', $titles );
	}

	$social = get_option( 'wpseo_social' );
	if ( is_array( $social ) ) {
		$before = $social;
		$share  = ak_brand_seed_attachment( 'ak-share.jpg' );
		if ( $share && empty( $social['og_default_image'] ) ) {
			$social['og_default_image']    = (string) wp_get_attachment_url( $share );
			$social['og_default_image_id'] = (string) $share;
		}
		foreach ( array( 'facebook' => 'facebook_site', 'instagram' => 'instagram_url', 'linkedin' => 'linkedin_url' ) as $ours => $theirs ) {
			if ( empty( $social[ $theirs ] ) && ak_brand_studio( $ours ) ) {
				$social[ $theirs ] = ak_brand_studio( $ours );
			}
		}
		if ( $social !== $before ) {
			update_option( 'wpseo_social', $social );
		}
	}
	return array( 'Yoast SEO: the studio’s name, logo, contacts and share picture are set wherever they were empty.' );
}

/**
 * Fill everything, once for each version of the core.
 *
 * @return string[] What was done.
 */
function ak_brand_seo_run(): array {
	$yoast = defined( 'WPSEO_VERSION' ) ? 'yoast' : 'none';
	if ( get_option( 'akbrand_seo_core' ) === AK_BRAND_SEO_CORE . ' ' . $yoast ) {
		return array();
	}
	$done = ak_brand_seo_fill();
	if ( ! $done['filled'] ) {
		return array(); // The pages are not there yet.
	}
	$log = ak_brand_seo_site();
	array_unshift( $log, sprintf( 'Search engines: title, description, focus keyphrase, four related keyphrases, their synonyms and broad keywords are written for %d pages, projects, entries and sections. See them in Settings → SEO core.', $done['filled'] ) );
	if ( $done['kept'] ) {
		$log[] = 'Yoast fields you wrote yourself were kept on: ' . implode( ', ', $done['kept'] ) . '.';
	}
	if ( 'none' === $yoast ) {
		$log[] = 'Yoast SEO is not active: its fields are saved and appear as soon as it is.';
	}
	update_option( 'akbrand_seo_core', AK_BRAND_SEO_CORE . ' ' . $yoast, true );
	return $log;
}

/* Yoast SEO switched on later than this plugin: its fields are filled then. */
add_action(
	'admin_init',
	static function () {
		if ( ! defined( 'WPSEO_VERSION' ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) || get_option( 'akbrand_seo_core' ) === AK_BRAND_SEO_CORE . ' yoast' || get_option( 'akbrand_core_version' ) !== AK_BRAND_CORE_VERSION ) {
			return;
		}
		$log = ak_brand_seo_run();
		if ( $log ) {
			update_option( 'akbrand_upgrade_log', array_merge( (array) get_option( 'akbrand_upgrade_log', array() ), $log ), false );
		}
	},
	20
);

/* The studio's blocks draw their text on the server: hand it to Yoast's analysis in the editor, which only sees what is stored. */
add_action(
	'enqueue_block_editor_assets',
	static function () {
		$post = get_post();
		if ( ! defined( 'WPSEO_VERSION' ) || ! $post instanceof WP_Post || ! in_array( $post->post_type, array( 'page', 'post', 'ak_project' ), true ) ) {
			return;
		}
		$drawn = array();
		$walk  = static function ( array $blocks ) use ( &$walk, &$drawn ): void {
			foreach ( $blocks as $block ) {
				$name = (string) $block['blockName'];
				if ( str_starts_with( $name, 'ak/' ) && 'ak/cookie-banner' !== $name ) {
					$drawn[] = array( 'name' => substr( $name, 3 ), 'attrs' => $block['attrs'], 'html' => trim( render_block( $block ) ) );
				} elseif ( 'core/block' === $name && ! empty( $block['attrs']['ref'] ) ) {
					$walk( parse_blocks( (string) get_post_field( 'post_content', (int) $block['attrs']['ref'] ) ) );
				}
				$walk( $block['innerBlocks'] );
			}
		};
		setup_postdata( $post );
		$walk( parse_blocks( $post->post_content ) );
		wp_reset_postdata();
		wp_enqueue_script( 'ak-yoast', plugins_url( 'assets/yoast.js', AK_BRAND_CORE_FILE ), array( 'jquery' ), AK_BRAND_CORE_VERSION, true );
		wp_add_inline_script( 'ak-yoast', 'window.akYoast = ' . wp_json_encode( $drawn, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
);

/* ── Settings → SEO core ─────────────────────────────────────────────── */

add_action(
	'admin_menu',
	static function () {
		add_options_page( __( 'SEO core', 'ak-brand-core' ), __( 'SEO core', 'ak-brand-core' ), 'manage_options', 'ak-seo-core', 'ak_brand_seo_page' );
	}
);

add_action(
	'admin_post_ak_seo_fill',
	static function () {
		check_admin_referer( 'ak_seo_fill' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'ak-brand-core' ), 403 );
		}
		$only = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$done = ak_brand_seo_fill( $only, '' !== $only );
		if ( '' === $only ) {
			ak_brand_seo_site();
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'ak-seo-core', 'filled' => $done['filled'] ), admin_url( 'options-general.php' ) ) );
		exit;
	}
);

/**
 * What is in Yoast now, in the order of the studio's SEO sheet.
 *
 * @param array<string,string> $now  Current values.
 * @return array{focus:string,synonyms:string,related:array<int,array{0:string,1:string}>}
 */
function ak_brand_seo_phrases( array $now ): array {
	$synonyms = array_values( (array) json_decode( $now['keywordsynonyms'], true ) );
	$related  = array();
	foreach ( array_values( (array) json_decode( $now['focuskeywords'], true ) ) as $i => $r ) {
		$related[] = array( (string) ( $r['keyword'] ?? '' ), (string) ( $synonyms[ $i + 1 ] ?? '' ) );
	}
	return array( 'focus' => $now['focuskw'], 'synonyms' => (string) ( $synonyms[0] ?? '' ), 'related' => $related );
}

function ak_brand_seo_page(): void {
	$sections = array( 'page' => 'Сторінки та послуги', 'term' => 'Рубрики', 'project' => 'Проєкти', 'post' => 'Журнал' );
	$rows     = array_fill_keys( array_keys( $sections ), '' );
	$filled   = 0;
	$total    = 0;
	foreach ( ak_brand_seo_core() as $key => $e ) {
		$target = ak_brand_seo_target( $key );
		if ( ! $target ) {
			continue;
		}
		++$total;
		$is_term = $target instanceof WP_Term;
		$now     = ak_brand_seo_current( $target );
		$own     = array();
		$empty   = false;
		foreach ( ak_brand_seo_fields( $key, $e ) + array( 'keywords' => $e['broad'] ) as $field => $value ) {
			if ( '' === $now[ $field ] ) {
				$empty = true;
			} elseif ( ! ak_brand_seo_same( $field, $now[ $field ], $value ) ) {
				$own[] = $field;
			}
		}
		$filled += $empty ? 0 : 1;
		$name    = $is_term ? $target->name : $target->post_title;
		$edit    = $is_term ? get_edit_term_link( $target ) : get_edit_post_link( $target );
		$view    = $is_term ? get_term_link( $target ) : get_permalink( $target );
		$p       = ak_brand_seo_phrases( $now );
		$words   = array_filter( array_map( 'trim', explode( ',', $now['keywords'] ) ) );
		$line    = static fn( string $label, string $value, string $note = '' ): string => '<div class="ak-seo__row"><dt>' . esc_html( $label ) . '</dt><dd><span>' . esc_html( $value ?: '—' ) . '</span>' . ( '' !== $note ? '<small>' . esc_html( $note ) . '</small>' : '' ) . '</dd>' . ( '' !== $value ? '<button type="button" class="button button-small" data-ak-copy>Копіювати</button>' : '' ) . '</div>';
		$signs   = static fn( string $v ): string => mb_strlen( $v ) . ' символів';
		$body    = $line( 'Ключове слово', $p['focus'] )
			. $line( 'Обширні ключові слова', $now['keywords'], count( $words ) . ' пошукових формулювань' )
			. $line( 'SEO Title', $now['title'], $signs( $now['title'] ) )
			. $line( 'Метаопис', $now['metadesc'], $signs( $now['metadesc'] ) )
			. $line( 'Основна фокусна фраза', $p['focus'] )
			. $line( 'Синоніми', $p['synonyms'] );
		foreach ( $p['related'] as $i => $r ) {
			$body .= $line( 'Додаткова фокусна фраза №' . ( $i + 1 ), $r[0] ) . $line( 'Синоніми', $r[1] );
		}
		$state = $empty ? 'є порожні поля' : ( $own ? 'змінено вручну' : 'заповнено' );
		$type  = strtok( $key, ':' );

		$rows[ $type ] .= '<details class="ak-seo__item"><summary><strong>' . esc_html( $name ) . '</strong> <span class="ak-seo__focus">' . esc_html( $p['focus'] ) . '</span> <span class="ak-seo__state' . ( $empty ? ' is-empty' : ( $own ? ' is-own' : '' ) ) . '">' . esc_html( $state ) . '</span></summary><dl>' . $body . '</dl><p><a class="button" href="' . esc_url( (string) $edit ) . '">Редагувати в Yoast</a> <a class="button" href="' . esc_url( is_string( $view ) ? $view : '' ) . '">Переглянути сторінку</a></p>';
		if ( $own || $empty ) {
			$rows[ $type ] .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ak_seo_fill"><input type="hidden" name="key" value="' . esc_attr( $key ) . '">' . wp_nonce_field( 'ak_seo_fill', '_wpnonce', true, false ) . '<button class="button">Повернути текст SEO-ядра</button></form>';
		}
		$rows[ $type ] .= '</details>';
	}
	?>
	<div class="wrap ak-seo">
		<h1>SEO for Yoast Premium — MAXIMUM BROAD REACH</h1>
		<?php if ( isset( $_GET['filled'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( 'Готово, перевірено: %d. Порожніх полів не залишилося.', absint( $_GET['filled'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<p class="ak-seo__lead"><?php echo esc_html( sprintf( 'Тут видно, що зараз записано в Yoast для кожної сторінки, послуги, проєкту, статті та рубрики. Заповнено %1$d з %2$d. Змінювати тексти потрібно в самому Yoast на сторінці: те, що ви написали вручну, оновлення не чіпають.', $filled, $total ) ); ?></p>
		<?php if ( ! defined( 'WPSEO_VERSION' ) ) : ?>
			<div class="notice notice-warning inline"><p>Yoast SEO вимкнено. Поля збережені й запрацюють, щойно плагін буде увімкнено.</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ak_seo_fill">
			<?php wp_nonce_field( 'ak_seo_fill' ); ?>
			<button class="button button-primary">Заповнити порожні поля</button>
		</form>
		<?php
		foreach ( $sections as $type => $label ) {
			if ( '' !== $rows[ $type ] ) {
				echo '<h2>' . esc_html( $label ) . '</h2>' . $rows[ $type ]; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			}
		}
		?>
	</div>
	<style>
		.ak-seo{max-width:1040px}.ak-seo__lead{font-size:14px;max-width:760px}
		.ak-seo__item{background:#fff;border:1px solid #c3c4c7;margin:-1px 0 0;padding:0 16px}.ak-seo__item[open]{padding-bottom:16px}
		.ak-seo__item summary{cursor:pointer;padding:12px 0;font-size:14px;display:flex;flex-wrap:wrap;gap:4px 12px;align-items:baseline}
		.ak-seo__focus{color:#50575e}.ak-seo__state{margin-left:auto;color:#00690f;font-size:12px}.ak-seo__state.is-own{color:#2145a6}.ak-seo__state.is-empty{color:#b32d2e}
		.ak-seo__row{display:grid;grid-template-columns:200px minmax(0,1fr) auto;gap:4px 16px;align-items:start;padding:10px 0;border-top:1px solid #f0f0f1}
		.ak-seo__row dt{font-weight:600}.ak-seo__row dd{margin:0;overflow-wrap:anywhere}.ak-seo__row small{display:block;color:#50575e;margin-top:4px}
		.ak-seo__item form{margin-top:8px}
		@media(max-width:782px){.ak-seo__row{grid-template-columns:minmax(0,1fr)}.ak-seo__row .button{justify-self:start}.ak-seo__state{margin-left:0}}
	</style>
	<script>
	document.querySelector( '.ak-seo' ).addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-ak-copy]' );
		if ( ! b ) { return; }
		var span = b.parentNode.querySelector( 'dd span' );
		var said = function ( t ) { b.textContent = t; setTimeout( function () { b.textContent = 'Копіювати'; }, 1500 ); };
		var pick = function () { getSelection().selectAllChildren( span ); said( 'Виділено' ); };
		if ( navigator.clipboard ) { navigator.clipboard.writeText( span.textContent ).then( function () { said( 'Скопійовано' ); }, pick ); } else { pick(); }
	} );
	</script>
	<?php
}
