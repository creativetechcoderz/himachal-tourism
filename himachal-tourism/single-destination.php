
<?php get_header(); ?>

<main id="main" class="destination-page">

<?php
while (have_posts()):
    the_post();

    $post_id = get_the_ID();

    // Basic destination information
    $title    = get_the_title();
    $district = himachal_destination_district($post_id);
    $district_url = himachal_district_url($district);
    $best     = himachal_meta('best_time');
    $reach    = himachal_meta('how_to_reach');
    $overview = himachal_meta('overview');
    $answer   = himachal_meta('answer_first') ?: $overview;

    // Destination content
    $things  = himachal_meta('things_to_do');
    $food    = himachal_meta('local_food');
    $nearby  = himachal_meta('nearby_attractions');
    $tips    = himachal_meta('travel_tips');

    // Additional information
    $entity_summary = himachal_clean_text(himachal_meta('entity_summary'));
    $author         = himachal_meta('content_author') ?: 'Himachal Tourism Editorial Team';
    $reviewer       = himachal_meta('content_reviewer');
    $last_reviewed  = himachal_meta('last_reviewed');
    $sources        = himachal_meta('content_sources');
    $official_ref   = himachal_meta('official_reference');

    // Featured image
    $img = get_the_post_thumbnail_url($post_id, 'full');

    // Helper to check whether a content field has meaningful content
    $has_content = function ($value) {
        return is_string($value) &&
            trim(wp_strip_all_tags($value)) !== '';
    };

    // Main article content
    $main_content = get_the_content();

    // Experience cards
    $experience_cards = array(
        'Things to Do'          => $things,
        'Local Food & Flavours'  => $food,
        'Nearby Attractions'    => $nearby,
    );

    $has_experience_content = false;

    foreach ($experience_cards as $value) {
        if ($has_content($value)) {
            $has_experience_content = true;
            break;
        }
    }

    // Practical information cards
    $practical_cards = array(
        'Best Time to Visit' => $best,
        'How to Reach'       => $reach,
        'Travel Tips'        => $tips,
    );

    $has_practical_content = false;

    foreach ($practical_cards as $value) {
        if ($has_content($value)) {
            $has_practical_content = true;
            break;
        }
    }

    // Related destinations in the same district
    $related_ids = array_slice(
        array_values(array_diff(himachal_district_destination_ids($district), array($post_id))),
        0,
        4
    );

    $related_query = $related_ids
        ? new WP_Query(array(
            'post_type'      => 'destination',
            'post_status'    => 'publish',
            'post__in'       => $related_ids,
            'orderby'        => 'post__in',
            'posts_per_page' => 4,
            'no_found_rows'  => true,
        ))
        : null;
?>

<!-- Destination Hero -->
<section class="destination-hero <?php echo $img ? 'has-image' : 'no-image'; ?>">

    <div class="container destination-hero-inner">

        <?php himachal_breadcrumbs(); ?>

        <div class="destination-hero-copy">

            <span class="eyebrow-pill">
                <span></span>
                <?php echo esc_html($district ?: 'Himachal Pradesh'); ?>
                · Destination Guide
            </span>

            <h1><?php echo esc_html($title); ?></h1>

            <?php if ($answer): ?>
                <p>
                    <?php
                    echo esc_html(
                        wp_trim_words(
                            wp_strip_all_tags($answer),
                            38,
                            '...'
                        )
                    );
                    ?>
                </p>
            <?php else: ?>
                <p><?php echo esc_html(himachal_excerpt(34)); ?></p>
            <?php endif; ?>

            <?php
            $hero_facts = array_filter(array(
                'Height'      => himachal_meta('ht_fact_altitude'),
                'Time needed' => himachal_meta('ht_fact_time_needed'),
                'Nearest town'=> himachal_meta('ht_fact_nearest_town'),
            ));
            if ($hero_facts) : ?>
                <ul class="destination-hero-facts">
                    <?php foreach ($hero_facts as $label => $value) : ?><li><small><?php echo esc_html($label); ?></small><?php echo esc_html($value); ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="hero-v2-actions">
                <a class="btn btn-gold btn-large" href="#guide">
                    Explore the guide
                </a>

                <?php if ($has_practical_content): ?>
                    <a class="hero-text-link" href="#travel-info">
                        Plan your visit <span>→</span>
                    </a>
                <?php elseif ($district_url): ?>
                    <a class="hero-text-link" href="<?php echo esc_url($district_url); ?>">
                        Explore <?php echo esc_html($district); ?> district <span>→</span>
                    </a>
                <?php endif; ?>
            </div>

        </div>

        <?php if ($img): ?>
            <div class="destination-hero-image">
                <?php the_post_thumbnail('large', array('loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width:900px) 92vw, 560px')); ?>
            </div>
        <?php else: ?>
            <div class="destination-hero-image destination-fallback">
                <span><?php echo esc_html($title); ?></span>
            </div>
        <?php endif; ?>

    </div>
</section>


<!-- Quick Destination Information -->
<section class="destination-quick">
    <div class="container destination-quick-grid">

        <div>
            <span>District</span>
            <strong>
                <?php if ($district_url): ?>
                    <a class="destination-quick-link" href="<?php echo esc_url($district_url); ?>"><?php echo esc_html($district); ?> →</a>
                <?php else: ?>
                    <?php echo esc_html($district ?: 'Himachal Pradesh'); ?>
                <?php endif; ?>
            </strong>
        </div>

        <?php
        $quick = array(
            'Best Time'     => himachal_field_or_section($post_id, 'best_time', '/best (time|season)|when to visit/i', 20),
            'Getting There' => himachal_field_or_section($post_id, 'how_to_reach', '/how to reach|getting there/i', 20),
        );
        foreach ($quick as $label => $value): if (!$value) continue; ?>
            <div>
                <span><?php echo esc_html($label); ?></span>
                <strong><?php echo esc_html($value); ?></strong>
            </div>
        <?php endforeach; ?>

    </div>
</section>


<!-- Main Destination Guide -->
<?php
$facts = array();
foreach (himachal_fact_fields() as $key => $field) {
    $value = himachal_meta($key);
    if ($value) $facts[$field[0]] = esc_html($value);
}
$guide_html = '';
if ($has_content($main_content) && himachal_question_key($main_content) !== himachal_question_key($answer)) {
    $guide_html = apply_filters('the_content', $main_content);
} elseif ($answer) {
    $guide_html = wp_kses_post(wpautop($answer));
}
?>
<section class="ht-guide" id="guide"><div class="container ht-layout">
    <?php himachal_guide_aside($guide_html, $facts, himachal_map_url($post_id)); ?>
    <article class="ht-content"><?php echo $guide_html; himachal_the_faqs('Questions about ' . $title); ?></article>
</div></section>


<!-- Destination Entity Context -->
<?php if ($has_content($entity_summary)): ?>

<section class="section-v2 destination-entity">

    <div class="container">

        <span class="kicker-v2">Place Context</span>

        <h2>
            How <?php echo esc_html($title); ?>
            fits into Himachal Pradesh
        </h2>

        <div class="destination-lead">
            <?php echo wp_kses_post(wpautop($entity_summary)); ?>
        </div>

    </div>

</section>

<?php endif; ?>


<!-- Things to Do, Food and Nearby Attractions -->
<?php if ($has_experience_content): ?>

<section class="section-v2 destination-cream">

    <div class="container">

        <div class="section-heading-v2">
            <div>
                <span class="kicker-v2">Experiences</span>

                <h2>
                    Explore <?php echo esc_html($title); ?>
                    <em>and its surroundings</em>
                </h2>
            </div>
        </div>

        <div class="destination-info-grid">

            <?php foreach ($experience_cards as $label => $value): ?>

                <?php if (!$has_content($value)) continue; ?>

                <div class="destination-info-card">

                    <span><?php echo esc_html($label); ?></span>

                    <div>
                        <?php echo wp_kses_post(wpautop($value)); ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- Practical Travel Information -->
<?php if ($has_practical_content): ?>

<section class="section-v2 destination-travel" id="travel-info">

    <div class="container destination-travel-grid">

        <div>
            <span class="kicker-v2">Practical Information</span>
            <h2>Know Before You Go</h2>

            <p>
                Plan your visit with useful information about
                seasons, transport and local travel considerations.
            </p>
        </div>

        <div class="destination-practical">

            <?php foreach ($practical_cards as $label => $value): ?>

                <?php if (!$has_content($value)) continue; ?>

                <div class="destination-practical-item">

                    <h3><?php echo esc_html($label); ?></h3>

                    <div>
                        <?php echo wp_kses_post(wpautop($value)); ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- Related Destinations -->
<?php if ($related_query && $related_query->have_posts()): ?>

<section class="section-v2 destination-related" id="related-destinations">

    <div class="container">

        <div class="section-heading-v2">

            <div>
                <span class="kicker-v2">
                    Explore More
                </span>

                <h2>
                    More places in <?php echo esc_html($district); ?>
                </h2>

                <p>
                    Discover other destinations in the same district
                    and plan more stops along your Himachal journey.
                    <?php if ($district_url): ?>
                        <a class="destination-district-link" href="<?php echo esc_url($district_url); ?>">See the full <?php echo esc_html($district); ?> district guide →</a>
                    <?php endif; ?>
                </p>
            </div>

        </div>

        <div class="dg-place-grid-v8">

            <?php while ($related_query->have_posts()): ?>

                <?php
                $related_query->the_post();

                $related_image = get_the_post_thumbnail_url(
                    get_the_ID(),
                    'large'
                );
                ?>

                <article class="dg-place-v8">

                    <a href="<?php the_permalink(); ?>">

                        <div class="media">

                            <?php if ($related_image): ?>

                                <img
                                    src="<?php echo esc_url($related_image); ?>"
                                    loading="lazy"
                                    decoding="async"
                                    alt="<?php echo esc_attr(get_the_title() . ', ' . $district . ', Himachal Pradesh'); ?>"
                                    width="800"
                                    height="600"
                                >

                            <?php else: ?>

                                <div class="district-fallback-art">
                                    <span>
                                        <?php the_title(); ?>
                                    </span>
                                </div>

                            <?php endif; ?>

                        </div>

                    </a>

                    <div class="body">

                        <span class="small-label">
                            <?php echo esc_html($district); ?>
                        </span>

                        <h3>
                            <a href="<?php the_permalink(); ?>">
                                <?php the_title(); ?>
                            </a>
                        </h3>

                        <p>
                            <?php echo esc_html(himachal_excerpt(18)); ?>
                        </p>

                        <a class="card-link" href="<?php the_permalink(); ?>">
                            Explore place →
                        </a>

                    </div>

                </article>

            <?php endwhile; ?>

            <?php wp_reset_postdata(); ?>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- Editorial Trust and Sources -->
<section class="section-v2 editorial-trust">

    <div class="container editorial-trust-box">

        <div>

            <span class="kicker-v2">
                Editorial Information
            </span>

            <h2>
                <?php echo ($sources || $official_ref) ? 'Useful information, clearly sourced.' : 'About this guide'; ?>
            </h2>

            <p>
                This destination guide is maintained to help travellers
                understand the place, plan their journey and find
                relevant local information.
            </p>

        </div>

        <div class="editorial-meta">

            <p>
                <strong>Content Team:</strong>
                <?php echo esc_html($author); ?>
            </p>

            <?php if ($reviewer): ?>

                <p>
                    <strong>Reviewed By:</strong>
                    <?php echo esc_html($reviewer); ?>
                </p>

            <?php endif; ?>

            <p><?php echo esc_html(himachal_updated_line()); ?></p>

            <?php if ($has_content($sources)): ?>

                <p>
                    <strong>Sources:</strong>
                    <?php echo esc_html($sources); ?>
                </p>

            <?php endif; ?>

            <?php if ($official_ref && wp_http_validate_url($official_ref)): ?>

                <p>
                    <strong>Reference:</strong>

                    <a
                        href="<?php echo esc_url($official_ref); ?>"
                        target="_blank"
                        rel="nofollow noopener noreferrer"
                    >
                        View reference source ↗
                    </a>

                </p>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php endwhile; ?>

</main>

<?php get_footer(); ?>
