<?php
require '/wp/wp-load.php';
// Real admin context loads the admin templates; mirror that so the smoke test
// measures the page, not the missing include.
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
wp_set_current_user( 1 );
$core = virgol();
$deps = array(
    'settings'    => $core->settings(),
    'logger'      => $core->get( 'logger' ),
    'modules'     => $core->modules(),
    'packages'    => $core->packages(),
    'compat'      => $core->get( 'compat' ),
    'hpos'        => $core->get( 'hpos' ),
    'migrator'    => $core->get( 'migrator' ),
    'permissions' => $core->get( 'permissions' ),
);
$pages = array(
    'Dashboard' => array( 'VIRGOL\\Core\\Admin\\DashboardPage', 'VIRGOL' ),
    'Modules'   => array( 'VIRGOL\\Core\\Admin\\ModulesPage',   'vg-module-toggle' ),
    'Settings'  => array( 'VIRGOL\\Core\\Admin\\SettingsPage',  'virgol_settings' ),
    'Logs'      => array( 'VIRGOL\\Core\\Admin\\LogsPage',      'vg-' ),
);
$fails = 0;
foreach ( $pages as $label => $spec ) {
    list( $class, $needle ) = $spec;
    try {
        ob_start();
        ( new $class( $deps ) )->render();
        $html = ob_get_clean();
    } catch ( \Throwable $e ) {
        while ( ob_get_level() ) { ob_end_clean(); }
        echo "  FAIL  $label threw " . get_class($e) . ': ' . $e->getMessage() . "\n";
        $fails++; continue;
    }
    $len = strlen( $html );
    $has = false !== strpos( $html, $needle );
    $empty = '' === trim( strip_tags( $html ) );
    if ( $len > 300 && $has && ! $empty ) {
        printf( "  PASS  %-9s %6d bytes, contains '%s'\n", $label, $len, $needle );
    } else {
        printf( "  FAIL  %-9s %6d bytes, marker '%s' %s, empty=%s\n", $label, $len, $needle, $has ? 'found' : 'missing', $empty ? 'yes' : 'no' );
        $fails++;
    }
}
// Capability gating: subscriber must be refused by the screen guard.
$sub = get_user_by( 'login', 'vgl_probe_sub' );
if ( $sub ) {
    wp_set_current_user( $sub->ID );
    echo ( ! \VIRGOL\Core\Permissions\PermissionManager::can_manage() ? "  PASS  subscriber cannot manage\n" : "  FAIL  subscriber can manage\n" );
    if ( \VIRGOL\Core\Permissions\PermissionManager::can_manage() ) { $fails++; }
    wp_set_current_user( 1 );
}
echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
