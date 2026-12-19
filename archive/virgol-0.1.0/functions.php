<?php
/**
 * VIRGOL theme bootstrap.
 *
 * This file must stay thin: it defines constants, loads the autoloader and
 * hands control to the Core\Bootstrap service. No business logic lives here.
 *
 * @package Virgol
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VIRGOL_VERSION', '0.1.0' );
define( 'VIRGOL_DIR', get_template_directory() );
define( 'VIRGOL_URI', get_template_directory_uri() );
define( 'VIRGOL_MIN_PHP', '7.4' );

require_once VIRGOL_DIR . '/inc/Core/Autoloader.php';

( new \Virgol\Core\Autoloader( VIRGOL_DIR . '/inc' ) )->register();

\Virgol\Core\Bootstrap::instance()->boot();
