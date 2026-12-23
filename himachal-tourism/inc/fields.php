<?php
/** "Page extras" box in the editor, and the one-time update for version 9. */
if (!defined('ABSPATH')) exit;

function himachal_extras_types(){ return array('post','district','destination','activity','travel_guide'); }

add_action('add_meta_boxes',function(){
  foreach(himachal_extras_types() as $t) if(post_type_exists($t)) add_meta_box('himachal_extras','Himachal Tourism: Page extras','himachal_render_extras',$t,'normal','default');
},30);

function himachal_extras_input($name,$label,$value,$help='',$type='text'){
  echo '<p><label style="display:block;font-weight:600;margin-bottom:4px" for="'.esc_attr($name).'">'.esc_html($label).'</label>';
  if($type==='textarea') echo '<textarea id="'.esc_attr($name).'" name="'.esc_attr($name).'" rows="2" style="width:100%">'.esc_textarea($value).'</textarea>';
  else echo '<input type="'.esc_attr($type).'" id="'.esc_attr($name).'" name="'.esc_attr($name).'" value="'.esc_attr($value).'" style="width:100%">';
  if($help) echo '<span class="description">'.esc_html($help).'</span>';
  echo '</p>';
}

function himachal_render_extras($post){
  wp_nonce_field('himachal_save_extras','himachal_extras_nonce');
  $t=$post->post_type;
  if($t==='destination'){
    echo '<h3>Quick facts</h3><p>Only the facts you fill in are shown on the page.</p>';
    foreach(himachal_fact_fields() as $k=>$f) himachal_extras_input($k,$f[0],get_post_meta($post->ID,$k,true),$f[1]);
    himachal_extras_input('ht_map_url','Google Maps link',get_post_meta($post->ID,'ht_map_url',true),'Leave empty to link to a map search for this place.','url');
    himachal_extras_input('ht_geo','Latitude, longitude',get_post_meta($post->ID,'ht_geo',true),'Optional, used in schema. Example: 31.7540, 77.1010');
  }
  if($t==='district'){
    $rows=himachal_extra_places($post->ID);
    echo '<h3>Extra places</h3><p>Cards for places that do not have their own destination page yet.</p>';
    for($i=0;$i<4;$i++){
      $r=$rows[$i] ?? array();
      echo '<fieldset style="border:1px solid #dcdcde;padding:4px 12px;margin:0 0 12px"><legend>Place '.($i+1).'</legend>';
      himachal_extras_input("ht_extra_places[$i][name]",'Name',$r['name'] ?? '');
      himachal_extras_input("ht_extra_places[$i][text]",'Description',$r['text'] ?? '','','textarea');
      himachal_extras_input("ht_extra_places[$i][image]",'Image URL',$r['image'] ?? '','Copy it from the Media Library.','url');
      himachal_extras_input("ht_extra_places[$i][credit]",'Photo credit',$r['credit'] ?? '','Links are allowed.','textarea');
      echo '</fieldset>';
    }
  }
  if($t==='activity'){
    $i=himachal_activity_info($post->ID);
    echo '<h3>Activity details</h3><p>Used on the Things to Do page and beside the article.</p>';
    himachal_extras_input('ht_act_group','Group',$i['group'],'Example: Adventure, or Nature and culture. Activities with the same group are shown together.');
    himachal_extras_input('ht_act_level','Suitable for',$i['level'],'Example: Beginners with a guide');
    himachal_extras_input('ht_act_where','Best places',$i['where'],'Example: Bir Billing, Solang');
    echo '<p><strong>Best months</strong></p><p>';
    foreach(array(1=>'Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec') as $m=>$n) echo '<label style="margin-right:12px"><input type="checkbox" name="ht_act_months[]" value="'.$m.'" '.checked(in_array($m,$i['months'],true),true,false).'> '.$n.'</label>';
    echo '</p>';
  }
  if(in_array($t,array('post','activity','travel_guide'),true)){
    $rows=himachal_normalise_faqs(get_post_meta($post->ID,'faq_items',true));
    echo '<h3>FAQs</h3><p>Questions written in the page under a "Frequently asked questions" heading are picked up automatically. Use these boxes to add more. If the same question is in both places, the one here is used.</p>';
    for($i=0;$i<8;$i++){
      himachal_extras_input("ht_faq[$i][0]",'Question '.($i+1),$rows[$i][0] ?? '');
      himachal_extras_input("ht_faq[$i][1]",'Answer '.($i+1),$rows[$i][1] ?? '','','textarea');
    }
    $chosen=array_map('absint',(array)get_post_meta($post->ID,'related_destinations',true));
    echo '<h3>Related destinations</h3><p>Leave all unticked to choose places automatically.</p><div style="columns:3">';
    foreach(get_posts(array('post_type'=>'destination','post_status'=>'publish','posts_per_page'=>-1,'orderby'=>'title','order'=>'ASC')) as $p){
      echo '<label style="display:block"><input type="checkbox" name="ht_related[]" value="'.(int)$p->ID.'" '.checked(in_array($p->ID,$chosen,true),true,false).'> '.esc_html($p->post_title).'</label>';
    }
    echo '</div>';
  }
}

function himachal_set_meta($id,$key,$value){
  if($value==='' || $value===array()) delete_post_meta($id,$key); else update_post_meta($id,$key,wp_slash($value));
}

add_action('save_post',function($id){
  if(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
  if(!isset($_POST['himachal_extras_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['himachal_extras_nonce'])),'himachal_save_extras')) return;
  $t=get_post_type($id);
  if(!in_array($t,himachal_extras_types(),true) || !current_user_can('edit_post',$id)) return;
  $in=wp_unslash($_POST);
  if($t==='destination'){
    foreach(array_keys(himachal_fact_fields()) as $k) himachal_set_meta($id,$k,sanitize_text_field($in[$k] ?? ''));
    himachal_set_meta($id,'ht_map_url',esc_url_raw($in['ht_map_url'] ?? ''));
    himachal_set_meta($id,'ht_geo',preg_match('/^\s*-?\d{1,2}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?\s*$/',$in['ht_geo'] ?? '') ? trim($in['ht_geo']) : '');
  }
  if($t==='activity'){
    foreach(array('ht_act_group','ht_act_level','ht_act_where') as $k) himachal_set_meta($id,$k,sanitize_text_field($in[$k] ?? ''));
    himachal_set_meta($id,'ht_act_months',implode(',',array_filter(array_map('absint',(array)($in['ht_act_months'] ?? array())))));
  }
  if($t==='district'){
    $rows=array();
    foreach((array)($in['ht_extra_places'] ?? array()) as $r){
      $name=sanitize_text_field($r['name'] ?? '');
      if($name!=='') $rows[]=array('name'=>$name,'text'=>sanitize_textarea_field($r['text'] ?? ''),'image'=>esc_url_raw($r['image'] ?? ''),'credit'=>wp_kses($r['credit'] ?? '',array('a'=>array('href'=>true))));
    }
    himachal_set_meta($id,'ht_extra_places',$rows);
  }
  if(in_array($t,array('post','activity','travel_guide'),true)){
    $rows=array();
    foreach((array)($in['ht_faq'] ?? array()) as $r){
      $q=sanitize_text_field($r[0] ?? ''); $a=sanitize_textarea_field($r[1] ?? '');
      if($q!=='' && $a!=='') $rows[]=array($q,$a);
    }
    himachal_set_meta($id,'faq_items',$rows);
    himachal_set_meta($id,'related_destinations',array_values(array_filter(array_map('absint',(array)($in['ht_related'] ?? array())))));
  }
},25);

/**
 * Runs once. Moves text that used to be written in the theme files into WordPress fields,
 * so it can be edited in the dashboard.
 */
add_action('init',function(){
  if(get_option('himachal_data_version')==='9' || !post_type_exists('destination') || !post_type_exists('district')) return;
  update_option('himachal_data_version','9');
  foreach(himachal_district_fallbacks() as $slug=>$district){
    $p=get_page_by_path($slug,OBJECT,'destination');
    if($p && trim((string)get_post_meta($p->ID,'destination_district',true))==='') update_post_meta($p->ID,'destination_district',$district);
  }
  $b=get_page_by_path('bilaspur',OBJECT,'district');
  if(!$b) return;
  foreach(array(
    'seo_title'=>'Bilaspur District Travel Guide: Places to Visit & Things to Do',
    'seo_description'=>'Explore Bilaspur, Himachal Pradesh: Gobind Sagar Lake, Shri Naina Devi Ji, Bhakra Dam, Kandrour Bridge, local fairs, best time to visit and practical travel tips.',
  ) as $k=>$v){
    $old=get_post_meta($b->ID,$k,true);
    if($old!=='' && $old!==$v) update_post_meta($b->ID,'_ht_previous_'.$k,wp_slash($old));
    update_post_meta($b->ID,$k,$v);
  }
  if(!get_post_meta($b->ID,'ht_extra_places',true)){
    $dam=content_url('uploads/2026/11/bhakra-dam-bilaspur-commons.jpg');
    update_post_meta($b->ID,'ht_extra_places',array(
      array('name'=>'Gobind Sagar Lake','text'=>'The district’s defining landscape, formed by the Bhakra project on the Sutlej. Enjoy wide water views from suitable public viewpoints.','image'=>(string)get_the_post_thumbnail_url($b->ID,'large'),'credit'=>''),
      array('name'=>'Bhakra Dam Region','text'=>'The landmark dam and reservoir project transformed the Sutlej valley. Visitor access is controlled, so confirm current permissions before travelling.','image'=>$dam,'credit'=>'Photo: Apar Singh Bataan, <a href="https://creativecommons.org/licenses/by-sa/3.0/">CC BY-SA 3.0</a> via <a href="https://commons.wikimedia.org/wiki/File:Bhakra_Dam,_Bilaspur.jpg">Wikimedia Commons</a>'),
    ));
  }
},99);

/** After a theme update, clear LiteSpeed Cache so visitors get the new pages. */
add_action('init',function(){
  if(get_option('himachal_theme_version')===HIMACHAL_THEME_VERSION) return;
  update_option('himachal_theme_version',HIMACHAL_THEME_VERSION);
  do_action('litespeed_purge_all');
},100);

/** Runs once: starting values for the new activity details. Existing values are never replaced. */
add_action('init',function(){
  if(get_option('himachal_activity_data')==='1' || !post_type_exists('activity')) return;
  update_option('himachal_activity_data','1');
  foreach(array(
    'trekking'=>array('Adventure','All levels, by route','Triund, Kasol, Manali','3,4,5,6,9,10,11'),
    'paragliding'=>array('Adventure','Beginners, with a pilot','Bir Billing, Solang','3,4,5,6,10,11'),
    'river-rafting'=>array('Adventure','Beginners, with a guide','Beas River near Kullu','4,5,6,10'),
    'camping'=>array('Adventure','Beginners at private sites','Kasol, Manali, Spiti','4,5,6,9,10'),
    'skiing'=>array('Adventure','Beginners, with lessons','Solang, Narkanda, Kufri','1,2,3'),
    'nature-wildlife'=>array('Nature and culture','Everyone','Great Himalayan National Park, Renuka Lake','3,4,5,6,10,11'),
    'temple-monastery-visits'=>array('Nature and culture','Everyone','Baijnath, Chintpurni, Naina Devi','1,2,3,4,5,6,7,8,9,10,11,12'),
    'village-culture-experiences'=>array('Nature and culture','Everyone','Sangla, Spiti, Bir','4,5,6,9,10,11'),
  ) as $slug=>$v){
    $p=get_page_by_path($slug,OBJECT,'activity');
    if(!$p) continue;
    foreach(array('ht_act_group','ht_act_level','ht_act_where','ht_act_months') as $i=>$k) if((string)get_post_meta($p->ID,$k,true)==='') update_post_meta($p->ID,$k,$v[$i]);
  }
},99);
