<?php
/**
 * Project groupings (/work/type/…, /work/service/…, /work/relationship/…).
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

get_header();
$group = get_queried_object();
$work = ak_studio_work_page();
?>
<main id="main" class="entry">
	<?php
	ak_studio_title_header(
		array(
			'eyebrow' => ak_studio_page_link( $work ),
			'heading' => esc_html( $group instanceof WP_Term ? $group->name : wp_strip_all_tags( get_the_archive_title() ) ),
			'lede'    => $group instanceof WP_Term ? wp_strip_all_tags( $group->description ) : '',
		)
	);
	ak_studio_listing( $work, $work ? '<div class="wp-block-buttons"><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="' . esc_url( get_permalink( $work ) ) . '">' . esc_html( ak_studio_word( 'all_work' ) ) . '</a></div></div>' : '' );
	echo ak_studio_pattern( 'cta' ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
	?>
</main>
<?php
get_footer();
