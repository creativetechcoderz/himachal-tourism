<?php
/** Shared layout for activities, travel guides and blog posts. */
if (!defined('ABSPATH')) exit;
$id      = get_the_ID();
$type    = get_post_type();
$eyebrow = array('activity' => 'Things to do', 'travel_guide' => 'Travel guide', 'post' => 'Travel story')[$type] ?? 'Himachal Tourism';
$has     = function ($v) { return is_string($v) && trim(wp_strip_all_tags($v)) !== ''; };
$extra   = $type === 'activity'
    ? array('What visitors can do' => himachal_meta('things_to_do'), 'Safety and practical tips' => himachal_meta('travel_tips'), 'Where to experience it' => himachal_meta('nearby_attractions'))
    : ($type === 'travel_guide' ? array('Practical advice' => himachal_meta('travel_tips')) : array());
$overview = $type === 'post' ? '' : himachal_meta('overview');
$lead     = $has($overview) ? wp_strip_all_tags($overview) : (has_excerpt() ? get_the_excerpt() : '');
$facts    = array();
if ($type === 'activity') {
    $info  = himachal_activity_info($id);
    $facts = array_filter(array('Best months' => himachal_month_ranges($info['months']), 'Suitable for' => esc_html($info['level']), 'Best places' => esc_html($info['where'])));
}
$html = apply_filters('the_content', get_the_content());
foreach ($extra as $label => $value) {
    if ($has($value)) $html .= '<h2 id="' . esc_attr(sanitize_title($label)) . '">' . esc_html($label) . '</h2>' . wp_kses_post(wpautop($value));
}
?>
<main id="main" class="destination-page ht-article">
    <section class="destination-hero <?php echo has_post_thumbnail() ? 'has-image' : 'no-image'; ?>"><div class="container destination-hero-inner">
        <?php himachal_breadcrumbs(); ?>
        <div class="destination-hero-copy">
            <span class="eyebrow-pill"><span></span><?php echo esc_html($eyebrow); ?></span>
            <h1><?php the_title(); if (is_singular('activity') && stripos(get_the_title(), 'Himachal') === false) echo ' in Himachal Pradesh'; ?></h1>
            <?php if ($lead) : ?><p><?php echo esc_html($lead); ?></p><?php endif; ?>
            <p class="ht-updated"><?php echo himachal_byline(); ?></p>
        </div>
        <?php if (has_post_thumbnail()) : ?><div class="destination-hero-image"><?php the_post_thumbnail('large', array('loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width:900px) 92vw, 560px')); ?></div><?php endif; ?>
    </div></section>
    <section class="ht-guide" id="guide"><div class="container ht-layout">
        <?php himachal_guide_aside($html, $facts); ?>
        <article class="ht-content"><?php echo $html; himachal_the_faqs(); ?></article>
    </div></section>
    <?php himachal_place_cards(himachal_related_places($id), $type === 'activity' ? 'Where to try it' : 'Places in this guide', 'Plan your route'); ?>
</main>
