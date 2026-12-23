<?php
/** Search results. Ranking and filters are in inc/search.php. */
if (!defined('ABSPATH')) exit;
get_header();

global $wp_query;
$s      = get_search_query(false);
$type   = himachal_search_type_filter();
$types  = himachal_search_types();
$counts = $s !== '' ? himachal_search_counts($s) : array();
$all    = array_sum($counts);
$paged  = max(1, (int) get_query_var('paged'));
$offset = ($paged - 1) * (int) $wp_query->get('posts_per_page');
$base   = add_query_arg('s', rawurlencode($s), home_url('/'));
?>
<main id="main" class="site-main ht-search">
<section class="listing-hero-v8 ht-search-hero"><div class="container">
    <div class="listing-hero-grid">
        <div>
            <div class="listing-kicker-v8"><span><?php echo esc_html($s !== '' ? $all : '⌕'); ?></span><span class="kicker-v2">Search Himachal</span></div>
            <h1><?php if ($s !== '') : ?>Results for <em>“<?php echo esc_html($s); ?>”</em><?php else : ?>Search the guide<?php endif; ?></h1>
            <p class="lead"><?php
                if ($s === '') echo 'Search districts, destinations, things to do and travel guides.';
                elseif ($all) echo esc_html(sprintf(_n('%d page matches your search.', '%d pages match your search.', $all, 'himachal-tourism'), $all));
                else echo 'Nothing matched. Try a shorter word, a district name or a nearby town.';
            ?></p>
        </div>
        <form class="ht-search-box" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get">
            <label for="ht-search-input">Search again</label>
            <div>
                <input id="ht-search-input" type="search" name="s" value="<?php echo esc_attr($s); ?>" placeholder="Try Kangra, Spiti or trekking" autocomplete="off">
                <button class="btn btn-gold" type="submit">Search</button>
            </div>
        </form>
    </div>
    <?php if (count($counts) > 1) : ?>
    <nav class="ht-search-filters" aria-label="Filter results">
        <a href="<?php echo esc_url($base); ?>"<?php echo $type === '' ? ' aria-current="page"' : ''; ?>>All <b><?php echo (int) $all; ?></b></a>
        <?php foreach ($types as $key => $label) : if (empty($counts[$key])) continue; ?>
            <a href="<?php echo esc_url(add_query_arg('type', $key, $base)); ?>"<?php echo $type === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label[1]); ?> <b><?php echo (int) $counts[$key]; ?></b></a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
</div></section>

<section class="ht-search-results"><div class="container">
<?php if (have_posts()) : ?>
    <h2 class="screen-reader-text"><?php echo esc_html($type ? $types[$type][1] : 'All results'); ?></h2>
    <div class="listing-grid-v8">
    <?php $i = 0; while (have_posts()) : the_post(); $i++; ?>
        <article class="listing-card-v8">
            <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><div class="listing-media-v8">
                <?php if (has_post_thumbnail()) : the_post_thumbnail('medium_large', array('loading' => $i <= 3 ? 'eager' : 'lazy', 'sizes' => '(max-width:560px) 92vw, (max-width:900px) 46vw, 390px', 'alt' => '')); else : ?><div class="listing-fallback-art"><span><?php the_title(); ?></span></div><?php endif; ?>
                <span class="listing-number-v8"><?php echo esc_html(sprintf('%02d', $offset + $i)); ?></span>
            </div></a>
            <div class="listing-body-v8">
                <span class="small-label"><?php echo esc_html(himachal_search_label()); ?></span>
                <h3 class="ht-search-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                <p class="listing-summary-v8"><?php echo esc_html(himachal_excerpt(26)); ?></p>
                <div class="listing-footer-v8"><a href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr('Open ' . get_the_title()); ?>">Open guide →</a></div>
            </div>
        </article>
    <?php endwhile; ?>
    </div>
    <?php if ($wp_query->max_num_pages > 1) : ?>
    <nav class="ht-search-pages" aria-label="Result pages"><?php
        echo wp_kses_post(paginate_links(array('total' => $wp_query->max_num_pages, 'current' => $paged, 'mid_size' => 1, 'prev_text' => '← Previous', 'next_text' => 'Next →')));
    ?></nav>
    <?php endif; ?>
<?php else : ?>
    <div class="ht-search-empty">
        <h2><?php echo $s !== '' ? 'No pages found' : 'What are you looking for?'; ?></h2>
        <p>Search works best with one place name, such as a district, town, lake or pass.</p>
        <?php $popular = himachal_popular_ids(6); if ($popular) : ?>
        <p class="ht-search-empty-label">Popular places</p>
        <div class="ht-search-chips"><?php foreach ($popular as $pid) : ?><a href="<?php echo esc_url(get_permalink($pid)); ?>"><?php echo esc_html(get_the_title($pid)); ?></a><?php endforeach; ?></div>
        <?php endif; ?>
        <p class="ht-search-empty-links">
            <a class="inline-arrow" href="<?php echo esc_url(home_url('/districts/')); ?>">All 12 districts <span>→</span></a>
            <a class="inline-arrow" href="<?php echo esc_url(home_url('/destinations/')); ?>">All destinations <span>→</span></a>
            <a class="inline-arrow" href="<?php echo esc_url(home_url('/travel-guides/')); ?>">Travel guides <span>→</span></a>
        </p>
    </div>
<?php endif; ?>
</div></section>
</main>
<?php get_footer(); ?>
