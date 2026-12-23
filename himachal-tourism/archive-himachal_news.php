<?php
/**
 * Himachal News archive.
 * While no news is published, it points readers to the travel updates page and recent stories.
 */
if (!defined('ABSPATH')) exit;
get_header();

$ht_updates_page = get_page_by_path('news');
$ht_updates_url  = ($ht_updates_page && $ht_updates_page->post_status === 'publish') ? get_permalink($ht_updates_page) : '';
$ht_has_news     = have_posts();
$ht_list         = $ht_has_news ? $GLOBALS['wp_query'] : new WP_Query(array(
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => 3,
    'no_found_rows'       => true,
    'ignore_sticky_posts' => true,
));
?>
<main id="main" class="site-main ht-blog-archive ht-news-archive">

    <section class="listing-hero-v8"><div class="container"><div class="listing-hero-grid">
        <div>
            <div class="listing-kicker-v8"><span>✦</span><span class="kicker-v2">Travel updates</span></div>
            <h1><?php echo esc_html(himachal_opt('ht_himachal_news_h1')); ?></h1>
            <p class="lead"><?php echo esc_html(himachal_opt('ht_himachal_news_intro')); ?></p>
        </div>
        <div class="listing-stat-v8"><strong>Check before you go</strong><small>Conditions in the mountains change quickly. Confirm with local authorities before you travel.</small></div>
    </div></div></section>

    <section class="section"><div class="container">

        <?php if (!$ht_has_news) : ?>
            <div class="ht-news-note">
                <h2>No news updates right now</h2>
                <?php if ($ht_updates_url) : ?>
                    <p>For road, weather and permit checks, start with our travel updates page. It links to official sources.</p>
                    <a class="ht-blog-text-link" href="<?php echo esc_url($ht_updates_url); ?>">Go to travel updates <span aria-hidden="true">→</span></a>
                <?php else : ?>
                    <p>Check road, weather and permit information with local authorities before you travel.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($ht_list->have_posts()) : ?>
            <div class="ht-blog-section-heading"><div>
                <span class="ht-blog-kicker"><?php echo $ht_has_news ? 'Latest' : 'From the blog'; ?></span>
                <h2><?php echo $ht_has_news ? 'Latest updates' : 'Recent travel stories'; ?></h2>
            </div></div>

            <div class="ht-blog-card-grid">
            <?php while ($ht_list->have_posts()) : $ht_list->the_post();
                $ht_summary = $ht_has_news ? get_post_meta(get_the_ID(), 'news_summary', true) : '';
                $ht_source  = $ht_has_news ? get_post_meta(get_the_ID(), 'news_source', true) : '';
                ?>
                <article class="ht-blog-story-card">
                    <?php if (has_post_thumbnail()) : ?>
                        <a class="ht-blog-story-image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('large', array('loading' => 'lazy', 'decoding' => 'async')); ?></a>
                    <?php endif; ?>
                    <div class="ht-blog-story-copy">
                        <span class="ht-blog-story-date"><?php echo esc_html(get_the_date()); ?><?php if ($ht_source) echo ' · ' . esc_html($ht_source); ?></span>
                        <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                        <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags($ht_summary ?: get_the_excerpt()), 24, '…')); ?></p>
                        <a class="ht-blog-read-link" href="<?php the_permalink(); ?>"><?php echo $ht_has_news ? 'Read update' : 'Read story'; ?> <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            <?php endwhile; wp_reset_postdata(); ?>
            </div>

            <?php if ($ht_has_news) : ?>
                <div class="ht-blog-pagination"><?php the_posts_pagination(array('mid_size' => 1, 'prev_text' => '← Previous', 'next_text' => 'Next →')); ?></div>
            <?php endif; ?>
        <?php endif; ?>

    </div></section>
</main>
<?php get_footer(); ?>
