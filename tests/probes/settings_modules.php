<?php
require '/wp/wp-load.php';
$fails = array();
function chk( $cond, $label, &$fails ) { echo ( $cond ? "  PASS  " : "  FAIL  " ) . $label . "\n"; if ( ! $cond ) { $fails[] = $label; } }

$core = virgol();
$settings = $core->settings();
$schema = $settings->schema();
echo "settings option: " . ( defined('VIRGOL_CORE_VERSION') ? 'ok' : '' ) . "\n";
echo "schema fields: " . count( $schema->fields() ) . "\n";

// 1) round-trip with a valid value
$fields = $schema->fields();
$first = array_key_first( $fields );
echo "first field: $first (type {$fields[$first]['type']})\n";

// pick an enum field and an int field for sanitization checks
$enum_field = null; $int_field = null;
foreach ( $fields as $id => $f ) {
    if ( 'enum' === $f['type'] && null === $enum_field ) { $enum_field = $id; }
    if ( 'int' === $f['type'] && null === $int_field ) { $int_field = $id; }
}
$payload = array();
if ( $enum_field ) { $payload[ $enum_field ] = $fields[$enum_field]['options'][0]; }
if ( $int_field ) { $payload[ $int_field ] = 999999; }

$settings->set_many( $payload );
$stored = get_option( 'virgol_settings_core', array() );
chk( ! empty( $stored ), 'settings persist to the option', $fails );
if ( $enum_field ) { chk( ( $stored[ $enum_field ] ?? null ) === $fields[$enum_field]['options'][0], "enum '$enum_field' stored", $fails ); }
if ( $int_field ) {
    $v = $stored[ $int_field ] ?? null;
    $max = $fields[$int_field]['max'] ?? null;
    chk( null !== $v && ( null === $max || (int) $v <= (int) $max ), "int '$int_field' clamped (value=$v, max=" . var_export($max,true) . ")", $fails );
}

// 2) invalid enum must be rejected, not stored
if ( $enum_field ) {
    $before = get_option( 'virgol_settings_core', array() );
    $settings->set_many( array( $enum_field => '__nonsense__' ) );
    $after = get_option( 'virgol_settings_core', array() );
    $kept = ( $after[ $enum_field ] ?? null ) === ( $before[ $enum_field ] ?? null );
    chk( $kept, 'invalid enum value rejected (previous value kept)', $fails );
}

// 3) module activation persists
$mods = $core->modules();
$mods->set_active( 'wallet', true );
chk( $mods->is_active( 'wallet' ), 'set_active(wallet,true) reflected immediately', $fails );
$opt = get_option( \VIRGOL\Core\ModuleRegistry::ACTIVE_OPTION, array() );
chk( in_array( 'wallet', (array) $opt, true ), 'wallet persisted in ' . \VIRGOL\Core\ModuleRegistry::ACTIVE_OPTION, $fails );
$mods->set_active( 'wallet', false );
chk( ! $mods->is_active( 'wallet' ), 'set_active(wallet,false) reflected', $fails );

// 4) registry count and ids
$all = $mods->all();
chk( count( $all ) >= 17, 'registry holds ' . count( $all ) . ' modules', $fails );

// 5) capability: subscriber must not manage VIRGOL
$sub = get_users( array( 'role' => 'subscriber', 'number' => 1 ) );
if ( ! $sub ) {
    $uid = wp_insert_user( array( 'user_login' => 'vgl_probe_sub', 'user_pass' => wp_generate_password( 20 ), 'role' => 'subscriber' ) );
    if ( ! is_wp_error( $uid ) ) { $sub = array( get_userdata( $uid ) ); }
}
if ( $sub ) {
    wp_set_current_user( $sub[0]->ID );
    chk( ! \VIRGOL\Core\Permissions\PermissionManager::can_manage(), 'subscriber denied VIRGOL management', $fails );
    wp_set_current_user( 1 );
} else {
    echo "  SKIP  no subscriber user to test capability\n";
}
chk( \VIRGOL\Core\Permissions\PermissionManager::can_manage(), 'administrator holds VIRGOL management', $fails );

echo "\nRESULT: " . ( $fails ? count($fails) . ' FAILED' : 'ALL PASSED' ) . "\n";
