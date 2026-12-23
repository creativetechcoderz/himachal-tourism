<?php
if (!defined('ABSPATH')) exit;
$type   = $args['type'];
$labels = array(
    'district'     => array('District Guide', 'districts'),
    'destination'  => array('Destination', 'destinations'),
    'activity'     => array('Experience', 'experiences'),
    'travel_guide' => array('Travel Guide', 'guides'),
);
$q     = new WP_Query(array('post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true));
$total = $q->post_count;
$tags  = array_filter(array_map('trim', explode(',', himachal_opt("ht_{$type}_tags"))));
get_header();
?>
<main id="main">
<section class="listing-hero-v8"><div class="container"><div class="listing-hero-grid">
    <div>
        <div class="listing-kicker-v8"><span><?php echo esc_html($total ?: '✦'); ?></span><span class="kicker-v2"><?php echo esc_html($labels[$type][0]); ?></span></div>
        <h1><?php echo esc_html(himachal_opt("ht_{$type}_h1")); ?></h1>
        <p class="lead"><?php echo esc_html(himachal_opt("ht_{$type}_intro")); ?></p>
    </div>
    <div class="listing-stat-v8"><strong><?php echo esc_html($total . ' ' . $labels[$type][1]); ?></strong><small>Open any page for practical details, local context and planning ideas.</small></div>
</div>
<?php if ($tags) : ?><div class="listing-pills-v8"><?php foreach ($tags as $tag) : ?><span class="listing-pill-v8"><?php echo esc_html($tag); ?></span><?php endforeach; ?></div><?php endif; ?>
</div></section>
<section class="section"><div class="container">
<?php if ($q->have_posts()) : ?>
    <h2 class="screen-reader-text">Browse all <?php echo esc_html($labels[$type][1]); ?></h2>
    <div class="listing-grid-v8">
    <?php $i = 0; while ($q->have_posts()) : $q->the_post(); $i++;
        $region = $type === 'destination' ? himachal_destination_district() : ''; ?>
        <article class="listing-card-v8">
            <a href="<?php the_permalink(); ?>"><div class="listing-media-v8">
                <?php if (has_post_thumbnail()) : the_post_thumbnail('large', array('loading' => $i <= 3 ? 'eager' : 'lazy', 'sizes' => '(max-width:560px) 92vw, (max-width:900px) 46vw, 390px')); else : ?><div class="listing-fallback-art" aria-hidden="true"><span><?php the_title(); ?></span></div><?php endif; ?>
                <span class="listing-number-v8"><?php echo esc_html(sprintf('%02d', $i)); ?></span>
                <h3 class="listing-title-overlay-v8"><?php the_title(); ?></h3>
            </div></a>
            <div class="listing-body-v8">
                <span class="small-label"><?php echo esc_html($region ? $region . ' district' : $labels[$type][0]); ?></span>
                <p class="listing-summary-v8"><?php echo esc_html(himachal_excerpt(28)); ?></p>
                <div class="listing-footer-v8"><a href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr('Explore ' . get_the_title()); ?>">Explore →</a><span aria-hidden="true">↗</span></div>
            </div>
        </article>
    <?php endwhile; wp_reset_postdata(); ?>
    </div>
<?php else : ?>
    <div class="listing-empty-v8">New guides are on the way. Please check back soon.</div>
<?php endif; ?>
</div></section>
</main>
<?php get_footer(); ?>
