<?php if (!defined('ABSPATH')) exit; ?><!doctype html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?>><?php wp_body_open(); ?><a class="ht-skip" href="#main">Skip to content</a>
<div class="top-strip" id="top"><div class="container top-strip-inner"><span><?php echo esc_html(himachal_opt('ht_topstrip_left')); ?></span><span><?php echo esc_html(himachal_opt('ht_topstrip_right')); ?></span></div></div>
<header class="site-header"><div class="container header-inner">
<a class="site-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Himachal Tourism home"><?php if(has_custom_logo()){the_custom_logo();}else{ ?><img src="<?php echo esc_url(get_template_directory_uri().'/assets/images/logo.webp'); ?>" alt="Himachal Tourism" width="360" height="85"><?php } ?></a>
<nav class="main-nav" id="primary-nav" aria-label="Primary navigation"><ul><?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'items_wrap'=>'%3$s','fallback_cb'=>'himachal_primary_menu_fallback']) ?></ul>
<form class="main-nav-search" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get"><input type="search" name="s" placeholder="Search places, districts, guides" aria-label="Search"><button class="btn btn-gold" type="submit">Search</button></form>
<p class="main-nav-note"><?php echo esc_html(himachal_opt('ht_topstrip_right')); ?></p></nav>
<div class="header-actions"><button class="search-button" type="button" aria-label="Search" aria-controls="site-search" aria-expanded="false">⌕</button><button class="menu-toggle" type="button" aria-label="Open menu" aria-controls="primary-nav" aria-expanded="false"><span class="menu-bars" aria-hidden="true"><i></i><i></i><i></i></span></button></div></div>
<?php
$ht_news_items = array();
$ht_ticker_label = 'Himachal News';
$ht_ticker_url = get_post_type_archive_link('himachal_news');
if(himachal_opt('ht_ticker_on')):
$ht_news = new WP_Query(array('post_type'=>'himachal_news','post_status'=>'publish','posts_per_page'=>2,'no_found_rows'=>true,'ignore_sticky_posts'=>true));
if($ht_news->have_posts()):
  while($ht_news->have_posts()): $ht_news->the_post();
    $ht_news_items[] = array('title'=>wp_trim_words(get_the_title(),14,'…'),'date'=>get_the_date('d M Y'),'url'=>get_permalink());
  endwhile;
  wp_reset_postdata();
  // Guides that stay useful, so every page links to them rather than to short-lived round-ups.
  foreach(array('himachal-road-status'=>'Road and pass status','how-to-reach-himachal-pradesh'=>'How to reach Himachal','best-time-to-visit-himachal-pradesh'=>'Best time to visit') as $ht_slug=>$ht_label){
    $ht_guide = get_page_by_path($ht_slug, OBJECT, 'travel_guide');
    if($ht_guide && $ht_guide->post_status==='publish') $ht_news_items[] = array('title'=>$ht_label,'date'=>'Guide','url'=>get_permalink($ht_guide));
  }
else:
  // No news published yet: show the latest blog stories, labelled as stories rather than news.
  $ht_blog_page = (int) get_option('page_for_posts');
  $ht_ticker_label = 'Travel Stories';
  $ht_ticker_url = $ht_blog_page ? get_permalink($ht_blog_page) : home_url('/blog/');
  foreach(get_posts(array('post_type'=>'post','post_status'=>'publish','posts_per_page'=>5)) as $ht_story){
    $ht_news_items[] = array('title'=>wp_trim_words(get_the_title($ht_story),14,'…'),'date'=>get_the_date('d M Y',$ht_story),'url'=>get_permalink($ht_story));
  }
endif;
endif;
?>
<?php if($ht_news_items): ?><div class="news-ticker" role="region" aria-label="<?php echo esc_attr($ht_ticker_label); ?>"><div class="container news-ticker-inner"><a class="news-ticker-label" href="<?php echo esc_url($ht_ticker_url); ?>"><span class="news-dot"></span> <?php echo esc_html($ht_ticker_label); ?></a><div class="news-ticker-viewport"><div class="news-ticker-track">
  <div class="news-ticker-items">
  <?php foreach($ht_news_items as $item): ?><a class="news-ticker-item" href="<?php echo esc_url($item['url']); ?>"><strong><?php echo esc_html($item['title']); ?></strong><span><?php echo esc_html($item['date']); ?></span></a><?php endforeach; ?>
  </div>
  <div class="news-ticker-items" aria-hidden="true">
  <?php foreach($ht_news_items as $item): ?><a class="news-ticker-item" tabindex="-1" href="<?php echo esc_url($item['url']); ?>"><strong><?php echo esc_html($item['title']); ?></strong><span><?php echo esc_html($item['date']); ?></span></a><?php endforeach; ?>
  </div>
</div></div></div></div><?php endif; ?>
<div id="site-search" class="site-search"><div class="container"><form class="search-form" action="<?php echo esc_url(home_url('/')); ?>" method="get"><input type="search" name="s" placeholder="Search districts, destinations, activities..." aria-label="Search"><button class="btn btn-primary">Search</button></form></div></div></header>
