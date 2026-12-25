<?php
/**
 * Title: Section — photographs
 * Slug: ak-studio/section-gallery
 * Categories: ak-studio
 * Keywords: gallery, photos, images
 * Description: Photographs in columns that open large on click. Add images to the gallery; captions are shown under each one.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"is-style-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-section"><!-- wp:gallery {"linkTo":"media","imageCrop":false,"className":"is-style-masonry"} -->
<figure class="wp-block-gallery has-nested-images columns-default is-style-masonry"></figure>
<!-- /wp:gallery --></div>
<!-- /wp:group -->
