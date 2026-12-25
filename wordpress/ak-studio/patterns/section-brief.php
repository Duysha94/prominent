<?php
/**
 * Title: Section — project brief
 * Slug: ak-studio/section-brief
 * Categories: ak-studio
 * Keywords: contact, form, brief, enquiry
 * Description: An invitation on the left, the project brief form on the right. Briefs arrive under Briefs in the dashboard and by email.
 *
 * @package AK_Studio
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"is-style-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-section"><!-- wp:columns {"className":"is-style-split"} -->
<div class="wp-block-columns is-style-split"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Start a project</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"is-style-display"} -->
<h2 class="wp-block-heading is-style-display">Tell us what <em>you’re building.</em></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"is-style-lead"} -->
<p class="is-style-lead">A few lines are enough to start.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:ak/brief {"compact":true} /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->
