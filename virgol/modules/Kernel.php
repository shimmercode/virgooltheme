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
        private function wire_hooks(): void {
                add_action( 'rest_api_init', array( $this->services['otp'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['geo'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['wallet'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['loyalty'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['search'], 'routes' ) );
                add_action( 'init', array( $this->services['tracking'], 'shortcode' ) );
                add_action( 'admin_post_virgol_invoice_print', array( $this->services['invoicing'], 'print_invoice' ) );
                add_action( 'admin_post_virgol_postal_label', array( $this->services['postal'], 'print_label' ) );

                /* VGL Phase 13 registration */
                add_action( 'rest_api_init', array( $this->services['tracking'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['warranty'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['favorites'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['account-security'], 'routes' ) );
                add_action( 'init', array( $this->services['customer-dashboard'], 'shortcodes' ) );
                add_action( 'init', array( $this->services['favorites'], 'shortcodes' ) );

                /* VGL Phase 12 registration */
                add_action( 'rest_api_init', array( $this->services['campaign'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['abandoned-cart'], 'routes' ) );
                add_action( 'rest_api_init', array( $this->services['price-alert'], 'routes' ) );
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
