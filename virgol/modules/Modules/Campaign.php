<?php
/**
 * VIRGOL Modules - Sales campaign builder (VGL-064).
 *
 * Admin-managed `virgol_campaign` CPT (non-public, REST-queryable) with
 * target (products|categories|all), percent/fixed discount, UTC window,
 * priority, badge label and flash-sale flag.
 *
 * Pricing law: this module NEVER filters WooCommerce price filters
 * (`woocommerce_product_get_sale_price` and friends are off-limits).
 * Frontend exposure is read-only through:
 *  - filter `virgol/campaign/badge_for_product` -> {label, ends_at,
 *    campaign_id}|null for the highest-priority active campaign;
 *  - `Campaign::timer_html()` emitting a data-attribute driven
 *    `<span class="vgl-campaign-timer" data-ends="ISO8601 UTC">` that the
 *    child theme countdown JS already understands (markup only).
 *
 * @package VIRGOL\Modules\Modules
 */

declare( strict_types = 1 );

namespace VIRGOL\Modules\Modules;

use VIRGOL\Core\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Campaign module.
 */
final class Campaign implements ModuleInterface {

        /**
         * Campaign post type.
         */
        public const POST_TYPE = 'virgol_campaign';

        /**
         * Target type meta (products|categories|all).
         */
        public const META_TARGET_TYPE = '_virgol_campaign_target_type';

        /**
         * Target ids meta (array<int, int>).
         */
        public const META_TARGETS = '_virgol_campaign_targets';

        /**
         * Discount type meta (percent|fixed).
         */
        public const META_DISCOUNT_TYPE = '_virgol_campaign_discount_type';

        /**
         * Discount amount meta.
         */
        public const META_AMOUNT = '_virgol_campaign_amount';

        /**
         * Start datetime meta (UTC, Y-m-d H:i:s).
         */
        public const META_START = '_virgol_campaign_start';

        /**
         * End datetime meta (UTC, Y-m-d H:i:s).
         */
        public const META_END = '_virgol_campaign_end';

        /**
         * Priority meta (higher wins).
         */
        public const META_PRIORITY = '_virgol_campaign_priority';

        /**
         * Badge label meta.
         */
        public const META_BADGE = '_virgol_campaign_badge';

        /**
         * Flash-sale flag meta.
         */
        public const META_FLASH = '_virgol_campaign_flash';

        /**
         * Test-only frozen "now" (never set in production).
         *
         * @var int|null
         */
        private static ?int $test_now = null;

        /**
         * TESTS ONLY: freezes the module clock. Pass null to restore real time.
         *
         * @param int|null $ts UTC timestamp or null.
         */
        public static function set_test_now( ?int $ts ): void {
                self::$test_now = $ts;
        }

        /**
         * Current time (frozen when tests set a fixed now).
         */
        public static function now(): int {
                return null !== self::$test_now ? self::$test_now : time();
        }

        /**
         * {@inheritDoc}
         */
        public function id(): string {
                return 'campaign';
        }

        /**
         * {@inheritDoc}
         */
        public function title(): string {
                return __( 'کمپین فروش', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function description(): string {
                return __( 'سازنده کمپین فروش ویژه/فلش‌سیل با بازه زمانی، اولویت، برچسب و شمارش معکوس — بدون دخالت در قیمت‌گذاری ووکامرس.', 'virgol-modules' );
        }

        /**
         * {@inheritDoc}
         */
        public function package(): string {
                return 'modules';
        }

        /**
         * {@inheritDoc}
         */
        public function version(): string {
                return VIRGOL_MODULES_VERSION;
        }

        /**
         * {@inheritDoc}
         */
        public function dependencies(): array {
                return array();
        }

        /**
         * {@inheritDoc}
         */
        public function is_active(): bool {
                if ( ! function_exists( 'virgol' ) ) {
                        return true;
                }

                try {
                        return virgol()->modules()->is_active( $this->id() );
                } catch ( \Throwable $e ) {
                        return true;
                }
        }

        /**
         * {@inheritDoc}
         */
        public function register(): void {
                add_action( 'init', array( $this, 'register_cpt' ) );
                add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
                add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_campaign' ), 10, 2 );

                // Default badge provider (consumers apply this filter read-only).
                add_filter( 'virgol/campaign/badge_for_product', array( $this, 'badge_for_product' ), 10, 2 );
        }

        /**
         * {@inheritDoc}
         */
        public function on_activate(): void {
                // CPT + meta register on init; nothing schema-bound.
        }

        /**
         * {@inheritDoc}
         */
        public function on_deactivate(): void {
                // Campaign posts are content - never deleted on deactivation.
        }

        /**
         * REST routes (public read-only campaign summaries).
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/campaigns/active',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => static fn (): bool => true,
                                'callback'            => array( $this, 'rest_active_campaigns' ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/campaigns/for-product',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => static fn (): bool => true,
                                'callback'            => array( $this, 'rest_for_product' ),
                                'args'                => array(
                                        'id' => array(
                                                'required'          => true,
                                                'sanitize_callback' => 'absint',
                                        ),
                                ),
                        )
                );
        }

        /**
         * Registers the campaign CPT + meta (non-public, admin-managed, REST-visible).
         */
        public function register_cpt(): void {
                register_post_type(
                        self::POST_TYPE,
                        array(
                                'labels'              => array(
                                        'name'          => __( 'کمپین‌های فروش', 'virgol-modules' ),
                                        'singular_name' => __( 'کمپین فروش', 'virgol-modules' ),
                                        'add_new_item'  => __( 'افزودن کمپین جدید', 'virgol-modules' ),
                                        'edit_item'     => __( 'ویرایش کمپین', 'virgol-modules' ),
                                ),
                                'public'              => false,
                                'publicly_queryable'  => false,
                                'show_ui'             => true,
                                'show_in_rest'        => true,
                                'rest_base'           => 'campaigns',
                                'supports'            => array( 'title' ),
                                'menu_icon'           => 'dashicons-megaphone',
                                'has_archive'         => false,
                                'rewrite'             => false,
                                'exclude_from_search' => true,
                        )
                );

                        // Meta registry: REST-visible, typed, sanitized (production-safe).
                        $meta_specs = array(
                                self::META_TARGET_TYPE   => array( 'type' => 'string', 'default' => 'all', 'sanitize_callback' => 'sanitize_key' ),
                                self::META_TARGETS       => array( 'type' => 'array', 'default' => array(), 'sanitize_callback' => array( $this, 'sanitize_targets_meta' ), 'items' => array( 'type' => 'integer' ) ),
                                self::META_DISCOUNT_TYPE => array( 'type' => 'string', 'default' => 'percent', 'sanitize_callback' => 'sanitize_key' ),
                                self::META_AMOUNT        => array( 'type' => 'number', 'default' => 0.0, 'sanitize_callback' => static fn ( $v ) => max( 0.0, (float) $v ) ),
                                self::META_START         => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                self::META_END           => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                self::META_PRIORITY      => array( 'type' => 'integer', 'default' => 10, 'sanitize_callback' => 'absint' ),
                                self::META_BADGE         => array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
                                self::META_FLASH         => array( 'type' => 'boolean', 'default' => false, 'sanitize_callback' => static fn ( $v ) => (bool) $v ),
                        );

                        foreach ( $meta_specs as $key => $args ) {
                                register_post_meta( self::POST_TYPE, $key, array_merge( $args, array( 'single' => true, 'show_in_rest' => true ) ) );
                        }

        }

        /**
         * Registers the campaign metabox.
         */
        public function add_metabox(): void {
                add_meta_box(
                        'virgol-campaign-settings',
                        __( 'تنظیمات کمپین (ویروس)', 'virgol-modules' ),
                        array( $this, 'render_metabox' ),
                        self::POST_TYPE,
                        'normal',
                        'high'
                );
        }

        /**
         * Renders the campaign settings metabox.
         *
         * @param object $post Post.
         */
        public function render_metabox( object $post ): void {
                $id     = (int) ( $post->ID ?? 0 );
                $type   = (string) get_post_meta( $id, self::META_TARGET_TYPE, true );
                $targets = (array) get_post_meta( $id, self::META_TARGETS, true );
                $dtype  = (string) get_post_meta( $id, self::META_DISCOUNT_TYPE, true );
                $amount = (string) get_post_meta( $id, self::META_AMOUNT, true );
                $start  = (string) get_post_meta( $id, self::META_START, true );
                $end    = (string) get_post_meta( $id, self::META_END, true );
                $prio   = (string) get_post_meta( $id, self::META_PRIORITY, true );
                $badge  = (string) get_post_meta( $id, self::META_BADGE, true );
                $flash  = (bool) get_post_meta( $id, self::META_FLASH, true );

                wp_nonce_field( 'virgol_campaign_save', 'virgol_campaign_nonce' );
                ?>
                <div class="virgol-campaign-metabox">
                        <p>
                                <label><strong><?php esc_html_e( 'نوع هدف', 'virgol-modules' ); ?></strong></label><br />
                                <select name="virgol_campaign_target_type">
                                        <option value="all" <?php selected( $type, 'all' ); ?>><?php esc_html_e( 'همه محصولات', 'virgol-modules' ); ?></option>
                                        <option value="products" <?php selected( $type, 'products' ); ?>><?php esc_html_e( 'محصولات مشخص', 'virgol-modules' ); ?></option>
                                        <option value="categories" <?php selected( $type, 'categories' ); ?>><?php esc_html_e( 'دسته‌های مشخص', 'virgol-modules' ); ?></option>
                                </select>
                        </p>
                        <p>
                                <label><strong><?php esc_html_e( 'شناسه‌های هدف (با کاما)', 'virgol-modules' ); ?></strong></label><br />
                                <input type="text" name="virgol_campaign_targets" class="widefat" dir="ltr" value="<?php echo esc_attr( implode( ',', array_map( 'absint', $targets ) ) ); ?>" />
                        </p>
                        <p>
                                <label><strong><?php esc_html_e( 'نوع تخفیف', 'virgol-modules' ); ?></strong></label><br />
                                <select name="virgol_campaign_discount_type">
                                        <option value="percent" <?php selected( $dtype, 'percent' ); ?>><?php esc_html_e( 'درصدی', 'virgol-modules' ); ?></option>
                                        <option value="fixed" <?php selected( $dtype, 'fixed' ); ?>><?php esc_html_e( 'مبلغ ثابت (تومان)', 'virgol-modules' ); ?></option>
                                </select>
                        </p>
                        <p>
                                <label><strong><?php esc_html_e( 'مقدار تخفیف', 'virgol-modules' ); ?></strong></label><br />
                                <input type="number" step="1" min="0" name="virgol_campaign_amount" dir="ltr" value="<?php echo esc_attr( $amount ); ?>" />
                        </p>
                        <p>
                                <label><strong><?php esc_html_e( 'شروع (UTC)', 'virgol-modules' ); ?></strong> <code dir="ltr"><?php echo esc_html( '' !== $start ? $start : 'Y-m-d H:i' ); ?></code><br />
                                <input type="datetime-local" name="virgol_campaign_start" dir="ltr" value="<?php echo esc_attr( '' !== $start ? str_replace( ' ', 'T', $start ) : '' ); ?>" /></label><br />
                                <?php if ( '' !== $start ) : ?>
                                        <span class="description"><?php esc_html_e( 'شمسی', 'virgol-modules' ); ?>: <?php echo esc_html( \VIRGOL\Core\Localization\Jalali::format( (int) strtotime( $start . ' UTC' ), true ) ); ?></span>
                                <?php endif; ?>
                        </p>
                        <p>
                                <label><strong><?php esc_html_e( 'پایان (UTC)', 'virgol-modules' ); ?></strong> <code dir="ltr"><?php echo esc_html( '' !== $end ? $end : 'Y-m-d H:i' ); ?></code><br />
                                <input type="datetime-local" name="virgol_campaign_end" dir="ltr" value="<?php echo esc_attr( '' !== $end ? str_replace( ' ', 'T', $end ) : '' ); ?>" /></label><br />
                                <?php if ( '' !== $end ) : ?>
                                        <span class="description"><?php esc_html_e( 'شمسی', 'virgol-modules' ); ?>: <?php echo esc_html( \VIRGOL\Core\Localization\Jalali::format( (int) strtotime( $end . ' UTC' ), true ) ); ?></span>
                                <?php endif; ?>
                        </p>
                        <p>
                                <label><strong><?php esc_html_e( 'اولویت (بزرگ‌تر = مهم‌تر)', 'virgol-modules' ); ?></strong><br />
                                <input type="number" step="1" min="0" name="virgol_campaign_priority" dir="ltr" value="<?php echo esc_attr( '' !== $prio ? $prio : '10' ); ?>" /></label>
                        </p>
                        <p>
                                <label><strong><?php esc_html_e( 'برچسب کمپین', 'virgol-modules' ); ?></strong><br />
                                <input type="text" class="widefat" name="virgol_campaign_badge" value="<?php echo esc_attr( $badge ); ?>" /></label>
                        </p>
                        <p>
                                <label><input type="checkbox" name="virgol_campaign_flash" value="1" <?php checked( $flash ); ?> /> <?php esc_html_e( 'فلش‌سیل (نمایش شمارش معکوس تهاجمی)', 'virgol-modules' ); ?></label>
                        </p>
                </div>
                <?php
        }

        /**
         * Saves campaign meta (nonce + capability checked).
         *
         * @param int    $post_id Post id.
         * @param object $post    Post.
         */
        public function save_campaign( int $post_id, object $post = null ): void {
                if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
                        return;
                }

                $post_type = $post ? (string) ( $post->post_type ?? '' ) : get_post_type( $post_id );

                if ( self::POST_TYPE !== $post_type ) {
                        return;
                }

                if ( ! isset( $_POST['virgol_campaign_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( (string) $_POST['virgol_campaign_nonce'] ), 'virgol_campaign_save' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked here.
                        return;
                }

                if ( ! current_user_can( 'manage_woocommerce' ) ) {
                        return;
                }

                $type = isset( $_POST['virgol_campaign_target_type'] ) ? sanitize_key( (string) $_POST['virgol_campaign_target_type'] ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $type = in_array( $type, array( 'products', 'categories', 'all' ), true ) ? $type : 'all';

                $targets = array();
                if ( isset( $_POST['virgol_campaign_targets'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
                        foreach ( explode( ',', (string) $_POST['virgol_campaign_targets'] ) as $tid ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
                                $tid = absint( $tid );

                                if ( $tid > 0 ) {
                                        $targets[] = $tid;
                                }
                        }
                }

                $dtype = isset( $_POST['virgol_campaign_discount_type'] ) ? sanitize_key( (string) $_POST['virgol_campaign_discount_type'] ) : 'percent'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
                $dtype = in_array( $dtype, array( 'percent', 'fixed' ), true ) ? $dtype : 'percent';

                $amount = isset( $_POST['virgol_campaign_amount'] ) ? max( 0.0, (float) wp_unslash( (string) $_POST['virgol_campaign_amount'] ) ) : 0.0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

                $start_ts = isset( $_POST['virgol_campaign_start'] ) ? strtotime( (string) $_POST['virgol_campaign_start'] ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- input interpreted as UTC.
                $end_ts   = isset( $_POST['virgol_campaign_end'] ) ? strtotime( (string) $_POST['virgol_campaign_end'] ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Missing

                update_post_meta( $post_id, self::META_TARGET_TYPE, $type );
                update_post_meta( $post_id, self::META_TARGETS, $targets );
                update_post_meta( $post_id, self::META_DISCOUNT_TYPE, $dtype );
                update_post_meta( $post_id, self::META_AMOUNT, (string) $amount );
                update_post_meta( $post_id, self::META_START, false !== $start_ts ? gmdate( 'Y-m-d H:i:s', $start_ts ) : '' );
                update_post_meta( $post_id, self::META_END, false !== $end_ts ? gmdate( 'Y-m-d H:i:s', $end_ts ) : '' );
                update_post_meta( $post_id, self::META_PRIORITY, (string) max( 0, isset( $_POST['virgol_campaign_priority'] ) ? (int) $_POST['virgol_campaign_priority'] : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
                update_post_meta( $post_id, self::META_BADGE, isset( $_POST['virgol_campaign_badge'] ) ? sanitize_text_field( (string) $_POST['virgol_campaign_badge'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
                update_post_meta( $post_id, self::META_FLASH, ! empty( $_POST['virgol_campaign_flash'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        }

        /**
         * Normalized campaign row.
         *
         * @param int $post_id Campaign post id.
         * @return array<string, mixed>
         */
        public static function campaign_row( int $post_id ): array {
                $start = (string) get_post_meta( $post_id, self::META_START, true );
                $end   = (string) get_post_meta( $post_id, self::META_END, true );

                return array(
                        'id'            => $post_id,
                        'title'         => (string) ( get_post( $post_id )->post_title ?? '' ),
                        'target_type'   => (string) ( get_post_meta( $post_id, self::META_TARGET_TYPE, true ) ?: 'all' ),
                        'targets'       => array_map( 'absint', (array) get_post_meta( $post_id, self::META_TARGETS, true ) ),
                        'discount_type' => (string) ( get_post_meta( $post_id, self::META_DISCOUNT_TYPE, true ) ?: 'percent' ),
                        'amount'        => (float) get_post_meta( $post_id, self::META_AMOUNT, true ),
                        'start'         => '' !== $start ? (int) strtotime( $start . ' UTC' ) : 0,
                        'end'           => '' !== $end ? (int) strtotime( $end . ' UTC' ) : 0,
                        'priority'      => (int) get_post_meta( $post_id, self::META_PRIORITY, true ),
                        'badge'         => (string) get_post_meta( $post_id, self::META_BADGE, true ),
                        'flash'         => (bool) get_post_meta( $post_id, self::META_FLASH, true ),
                );
        }

        /**
         * Active campaigns covering "now", ordered by priority (highest first).
         *
         * @param int|null $now UTC timestamp override (tests/diagnostics).
         * @return array<int, array<string, mixed>>
         */
        public static function active_campaigns( ?int $now = null ): array {
                $now = null !== $now ? $now : self::now();

                $posts = get_posts(
                        array(
                                'post_type'        => self::POST_TYPE,
                                'post_status'      => 'publish',
                                'numberposts'      => -1,
                                'suppress_filters' => false,
                        )
                );

                $rows = array();

                foreach ( (array) $posts as $post ) {
                        $id = (int) ( is_object( $post ) ? ( $post->ID ?? 0 ) : $post );

                        if ( $id < 1 ) {
                                continue;
                        }

                        $row = self::campaign_row( $id );

                        // Window: start <= now <= end (open bounds tolerated when unset).
                        if ( $row['start'] > 0 && $now < $row['start'] ) {
                                continue;
                        }

                        if ( $row['end'] > 0 && $now > $row['end'] ) {
                                continue;
                        }

                        $rows[] = $row;
                }

                usort(
                        $rows,
                        static fn ( array $a, array $b ): int => ( $b['priority'] <=> $a['priority'] ) ?: ( $b['id'] <=> $a['id'] )
                );

                return $rows;
        }

        /**
         * Category ids of a product (official term API; filter for headless use).
         *
         * @param int $product_id Product id.
         * @return array<int, int>
         */
        public static function product_category_ids( int $product_id ): array {
                /**
                 * Pre-resolve product categories (tests/headless inject here).
                 *
                 * @param array<int, int>|null $ids        Null = resolve from terms.
                 * @param int                  $product_id Product.
                 */
                $pre = apply_filters( 'virgol/campaign/product_category_ids', null, $product_id );

                if ( is_array( $pre ) ) {
                        return array_map( 'absint', $pre );
                }

                if ( ! function_exists( 'wp_get_post_terms' ) ) {
                        return array();
                }

                $terms = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );

                if ( is_wp_error( $terms ) ) {
                        return array();
                }

                return array_map( 'absint', (array) $terms );
        }

        /**
         * Whether a campaign row covers a product.
         *
         * @param array<string, mixed> $row        Campaign row.
         * @param int                  $product_id Product id.
         */
        private static function covers_product( array $row, int $product_id ): bool {
                $targets = array_map( 'absint', (array) $row['targets'] );

                return match ( (string) $row['target_type'] ) {
                        'products'   => in_array( $product_id, $targets, true ),
                        'categories' => ! empty( array_intersect( $targets, self::product_category_ids( $product_id ) ) ),
                        default      => true, // 'all'.
                };
        }

        /**
         * Highest-priority active campaign covering the product (direct target
         * or its categories), or null.
         *
         * @param int      $product_id Product id.
         * @param int|null $now        UTC timestamp override.
         * @return array<string, mixed>|null
         */
        public static function best_for_product( int $product_id, ?int $now = null ): ?array {
                if ( $product_id < 1 ) {
                        return null;
                }

                foreach ( self::active_campaigns( $now ) as $row ) {
                        if ( self::covers_product( $row, $product_id ) ) {
                                return $row;
                        }
                }

                return null;
        }

        /**
         * Default badge resolver for `virgol/campaign/badge_for_product`.
         *
         * @param array<string, mixed>|null $badge      Incoming badge (null default).
         * @param int                       $product_id Product id.
         * @return array<string, mixed>|null
         */
        public function badge_for_product( $badge, int $product_id = 0 ) {
                if ( null !== $badge || $product_id < 1 ) {
                        return $badge;
                }

                $row = self::best_for_product( $product_id );

                if ( null === $row ) {
                        return null;
                }

                $label = (string) $row['badge'];

                if ( '' === $label ) {
                        $label = 'percent' === $row['discount_type']
                                ? sprintf( __( '٪%s تخفیف', 'virgol-modules' ), self::fa_int( (int) $row['amount'] ) )
                                : sprintf( __( 'تا %s تخفیف', 'virgol-modules' ), \VIRGOL\Core\Localization\Jalali::money( (float) $row['amount'], 'تومان' ) );
                }

                return array(
                        'campaign_id' => (int) $row['id'],
                        'label'       => $label,
                        'ends_at'     => (int) $row['end'],
                        'flash'       => (bool) $row['flash'],
                        'timer'       => self::timer_html( (int) $row['end'] ),
                );
        }

        /**
         * Countdown renderer: markup-only span driven by data-ends (ISO8601 UTC);
         * the child theme JS (virgol-frontend.js) animates it — this module never
         * touches WooCommerce pricing or its own timers.
         *
         * @param int|null $ends_at UTC timestamp.
         */
        public static function timer_html( ?int $ends_at ): string {
                if ( null === $ends_at || $ends_at < 1 ) {
                        return '';
                }

                return '<span class="vgl-campaign-timer" data-ends="' . esc_attr( gmdate( 'c', $ends_at ) ) . '"></span>';
        }

        /**
         * REST: active campaigns summary (public).
         *
         * @param \WP_REST_Request $request Request.
         */
        public function rest_active_campaigns( \WP_REST_Request $request ): array {
                unset( $request );

                $out = array();

                foreach ( self::active_campaigns() as $row ) {
                        $out[] = array(
                                'id'            => (int) $row['id'],
                                'title'         => (string) $row['title'],
                                'discount_type' => (string) $row['discount_type'],
                                'amount'        => (float) $row['amount'],
                                'priority'      => (int) $row['priority'],
                                'badge'         => (string) $row['badge'],
                                'flash'         => (bool) $row['flash'],
                                'start_iso'     => $row['start'] > 0 ? gmdate( 'c', (int) $row['start'] ) : null,
                                'ends_iso'      => $row['end'] > 0 ? gmdate( 'c', (int) $row['end'] ) : null,
                                'timer'         => self::timer_html( (int) $row['end'] ),
                        );
                }

                return rest_ensure_response(
                        array(
                                'now'       => gmdate( 'c', self::now() ),
                                'campaigns' => $out,
                        )
                );
        }

        /**
         * REST: campaign badge/timer for one product (public).
         *
         * @param \WP_REST_Request $request Request.
         */
        public function rest_for_product( \WP_REST_Request $request ): array {
                $product_id = (int) $request->get_param( 'id' );
                $badge      = self::best_for_product( $product_id );

                $payload = null;

                if ( null !== $badge ) {
                        $payload = array(
                                'campaign_id' => (int) $badge['id'],
                                'label'       => (string) ( '' !== $badge['badge'] ? $badge['badge'] : '' ),
                                'ends_at'     => (int) $badge['end'],
                                'flash'       => (bool) $badge['flash'],
                                'timer'       => self::timer_html( (int) $badge['end'] ),
                        );
                }

                return rest_ensure_response(
                        array(
                                'product_id' => $product_id,
                                'badge'      => $payload,
                        )
                );
        }

        /**
         * Persian digit helper (delegates to the shared fa-number helper).
         *
         * @param int $n Number.
         */
        private static function fa_int( int $n ): string {
                $text = (string) $n;

                return function_exists( 'virgol_fa_number' ) ? virgol_fa_number( $text ) : $text;
        }

        /**
         * Sanitizes the REST/meta targets array (absint, deduped).
         *
         * @param mixed $value Raw targets.
         * @return array<int, int>
         */
        public function sanitize_targets_meta( $value ): array {
                $out = array();

                foreach ( (array) $value as $tid ) {
                        $tid = absint( $tid );

                        if ( $tid > 0 && ! in_array( $tid, $out, true ) ) {
                                $out[] = $tid;
                        }
                }

                return $out;
        }
}
