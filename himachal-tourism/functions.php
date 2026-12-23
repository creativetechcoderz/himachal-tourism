<?php
if (!defined('ABSPATH')) exit;

define('HIMACHAL_THEME_VERSION','9.3.0');

foreach(array('content','options','fields','seo','layout','content-updates','search') as $himachal_file) require_once get_template_directory().'/inc/'.$himachal_file.'.php';

function himachal_setup(){
  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');
  add_theme_support('html5',['search-form','comment-form','comment-list','gallery','caption','style','script']);
  add_theme_support('custom-logo',['height'=>90,'width'=>360,'flex-height'=>true,'flex-width'=>true]);
  register_nav_menus(['primary'=>'Primary Menu','footer'=>'Footer Menu']);
}
add_action('after_setup_theme','himachal_setup');

function himachal_assets(){
  wp_enqueue_style('himachal-style',get_stylesheet_uri(),[],HIMACHAL_THEME_VERSION);
  wp_add_inline_style('himachal-style', ':root{--muted:#596273}.kicker-v2:not(.light),.small-label,.inline-arrow span,.destination-copy .small-label{color:#b84312}.top-strip{color:rgba(255,255,255,.88)}.hero-v2-scroll,.hero-stat-row span,.listing-stat-v8 small{color:rgba(255,255,255,.84)}');
  if(is_singular('district')){
    wp_enqueue_style('himachal-fonts','https://fonts.googleapis.com/css2?family=Noto+Serif:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',[],null);
    wp_enqueue_style('himachal-district',get_template_directory_uri().'/assets/css/district.css',['himachal-style'],HIMACHAL_THEME_VERSION);
  }
  wp_enqueue_script('himachal-main',get_template_directory_uri().'/assets/js/main.js',[],HIMACHAL_THEME_VERSION,true);
}
add_action('wp_enqueue_scripts','himachal_assets');

function himachal_defer_script($tag,$handle,$src){
  if('himachal-main'===$handle && false===strpos($tag,' defer')){
    return '<script src="'.esc_url($src).'" defer></script>';
  }
  return $tag;
}
function himachal_preconnect($urls,$rel){
  if('preconnect'===$rel && is_singular('district')) $urls[]=['href'=>'https://fonts.gstatic.com','crossorigin'];
  return $urls;
}
add_filter('wp_resource_hints','himachal_preconnect',10,2);
add_filter('script_loader_tag','himachal_defer_script',10,3);

function himachal_image_attrs($attr,$attachment,$size){
  $attr['decoding']='async';
  if(empty($attr['alt'])){
    $alt=get_post_meta($attachment->ID,'_wp_attachment_image_alt',true);
    if(!$alt) $alt=get_the_title($attachment->ID);
    if($alt) $attr['alt']=$alt;
  }
  return $attr;
}
add_filter('wp_get_attachment_image_attributes','himachal_image_attrs',10,3);

function himachal_customize($wp_customize){
  $wp_customize->add_section('himachal_options',['title'=>'Himachal Tourism Options','priority'=>30]);
  $wp_customize->add_setting('hero_image',['default'=>'','sanitize_callback'=>'esc_url_raw']);
  $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize,'hero_image',['label'=>'Homepage Hero Image','section'=>'himachal_options']));
  $wp_customize->add_setting('whatsapp_number',['default'=>'','sanitize_callback'=>'sanitize_text_field']);
  $wp_customize->add_control('whatsapp_number',['label'=>'WhatsApp Number','section'=>'himachal_options','type'=>'text','description'=>'Use country code, for example 919876543210']);
  $wp_customize->add_setting('contact_email',['default'=>'','sanitize_callback'=>'sanitize_email']);
  $wp_customize->add_control('contact_email',['label'=>'Contact Email','section'=>'himachal_options','type'=>'email']);
}
add_action('customize_register','himachal_customize');

function himachal_excerpt($length=24){
  $text=wp_strip_all_tags(get_the_excerpt());
  return wp_trim_words($text,$length,'…');
}

/** Number of published items of a post type (0 if the type is missing). */
/** A photo copied from Wikimedia Commons by the content updates (free licence, credited on its page), or 0. */
function himachal_free_image_id($id){ return ($id && get_post_meta($id,'_ht_commons_file',true)) ? (int)$id : 0; }
/** The free main photo of one page, or 0. */
function himachal_page_photo($type,$slug){
  $p=get_page_by_path($slug,OBJECT,$type);
  return $p ? himachal_free_image_id((int)get_post_thumbnail_id($p)) : 0;
}
function himachal_count_published($type){
  if(!post_type_exists($type)) return 0;
  $c=wp_count_posts($type);
  return (int)($c->publish ?? 0);
}

/** Counts for the homepage stat bar, each linking to its listing page. */
function himachal_site_counts(){
  $out=array();
  foreach(array('district'=>'Districts','destination'=>'Destinations','activity'=>'Things to do','travel_guide'=>'Travel guides') as $t=>$label){
    $n=himachal_count_published($t);
    if(!$n) continue;
    $out[$t]=array('n'=>$n,'label'=>$label,'url'=>get_post_type_archive_link($t) ?: home_url('/'));
  }
  if(empty($out['district'])) $out=array('district'=>array('n'=>12,'label'=>'Districts','url'=>home_url('/districts/')))+$out;
  return $out;
}

/** Main menu when no menu is set in Appearance > Menus. Marks the section you are in. */
function himachal_primary_menu_fallback(){
  $blog=(int)get_option('page_for_posts');
  $items=array(
    array('Home',home_url('/'),is_front_page()),
    array('Districts',get_post_type_archive_link('district'),is_post_type_archive('district') || is_singular('district')),
    array('Destinations',get_post_type_archive_link('destination'),is_post_type_archive('destination') || is_singular('destination')),
    array('Things to Do',get_post_type_archive_link('activity'),is_post_type_archive('activity') || is_singular('activity')),
    array('Travel Guide',get_post_type_archive_link('travel_guide'),is_post_type_archive('travel_guide') || is_singular('travel_guide')),
    array('Blog',$blog ? get_permalink($blog) : home_url('/blog/'),!is_front_page() && (is_home() || is_singular('post') || is_category() || is_tag())),
  );
  foreach($items as $i){
    if(!$i[1]) continue;
    echo '<li'.($i[2]?' class="current-menu-item"':'').'><a href="'.esc_url($i[1]).'"'.($i[2]?' aria-current="page"':'').'>'.esc_html($i[0]).'</a></li>';
  }
}

function himachal_breadcrumbs(){
  echo '<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="'.esc_url(home_url('/')).'">Home</a>';
  if(is_singular('district')) echo ' <span>›</span> <a href="'.esc_url(get_post_type_archive_link('district')).'">Districts</a> <span>›</span> '.esc_html(get_the_title());
  elseif(is_singular('destination')) echo ' <span>›</span> <a href="'.esc_url(get_post_type_archive_link('destination')).'">Destinations</a> <span>›</span> '.esc_html(get_the_title());
  elseif(is_singular('activity')) echo ' <span>›</span> <a href="'.esc_url(get_post_type_archive_link('activity')).'">Things to Do</a> <span>›</span> '.esc_html(get_the_title());
  elseif(is_singular('travel_guide')) echo ' <span>›</span> <a href="'.esc_url(get_post_type_archive_link('travel_guide')).'">Travel Guide</a> <span>›</span> '.esc_html(get_the_title());
  elseif(is_singular('himachal_news')) echo ' <span>›</span> <a href="'.esc_url(get_post_type_archive_link('himachal_news')).'">Himachal News</a> <span>›</span> '.esc_html(get_the_title());
  elseif(is_singular()) echo ' <span>›</span> '.esc_html(get_the_title());
  elseif(is_archive()) echo ' <span>›</span> '.esc_html(get_the_archive_title());
  echo '</nav>';
}


function himachal_meta($key){ return get_post_meta(get_the_ID(),$key,true); }

/** Compare district names regardless of case, "&" / "and", or a trailing "District". */
function himachal_district_key($name){
  $name=str_replace('&',' and ',html_entity_decode((string)$name,ENT_QUOTES,'UTF-8'));
  return sanitize_title(preg_replace('/\s+district$/i','',trim($name)));
}

/** Districts for six guides that were published without one. */
function himachal_district_fallbacks(){
  return array(
    'prashar-lake'=>'Mandi',
    'chintpurni'=>'Una',
    'renuka-lake'=>'Sirmaur',
    'naina-devi'=>'Bilaspur',
    'chamba-town'=>'Chamba',
    'baijnath'=>'Kangra',
  );
}

/**
 * District name for a destination.
 * Order: the "District" field, then the assigned region, then a fallback for
 * six guides published without either. Filling in the field always wins.
 */
function himachal_destination_district($post_id=0){
  $post_id=$post_id ?: get_the_ID();
  $district=trim((string)get_post_meta($post_id,'destination_district',true));
  if($district!=='') return $district;
  $terms=taxonomy_exists('district_region') ? get_the_terms($post_id,'district_region') : false;
  if($terms && !is_wp_error($terms)) return $terms[0]->name;
  return himachal_district_fallbacks()[get_post_field('post_name',$post_id)] ?? '';
}

/** IDs of published destinations in a district, in title order. */
function himachal_district_destination_ids($district){
  static $map=null;
  if($map===null){
    $map=array();
    $posts=get_posts(array('post_type'=>'destination','post_status'=>'publish','posts_per_page'=>-1,'orderby'=>'title','order'=>'ASC','no_found_rows'=>true));
    foreach($posts as $p){
      $keys=array(himachal_district_key(himachal_destination_district($p->ID)));
      $terms=taxonomy_exists('district_region') ? get_the_terms($p->ID,'district_region') : false;
      if($terms && !is_wp_error($terms)) foreach($terms as $t) $keys[]=himachal_district_key($t->name);
      foreach(array_unique(array_filter($keys)) as $k) $map[$k][]=$p->ID;
    }
  }
  return $map[himachal_district_key($district)] ?? array();
}

/** Link to a district guide, or an empty string when there is no published guide. */
function himachal_district_url($district){
  $key=himachal_district_key($district);
  if($key==='') return '';
  $page=get_page_by_path($key,OBJECT,'district');
  return ($page && $page->post_status==='publish') ? get_permalink($page) : '';
}

/* -------------------------------------------------------------------------
 * V8.1 Content Editor
 * The page templates use structured custom fields for the visual sections.
 * This editor makes those fields available directly inside WordPress.
 * ------------------------------------------------------------------------- */
function himachal_content_field_groups(){
  return array(
    'district' => array(
      'District Information' => array(
        'district_hq' => array('District HQ','text'),
        'district_region_text' => array('Region / Positioning','text'),
        'best_time' => array('Best Time to Visit','textarea'),
        'how_to_reach' => array('How to Reach','textarea'),
        'history' => array('History','editor'),
        'culture' => array('Culture & Local Life','editor'),
        'things_to_do' => array('Things to Do','editor'),
        'local_food' => array('Local Food & Flavour','editor'),
        'hotels_stays' => array('Hotels / Stays','editor'),
        'nearby_attractions' => array('Nearby Attractions','textarea'),
        'travel_tips' => array('Practical Travel Tips','editor'),
        'answer_first' => array('AI / Answer-First Summary','editor'),
        'faq_items' => array('FAQs','faq'),
      ),
      'Editorial & SEO' => array(
        'content_author' => array('Content Author / Team','text'),
        'content_reviewer' => array('Reviewed By','text'),
        'last_reviewed' => array('Last Reviewed','date'),
        'content_sources' => array('Sources / References','text'),
        'entity_summary' => array('Entity / GEO Summary','editor'),
        'official_reference' => array('Official / Reference URL','url'),
        'seo_title' => array('SEO Title','text'),
        'seo_description' => array('SEO Meta Description','textarea'),
      )
    ),
    'destination' => array(
      'Destination Information' => array(
        'destination_district' => array('District','text'),
        'overview' => array('Overview / Answer First','editor'),
        'best_time' => array('Best Time to Visit','textarea'),
        'how_to_reach' => array('How to Reach','textarea'),
        'things_to_do' => array('Things to Do','editor'),
        'local_food' => array('Local Food & Flavour','editor'),
        'nearby_attractions' => array('Nearby Attractions','textarea'),
        'travel_tips' => array('Practical Travel Tips','editor'),
        'answer_first' => array('AI / Answer-First Summary','editor'),
        'faq_items' => array('FAQs','faq'),
      ),
      'Editorial & SEO' => array(
        'content_author' => array('Content Author / Team','text'),
        'content_reviewer' => array('Reviewed By','text'),
        'last_reviewed' => array('Last Reviewed','date'),
        'content_sources' => array('Sources / References','text'),
        'entity_summary' => array('Entity / GEO Summary','editor'),
        'official_reference' => array('Official / Reference URL','url'),
        'seo_title' => array('SEO Title','text'),
        'seo_description' => array('SEO Meta Description','textarea'),
      )
    ),
    'activity' => array(
      'Activity Information' => array(
        'overview' => array('Activity Overview','editor'),
        'things_to_do' => array('What Visitors Can Do','editor'),
        'travel_tips' => array('Safety & Practical Tips','editor'),
        'nearby_attractions' => array('Where to Experience It','textarea'),
      ),
      'Editorial & SEO' => array(
        'content_author' => array('Content Author / Team','text'),
        'content_reviewer' => array('Reviewed By','text'),
        'last_reviewed' => array('Last Reviewed','date'),
        'content_sources' => array('Sources / References','text'),
        'entity_summary' => array('Entity / GEO Summary','editor'),
        'official_reference' => array('Official / Reference URL','url'),
        'seo_title' => array('SEO Title','text'),
        'seo_description' => array('SEO Meta Description','textarea'),
      )
    ),
    'travel_guide' => array(
      'Travel Guide Information' => array(
        'overview' => array('Guide Summary','editor'),
        'travel_tips' => array('Guide Content / Practical Advice','editor'),
      ),
      'Editorial & SEO' => array(
        'content_author' => array('Content Author / Team','text'),
        'content_reviewer' => array('Reviewed By','text'),
        'last_reviewed' => array('Last Reviewed','date'),
        'content_sources' => array('Sources / References','text'),
        'entity_summary' => array('Entity / GEO Summary','editor'),
        'official_reference' => array('Official / Reference URL','url'),
        'seo_title' => array('SEO Title','text'),
        'seo_description' => array('SEO Meta Description','textarea'),
      )
    ),
    'himachal_news' => array(
      'News Information' => array(
        'news_summary' => array('News Summary','textarea'),
        'news_source' => array('Source Name','text'),
        'news_source_url' => array('Source URL','url'),
        'news_location' => array('Location','text'),
      ),
      'Editorial & SEO' => array(
        'content_author' => array('Content Author / Team','text'),
        'content_reviewer' => array('Reviewed By','text'),
        'last_reviewed' => array('Last Reviewed','date'),
        'content_sources' => array('Sources / References','text'),
        'entity_summary' => array('Entity / GEO Summary','editor'),
        'official_reference' => array('Official / Reference URL','url'),
        'seo_title' => array('SEO Title','text'),
        'seo_description' => array('SEO Meta Description','textarea'),
      )
    ),
  );
}

function himachal_content_editor_post_types(){
  $types=array('district','destination','activity','travel_guide','himachal_news');
  return array_values(array_filter($types,'post_type_exists'));
}

function himachal_add_content_editor_meta_boxes(){
  if(function_exists('ht_core_complete_content_editor')) return;
  foreach(himachal_content_editor_post_types() as $post_type){
    add_meta_box('himachal_content_editor','Himachal Tourism Content Editor','himachal_render_content_editor',$post_type,'normal','high');
  }
  if(!function_exists('ht_core_home_box')) add_meta_box('himachal_home_content_editor','Himachal Tourism Homepage Content','himachal_render_home_editor','page','normal','high');
}
add_action('add_meta_boxes','himachal_add_content_editor_meta_boxes',20);

function himachal_render_field($key,$label,$type,$value){
  echo '<div class="ht-editor-field" style="margin:0 0 22px;padding:0 0 18px;border-bottom:1px solid #e2e8f0;">';
  echo '<label for="ht_meta_'.esc_attr($key).'" style="display:block;font-weight:700;margin-bottom:7px;">'.esc_html($label).'</label>';
  if($type==='editor'){
    wp_editor(wp_kses_post($value),'ht_meta_'.sanitize_key($key),array('textarea_name'=>'ht_meta['.$key.']','media_buttons'=>true,'textarea_rows'=>8,'teeny'=>false));
  } elseif($type==='faq'){
    $items=is_array($value)?$value:array();
    for($i=0;$i<6;$i++){
      $q=$items[$i][0]??''; $a=$items[$i][1]??'';
      echo '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;margin:10px 0;">';
      echo '<strong>FAQ '.($i+1).'</strong>';
      echo '<p><input type="text" name="ht_meta['.esc_attr($key).']['.$i.'][0]" value="'.esc_attr($q).'" placeholder="Question" style="width:100%;padding:8px;"></p>';
      echo '<p><textarea name="ht_meta['.esc_attr($key).']['.$i.'][1]" rows="3" placeholder="Answer" style="width:100%;">'.esc_textarea($a).'</textarea></p>';
      echo '</div>';
    }
  } elseif($type==='textarea'){
    echo '<textarea id="ht_meta_'.esc_attr($key).'" name="ht_meta['.esc_attr($key).']" rows="4" style="width:100%;max-width:100%;">'.esc_textarea($value).'</textarea>';
  } else {
    $input_type=in_array($type,array('url','date'),true)?$type:'text';
    echo '<input type="'.esc_attr($input_type).'" id="ht_meta_'.esc_attr($key).'" name="ht_meta['.esc_attr($key).']" value="'.esc_attr($value).'" style="width:100%;max-width:100%;">';
  }
  echo '</div>';
}

function himachal_render_content_editor($post){
  wp_nonce_field('himachal_save_content_editor','himachal_content_nonce');
  $groups=himachal_content_field_groups();
  $fields=$groups[$post->post_type]??array();
  echo '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-bottom:18px;"><strong>How to use this editor:</strong> Update each field below and click Update. The visual page design is already connected to these fields. Use the main WordPress Content editor for the primary long-form section where appropriate.</div>';
  foreach($fields as $group=>$group_fields){
    echo '<h3 style="font-size:18px;margin:22px 0 12px;">'.esc_html($group).'</h3>';
    foreach($group_fields as $key=>$config){ himachal_render_field($key,$config[0],$config[1],get_post_meta($post->ID,$key,true)); }
  }
}

function himachal_home_page_id(){
  $id=(int)get_option('page_on_front');
  if($id) return $id;
  $home=get_page_by_path('home');
  return $home ? (int)$home->ID : 0;
}

function himachal_home_meta($key){
  if(function_exists('ht_core_home_meta')){
    $value=ht_core_home_meta($key);
    if($value!=='' && $value!==array()) return $value;
  }
  $id=himachal_home_page_id();
  return $id ? get_post_meta($id,'ht_home_'.$key,true) : '';
}

function himachal_render_home_editor($post){
  if((int)$post->ID !== himachal_home_page_id() && $post->post_name!=='home') return;
  wp_nonce_field('himachal_save_home_editor','himachal_home_nonce');
  $fields=array(
    'hero_eyebrow'=>'Hero Eyebrow','hero_heading'=>'Hero Heading','hero_intro'=>'Hero Introduction','hero_primary_label'=>'Hero Primary Button','hero_secondary_label'=>'Hero Secondary Button',
    'welcome_label'=>'Welcome Label','welcome_heading'=>'Welcome Heading','welcome_body'=>'Welcome Body','district_kicker'=>'District Section Kicker','district_heading'=>'District Section Heading','district_intro'=>'District Section Intro',
    'explorer_kicker'=>'Explorer Kicker','explorer_heading'=>'Explorer Heading','explorer_body'=>'Explorer Body','destination_kicker'=>'Destination Kicker','destination_heading'=>'Destination Heading',
    'experience_kicker'=>'Experience Kicker','experience_heading'=>'Experience Heading','experience_intro'=>'Experience Intro','guides_kicker'=>'Guides Kicker','guides_heading'=>'Guides Heading',
    'gallery_kicker'=>'Gallery Kicker','gallery_heading'=>'Gallery Heading','gallery_note'=>'Gallery Note','faq_kicker'=>'FAQ Kicker','faq_heading'=>'FAQ Heading','faq_intro'=>'FAQ Introduction',
    'final_kicker'=>'Final CTA Kicker','final_heading'=>'Final CTA Heading','final_button'=>'Final CTA Button'
  );
  echo '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-bottom:18px;"><strong>Homepage content editor</strong><p style="margin:6px 0 0;">These fields control the visible V8 homepage copy. If the Himachal Tourism Core plugin is active, its saved values remain compatible. If a value is empty, the theme default is used.</p></div>';
  foreach($fields as $key=>$label){
    $value=get_post_meta($post->ID,'ht_home_'.$key,true);
    echo '<p><label style="display:block;font-weight:700;margin-bottom:6px;" for="ht_home_'.esc_attr($key).'">'.esc_html($label).'</label>';
    echo '<textarea id="ht_home_'.esc_attr($key).'" name="ht_home['.esc_attr($key).']" rows="'.(strpos($key,'body')!==false||strpos($key,'intro')!==false||strpos($key,'heading')!==false?3:2).'" style="width:100%;">'.esc_textarea($value).'</textarea></p>';
  }
}

function himachal_save_content_editor($post_id){
  if(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
  if(!isset($_POST['himachal_content_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['himachal_content_nonce'])),'himachal_save_content_editor')) return;
  if(!current_user_can('edit_post',$post_id)) return;
  if(!isset($_POST['ht_meta']) || !is_array($_POST['ht_meta'])) return;
  $allowed=array(); $groups=himachal_content_field_groups(); $type=get_post_type($post_id);
  foreach(($groups[$type]??array()) as $group=>$fields) foreach($fields as $key=>$config) $allowed[$key]=$config[1];
  foreach($allowed as $key=>$type){
    if(!array_key_exists($key,$_POST['ht_meta'])) continue;
    $raw=wp_unslash($_POST['ht_meta'][$key]);
    if($type==='editor') $value=wp_kses_post($raw);
    elseif($type==='url') $value=esc_url_raw($raw);
    elseif($type==='faq'){
      $value=array();
      foreach((array)$raw as $row){
        if(!is_array($row)) continue;
        $q=sanitize_text_field($row[0]??''); $a=sanitize_textarea_field($row[1]??'');
        if($q!=='' && $a!=='') $value[]=array($q,$a);
      }
    }
    elseif($type==='date') $value=preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$raw)?$raw:'';
    else $value=sanitize_textarea_field($raw);
    if($value==='' || (is_array($value) && empty($value))) delete_post_meta($post_id,$key); else update_post_meta($post_id,$key,$value);
  }
}
add_action('save_post','himachal_save_content_editor',20);

function himachal_save_home_editor($post_id){
  if(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
  if(!isset($_POST['himachal_home_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['himachal_home_nonce'])),'himachal_save_home_editor')) return;
  if(!current_user_can('edit_post',$post_id)) return;
  if(!isset($_POST['ht_home']) || !is_array($_POST['ht_home'])) return;
  foreach($_POST['ht_home'] as $key=>$raw){
    $key=sanitize_key($key); $value=sanitize_textarea_field(wp_unslash($raw));
    if($value==='') delete_post_meta($post_id,'ht_home_'.$key); else update_post_meta($post_id,'ht_home_'.$key,$value);
  }
}
add_action('save_post_page','himachal_save_home_editor',20);

function himachal_admin_editor_styles(){
  echo '<style>.ht-editor-field .wp-editor-wrap{max-width:100%;}.ht-editor-field .wp-editor-area{min-height:150px;}</style>';
}
add_action('admin_head-post.php','himachal_admin_editor_styles');
add_action('admin_head-post-new.php','himachal_admin_editor_styles');


/** Performance hygiene for public pages. */
function himachal_performance_hygiene(){
  if(!is_admin() && !is_user_logged_in()){
    wp_dequeue_style('dashicons');
  }
}
add_action('wp_enqueue_scripts','himachal_performance_hygiene',100);

function himachal_disable_wp_emojis(){
  remove_action('wp_head','print_emoji_detection_script',7);
  remove_action('wp_print_styles','print_emoji_styles');
  remove_filter('the_content_feed','wp_staticize_emoji');
  remove_filter('comment_text_rss','wp_staticize_emoji');
  remove_filter('wp_mail','wp_staticize_emoji_for_email');
}
add_action('init','himachal_disable_wp_emojis');
remove_action('wp_head','wp_oembed_add_host_js');

/** Keep the LCP image eligible for immediate rendering. */
function himachal_lcp_image_attrs($attr,$attachment,$size){
  if(!empty($attr['class']) && strpos($attr['class'],'hero-v2-media') !== false){
    $attr['loading']='eager';
    $attr['fetchpriority']='high';
    $attr['decoding']='async';
  }
  return $attr;
}
add_filter('wp_get_attachment_image_attributes','himachal_lcp_image_attrs',20,3);

function himachal_performance_cleanup(){
  if(!is_admin()){
    wp_dequeue_script('jquery-migrate');
    remove_action('wp_head','wp_generator');
  }
}
add_action('wp_enqueue_scripts','himachal_performance_cleanup',110);
/** Redirect verified legacy URLs to their current equivalent pages. */
function himachal_legacy_url_redirects(){
  if(is_admin() || wp_doing_ajax() || is_preview()) return;
  $path=trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH),'/');
  $redirects=himachal_legacy_redirect_map();
  if(isset($redirects[$path])){ wp_safe_redirect($redirects[$path],301,'Himachal Tourism Legacy URL'); exit; }
}
add_action('template_redirect','himachal_legacy_url_redirects',0);
function himachal_404_headers(){ if(is_404()){ status_header(404); nocache_headers(); } }
add_action('template_redirect','himachal_404_headers',1);
