<?php
require __DIR__ . '/../includes/class-scanner.php';
use LayoutContentAudit\Scanner;
function widget($id, $type, $settings) {
    return array('id' => $id, 'widgetType' => $type, 'settings' => $settings, 'elements' => array());
}
function expect($condition, $label) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: $label\n");
        exit(1);
    }
    echo "PASS: $label\n";
}
$elements = array(array('id'=>'container','elements'=>array(
    widget('a','heading',array('title'=>'Title','header_size'=>'h1')),
    widget('b','heading',array('title'=>'Subheading','header_size'=>'h3')),
    widget('c','heading',array('title'=>'Other','header_size'=>'h1')),
    widget('d','image',array('image'=>array('id'=>7,'url'=>'https://example.test/photo.png'))),
    widget('e','button',array('text'=>'','link'=>array('url'=>'#'))),
    widget('f','image',array('image'=>array('id'=>8))),
    widget('g','image',array('image'=>array('url'=>'https://example.test/photo.png'))),
    widget('h','image',array('__dynamic__'=>array('image'=>'dynamic'))),
    widget('i','button',array('text'=>'Read more','link'=>array('url'=>'/about'))),
)));
$report = Scanner::scan(json_encode($elements), function($id) { return $id === 7 ? '' : null; });
$codes = array_column($report['findings'], 'code');
expect($report['complete'] && $report['nodes'] === 10 && $report['widgets'] === 9, 'nested container counts');
foreach (array('heading_skip','multiple_h1','image_alt_review','empty_button','placeholder_link','missing_attachment','external_image') as $code) {
    expect(in_array($code, $codes, true), $code);
}
expect(count($codes) === 7, 'dynamic and valid content excluded');
expect(!Scanner::scan('{invalid')['complete'], 'invalid JSON');
expect(!Scanner::scan(str_repeat('x', Scanner::MAX_JSON_BYTES+1))['complete'], 'document byte limit');
expect(Scanner::scan(array())['complete'], 'empty document');
$good = Scanner::scan(array(widget('valid','image',array('image'=>array('id'=>9)))), function(){ return 'Product photo'; });
expect(count($good['findings']) === 0, 'valid image alt');
$many = array_fill(0, Scanner::MAX_NODES + 1, widget('test','heading',array('title'=>'Valid')));
expect(!Scanner::scan($many)['complete'], 'node limit');
$deep = array();
for ($i=0; $i<Scanner::MAX_DEPTH+2; $i++) { $deep = array(array('elements'=>$deep)); }
expect(!Scanner::scan($deep)['complete'], 'depth limit');
