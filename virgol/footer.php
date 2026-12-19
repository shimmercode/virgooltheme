<?php
/**
 * Site footer and closing markup.
 *
 * @package Virgol
 */

defined( 'ABSPATH' ) || exit;

$virgol_container = \Virgol\Core\Bootstrap::instance()->container();
$virgol_builder   = $virgol_container->get( 'builder' );
?>
</main><!-- #vg-main -->

<?php
if ( $virgol_builder instanceof \Virgol\Builder\Builder ) {
	$virgol_builder->footer();
}
?>

<?php wp_footer(); ?>
</body>
</html>
