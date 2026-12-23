<?php
/**
 * District guide. All text comes from WordPress:
 * the main editor, the content fields, "Page extras" and the destinations in this district.
 */
if (!defined('ABSPATH')) exit;
get_header();
while (have_posts()) : the_post();
    $id       = get_the_ID();
    $title    = get_the_title();
    $has      = function ($v) { return is_string($v) && trim(wp_strip_all_tags($v)) !== ''; };
    $excerpt  = get_the_excerpt();
    $answer   = himachal_meta('answer_first') ?: $excerpt;
    $places   = himachal_district_destination_ids($title);
    $extra    = himachal_extra_places($id);
    $facts    = array_filter(array(
        'Headquarters' => himachal_meta('district_hq'),
        'Region'       => himachal_meta('district_region_text'),
        'Best time'    => himachal_field_or_section($id, 'best_time', '/best time|when (should|to)/i', 24),
        'Guides'       => $places ? count($places) . (count($places) === 1 ? ' destination' : ' destinations') : '',
    ), $has);
    $panels   = array_filter(array(
        'Best time to visit'     => himachal_meta('best_time'),
        'How to reach'           => himachal_meta('how_to_reach'),
        'Things to do'           => himachal_meta('things_to_do'),
        'Culture and local life' => himachal_meta('culture'),
        'History'                => himachal_meta('history'),
        'Local food'             => himachal_meta('local_food'),
        'Where to stay'          => himachal_meta('hotels_stays'),
        'Nearby attractions'     => himachal_meta('nearby_attractions'),
        'Travel tips'            => himachal_meta('travel_tips'),
    ), $has);
    // Skip a summary card when the full guide already has a section on the same subject.
    $sections = array('Best time to visit' => 'best time|when should|when to', 'How to reach' => 'how to reach|getting there', 'Things to do' => 'things to do|experiences|day plan|itinerary', 'Culture and local life' => 'culture|festival|fairs', 'History' => 'history', 'Local food' => 'food', 'Where to stay' => 'stay|accommodation', 'Nearby attractions' => 'nearby|places to visit', 'Travel tips' => 'tips');
    preg_match_all('#<h2\b[^>]*>(.*?)</h2>#is', himachal_raw_html($id), $guide_heads);
    $guide_heads = implode(' | ', array_map('wp_strip_all_tags', $guide_heads[1]));
    foreach ($sections as $label => $pattern) if (preg_match('/' . $pattern . '/i', $guide_heads)) unset($panels[$label]);
    $guide_html = apply_filters('the_content', get_the_content());
    $others   = get_posts(array('post_type' => 'district', 'post_status' => 'publish', 'posts_per_page' => 6, 'post__not_in' => array($id), 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'no_found_rows' => true));
    $card_sizes = '(max-width:520px) 92vw, (max-width:900px) 46vw, 400px';
?>
<main id="main" class="site-main district-stitch">

<section class="st-hero">
    <?php the_post_thumbnail('full', array('class' => 'st-hero-img', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width:768px) 900px, 100vw')); ?>
    <div class="st-wrap st-hero-in">
        <div class="st-breadcrumb"><?php himachal_breadcrumbs(); ?></div>
        <span class="st-kicker">Himachal Pradesh · District travel guide</span>
        <h1><?php the_title(); ?></h1>
        <p><?php echo esc_html(wp_strip_all_tags($answer)); ?></p>
        <div class="st-actions"><?php if ($places || $extra) : ?><a class="st-btn" href="#places">Explore places ↗</a><?php endif; ?><a class="st-btn alt" href="#plan">Read the full guide →</a></div>
    </div>
</section>

<section class="st-section" id="overview"><div class="st-wrap st-intro-grid">
    <div class="st-intro">
        <span class="st-kicker">Discover the district</span>
        <h2>Discover <?php the_title(); ?></h2>
        <p><?php echo esc_html($excerpt); ?></p>
        <?php if ($facts) : ?><div class="st-facts"><?php foreach ($facts as $label => $value) : ?><div class="st-fact"><span><?php echo esc_html($label); ?></span><strong><?php echo esc_html(wp_strip_all_tags($value)); ?></strong></div><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div><?php the_post_thumbnail('large', array('class' => 'st-main-photo', 'loading' => 'lazy', 'sizes' => '(max-width:768px) 92vw, 560px')); ?></div>
</div></section>

<?php if ($places || $extra) : ?>
<section class="st-section st-sand" id="places"><div class="st-wrap">
    <div class="st-heading"><span class="st-kicker">Places to explore</span><h2>Top places to visit in <?php the_title(); ?></h2><p>Check local access and road information before setting out.</p></div>
    <div class="st-cards">
    <?php foreach ($places as $p) : ?>
        <article class="st-card"><a href="<?php echo esc_url(get_permalink($p)); ?>">
            <?php echo get_the_post_thumbnail($p, 'large', array('loading' => 'lazy', 'sizes' => $card_sizes)); ?>
            <div class="st-card-body"><h3><?php echo esc_html(get_the_title($p)); ?></h3><p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt($p)), 24, '…')); ?></p><span class="st-link">Explore place →</span></div>
        </a></article>
    <?php endforeach; ?>
    <?php foreach ($extra as $e) : ?>
        <article class="st-card">
            <?php if (!empty($e['image'])) : ?><img src="<?php echo esc_url($e['image']); ?>" alt="<?php echo esc_attr($e['name'] . ', ' . $title); ?>" width="800" height="500" loading="lazy" decoding="async"><?php endif; ?>
            <div class="st-card-body"><h3><?php echo esc_html($e['name']); ?></h3><p><?php echo esc_html($e['text'] ?? ''); ?></p><?php if (!empty($e['credit'])) : ?><small class="st-photo-credit"><?php echo wp_kses($e['credit'], array('a' => array('href' => true))); ?></small><?php endif; ?></div>
        </article>
    <?php endforeach; ?>
    </div>
</div></section>
<?php endif; ?>

<?php if ($panels) : ?>
<section class="st-section st-sand" id="at-a-glance"><div class="st-wrap">
    <div class="st-heading"><span class="st-kicker">Plan quickly</span><h2><?php the_title(); ?> in brief</h2></div>
    <div class="st-info-grid"><?php foreach ($panels as $label => $value) : ?><article class="st-info"><h3><?php echo esc_html($label); ?></h3><?php echo wp_kses_post(wpautop(himachal_clean_text($value))); ?></article><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="st-section" id="plan"><div class="st-wrap ht-layout">
    <?php himachal_guide_aside($guide_html, array(), himachal_map_url($id)); ?>
    <article class="ht-content"><?php echo $guide_html; ?>
        <p class="ht-updated"><?php echo esc_html((himachal_meta('content_author') ?: 'Himachal Tourism Editorial Team') . ' · ' . himachal_updated_line()); ?></p>
        <?php himachal_the_faqs('Questions about ' . $title); ?>
    </article>
</div></section>

<section class="st-section st-related"><div class="st-wrap">
    <div class="st-heading"><span class="st-kicker">Continue exploring</span><h2>More districts of Himachal Pradesh</h2></div>
    <div class="st-cards"><?php foreach ($others as $o) : ?>
        <article class="st-card"><a href="<?php echo esc_url(get_permalink($o)); ?>">
            <?php echo get_the_post_thumbnail($o, 'medium_large', array('loading' => 'lazy', 'sizes' => $card_sizes)); ?>
            <div class="st-card-body"><h3><?php echo esc_html(get_the_title($o)); ?></h3><p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt($o)), 18, '…')); ?></p><span class="st-link">Explore district →</span></div>
        </a></article>
    <?php endforeach; ?></div>
</div></section>

</main>
<?php endwhile; get_footer(); ?>
