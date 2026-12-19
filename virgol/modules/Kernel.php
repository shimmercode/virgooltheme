<?php
/**
 * VIRGOL Modules - Kernel.
 *
 * Registers Iranian capability modules into the Core module registry
 * (independent activation per isolation law) and the real SMS adapters
 * into the Core gateway registry (VGL-048 contract).
 *
 * @package VIRGOL\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules;

use VIRGOL\Modules\Modules\AbandonedCart;
use VIRGOL\Modules\Modules\AccountSecurity;
use VIRGOL\Modules\Modules\AddressBook;
use VIRGOL\Modules\Modules\Bundle;
use VIRGOL\Modules\Modules\Campaign;
use VIRGOL\Modules\Modules\CustomerDashboard;
use VIRGOL\Modules\Modules\Favorites;
use VIRGOL\Modules\Modules\GeoIran;
use VIRGOL\Modules\Modules\Invoicing;
use VIRGOL\Modules\Modules\Loyalty;
use VIRGOL\Modules\Modules\OrderTracking;
use VIRGOL\Modules\Modules\OtpAuth;
use VIRGOL\Modules\Modules\PostalLabel;
use VIRGOL\Modules\Modules\PriceAlert;
use VIRGOL\Modules\Modules\SearchEngine;
use VIRGOL\Modules\Modules\Wallet;
use VIRGOL\Modules\Modules\Warranty;
use VIRGOL\Modules\Modules\SmsAdapters;

defined( 'ABSPATH' ) || exit;

/**
 * Modules kernel.
 */
final class Kernel {

        /**
         * Singleton.
         *
         * @var Kernel|null
         */
        private static ?Kernel $instance = null;

        /**
         * Services.
         *
         * @var array<string, object>
         */
        private array $services = array();

        /**
         * Boots once.
         */
        public static function instance(): Kernel {
                if ( null === self::$instance ) {
                        self::$instance = new self();
                }

                return self::$instance;
        }

        /**
         * Constructor.
         */
        private function __construct() {
                $this->services['geo']      = new GeoIran();
                $this->services['otp']      = new OtpAuth( $this );
                $this->services['sms-adapters'] = new SmsAdapters();
                $this->services['addresses'] = new AddressBook();
                $this->services['invoicing'] = new Invoicing();
                $this->services['postal']   = new PostalLabel();
                $this->services['tracking'] = new OrderTracking();
                $this->services['wallet'] = new Wallet();
                $this->services['loyalty'] = new Loyalty();
                $this->services['search'] = new SearchEngine();

                /* VGL Phase 13 registration */
                $this->services['customer-dashboard'] = new CustomerDashboard();
                $this->services['warranty'] = new Warranty();
                $this->services['favorites'] = new Favorites();
                $this->services['account-security'] = new AccountSecurity();

                /* VGL Phase 12 registration */
                $this->services['campaign'] = new Campaign();
                $this->services['abandoned-cart'] = new AbandonedCart();
                $this->services['price-alert'] = new PriceAlert();
                $this->services['bundle'] = new Bundle();

                $this->announce();
                $this->wire_hooks();
        }

        /**
         * Announces package + registers modules/gateways in Core.
         */
        private function announce(): void {
                if ( ! function_exists( 'virgol' ) ) {
                        return;
                }

                try {
                        virgol()->packages()->register( 'modules', VIRGOL_MODULES_VERSION );

                        // SMS adapters (VGL-048/049): real providers + Mock fallback (Core).
                        $this->services['sms-adapters']->register_gateways( virgol()->sms() );

                        // Capability modules - each independently toggleable.
                        foreach (
                                array(
                                        'otp',
                                        'geo',
                                        'addresses',
                                        'invoicing',
                                        'postal',
                                        'tracking',
                                        'wallet',
                                        'loyalty',
                                        'search',
                                        /* VGL Phase 13 registration */
                                        'customer-dashboard',
                                        'warranty',
                                        'favorites',
                                        'account-security',
                                        /* VGL Phase 12 registration */
                                        'campaign',
                                        'abandoned-cart',
                                        'price-alert',
                                        'bundle',
                                ) as $id
                        ) {
                                $module = $this->services[ $id ];

                                if ( $module instanceof \VIRGOL\Core\Contracts\ModuleInterface ) {
                                        virgol()->modules()->register( $module );
                                }
                        }
                } catch ( \Throwable $e ) { // Core absent - modules degrade gracefully.
                        $this->announce_error = $e->getMessage();

                        return;
                }
        }

        /**
         * Last announce error (introspection/tests).
         *
         * @var string
         */
        public string $announce_error = '';

        /**
         * Wires service hooks.
         */
        /**
         * Whether a module's hooks should be wired on this request.
         *
         * Semantics: a fresh install (no `virgol_active_modules` option) runs every
         * module — that is the documented out-of-the-box behaviour. Once the option
         * exists, membership decides. Previously every module wired its hooks
         * unconditionally, so disabling a module in the admin left its REST routes
         * and shortcodes live.
         *
         * @param string $id Module id.
         */
        private function enabled( string $id ): bool {
                $option = get_option( \VIRGOL\Core\ModuleRegistry::ACTIVE_OPTION, null );

                if ( null === $option || ! is_array( $option ) ) {
                        return true; // Fresh install: everything on.
                }

                return in_array( $id, array_map( 'strval', $option ), true );
        }

        /**
         * Wires service hooks, honouring per-module activation.
         *
         * Module ids and container service keys differ (`otp-auth` vs `otp`,
         * `order-tracking` vs `tracking`, …), and several module classes used to
         * register their own `rest_api_init` callback in the constructor, which
         * bypassed activation entirely: a disabled module still exposed its REST
         * routes. Every hook is wired here now, from one table, gated by module id.
         */
        private function wire_hooks(): void {
                $wiring = array(
                        'otp-auth'           => array( 'otp', array( array( 'rest_api_init', 'routes' ) ) ),
                        'geo-iran'           => array( 'geo', array( array( 'rest_api_init', 'routes' ) ) ),
                        'wallet'             => array( 'wallet', array( array( 'rest_api_init', 'routes' ) ) ),
                        'loyalty'            => array( 'loyalty', array( array( 'rest_api_init', 'routes' ) ) ),
                        'search-engine'      => array( 'search', array( array( 'rest_api_init', 'routes' ) ) ),
                        'order-tracking'     => array( 'tracking', array( array( 'init', 'shortcode' ), array( 'rest_api_init', 'routes' ) ) ),
                        'invoicing'          => array( 'invoicing', array( array( 'admin_post_virgol_invoice_print', 'print_invoice' ) ) ),
                        'postal-label'       => array( 'postal', array( array( 'admin_post_virgol_postal_label', 'print_label' ) ) ),
                        'warranty'           => array( 'warranty', array( array( 'rest_api_init', 'routes' ) ) ),
                        'favorites'          => array( 'favorites', array( array( 'rest_api_init', 'routes' ), array( 'init', 'shortcodes' ) ) ),
                        'account-security'   => array( 'account-security', array( array( 'rest_api_init', 'routes' ) ) ),
                        'address-book'       => array( 'addresses', array( array( 'rest_api_init', 'routes' ) ) ),
                        'customer-dashboard' => array( 'customer-dashboard', array( array( 'init', 'shortcodes' ) ) ),
                        'campaign'           => array( 'campaign', array( array( 'rest_api_init', 'routes' ) ) ),
                        'abandoned-cart'     => array( 'abandoned-cart', array( array( 'rest_api_init', 'routes' ) ) ),
                        'price-alert'        => array( 'price-alert', array( array( 'rest_api_init', 'routes' ) ) ),
                );

                foreach ( $wiring as $module_id => $spec ) {
                        list( $service, $hooks ) = $spec;

                        if ( ! isset( $this->services[ $service ] ) || ! $this->enabled( $module_id ) ) {
                                continue;
                        }

                        foreach ( $hooks as $hook ) {
                                add_action( $hook[0], array( $this->services[ $service ], $hook[1] ) );
                        }
                }
        }

        /**
         * Service accessor.
         *
         * @param string $id Service id.
         */
        public function get( string $id ): ?object {
                return $this->services[ $id ] ?? null;
        }
}
