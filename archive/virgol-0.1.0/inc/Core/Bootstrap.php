<?php
/**
 * Theme bootstrap and lifecycle.
 *
 * @package Virgol
 */

declare( strict_types = 1 );

namespace Virgol\Core;

defined( 'ABSPATH' ) || exit;

use Virgol\Options\Options;
use Virgol\Support\Logger;

/**
 * Boots the theme once, wires services and starts modules.
 */
final class Bootstrap {

	/**
	 * Singleton instance.
	 *
	 * @var Bootstrap|null
	 */
	private static ?Bootstrap $instance = null;

	/**
	 * Shared services.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * Booted modules, keyed by id.
	 *
	 * @var array<string, Module>
	 */
	private array $modules = array();

	/**
	 * Guards against double booting (e.g. a plugin requiring functions.php).
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Private constructor: use instance().
	 */
	private function __construct() {
		$this->container = new Container();
	}

	/**
	 * Singleton accessor.
	 */
	public static function instance(): Bootstrap {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Shared services.
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Register lifecycle hooks. Safe to call twice.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		if ( ! Compat::php_ok() ) {
			add_action(
				'admin_notices',
				static function () {
					printf(
						'<div class="notice notice-error"><p>%s</p></div>',
						esc_html(
							sprintf(
								/* translators: 1: required PHP version, 2: current PHP version. */
								__( 'VIRGOL requires PHP %1$s or newer. This server runs PHP %2$s. The theme has not been loaded.', 'virgol' ),
								VIRGOL_MIN_PHP,
								PHP_VERSION
							)
						)
					);
				}
			);

			return;
		}

		$this->register_services();

		add_action( 'after_setup_theme', array( $this, 'setup' ), 5 );
		add_action( 'init', array( $this, 'register_modules' ), 0 );
		add_action( 'after_switch_theme', array( $this, 'on_activation' ) );
	}

	/**
	 * Register core services.
	 */
	private function register_services(): void {
		$this->container->set( 'logger', static fn(): Logger => new Logger() );
		$this->container->set(
			'options',
			static function (): Options {
				return new Options();
			}
		);
	}

	/**
	 * Theme supports, menus, image sizes and text domain.
	 */
	public function setup(): void {
		load_theme_textdomain( 'virgol', VIRGOL_DIR . '/languages' );

		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support(
			'html5',
			array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
		);
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 64,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support(
			'post-formats',
			array( 'aside', 'gallery', 'link', 'image', 'quote', 'video', 'audio' )
		);

		set_post_thumbnail_size( 600, 600, true );
		add_image_size( 'virgol-card', 480, 600, true );
		add_image_size( 'virgol-wide', 1200, 675, true );

		register_nav_menus(
			array(
				'primary'   => __( 'Primary menu', 'virgol' ),
				'secondary' => __( 'Top bar menu', 'virgol' ),
				'mobile'    => __( 'Mobile menu', 'virgol' ),
				'footer'    => __( 'Footer menu', 'virgol' ),
			)
		);

		// Editor palette mirrors the design tokens.
		add_theme_support(
			'editor-color-palette',
			array(
				array(
					'name'  => __( 'Primary', 'virgol' ),
					'slug'  => 'virgol-primary',
					'color' => (string) $this->container->get( 'options' )->get( 'color_primary' ),
				),
				array(
					'name'  => __( 'Accent', 'virgol' ),
					'slug'  => 'virgol-accent',
					'color' => (string) $this->container->get( 'options' )->get( 'color_accent' ),
				),
				array(
					'name'  => __( 'Text', 'virgol' ),
					'slug'  => 'virgol-text',
					'color' => (string) $this->container->get( 'options' )->get( 'color_text' ),
				),
				array(
					'name'  => __( 'Surface', 'virgol' ),
					'slug'  => 'virgol-surface',
					'color' => (string) $this->container->get( 'options' )->get( 'color_surface' ),
				),
			)
		);

		$this->container->get( 'logger' )->debug( 'Theme setup complete.' );
	}

	/**
	 * Instantiate and register every module.
	 */
	public function register_modules(): void {
		foreach ( Modules::classes() as $class ) {
			$module = new $class( $this->container );

			$this->modules[ $module->id() ] = $module;

			$module->register();
		}

		/**
		 * Fires after all modules registered.
		 *
		 * @param array<string, Module> $modules Booted modules.
		 */
		do_action( 'virgol/modules/registered', $this->modules );
	}

	/**
	 * First activation: seed defaults and flush rewrite rules for the shop.
	 */
	public function on_activation(): void {
		$this->container->get( 'options' )->install_defaults();

		flush_rewrite_rules();
	}
}
