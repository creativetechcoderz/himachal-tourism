<?php
/**
 * Himachal Tourism - Blog archive
 * Uses the WordPress main query so archive pagination and SEO plugins continue to work.
 */
get_header();

$paged = max(1, (int) get_query_var('paged'));
$featured_post_id = 0;
$hero_image = himachal_share_image()['url'] ?? '';
?>

<main id="main" class="site-main ht-blog-archive">

    <section class="ht-blog-hero" style="--ht-blog-hero-image:url('<?php echo esc_url($hero_image); ?>');">
        <div class="ht-blog-hero-shade"></div>
        <div class="container ht-blog-hero-inner">
            <div class="ht-blog-eyebrow"><span aria-hidden="true">✦</span> Himachal Journal</div>
            <h1><?php echo (is_category() || is_tag() || is_tax()) ? esc_html(single_term_title('', false)) : esc_html(himachal_opt('ht_blog_title')); ?></h1>
            <p><?php echo esc_html(wp_strip_all_tags((is_category() || is_tag() || is_tax()) ? term_description() : '') ?: himachal_opt('ht_blog_intro')); ?></p>
            <a class="ht-blog-button" href="#ht-latest-stories">Explore travel stories <span aria-hidden="true">↓</span></a>
        </div>
    </section>

    <section class="ht-blog-intro section">
        <div class="container ht-blog-intro-grid">
            <div>
                <span class="ht-blog-kicker">Stories from the mountains</span>
                <h2>Travel deeper. Discover more.</h2>
            </div>
            <div>
                <p>From high-altitude journeys and scenic road trips to regional food and village life, our journal brings together useful information and a closer look at the places and people that make Himachal special.</p>
                <a class="ht-blog-text-link" href="<?php echo esc_url(home_url('/districts/')); ?>">Explore all 12 districts <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

    <?php if (have_posts()) : ?>

        <?php if (1 === $paged && have_posts()) : ?>
            <?php the_post(); $featured_post_id = get_the_ID(); ?>
            <section class="ht-blog-featured-section">
                <div class="container">
                    <div class="ht-blog-section-heading">
                        <div>
                            <span class="ht-blog-kicker">Start here</span>
                            <h2>Featured travel story</h2>
                        </div>
                        <span class="ht-blog-heading-note">A good place to begin your journey</span>
                    </div>

                    <article class="ht-blog-featured">
                        <a class="ht-blog-featured-image" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(sprintf('Read %s', get_the_title())); ?>">
                            <?php if (has_post_thumbnail()) : ?>
                                <?php the_post_thumbnail('large', array('loading' => 'eager', 'decoding' => 'async')); ?>
                            <?php else : ?>
                                <span class="ht-blog-image-fallback">Explore Himachal Pradesh</span>
                            <?php endif; ?>
                        </a>
                        <div class="ht-blog-featured-copy">
                            <span class="ht-blog-kicker">Editor's pick</span>
                            <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                            <p><?php echo esc_html(wp_trim_words(get_the_excerpt(), 34, '…')); ?></p>
                            <div class="ht-blog-meta">
                                <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date(get_option('date_format'))); ?></time>
                                <span><?php echo esc_html(max(1, (int) ceil(str_word_count(wp_strip_all_tags(get_post_field('post_content', get_the_ID()))) / 200)) . ' min read'); ?></span>
                            </div>
                            <a class="ht-blog-read-link" href="<?php the_permalink(); ?>">Read the story <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                </div>
            </section>
        <?php endif; ?>

        <section class="ht-blog-interests section">
            <div class="container">
                <div class="ht-blog-section-heading">
                    <div>
                        <span class="ht-blog-kicker">Find your inspiration</span>
                        <h2>Explore by interest</h2>
                    </div>
                    <p>Choose a starting point for planning your Himachal journey.</p>
                </div>
                <div class="ht-blog-interest-grid">
                    <a href="<?php echo esc_url(home_url('/travel-guides/')); ?>" class="ht-blog-interest-card">
                        <span class="ht-blog-interest-number">01</span>
                        <span class="ht-blog-interest-icon" aria-hidden="true">⌖</span>
                        <strong>Travel Guides</strong>
                        <span>Plan routes, seasons and stays</span>
                        <b aria-hidden="true">↗</b>
                    </a>
                    <a href="<?php echo esc_url(home_url('/districts/')); ?>" class="ht-blog-interest-card">
                        <span class="ht-blog-interest-number">02</span>
                        <span class="ht-blog-interest-icon" aria-hidden="true">⌂</span>
                        <strong>District Stories</strong>
                        <span>Discover all 12 districts</span>
                        <b aria-hidden="true">↗</b>
                    </a>
                    <a href="<?php echo esc_url(home_url('/destinations/')); ?>" class="ht-blog-interest-card">
                        <span class="ht-blog-interest-number">03</span>
                        <span class="ht-blog-interest-icon" aria-hidden="true">◈</span>
                        <strong>Destinations</strong>
                        <span>Find places worth exploring</span>
                        <b aria-hidden="true">↗</b>
                    </a>
                    <a href="<?php echo esc_url(get_post_type_archive_link('activity') ?: home_url('/things-to-do/')); ?>" class="ht-blog-interest-card">
                        <span class="ht-blog-interest-number">04</span>
                        <span class="ht-blog-interest-icon" aria-hidden="true">✧</span>
                        <strong>Things to Do</strong>
                        <span>Explore experiences and activities</span>
                        <b aria-hidden="true">↗</b>
                    </a>
                </div>
            </div>
        </section>

        <section class="ht-blog-latest section" id="ht-latest-stories">
            <div class="container">
                <div class="ht-blog-section-heading">
                    <div>
                        <span class="ht-blog-kicker">The latest from our journal</span>
                        <h2>Latest travel stories</h2>
                    </div>
                    <p>Useful ideas and local perspectives for a more informed trip.</p>
                </div>

                <div class="ht-blog-card-grid">
                    <?php
                    $story_number = (1 === $paged && $featured_post_id) ? 1 : 0;
                    while (have_posts()) :
                        the_post();
                        if (get_the_ID() === $featured_post_id) {
                            continue;
                        }
                        $story_number++;
                        ?>
                        <article <?php post_class('ht-blog-story-card'); ?>>
                            <a class="ht-blog-story-image" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(sprintf('Read %s', get_the_title())); ?>">
                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('large', array('loading' => 'lazy', 'decoding' => 'async')); ?>
                                <?php else : ?>
                                    <span class="ht-blog-image-fallback">Himachal Pradesh</span>
                                <?php endif; ?>
                                <span class="ht-blog-story-number"><?php echo esc_html(str_pad((string) $story_number, 2, '0', STR_PAD_LEFT)); ?></span>
                            </a>
                            <div class="ht-blog-story-copy">
                                <span class="ht-blog-story-date"><?php echo esc_html(get_the_date(get_option('date_format'))); ?></span>
                                <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                                <p><?php echo esc_html(wp_trim_words(get_the_excerpt(), 23, '…')); ?></p>
                                <a class="ht-blog-read-link" href="<?php the_permalink(); ?>">Read story <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>

                <nav class="ht-blog-pagination" aria-label="Blog pages">
                    <?php
                    the_posts_pagination(array(
                        'mid_size'  => 1,
                        'prev_text' => '← Previous',
                        'next_text' => 'Next →',
                    ));
                    ?>
                </nav>
            </div>
        </section>

    <?php else : ?>
        <section class="section">
            <div class="container">
                <div class="ht-blog-empty">
                    <h2>New stories are on the way</h2>
                    <p>Please check back soon for travel guides and stories from Himachal Pradesh.</p>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="ht-blog-explore section">
        <div class="container">
            <div class="ht-blog-explore-panel">
                <div>
                    <span class="ht-blog-kicker">Your journey starts here</span>
                    <h2>There is more to Himachal than one destination.</h2>
                    <p>Explore its districts, discover lesser-known places and plan your journey with practical information from across the state.</p>
                    <div class="ht-blog-explore-links">
                        <a href="<?php echo esc_url(home_url('/districts/')); ?>">Explore districts <span aria-hidden="true">→</span></a>
                        <a href="<?php echo esc_url(home_url('/destinations/')); ?>">Browse destinations <span aria-hidden="true">→</span></a>
                        <a href="<?php echo esc_url(home_url('/travel-guides/')); ?>">Read travel guides <span aria-hidden="true">→</span></a>
                    </div>
                </div>
                <div class="ht-blog-explore-image" role="img" aria-label="Mountain landscape in Himachal Pradesh"></div>
            </div>
            <p class="ht-blog-disclaimer">Himachal Tourism is an independent travel information resource and is not an official government tourism website. Travel conditions can change, so check local advisories before departure.</p>
        </div>
    </section>

</main>

<?php get_footer(); ?>
