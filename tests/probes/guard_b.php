<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

$base = json_decode( (string) file_get_contents('/wp/render/guard_baseline.json'), true );
$d    = VIRGOL\Core\CoreGuard::diagnostics();
chk( is_plugin_active('virgol-core/virgol-core.php'), 'legacy plugin is active for this scenario' );
chk( 'theme' === $d['owner'], "theme owns Core (owner={$d['owner']})" );
chk( true === $d['kernel_in_theme'], 'Kernel class resolves inside the theme tree' );
chk( true === $d['duplicate'], 'duplicate Core detected' );
chk( false === $d['single_owner'], 'single_owner correctly false while duplicated' );

$routes = array_values( array_filter( array_keys( rest_get_server()->get_routes() ), fn($k) => false !== stripos($k, 'virgol') ) );
chk( count($routes) === $base['routes'], 'no duplicate REST routes (' . count($routes) . ' vs baseline ' . $base['routes'] . ')' );

$hooks = array();
foreach ( (array) _get_cron_array() as $ts => $h ) { foreach ( array_keys( (array) $h ) as $hook ) { if ( false !== stripos( $hook, 'virgol' ) ) { $hooks[] = $hook; } } }
$hooks = array_values( array_unique( $hooks ) );
chk( $hooks === $base['cron'], 'no duplicate cron jobs (' . count($hooks) . ' hooks)' );

chk( get_option('virgol_settings_core', null) === $base['settings'], 'settings option untouched by the coexistence' );
chk( get_option('virgol_active_modules', null) === $base['modules'], 'module state untouched by the coexistence' );

// Notice content.
wp_set_current_user( 1 );
ob_start(); VIRGOL\Core\CoreGuard::render_notice(); $notice = ob_get_clean();
chk( false !== strpos( $notice, 'loaded twice' ), 'admin notice explains the conflict' );
chk( false !== strpos( $notice, 'Deactivate the legacy' ), 'admin notice offers the resolution action' );
chk( false !== strpos( $notice, '_wpnonce=' ), 'resolution link is nonce-protected' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
