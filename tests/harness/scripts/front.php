<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
$uri  = trim((string) file_get_contents('/h/request.txt'));
$slug = preg_replace('/[^a-z0-9]+/', '_', strtolower($uri));
$slug = trim($slug, '_') ?: 'home';

$parts = wp_parse_url_like($uri);
function wp_parse_url_like($uri) { return parse_url($uri) ?: array(); }

if (!empty($parts['query'])) { parse_str($parts['query'], $_GET); }
// A real web request also populates $_REQUEST from the query string; WooCommerce's form
// handlers (add-to-cart, remove_item, apply_coupon) read $_REQUEST.
$_REQUEST = array_merge( (array) $_GET, (array) $_POST );

$_SERVER['HTTP_HOST']       = 'virgol.local';
$_SERVER['SERVER_NAME']     = 'virgol.local';
$_SERVER['SERVER_PORT']     = '80';
$_SERVER['REQUEST_URI']     = $uri;
$_SERVER['REQUEST_METHOD']  = 'GET';
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
$_SERVER['HTTP_USER_AGENT'] = 'VIRGOL-QA-Harness/1.0';
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';

define('WP_USE_THEMES', true);

$GLOBALS['virgol_php_errors'] = array();
set_error_handler(function ($no, $str, $file, $line) {
    $GLOBALS['virgol_php_errors'][] = sprintf('%s: %s in %s:%d', $no, $str, basename($file), $line);
    return false;
});

ob_start();
require '/wp/wp-blog-header.php';
$html = ob_get_clean();

restore_error_handler();

// The render directory is not part of any download, and a missing one used to make every
// render silently write nothing while still reporting bytes — the gate then failed 29
// unrelated checks.
if ( ! is_dir('/wp/render') ) {
    mkdir('/wp/render', 0777, true);
}

file_put_contents('/wp/render/' . $slug . '.html', $html);

$result = array(
    'uri'       => $uri,
    'bytes'     => strlen($html),
    'errors'    => $GLOBALS['virgol_php_errors'],
    'title'     => '',
    'hasHeader' => strpos($html, 'vg-header') !== false,
    'hasFooter' => strpos($html, 'vg-footer') !== false,
    'hasTokens' => strpos($html, '--virgol-color-primary') !== false,
    'hasPrimary' => preg_match('/--virgol-color-primary:\s*(#[0-9a-fA-F]{6})/', $html, $m) ? $m[1] : '',
    'hasBaseCss' => strpos($html, 'assets/css/base.css') !== false,
    'hasJs'      => strpos($html, 'assets/js/virgol.js') !== false,
    'hasFonts'   => strpos($html, 'assets/css/fonts.css') !== false,
    'bodyClasses' => preg_match('/<body class="([^"]*)"/', $html, $b) ? $b[1] : '',
);
if (preg_match('/<title>([^<]*)<\/title>/', $html, $t)) { $result['title'] = $t[1]; }

file_put_contents('/wp/render/' . $slug . '.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode($result, JSON_UNESCAPED_SLASHES) . "\n";
