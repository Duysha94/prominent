<?php
/**
 * Title: Section — heading and text
 * Slug: ak-studio/section-text
 * Categories: ak-studio
 * Keywords: section, heading, text, statement
 * Description: A small line, a large heading (italic words turn orange) and text set in the reading column.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"is-style-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-section"><!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Small line</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"is-style-display"} -->
<h2 class="wp-block-heading is-style-display">A large heading <em>with an accent.</em></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"is-style-lead"} -->
<p class="is-style-lead">A lead sentence that says the most important thing.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Text.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
