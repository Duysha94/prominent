<?php
/**
 * Search results: the “Search results” pattern.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="entry">
	<?php
	$text = ak_studio_pattern( 'search' );
	if ( $text ) {
		echo $text; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
	} else {
		ak_studio_title_header( array( 'heading' => esc_html( get_search_query( false ) ) ) );
		ak_studio_listing();
	}
	?>
</main>
<?php
get_footer();
