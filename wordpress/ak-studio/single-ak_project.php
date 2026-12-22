<?php
/**
 * One project: its blocks (header, facts, story, film, photographs), then the “End of a project” pattern.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="entry">
	<?php
	while ( have_posts() ) :
		the_post();
		if ( ! ak_studio_opens_with_header() ) {
			ak_studio_title_header(
				array(
					'eyebrow' => ak_studio_page_link( ak_studio_work_page() ),
					'lede'    => has_excerpt() ? get_the_excerpt() : '',
					'size'    => 'large',
				)
			);
		}
		the_content();
		echo ak_studio_pattern( 'project-end' ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
	endwhile;
	?>
</main>
<?php
get_footer();
