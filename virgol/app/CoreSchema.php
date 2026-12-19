<?php
/**
 * VIRGOL Core - Core settings schema.
 *
 * Every field here is wired to a real runtime effect:
 *  - logging.enabled            -> Logger gate (writes stop/start)
 *  - logging.level              -> Logger minimum level filter
 *  - logging.retention_days     -> daily cleanup cron (real DELETE)
 *  - logging.log_events         -> EventDispatcher writes dispatched events
 *  - api.rest_enabled           -> virgol/v1 routes registered or 403/404
 *  - api.rate_limit             -> per-minute REST rate limit (429 responses)
 *  - dashboard.persian_digits   -> VIRGOL admin renders Persian digits
 *  - data.uninstall_keep_data   -> uninstall.php drops or keeps tables
 *
 * @package VIRGOL\Core
 */

declare( strict_types = 1 );

namespace VIRGOL\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the core settings schema.
 */
final class CoreSchema {

        /**
         * Builds the schema.
         */
        public static function schema(): SettingsSchema {
                $schema = new SettingsSchema();

                $schema->add_section( 'logging', __( 'Logging', 'virgol-core' ) );
                $schema->add_field(
                        'logging',
                        'logging.enabled',
                        array(
                                'type'        => 'bool',
                                'default'     => true,
                                'label'       => __( 'Enable structured logging', 'virgol-core' ),
                                'description' => __( 'When off, nothing is written to the virgol_logs table.', 'virgol-core' ),
                        )
                );
                $schema->add_field(
                        'logging',
                        'logging.level',
                        array(
                                'type'        => 'enum',
                                'default'     => 'info',
                                'options'     => array( 'debug', 'info', 'warning', 'error' ),
                                'label'       => __( 'Minimum level', 'virgol-core' ),
                                'description' => __( 'Entries below this level are discarded (debug < info < warning < error).', 'virgol-core' ),
                        )
                );
                $schema->add_field(
                        'logging',
                        'logging.retention_days',
                        array(
                                'type'        => 'int',
                                'default'     => 30,
                                'min'         => 1,
                                'max'         => 365,
                                'label'       => __( 'Retention (days)', 'virgol-core' ),
                                'description' => __( 'The daily cleanup job deletes log rows older than this.', 'virgol-core' ),
                        )
                );
                $schema->add_field(
                        'logging',
                        'logging.log_events',
                        array(
                                'type'        => 'bool',
                                'default'     => false,
                                'label'       => __( 'Log dispatched events', 'virgol-core' ),
                                'description' => __( 'Writes every virgol/event dispatch into the logs channel "events".', 'virgol-core' ),
                        )
                );

                $schema->add_section( 'api', __( 'REST API', 'virgol-core' ) );
                $schema->add_field(
                        'api',
                        'api.rest_enabled',
                        array(
                                'type'        => 'bool',
                                'default'     => true,
                                'label'       => __( 'Enable virgol/v1 REST namespace', 'virgol-core' ),
                                'description' => __( 'When off the namespace is not registered; requests return 404.', 'virgol-core' ),
                        )
                );
                $schema->add_field(
                        'api',
                        'api.rate_limit',
                        array(
                                'type'        => 'int',
                                'default'     => 60,
                                'min'         => 5,
                                'max'         => 240,
                                'label'       => __( 'Rate limit (requests/min)', 'virgol-core' ),
                                'description' => __( 'Per user/IP fixed-window limit; extra requests get HTTP 429.', 'virgol-core' ),
                        )
                );

                $schema->add_section( 'dashboard', __( 'Admin Dashboard', 'virgol-core' ) );
                $schema->add_field(
                        'dashboard',
                        'dashboard.persian_digits',
                        array(
                                'type'        => 'bool',
                                'default'     => true,
                                'label'       => __( 'Persian digits in VIRGOL admin', 'virgol-core' ),
                                'description' => __( 'Renders numbers and dates with Persian digits on VIRGOL pages.', 'virgol-core' ),
                        )
                );

                $schema->add_section( 'data', __( 'Data Policy', 'virgol-core' ) );
                $schema->add_field(
                        'data',
                        'data.uninstall_keep_data',
                        array(
                                'type'        => 'bool',
                                'default'     => true,
                                'label'       => __( 'Keep data on uninstall', 'virgol-core' ),
                                'description' => __( 'When on, uninstall keeps VIRGOL tables and options (no data loss).', 'virgol-core' ),
                        )
                );

                // Design System (VGL-013/014/015) - added in Core 1.1.0.
                $schema->add_section( 'design', __( 'Design System', 'virgol-core' ) );

                foreach ( DesignSystem\DesignSystem::settings_fields() as $id => $args ) {
                        $schema->add_field( 'design', $id, $args );
                }

                // SMS (VGL-048) - added in Core 1.2.0.
                $schema->add_section( 'header', __( 'Header & Footer', 'virgol-core' ) );

                foreach (
                        array(
                                'header.show_announcement' => array(
                                        'type'        => 'bool',
                                        'default'     => true,
                                        'label'       => __( 'Show announcement bar', 'virgol-core' ),
                                        'description' => __( 'Thin bar above the main header row.', 'virgol-core' ),
                                ),
                                'header.announcement_text' => array(
                                        'type'        => 'string',
                                        'default'     => '',
                                        'label'       => __( 'Announcement text', 'virgol-core' ),
                                        'description' => __( 'Empty uses the built-in shipping/returns message.', 'virgol-core' ),
                                ),
                                'header.show_search'       => array(
                                        'type'        => 'bool',
                                        'default'     => true,
                                        'label'       => __( 'Show header search', 'virgol-core' ),
                                        'description' => __( 'Product search form in the main header row.', 'virgol-core' ),
                                ),
                                'header.sticky'            => array(
                                        'type'        => 'bool',
                                        'default'     => true,
                                        'label'       => __( 'Sticky header', 'virgol-core' ),
                                        'description' => __( 'Keeps the main header row at the top while scrolling.', 'virgol-core' ),
                                ),
                        ) as $id => $args
                ) {
                        $schema->add_field( 'header', $id, $args );
                }

                $schema->add_section( 'footer', __( 'Footer', 'virgol-core' ) );

                foreach (
                        array(
                                'footer.description'     => array( 'type' => 'string', 'default' => '', 'label' => __( 'Footer description', 'virgol-core' ) ),
                                'footer.address'         => array( 'type' => 'string', 'default' => '', 'label' => __( 'Address', 'virgol-core' ) ),
                                'footer.phone'           => array( 'type' => 'string', 'default' => '', 'label' => __( 'Phone', 'virgol-core' ) ),
                                'footer.email'           => array( 'type' => 'string', 'default' => '', 'label' => __( 'Email', 'virgol-core' ) ),
                                'footer.instagram'       => array( 'type' => 'string', 'default' => '', 'label' => __( 'Instagram URL', 'virgol-core' ) ),
                                'footer.telegram'        => array( 'type' => 'string', 'default' => '', 'label' => __( 'Telegram URL', 'virgol-core' ) ),
                                'footer.whatsapp'        => array( 'type' => 'string', 'default' => '', 'label' => __( 'WhatsApp URL', 'virgol-core' ) ),
                                'footer.copyright'       => array( 'type' => 'string', 'default' => '', 'label' => __( 'Copyright text ({year} is replaced)', 'virgol-core' ) ),
                                'footer.newsletter_note' => array( 'type' => 'string', 'default' => '', 'label' => __( 'Newsletter note', 'virgol-core' ) ),
                        ) as $id => $args
                ) {
                        $schema->add_field( 'footer', $id, $args );
                }

                $schema->add_section( 'card', __( 'Product Card', 'virgol-core' ) );

                foreach ( \VIRGOL\Core\Commerce\CardSettings::FLAGS as $flag => $fallback ) {
                        $schema->add_field(
                                'card',
                                'card.' . $flag,
                                array(
                                        'type'    => 'bool',
                                        'default' => $fallback,
                                        'label'   => ucwords( str_replace( array( 'show_', '_' ), array( '', ' ' ), $flag ) ),
                                )
                        );
                }

                $schema->add_field(
                        'card',
                        'card.layout',
                        array(
                                'type'    => 'enum',
                                'default' => 'grid',
                                'options' => \VIRGOL\Core\Commerce\CardSettings::LAYOUTS,
                                'label'   => __( 'Card layout', 'virgol-core' ),
                        )
                );

                $schema->add_section( 'sms', __( 'SMS', 'virgol-core' ) );
                $schema->add_field(
                        'sms',
                        'sms.default_gateway',
                        array(
                                'type'        => 'string',
                                'default'     => 'mock',
                                'label'       => __( 'Default SMS gateway id', 'virgol-core' ),
                                'description' => __( 'Registered gateway id; falls back to Mock when unconfigured.', 'virgol-core' ),
                        )
                );
                $schema->add_field(
                        'sms',
                        'sms.expose_mock_code',
                        array(
                                'type'        => 'bool',
                                'default'     => false,
                                'label'       => __( 'Expose OTP code in Mock responses (test mode)', 'virgol-core' ),
                                'description' => __( 'NEVER enable on production - lets admins/tests read the OTP from the API response.', 'virgol-core' ),
                        )
                );

                return $schema;
        }
}
