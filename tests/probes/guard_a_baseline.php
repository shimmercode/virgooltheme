<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$PLUGIN = 'virgol-core/virgol-core.php';
if ( is_plugin_active( $PLUGIN ) ) { deactivate_plugins( array( $PLUGIN ), true ); }

$routes = array_filter( array_keys( rest_get_server()->get_routes() ), fn($k) => false !== stripos($k, 'virgol') );
$cron   = array_filter( array_keys( (array) _get_cron_array() ?: array() ), fn($k) => false !== stripos($k, 'virgol') );
// Cron array keys are timestamps; collect hook names instead.
$hooks = array();
foreach ( (array) _get_cron_array() as $ts => $h ) { foreach ( array_keys( (array) $h ) as $hook ) { if ( false !== stripos( $hook, 'virgol' ) ) { $hooks[] = $hook; } } }
$hooks = array_values( array_unique( $hooks ) );

$d = VIRGOL\Core\CoreGuard::diagnostics();
$baseline = array(
    'routes'   => count( $routes ),
    'route_list' => array_values( $routes ),
    'cron'     => $hooks,
    'settings' => get_option( 'virgol_settings_core', null ),
    'modules'  => get_option( 'virgol_active_modules', null ),
    'owner'    => $d['owner'],
    'duplicate' => $d['duplicate'],
    'single_owner' => $d['single_owner'],
    'kernel_in_theme' => $d['kernel_in_theme'],
);
file_put_contents( '/wp/render/guard_baseline.json', json_encode( $baseline, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
echo "  INFO  theme-only baseline: routes=" . count($routes) . ", cron hooks=" . count($hooks) . ", owner={$d['owner']}, duplicate=" . var_export($d['duplicate'], true) . "\n";

activate_plugins( array( $PLUGIN ) );
echo "  INFO  legacy plugin activated for the coexistence scenario\n";
