<?php
/**
 * Category, tag and date archives of the journal. The words around the list are
 * those of the Journal page.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="entry">
	<?php
	ak_studio_title_header(
		array(
			'eyebrow' => ak_studio_page_link( (int) get_option( 'page_for_posts' ) ),
			'heading' => esc_html( wp_strip_all_tags( is_category() || is_tag() ? single_term_title( '', false ) : get_the_archive_title() ) ),
			'lede'    => wp_strip_all_tags( get_the_archive_description() ),
		)
	);
	ak_studio_listing( (int) get_option( 'page_for_posts' ) );
	?>
</main>
<?php
get_footer();
