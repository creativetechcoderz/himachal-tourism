<?php if(!defined('ABSPATH')) exit; get_header(); ?>
<main id="main">
<section class="destination-hero" style="background:linear-gradient(125deg,#173d2b,#557a63)">
<div class="container destination-hero-inner"><div class="destination-hero-copy">
<?php himachal_breadcrumbs(); ?>
<div class="eyebrow-pill"><span></span> Himachal News</div>
<h1><?php the_title(); ?></h1>
<p><?php echo esc_html(get_post_meta(get_the_ID(),'news_summary',true) ?: wp_trim_words(wp_strip_all_tags(get_the_excerpt()),35,'…')); ?></p>
</div></div></section>
<section class="section-v2"><div class="container"><article class="destination-two-col"><div><div class="destination-label">NEWS DETAILS</div><p style="font-size:12px;color:var(--muted);margin-top:12px"><?php echo esc_html(get_the_date('d M Y')); ?></p></div><div>
<div class="destination-lead"><?php the_content(); ?></div>
<?php $source=get_post_meta(get_the_ID(),'news_source',true); $url=get_post_meta(get_the_ID(),'news_source_url',true); $loc=get_post_meta(get_the_ID(),'news_location',true); ?>
<div class="destination-practical" style="margin-top:35px">
<?php if($source): ?><div><h3>Source</h3><p><?php if($url): ?><a href="<?php echo esc_url($url); ?>" target="_blank" rel="nofollow noopener noreferrer"><?php echo esc_html($source); ?> ↗</a><?php else: echo esc_html($source); endif; ?></p></div><?php endif; ?>
<?php if($loc): ?><div><h3>Location</h3><p><?php echo esc_html($loc); ?></p></div><?php endif; ?>
</div>
</div></article></div></section>
</main><?php get_footer(); ?>