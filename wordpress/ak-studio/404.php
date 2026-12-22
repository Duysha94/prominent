<?php
/**
 * Not found: the “Page not found (404)” pattern.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

get_header();
$text = ak_studio_pattern( 'not-found' );
?>
<main id="main" class="lost">
	<div class="wrap lost__inner">
		<?php if ( $text ) : ?>
			<?php echo $text; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?>
		<?php else : ?>
			<h1 class="wp-block-heading is-style-display-xl">404</h1>
			<div class="wp-block-buttons"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a></div></div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
