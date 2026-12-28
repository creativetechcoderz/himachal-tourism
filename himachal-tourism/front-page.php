<?php
get_header();

$home_defaults = array(
    'hero_eyebrow'=>'Dev Bhoomi · Land of Gods',
    'hero_heading'=>'Discover the soul of Himachal.',
    'hero_intro'=>'Explore Himalayan valleys, quiet villages, ancient temples, adventure destinations and the stories that make every corner of Himachal Pradesh worth discovering.',
    'hero_primary_label'=>'Explore 12 Districts',
    'hero_secondary_label'=>'Discover destinations',
    'welcome_label'=>'WELCOME TO HIMACHAL',
    'welcome_heading'=>'Where every valley has a story.',
    'welcome_body'=>'Himachal Pradesh is a land of high mountains, green valleys, sacred places, rivers, forests and living traditions. This portal helps you explore the state district by district, destination by destination.',
    'district_kicker'=>'Explore by region','district_heading'=>'12 districts. One incredible state.','district_intro'=>'Start with a district to discover its places, culture, food, activities, travel tips and nearby attractions.',
    'explorer_kicker'=>'District explorer','explorer_heading'=>'Find your corner of Himachal.','explorer_body'=>'From the green valleys of Kangra and Kullu to the high landscapes of Kinnaur and Lahaul & Spiti, choose a district and start exploring places, culture, food and experiences.',
    'destination_kicker'=>'Places to go','destination_heading'=>'Popular destinations',
    'experience_kicker'=>'Choose your experience','experience_heading'=>'Find your kind of Himachal.','experience_intro'=>'Adventure, spirituality, snow, nature and local life all have a place here.',
    'guides_kicker'=>'Plan your trip','guides_heading'=>'Travel guides that help you go.',
    'gallery_kicker'=>'Visual stories','gallery_heading'=>'Experience Himachal.','gallery_note'=>'A growing collection of Himalayan landscapes, heritage, culture and outdoor experiences.',
    'faq_kicker'=>'Good to know','faq_heading'=>'Quick answers for your Himachal trip.','faq_intro'=>'District and destination pages provide more detailed, location-specific answers.',
    'final_kicker'=>'Your Himalayan journey starts here','final_heading'=>'Which part of Himachal will you discover first?','final_button'=>'Explore Himachal'
);
foreach ($home_defaults as $key=>$default) {
    $value = himachal_home_meta($key);
    $value = is_string($value) ? trim(himachal_clean_text($value)) : $value;
    $home_defaults[$key] = ($value !== '' && $value !== array()) ? $value : $default;
}
$hc = function($key) use ($home_defaults) { return $home_defaults[$key] ?? ''; };

// Only free (Wikimedia Commons) photos are shown. Each comes from a page's main photo, so its credit is on that page.
$hero_attachment_id = himachal_free_image_id(function_exists('ht_core_home_meta') ? (int) ht_core_home_meta('hero_image_id') : 0)
    ?: himachal_free_image_id((int) get_post_thumbnail_id((int) get_option('page_on_front')))
    ?: himachal_page_photo('district','kangra');
$default_hero = get_template_directory_uri().'/assets/images/himachal-fallback.svg';
$hero = $hero_attachment_id ? wp_get_attachment_image_url($hero_attachment_id,'full') : $default_hero;
$hero_alt = $hero_attachment_id ? (get_post_meta($hero_attachment_id,'_wp_attachment_image_alt',true) ?: 'Himalayan mountain landscape in Himachal Pradesh') : 'Himalayan mountain landscape in Himachal Pradesh';
$photo_url = function($type,$slug) { $id = himachal_page_photo($type,$slug); return $id ? wp_get_attachment_image_url($id,'large') : ''; };
$visual_images = array_values(array_filter([
    $photo_url('district','kangra'), $photo_url('district','kullu'), $photo_url('destination','shimla'),
    $photo_url('destination','bir-billing'), $photo_url('destination','kangra-valley-tea-gardens'),
])) ?: [$default_hero];
$destination_images = [];
$experience_images = [
    'adventure' => $photo_url('destination','bir-billing') ?: $visual_images[0],
    'spiritual' => $photo_url('destination','baijnath') ?: $visual_images[0],
    'nature' => $photo_url('district','kullu') ?: $visual_images[0],
    'winter' => $photo_url('destination','spiti-valley') ?: $visual_images[0],
];

$districts = new WP_Query([
    'post_type' => 'district',
    'posts_per_page' => 12,
    'orderby' => 'title',
    'order' => 'ASC',
    'no_found_rows' => true,
]);
$destinations = new WP_Query([
    'post_type' => 'destination',
    'post__in' => himachal_popular_ids(6) ?: [0],
    'orderby' => 'post__in',
    'posts_per_page' => 6,
    'no_found_rows' => true,
]);
// Seasonal picks: guides that fit the time of year (no monsoon guide in winter) and, in winter, a row of blog posts.
$season = himachal_home_season();
$off_season = $season['key']==='monsoon' ? [] : ['himachal-monsoon-travel'];
$guide_posts = himachal_pick_posts('travel_guide',$season['guides'],3,$off_season);
$season_posts = $season['posts'] ? himachal_pick_posts('post',$season['posts'],3,[],$season['fill'] ?? [],false) : [];
$district_colors = ['blue','gold','orange','green'];
?>

<main id="main" class="site-main">
<section class="hero-v2 <?php echo $hero ? 'hero-v2-image' : ''; ?>">
    <?php if ($hero_attachment_id) : echo wp_get_attachment_image($hero_attachment_id,'full',false,['class'=>'hero-v2-media','sizes'=>'100vw','fetchpriority'=>'high','decoding'=>'async','alt'=>$hero_alt]); else : ?><img class="hero-v2-media" src="<?php echo esc_url($hero); ?>" width="2200" height="1200" fetchpriority="high" decoding="async" alt="<?php echo esc_attr($hero_alt); ?>"><?php endif; ?>
    <div class="hero-v2-overlay"></div>
    <?php $hero_credit = $hero_attachment_id ? trim((string) wp_get_attachment_caption($hero_attachment_id)) : ''; if ($hero_credit) : ?><p class="hero-v2-credit"><?php echo esc_html($hero_credit); ?></p><?php endif; ?>
    <div class="container hero-v2-inner">
        <div class="hero-v2-copy">
            <span class="eyebrow-pill"><span></span> <?php echo esc_html($hc('hero_eyebrow')); ?></span>
            <h1><?php echo esc_html($hc('hero_heading')); ?></h1>
            <p><?php echo esc_html($hc('hero_intro')); ?></p>
            <div class="hero-v2-actions">
                <a class="btn btn-gold btn-large" href="#districts"><?php echo esc_html($hc('hero_primary_label')); ?> <span>↗</span></a>
                <a class="hero-text-link" href="<?php echo esc_url(get_post_type_archive_link('destination')); ?>"><?php echo esc_html($hc('hero_secondary_label')); ?> <span>→</span></a>
            </div>
        </div>
        <div class="hero-v2-scroll"><span></span> Scroll to explore</div>
    </div>
    <div class="hero-v2-bottom">
        <div class="container hero-stat-row">
            <?php foreach (himachal_site_counts() as $ht_stat) : ?><a href="<?php echo esc_url($ht_stat['url']); ?>"><strong><?php echo esc_html($ht_stat['n']); ?></strong><span><?php echo esc_html($ht_stat['label']); ?></span></a><?php endforeach; ?>
        </div>
    </div>
</section>

<section class="intro-v2 section-v2">
    <div class="container intro-grid">
        <div class="intro-label"><span class="vertical-line"></span><span><?php echo esc_html($hc('welcome_label')); ?></span></div>
        <div>
            <h2><?php echo esc_html($hc('welcome_heading')); ?></h2>
            <p class="lead"><?php echo esc_html($hc('welcome_body')); ?></p>
            <a class="inline-arrow" href="<?php echo esc_url(get_post_type_archive_link('district')); ?>">Explore Himachal <span>→</span></a>
        </div>
        <div class="intro-facts">
            <?php $ht_counts = himachal_site_counts(); ?>
            <div><strong><?php echo esc_html($ht_counts['district']['n']); ?></strong><span>Districts to explore</span></div>
            <div><strong><?php echo esc_html($ht_counts['destination']['n']); ?></strong><span>Places with a full guide</span></div>
            <div><strong><?php echo esc_html(himachal_count_published('travel_guide') + himachal_count_published('post')); ?></strong><span>Travel guides and stories</span></div>
        </div>
    </div>
</section>

<section class="section-v2 districts-v2" id="districts">
    <div class="container">
        <div class="section-heading-v2">
            <div><span class="kicker-v2"><?php echo esc_html($hc('district_kicker')); ?></span><h2><?php echo esc_html($hc('district_heading')); ?></h2></div>
            <div class="heading-side"><p><?php echo esc_html($hc('district_intro')); ?></p><a class="inline-arrow" href="<?php echo esc_url(get_post_type_archive_link('district')); ?>">View all districts <span>→</span></a></div>
        </div>
        <div class="districts-v2-grid">
            <?php $i = 0; if ($districts->have_posts()) : while ($districts->have_posts()) : $districts->the_post(); $color = $district_colors[$i % count($district_colors)]; $initial = strtoupper(substr(get_the_title(), 0, 1)); ?>
                <a class="district-tile district-<?php echo esc_attr($color); ?>" href="<?php the_permalink(); ?>">
                    <div class="district-tile-art" <?php if (!has_post_thumbnail()) : ?>style="background-image:linear-gradient(180deg,rgba(5,25,57,.05),rgba(5,25,57,.48)),url('<?php echo esc_url($visual_images[$i % count($visual_images)]); ?>');background-size:cover;background-position:center;"<?php endif; ?>>
                        <?php if (has_post_thumbnail()) : the_post_thumbnail('large', ['loading'=>'lazy','decoding'=>'async']); else : ?><img src="<?php echo esc_url($visual_images[$i % count($visual_images)]); ?>" width="1200" height="800" loading="lazy" decoding="async" alt="<?php echo esc_attr(get_the_title()); ?> Himachal Pradesh landscape"><span class="district-initial"><?php echo esc_html($initial); ?></span><?php endif; ?>
                        <span class="tile-number"><?php echo sprintf('%02d', $i + 1); ?></span>
                    </div>
                    <div class="district-tile-body"><h3><?php the_title(); ?></h3><span>Explore district <b>↗</b></span></div>
                </a>
            <?php $i++; endwhile; wp_reset_postdata(); else : ?>
                <div class="empty-state">District guides are on the way.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="explorer-v2 section-v2">
    <div class="container">
        <div class="explorer-card explorer-card-v2">
            <div class="explorer-copy"><span class="kicker-v2"><?php echo esc_html($hc('explorer_kicker')); ?></span><h2><?php echo esc_html($hc('explorer_heading')); ?></h2><p><?php echo esc_html($hc('explorer_body')); ?></p><div class="explorer-links"><?php $featured_ids=function_exists('ht_core_featured_districts')?ht_core_featured_districts():array(); if(!$featured_ids){$featured_ids=get_posts(array('post_type'=>'district','posts_per_page'=>4,'fields'=>'ids','orderby'=>'title','order'=>'ASC','no_found_rows'=>true));} foreach($featured_ids as $fid): $fp=get_post($fid); if(!$fp) continue; ?><a href="<?php echo esc_url(get_permalink($fid)); ?>"><?php echo esc_html(get_the_title($fid)); ?> <span>↗</span></a><?php endforeach; ?></div><a class="btn btn-gold" href="<?php echo esc_url(get_post_type_archive_link('district')); ?>">Explore all districts</a></div>
            <div class="explorer-visual explorer-photo" style="background-image:linear-gradient(180deg,rgba(7,29,22,.05),rgba(7,29,22,.62)),url('<?php echo esc_url($visual_images[0]); ?>');">
                <div class="explorer-photo-caption"><span>Himalayan landscapes</span><strong>One state, many ways to explore.</strong></div>
            </div>
        </div>
    </div>
</section>

<section class="section-v2 destinations-v2">
    <div class="container">
        <div class="section-heading-v2 compact">
            <div><span class="kicker-v2"><?php echo esc_html($hc('destination_kicker')); ?></span><h2><?php echo esc_html($hc('destination_heading')); ?></h2></div>
            <a class="inline-arrow" href="<?php echo esc_url(get_post_type_archive_link('destination')); ?>">View all destinations <span>→</span></a>
        </div>
        <div class="destination-v2-grid">
            <?php if ($destinations->have_posts()) : while ($destinations->have_posts()) : $destinations->the_post(); ?>
                <article class="destination-tile">
                    <?php $destination_name = get_the_title(); $destination_image = $destination_images[$destination_name] ?? $visual_images[0]; ?>
                    <a href="<?php the_permalink(); ?>" class="destination-image" <?php if (!has_post_thumbnail()) : ?>style="background-image:linear-gradient(180deg,rgba(4,25,18,.02),rgba(4,25,18,.55)),url('<?php echo esc_url($destination_image); ?>');"<?php endif; ?>>
                        <?php if (has_post_thumbnail()) : the_post_thumbnail('large', ['loading'=>'lazy','decoding'=>'async']); else : ?><span class="image-placeholder"><?php echo esc_html($destination_name); ?></span><?php endif; ?>
                        <span class="destination-arrow">↗</span>
                    </a>
                    <div class="destination-copy"><span class="small-label">Destination</span><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(himachal_excerpt(16)); ?></p></div>
                </article>
            <?php endwhile; wp_reset_postdata(); else : ?>
                <div class="empty-state">Destination guides are on the way.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section-v2 experiences-v2">
    <div class="container">
        <div class="section-heading-v2 compact"><div><span class="kicker-v2"><?php echo esc_html($hc('experience_kicker')); ?></span><h2><?php echo esc_html($hc('experience_heading')); ?></h2></div></div>
        <div class="experience-v2-grid">
            <?php $home_experiences = function_exists('ht_core_home_meta') ? ht_core_home_meta('experiences') : array(); if (!is_array($home_experiences) || !$home_experiences) $home_experiences = [['Adventure','Trekking, paragliding, rafting and mountain experiences.','adventure'],['Spiritual','Temples, monasteries, sacred valleys and quiet places.','spiritual'],['Nature','Forests, rivers, lakes, valleys and peaceful escapes.','nature'],['Snow & Winter','Snowy landscapes, winter activities and mountain stays.','winter']]; foreach ($home_experiences as $ei=>$experience) : $ekey = sanitize_key($experience[2] ?? 'nature'); $eimage = $experience_images[$ekey] ?? $visual_images[$ei % count($visual_images)]; ?>
                <a href="<?php echo esc_url(get_post_type_archive_link('activity')); ?>" class="experience-v2 <?php echo esc_attr($ekey); ?>" style="background-image:linear-gradient(180deg,rgba(7,29,48,.08),rgba(7,29,48,.82)),url('<?php echo esc_url($eimage); ?>');"><span class="experience-num"><?php echo sprintf('%02d',$ei+1); ?></span><span class="experience-icon">↗</span><div><h3><?php echo esc_html($experience[0] ?? 'Experience'); ?></h3><p><?php echo esc_html($experience[1] ?? ''); ?></p></div></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-v2 guides-v2">
    <div class="container">
        <div class="section-heading-v2 compact"><div><span class="kicker-v2"><?php echo esc_html($hc('guides_kicker')); ?></span><h2><?php echo esc_html($hc('guides_heading')); ?></h2></div><a class="inline-arrow" href="<?php echo esc_url(get_post_type_archive_link('travel_guide')); ?>">View all guides <span>→</span></a></div>
        <div class="guide-v2-grid">
            <?php if ($guide_posts) : foreach ($guide_posts as $post) : setup_postdata($post); ?>
                <article class="guide-v2-card"><a class="guide-image" href="<?php the_permalink(); ?>"><?php if (has_post_thumbnail()) : the_post_thumbnail('large',['loading'=>'lazy']); else : ?><span>TRAVEL GUIDE</span><?php endif; ?></a><div class="guide-copy"><span class="small-label">Travel guide</span><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(himachal_excerpt(20)); ?></p><a class="inline-arrow" href="<?php the_permalink(); ?>">Read guide <span>→</span></a></div></article>
            <?php endforeach; wp_reset_postdata(); else : ?>
                <div class="empty-state">Travel guides are on the way.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($season_posts) : ?>
<section class="section-v2 season-v2">
    <div class="container">
        <div class="section-heading-v2 compact"><div><span class="kicker-v2"><?php echo esc_html($season['kicker']); ?></span><h2><?php echo esc_html($season['heading']); ?></h2></div><a class="inline-arrow" href="<?php echo esc_url((get_option('page_for_posts') ? get_permalink((int) get_option('page_for_posts')) : home_url('/blog/'))); ?>">All blog posts <span>→</span></a></div>
        <div class="guide-v2-grid">
            <?php foreach ($season_posts as $post) : setup_postdata($post); ?>
                <article class="guide-v2-card"><a class="guide-image" href="<?php the_permalink(); ?>"><?php if (has_post_thumbnail()) : the_post_thumbnail('large',['loading'=>'lazy']); else : ?><span>BLOG</span><?php endif; ?></a><div class="guide-copy"><span class="small-label">Blog · <?php echo esc_html(get_the_date('j M Y')); ?></span><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(himachal_excerpt(20)); ?></p><a class="inline-arrow" href="<?php the_permalink(); ?>">Read post <span>→</span></a></div></article>
            <?php endforeach; wp_reset_postdata(); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section-v2 gallery-v2">
    <div class="container">
        <div class="section-heading-v2 compact"><div><span class="kicker-v2"><?php echo esc_html($hc('gallery_kicker')); ?></span><h2><?php echo esc_html($hc('gallery_heading')); ?></h2></div><span class="inline-arrow" aria-hidden="true">Visual collection <span>•</span></span></div>
        <div class="gallery-v2-grid">
            <?php $home_gallery = function_exists('ht_core_home_meta') ? ht_core_home_meta('gallery') : array(); if (!is_array($home_gallery) || !$home_gallery) $home_gallery = [['Mountains',''],['Valleys',''],['Culture & Places',''],['Adventure',''],['Villages & Valleys','']]; foreach ($home_gallery as $gi=>$gallery_item) : $glabel=$gallery_item[0]??'Himachal'; $gid=(int)($gallery_item[1]??0); $gurl=himachal_free_image_id($gid)?wp_get_attachment_image_url($gid,'large'):($visual_images[$gi % count($visual_images)]); $gclass=$gi===0?' gallery-panel-large':($gi===1?' gallery-panel-tall':''); ?>
                <div class="gallery-panel<?php echo esc_attr($gclass); ?>" style="background-image:linear-gradient(180deg,rgba(5,25,57,.02),rgba(5,25,57,.6)),url('<?php echo esc_url($gurl); ?>');" role="img" aria-label="<?php echo esc_attr($glabel); ?> in Himachal Pradesh"><span><?php echo esc_html($glabel); ?></span></div>
            <?php endforeach; ?>
        </div>
        <p class="gallery-note"><?php echo esc_html($hc('gallery_note')); ?></p>
    </div>
</section>

<section class="section-v2 faq-v2">
    <div class="container faq-grid-v2">
        <div><span class="kicker-v2"><?php echo esc_html($hc('faq_kicker')); ?></span><h2><?php echo esc_html($hc('faq_heading')); ?></h2><p><?php echo esc_html($hc('faq_intro')); ?></p></div>
        <div class="faq-list-v2">
            <?php $home_faqs = function_exists('ht_core_home_meta') ? ht_core_home_meta('faqs') : array(); if (!is_array($home_faqs)) $home_faqs = array(); foreach ($home_faqs as $faq) : if (empty($faq[0]) || empty($faq[1])) continue; ?>
                <details><summary><?php echo esc_html($faq[0]); ?><span>+</span></summary><p><?php echo esc_html($faq[1]); ?></p></details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section-v2 final-cta-v2"><div class="container"><div class="final-cta-card"><div><span class="kicker-v2 light"><?php echo esc_html($hc('final_kicker')); ?></span><h2><?php echo esc_html($hc('final_heading')); ?></h2></div><a class="btn btn-gold btn-large" href="#districts"><?php echo esc_html($hc('final_button')); ?> <span>↗</span></a></div></div></section>

</main>
<?php get_footer(); ?>
