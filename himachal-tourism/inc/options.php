<?php
/** Appearance > Customize settings. */
if (!defined('ABSPATH')) exit;

function himachal_option_defaults(){
  return array(
    'ht_topstrip_left'=>'Explore Himachal Pradesh · District by district',
    'ht_topstrip_right'=>'Dev Bhoomi · Land of Gods',
    'ht_ticker_on'=>1,
    'ht_footer_about'=>'Discover Himachal Pradesh through its districts, destinations, culture, adventure and travel guides.',
    'ht_footer_disclaimer'=>'himachal-tourism.com is an independent travel information website. It is not an official government website and is not affiliated with the Government of Himachal Pradesh or its tourism department.',
    'ht_popular'=>'manali, shimla, dharamshala, spiti-valley, kasol, bir-billing',
    'ht_share_image'=>0,
    'ht_help_numbers'=>"112 | Any emergency\n108 | Ambulance\n1077 | District emergency centre",
    'ht_activity_notice'=>'Paragliding, river rafting and water sports stop across Himachal every year from 15 July to 15 September because of the monsoon.',
    'ht_blog_title'=>'Himachal Tourism Blog',
    'ht_blog_intro'=>'Thoughtful travel guides, local stories and practical tips to help you explore Himachal Pradesh with confidence and care.',

    'ht_district_h1'=>'Explore Himachal by District',
    'ht_district_intro'=>'Discover all 12 districts with practical information about places, culture, food, activities, travel tips and nearby attractions.',
    'ht_district_tags'=>'Dhauladhar, High Himalaya, Valleys & Lakes, Heritage & Culture, Adventure, Slow Travel',
    'ht_district_seo_title'=>'Himachal Pradesh Districts: 12 District Travel Guides',
    'ht_district_seo_desc'=>'Compare all 12 districts of Himachal Pradesh, from Kangra and Kullu to Kinnaur and Spiti, with places to visit, best seasons and travel tips.',

    'ht_destination_h1'=>'Destinations across Himachal Pradesh',
    'ht_destination_intro'=>'Choose a destination that matches your pace, from lively hill towns to high valleys, heritage places and quiet mountain escapes.',
    'ht_destination_tags'=>'Hill Towns, Valleys, Heritage, Lakes & Meadows, High Himalaya, Quiet Escapes',
    'ht_destination_seo_title'=>'Places to Visit in Himachal Pradesh | Destination Guides',
    'ht_destination_seo_desc'=>'Browse Himachal Pradesh destinations including Manali, Shimla, Dharamshala, Spiti and Kasol, with best time to visit, how to reach and travel tips.',

    'ht_activity_h1'=>'Things to Do in Himachal Pradesh',
    'ht_activity_intro'=>'Adventure, nature, culture, food, spirituality and slower experiences across the state.',
    'ht_activity_tags'=>'Adventure, Nature, Culture, Food, Spiritual, Slow Travel',
    'ht_activity_seo_title'=>'Things to Do in Himachal Pradesh | Activities & Tips',
    'ht_activity_seo_desc'=>'Plan trekking, paragliding, rafting, camping, skiing, temple visits and village stays in Himachal Pradesh, with season and safety advice.',

    'ht_travel_guide_h1'=>'Himachal Travel Guides',
    'ht_travel_guide_intro'=>'Practical planning pages designed to answer the questions travellers actually ask before a mountain trip.',
    'ht_travel_guide_tags'=>'First Trips, Road Trips, Seasons, Food, Responsible Travel, Planning',
    'ht_travel_guide_seo_title'=>'Himachal Travel Guides: Routes, Seasons & Safety',
    'ht_travel_guide_seo_desc'=>'Practical Himachal Pradesh travel guides on the best time to visit, how to reach, road trips, safety, first visits and responsible tourism.',

    'ht_himachal_news_h1'=>'Himachal News',
    'ht_himachal_news_intro'=>'Tourism, road, weather and event updates that can affect a trip to Himachal Pradesh.',
    'ht_himachal_news_seo_title'=>'Himachal News: Tourism & Travel Updates',
    'ht_himachal_news_seo_desc'=>'Tourism, road, weather and event updates for travellers planning a trip to Himachal Pradesh.',
  );
}

/** Saved value, or the default if it was never saved. An emptied field stays empty. */
function himachal_opt($key){
  $d=himachal_option_defaults();
  return get_theme_mod($key,$d[$key] ?? '');
}

function himachal_customize_options($c){
  $d=himachal_option_defaults();
  $c->add_panel('himachal_panel',array('title'=>'Himachal Tourism: Pages & SEO','priority'=>31));
  $sections=array(
    'ht_general'=>array('Header, footer & homepage',array(
      'ht_topstrip_left'=>array('Top strip, left text','text'),
      'ht_topstrip_right'=>array('Top strip, right text','text'),
      'ht_ticker_on'=>array('Show the news / stories ticker','checkbox'),
      'ht_popular'=>array('Popular destinations','text','Page slugs separated by commas, in display order. Used on the homepage and in the footer.'),
      'ht_help_numbers'=>array('Help numbers beside guides','textarea','One per line: number | description. Empty this to hide the box.'),
      'ht_footer_about'=>array('Footer introduction','textarea'),
      'ht_footer_disclaimer'=>array('Footer disclaimer','textarea'),
    )),
    'ht_blog'=>array('Blog page',array(
      'ht_blog_title'=>array('Heading','text'),
      'ht_blog_intro'=>array('Introduction','textarea'),
    )),
  );
  foreach(array('district'=>'Districts page','destination'=>'Destinations page','activity'=>'Things to Do page','travel_guide'=>'Travel Guides page','himachal_news'=>'News page') as $t=>$label){
    $f=array(
      "ht_{$t}_h1"=>array('Heading','text'),
      "ht_{$t}_intro"=>array('Introduction','textarea'),
      "ht_{$t}_tags"=>array('Tags, separated by commas','text'),
      "ht_{$t}_seo_title"=>array('SEO title','text','Shown in Google and the browser tab. Empty this to use your SEO plugin\'s title.'),
      "ht_{$t}_seo_desc"=>array('SEO description','textarea','Used only when your SEO plugin has no description for this page.'),
    );
    if($t==='activity') $f['ht_activity_notice']=array('Season notice','textarea','Shown above the season calendar. Empty this to hide it.');
    if(!isset($d["ht_{$t}_tags"])) unset($f["ht_{$t}_tags"]);
    $sections["ht_archive_$t"]=array($label,$f);
  }
  foreach($sections as $id=>$s){
    $c->add_section($id,array('title'=>$s[0],'panel'=>'himachal_panel'));
    foreach($s[1] as $key=>$f){
      $san=$f[1]==='checkbox' ? 'absint' : ($f[1]==='textarea' ? 'sanitize_textarea_field' : 'sanitize_text_field');
      $c->add_setting($key,array('default'=>$d[$key],'sanitize_callback'=>$san));
      $c->add_control($key,array('label'=>$f[0],'section'=>$id,'type'=>$f[1],'description'=>$f[2] ?? ''));
    }
  }
  $c->add_setting('ht_share_image',array('default'=>0,'sanitize_callback'=>'absint'));
  $c->add_control(new WP_Customize_Media_Control($c,'ht_share_image',array('label'=>'Default share image','description'=>'Used on WhatsApp and Facebook when a page has no featured image. Best size: 1200 × 630.','section'=>'ht_general','mime_type'=>'image')));
}
add_action('customize_register','himachal_customize_options',20);

/** IDs for "Popular" lists, topped up with the newest guides if a slug is missing. */
function himachal_popular_ids($limit){
  $ids=himachal_ids_from_slugs(himachal_opt('ht_popular'));
  if(count($ids)<$limit) $ids=array_merge($ids,get_posts(array('post_type'=>'destination','post_status'=>'publish','posts_per_page'=>$limit-count($ids),'post__not_in'=>$ids ?: array(0),'fields'=>'ids','no_found_rows'=>true)));
  return array_slice($ids,0,$limit);
}
