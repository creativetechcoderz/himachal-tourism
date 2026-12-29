<?php if (!defined('ABSPATH')) exit;
$ht_districts = get_posts(array('post_type' => 'district', 'post_status' => 'publish', 'posts_per_page' => 12, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true));
?><footer class="site-footer"><div class="container">
<div class="footer-top">
  <div class="footer-brand">
    <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="Himachal Tourism home"><img src="<?php echo esc_url(get_template_directory_uri().'/assets/images/logo.webp'); ?>" width="360" height="85" loading="lazy" decoding="async" alt="Himachal Tourism"></a>
    <p><?php echo esc_html(himachal_opt('ht_footer_about')); ?></p>
    <div class="footer-tagline">Dev Bhoomi · Land of Gods</div>
    <a class="footer-cta" href="<?php echo esc_url(get_post_type_archive_link('district') ?: home_url('/districts/')); ?>">Plan by district <span aria-hidden="true">→</span></a>
  </div>
  <div class="footer-links">
    <div><h3>Explore</h3><ul>
      <li><a href="<?php echo esc_url(get_post_type_archive_link('district')); ?>">Districts</a></li>
      <li><a href="<?php echo esc_url(get_post_type_archive_link('destination')); ?>">Destinations</a></li>
      <li><a href="<?php echo esc_url(get_post_type_archive_link('activity')); ?>">Things to Do</a></li>
      <li><a href="<?php echo esc_url(get_post_type_archive_link('travel_guide')); ?>">Travel Guide</a></li>
      <li><a href="<?php echo esc_url(($b = (int) get_option('page_for_posts')) ? get_permalink($b) : home_url('/blog/')); ?>">Blog</a></li>
    </ul></div>
    <?php if ($ht_districts) : ?><div class="footer-districts"><h3>Districts</h3><ul>
      <?php foreach ($ht_districts as $ht_d) : ?><li><a href="<?php echo esc_url(get_permalink($ht_d)); ?>"><?php echo esc_html(get_the_title($ht_d)); ?></a></li><?php endforeach; ?>
    </ul></div><?php endif; ?>
    <div><h3>Plan your trip</h3><ul>
      <?php foreach (array('himachal-travel-guide-for-first-time-visitors' => 'First-time visitors', 'how-to-reach-himachal-pradesh' => 'How to reach', 'best-time-to-visit-himachal-pradesh' => 'Best time to visit', 'himachal-road-status' => 'Road and pass status', 'himachal-permits-guide' => 'Permits') as $ht_slug => $ht_name) : $ht_g = get_page_by_path($ht_slug, OBJECT, 'travel_guide'); if ($ht_g && $ht_g->post_status === 'publish') : ?><li><a href="<?php echo esc_url(get_permalink($ht_g)); ?>"><?php echo esc_html($ht_name); ?></a></li>
      <?php endif; endforeach; ?></ul></div>
    <div><h3>Popular</h3><ul>
      <?php foreach (himachal_popular_ids(5) as $ht_id) : ?><li><a href="<?php echo esc_url(get_permalink($ht_id)); ?>"><?php echo esc_html(get_the_title($ht_id)); ?></a></li><?php endforeach; ?>
    </ul></div>
    <div><h3>Information</h3><ul>
      <li><a href="<?php echo esc_url(home_url('/about/')); ?>">About</a></li>
      <?php foreach (array('about-the-team' => 'Our team', 'editorial-policy' => 'Editorial policy', 'corrections' => 'Corrections') as $ht_slug => $ht_name) : if (get_page_by_path($ht_slug)) : ?><li><a href="<?php echo esc_url(home_url('/' . $ht_slug . '/')); ?>"><?php echo esc_html($ht_name); ?></a></li>
      <?php endif; endforeach; ?><li><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a></li>
      <li><a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">Privacy Policy</a></li>
      <li><a href="<?php echo esc_url(home_url('/terms/')); ?>">Terms</a></li>
    </ul></div>
  </div>
</div>
<?php if ($ht_note = himachal_opt('ht_footer_disclaimer')) : ?><p class="footer-disclaimer"><?php echo esc_html($ht_note); ?></p><?php endif; ?>
<div class="footer-bottom"><span>© <?php echo esc_html(date('Y')); ?> himachal-tourism.com · Independent Himachal travel information portal</span><a class="footer-top-link" href="#top">Back to top <span aria-hidden="true">↑</span></a></div>
</div></footer><?php $wa = get_theme_mod('whatsapp_number'); if ($wa) : ?><a class="whatsapp" href="https://wa.me/<?php echo esc_attr(preg_replace('/\D+/', '', $wa)); ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><span>WA</span></a><?php endif; ?><?php wp_footer(); ?></body></html>
