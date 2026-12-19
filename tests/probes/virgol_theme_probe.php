<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
echo "active theme: " . get_option('stylesheet') . " (template: " . get_option('template') . ")\n";
echo "parent required: " . (wp_get_theme()->parent() ? 'YES: ' . wp_get_theme()->get('Template') : 'no — independent') . "\n";
echo "virgol-core plugin active: " . (is_plugin_active('virgol-core/virgol-core.php') ? 'yes' : 'no') . "\n";
echo "Core owner: " . VIRGOL_CORE_DIR . "\n";
echo "modules registered: " . count(virgol()->modules()->all()) . "\n";
if (class_exists('\Elementor\Plugin')) {
    $types = \Elementor\Plugin::instance()->widgets_manager->get_widget_types();
    $v = 0; foreach ($types as $t) { if (stripos(get_class($t), 'VIRGOL') !== false) { $v++; } }
    echo "elementor widget types: " . count($types) . " | virgol: $v\n";
}
echo "design tokens service: " . (virgol()->container()->has('design-system') ? 'yes' : 'no') . "\n";
