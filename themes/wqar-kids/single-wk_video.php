<?php
if (!defined('ABSPATH')) exit;
get_header();
the_post();
$v = wk_video();
// المقترحات: ٨ فيديوهات — أول اثنين من التصنيف نفسه، والستة الباقية عشوائية من كل الموقع
// (بلا المقاطع القصيرة، وبلا الفيديو الحالي، وبلا تكرار). هذا الاختيار لمن لا يعمل عنده JavaScript؛
// والمتصفح يعيد الاختيار في كل زيارة من القائمتين (data-cat و data-all) كي لا يثبت مع تخزين الصفحات.
$sugTotal = 6; $sugCat = 2;
$catPool = [];
if ($v['category']) {
    $tkey = 'wk_cat_' . (int) $v['category']->term_id; // نفس قائمة /wk/v1/category المخزّنة 10 دقائق
    $catPool = get_transient($tkey);
    if (!is_array($catPool)) {
        $catPool = wk_query(['posts_per_page' => 200, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'wk_category', 'terms' => (int) $v['category']->term_id]]])->posts;
        set_transient($tkey, $catPool, 10 * MINUTE_IN_SECONDS);
    }
    $catPool = array_values(array_diff(array_map('intval', $catPool), [$v['id']]));
}
// كل فيديوهات الموقع العادية (wk_home_pool مخزّنة 5 دقائق)، وعيّنة عشوائية منها إن كثرت كي تبقى الصفحة خفيفة.
$allPool = array_values(array_diff(array_column(wk_home_pool(), 'id'), [$v['id']]));
shuffle($allPool);
$allPool = array_slice($allPool, 0, 300);
$pick = $catPool;
shuffle($pick);
$pick = array_slice($pick, 0, $sugCat);
foreach ($allPool as $id) { if (count($pick) >= $sugTotal) break; if (!in_array($id, $pick, true)) $pick[] = $id; }
_prime_post_caches($pick, true, true);
$sug = array_map('wk_video', $pick);
$downloads = wk_setting('site', 'downloads', true) && $v['driveId'];
$se = trim(($v['season'] !== '' && (int) $v['season'] > 0 ? 'الموسم ' . wk_ar((int) $v['season']) : '') . ($v['episode'] !== '' && (int) $v['episode'] > 0 ? (($v['season'] !== '' && (int) $v['season'] > 0) ? ' • ' : '') . 'الحلقة ' . wk_ar((int) $v['episode']) : ''));
?>
<div class="watch">
    <article>
        <div class="watch-sticky" data-wk-watch><?php echo wk_player($v, (bool) wk_setting('site', 'autoplay', false)); ?>
            <?php // طبقة شفافة فوق أعلى الفيديو تلتقط السحب لأسفل (إطار درايف/يوتيوب لا يمرّر اللمس للصفحة)، كما في MiniPlayer.tsx. ?>
            <div class="mp-swipe wk-mp-swipe" data-wk-mp-grab role="presentation" hidden></div>
            <?php // مقبض التصغير على الجوال (MiniPlayer.tsx): السحب لأسفل أو الزر يصغّر الفيديو ويكمل في شريط أسفل الشاشة. ?>
            <div class="mp-handle wk-mp-handle" hidden><button type="button" class="mp-min" data-wk-mp-min aria-label="تصغير الفيديو ومتابعة تصفح الموقع" title="تصغير"><?php echo wk_icon('chevdown', 22); ?></button><div class="mp-grab" data-wk-mp-grab role="presentation"></div><span class="mp-spacer" aria-hidden="true"></span></div>
        </div>
        <?php if (get_post_status() !== 'publish') : ?><p class="meta">⚠ هذا الفيديو مخفي عن الزوار (تراه لأنك مشرف).</p><?php endif; ?>
        <?php if ($se) : ?><p class="watch-se"><?php echo esc_html($se); ?></p><?php endif; ?>
        <h1><?php echo esc_html($v['title']); ?></h1>
        <p class="meta watch-stats"><span data-wk-views><?php echo esc_html(wk_views_old((int) $v['views'])); ?></span><?php if ($v['time']) echo ' • <span data-ago="' . (int) $v['time'] . '">' . esc_html(wk_ago((int) $v['time'])) . '</span>'; ?></p>
        <?php $desc = trim(wp_strip_all_tags(get_the_content())); if ($desc) : ?><p class="desc"><?php echo nl2br(esc_html($desc)); ?></p><?php endif; ?>
        <?php if ($v['series']) : ?>
        <div class="watch-series"><?php echo wk_s_avatar($v['series'], 44); ?><div class="watch-series-text"><a href="<?php echo esc_url(get_term_link($v['series'])); ?>" class="tag-link"><?php echo esc_html($v['series']->name); ?></a></div></div>
        <?php endif; ?>
        <div class="actions" role="group" aria-label="إجراءات الفيديو">
        <?php foreach (wk_setting('site', 'watchButtons', []) as $btn) {
            if (empty($btn['show'])) continue;
            if (($btn['kind'] ?? '') === 'link') { if (!empty($btn['href'])) printf('<a class="ibtn ibtn--text" href="%s"%s>%s%s</a>', esc_url($btn['href']), wk_is_own_url($btn['href']) ? '' : ' target="_blank" rel="noopener noreferrer"', wk_icon($btn['icon'] ?: 'link', 20), esc_html($btn['label'])); continue; }
            switch ($btn['id']) {
                case 'favorite': printf('<button type="button" class="ibtn" data-wk-like="%d" aria-pressed="false" aria-label="المفضلة" title="المفضلة">%s<span class="ibtn-count" data-wk-likes>%s</span></button>', $v['id'], wk_icon('heart', 20), esc_html(wk_ar($v['likes']))); break;
                // رابط يتجاوز صفحة «لا يمكن فحص الملف من الفيروسات» في الملفات الكبيرة (كما في الإذاعة).
                case 'download': if ($downloads) printf('<a class="ibtn" href="%s" target="_blank" rel="noopener" aria-label="تنزيل" title="تنزيل">%s</a>', esc_url('https://drive.usercontent.google.com/download?id=' . rawurlencode($v['driveId']) . '&export=download&confirm=t'), wk_icon('down', 20)); break;
                case 'share': printf('<button type="button" class="ibtn" data-wk-share aria-label="مشاركة" title="مشاركة">%s</button>', wk_icon('share', 20)); break;
                case 'report': printf('<button type="button" class="ibtn ibtn--text" data-wk-report="%d">%s<span>إبلاغ</span></button>', $v['id'], wk_icon('flag', 20)); break;
            }
        } ?>
        </div>
        <?php if (current_user_can('edit_post', $v['id'])) : ?>
        <div class="watch-admin"><a class="btn btn--ghost btn--sm" href="<?php echo esc_url(wk_lwha_url('studio') . '#edit-' . $v['id']); ?>"><?php echo wk_icon('edit', 16); ?> تعديل هذا الفيديو</a></div>
        <?php endif; ?>
    </article>
    <aside class="suggest" aria-labelledby="sug-title">
        <h2 id="sug-title">فيديوهات مقترحة</h2>
        <?php if (!$sug) : ?><p class="empty-note">لا توجد فيديوهات أخرى بعد.</p><?php else : ?>
        <div class="suggest-scroll suggest-scroll--list" tabindex="0" role="region" aria-label="قائمة الفيديوهات المقترحة">
            <ul class="suggest-list suggest-list--list" data-wk-sug data-total="<?php echo (int) $sugTotal; ?>" data-cat-n="<?php echo (int) $sugCat; ?>" data-cat="<?php echo esc_attr(wp_json_encode(array_slice($catPool, 0, 200))); ?>" data-all="<?php echo esc_attr(wp_json_encode($allPool)); ?>">
            <?php foreach ($sug as $s) : ?>
                <li><a href="<?php echo esc_url($s['url']); ?>" class="sug">
                    <span class="sug-thumb"><?php if ($s['thumb']) : ?><img src="<?php echo esc_url($s['thumb']); ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none'"><?php endif; ?><?php if ($s['duration']) : ?><span class="dur"><?php echo esc_html(wk_clock($s['duration'])); ?></span><?php endif; ?><?php echo wk_new_badge((int) $s['time']); // phpcs:ignore ?></span>
                    <span class="sug-info"><strong><?php echo esc_html($s['title']); ?></strong><small class="card-sub"><?php if ($s['series']) echo '<span class="card-series">' . esc_html($s['series']->name) . '</span>'; ?><?php echo wk_stats((int) $s['views'], (int) $s['time']); ?></small></span>
                </a></li>
            <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </aside>
</div>
<?php get_footer();
