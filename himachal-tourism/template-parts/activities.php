<?php
if (!defined('ABSPATH')) exit;
$items  = get_posts(array('post_type' => 'activity', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true));
$groups = array();
foreach ($items as $item) {
    $item->info = himachal_activity_info($item->ID);
    $groups[$item->info['group'] ?: 'More to do'][] = $item;
}
$months   = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
$calendar = array_filter($items, function ($i) { return (bool) $i->info['months']; });
$notice   = himachal_opt('ht_activity_notice');
$now      = (int) current_time('n');
$safety   = get_page_by_path('himachal-travel-safety-tips', OBJECT, 'travel_guide');
get_header();
?>
<main id="main" class="ht-activities">
<section class="listing-hero-v8"><div class="container">
    <div class="listing-kicker-v8"><span><?php echo esc_html(count($items) ?: '✦'); ?></span><span class="kicker-v2">Experiences</span></div>
    <h1><?php echo esc_html(himachal_opt('ht_activity_h1')); ?></h1>
    <p class="lead"><?php echo esc_html(himachal_opt('ht_activity_intro')); ?></p>
    <?php if (count($groups) > 1 || $calendar) : ?><nav class="ht-jump" aria-label="Jump to">
        <?php foreach ($groups as $name => $list) : ?><a href="#<?php echo esc_attr('group-' . sanitize_title($name)); ?>"><?php echo esc_html($name); ?> <span><?php echo count($list); ?></span></a><?php endforeach; ?>
        <?php if ($calendar) : ?><a href="#season-calendar">When to go</a><?php endif; ?>
    </nav><?php endif; ?>
</div></section>

<?php $i = 0; foreach ($groups as $name => $list) : ?>
<section class="ht-group" id="<?php echo esc_attr('group-' . sanitize_title($name)); ?>"><div class="container">
    <h2><?php echo esc_html($name); ?></h2>
    <div class="ht-act-grid">
    <?php foreach ($list as $item) : $i++; $url = get_permalink($item); $when = himachal_month_ranges($item->info['months']); ?>
        <article class="ht-act">
            <a class="ht-act-media" href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true"><?php echo get_the_post_thumbnail($item, 'large', array('loading' => $i <= 3 ? 'eager' : 'lazy', 'sizes' => '(max-width:640px) 92vw, (max-width:980px) 46vw, 390px')); ?><?php if (in_array($now, $item->info['months'], true)) : ?><span class="ht-now">Good this month</span><?php endif; ?></a>
            <div class="ht-act-body">
                <h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html(get_the_title($item)); ?></a></h3>
                <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt($item)), 22, '…')); ?></p>
                <?php if ($when || $item->info['level'] || $item->info['where']) : ?><dl>
                    <?php foreach (array('When' => $when, 'Who' => $item->info['level'], 'Where' => $item->info['where']) as $k => $v) : if (!$v) continue; ?><div><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd></div><?php endforeach; ?>
                </dl><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
</div></section>
<?php endforeach; ?>

<?php if ($calendar) : ?>
<section class="ht-calendar" id="season-calendar"><div class="container">
    <h2>When to go</h2>
    <p>Green marks the months that usually work best. Weather can still change any plan.</p>
    <?php if ($notice) : ?><div class="ht-warning"><?php echo esc_html($notice); ?></div><?php endif; ?>
    <div class="ht-table" tabindex="0" role="region" aria-label="Season calendar"><table>
        <thead><tr><th scope="col">Activity</th><?php foreach ($months as $n => $m) : ?><th scope="col"<?php if ($n === $now) echo ' class="is-now"'; ?>><?php echo esc_html($m); ?></th><?php endforeach; ?></tr></thead>
        <tbody><?php foreach ($calendar as $item) : ?><tr><th scope="row"><a href="<?php echo esc_url(get_permalink($item)); ?>"><?php echo esc_html(get_the_title($item)); ?></a></th><?php foreach ($months as $n => $m) : $on = in_array($n, $item->info['months'], true); ?><td<?php if ($on) echo ' class="is-on"'; ?>><span class="screen-reader-text"><?php echo $on ? 'Good' : 'Not ideal'; ?></span></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
    </table></div>
</div></section>
<?php endif; ?>

<?php if ($safety && $safety->post_status === 'publish') : ?>
<section class="ht-group"><div class="container"><div class="ht-cta"><div><h2>Before you book an activity</h2><p>See what to ask an operator, the emergency numbers and the current trekking rules.</p></div><a class="btn btn-gold btn-large" href="<?php echo esc_url(get_permalink($safety)); ?>">Read the safety guide</a></div></div></section>
<?php endif; ?>
</main>
<?php get_footer(); ?>
