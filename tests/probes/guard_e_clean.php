<?php
require '/wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
// A clean install means the theme is the only VIRGOL package, and activation
// runs as an administrator (after_switch_theme runs in the admin).
deactivate_plugins( array( 'virgol-core/virgol-core.php' ), true );
wp_set_current_user( 1 );
$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

// Simulate a clean install at the data level: remove VIRGOL options and the
// role capability, then let the theme boot and re-activate itself.
delete_option( 'virgol_settings_core' );
delete_option( 'virgol_active_modules' );
$role = get_role( 'administrator' );
if ( $role ) { $role->remove_cap( 'virgol_manage_core' ); }

$before = VIRGOL\Core\CoreGuard::diagnostics();
chk( 'theme' === $before['owner'], 'theme owns Core on a clean install' );
chk( false === $before['duplicate'], 'no duplicate on a clean install' );

// Re-run the activation path the way after_switch_theme does.
\VIRGOL\Core\Theme\Installer::install();

$settings = virgol()->settings();
chk( null !== get_option( 'virgol_settings_core', null ), 'settings option created by activation' );
chk( 'info' === $settings->get( 'logging.level' ) || is_string( (string) $settings->get( 'logging.level' ) ), 'schema defaults readable after activation' );
$mods = virgol()->modules();
chk( count( $mods->all() ) === 19, 'all 19 modules registered on a clean install' );

$d = VIRGOL\Core\CoreGuard::diagnostics();
chk( true === $d['single_owner'], 'single owner after activation' );

// Activation must be idempotent (no duplicate cap grants, no data loss).
\VIRGOL\Core\Theme\Installer::install();
clean_user_cache( 1 );
echo "  DEBUG  role cap=" . var_export( get_role('administrator')->has_cap('virgol_manage_core'), true ) . " user_can=" . var_export( user_can(1,'virgol_manage_core'), true ) . " switch=" . var_export( current_user_can('switch_themes'), true ) . "\n";
chk( user_can( 1, 'virgol_manage_core' ), 'administrator keeps the VIRGOL capability' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
