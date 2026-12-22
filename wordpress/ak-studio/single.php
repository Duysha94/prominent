<?php
/**
 * A journal entry, then the “End of a journal entry” pattern.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="entry entry--article">
	<?php
	while ( have_posts() ) :
		the_post();
		$cats    = get_the_category();
		$minutes = ak_studio_reading_time();
		$meta    = '<p class="page-head__meta"><time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date( 'j F Y' ) ) . '</time>'
			. ( $cats ? ' · <a href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>' : '' )
			. ' · ' . esc_html( str_replace( '%d', (string) $minutes, ak_studio_word( 'min_read' ) ) ) . '</p>';
		if ( ! ak_studio_opens_with_header() ) {
			ak_studio_title_header(
				array(
					'eyebrow' => ak_studio_page_link( (int) get_option( 'page_for_posts' ) ),
					'lede'    => has_excerpt() ? get_the_excerpt() : '',
					'meta'    => $meta,
					'size'    => 'article',
				)
			);
		}
		if ( has_post_thumbnail() ) :
			$cap = wp_get_attachment_caption( (int) get_post_thumbnail_id() );
			?>
			<figure class="article-cover alignwide" data-reveal>
				<?php echo ak_studio_img( (int) get_post_thumbnail_id(), '(max-width: 1520px) 92vw, 1400px', array( 'loading' => 'eager', 'fetchpriority' => 'high' ), 'full' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $cap ) : ?><figcaption><?php echo esc_html( $cap ); ?></figcaption><?php endif; ?>
			</figure>
			<?php
		endif;
		the_content();
		echo ak_studio_pattern( 'post-end' ); // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks.
	endwhile;
	?>
</main>
<?php
get_footer();
