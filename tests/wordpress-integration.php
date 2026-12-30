<?php
/**
 * Integration smoke test. Run with wp eval-file on a disposable WordPress site
 * with Elementor and Layout Content Audit active.
 */
use LayoutContentAudit\Scanner;

function lca_test($condition, $description) {
    if (!$condition) {
        WP_CLI::error($description);
    }
    WP_CLI::log("PASS: " . $description);
}

lca_test(defined('ELEMENTOR_VERSION'), 'Elementor is active');
lca_test(class_exists(Scanner::class) && function_exists('LayoutContentAudit\\scan_page'), 'Plugin is active');
$admin = get_user_by('login', 'lca_test_admin');
lca_test($admin instanceof WP_User, 'Test administrator exists');
wp_set_current_user($admin->ID);

// Synthetic fixtures only; never run against client content.
$page = wp_insert_post(array('post_type'=>'page', 'post_status'=>'draft', 'post_title'=>'Layout audit smoke fixture'), true);
lca_test(!is_wp_error($page) && $page > 0, 'Can create fixture page');
$media = wp_insert_attachment(array('post_title'=>'Fixture image','post_status'=>'inherit','post_mime_type'=>'image/png'), false, $page, true);
lca_test(!is_wp_error($media) && $media > 0, 'Can create attachment fixture');
update_post_meta($media, '_wp_attachment_image_alt', '');

$widget = function ($id, $widget_type, $settings) {
    return array('id'=>$id,'elType'=>'widget','widgetType'=>$widget_type,'settings'=>$settings,'elements'=>array());
};
$document = array(array('id'=>'c','elType'=>'container','settings'=>array(),'elements'=>array(
    $widget('headingone','heading',array('title'=>'Main heading','header_size'=>'h1')),
    $widget('headingthree','heading',array('title'=>'Subheading','header_size'=>'h3')),
    $widget('image','image',array('image'=>array('id'=>$media,'url'=>'https://example.test/fixture.png'))),
    $widget('button','button',array('text'=>'Read more','link'=>array('url'=>'#'))),
)));
update_post_meta($page, '_elementor_edit_mode', 'builder');
update_post_meta($page, '_elementor_data', wp_slash(wp_json_encode($document)));
$before = get_post_meta($page, '_elementor_data', true);
lca_test(LayoutContentAudit\allowed($page), 'Administrator can audit page');
$result = LayoutContentAudit\scan_page($page);
lca_test($result['complete'] && $result['widgets'] === 4, 'Saved Elementor data scanned');
$codes = array_column($result['findings'],'code');
foreach (array('heading_skip', 'image_alt_review','placeholder_link') as $code) {
    lca_test(in_array($code,$codes,true), 'Detect ' . $code);
}
lca_test(get_post_meta($page,'_elementor_data',true) === $before, 'Scanner does not change saved content');

$document[0]['elements'][1]['settings']['header_size']='h2';
$document[0]['elements'][3]['settings']['link']['url']='/about/';
update_post_meta($media,'_wp_attachment_image_alt','Fixture product image');
update_post_meta($page,'_elementor_data',wp_slash(wp_json_encode($document)));
$result = LayoutContentAudit\scan_page($page);
lca_test($result['complete'] && count($result['findings']) === 0, 'Resolved findings disappear');
lca_test(LayoutContentAudit\csv_safe('=2+2') === "'=2+2", 'CSV formula prefix neutralized');
lca_test(LayoutContentAudit\csv_safe("  @formula") === "'  @formula", 'CSV leading-space formula neutralized');

$subscriber = wp_insert_user(array('user_login'=>'lca_test_subscriber','user_pass'=>wp_generate_password(20),'role'=>'subscriber'));
lca_test(!is_wp_error($subscriber), 'Can create restricted fixture account');
wp_set_current_user($subscriber);
lca_test(!LayoutContentAudit\allowed($page), 'Subscriber cannot audit page');

wp_set_current_user($admin->ID);
wp_delete_post($page,true);
wp_delete_attachment($media,true);
WP_CLI::success('WordPress + Elementor integration smoke tests passed.');
