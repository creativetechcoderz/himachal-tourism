<?php
/**
 * Tools > Himachal content updates.
 * Page text, photos and search descriptions that ship with the theme. Nothing changes until
 * "Apply" is clicked, the old version is kept, and "Undo" puts it back.
 *
 * Modes: replace (new page text), insert (adds a section and sources to your text),
 * create (new page), patch (small fixes only), photo (new main photo),
 * fix (fact-check corrections: exact wording swaps in the text, summary and facts, with their own backup).
 */
if (!defined('ABSPATH')) exit;

function himachal_updates_data(){
  static $d=null;
  if($d===null) $d=include get_template_directory().'/content-updates/manifest.php';
  return $d;
}

function himachal_content_updates(){
  $day='2026-12-24';
  $built=himachal_updates_data();
  return array(
    'bilaspur'=>array('type'=>'district','slug'=>'bilaspur','label'=>'Bilaspur district guide','fields'=>array(
      'post_excerpt'=>'Plan a stop in Bilaspur with Gobind Sagar Lake, Naina Devi temple, Bhakra Dam and Kandrour Bridge, plus distances, seasons and one-day and two-day plans.',
      'answer_first'=>'A lake district on the road to Kullu and Manali, with boating on Gobind Sagar, the hilltop temple of Naina Devi and the story of a town that lies under water.',
      'district_hq'=>'Bilaspur','best_time'=>'October to April is the most comfortable time for sightseeing.',
      'last_reviewed'=>$day)),
    'kasol'=>array('type'=>'destination','slug'=>'kasol','label'=>'Kasol guide','fields'=>array(
      'post_excerpt'=>'Plan Kasol with real distances, a 3-day itinerary, Kheerganga day-trek rules, the best months and safety advice for the Parvati Valley.',
      'answer_first'=>'A riverside village in the Parvati Valley and the base for Manikaran, Tosh and the Kheerganga day trek.',
      'ht_fact_altitude'=>'About 1,580 m','ht_fact_time_needed'=>'2 to 4 days','ht_fact_nearest_town'=>'Bhuntar, 31 km','ht_fact_nearest_air'=>'Kullu-Manali Airport, Bhuntar, 31 km',
      'last_reviewed'=>$day)),
    'camping'=>array('type'=>'activity','slug'=>'camping','label'=>'Camping guide','fields'=>array(
      'post_excerpt'=>'Where camping is allowed in Himachal, which places ban it, the best months, what to pack and what to ask a camp operator.',
      'last_reviewed'=>$day)),
    'safety'=>array('type'=>'travel_guide','slug'=>'himachal-travel-safety-tips','label'=>'Travel safety guide','fields'=>array(
      'post_excerpt'=>'Emergency numbers, risks by season, mountain driving, river safety, altitude warning signs and trekking rules for Himachal Pradesh.',
      'last_reviewed'=>$day)),
  )+$built['items'];
}

add_action('admin_menu',function(){
  add_management_page('Himachal content updates','Himachal content updates','edit_others_posts','himachal-content-updates','himachal_content_updates_page');
});

function himachal_content_update_find($u){ return get_page_by_path($u['slug'],OBJECT,$u['type']); }
/** Small fixes keep their own backup, so they can sit on top of an earlier text update. */
function himachal_update_backup_key($u){ $m=$u['mode'] ?? 'replace'; return $m==='patch' ? '_ht_patch_backup' : ($m==='photo' ? '_ht_photo_backup' : ($m==='fix' ? '_ht_fix_backup' : ($m==='seo' ? '_ht_seo_backup' : ($m==='rule' ? '_ht_rule_backup' : ($m==='review' ? '_ht_review_backup' : '_ht_content_backup'))))); }
/** Fields that a fact-check correction may also touch, besides the page text. */
function himachal_fix_meta_keys(){ return array('answer_first','ht_fact_altitude','ht_fact_time_needed','ht_fact_nearest_town','ht_fact_nearest_rail','ht_fact_nearest_air','best_time'); }

function himachal_update_status($u){
  $p=himachal_content_update_find($u); $mode=$u['mode'] ?? 'replace';
  if(!$p) return array('state'=>$mode==='create'?'ready':'missing','post'=>null);
  if(get_post_meta($p->ID,himachal_update_backup_key($u),true)) return array('state'=>!empty($u['photo']) && get_post_meta($p->ID,'_ht_photo_missing',true) ? 'photo' : 'applied','post'=>$p);
  return array('state'=>$mode==='create'?'exists':'ready','post'=>$p);
}

/** Old fields that repeat, or contradict, a full new guide. They are backed up and restored by Undo. */
function himachal_update_clear_keys($u){
  if(isset($u['clear'])) return $u['clear'];
  if(($u['mode'] ?? 'replace')!=='replace') return array();
  $keys=array('faq_items','district_faqs','faqs');
  if($u['type']!=='district') $keys=array_merge($keys,array('overview','best_time','how_to_reach','things_to_do','local_food','nearby_attractions','travel_tips','entity_summary'));
  return $keys;
}

/** Put a section before the first (or second) main heading, without breaking block editor markup. */
function himachal_insert_section($content,$section,$end,$after_first){
  $blocks=strpos($content,'<!-- wp:')!==false;
  $wrap=function($h) use($blocks){ return $blocks ? "<!-- wp:html -->\n".trim($h)."\n<!-- /wp:html -->" : trim($h); };
  $at=strlen($content);
  if(preg_match_all('#(?:<!--\s*wp:heading\b(?:(?!-->).)*-->\s*)?<h2\b#is',$content,$m,PREG_OFFSET_CAPTURE)) $at=$m[0][$after_first && isset($m[0][1]) ? 1 : 0][1];
  return rtrim(substr($content,0,$at))."\n\n".$wrap($section)."\n\n".substr($content,$at).($end!=='' ? "\n\n".$wrap($end) : '');
}

function himachal_photo_credit($photo){
  $page='https://commons.wikimedia.org/wiki/File:'.rawurlencode(str_replace(' ','_',$photo['file']));
  $licence=$photo['url'] ? '<a href="'.esc_url($photo['url']).'">'.esc_html($photo['licence']).'</a>' : esc_html($photo['licence']);
  return '<p class="ht-photo-credit">Main photo: '.esc_html($photo['author']).', '.$licence.', via <a href="'.esc_url($page).'">Wikimedia Commons</a>.</p>';
}

/** Copy one Wikimedia Commons photo into the Media Library, once. */
function himachal_import_photo($key){
  $photo=himachal_updates_data()['photos'][$key] ?? null;
  if(!$photo) return new WP_Error('photo','Unknown photo.');
  $have=get_posts(array('post_type'=>'attachment','post_status'=>'inherit','posts_per_page'=>1,'fields'=>'ids','meta_key'=>'_ht_commons_file','meta_value'=>$photo['file']));
  if($have) return (int)$have[0];
  require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/media.php'; require_once ABSPATH.'wp-admin/includes/image.php';
  // Wikimedia asks every client to say who it is.
  $agent=function(){ return 'HimachalTourismTheme/'.HIMACHAL_THEME_VERSION.' ('.home_url('/').')'; };
  add_filter('http_headers_useragent',$agent);
  $tmp=download_url('https://commons.wikimedia.org/wiki/Special:FilePath/'.rawurlencode($photo['file']).'?width=1920',60);
  remove_filter('http_headers_useragent',$agent);
  if(is_wp_error($tmp)) return $tmp;
  $info=@getimagesize($tmp);
  if(!$info || $info[2]!==IMAGETYPE_JPEG){ @unlink($tmp); return new WP_Error('photo','The download was not a photo.'); }
  $id=media_handle_sideload(array('name'=>sanitize_title($photo['alt']).'.jpg','tmp_name'=>$tmp),0,$photo['alt']);
  if(is_wp_error($id)){ @unlink($tmp); return $id; }
  update_post_meta($id,'_wp_attachment_image_alt',wp_slash($photo['alt']));
  update_post_meta($id,'_ht_commons_file',wp_slash($photo['file']));
  wp_update_post(wp_slash(array('ID'=>$id,'post_excerpt'=>'Photo: '.$photo['author'].', '.$photo['licence'].', via Wikimedia Commons')));
  return (int)$id;
}

/** Search title and description live in the AIOSEO box, so you can still edit them there. */
function himachal_aioseo_get($id){
  if(!class_exists('\AIOSEO\Plugin\Common\Models\Post')) return null;
  $m=\AIOSEO\Plugin\Common\Models\Post::getPost($id);
  return array('title'=>(string)($m->title ?? ''),'description'=>(string)($m->description ?? ''));
}
function himachal_aioseo_set($id,$values){
  if(!class_exists('\AIOSEO\Plugin\Common\Models\Post')) return;
  $m=\AIOSEO\Plugin\Common\Models\Post::getPost($id);
  $m->post_id=$id;
  foreach($values as $k=>$v) $m->$k=$v;
  $m->save();
  foreach($values as $k=>$v) himachal_set_meta($id,'_aioseo_'.$k,(string)$v);
}

function himachal_update_set_photo($id,$u){
  $att=himachal_import_photo($u['photo']);
  if(is_wp_error($att)){ update_post_meta($id,'_ht_photo_missing',wp_slash($att->get_error_message())); return; }
  delete_post_meta($id,'_ht_photo_missing');
  set_post_thumbnail($id,$att);
  $text=get_post_field('post_content',$id,'raw');
  if(strpos($text,'ht-photo-credit')===false){
    $credit=himachal_photo_credit(himachal_updates_data()['photos'][$u['photo']]);
    if(strpos($text,'<!-- wp:')!==false) $credit="<!-- wp:html -->\n$credit\n<!-- /wp:html -->";
    wp_update_post(wp_slash(array('ID'=>$id,'post_content'=>rtrim($text)."\n".$credit)));
  }
}

/** Fact-check corrections: swap exact wording in the text, the summary and the fact fields. */
function himachal_update_apply_fix($u,$p){
  if(!$p) return new WP_Error('missing','Page not found.');
  $swap=$u['swap'] ?? array(); $found=0;
  $backup=array('fix'=>1,'post_content'=>$p->post_content,'post_excerpt'=>$p->post_excerpt,'meta'=>array());
  $text=$p->post_content; $excerpt=$p->post_excerpt; $meta=array();
  foreach(himachal_fix_meta_keys() as $k){ $v=get_post_meta($p->ID,$k,true); if(is_string($v) && $v!=='') $meta[$k]=$v; }
  foreach($swap as $s){
    $hit=false;
    // Pages store links in full (see the file loader below), so a swap written with short links is tried that way too.
    $abs=function($t){ return str_replace('href="/','href="'.home_url('/'),$t); };
    $pairs=array(array($s[0],$s[1]),array(esc_html($s[0]),esc_html($s[1])));
    if($abs($s[0])!==$s[0] || $abs($s[1])!==$s[1]) array_unshift($pairs,array($abs($s[0]),$abs($s[1])));
    foreach($pairs as list($old,$new)){
      if(strpos($text,$old)!==false){ $text=str_replace($old,$new,$text); $hit=true; }
      if(strpos($excerpt,$old)!==false){ $excerpt=str_replace($old,$new,$excerpt); $hit=true; }
      foreach($meta as $k=>$v) if(strpos($v,$old)!==false){ $meta[$k]=str_replace($old,$new,$v); $hit=true; }
      if($hit) break; // the new text can contain the old one, so one form per swap
    }
    if($hit) $found++;
  }
  if($swap && !$found) return new WP_Error('swap','The old wording was not found. The page may have been edited already.');
  if(!empty($u['desc'])) $backup['aioseo']=himachal_aioseo_get($p->ID);
  foreach($meta as $k=>$v) if($v!==get_post_meta($p->ID,$k,true)) $backup['meta'][$k]=get_post_meta($p->ID,$k,true);
  foreach($u['fields'] ?? array() as $k=>$v) if($k!=='post_excerpt') $backup['meta'][$k]=get_post_meta($p->ID,$k,true);
  update_post_meta($p->ID,himachal_update_backup_key($u),wp_slash($backup));
  if($text!==$p->post_content || $excerpt!==$p->post_excerpt) wp_update_post(wp_slash(array('ID'=>$p->ID,'post_content'=>$text,'post_excerpt'=>$excerpt)));
  foreach($meta as $k=>$v) if(isset($backup['meta'][$k])) update_post_meta($p->ID,$k,wp_slash($v));
  foreach($u['fields'] ?? array() as $k=>$v) if($k!=='post_excerpt') update_post_meta($p->ID,$k,wp_slash($v));
  if(!empty($u['desc'])) himachal_aioseo_set($p->ID,array('description'=>$u['desc']));
  return $p->ID;
}

/** Search title and description. District pages read them from their own SEO fields, other pages from AIOSEO, so both are set. */
function himachal_update_apply_seo($u,$p){
  if(!$p) return new WP_Error('missing','Page not found.');
  $set=array_filter(array('title'=>$u['seo_title'] ?? '','description'=>$u['desc'] ?? ''),'strlen');
  if(!$set) return new WP_Error('seo','Nothing to change.');
  $backup=array('seo'=>1,'meta'=>array(),'aioseo'=>himachal_aioseo_get($p->ID));
  foreach($set as $k=>$v) $backup['meta']['seo_'.$k]=get_post_meta($p->ID,'seo_'.$k,true);
  update_post_meta($p->ID,'_ht_seo_backup',wp_slash($backup));
  foreach($set as $k=>$v) update_post_meta($p->ID,'seo_'.$k,wp_slash($v));
  himachal_aioseo_set($p->ID,$set);
  return $p->ID;
}

/** Swap a page's main photo and its credit line. The old photo and text are kept for Undo. */
function himachal_update_apply_photo($u,$p){
  if(!$p) return new WP_Error('missing','Page not found.');
  $att=himachal_import_photo($u['photo']);
  if(is_wp_error($att)) return $att;
  $backup=array('photo_swap'=>1,'post_content'=>$p->post_content,'thumb'=>get_post_meta($p->ID,'_thumbnail_id',true));
  update_post_meta($p->ID,'_ht_photo_backup',wp_slash($backup));
  delete_post_meta($p->ID,'_ht_photo_missing');
  set_post_thumbnail($p->ID,$att);
  $credit=himachal_photo_credit(himachal_updates_data()['photos'][$u['photo']]);
  $text=$p->post_content;
  if(strpos($text,'ht-photo-credit')!==false) $text=preg_replace('#<p class="ht-photo-credit">.*?</p>#s',$credit,$text,1);
  else $text=rtrim($text)."\n".(strpos($text,'<!-- wp:')!==false ? "<!-- wp:html -->\n$credit\n<!-- /wp:html -->" : $credit);
  if($text!==$p->post_content) wp_update_post(wp_slash(array('ID'=>$p->ID,'post_content'=>$text)));
  return $p->ID;
}

function himachal_update_apply($key,$u){
  $mode=$u['mode'] ?? 'replace'; $p=himachal_content_update_find($u);
  if($mode==='photo') return himachal_update_apply_photo($u,$p);
  if($mode==='fix' || $mode==='rule' || $mode==='review') return himachal_update_apply_fix($u,$p);
  if($mode==='seo') return himachal_update_apply_seo($u,$p);
  $read=function($name){
    $f=get_template_directory().'/content-updates/'.$name.'.html';
    return is_readable($f) ? str_replace('href="/','href="'.home_url('/'),file_get_contents($f)) : '';
  };
  $html=$mode==='patch' ? '' : $read($key);
  if($mode!=='patch' && $html==='') return new WP_Error('text','The new text is missing from the theme.');
  if($mode==='create'){
    if($p) return new WP_Error('exists','A page with this address already exists.');
    $id=wp_insert_post(wp_slash(array('post_type'=>$u['type'],'post_status'=>'publish','post_title'=>$u['title'],'post_name'=>$u['slug'],'post_content'=>$html,'post_excerpt'=>$u['fields']['post_excerpt'] ?? '')),true);
    if(is_wp_error($id)) return $id;
    foreach($u['fields'] as $k=>$v) if($k!=='post_excerpt') update_post_meta($id,$k,wp_slash($v));
    update_post_meta($id,'_ht_content_backup',array('created'=>1));
    // Use the same region as the other places in this district.
    foreach(taxonomy_exists('district_region') && !empty($u['fields']['destination_district']) ? himachal_district_destination_ids($u['fields']['destination_district']) : array() as $other){
      $terms=(int)$other===(int)$id ? array() : wp_get_object_terms($other,'district_region',array('fields'=>'ids'));
      if($terms && !is_wp_error($terms)){ wp_set_object_terms($id,array_map('intval',$terms),'district_region'); break; }
    }
    $seo=$u['seo_title'] ?? ($u['type']==='destination' ? $u['title'].' Travel Guide: Places, Best Time, How to Reach' : '');
    $values=array('description'=>$u['desc'] ?? ''); if($seo!=='') $values['title']=$seo;
    himachal_aioseo_set($id,$values);
  } else {
    if(!$p) return new WP_Error('missing','Page not found.');
    $id=$p->ID; $fields=$u['fields']; $clear=himachal_update_clear_keys($u);
    $backup=array('post_content'=>$p->post_content,'post_excerpt'=>$p->post_excerpt,'meta'=>array());
    foreach(array_unique(array_merge(array_keys($fields),$clear)) as $k) if($k!=='post_excerpt') $backup['meta'][$k]=get_post_meta($id,$k,true);
    if(!empty($u['photo'])) $backup['meta']['_thumbnail_id']=get_post_meta($id,'_thumbnail_id',true);
    if(!empty($u['desc'])) $backup['aioseo']=himachal_aioseo_get($id);
    $text=$p->post_content;
    if($mode==='replace') $text=$html;
    if($mode==='insert') $text=himachal_insert_section($text,$html,$read($key.'.end'),$u['type']==='district');
    $missed=0;
    foreach($u['swap'] ?? array() as $s){ if(strpos($text,$s[0])===false) $missed++; $text=str_replace($s[0],$s[1],$text); }
    if($missed && $missed===count($u['swap'])) return new WP_Error('swap','The old wording was not found. The page may have been edited already.');
    update_post_meta($id,himachal_update_backup_key($u),wp_slash($backup));
    if($text!==$p->post_content || isset($fields['post_excerpt'])) wp_update_post(wp_slash(array('ID'=>$id,'post_content'=>$text,'post_excerpt'=>$fields['post_excerpt'] ?? $p->post_excerpt)));
    foreach($clear as $k) delete_post_meta($id,$k);
    foreach($fields as $k=>$v) if($k!=='post_excerpt') update_post_meta($id,$k,wp_slash($v));
    if(!empty($u['desc'])) himachal_aioseo_set($id,array('description'=>$u['desc']));
  }
  if(!empty($u['photo'])) himachal_update_set_photo($id,$u);
  return $id;
}

function himachal_update_undo($u,$p){
  $bk=himachal_update_backup_key($u); $b=get_post_meta($p->ID,$bk,true);
  if(!is_array($b)) return;
  delete_post_meta($p->ID,'_ht_photo_missing');
  if(!empty($b['seo'])){
    foreach($b['meta'] as $k=>$v) himachal_set_meta($p->ID,$k,$v);
    if(is_array($b['aioseo'])) himachal_aioseo_set($p->ID,array_intersect_key($b['aioseo'],array('title'=>1,'description'=>1)));
    delete_post_meta($p->ID,$bk); return;
  }
  if(!empty($b['created'])){ delete_post_meta($p->ID,$bk); wp_trash_post($p->ID); return; }
  if(!empty($b['fix'])){
    wp_update_post(wp_slash(array('ID'=>$p->ID,'post_content'=>$b['post_content'],'post_excerpt'=>$b['post_excerpt'])));
    foreach($b['meta'] as $k=>$v) himachal_set_meta($p->ID,$k,$v);
    if(!empty($b['aioseo'])) himachal_aioseo_set($p->ID,array_intersect_key($b['aioseo'],array('description'=>1)));
    delete_post_meta($p->ID,$bk); return;
  }
  if(!empty($b['photo_swap'])){
    if($b['thumb']) set_post_thumbnail($p->ID,(int)$b['thumb']); else delete_post_thumbnail($p->ID);
    wp_update_post(wp_slash(array('ID'=>$p->ID,'post_content'=>$b['post_content'])));
    delete_post_meta($p->ID,$bk); return;
  }
  wp_update_post(wp_slash(array('ID'=>$p->ID,'post_content'=>$b['post_content'],'post_excerpt'=>$b['post_excerpt'])));
  foreach($b['meta'] as $k=>$v) himachal_set_meta($p->ID,$k,$v);
  if(!empty($b['aioseo'])) himachal_aioseo_set($p->ID,array_intersect_key($b['aioseo'],array('description'=>1)));
  delete_post_meta($p->ID,$bk);
}

function himachal_content_updates_page(){
  $labels=array('ready'=>'Not applied','applied'=>'Applied','photo'=>'Applied, but the photo did not download','exists'=>'A page with this address already exists','missing'=>'Page not found');
  $groups=array('review'=>'Blog review and new links','rule'=>'Rule changes','seo'=>'Search titles and descriptions','fix'=>'Fact-check corrections','create'=>'New pages','photo'=>'New main photos','replace'=>'Rewritten guides','insert'=>'Facts added to your existing text','patch'=>'Small fixes');
  $rows=array(); $ready=0;
  foreach(himachal_content_updates() as $key=>$u){ $st=himachal_update_status($u); $rows[$u['mode'] ?? 'replace'][$key]=array($u,$st); if($st['state']==='ready') $ready++; }
  echo '<div class="wrap"><h1>Himachal content updates</h1><p>Your current version of each page is saved first, and Undo restores it. After applying, edit the pages as usual.</p>';
  if(isset($_GET['done'])) echo '<div class="notice notice-success"><p>'.($_GET['done']==='undo' ? 'The previous version is back.' : 'The update is live.').'</p></div>';
  if(isset($_GET['problem'])) echo '<div class="notice notice-error"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['problem']))).'</p></div>';
  echo '<p><button type="button" class="button button-primary button-hero" id="ht-all"'.disabled($ready,0,false).'>Apply all '.(int)$ready.' remaining updates</button> <strong id="ht-progress" role="status" style="margin-left:12px"></strong></p><p>Make a backup first. Keep this tab open while it runs. It works through one page at a time.</p>';
  foreach($groups as $mode=>$title){
    if(empty($rows[$mode])) continue;
    echo '<h2>'.esc_html($title).'</h2><table class="widefat striped" style="max-width:900px"><thead><tr><th>Page</th><th style="width:30%">Status</th><th style="width:20%">Action</th></tr></thead><tbody>';
    foreach($rows[$mode] as $key=>$row){
      list($u,$st)=$row; $p=$st['post'];
      echo '<tr><td><strong>'.esc_html($u['label']).'</strong>'.($p?'<br><a href="'.esc_url(get_permalink($p)).'" target="_blank" rel="noopener">View page</a>':'').'</td><td class="ht-state">'.esc_html($labels[$st['state']]).'</td><td>';
      $button=function($do,$text,$class='') use($key){
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" data-do="'.esc_attr($do).'" style="display:inline-block;margin:0 6px 4px 0"'.($do==='undo'?' onsubmit="return confirm(\'Put the previous version back? Edits made since applying will be lost.\')"':'').'>';
        wp_nonce_field('himachal_content_'.$key,'_wpnonce',false);
        echo '<input type="hidden" name="action" value="himachal_content"><input type="hidden" name="key" value="'.esc_attr($key).'"><input type="hidden" name="do" value="'.esc_attr($do).'"><button class="button '.esc_attr($class).'">'.esc_html($text).'</button></form>';
      };
      if($st['state']==='ready') $button('apply','Apply','button-primary');
      if($st['state']==='photo') $button('photo','Try photo again','button-primary');
      if(in_array($st['state'],array('applied','photo'),true)) $button('undo','Undo');
      echo '</td></tr>';
    }
    echo '</tbody></table>';
  }
  ?></div>
<script>
document.getElementById('ht-all').addEventListener('click',async function(){
  var forms=[].slice.call(document.querySelectorAll('form[data-do="apply"]')),out=document.getElementById('ht-progress'),bad=0;
  if(!confirm('Apply '+forms.length+' updates now? Each one can be undone.')) return;
  this.disabled=true;
  window.onbeforeunload=function(){ return true; };
  for(var i=0;i<forms.length;i++){
    out.textContent='Working on '+(i+1)+' of '+forms.length+'…';
    var cell=forms[i].closest('tr').querySelector('.ht-state'),data=new FormData(forms[i]); data.append('ajax','1');
    try{
      var r=await fetch(forms[i].getAttribute('action'),{method:'POST',body:data,credentials:'same-origin'}),j=await r.json();
      cell.textContent=j.message; if(!j.ok) bad++;
    }catch(e){ cell.textContent='No answer from the server. Reload and try this one again.'; bad++; }
  }
  window.onbeforeunload=null;
  out.textContent=bad ? 'Finished. '+bad+' need another look. Reload this page to retry them.' : 'Finished. Everything is live.';
});
</script><?php
}

add_action('admin_post_himachal_content',function(){
  $key=sanitize_key($_POST['key'] ?? ''); $all=himachal_content_updates();
  check_admin_referer('himachal_content_'.$key);
  if(!isset($all[$key])) wp_die('Unknown update.');
  $u=$all[$key]; $st=himachal_update_status($u); $p=$st['post']; $do=sanitize_key($_POST['do'] ?? 'apply');
  if($p ? !current_user_can('edit_post',$p->ID) : !(current_user_can('edit_others_posts') && current_user_can('publish_posts'))) wp_die('You cannot edit this page.');
  if(function_exists('set_time_limit')) @set_time_limit(180);
  $r=true;
  if($do==='undo'){
    // A small fix sits on top of the page text, so it has to come off first.
    $m=$u['mode'] ?? 'replace';
    // A blog review edit is always the newest layer on its page, so it comes off first and nothing blocks it.
    if($p && $m==='review') himachal_update_undo($u,$p);
    elseif($p && get_post_meta($p->ID,'_ht_review_backup',true)) $r=new WP_Error('order','Undo the blog review edit for this page first (Blog review table), then undo this one.');
    elseif($p && $m!=='rule' && get_post_meta($p->ID,'_ht_rule_backup',true)) $r=new WP_Error('order','Undo the rule change for this page first (Rule changes table), then undo this one.');
    elseif($p && $m!=='seo' && get_post_meta($p->ID,'_ht_seo_backup',true)) $r=new WP_Error('order','Undo the search title update for this page first (Search titles and descriptions table), then undo this one.');
    elseif($p && !in_array($m,array('fix','seo','rule'),true) && get_post_meta($p->ID,'_ht_fix_backup',true)) $r=new WP_Error('order','Undo the fact-check correction for this page first (Fact-check corrections table), then undo this one.');
    elseif($p && !in_array($m,array('patch','fix','seo','rule'),true) && get_post_meta($p->ID,'_ht_patch_backup',true)) $r=new WP_Error('order','Undo the small fix for this page first (last table), then undo this one.');
    elseif($p) himachal_update_undo($u,$p);
  }
  elseif($do==='photo'){ if($p && $st['state']==='photo') himachal_update_set_photo($p->ID,$u); }
  elseif($st['state']==='ready') $r=himachal_update_apply($key,$u);
  $st=himachal_update_status($u);
  if($st['post']) do_action('litespeed_purge_post',$st['post']->ID);
  if(($u['mode'] ?? '')==='create') do_action('litespeed_purge_all');
  $problem=is_wp_error($r) ? $r->get_error_message() : ($st['state']==='photo' ? 'The text is live, but the photo did not download: '.get_post_meta($st['post']->ID,'_ht_photo_missing',true) : '');
  if(!empty($_POST['ajax'])) wp_send_json(array('ok'=>$problem==='','message'=>$problem ?: 'Applied'));
  $args=array('page'=>'himachal-content-updates'); if($problem) $args['problem']=rawurlencode($problem); else $args['done']=$do==='undo'?'undo':'apply';
  wp_safe_redirect(add_query_arg($args,admin_url('tools.php'))); exit;
});
