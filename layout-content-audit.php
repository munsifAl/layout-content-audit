<?php
/**
 * Plugin Name: Layout Content Audit
 * Description: Read-only content quality checks for saved Elementor pages: headings, image alternative text and buttons.
 * Version: 0.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: layout-content-audit
 */

namespace LayoutContentAudit;

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/class-scanner.php';

add_action('admin_menu', function () {
    add_management_page('Layout Content Audit', 'Layout Content Audit', 'edit_others_posts', 'layout-content-audit', __NAMESPACE__ . '\\render');
});
add_action('admin_post_lca_download', __NAMESPACE__ . '\\download');

function allowed($id) {
    $post = get_post($id);
    return $post && $post->post_type === 'page' && $post->post_status !== 'trash'
        && current_user_can('edit_others_posts') && current_user_can('edit_post', $id);
}

function scan_page($id) {
    $data = get_post_meta($id, '_elementor_data', true);
    if ($data === '' || $data === array()) {
        return null;
    }
    $cache = array();
    return Scanner::scan($data, function ($attachment) use (&$cache) {
        if (!array_key_exists($attachment, $cache)) {
            $post = get_post($attachment);
            $cache[$attachment] = $post && $post->post_type === 'attachment' && current_user_can('read_post', $attachment)
                ? (string) get_post_meta($attachment, '_wp_attachment_image_alt', true) : null;
        }
        return $cache[$attachment];
    });
}

function selected_id($source) {
    return isset($source['lca_page']) && is_scalar($source['lca_page']) ? absint($source['lca_page']) : 0;
}

function render() {
    if (!current_user_can('edit_others_posts')) {
        wp_die(esc_html__('You do not have permission to access this tool.', 'layout-content-audit'), '', array('response' => 403));
    }
    $id = selected_id($_GET);
    $paged = isset($_GET['lca_paged']) && is_scalar($_GET['lca_paged']) ? max(1, min(10000, absint($_GET['lca_paged']))) : 1;
    $search = isset($_GET['lca_search']) && is_string($_GET['lca_search']) ? sanitize_text_field(wp_unslash($_GET['lca_search'])) : '';
    $base = admin_url('tools.php?page=layout-content-audit');
    ?>
    <div class="wrap">
        <h1>Layout Content Audit <span style="font-size:13px;color:#646970">0.1.0</span></h1>
        <p>Review saved Elementor content before publishing. This tool never modifies pages, media, or settings, and does not request external URLs.</p>
        <div class="notice notice-info inline"><p>Findings are review cues, not an accessibility certification. Theme output, responsive rendering, dynamic content, custom widgets and JavaScript are not evaluated.</p></div>
        <?php if ($id && allowed($id)) : ?>
            <?php $report = scan_page($id); ?>
            <h2><?php echo esc_html(get_the_title($id) ?: 'Untitled page'); ?></h2>
            <p><a href="<?php echo esc_url(get_edit_post_link($id)); ?>">Edit page</a> · <a href="<?php echo esc_url($base); ?>">Back to pages</a></p>
            <?php if ($report === null) : ?>
                <p>No saved Elementor data found for this page.</p>
            <?php else : ?>
                <?php if (!$report['complete']) : ?><div class="notice notice-warning inline"><p>Scan incomplete: a data or safety limit was reached. Review the page manually.</p></div><?php endif; ?>
                <p><strong><?php echo esc_html(number_format_i18n($report['widgets'])); ?></strong> widgets ·
                    <strong><?php echo esc_html(number_format_i18n($report['headings'])); ?></strong> static heading widgets ·
                    <strong><?php echo esc_html(number_format_i18n(count($report['findings']))); ?></strong> review findings</p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('lca_download_' . $id); ?>
                    <input type="hidden" name="action" value="lca_download">
                    <input type="hidden" name="lca_page" value="<?php echo esc_attr($id); ?>">
                    <?php submit_button('Download CSV', 'secondary', 'submit', false); ?>
                </form>
                <table class="widefat striped" style="margin-top:16px">
                    <thead><tr><th scope="col">Priority</th><th scope="col">Element ID</th><th scope="col">Finding</th></tr></thead>
                    <tbody>
                    <?php foreach ($report['findings'] as $finding) : ?>
                        <tr><td><?php echo esc_html($finding['severity']); ?></td><td><code><?php echo esc_html($finding['element'] ?: 'Document'); ?></code></td><td><?php echo esc_html($finding['message']); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$report['findings']) : ?><tr><td colspan="3">No findings from the supported checks. Manual review is still recommended.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php elseif ($id) : ?>
            <div class="notice notice-error inline"><p>Page not found or access denied.</p></div>
        <?php endif; ?>
        <h2>Choose a page</h2>
        <form method="get">
            <input type="hidden" name="page" value="layout-content-audit">
            <label for="lca_search">Search pages</label>
            <input id="lca_search" type="search" name="lca_search" value="<?php echo esc_attr($search); ?>">
            <?php submit_button('Search', 'secondary', 'submit', false); ?>
        </form>
        <?php
        $query = new \WP_Query(array(
            'post_type' => 'page',
            'post_status' => array('publish', 'draft', 'private', 'pending', 'future'),
            'posts_per_page' => 20,
            'paged' => $paged,
            's' => $search,
            'orderby' => 'modified',
            'order' => 'DESC',
            'meta_query' => array(array('key' => '_elementor_data', 'compare' => 'EXISTS')),
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ));
        ?>
        <table class="widefat striped" style="margin-top:16px">
            <thead><tr><th scope="col">Page</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
            <?php $visible = 0; foreach ($query->posts as $post) : if (!allowed($post->ID)) { continue; } ++$visible; ?>
                <tr><td><?php echo esc_html($post->post_title ?: 'Untitled page'); ?></td><td><?php echo esc_html($post->post_status); ?></td><td><a class="button" href="<?php echo esc_url(add_query_arg(array('lca_page' => $post->ID, 'lca_paged' => $paged, 'lca_search' => $search), $base)); ?>">Audit page</a></td></tr>
            <?php endforeach; if (!$visible) : ?><tr><td colspan="3">No accessible Elementor pages on this results page.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <p>
            <?php if ($paged > 1) : ?><a class="button" href="<?php echo esc_url(add_query_arg(array('lca_paged' => $paged - 1, 'lca_search' => $search), $base)); ?>">Previous</a><?php endif; ?>
            <?php if ($paged < $query->max_num_pages && $paged < 10000) : ?><a class="button" href="<?php echo esc_url(add_query_arg(array('lca_paged' => $paged + 1, 'lca_search' => $search), $base)); ?>">Next</a><?php endif; ?>
        </p>
    </div>
    <?php
}

function csv_safe($value) {
    $value = (string) $value;
    // Neutralize leading spreadsheet formula characters, including after whitespace.
    return preg_match('/^[\s\x00-\x1f]*[=+\-@]|^[\t\r\n]/', $value) ? "'" . $value : $value;
}

function download() {
    $id = selected_id($_POST);
    if (!allowed($id)) {
        wp_die('Access denied.', '', array('response' => 403));
    }
    check_admin_referer('lca_download_' . $id);
    $report = scan_page($id);
    if ($report === null) {
        wp_die('No document available.', '', array('response' => 404));
    }
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="layout-audit-' . $id . '.csv"');
    $stream = fopen('php://output', 'w');
    fputcsv($stream, array('scan_complete', 'priority', 'code', 'element_id', 'finding'), ',', '"', '');
    if (!$report['findings']) {
        fputcsv($stream, array($report['complete'] ? 'yes' : 'no', '', '', '', 'No findings from supported checks.'), ',', '"', '');
    }
    foreach ($report['findings'] as $finding) {
        fputcsv($stream, array_map(__NAMESPACE__ . '\\csv_safe', array($report['complete'] ? 'yes' : 'no', $finding['severity'], $finding['code'], $finding['element'], $finding['message'])), ',', '"', '');
    }
    fclose($stream);
    exit;
}
