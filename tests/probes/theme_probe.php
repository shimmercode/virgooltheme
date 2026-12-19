<?php
require '/wp/wp-load.php';
$target = trim((string) file_get_contents('/h/target_theme.txt'));
echo "requested theme: $target\n";
$theme = wp_get_theme($target);
echo "exists: " . ($theme->exists() ? 'yes' : 'no') . "\n";
echo "name: " . $theme->get('Name') . " version: " . $theme->get('Version') . "\n";
echo "author: " . $theme->get('Author') . "\n";
echo "errors: " . wp_json_encode($theme->errors()) . "\n";
switch_theme($target);
echo "stylesheet now: " . get_option('stylesheet') . "\n";
