<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }
$base = json_decode( (string) file_get_contents('/wp/render/guard_baseline.json'), true );
$d = VIRGOL\Core\CoreGuard::diagnostics();

chk( ! is_plugin_active('virgol-core/virgol-core.php'), 'legacy plugin deactivated by the resolution action' );
chk( true === $d['legacy_installed'], 'plugin files left on disk (nothing deleted)' );
chk( 'theme' === $d['owner'] && true === $d['kernel_in_theme'], 'theme is the single Core owner' );
chk( false === $d['duplicate'] && true === $d['single_owner'], 'single owner restored' );
chk( get_option('virgol_settings_core', null) === $base['settings'], 'settings preserved through the migration' );
chk( get_option('virgol_active_modules', null) === $base['modules'], 'module activation preserved through the migration' );

$routes = array_values( array_filter( array_keys( rest_get_server()->get_routes() ), fn($k) => false !== stripos($k, 'virgol') ) );
chk( count($routes) === $base['routes'], 'route count unchanged after resolution (' . count($routes) . ')' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
