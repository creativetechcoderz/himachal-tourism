<?php
/**
 * Links between related pages that the content does not make on its own (SEO audit, 30 Dec 2026).
 * Route guides go inside "How to reach"; the rest go in a short "Plan next" list above Sources.
 * Only the page you see changes: the stored content and the FAQ schema stay as they are.
 */
if (!defined('ABSPATH')) exit;

/** type => slug => list of [path, link text, true when it belongs in "How to reach"]. */
function himachal_related_links(){
  $manali=array('/travel-guides/delhi-to-manali/','Delhi to Manali by bus, car and flight',true);
  $dharamshala=array('/travel-guides/chandigarh-to-dharamshala/','Chandigarh to Dharamshala by bus, car, train and flight',true);
  $kareri=array('/destinations/kareri-lake/','Kareri Lake trek, a two-day walk from the Dharamshala side');
  return array(
    'destination'=>array(
      'manali'=>array($manali),
      'shimla'=>array(array('/travel-guides/delhi-to-shimla/','Delhi to Shimla by toy train, bus, car and flight',true)),
      'dharamshala'=>array($dharamshala,$kareri),
      'mcleod-ganj'=>array($dharamshala,$kareri),
      'triund'=>array($kareri),
      'spiti-valley'=>array(array('/travel-guides/delhi-to-spiti/','Delhi to Spiti: the Kinnaur and Manali routes compared',true)),
      'manikaran'=>array(array('/destinations/kheerganga/','Kheerganga day trek from Barshaini, with the camping rules')),
      'kasol'=>array(array('/things-to-do/camping/','Camping in Himachal: where it is allowed and where it is banned')),
      'bir-billing'=>array(array('/things-to-do/paragliding/','Paragliding in Himachal: sites, seasons and safety checks')),
      'chandratal'=>array(array('/things-to-do/camping/','Camping in Himachal: where it is allowed and where it is banned')),
    ),
    'post'=>array(
      'why-mandi-deserves-more-than-a-stopover'=>array(array('/districts/mandi/','Mandi district guide: all places, best time and how to reach')),
      'kangra-beyond-dharamshala'=>array(array('/districts/kangra/','Kangra district guide: all places, best time and how to reach')),
    ),
  );
}

add_filter('the_content',function($html){
  if(!is_singular() || !in_the_loop() || !is_main_query()) return $html;
  $p=get_post(); $map=himachal_related_links();
  $links=$map[$p->post_type][$p->post_name] ?? array();
  if(!$links) return $html;
  $a=function($l){ return '<a href="'.esc_url(home_url($l[0])).'">'.esc_html($l[1]).'</a>'; };
  $rest=array();
  foreach($links as $l){
    if(strpos($html,'href="'.home_url($l[0]).'"')!==false || strpos($html,'href="'.$l[0].'"')!==false) continue; // already linked
    $line='<p class="ht-route-link"><strong>Full route guide:</strong> '.$a($l).'</p>';
    if(!empty($l[2]) && preg_match('~<h2[^>]*>\s*How to (?:reach|get)[^<]*</h2>.*?</(?:p|table|ul)>~is',$html,$m,PREG_OFFSET_CAPTURE)){
      $end=$m[0][1]+strlen($m[0][0]);
      $html=substr($html,0,$end).$line.substr($html,$end);
    } else $rest[]=$l;
  }
  if($rest){
    $box='<div class="ht-plan-next"><h2>Plan next</h2><ul><li>'.implode('</li><li>',array_map($a,$rest)).'</li></ul></div>';
    if(preg_match('~<h2[^>]*>\s*Sources\s*</h2>~i',$html,$m,PREG_OFFSET_CAPTURE)) $html=substr($html,0,$m[0][1]).$box.substr($html,$m[0][1]);
    elseif(preg_match('~<h2[^>]*>\s*(?:Frequently asked questions|Questions about)~i',$html,$m,PREG_OFFSET_CAPTURE)) $html=substr($html,0,$m[0][1]).$box.substr($html,$m[0][1]);
    else $html.=$box;
  }
  return $html;
},20);
