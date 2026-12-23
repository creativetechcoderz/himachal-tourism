<?php
/**
 * Site search and internal link paths.
 *
 * Search: only real guide content is searched, a page whose title matches comes first,
 * and districts and destinations come before blog posts. ?type=district (etc.) filters.
 *
 * Links: page text written with /destination/, /district/ or /travel-guide/ is shown with the
 * live addresses (/destinations/, /districts/, /travel-guides/), so visitors and Google skip the 301.
 */
if (!defined('ABSPATH')) exit;

/** Post types shown in search, in the order they rank, with their labels. */
function himachal_search_types(){
  return array(
    'district'     => array('District guide', 'Districts'),
    'destination'  => array('Destination', 'Destinations'),
    'activity'     => array('Things to do', 'Things to do'),
    'travel_guide' => array('Travel guide', 'Travel guides'),
    'post'         => array('Travel story', 'Stories'),
    'page'         => array('Page', 'Pages'),
  );
}

/** Only the types that exist on this site (the Core plugin registers the custom ones). */
function himachal_search_type_keys(){
  return array_values(array_filter(array_keys(himachal_search_types()), 'post_type_exists'));
}

/** The ?type= filter, if it names a searchable type. */
function himachal_search_type_filter(){
  $t = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : '';
  return in_array($t, himachal_search_type_keys(), true) ? $t : '';
}

/** Utility pages that are never a useful search answer. */
function himachal_search_excluded_ids(){
  $ids = array();
  foreach (array('privacy-policy', 'terms', 'contact', 'about') as $path) {
    $p = get_page_by_path($path);
    if ($p) $ids[] = $p->ID;
  }
  $blog = (int) get_option('page_for_posts');
  if ($blog) $ids[] = $blog;
  return $ids;
}

function himachal_search_query($q){
  if (is_admin() || !$q->is_main_query() || !$q->is_search()) return;
  $type = himachal_search_type_filter();
  $q->set('post_type', $type ? array($type) : himachal_search_type_keys());
  $q->set('post_status', 'publish');
  $q->set('posts_per_page', 12);
  $q->set('post__not_in', himachal_search_excluded_ids());
}
add_action('pre_get_posts', 'himachal_search_query');

/** Title matches first (exact, then starts with, then contains), then by type, then A to Z. */
function himachal_search_orderby($orderby, $q){
  if (is_admin() || !$q->is_main_query() || !$q->is_search()) return $orderby;
  global $wpdb;
  $s = trim((string) $q->get('s'));
  if ($s === '') return $orderby;
  $like = $wpdb->esc_like($s);
  $types = himachal_search_type_keys();
  $field = "FIELD({$wpdb->posts}.post_type," . implode(',', array_map(function ($t) use ($wpdb) { return $wpdb->prepare('%s', $t); }, $types)) . ')';
  return $wpdb->prepare(
    "CASE WHEN {$wpdb->posts}.post_title = %s THEN 0 WHEN {$wpdb->posts}.post_title LIKE %s THEN 1 WHEN {$wpdb->posts}.post_title LIKE %s THEN 2 WHEN {$wpdb->posts}.post_excerpt LIKE %s THEN 3 ELSE 4 END ASC, ",
    $s, $like . '%', '%' . $like . '%', '%' . $like . '%'
  ) . $field . " ASC, {$wpdb->posts}.post_title ASC";
}
add_filter('posts_search_orderby', 'himachal_search_orderby', 10, 2);

/** How many results each type has, for the filter buttons. */
function himachal_search_counts($s){
  $counts = array();
  $ids = get_posts(array(
    's' => $s, 'post_type' => himachal_search_type_keys(), 'post_status' => 'publish',
    'posts_per_page' => 300, 'fields' => 'ids', 'no_found_rows' => true,
    'post__not_in' => himachal_search_excluded_ids(), 'suppress_filters' => false,
  ));
  foreach ($ids as $id) {
    $t = get_post_type($id);
    $counts[$t] = ($counts[$t] ?? 0) + 1;
  }
  return $counts;
}

/** Label shown above a result. */
function himachal_search_label($post_id = 0){
  $post_id = $post_id ?: get_the_ID();
  $type = get_post_type($post_id);
  if ($type === 'destination') {
    $d = himachal_destination_district($post_id);
    if ($d) return $d . ' district';
  }
  return himachal_search_types()[$type][0] ?? 'Page';
}

/* ---------- Internal link paths ---------- */

/** Old addresses that moved somewhere other than the plural path. Also used by the 301 redirects. */
function himachal_legacy_redirect_map(){
  return array(
    'home' => home_url('/'),
    'about-us' => home_url('/about/'),
    'contacts' => home_url('/contact/'),
    'blog-list' => home_url('/blog/'),
    'best-time-to-visit-himachal-pradesh-season-wise-travel-guide' => home_url('/travel-guides/best-time-to-visit-himachal-pradesh/'),
    'destination/solan' => home_url('/districts/solan/'),
    'destination/shimla' => home_url('/destinations/shimla/'),
    'destination/kullu' => home_url('/districts/kullu/'),
    'destination/chamba' => home_url('/districts/chamba/'),
    'destination/hamirpur' => home_url('/districts/hamirpur/'),
    'destination/kangra-tourism' => home_url('/districts/kangra/'),
    'destination/manali' => home_url('/destinations/manali/'),
  );
}

/** Rewrite href="…/destination/x/" (and district, travel-guide) to the live address. */
function himachal_fix_link_paths($html){
  if (strpos($html, '/destination/') === false && strpos($html, '/district/') === false && strpos($html, '/travel-guide/') === false) return $html;
  $home = untrailingslashit(home_url());
  $host = preg_quote(preg_replace('#^https?:#', '', $home), '#');
  $plural = array('destination' => 'destinations', 'district' => 'districts', 'travel-guide' => 'travel-guides');
  $legacy = himachal_legacy_redirect_map();
  return preg_replace_callback(
    '#(href=["\'])(?:https?:' . $host . ')?/(destination|district|travel-guide)/([a-z0-9-]+)/?(["\'\#?])#i',
    function ($m) use ($home, $plural, $legacy) {
      $key = strtolower($m[2]) . '/' . strtolower($m[3]);
      $url = $legacy[$key] ?? $home . '/' . $plural[strtolower($m[2])] . '/' . $m[3] . '/';
      return $m[1] . $url . $m[4];
    },
    $html
  );
}
add_filter('the_content', 'himachal_fix_link_paths', 20);
