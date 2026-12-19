<?php
require '/wp/wp-load.php';
if (!class_exists('\Elementor\Plugin')) { echo "Elementor not loaded\n"; exit; }
$wm = \Elementor\Plugin::instance()->widgets_manager;
$types = $wm->get_widget_types();
echo "registered widget types: " . count($types) . "\n";
$virgol = array();
foreach ($types as $name => $w) {
    $cls = get_class($w);
    if (stripos($cls, 'virgol') !== false || stripos((string)$w->get_title(), 'ویرگول') !== false) { $virgol[] = $name . ' => ' . $cls . ' [' . $w->get_title() . ']'; }
}
echo "VIRGOL widget types: " . count($virgol) . "\n";
foreach ($virgol as $v) { echo "  $v\n"; }
echo "categories: " . count(\Elementor\Plugin::instance()->elements_manager->get_categories()) . "\n";
echo "widget registrar class present: " . (class_exists('\Virgol\Integrations\WidgetRegistrar') ? 'yes' : 'no') . "\n";
