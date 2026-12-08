<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) {
    the_post();
    $content = get_the_content();
    // The cover is the page introduction. Render the editor's supporting copy below it.
    $guidance = preg_replace('/<!-- wp:shortcode -->\s*\[kr_readiness\]\s*<!-- \/wp:shortcode -->|\[kr_readiness\]/', '', $content);
    echo '<main id="main" class="krsc-page">';
    echo do_shortcode('[kr_readiness]');
    if (trim($guidance)) {
        echo '<section class="krsc-guidance" aria-label="Scorecard guide">';
        echo apply_filters('the_content', $guidance);
        echo '</section>';
    }
    echo '</main>';
}
get_footer();
