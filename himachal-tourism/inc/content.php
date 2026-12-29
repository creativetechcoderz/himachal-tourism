<?php
/**
 * Content helpers: FAQs, text clean-up, section summaries, related places.
 * Everything here reads what is saved in WordPress. Nothing needs editing in code.
 */
if (!defined('ABSPATH')) exit;

/** Plain, comparable form of a question. */
function himachal_question_key($q){
  return trim(preg_replace('/[^a-z0-9]+/',' ',strtolower(remove_accents(html_entity_decode(wp_strip_all_tags($q),ENT_QUOTES,'UTF-8')))));
}

/** Accept every FAQ row format used by the theme and the core plugin. */
function himachal_normalise_faqs($rows){
  $rows=maybe_unserialize($rows);
  $out=array();
  if(!is_array($rows)) return $out;
  foreach($rows as $row){
    if(!is_array($row)) continue;
    $q=trim(wp_strip_all_tags((string)($row[0]??$row['question']??$row['q']??'')));
    $a=trim((string)($row[1]??$row['answer']??$row['a']??''));
    if($q!=='' && $a!=='') $out[]=array($q,$a);
  }
  return $out;
}

/**
 * Find a "Frequently asked questions" section (H2, with one H3 per question) in page HTML.
 * Returns the questions, the HTML without that section, and whether removal is safe.
 */
function himachal_split_faq_html($html){
  $none=array('faqs'=>array(),'rest'=>$html,'safe'=>true);
  if(!preg_match_all('#<h2\b[^>]*>(.*?)</h2>#is',$html,$heads,PREG_OFFSET_CAPTURE|PREG_SET_ORDER)) return $none;
  foreach($heads as $i=>$h){
    if(!preg_match('/frequently asked|\bfaqs?\b|common questions/i',wp_strip_all_tags($h[1][0]))) continue;
    $start=$h[0][1]; $body_at=$start+strlen($h[0][0]);
    $end=isset($heads[$i+1]) ? $heads[$i+1][0][1] : strlen($html);
    $body=substr($html,$body_at,$end-$body_at);
    $parts=preg_split('#<h3\b[^>]*>(.*?)</h3>#is',$body,-1,PREG_SPLIT_DELIM_CAPTURE);
    if(count($parts)<3) return $none;
    $faqs=array(); $tail='';
    for($n=1;$n<count($parts);$n+=2){
      $q=trim(html_entity_decode(wp_strip_all_tags($parts[$n]),ENT_QUOTES,'UTF-8')); $a=trim($parts[$n+1]);
      // Text after the last answer (usually an editor's note) belongs to the page, not to the answer.
      if($n+2>=count($parts) && preg_match('#^(.*?</(?:p|ul|ol)>)(.*)$#is',$a,$m)){ $a=$m[1]; $tail=trim($m[2]); }
      if($q!=='' && trim(wp_strip_all_tags($a))!=='') $faqs[]=array($q,$a);
    }
    return array('faqs'=>$faqs,'rest'=>substr($html,0,$start).$parts[0].$tail.substr($html,$end),'safe'=>!preg_match('#</?(div|section)\b#i',$body));
  }
  return $none;
}

/** Saved page content as simple HTML, without scripts or block comments. */
function himachal_raw_html($post_id){
  static $cache=array();
  if(isset($cache[$post_id])) return $cache[$post_id];
  $html=(string)get_post_field('post_content',$post_id);
  $html=preg_replace(array('#<script\b.*?</script>#is','#<!--.*?-->#s'),'',$html);
  if(stripos($html,'<p')===false) $html=wpautop($html);
  return $cache[$post_id]=$html;
}

/**
 * All FAQs for a page, used for both the visible section and the schema so they always match.
 * Order: the FAQ fields, then questions written in the content, then basic ones from the summary fields.
 */
/** Same question in different words, e.g. "famous for" and "known for". */
function himachal_question_topic($q){
  $k=himachal_question_key($q);
  $k=str_replace(array(' in himachal pradesh',' district'),'',$k);
  $k=preg_replace('/\bfamous for\b/','known for',$k);
  return preg_replace('/^how many days (?:are enough for|should i (?:spend|stay) in|do i need (?:for|in)) /','how many days ',$k);
}

function himachal_get_faqs($post_id=0){
  static $cache=array();
  $post_id=$post_id ?: get_the_ID();
  if(isset($cache[$post_id])) return $cache[$post_id];
  $rows=array();
  foreach(array('faq_items','district_faqs','faqs') as $key){
    $rows=himachal_normalise_faqs(get_post_meta($post_id,$key,true));
    if($rows) break;
  }
  $content=himachal_split_faq_html(himachal_raw_html($post_id));
  $out=array(); $seen=array();
  foreach(array_merge($rows,$content['faqs']) as $row){
    $k=himachal_question_topic($row[0]); $dupe=false;
    foreach($seen as $s){ similar_text($k,$s,$pct); if($pct>=85){ $dupe=true; break; } }
    if($k==='' || $dupe) continue;
    $seen[]=$k; $out[]=array($row[0],himachal_clean_text($row[1]));
  }
  if(!$out && in_array(get_post_type($post_id),array('district','destination'),true)){
    $title=get_the_title($post_id);
    $known=get_post_meta($post_id,'answer_first',true) ?: get_post_meta($post_id,'overview',true);
    foreach(array(
      "What is $title known for?"=>$known,
      "What is the best time to visit $title?"=>get_post_meta($post_id,'best_time',true),
      "How can I reach $title?"=>get_post_meta($post_id,'how_to_reach',true),
    ) as $q=>$a) if(is_string($a) && trim(wp_strip_all_tags($a))!=='') $out[]=array($q,$a);
  }
  return $cache[$post_id]=array_slice($out,0,12);
}

/** Print the FAQ section as an accordion. */
function himachal_the_faqs($heading=''){
  $id=get_the_ID();
  $faqs=himachal_get_faqs($id);
  $content=himachal_split_faq_html(himachal_raw_html($id));
  if(!$content['safe']){ // These questions stay visible in the article itself.
    $shown=array_map('himachal_question_key',array_column($content['faqs'],0));
    $faqs=array_filter($faqs,function($f) use($shown){ return !in_array(himachal_question_key($f[0]),$shown,true); });
  }
  if(!$faqs) return;
  echo '<section class="ht-faq" id="faq"><h2>'.esc_html($heading ?: 'Frequently asked questions').'</h2>';
  foreach(array_values($faqs) as $i=>$f){
    echo '<details'.($i===0?' open':'').'><summary>'.esc_html($f[0]).'</summary><div class="ht-faq-answer">'.wp_kses_post(himachal_fix_link_paths(wpautop($f[1]))).'</div></details>';
  }
  echo '</section>';
}

/** Remove drafting notes that were never meant for visitors. */
function himachal_clean_text($text){
  if(!is_string($text) || $text==='') return $text;
  return preg_replace(
    array('/ before publication and (?:before )?(travel(?:ling)?|visiting)\b/i','/\bRelated place entities include\b/i','/\s*Images should be accurately described and properly licensed\.?/i','/\s*Verify [^.<]*\bbefore publishing\./i','/\bRelated entities include\b/','/\bare closely related entities\b/'),
    array(' before $1','Key places include','','','It is closely linked with','are closely linked with it'),
    $text
  );
}

/** Tidy article output: one FAQ section, one FAQ schema, no drafting notes. */
function himachal_filter_content($html){
  if(is_admin() || is_feed() || !is_singular() || !in_the_loop() || !is_main_query()) return $html;
  $html=himachal_clean_text($html);
  if(!is_singular(array('post','district','destination','activity','travel_guide'))) return $html;
  $html=preg_replace_callback('#(?:<p>\s*)?<script\b[^>]*application/ld\+json[^>]*>(.*?)</script>(?:\s*</p>)?#is',function($m){
    return strpos($m[1],'FAQPage')!==false ? '' : $m[0];
  },$html);
  $faq=himachal_split_faq_html($html);
  return ($faq['faqs'] && $faq['safe']) ? $faq['rest'] : $html;
}
add_filter('the_content','himachal_filter_content',20);

/** First sentence under a matching H2, e.g. "Best time to visit". */
function himachal_section_summary($post_id,$pattern,$words=24){
  if(!preg_match_all('#<h2\b[^>]*>(.*?)</h2>(.*?)(?=<h2\b|\z)#is',himachal_raw_html($post_id),$m,PREG_SET_ORDER)) return '';
  foreach($m as $s){
    if(!preg_match($pattern,wp_strip_all_tags($s[1])) || !preg_match('#<(?:p|li)\b[^>]*>(.*?)</(?:p|li)>#is',$s[2],$p)) continue;
    $text=trim(html_entity_decode(wp_strip_all_tags($p[1]),ENT_QUOTES,'UTF-8'));
    $first=preg_split('/(?<=[.!?])\s+/u',$text)[0];
    return wp_trim_words($first,$words,'…');
  }
  return '';
}

/** Short value from a field, or from the matching part of the article. */
function himachal_field_or_section($post_id,$field,$pattern,$words=24){
  $v=get_post_meta($post_id,$field,true);
  if(is_string($v) && trim(wp_strip_all_tags($v))!=='') return wp_trim_words(preg_split('/(?<=[.!?])\s+/u',himachal_clean_text(trim(wp_strip_all_tags($v))))[0],$words,'…');
  return himachal_section_summary($post_id,$pattern,$words);
}

function himachal_ids_from_slugs($slugs,$post_type='destination'){
  $slugs=array_filter(array_map('sanitize_title',is_array($slugs)?$slugs:explode(',',(string)$slugs)));
  if(!$slugs) return array();
  return get_posts(array('post_type'=>$post_type,'post_status'=>'publish','post_name__in'=>$slugs,'orderby'=>'post_name__in','posts_per_page'=>count($slugs),'fields'=>'ids','no_found_rows'=>true));
}

/** Places to link from an activity, guide or story: chosen by hand, else defaults, else places it mentions. */
function himachal_related_places($post_id,$limit=4){
  $ids=array_filter(array_map('absint',(array)get_post_meta($post_id,'related_destinations',true)));
  if($ids) $ids=get_posts(array('post_type'=>'destination','post_status'=>'publish','post__in'=>$ids,'orderby'=>'post__in','posts_per_page'=>8,'fields'=>'ids','no_found_rows'=>true));
  if(!$ids && get_post_type($post_id)==='activity'){
    $defaults=array(
      'trekking'=>'triund,kasol,manali,sangla-valley',
      'paragliding'=>'bir-billing',
      'river-rafting'=>'manali',
      'camping'=>'kasol,spiti-valley,sangla-valley',
      'skiing'=>'manali,shimla',
      'temple-monastery-visits'=>'baijnath,masroor-rock-cut-temples,chintpurni,naina-devi',
      'nature-wildlife'=>'renuka-lake,khajjiar,dalhousie,prashar-lake',
      'village-culture-experiences'=>'sangla-valley,spiti-valley,bir-billing',
    );
    $ids=himachal_ids_from_slugs($defaults[get_post_field('post_name',$post_id)] ?? '');
  }
  if(!$ids){
    $text=wp_strip_all_tags(himachal_raw_html($post_id)); $found=array();
    foreach(get_posts(array('post_type'=>'destination','post_status'=>'publish','posts_per_page'=>-1,'no_found_rows'=>true)) as $p){
      if($p->ID!==$post_id && ($n=preg_match_all('/\b'.preg_quote($p->post_title,'/').'\b/iu',$text))) $found[$p->ID]=$n;
    }
    arsort($found); $ids=array_keys($found);
  }
  return array_slice($ids,0,$limit);
}

/** Card grid for a list of post IDs. */
function himachal_place_cards($ids,$heading,$kicker='Explore more',$intro=''){
  if(!$ids) return;
  echo '<section class="ht-related"><div class="container"><span class="kicker-v2">'.esc_html($kicker).'</span><h2>'.esc_html($heading).'</h2>';
  if($intro) echo '<p>'.wp_kses_post($intro).'</p>';
  echo '<div class="dg-place-grid-v8">';
  foreach($ids as $id){
    $label=get_post_type($id)==='destination' ? (himachal_destination_district($id) ?: 'Himachal Pradesh') : 'Himachal Pradesh';
    $img=get_the_post_thumbnail($id,'medium_large',array('loading'=>'lazy','sizes'=>'(max-width:560px) 92vw, (max-width:900px) 46vw, 290px'));
    echo '<article class="dg-place-v8"><a href="'.esc_url(get_permalink($id)).'" tabindex="-1" aria-hidden="true"><div class="media">'.$img.'</div></a><div class="body"><span class="small-label">'.esc_html($label).'</span><h3><a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a></h3><p>'.esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt($id)),18,'…')).'</p></div></article>';
  }
  echo '</div></div></section>';
}

/** Quick facts for a destination. Only filled-in fields are shown. */
function himachal_fact_fields(){
  return array(
    'ht_fact_altitude'=>array('Altitude','Example: 2,730 m'),
    'ht_fact_time_needed'=>array('Time needed','Example: Half a day'),
    'ht_fact_entry_fee'=>array('Entry fee','Example: Free'),
    'ht_fact_hours'=>array('Opening hours','Leave empty if you have not checked them recently'),
    'ht_fact_nearest_town'=>array('Nearest town','Example: Mandi, 49 km'),
    'ht_fact_nearest_rail'=>array('Nearest railway station',''),
    'ht_fact_nearest_air'=>array('Nearest airport',''),
  );
}

function himachal_map_url($post_id){
  $url=get_post_meta($post_id,'ht_map_url',true);
  if($url) return $url;
  return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(', ',array_filter(array(html_entity_decode(get_the_title($post_id),ENT_QUOTES,'UTF-8'),get_post_type($post_id)==='district' ? 'district' : himachal_destination_district($post_id),'Himachal Pradesh'))));
}

/** Extra place cards on a district page, for places without their own guide. */
function himachal_extra_places($district_id){
  $rows=get_post_meta($district_id,'ht_extra_places',true);
  if(!is_array($rows)) return array();
  // A card photo with no credit that is not a free (Commons) photo: use the district's free main photo instead.
  foreach($rows as &$r){
    if(empty($r['image']) || !empty($r['credit'])) continue;
    $path=preg_replace('#-\d+x\d+(?=\.\w+$)#','',preg_replace('#^https?:#','',$r['image']));
    $aid=attachment_url_to_postid(set_url_scheme($path,'https')) ?: attachment_url_to_postid(set_url_scheme($path,'http'));
    if($aid && himachal_free_image_id($aid)){ $r['credit']=esc_html(wp_get_attachment_caption($aid)); continue; }
    $free=himachal_free_image_id((int)get_post_thumbnail_id($district_id));
    $r['image']=$free ? (string)wp_get_attachment_image_url($free,'large') : '';
    $r['credit']=$free ? esc_html(wp_get_attachment_caption($free)) : '';
  }
  return $rows;
}

/** Who reviews the guides. The site's editorial policy says Sumeet Kaura reviews every page before it goes live. */
/**
 * What the homepage features in each season (India time): the travel guides first, and in winter a row of blog posts.
 * Slugs that are missing or not yet published are skipped, so a scheduled post shows only once it is live.
 */
function himachal_home_season($now=null){
  $now = $now ?: new DateTime('now', new DateTimeZone('Asia/Kolkata'));
  $m=(int)$now->format('n'); $md=(int)$now->format('nd');
  if (in_array($m,[11,12,1,2],true)) {
    if ($md>=1201 || $md<=110) $posts=['new-year-in-himachal','himachal-in-january','winter-road-trip-safety-himachal'];
    elseif ($m===1) $posts=['himachal-in-january','winter-road-trip-safety-himachal','what-to-pack-himachal-road-trip'];
    else $posts=['winter-road-trip-safety-himachal','what-to-pack-himachal-road-trip','first-high-altitude-trip-himachal'];
    return ['key'=>'winter','guides'=>['himachal-road-status','where-to-see-snow-in-himachal','himachal-weather-by-month','himachal-road-trip-guide'],
      'posts'=>$posts,'kicker'=>'Winter in Himachal','heading'=>'Plan a safe, snowy winter trip.','fill'=>['what-to-pack-himachal-road-trip','first-high-altitude-trip-himachal']];
  }
  if (in_array($m,[7,8,9],true)) return ['key'=>'monsoon','guides'=>['himachal-monsoon-travel','himachal-weather-by-month','himachal-travel-safety-tips'],'posts'=>[]];
  if ($m===10) return ['key'=>'autumn','guides'=>['himachal-festivals','spiti-circuit-route-guide','himachal-itineraries'],'posts'=>[]];
  return ['key'=>'summer','guides'=>['himachal-itineraries','spiti-circuit-route-guide','best-time-to-visit-himachal-pradesh'],'posts'=>[]];
}

/** Published posts of a type by slug, in the order given, topped up to $count from $fill slugs and then the newest (except $skip slugs). */
function himachal_pick_posts($type,$slugs,$count,$skip=[],$fill=[],$newest=true){
  $found=get_posts(['post_type'=>$type,'post_status'=>'publish','post_name__in'=>array_merge($slugs,$fill)?:['-'],'posts_per_page'=>20,'no_found_rows'=>true]);
  $by=[]; foreach($found as $p) $by[$p->post_name]=$p;
  $out=[]; foreach(array_merge($slugs,$fill) as $s){ if(isset($by[$s]) && count($out)<$count) $out[$s]=$by[$s]; }
  if($newest && count($out)<$count){
    foreach(get_posts(['post_type'=>$type,'post_status'=>'publish','posts_per_page'=>20,'no_found_rows'=>true]) as $p){
      if(count($out)>=$count) break;
      if(!isset($out[$p->post_name]) && !in_array($p->post_name,$skip,true)) $out[$p->post_name]=$p;
    }
  }
  return array_values($out);
}

function himachal_reviewer(){ return trim((string)get_post_meta(get_the_ID(),'content_reviewer',true)) ?: 'Sumeet Kaura'; }
function himachal_team_url(){ return home_url('/about-the-team/'); }

/** Byline: writer, reviewer (linked to the team page) and review date, the same names the schema uses. */
function himachal_byline(){
  $author=himachal_meta('content_author') ?: 'Himachal Tourism Editorial Team';
  return esc_html($author).' · Reviewed by <a href="'.esc_url(himachal_team_url()).'">'.esc_html(himachal_reviewer()).'</a> · '.esc_html(himachal_updated_line());
}

function himachal_updated_line(){
  $reviewed=get_post_meta(get_the_ID(),'last_reviewed',true);
  $date=($reviewed && strtotime($reviewed)) ? date_i18n(get_option('date_format'),strtotime($reviewed)) : get_the_modified_date();
  return ($reviewed ? 'Last reviewed ' : 'Updated ').$date;
}

/**
 * [ht_road_updates]: the "Roads and traffic" headlines from the last few daily news posts (news-bot/news_bot.py),
 * newest first, each with its outlet and date. Nothing is guessed: with no recent reports it says so.
 */
function himachal_road_updates(){
  $posts=get_posts(['post_type'=>'himachal_news','post_status'=>'publish','posts_per_page'=>4,'no_found_rows'=>true,
    'date_query'=>[['after'=>'5 days ago']]]);
  $items=[]; $seen=[];
  foreach($posts as $p){
    if(!preg_match('~<h2>Roads and traffic</h2>\s*<ul>(.*?)</ul>~s',$p->post_content,$m)) continue;
    preg_match_all('~<li>(.*?)</li>~s',$m[1],$li);
    foreach($li[1] as $one){
      $key=strtolower(wp_strip_all_tags($one)); if(isset($seen[$key])) continue; $seen[$key]=1;
      $items[]=['html'=>$one,'date'=>get_the_date('j M',$p),'link'=>get_permalink($p)];
      if(count($items)>=8) break 2;
    }
  }
  $out='<div class="ht-road-updates">';
  if($items){
    $out.='<p class="ht-road-updated">Updated '.esc_html(get_the_date('j F Y',$posts[0])).' from established news outlets. Follow each link for the full report.</p><ul>';
    foreach($items as $i) $out.='<li><span class="ht-road-date">'.esc_html($i['date']).'</span> '.wp_kses_post($i['html']).'</li>';
    $out.='</ul>';
  } else {
    $out.='<p>No road reports from established news outlets in the last few days. That does not mean every road is clear: check with the local police or your hotel before you set out.</p>';
  }
  return $out.'</div>';
}
add_shortcode('ht_road_updates','himachal_road_updates');

/** A new daily news post changes the road page, so clear its cached copy (LiteSpeed Cache). */
add_action('transition_post_status',function($new,$old,$post){
  if($new!=='publish' || $post->post_type!=='himachal_news') return;
  $page=get_page_by_path('himachal-road-status',OBJECT,'travel_guide');
  if($page) do_action('litespeed_purge_post',$page->ID);
},10,3);

/** The blog list shows 9 posts a page (index.php). Make the main query match, or /blog/page/2/ is a 404. */
add_action('pre_get_posts',function($q){
  if(!is_admin() && $q->is_main_query() && $q->is_home()) $q->set('posts_per_page',9);
});
