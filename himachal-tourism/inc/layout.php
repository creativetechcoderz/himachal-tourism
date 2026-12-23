<?php
/** Guide layout: contents list, facts and help numbers beside the article. */
if (!defined('ABSPATH')) exit;

/** Give every H2 in a guide an ID so the contents list can link to it. */
function himachal_heading_ids($html){
  if(is_admin() || is_feed() || !is_singular(array('post','district','destination','activity','travel_guide')) || !in_the_loop() || !is_main_query()) return $html;
  $used=array('main'=>1,'faq'=>1,'places'=>1,'plan'=>1,'overview'=>1,'guide'=>1,'travel-info'=>1,'at-a-glance'=>1);
  return preg_replace_callback('#<h2\b([^>]*)>(.*?)</h2>#is',function($m) use(&$used){
    if(preg_match('/\bid=/i',$m[1])) return $m[0];
    $id=$base=sanitize_title(wp_strip_all_tags($m[2])) ?: 'section';
    for($n=2;isset($used[$id]);$n++) $id=$base.'-'.$n;
    $used[$id]=1;
    return '<h2 id="'.esc_attr($id).'"'.$m[1].'>'.$m[2].'</h2>';
  },$html);
}
add_filter('the_content','himachal_heading_ids',25);

/** Make wide tables scroll inside their own box on phones. */
add_filter('the_content',function($html){
  if(strpos($html,'<table')===false || strpos($html,'wp-block-table')!==false || strpos($html,'ht-table')!==false) return $html;
  return preg_replace('#<table\b.*?</table>#is','<div class="ht-table" tabindex="0" role="region" aria-label="Table">$0</div>',$html);
},26);

/** Activity details for cards, the season calendar and the sidebar. */
function himachal_activity_info($id){
  $months=array_values(array_filter(array_map('intval',explode(',',(string)get_post_meta($id,'ht_act_months',true))),function($m){ return $m>=1 && $m<=12; }));
  return array(
    'group'=>(string)get_post_meta($id,'ht_act_group',true),
    'level'=>(string)get_post_meta($id,'ht_act_level',true),
    'where'=>(string)get_post_meta($id,'ht_act_where',true),
    'months'=>$months,
  );
}

/** "Mar to Jun, Oct to Nov" from a list of month numbers. */
function himachal_month_ranges($months){
  if(!$months) return '';
  $months=array_unique($months); sort($months);
  if(count($months)===12) return 'All year';
  $runs=array(); $start=$prev=null;
  foreach($months as $m){
    if($prev!==null && $m===$prev+1){ $prev=$m; continue; }
    if($prev!==null) $runs[]=array($start,$prev);
    $start=$prev=$m;
  }
  $runs[]=array($start,$prev);
  if(count($runs)>1 && $runs[0][0]===1 && end($runs)[1]===12){ $last=array_pop($runs); $runs[0][0]=$last[0]; }
  $n=array(1=>'Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec');
  return implode(', ',array_map(function($r) use($n){ return $r[0]===$r[1] ? $n[$r[0]] : $n[$r[0]].' to '.$n[$r[1]]; },$runs));
}

/** Rows of "Label | text" from a Customizer field. */
function himachal_help_rows(){
  $rows=array();
  foreach(preg_split('/\R/',(string)himachal_opt('ht_help_numbers')) as $line){
    $p=array_map('trim',explode('|',$line,2));
    if(count($p)===2 && $p[0]!=='') $rows[]=$p;
  }
  return $rows;
}

/** Sidebar. Contents come from the headings of the finished article. */
function himachal_guide_aside($html,$facts=array(),$map=''){
  preg_match_all('#<h2\b[^>]*\bid="([^"]+)"[^>]*>(.*?)</h2>#is',$html,$h,PREG_SET_ORDER);
  $links=array();
  foreach($h as $m) if(!preg_match('/^sources$/i',trim(wp_strip_all_tags($m[2])))) $links[$m[1]]=wp_strip_all_tags($m[2]);
  if(himachal_get_faqs()) $links['faq']='Common questions';
  echo '<aside class="ht-aside">';
  if($facts || $map){
    echo '<div class="ht-box"><h2>'.($facts?'Quick facts':'Location').'</h2>';
    if($facts){ echo '<dl>'; foreach($facts as $k=>$v) echo '<div><dt>'.esc_html($k).'</dt><dd>'.wp_kses($v,array('a'=>array('href'=>true))).'</dd></div>'; echo '</dl>'; }
    if($map) echo '<a class="ht-map-link" href="'.esc_url($map).'" target="_blank" rel="noopener">Open in Google Maps ↗</a>';
    echo '</div>';
  }
  if($help=himachal_help_rows()){
    echo '<div class="ht-box ht-help"><h2>Need help?</h2><ul>';
    foreach($help as $r) echo '<li><a href="tel:'.esc_attr(preg_replace('/[^0-9+]/','',$r[0])).'">'.esc_html($r[0]).'</a> '.esc_html($r[1]).'</li>';
    echo '</ul></div>';
  }
  if(count($links)>2){
    echo '<details class="ht-box ht-toc" open><summary>On this page</summary><ol>';
    foreach($links as $id=>$t) echo '<li><a href="#'.esc_attr($id).'">'.esc_html($t).'</a></li>';
    echo '</ol></details>';
  }
  echo '</aside>';
}
