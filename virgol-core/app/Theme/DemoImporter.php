<?php
/**
 * VIRGOL — Demo content importer.
 *
 * One-click demo storefront for new installs: Persian product categories,
 * simple + variable demo products with generated placeholder imagery,
 * a Motion Slider and demo widgets. Fully idempotent, clearly tagged
 * (_virgol_demo meta) and removable — demo content never mixes with
 * real customer data.
 *
 * @package VIRGOL\Core\Theme
 */

declare( strict_types = 1 );

namespace VIRGOL\Core\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Demo importer.
 */
final class DemoImporter {

        /**
         * Demo tag meta key (every demo post carries it).
         */
        public const TAG = '_virgol_demo';

        /**
         * Demo catalog: title, category slug, price, sale, type.
         *
         * @return array<int, array<string, mixed>>
         */
        private function catalog(): array {
                return array(
                        array( 'title' => 'گوشی موبایل سامسونگ Galaxy A55', 'cat' => 'mobile', 'price' => 18500000, 'sale' => 16900000, 'type' => 'simple', 'hue' => 222 ),
                        array( 'title' => 'گوشی شیائومی Redmi Note 13', 'cat' => 'mobile', 'price' => 9800000, 'sale' => 8450000, 'type' => 'simple', 'hue' => 150 ),
                        array( 'title' => 'گوشی تاچ‌اسکرین ویروگل Pro', 'cat' => 'mobile', 'price' => 24000000, 'sale' => 0, 'type' => 'simple', 'hue' => 268 ),
                        array( 'title' => 'لپ‌تاپ ایسوس VivoBook 15', 'cat' => 'laptop', 'price' => 32000000, 'sale' => 28900000, 'type' => 'simple', 'hue' => 205 ),
                        array( 'title' => 'لپ‌تاپ لنوو IdeaPad 3', 'cat' => 'laptop', 'price' => 27500000, 'sale' => 0, 'type' => 'simple', 'hue' => 220 ),
                        array( 'title' => 'هدفون سونی WH-1000XM5', 'cat' => 'audio', 'price' => 14200000, 'sale' => 12900000, 'type' => 'simple', 'hue' => 260 ),
                        array( 'title' => 'هدفون بلوتوث انکر Soundcore', 'cat' => 'audio', 'price' => 4650000, 'sale' => 0, 'type' => 'simple', 'hue' => 190 ),
                        array( 'title' => 'ساعت هوشمند اپل Watch SE', 'cat' => 'watch', 'price' => 13800000, 'sale' => 12400000, 'type' => 'simple', 'hue' => 340 ),
                        array( 'title' => 'ساعت هوشمند شیائومی Mi Band 8', 'cat' => 'watch', 'price' => 2350000, 'sale' => 0, 'type' => 'simple', 'hue' => 320 ),
                        array( 'title' => 'تی‌شرت ویروگل — طرح کلاسیک', 'cat' => 'fashion', 'price' => 890000, 'sale' => 0, 'type' => 'variable', 'hue' => 215 ),
                );
        }

        /**
         * Demo categories: slug → label.
         *
         * @return array<string, string>
         */
        private function categories(): array {
                return array(
                        'mobile'  => 'موبایل و تبلت',
                        'laptop'  => 'لپ‌تاپ و کامپیوتر',
                        'audio'   => 'صوتی و هدفون',
                        'watch'   => 'ساعت هوشمند',
                        'fashion' => 'مد و پوشاک',
                );
        }

        /**
         * Handles the import request (admin-post; nonce + capability checked).
         */
        public static function handle_import(): void {
                if ( ! current_user_can( 'manage_options' ) ) {
                        wp_die( 'دسترسی مجاز نیست.', 403 );
                }

                check_admin_referer( 'virgol_demo_import' );

                $imported = ( new self() )->run();
                $count    = count( $imported['products'] ?? array() );

                wp_safe_redirect( add_query_arg( array( 'page' => 'virgol', 'virgol-demo' => 'imported', 'n' => $count ), admin_url( 'admin.php' ) ) );
                exit;
        }

        /**
         * Handles the demo purge request.
         */
        public static function handle_purge(): void {
                if ( ! current_user_can( 'manage_options' ) ) {
                        wp_die( 'دسترسی مجاز نیست.', 403 );
                }

                check_admin_referer( 'virgol_demo_purge' );

                ( new self() )->remove();
                wp_safe_redirect( add_query_arg( array( 'page' => 'virgol', 'virgol-demo' => 'purged' ), admin_url( 'admin.php' ) ) );
                exit;
        }

        /**
         * Runs the import. Idempotent: existing demo items are skipped.
         *
         * @return array{products: array<int, int>, cats: int, slider: int}
         */
        public function run(): array {
                require_once ABSPATH . 'wp-admin/includes/image.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';
                require_once ABSPATH . 'wp-admin/includes/file.php';

                $cat_ids = array();

                foreach ( $this->categories() as $slug => $label ) {
                        $existing = get_term_by( 'slug', 'virgol-' . $slug, 'product_cat' );

                        if ( $existing instanceof \WP_Term ) {
                                $cat_ids[ $slug ] = (int) $existing->term_id;
                                continue;
                        }

                        $result = wp_insert_term( $label, 'product_cat', array( 'slug' => 'virgol-' . $slug ) );

                        if ( is_wp_error( $result ) ) {
                                continue;
                        }

                        $cat_ids[ $slug ] = (int) $result['term_id'];
                }

                $product_ids = array();

                foreach ( $this->catalog() as $item ) {
                        $existing = get_posts(
                                array(
                                        'post_type'   => 'product',
                                        'post_status' => 'publish',
                                        'meta_key'    => self::TAG,
                                        'meta_value'  => $item['title'],
                                        'numberposts' => 1,
                                        'fields'      => 'ids',
                                )
                        );

                        if ( ! empty( $existing ) ) {
                                $product_ids[] = (int) $existing[0];
                                continue;
                        }

                        $product = ( 'variable' === $item['type'] )
                                ? $this->create_variable( $item, $cat_ids )
                                : $this->create_simple( $item, $cat_ids );

                        if ( $product instanceof \WC_Product ) {
                                $product_ids[] = (int) $product->get_id();
                        }
                }

                $slider_id = $this->create_slider();

                return array(
                        'products' => $product_ids,
                        'cats'     => count( $cat_ids ),
                        'slider'   => $slider_id,
                );
        }

        /**
         * Removes every demo item (posts + terms tagged by the importer).
         */
        public function remove(): void {
                $posts = get_posts(
                        array(
                                'post_type'   => array( 'product', 'virgol_slider', 'attachment' ),
                                'post_status' => 'any',
                                'meta_key'    => self::TAG,
                                'numberposts' => -1,
                                'fields'      => 'ids',
                        )
                );

                foreach ( $posts as $pid ) {
                        wp_delete_post( (int) $pid, true );
                }

                foreach ( array_keys( $this->categories() ) as $slug ) {
                        $term = get_term_by( 'slug', 'virgol-' . $slug, 'product_cat' );

                        if ( $term instanceof \WP_Term ) {
                                wp_delete_term( (int) $term->term_id, 'product_cat' );
                        }
                }
        }

        /**
         * Creates one simple demo product.
         *
         * @param array<string, mixed> $item    Catalog row.
         * @param array<int, int>      $cat_ids Category map.
         */
        private function create_simple( array $item, array $cat_ids ): ?\WC_Product {
                if ( ! class_exists( 'WC_Product_Simple' ) ) {
                        return null;
                }

                $product = new \WC_Product_Simple();
                $product->set_name( $item['title'] );
                $product->set_status( 'publish' );
                $product->set_regular_price( (string) $item['price'] );

                if ( ! empty( $item['sale'] ) ) {
                        $product->set_sale_price( (string) $item['sale'] );
                }

                $product->set_short_description( 'محصول نمایشی قالب ویروگل — با ضمانت اصالت و ارسال سریع.' );
                $product->set_manage_stock( true );
                $product->set_stock_quantity( 40 );
                $product->update_meta_data( self::TAG, $item['title'] );

                $cat = $item['cat'] ?? '';

                if ( isset( $cat_ids[ $cat ] ) ) {
                        $product->set_category_ids( array( $cat_ids[ $cat ] ) );
                }

                $product->save();

                $attachment_id = $this->attach_placeholder( (int) $product->get_id(), $item['title'], (int) ( $item['hue'] ?? 220 ) );

                if ( $attachment_id > 0 ) {
                        $product->set_image_id( $attachment_id );
                        $product->save();
                }

                return $product;
        }

        /**
         * Creates one variable demo product (sizes) with generated images.
         *
         * @param array<string, mixed> $item    Catalog row.
         * @param array<int, int>      $cat_ids Category map.
         */
        private function create_variable( array $item, array $cat_ids ): ?\WC_Product {
                if ( ! class_exists( 'WC_Product_Variable' ) ) {
                        return null;
                }

                $attr_label = 'اندازه';
                $attr_slug  = 'pa_vgl-size';

                // Ensure the custom attribute taxonomy exists.
                $existing_tax = wc_get_attribute_taxonomies();

                if ( ! in_array( 'vgl-size', array_column( (array) $existing_tax, 'attribute_name' ), true ) ) {
                        wc_create_attribute(
                                array(
                                        'name'         => $attr_label,
                                        'slug'         => 'vgl-size',
                                        'type'         => 'select',
                                        'order_by'     => 'menu_order',
                                        'has_archives' => false,
                                )
                        );
                        delete_transient( 'wc_attribute_taxonomies' );
                }

                $terms = array( 'S', 'M', 'L', 'XL' );

                foreach ( $terms as $term ) {
                        if ( ! term_exists( $term, $attr_slug ) ) {
                                wp_insert_term( $term, $attr_slug, array( 'slug' => strtolower( $term ) ) );
                        }
                }

                $product = new \WC_Product_Variable();
                $product->set_name( $item['title'] );
                $product->set_status( 'publish' );
                $product->set_short_description( 'محصول متغیر نمایشی قالب ویروگل — انتخاب اندازه در صفحه محصول.' );
                $product->update_meta_data( self::TAG, $item['title'] );

                $cat = $item['cat'] ?? '';

                if ( isset( $cat_ids[ $cat ] ) ) {
                        $product->set_category_ids( array( $cat_ids[ $cat ] ) );
                }

                $product_id = $product->save();

                $attribute = new \WC_Product_Attribute();
                $attribute->set_id( 0 );
                $attribute->set_name( $attr_slug );
                $attribute->set_options( $terms );
                $attribute->set_position( 0 );
                $attribute->set_visible( true );
                $attribute->set_variation( true );

                $product = wc_get_product( $product_id );
                $product->set_attributes( array( 'pa_vgl-size' => $attribute ) );
                $product->save();

                // Variations with ascending prices.
                $prices = array( 850000, 890000, 940000, 990000 );

                foreach ( $terms as $i => $term ) {
                        $variation = new \WC_Product_Variation();
                        $variation->set_parent_id( $product_id );
                        $variation->set_status( 'publish' );
                        $variation->set_regular_price( (string) $prices[ $i ] );
                        $variation->set_attributes( array( $attr_slug => strtolower( $term ) ) );
                        $variation->set_manage_stock( true );
                        $variation->set_stock_quantity( 25 );
                        $variation->save();

                        $attachment_id = $this->attach_placeholder( (int) $variation->get_id(), $item['title'], (int) ( $item['hue'] ?? 215 ) );

                        if ( $attachment_id > 0 ) {
                                $variation->set_image_id( $attachment_id );
                                $variation->save();
                        }
                }

                $parent_attachment = $this->attach_placeholder( (int) $product_id, $item['title'], (int) ( $item['hue'] ?? 215 ) );

                if ( $parent_attachment > 0 ) {
                        $product->set_image_id( $parent_attachment );
                        $product->save();
                }

                return wc_get_product( $product_id );
        }

        /**
         * Generates a clean gradient placeholder image (no text — Persian glyph
         * shaping is unavailable in GD) and attaches it to a product.
         *
         * @param int    $post_id Product/variation id.
         * @param string $title   Title (meta only).
         * @param int    $hue     Palette hue.
         */
        private function attach_placeholder( int $post_id, string $title, int $hue ): int {
                $upload = wp_get_upload_dir();
                $dir    = trailingslashit( $upload['basedir'] ) . 'virgol-demo';

                if ( ! is_dir( $dir ) ) {
                        wp_mkdir_p( $dir );
                }

                $file = $dir . '/virgol-demo-' . md5( $title . $hue . $post_id ) . '.jpg';

                if ( ! is_file( $file ) && function_exists( 'imagecreatetruecolor' ) ) {
                        $w   = 600;
                        $h   = 750;
                        $img = imagecreatetruecolor( $w, $h );

                        if ( false === $img ) {
                                return 0;
                        }

                        $c1 = imagecolorallocate( $img, 246, 248, 252 );
                        $c2 = $this->hsl_to_rgb( $hue, 42, 88 );

                        // Vertical gradient.
                        for ( $y = 0; $y < $h; ++$y ) {
                                $t    = $y / $h;
                                $rgb  = array(
                                        (int) round( $c1[0] + ( $c2[0] - $c1[0] ) * $t ),
                                        (int) round( $c1[1] + ( $c2[1] - $c1[1] ) * $t ),
                                        (int) round( $c1[2] + ( $c2[2] - $c1[2] ) * $t ),
                                );
                                $line = imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] );
                                imageline( $img, 0, $y, $w, $y, $line );
                        }

                        // Decorative geometry (clean, brand-like).
                        $accent = $this->hsl_to_rgb( $hue, 65, 62 );
                        $col    = imagecolorallocate( $img, $accent[0], $accent[1], $accent[2] );
                        imagefilledellipse( $img, (int) ( $w * 0.72 ), (int) ( $h * 0.3 ), 220, 220, $col );
                        $soft = $this->hsl_to_rgb( $hue, 70, 78 );
                        $col2 = imagecolorallocate( $img, $soft[0], $soft[1], $soft[2] );
                        imagefilledellipse( $img, (int) ( $w * 0.3 ), (int) ( $h * 0.72 ), 260, 260, $col2 );

                        imagejpeg( $img, $file, 88 );
                        imagedestroy( $img );
                }

                if ( ! is_file( $file ) ) {
                        return 0;
                }

                // Reuse attachment across identical product rows (idempotency).
                $existing = get_posts(
                        array(
                                'post_type'   => 'attachment',
                                'numberposts' => 1,
                                'fields'      => 'ids',
                                'meta_key'    => self::TAG,
                                'meta_value'  => 'img:' . md5( $title . $hue ),
                        )
                );

                if ( ! empty( $existing ) ) {
                        return (int) $existing[0];
                }

                $attachment = array(
                        'post_mime_type' => 'image/jpeg',
                        'post_title'     => sanitize_text_field( $title ),
                        'post_status'    => 'inherit',
                );

                $att_id = wp_insert_attachment( $attachment, $file );

                if ( is_wp_error( $att_id ) || 0 === (int) $att_id ) {
                        return 0;
                }

                wp_update_attachment_metadata( (int) $att_id, wp_generate_attachment_metadata( (int) $att_id, $file ) );
                update_post_meta( (int) $att_id, self::TAG, 'img:' . md5( $title . $hue ) );

                return (int) $att_id;
        }

        /**
         * HSL → RGB helper for palette generation.
         *
         * @param int $h Hue 0-360.
         * @param int $s Saturation 0-100.
         * @param int $l Lightness 0-100.
         * @return array{0:int,1:int,2:int}
         */
        private function hsl_to_rgb( int $h, int $s, int $l ): array {
                $s /= 100;
                $l /= 100;

                $c = ( 1 - abs( 2 * $l - 1 ) ) * $s;
                $x = $c * ( 1 - abs( fmod( $h / 60, 2 ) - 1 ) );
                $m = $l - $c / 2;

                if ( $h < 60 ) {
                        $rgb = array( $c, $x, 0 );
                } elseif ( $h < 120 ) {
                        $rgb = array( $x, $c, 0 );
                } elseif ( $h < 180 ) {
                        $rgb = array( 0, $c, $x );
                } elseif ( $h < 240 ) {
                        $rgb = array( 0, $x, $c );
                } elseif ( $h < 300 ) {
                        $rgb = array( $x, 0, $c );
                } else {
                        $rgb = array( $c, 0, $x );
                }

                return array(
                        (int) round( ( $rgb[0] + $m ) * 255 ),
                        (int) round( ( $rgb[1] + $m ) * 255 ),
                        (int) round( ( $rgb[2] + $m ) * 255 ),
                );
        }

        /**
         * Creates the demo Motion Slider (3 scenes) when the slider CPT exists.
         */
        private function create_slider(): int {
                if ( ! post_type_exists( 'virgol_slider' ) ) {
                        return 0;
                }

                $existing = get_posts(
                        array(
                                'post_type'   => 'virgol_slider',
                                'post_status' => 'publish',
                                'meta_key'    => self::TAG,
                                'numberposts' => 1,
                                'fields'      => 'ids',
                        )
                );

                if ( ! empty( $existing ) ) {
                        return (int) $existing[0];
                }

                $slider_id = wp_insert_post(
                        array(
                                'post_title'   => 'اسلایدر دموی ویروگل',
                                'post_status'  => 'publish',
                                'post_type'    => 'virgol_slider',
                                'post_content' => '',
                        )
                );

                if ( is_wp_error( $slider_id ) || 0 === (int) $slider_id ) {
                        return 0;
                }

                update_post_meta( (int) $slider_id, self::TAG, 'slider' );

                // Default scene structure (schema-conformant defaults).
                if ( class_exists( 'VGL\MotionSlider\Schema\Sanitizer' ) ) {
                        $scenes = array(
                                array(
                                        'title'    => 'فروش ویژه کالای دیجیتال',
                                        'subtitle' => 'تا ۴۰٪ تخفیف روی گوشی، لپ‌تاپ و هدفون',
                                        'cta'      => 'مشاهده فروشگاه',
                                        'cta_url'  => home_url( '/shop/' ),
                                        'bg'       => '#1e1b70',
                                ),
                                array(
                                        'title'    => 'مد و پوشاک فصل جدید',
                                        'subtitle' => 'ضمانت اصالت کالا و هفت‌روز بازگشت',
                                        'cta'      => 'خرید کنید',
                                        'cta_url'  => home_url( '/shop/' ),
                                        'bg'       => '#7c1d6f',
                                ),
                                array(
                                        'title'    => 'ارسال رایگان سفارش‌ها',
                                        'subtitle' => 'برای سفارش‌های بالای ۵۰۰ هزار تومان',
                                        'cta'      => 'اطلاعات بیشتر',
                                        'cta_url'  => home_url( '/about/' ),
                                        'bg'       => '#0d3a5c',
                                ),
                        );

                        $sanitized = $scenes;

                        if ( class_exists( 'VGL\MotionSlider\Schema\Sanitizer' ) ) {
                                try {
                                        $sanitized = \VGL\MotionSlider\Schema\Sanitizer::sanitize_scenes( $scenes );
                                } catch ( \Throwable $e ) { // Sanitizer unavailable - raw structure is schema-conformant.
                                        $sanitized = $scenes;
                                }
                        }

                        try {
                                // Persist through the Motion Slider CPT writer so the
                                // storage contract (META_CONFIG + META_SCENES, JSON,
                                // sanitizer-gated) stays canonical. Writing a different
                                // meta key here leaves the demo slider empty on render.
                                if ( class_exists( 'VGL\MotionSlider\PostType\SliderCPT' ) ) {
                                        $cpt    = new \VGL\MotionSlider\PostType\SliderCPT();
                                        $config = class_exists( 'VGL\MotionSlider\Schema\Sanitizer' )
                                                ? \VGL\MotionSlider\Schema\Sanitizer::sanitize_config( array() )
                                                : array();

                                        $cpt->save_document( (int) $slider_id, $config, $sanitized );
                                } else {
                                        update_post_meta( (int) $slider_id, '_vgl_ms_scenes', $sanitized );
                                }
                        } catch ( \Throwable $e ) {
                                update_post_meta( (int) $slider_id, '_vgl_ms_scenes', $scenes );
                        }
                }

                return (int) $slider_id;
        }
}
