<?php
/**
 * SEO output.
 * With All in One SEO active, the theme only fills gaps (share images, archive titles and
 * descriptions) and adds its page types to AIOSEO's schema. Without an SEO plugin it prints a full set.
 */
if (!defined('ABSPATH')) exit;

function himachal_site_name(){ return 'Himachal-Tourism.com'; }

/**
 * Pages kept out of Google (SEO audit, 30 Dec 2026). The daily news round-ups are lists of other outlets'
 * headlines put together automatically, so they stay useful to visitors but are not offered to search.
 * The /himachal-news/ listing stays indexed. Date archives only repeat the blog.
 */
function himachal_is_noindex_view(){ return is_singular('himachal_news') || is_date(); }

add_filter('aioseo_robots_meta',function($a){
  $a=(array)$a;
  if(himachal_is_noindex_view()){ unset($a['index']); $a['noindex']='noindex'; }
  // Page 2 onwards of a list may stay out of the index, but its links must be followed or older posts are never found.
  if(is_paged() && !empty($a['nofollow'])) unset($a['nofollow']);
  return $a;
});
add_filter('wp_robots',function($r){
  if(himachal_is_noindex_view()){ unset($r['index']); $r['noindex']=true; }
  return $r;
});

/** Leave the news round-ups and the region pages (they redirect to the district guides) out of the sitemap index. */
add_filter('aioseo_sitemap_indexes',function($indexes){
  return array_values(array_filter((array)$indexes,function($i){ return !preg_match('~/(himachal_news|district_region)-sitemap~',(string)($i['loc'] ?? '')); }));
});
add_filter('wp_sitemaps_post_types',function($t){ unset($t['himachal_news']); return $t; });
add_filter('wp_sitemaps_taxonomies',function($t){ unset($t['district_region']); return $t; });

/** The old /news/ page repeats the News section: send it there and keep it out of the sitemap. */
function himachal_old_news_page_id(){ $p=get_page_by_path('news'); return $p ? (int)$p->ID : 0; }
add_action('template_redirect',function(){
  if(is_page() && ($id=himachal_old_news_page_id()) && get_queried_object_id()===$id && ($to=get_post_type_archive_link('himachal_news'))){ wp_safe_redirect($to,301); exit; }
},0);
add_filter('aioseo_sitemap_exclude_posts',function($ids){ if($id=himachal_old_news_page_id()) $ids[]=$id; return $ids; });

function himachal_is_seo_plugin_active(){
  return defined('AIOSEO_VERSION') || function_exists('aioseo') || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION');
}

/** Post type of the current listing page, if it is one of ours. */
function himachal_archive_type(){
  foreach(array('district','destination','activity','travel_guide','himachal_news') as $t) if(is_post_type_archive($t)) return $t;
  return '';
}

/** Image for social sharing: featured image, then the default from the Customizer, then the homepage photo. */
function himachal_share_image(){
  $id=(is_singular() && !is_front_page() && has_post_thumbnail(get_queried_object_id())) ? get_post_thumbnail_id(get_queried_object_id()) : 0;
  if(!$id) $id=himachal_free_image_id((int)himachal_opt('ht_share_image'));
  if(!$id && function_exists('ht_core_home_meta')) $id=himachal_free_image_id((int)ht_core_home_meta('hero_image_id'));
  if(!$id) $id=himachal_page_photo('district','kangra');
  if(!$id){
    $first=get_posts(array('post_type'=>'district','post_status'=>'publish','posts_per_page'=>1,'meta_key'=>'_thumbnail_id','orderby'=>'title','order'=>'DESC','fields'=>'ids','no_found_rows'=>true));
    if($first) $id=get_post_thumbnail_id($first[0]);
  }
  $src=$id ? wp_get_attachment_image_src($id,'large') : false;
  return $src ? array('url'=>$src[0],'width'=>$src[1],'height'=>$src[2],'alt'=>trim((string)get_post_meta($id,'_wp_attachment_image_alt',true))) : null;
}

/* ---- All in One SEO ---- */

add_filter('aioseo_facebook_tags',function($tags){
  $tags['og:site_name']=himachal_site_name();
  if(empty($tags['og:image']) && ($img=himachal_share_image())){
    $tags['og:image']=$img['url'];
    if(is_ssl()) $tags['og:image:secure_url']=$img['url'];
    $tags['og:image:width']=$img['width']; $tags['og:image:height']=$img['height'];
    if($img['alt']) $tags['og:image:alt']=$img['alt'];
  }
  if(empty($tags['og:description']) && ($t=himachal_archive_type())) $tags['og:description']=himachal_opt("ht_{$t}_seo_desc");
  return $tags;
});

add_filter('aioseo_twitter_tags',function($tags){
  if(empty($tags['twitter:image']) && ($img=himachal_share_image())) $tags['twitter:image']=$img['url'];
  if(empty($tags['twitter:description']) && ($t=himachal_archive_type())) $tags['twitter:description']=himachal_opt("ht_{$t}_seo_desc");
  return $tags;
});

add_filter('aioseo_title',function($title){
  if($t=himachal_archive_type()) return himachal_opt("ht_{$t}_seo_title") ?: $title;
  if(is_singular('district')) return trim((string)get_post_meta(get_queried_object_id(),'seo_title',true)) ?: $title;
  if(is_singular('himachal_news')) return himachal_text(get_the_title(get_queried_object_id())); // already says Himachal; the suffix only made it too long
  return $title;
},20);

add_filter('aioseo_description',function($desc){
  if($t=himachal_archive_type()) return $desc ?: himachal_opt("ht_{$t}_seo_desc");
  if(is_singular('district')) return trim((string)get_post_meta(get_queried_object_id(),'seo_description',true)) ?: $desc;
  return $desc;
},20);

/** AIOSEO prints no social tags on category and tag pages, so shared links had no picture. */
add_action('wp_head',function(){
  if(!function_exists('aioseo') || !(is_category() || is_tag())) return;
  $tags=array('og:type'=>'website','og:title'=>single_term_title('',false),'og:description'=>himachal_text(term_description()),'og:url'=>get_term_link(get_queried_object()));
  if($img=himachal_share_image()) $tags+=array('og:image'=>$img['url'],'og:image:width'=>$img['width'],'og:image:height'=>$img['height']);
  foreach($tags as $k=>$v) if($v && !is_wp_error($v)) echo '<meta property="'.esc_attr($k).'" content="'.esc_attr($v).'">'."\n";
},3);

add_filter('aioseo_schema_output',function($graphs){ return himachal_schema_names(himachal_schema_people(array_merge((array)$graphs,himachal_schema_nodes()))); });

/** One name for the site everywhere, and a plain statement that it is not the government site. */
function himachal_schema_names($nodes){
  $home=home_url('/');
  foreach($nodes as &$n){
    if(!is_array($n)) continue;
    if(($n['@id'] ?? '')===$home.'#organization'){ $n['name']=himachal_site_name(); $n['description']='An independent travel guide to Himachal Pradesh. Not the official website of the Himachal Pradesh government or its tourism department.'; }
    if(($n['@id'] ?? '')===$home.'#website'){ $n['name']=himachal_site_name(); $n['alternateName']='Himachal Tourism travel guide'; }
  }
  unset($n);
  return $nodes;
}

/**
 * AIOSEO names the WordPress login as the author. Use the names visitors see instead:
 * the editorial team as author and Sumeet Kaura, from the team page, as reviewer. Sources become citations.
 */
function himachal_schema_people($nodes){
  if(!is_singular() || is_front_page()) return $nodes;
  $home=home_url('/'); $id=get_queried_object_id(); $team_url=home_url('/about-the-team/');
  $automatic=is_singular('himachal_news'); // put together by a script, so no person is named as reviewer
  $team=array('@type'=>'Organization','name'=>trim((string)get_post_meta($id,'content_author',true)) ?: 'Himachal Tourism Editorial Team','url'=>$team_url,'parentOrganization'=>array('@id'=>$home.'#organization'));
  $reviewer=trim((string)get_post_meta($id,'content_reviewer',true)) ?: 'Sumeet Kaura';
  $person=array('@type'=>'Person','@id'=>$team_url.'#'.sanitize_title($reviewer),'name'=>$reviewer,'url'=>$team_url,'worksFor'=>array('@id'=>$home.'#organization'));
  if($reviewer==='Sumeet Kaura') $person['jobTitle']='Founder and editor';
  $login=array(); $out=array();
  foreach($nodes as $n){
    if(is_array($n) && ($n['@type'] ?? '')==='Person' && strpos((string)($n['@id'] ?? ''),'/author/')!==false){ $login[]=$n['@id']; continue; }
    $out[]=$n;
  }
  $cites=array();
  $content=(string)get_post_field('post_content',$id);
  if(preg_match('#<h2[^>]*>\s*Sources\s*</h2>\s*<ul>(.*?)</ul>#is',$content,$m) && preg_match_all('#<a\s[^>]*href="(https?://[^"]+)"[^>]*>(.*?)</a>#is',$m[1],$links,PREG_SET_ORDER)){
    foreach(array_slice($links,0,12) as $l) $cites[]=array('@type'=>'CreativeWork','name'=>himachal_text($l[2]),'url'=>$l[1]);
  }
  $reviewed=get_post_meta($id,'last_reviewed',true);
  foreach($out as &$n){
    if(!is_array($n)) continue;
    foreach(array('author','creator') as $k) if(isset($n[$k]['@id']) && in_array($n[$k]['@id'],$login,true)) $n[$k]=$team;
    $t=$n['@type'] ?? '';
    if(in_array($t,array('BlogPosting','Article','NewsArticle'),true)){
      if(empty($n['author'])) $n['author']=$team;
      if($cites && empty($n['citation'])) $n['citation']=$cites;
    }
    if(!$automatic && ($t==='WebPage' || (is_array($t) && in_array('WebPage',$t,true)))){
      $n['reviewedBy']=array('@id'=>$person['@id']);
      if($reviewed && strtotime($reviewed)) $n['lastReviewed']=gmdate('Y-m-d',strtotime($reviewed));
    }
  }
  unset($n);
  if(!$automatic) $out[]=$person;
  return $out;
}

/** The single author archive shows the login name in its address. Send it to the team page instead. */
add_action('template_redirect',function(){
  if(is_author()){ wp_safe_redirect(home_url('/about-the-team/'),301); exit; }
},0);

/** AIOSEO prints the login name in the author meta tag; show the team name visitors see. */
add_filter('get_the_author_display_name',function($name){ return is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) ? $name : 'Himachal Tourism Editorial Team'; });

/** The region pages redirect to the district guides. Do not exclude their terms from the AIOSEO sitemap: AIOSEO then also drops every page tagged with them (this hid Bilaspur and Naina Devi). */
add_action('template_redirect',function(){
  if(is_tax('district_region') && ($url=himachal_district_url(single_term_title('',false)))){ wp_safe_redirect($url,301); exit; }
},0);

/* ---- Schema ---- */

function himachal_text($html){ return trim(preg_replace('/\s+/u',' ',html_entity_decode(wp_strip_all_tags((string)$html),ENT_QUOTES,'UTF-8'))); }

/** Schema for the theme's own page types. FAQs are the same ones visitors see. */
function himachal_schema_nodes(){
  $nodes=array();
  $home=home_url('/');
  $faqs=array();
  if(is_front_page()){
    if(function_exists('ht_core_home_meta')) $faqs=himachal_normalise_faqs(ht_core_home_meta('faqs'));
    $url=$home;
  } elseif(is_singular(array('post','district','destination','activity','travel_guide','himachal_news'))){
    $id=get_queried_object_id(); $type=get_post_type($id); $url=get_permalink($id);
    if($type!=='himachal_news') $faqs=himachal_get_faqs($id);
    $img=has_post_thumbnail($id) ? get_the_post_thumbnail_url($id,'large') : '';
    $desc=himachal_text(get_post_meta($id,'answer_first',true) ?: get_the_excerpt($id));
    if($type==='destination' || $type==='district'){
      $state=array('@type'=>'State','name'=>'Himachal Pradesh','containedInPlace'=>array('@type'=>'Country','name'=>'India'));
      $node=array('@type'=>'TouristDestination','@id'=>$url.'#place','name'=>himachal_text(get_the_title($id)),'url'=>$url,'description'=>$desc,'mainEntityOfPage'=>array('@id'=>$url.'#webpage'));
      if($img) $node['image']=$img;
      if($type==='destination'){
        $district=himachal_destination_district($id);
        $node['containedInPlace']=$district ? array('@type'=>'AdministrativeArea','name'=>$district.' district','containedInPlace'=>$state) : $state;
        $node['hasMap']=himachal_map_url($id);
        $geo=get_post_meta($id,'ht_geo',true);
        if($geo){ list($lat,$lng)=array_map('trim',explode(',',$geo)); $node['geo']=array('@type'=>'GeoCoordinates','latitude'=>(float)$lat,'longitude'=>(float)$lng); }
      } else {
        $node['containedInPlace']=$state;
        foreach(himachal_district_destination_ids(get_the_title($id)) as $p) $node['includesAttraction'][]=array('@type'=>'TouristAttraction','name'=>himachal_text(get_the_title($p)),'url'=>get_permalink($p));
      }
      $official=get_post_meta($id,'official_reference',true);
      if($official) $node['subjectOf']=array('@type'=>'WebPage','url'=>$official);
      $nodes[]=$node;
    }
    if($type==='travel_guide' || $type==='himachal_news'){
      $node=array('@type'=>$type==='travel_guide'?'Article':'NewsArticle','@id'=>$url.'#article','headline'=>himachal_text(get_the_title($id)),'description'=>$desc,'url'=>$url,'datePublished'=>get_the_date('c',$id),'dateModified'=>get_the_modified_date('c',$id),'inLanguage'=>get_bloginfo('language'),'author'=>array('@type'=>'Organization','name'=>get_post_meta($id,'content_author',true) ?: 'Himachal Tourism Editorial Team','url'=>$home),'publisher'=>array('@id'=>$home.'#organization'),'mainEntityOfPage'=>array('@id'=>$url.'#webpage'));
      if($img) $node['image']=$img;
      $nodes[]=$node;
    }
  } elseif($t=himachal_archive_type()){
    $url=get_post_type_archive_link($t); $items=array();
    foreach($GLOBALS['wp_query']->is_paged ? array() : get_posts(array('post_type'=>$t,'post_status'=>'publish','posts_per_page'=>50,'orderby'=>'title','order'=>'ASC','no_found_rows'=>true)) as $i=>$p) $items[]=array('@type'=>'ListItem','position'=>$i+1,'url'=>get_permalink($p),'name'=>himachal_text(get_the_title($p)));
    if($items) $nodes[]=array('@type'=>'ItemList','@id'=>$url.'#list','name'=>himachal_opt("ht_{$t}_h1"),'numberOfItems'=>count($items),'itemListElement'=>$items);
  }
  if($faqs){
    $q=array();
    foreach($faqs as $f) $q[]=array('@type'=>'Question','name'=>himachal_text($f[0]),'acceptedAnswer'=>array('@type'=>'Answer','text'=>himachal_text($f[1])));
    $nodes[]=array('@type'=>'FAQPage','@id'=>$url.'#faq','mainEntity'=>$q);
  }
  return $nodes;
}

/* ---- Fallback when no SEO plugin is active ---- */

function himachal_get_seo_title(){
  if($t=himachal_archive_type()) return himachal_opt("ht_{$t}_seo_title") ?: himachal_opt("ht_{$t}_h1");
  if(is_front_page()) return (function_exists('ht_core_home_meta') ? ht_core_home_meta('home_seo_title') : '') ?: 'Himachal Pradesh Travel Guide | Districts & Destinations';
  if(is_singular()) return get_post_meta(get_queried_object_id(),'seo_title',true) ?: get_the_title(get_queried_object_id()).' | Himachal Tourism';
  return wp_get_document_title();
}

function himachal_get_seo_description(){
  if($t=himachal_archive_type()) return himachal_opt("ht_{$t}_seo_desc");
  if(is_front_page()) return (function_exists('ht_core_home_meta') ? ht_core_home_meta('home_seo_description') : '') ?: 'Explore Himachal Pradesh district by district with destinations, things to do, local food, culture and practical mountain travel information.';
  if(is_singular()){ $id=get_queried_object_id(); return get_post_meta($id,'seo_description',true) ?: wp_trim_words(himachal_text(get_the_excerpt($id)),28,''); }
  if(is_category() || is_tag() || is_tax()) return himachal_text(term_description());
  return himachal_opt('ht_blog_intro');
}

add_filter('pre_get_document_title',function($title){
  return (himachal_is_seo_plugin_active() || is_search() || is_404() || !(is_singular() || is_front_page() || himachal_archive_type())) ? $title : himachal_get_seo_title();
});

add_action('wp_head',function(){
  if(himachal_is_seo_plugin_active()) return;
  if(is_404() || is_search()) return; // WordPress already adds noindex to search results.
  $title=himachal_get_seo_title(); $desc=himachal_get_seo_description();
  $t=himachal_archive_type();
  $url=is_front_page() ? home_url('/') : (is_singular() ? get_permalink(get_queried_object_id()) : ($t ? get_post_type_archive_link($t) : home_url(trailingslashit($GLOBALS['wp']->request))));
  if($desc) echo '<meta name="description" content="'.esc_attr($desc).'">'."\n";
  if(!is_singular()) echo '<link rel="canonical" href="'.esc_url($url).'">'."\n"; // WordPress prints it on single pages.
  $og=array('og:type'=>is_singular('post')?'article':'website','og:title'=>$title,'og:description'=>$desc,'og:url'=>$url,'og:site_name'=>get_bloginfo('name'));
  if($img=himachal_share_image()) $og+=array('og:image'=>$img['url'],'og:image:width'=>$img['width'],'og:image:height'=>$img['height']);
  foreach($og as $k=>$v) if($v) echo '<meta property="'.esc_attr($k).'" content="'.esc_attr($v).'">'."\n";
  echo '<meta name="twitter:card" content="summary_large_image">'."\n";
},2);

/** Standalone schema for sites without All in One SEO. */
add_action('wp_head',function(){
  if(function_exists('aioseo')) return;
  $nodes=himachal_schema_nodes();
  if(!himachal_is_seo_plugin_active()){
    $home=home_url('/');
    $nodes[]=array('@type'=>'Organization','@id'=>$home.'#organization','name'=>get_bloginfo('name'),'url'=>$home,'logo'=>get_template_directory_uri().'/assets/images/logo.webp');
    $nodes[]=array('@type'=>'WebSite','@id'=>$home.'#website','name'=>get_bloginfo('name'),'url'=>$home,'publisher'=>array('@id'=>$home.'#organization'));
    if(is_singular() && !is_front_page()){
      $id=get_queried_object_id(); $url=get_permalink($id);
      $page=array('@type'=>is_singular('post')?'BlogPosting':'WebPage','@id'=>$url.'#webpage','url'=>$url,'name'=>himachal_text(get_the_title($id)),'description'=>himachal_get_seo_description(),'datePublished'=>get_the_date('c',$id),'dateModified'=>get_the_modified_date('c',$id),'isPartOf'=>array('@id'=>$home.'#website'));
      if(is_singular('post')) $page+=array('headline'=>himachal_text(get_the_title($id)),'author'=>array('@type'=>'Organization','name'=>'Himachal Tourism Editorial Team','url'=>$home));
      if($img=himachal_share_image()) $page['image']=$img['url'];
      $nodes[]=$page;
      $crumbs=array(array('Home',$home)); $o=get_post_type_object(get_post_type($id));
      if($o && $o->has_archive) $crumbs[]=array(himachal_opt('ht_'.$o->name.'_h1') ?: $o->label,get_post_type_archive_link($o->name));
      $crumbs[]=array(himachal_text(get_the_title($id)),$url); $list=array();
      foreach($crumbs as $i=>$c) $list[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$c[0],'item'=>$c[1]);
      $nodes[]=array('@type'=>'BreadcrumbList','itemListElement'=>$list);
    }
  }
  if($nodes) echo '<script type="application/ld+json">'.wp_json_encode(array('@context'=>'https://schema.org','@graph'=>$nodes),JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG).'</script>'."\n";
},20);

/* ---- llms.txt ---- */

/**
 * /llms.txt for AI search tools (llmstxt.org format). The Hostinger plugin's version lists only posts
 * and pages, so the theme serves one with the travel guides as well. News round-ups are left out,
 * as they are left out of search. Turn off Hostinger's llms.txt, or its file is served instead of this.
 */
function himachal_llms_txt(){
  $cached=get_transient('himachal_llms_txt');
  if($cached) return $cached;
  $line=function($id){
    $desc=trim((string)get_post_meta($id,'seo_description',true));
    if(!$desc && class_exists('\AIOSEO\Plugin\Common\Models\Post')){ $m=\AIOSEO\Plugin\Common\Models\Post::getPost($id); $desc=$m && !empty($m->description) && strpos($m->description,'#')===false ? $m->description : ''; }
    if(!$desc) $desc=himachal_text(get_post_meta($id,'answer_first',true) ?: get_the_excerpt($id));
    $desc=wp_html_excerpt(himachal_text($desc),220,'…');
    return '- ['.himachal_text(get_the_title($id)).']('.get_permalink($id).')'.($desc ? ': '.$desc : '');
  };
  $out=array('# '.himachal_site_name(),'','> An independent travel guide to Himachal Pradesh, India: all 12 districts, destinations, treks, routes and practical trip planning. Not the official website of the Himachal Pradesh government.','',
    'Guides give heights, distances, seasons, permits and rules with linked sources, and each page shows when it was last reviewed. Daily news round-ups are automatic and are not listed here.');
  $groups=array('travel_guide'=>'Travel guides','district'=>'Districts','destination'=>'Destinations','activity'=>'Things to do','post'=>'Blog');
  foreach($groups as $type=>$label){
    $ids=get_posts(array('post_type'=>$type,'post_status'=>'publish','posts_per_page'=>300,'orderby'=>$type==='post'?'date':'title','order'=>$type==='post'?'DESC':'ASC','fields'=>'ids','no_found_rows'=>true));
    if(!$ids) continue;
    $out[]=''; $out[]='## '.$label; $out[]='';
    foreach($ids as $id) $out[]=$line($id);
  }
  $out[]=''; $out[]='## About'; $out[]='';
  foreach(array('about','about-the-team','editorial-policy','corrections','contact') as $slug) if(($p=get_page_by_path($slug)) && $p->post_status==='publish') $out[]=$line($p->ID);
  $txt=implode("\n",$out)."\n";
  set_transient('himachal_llms_txt',$txt,6*HOUR_IN_SECONDS);
  return $txt;
}
add_action('save_post',function(){ delete_transient('himachal_llms_txt'); });
add_action('parse_request',function(){
  $path=trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '',PHP_URL_PATH),'/');
  if($path!=='llms.txt') return;
  status_header(200);
  header('Content-Type: text/plain; charset=UTF-8');
  header('X-Robots-Tag: noindex');
  echo himachal_llms_txt();
  exit;
},0);
