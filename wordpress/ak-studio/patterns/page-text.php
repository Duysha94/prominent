<?php
/**
 * Title: Text page
 * Slug: ak-studio/page-text
 * Categories: ak-studio
 * Block Types: core/post-content
 * Post Types: page
 * Keywords: text, page, policy, about
 * Description: A plain page: a compact header and a section of text.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:ak/page-header {"eyebrow":"Section","heading":"Page title","lede":"One sentence about the page.","size":"compact"} /-->

<!-- wp:group {"className":"is-style-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-section"><!-- wp:heading -->
<h2 class="wp-block-heading">A heading</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Text.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
