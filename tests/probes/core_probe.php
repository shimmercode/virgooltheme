<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
echo "active theme: " . get_option('stylesheet') . "\n";
$r = activate_plugin('virgol-core/virgol-core.php');
echo 'activate virgol-core: ' . (is_wp_error($r) ? 'ERROR ' . $r->get_error_message() : 'ok') . "\n";
echo "VIRGOL_CORE_DIR: " . (defined('VIRGOL_CORE_DIR') ? VIRGOL_CORE_DIR : 'n/a') . "\n";
echo "virgol() callable: " . (function_exists('virgol') ? 'yes' : 'no') . "\n";
if (function_exists('virgol')) {
    $mods = virgol()->modules()->all();
    echo "registered modules: " . count($mods) . "\n";
    foreach ($mods as $m) { printf("  - %-18s %-10s v%s\n", $m->id(), $m->package(), $m->version()); }
}
