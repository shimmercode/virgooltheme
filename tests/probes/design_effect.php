<?php
require '/wp/wp-load.php';
$fails = 0;
function chk( $cond, $label ) { global $fails; echo ( $cond ? "  PASS  " : "  FAIL  " ) . $label . "\n"; if ( ! $cond ) { $fails++; } }

$core = virgol();
$settings = $core->settings();
$fields = $settings->schema()->fields();
$design = array_filter( array_keys( $fields ), fn( $k ) => 0 === strpos( $k, 'design.' ) );
echo "design.* fields: " . count( $design ) . "\n";
if ( empty( $design ) ) { echo "RESULT: NO DESIGN FIELDS\n"; exit; }

$ds = $core->get( 'design-system' );
chk( null !== $ds, 'design-system service resolves' );
if ( ! $ds ) { exit; }

$before = $ds->css_root_block();
chk( '' !== trim( $before ), 'css_root_block() emits CSS (' . strlen( $before ) . " bytes)" );
chk( false !== strpos( $before, '--vgl-' ), 'emitted CSS defines --vgl-* tokens' );

// Change the primary colour if that field exists; otherwise the first colour field.
$color_field = null;
foreach ( $design as $id ) {
    if ( 'color' === ( $fields[$id]['type'] ?? '' ) ) { $color_field = $id; break; }
}
if ( $color_field ) {
    $original = $settings->get( $color_field );
    // Always use a colour that is NOT the palette default, otherwise the test
    // cannot distinguish "setting applied" from "default rendered".
    $probe = '#ff0066';
    $settings->set( $color_field, $probe );
    // DesignSystem caches the resolved token map per instance; use a fresh one.
    $fresh = new \VIRGOL\Core\DesignSystem\DesignSystem( $settings );
    $after = $fresh->css_root_block();
    $short = ltrim( $probe, '#' );
    chk( $after !== $before, "changing $color_field changes the emitted token CSS" );
    chk( false !== stripos( $after, $probe ) || false !== stripos( $after, $short ), "emitted CSS carries the new colour ($probe)" );
    // Restore by removing the key: set('') may be rejected by the schema (a
    // colour field does not accept an empty string), which would leave the probe
    // colour persisted in the test site.
    $raw = (array) get_option( 'virgol_settings_core', array() );
    if ( '' === (string) $original ) {
        unset( $raw[ $color_field ] );
    } else {
        $raw[ $color_field ] = $original;
    }
    update_option( 'virgol_settings_core', $raw, false );
    $check = ( new \VIRGOL\Core\DesignSystem\DesignSystem( new \VIRGOL\Core\SettingsStore( 'virgol_settings_core', $settings->schema() ) ) )->css_root_block();
    chk( false === stripos( $check, '#ff0066' ), 'probe colour removed from persisted settings' );
} else {
    echo "  SKIP  no colour field in design schema\n";
}

// End-to-end: the frontend document must contain the token variables.
$html = file_get_contents( '/wp/render/home.html' );
chk( false !== strpos( $html, '--vgl-color-primary' ) || false !== strpos( $html, '--vgl-' ), 'rendered home contains --vgl-* custom properties' );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
