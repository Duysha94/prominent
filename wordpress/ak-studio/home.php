<?php
/**
 * The journal (posts page): the Journal page's own blocks. The list of entries is
 * one of them.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

get_header();
$journal = get_post( (int) get_option( 'page_for_posts' ) );
?>
<main id="main" class="entry">
	<?php
	if ( ! $journal || ! ak_studio_opens_with_header( $journal->ID ) ) {
		ak_studio_title_header( array( 'heading' => esc_html( $journal ? get_the_title( $journal ) : get_bloginfo( 'name' ) ) ) );
	}
	if ( $journal ) {
		echo apply_filters( 'the_content', $journal->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- core filter.
	}
	if ( ! $journal || ! has_block( 'ak/listing', $journal ) ) {
		ak_studio_listing();
	}
	?>
</main>
<?php
get_footer();
