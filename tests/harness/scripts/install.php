<?php
define('WP_INSTALLING', true);
$_SERVER['HTTP_HOST']='virgol.local';
$_SERVER['REQUEST_URI']='/';
$_SERVER['SERVER_NAME']='virgol.local';
require_once '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
if ( ! is_blog_installed() ) {
    $result = wp_install('VIRGOL Dev', 'admin', 'admin@virgol.local', false, '', 'virgol-admin-pass');
    echo "INSTALLED\n";
} else {
    echo "ALREADY INSTALLED\n";
}
echo "WP version: " . get_bloginfo('version') . "\n";
echo "db version: " . get_option('db_version') . "\n";
echo "active theme: " . get_option('stylesheet') . "\n";
echo "siteurl: " . get_option('siteurl') . "\n";
