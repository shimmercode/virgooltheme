<?php
require '/wp/wp-load.php';
$opt = \VIRGOL\Core\ModuleRegistry::ACTIVE_OPTION;
// Option is absent here (previous stage removed it) => fresh-install semantics.
echo "  option at boot: " . ( null === get_option( $opt, null ) ? 'absent (all modules on)' : 'present' ) . "\n";
$v = array_filter( array_keys( rest_get_server()->get_routes() ), fn($k) => false !== stripos($k, 'virgol') );
echo ( count( $v ) > 0 ? "  PASS  " : "  FAIL  " ) . "fresh install wires module routes (" . count( $v ) . " VIRGOL routes)\n";
update_option( $opt, array( 'wallet' ), false );
echo "  INFO  set active modules = [wallet]\n";
