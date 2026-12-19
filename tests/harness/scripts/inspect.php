<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e) { file_put_contents('/wp/render/shutdown.txt', print_r($e, true)); }
});
require '/wp/wp-load.php';
echo "loaded\n";
$b = \Virgol\Core\Bootstrap::instance();
echo "bootstrap ok\n";
$c = $b->container();
echo "container ok\n";
foreach ( array( 'options', 'tokens', 'builder', 'logger', 'woo.cards' ) as $svc ) {
    echo $svc . '=' . ( $c->has( $svc ) ? 'yes' : 'no' ) . "\n";
}
$o = $c->get( 'options' );
echo "primary=" . $o->get( 'color_primary' ) . "\n";
echo "tokens css length: " . strlen( $c->get( 'tokens' )->css() ) . "\n";
echo "header html length: ";
ob_start(); $c->get( 'builder' )->header(); $h = ob_get_clean();
echo strlen($h) . "\n";
echo "footer html length: ";
ob_start(); $c->get( 'builder' )->footer(); $f = ob_get_clean();
echo strlen($f) . "\n";
echo "done\n";
