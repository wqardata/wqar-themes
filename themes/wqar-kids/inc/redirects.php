<?php
if (!defined('ABSPATH')) exit;

/**
 * روابط الموقع القديم (Next.js) تبقى تعمل بعد النقل: /v/<id> و/watch/<id> و/series/<id> و/category/<id>
 * و/search?q= و/new. المعرّف القديم محفوظ في wk_legacy_id عند الاستيراد.
 */
add_action('template_redirect', function () {
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $home = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($home !== '' && str_starts_with($path, $home)) $path = trim(substr($path, strlen($home)), '/');

    if ($path === 'search' && isset($_GET['q'])) {
        wp_safe_redirect(add_query_arg('s', rawurlencode(sanitize_text_field(wp_unslash($_GET['q']))), home_url('/')), 301);
        exit;
    }
    if ($path === 'new') {
        wp_safe_redirect(get_post_type_archive_link('wk_video'), 301);
        exit;
    }
    if (!is_404()) return;
    if (preg_match('#^topic/(.+)$#', $path, $t)) { wp_safe_redirect(home_url('/category/' . $t[1]), 301); exit; }
    if (!preg_match('#^(v|watch|series|category)/([A-Za-z0-9_-]{4,64})$#', $path, $m)) return;
    [, $kind, $legacy] = $m;

    if ($kind === 'v' || $kind === 'watch') {
        $ids = get_posts(['post_type' => 'wk_video', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'wk_legacy_id', 'meta_value' => $legacy]);
        if ($ids) { wp_safe_redirect(get_permalink($ids[0]), 301); exit; }
        return;
    }
    $tax = $kind === 'series' ? 'wk_series' : 'wk_category';
    $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false, 'number' => 1, 'meta_key' => 'wk_legacy_id', 'meta_value' => $legacy]);
    if ($terms && !is_wp_error($terms)) { wp_safe_redirect(get_term_link($terms[0]), 301); exit; }
});
