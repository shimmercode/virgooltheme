<?php
/**
 * VIRGOL Core - Settings admin page.
 *
 * Schema-driven form; every field is wired to a real runtime effect
 * (see CoreSchema). Saving runs through admin-post with nonce +
 * capability + audit log of the exact change diff.
 *
 * @package VIRGOL\Core\Admin
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Admin;

use VIRGOL\Core\Localization\Localization;
use VIRGOL\Core\Logging\Logger;
use VIRGOL\Core\Permissions\PermissionManager;
use VIRGOL\Core\SettingsStore;

defined( 'ABSPATH' ) || exit;

/**
 * Settings page.
 */
final class SettingsPage {

        /**
         * Shared dependencies.
         *
         * @var array<string, mixed>
         */
        private array $deps;

        /**
         * Constructor.
         *
         * @param array<string, mixed> $deps Shared dependencies.
         */
        public function __construct( array $deps ) {
                $this->deps = $deps;
        }

        /**
         * Renders the form.
         */
        public function render(): void {
                /*
                 * submit_button() lives in wp-admin/includes/template.php. It is
                 * present in a normal admin request, but this page can also render
                 * from a context that never loaded the admin templates (smoke tests,
                 * a future REST preview, an admin-ajax handler). Load the include
                 * only when it is actually missing instead of assuming the request.
                 */
                if ( ! function_exists( 'submit_button' ) ) {
                        require_once ABSPATH . 'wp-admin/includes/template.php';
                }

                /** @var SettingsStore $settings */
                $settings = $this->deps['settings'];

                $schema   = $settings->schema();
                $num      = static fn ( $value ) => Localization::display_number( (string) $value, $settings );
                $saved    = isset( $_GET['updated'] ) ? sanitize_key( (string) wp_unslash( $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flash flag.

                ?>
                <div class="wrap virgol-wrap">
                        <h1 class="virgol-title"><?php esc_html_e( 'تنظیمات ویروگل', 'virgol-core' ); ?></h1>
                        <p class="virgol-subtitle"><?php esc_html_e( 'هر گزینه‌ای که در ادامه می‌بینید به‌صورت واقعی بر رفتار قالب اثر می‌گذارد.', 'virgol-core' ); ?></p>

                        <?php if ( '1' === $saved ) : ?>
                                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'تنظیمات ذخیره شد.', 'virgol-core' ); ?></p></div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="virgol-settings-form">
                                <input type="hidden" name="action" value="virgol_save_settings" />
                                <?php wp_nonce_field( 'virgol_save_settings' ); ?>

                                <?php foreach ( $schema->sections() as $section ) : ?>
                                        <section class="virgol-card">
                                                <h2 class="virgol-card-title"><?php echo esc_html( translate( (string) $section['label'], 'virgol-core' ) ); ?></h2>
                                                <table class="virgol-table virgol-settings-table">
                                                        <?php foreach ( $section['fields'] as $field_id ) : ?>
                                                                <?php
                                                                $field = $schema->field( $field_id );
                                                                if ( null === $field ) {
                                                                        continue;
                                                                }
                                                                $value = $settings->get( $field_id );
                                                                ?>
                                                                <tr>
                                                                        <th scope="row">
                                                                                <label for="virgol-field-<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( translate( (string) $field['label'], 'virgol-core' ) ); ?></label>
                                                                        </th>
                                                                        <td>
                                                                                <?php if ( 'bool' === $field['type'] ) : ?>
                                                                                        <label class="vg-switch">
                                                                                                <input
                                                                                                        type="checkbox"
                                                                                                        id="virgol-field-<?php echo esc_attr( $field_id ); ?>"
                                                                                                        name="virgol_settings[<?php echo esc_attr( $field_id ); ?>]"
                                                                                                        value="1"
                                                                                                        <?php checked( true, (bool) $value ); ?>
                                                                                                />
                                                                                                <span class="vg-switch-track" aria-hidden="true"></span>
                                                                                        </label>
                                                                                <?php elseif ( 'int' === $field['type'] ) : ?>
                                                                                        <?php // Native number inputs need Latin digits; Persian digits are applied to surrounding display text only. ?>
                                                                                        <input
                                                                                                type="number"
                                                                                                id="virgol-field-<?php echo esc_attr( $field_id ); ?>"
                                                                                                name="virgol_settings[<?php echo esc_attr( $field_id ); ?>]"
                                                                                                value="<?php echo esc_attr( (string) $value ); ?>"
                                                                                                min="<?php echo esc_attr( (string) ( $field['min'] ?? 0 ) ); ?>"
                                                                                                max="<?php echo esc_attr( (string) ( $field['max'] ?? 100000 ) ); ?>"
                                                                                                class="small-text"
                                                                                        />
                                                                                        <?php if ( 'dashboard.persian_digits' !== $field_id ) : ?>
                                                                                                <span class="virgol-muted"><?php echo esc_html( sprintf( '%s: %s – %s', __( 'Allowed', 'virgol-core' ), $num( (string) $field['min'] ), $num( (string) $field['max'] ) ) ); ?></span>
                                                                                        <?php endif; ?>
                                                                                <?php elseif ( 'float' === $field['type'] ) : ?>
                                                                                        <input
                                                                                                type="number"
                                                                                                id="virgol-field-<?php echo esc_attr( $field_id ); ?>"
                                                                                                name="virgol_settings[<?php echo esc_attr( $field_id ); ?>]"
                                                                                                value="<?php echo esc_attr( (string) $value ); ?>"
                                                                                                min="<?php echo esc_attr( (string) ( $field['min'] ?? 0 ) ); ?>"
                                                                                                max="<?php echo esc_attr( (string) ( $field['max'] ?? 100000 ) ); ?>"
                                                                                                step="0.01"
                                                                                                class="small-text"
                                                                                        />
                                                                                        <?php if ( isset( $field['min'], $field['max'] ) ) : ?>
                                                                                                <span class="virgol-muted"><?php echo esc_html( sprintf( '%s: %s – %s', __( 'Allowed', 'virgol-core' ), $num( (string) $field['min'] ), $num( (string) $field['max'] ) ) ); ?></span>
                                                                                        <?php endif; ?>
                                                                                <?php elseif ( 'color' === $field['type'] ) : ?>
                                                                                        <input
                                                                                                type="text"
                                                                                                id="virgol-field-<?php echo esc_attr( $field_id ); ?>"
                                                                                                name="virgol_settings[<?php echo esc_attr( $field_id ); ?>]"
                                                                                                value="<?php echo esc_attr( (string) $value ); ?>"
                                                                                                placeholder="#0f5ef7"
                                                                                                pattern="#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})"
                                                                                                class="virgol-color-field"
                                                                                        />
                                                                                        <span class="virgol-muted"><?php echo esc_html__( 'خالی = پیش‌فرض پالت. قالب #rrggbb.', 'virgol-core' ); ?></span>
                                                                                <?php elseif ( 'enum' === $field['type'] ) : ?>
                                                                                        <select id="virgol-field-<?php echo esc_attr( $field_id ); ?>" name="virgol_settings[<?php echo esc_attr( $field_id ); ?>]">
                                                                                                <?php foreach ( (array) $field['options'] as $option ) : ?>
                                                                                                        <option value="<?php echo esc_attr( $option ); ?>" <?php selected( (string) $value, $option ); ?>>
                                                                                                                <?php echo esc_html( $option ); ?>
                                                                                                        </option>
                                                                                                <?php endforeach; ?>
                                                                                        </select>
                                                                                <?php endif; ?>
                                                                                <p class="description"><?php echo esc_html( translate( (string) $field['description'], 'virgol-core' ) ); ?></p>
                                                                        </td>
                                                                </tr>
                                                        <?php endforeach; ?>
                                                </table>
                                        </section>
                                <?php endforeach; ?>

                                <?php submit_button( __( 'Save settings', 'virgol-core' ), 'primary', 'virgol_save_submit' ); ?>
                        </form>
                </div>
                <?php
        }

        /**
         * Handles the save (admin-post hook): nonce, capability, schema
         * sanitization, audit diff, redirect.
         */
        public function handle_save(): void {
                /** @var SettingsStore $settings */
                $settings = $this->deps['settings'];
                /** @var Logger $logger */
                $logger = $this->deps['logger'];

                if ( ! PermissionManager::can_manage() ) {
                        wp_die( esc_html__( 'شما مجاز به مدیریت ویروگل نیستید.', 'virgol-core' ), 403 );
                }

                check_admin_referer( 'virgol_save_settings' );

                $raw = isset( $_POST['virgol_settings'] ) && is_array( $_POST['virgol_settings'] )
                        ? wp_unslash( $_POST['virgol_settings'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below via schema.
                        : array();

                // Unchecked booleans are absent from POST: normalize all bool fields.
                foreach ( $settings->schema()->fields() as $field_id => $field ) {
                        if ( 'bool' === $field['type'] && ! isset( $raw[ $field_id ] ) ) {
                                $raw[ $field_id ] = false;
                        }
                }

                $diff = $settings->set_many( $raw );

                if ( ! empty( $diff ) ) {
                        $logger->audit(
                                'settings_updated',
                                'core',
                                array( 'changed' => wp_list_pluck( $diff, 'id' ) )
                        );
                }

                wp_safe_redirect(
                        add_query_arg(
                                array(
                                        'page'    => 'virgol-settings',
                                        'updated' => '1',
                                ),
                                admin_url( 'admin.php' )
                        )
                );
                exit;
        }
}
