<?php
/**
 * Site footer: the “Site footer” and “Site footer — last line” patterns, edited
 * under Appearance → Patterns.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;

$body = ak_studio_pattern( 'footer' );
$end  = ak_studio_pattern( 'footer-end' );
?>
<footer class="site-foot">
	<?php if ( $body ) : ?>
		<div class="wrap site-foot__body"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?></div>
	<?php endif; ?>
	<?php if ( $end ) : ?>
		<?php echo $end; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?>
	<?php elseif ( ! ak_studio_has_core() ) : ?>
		<div class="wrap site-foot__base"><p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p></div>
	<?php endif; ?>
</footer>
<?php wp_footer(); ?>
</body>
</html>
