<?php
/**
 * Design-token coverage ratchet.
 *
 * Blind global replacement of hard-coded values is not safe: many of them are
 * intentional component decisions (badge hues, overlay alpha) or fallbacks inside
 * `var()`. This test therefore ratchets: per CSS file it records how many raw
 * colour literals exist and how many token references are used, then fails when a
 * file gets *worse* (more raw literals, fewer token references).
 *
 * A hex value inside `var(--token, #fallback)` is a deliberate fallback and is not
 * counted as a raw literal.
 */
$root = '/wp/wp-content/themes/virgol/assets/css';
$files = glob( $root . '/*.css' );
sort( $files );
$baseline_path = '/h/baseline-css-tokens.json';
$baseline = file_exists( $baseline_path ) ? json_decode( (string) file_get_contents( $baseline_path ), true ) : array();

$rows = array();
foreach ( $files as $file ) {
    $name = basename( $file );
    $css  = (string) file_get_contents( $file );

    // Strip var(...) contents so fallbacks are not counted as raw literals.
    $without_fallbacks = preg_replace( '/var\([^)]*\)/i', 'var()', $css );

    $hex_raw   = preg_match_all( '/#[0-9a-fA-F]{3,8}\b/', (string) $without_fallbacks );
    $rgb_raw   = preg_match_all( '/rgba?\(\s*\d/', (string) $without_fallbacks );
    $var_used  = preg_match_all( '/var\(--vgl-[a-z0-9-]+/', $css );

    $rows[ $name ] = array( 'hex' => $hex_raw, 'rgb' => $rgb_raw, 'var' => $var_used );
}

$fails = 0;
function chk( $c, $l ) { global $fails; echo ( $c ? "  PASS  " : "  FAIL  " ) . $l . "\n"; if ( ! $c ) { $fails++; } }

echo "  file                     raw-hex  raw-rgb  tokens\n";
foreach ( $rows as $name => $row ) {
    printf( "  %-24s %7d  %7d  %6d\n", $name, $row['hex'], $row['rgb'], $row['var'] );
}

if ( ! $baseline ) {
    file_put_contents( $baseline_path, json_encode( $rows, JSON_PRETTY_PRINT ) );
    echo "  INFO  baseline created\n";
    chk( true, 'token baseline recorded' );
} else {
    foreach ( $rows as $name => $row ) {
        $base = $baseline[ $name ] ?? null;
        if ( null === $base ) { continue; } // new file: no regression possible yet
        chk( $row['hex'] <= $base['hex'], "$name raw hex not increased ({$base['hex']} -> {$row['hex']})" );
        chk( $row['var'] >= $base['var'], "$name token usage not reduced ({$base['var']} -> {$row['var']})" );
    }
}

// Named components must consume tokens, not literals.
$chrome = (string) file_get_contents( $root . '/virgol-chrome.css' );
$woo    = (string) file_get_contents( $root . '/virgol-woo.css' );
chk( false !== strpos( $chrome, 'var(--vgl-badge-hot' ), 'menu hot badge consumes --vgl-badge-hot' );
chk( false !== strpos( $chrome, 'var(--vgl-footer-bg' ), 'footer background consumes --vgl-footer-bg' );
chk( false !== strpos( $chrome, 'var(--vgl-hb-bg' ), 'header background consumes --vgl-hb-bg' );
chk( false !== strpos( $woo, 'var(--vgl-color-on-primary' ), 'discount chip text consumes --vgl-color-on-primary' );
chk( false !== strpos( $woo, 'var(--vgl-overlay' ), 'quick-view overlay consumes --vgl-overlay' );

// Every token the components reference must exist as a fallback in layout.css.
$layout = (string) file_get_contents( $root . '/virgol-layout.css' );
$used   = array();
preg_match_all( '/var\(--(vgl-[a-z0-9-]+)/', $chrome . $woo, $m );
foreach ( $m[1] as $token ) {
    if ( in_array( $token, array( 'vgl-hb-bg', 'vgl-hb-color', 'vgl-hb-height', 'vgl-hb-border-width', 'vgl-hb-border-color', 'vgl-hb-radius', 'vgl-hb-shadow', 'vgl-footer-bg', 'vgl-footer-color', 'vgl-footer-padding', 'vgl-footer-border', 'vgl-footer-cols', 'vgl-mega-cols', 'vgl-swatch', 'vgl-layout-container', 'vgl-layout-gutter', 'vgl-layout-card-gap', 'vgl-layout-container-narrow' ), true ) ) {
        continue; // layout/builder-provided variables, documented as scoped
    }
    $used[ $token ] = true;
}
$missing = array();
foreach ( array_keys( $used ) as $token ) {
    if ( false === strpos( $layout, '--' . $token . ':' ) ) { $missing[] = $token; }
}
chk( ! $missing, 'every referenced token has a fallback definition' . ( $missing ? ' (missing: ' . implode( ', ', $missing ) . ')' : '' ) );

echo "\nRESULT: " . ( 0 === $fails ? 'ALL PASSED' : $fails . ' FAILED' ) . "\n";
