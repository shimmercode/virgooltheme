<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

wp_set_current_user(1);
set_current_screen('appearance_page_virgol');
$_GET['page'] = 'virgol';
$_GET['tab']  = 'design';

$panel = new \Virgol\Admin\Panel( \Virgol\Core\Bootstrap::instance()->container() );

ob_start();
$panel->render();
$html = ob_get_clean();
file_put_contents('/wp/render/admin_design.html', $html);

$checks = array(
    'renders without fatal'            => strlen($html) > 500,
    'has form to options.php'          => strpos($html, 'options.php') !== false,
    'has settings nonce field'         => strpos($html, '_wpnonce') !== false || strpos($html, '_wp_http_referer') !== false,
    'has option group'                 => strpos($html, 'option_page') !== false,
    'colour control for primary'       => strpos($html, 'vg-field-color_primary') !== false,
    'accent colour control present'    => strpos($html, 'vg-field-color_accent') !== false,
    'colour inputs render hex values'  => strpos($html, 'type="color"') !== false,
    'tab links present'                => substr_count($html, 'vg-admin__tab') >= 7,
    'reset form present'               => strpos($html, 'virgol_reset_options') !== false,
);

$_GET['tab'] = 'header';
ob_start();
$panel->render();
$header_tab = ob_get_clean();
$checks['header tab has layout select'] = strpos($header_tab, 'vg-field-header_layout') !== false;
$checks['header tab has sticky checkbox'] = strpos($header_tab, 'vg-field-header_sticky') !== false;
$checks['header tab select renders options'] = substr_count($header_tab, '<option') >= 3;
file_put_contents('/wp/render/admin_header.html', $header_tab);

$_GET['tab'] = 'system';
ob_start();
$panel->render();
$status = ob_get_clean();
file_put_contents('/wp/render/admin_system.html', $status);

$checks['system tab shows PHP version']   = strpos($status, PHP_VERSION) !== false;
$checks['system tab reports WooCommerce'] = strpos($status, 'WooCommerce') !== false;
$checks['system tab shows theme version'] = strpos($status, VIRGOL_VERSION) !== false;

$fails = 0;
foreach ($checks as $label => $ok) {
    printf("%-40s %s\n", $label, $ok ? 'PASS' : 'FAIL');
    if (!$ok) { $fails++; }
}
echo $fails === 0 ? "ADMIN TESTS OK\n" : "ADMIN TESTS FAILED ($fails)\n";
