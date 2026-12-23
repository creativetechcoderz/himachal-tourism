
<?php
/**
 * Himachal Tourism - Main Blog Template
 */
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$blog_posts = new WP_Query([
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => 9,
    'paged'               => max(1, get_query_var('paged')),
    'ignore_sticky_posts' => true,
]);

$blog_categories = get_categories([
    'taxonomy'   => 'category',
    'hide_empty' => true,
    'number'     => 8,
]);
?>

<style>
.ht-blog-page {
    color: #26352c;
    background: #fff;
}
.ht-blog-container {
    width: min(1160px, 92%);
    margin: 0 auto;
}
.ht-blog-hero {
    padding: 90px 20px;
    color: #fff;
    text-align: center;
    background: linear-gradient(120deg, #173f2b, #356b48);
}
.ht-blog-hero .ht-blog-container {
    max-width: 850px;
}
.ht-blog-kicker {
    color: #e5c77a;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
}
.ht-blog-hero h1 {
    margin: 12px 0;
    color: #fff;
    font-size: clamp(34px, 5vw, 54px);
    line-height: 1.15;
}
.ht-blog-hero p {
    margin: 15px auto 0;
    color: #edf5ef;
    font-size: 17px;
    line-height: 1.8;
}
.ht-blog-section {
    padding: 55px 0;
}
.ht-blog-section-title {
    margin: 0 0 12px;
    color: #204b32;
    font-size: 30px;
}
.ht-blog-section-intro {
    margin: 0 0 28px;
    color: #657168;
    line-height: 1.7;
}
.ht-blog-featured {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    overflow: hidden;
    border: 1px solid #e5ebe6;
    border-radius: 16px;
    background: #f7faf7;
}
.ht-blog-featured-image {
    min-height: 330px;
}
.ht-blog-featured-image img {
    width: 100%;
    height: 100%;
    min-height: 330px;
    object-fit: cover;
    display: block;
}
.ht-blog-featured-content {
    align-self: center;
    padding: 35px;
}
.ht-blog-label {
    color: #56805e;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}
.ht-blog-featured-content h2 {
    margin: 12px 0;
    font-size: 28px;
    line-height: 1.35;
}
.ht-blog-featured-content h2 a,
.ht-blog-card h3 a {
    color: #244a32;
    text-decoration: none;
}
.ht-blog-featured-content p,
.ht-blog-card p {
    color: #657168;
    line-height: 1.75;
}
.ht-blog-link {
    display: inline-block;
    margin-top: 12px;
    color: #28613d;
    font-weight: 700;
    text-decoration: none;
}
.ht-blog-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 25px;
}
.ht-blog-card {
    overflow: hidden;
    border: 1px solid #e6ebe7;
    border-radius: 13px;
    background: #fff;
    transition: transform .2s ease, box-shadow .2s ease;
}
.ht-blog-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 28px rgba(25, 65, 39, .09);
}
.ht-blog-card-image {
    display: block;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    background: #edf2ed;
}
.ht-blog-card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.ht-blog-card-content {
    padding: 22px;
}
.ht-blog-card h3 {
    margin: 10px 0;
    font-size: 20px;
    line-height: 1.45;
}
.ht-blog-meta {
    color: #778278;
    font-size: 13px;
}
.ht-blog-categories {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.ht-blog-category {
    display: inline-block;
    padding: 11px 18px;
    border: 1px solid #dce8de;
    border-radius: 30px;
    color: #315d3c;
    background: #f6faf6;
    text-decoration: none;
    font-size: 14px;
}
.ht-blog-category:hover {
    color: #fff;
    background: #315d3c;
}
.ht-blog-pagination {
    margin-top: 40px;
    text-align: center;
}
.ht-blog-pagination .page-numbers {
    display: inline-block;
    margin: 4px;
    padding: 9px 14px;
    border: 1px solid #dce5dd;
    border-radius: 6px;
    color: #315d3c;
    text-decoration: none;
}
.ht-blog-pagination .current {
    color: #fff;
    background: #315d3c;
}
.ht-blog-cta {
    padding: 55px 20px;
    color: #fff;
    text-align: center;
    background: #214b32;
}
.ht-blog-cta h2 {
    margin: 0 0 12px;
    color: #fff;
    font-size: 30px;
}
.ht-blog-cta p {
    color: #e5eee7;
    line-height: 1.7;
}
.ht-blog-cta a {
    display: inline-block;
    margin-top: 12px;
    padding: 13px 23px;
    border-radius: 6px;
    color: #244a32;
    background: #e5c77a;
    font-weight: 700;
    text-decoration: none;
}
.ht-blog-empty {
    padding: 35px;
    text-align: center;
    background: #f6faf6;
    border-radius: 12px;
}
@media (max-width: 800px) {
    .ht-blog-featured {
        grid-template-columns: 1fr;
    }
    .ht-blog-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 560px) {
    .ht-blog-hero {
        padding: 65px 15px;
    }
    .ht-blog-section {
        padding: 38px 0;
    }
    .ht-blog-grid {
        grid-template-columns: 1fr;
    }
    .ht-blog-featured-content {
        padding: 24px;
    }
    .ht-blog-featured-content h2 {
        font-size: 23px;
    }
}
</style>

<main id="main" class="site-main ht-blog-page">

    <section class="ht-blog-hero">
        <div class="ht-blog-container">
            <span class="ht-blog-kicker">Discover Himachal Pradesh</span>
            <h1><?php echo esc_html(himachal_opt('ht_blog_title')); ?></h1>
            <p><?php echo esc_html(himachal_opt('ht_blog_intro')); ?></p>
        </div>
    </section>

    <div class="ht-blog-container">

        <?php if ($blog_posts->have_posts()) : ?>

            <?php
            $blog_posts->the_post();
            ?>

            <section class="ht-blog-section">
                <span class="ht-blog-label">Featured Travel Story</span>

                <div class="ht-blog-featured">

                    <a class="ht-blog-featured-image"
                       href="<?php echo esc_url(get_permalink()); ?>"
                       aria-label="<?php echo esc_attr(get_the_title()); ?>">
                        <?php if (has_post_thumbnail()) : ?>
                            <?php the_post_thumbnail('large'); ?>
                        <?php endif; ?>
                    </a>

                    <div class="ht-blog-featured-content">
                        <span class="ht-blog-label">
                            <?php echo esc_html(get_the_date()); ?>
                        </span>

                        <h2>
                            <a href="<?php echo esc_url(get_permalink()); ?>">
                                <?php the_title(); ?>
                            </a>
                        </h2>

                        <p>
                            <?php echo esc_html(wp_trim_words(
                                get_the_excerpt(),
                                35
                            )); ?>
                        </p>

                        <a class="ht-blog-link"
                           href="<?php echo esc_url(get_permalink()); ?>">
                            Read the Travel Guide →
                        </a>
                    </div>

                </div>
            </section>

            <section class="ht-blog-section">
                <h2 class="ht-blog-section-title">Latest Travel Stories</h2>
                <p class="ht-blog-section-intro">
                    Explore practical travel advice, local culture,
                    destinations and experiences from across Himachal.
                </p>

                <div class="ht-blog-grid">

                    <?php while ($blog_posts->have_posts()) : $blog_posts->the_post(); ?>

                        <article class="ht-blog-card">

                            <a class="ht-blog-card-image"
                               href="<?php echo esc_url(get_permalink()); ?>"
                               aria-label="<?php echo esc_attr(get_the_title()); ?>">
                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('large'); ?>
                                <?php endif; ?>
                            </a>

                            <div class="ht-blog-card-content">

                                <div class="ht-blog-meta">
                                    <?php echo esc_html(get_the_date()); ?>
                                </div>

                                <h3>
                                    <a href="<?php echo esc_url(get_permalink()); ?>">
                                        <?php the_title(); ?>
                                    </a>
                                </h3>

                                <p>
                                    <?php echo esc_html(wp_trim_words(
                                        get_the_excerpt(),
                                        24
                                    )); ?>
                                </p>

                                <a class="ht-blog-link"
                                   href="<?php echo esc_url(get_permalink()); ?>">
                                    Read More →
                                </a>

                            </div>
                        </article>

                    <?php endwhile; ?>

                </div>

                <nav class="ht-blog-pagination" aria-label="Blog pages">
                    <?php
                    echo wp_kses_post(paginate_links([
                        'total'     => $blog_posts->max_num_pages,
                        'current'   => max(1, get_query_var('paged')),
                        'prev_text' => '← Previous',
                        'next_text' => 'Next →',
                    ]));
                    ?>
                </nav>

            </section>

            <?php wp_reset_postdata(); ?>

        <?php else : ?>

            <section class="ht-blog-section">
                <div class="ht-blog-empty">
                    <h2>No articles available yet</h2>
                    <p>Please check back soon for Himachal travel guides and stories.</p>
                </div>
            </section>

        <?php endif; ?>

        <?php if (!empty($blog_categories)) : ?>
            <section class="ht-blog-section">
                <h2 class="ht-blog-section-title">Explore Blog by Interest</h2>
                <p class="ht-blog-section-intro">
                    Find stories based on the kind of Himachal experience
                    you are looking for.
                </p>

                <div class="ht-blog-categories">
                    <?php foreach ($blog_categories as $category) : ?>
                        <a class="ht-blog-category"
                           href="<?php echo esc_url(get_category_link($category->term_id)); ?>">
                            <?php echo esc_html($category->name); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

    </div>

    <section class="ht-blog-cta">
        <div class="ht-blog-container">
            <h2>Ready to Explore Himachal Pradesh?</h2>
            <p>
                Discover beautiful destinations, mountain villages,
                local culture and travel experiences across Himachal.
            </p>
            <a href="<?php echo esc_url(home_url('/districts/')); ?>">
                Explore Himachal →
            </a>
        </div>
    </section>

</main>

<?php get_footer(); ?>
