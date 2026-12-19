<?php
/**
 * VIRGOL Visual Builder - virgol_template CPT (VGL-019).
 *
 * Stores template JSON in post meta `_virgol_tree`; WP revisions keep the
 * save history (VGL-023 server side). Templates never enter public permalinks.
 *
 * @package VIRGOL\VisualBuilder\PostType
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Template custom post type.
 */
final class TemplateCPT {

        /**
         * Post type slug.
         */
        public const SLUG = 'virgol_template';

        /**
         * Tree meta key.
         */
        public const META_TREE = '_virgol_tree';

        /**
         * Conditions meta key.
         */
        public const META_CONDITIONS = '_virgol_conditions';

        /**
         * Registers the CPT.
         */
        public function register(): void {
                register_post_type(
                        self::SLUG,
                        array(
                                'labels'          => array(
                                        'name'          => __( 'VIRGOL Templates', 'virgol-visual-builder' ),
                                        'singular_name' => __( 'VIRGOL Template', 'virgol-visual-builder' ),
                                        'add_new_item'  => __( 'Add template', 'virgol-visual-builder' ),
                                        'edit_item'     => __( 'Edit template', 'virgol-visual-builder' ),
                                ),
                                'public'          => false,
                                'show_ui'         => true,
                                'show_in_menu'    => false, // Managed inside the VIRGOL admin.
                                'capability_type' => 'page',
                                'map_meta_cap'    => true,
                                'supports'        => array( 'title', 'revisions', 'custom-fields' ),
                                'rewrite'         => false,
                                'query_var'       => false,
                                'delete_with_user' => false,
                        )
                );
        }

        /**
         * Saves (creates/updates) a template with validated tree + conditions.
         *
         * @param int                      $id         Template id (0 = create).
         * @param string                   $title      Title.
         * @param array<string, mixed>     $tree       Validated tree.
         * @param array<string, mixed>     $conditions Conditions list.
         * @param string                   $status     publish|draft.
         * @return int|\WP_Error Template id or error.
         */
        public function save( int $id, string $title, array $tree, array $conditions, string $status = 'publish' ) {
                $title = trim( $title );

                if ( '' === $title ) {
                        return new \WP_Error( 'virgol_vb_title_required', __( 'Template title is required.', 'virgol-visual-builder' ), array( 'status' => 400 ) );
                }

                $status = in_array( $status, array( 'publish', 'draft' ), true ) ? $status : 'publish';

                if ( $id > 0 && get_post( $id ) ) {
                        if ( self::SLUG !== get_post_type( $id ) ) {
                                return new \WP_Error( 'virgol_vb_not_template', __( 'Post is not a VIRGOL template.', 'virgol-visual-builder' ), array( 'status' => 400 ) );
                        }

                        $result = wp_update_post(
                                array(
                                        'ID'         => $id,
                                        'post_title' => $title,
                                        'post_status' => $status,
                                ),
                                true
                        );
                } else {
                        $id = (int) wp_insert_post(
                                array(
                                        'post_title'  => $title,
                                        'post_status' => $status,
                                        'post_type'   => self::SLUG,
                                ),
                                true
                        );
                }

                if ( is_wp_error( $id ) || $id < 1 ) {
                        return new \WP_Error( 'virgol_vb_save_failed', __( 'Template could not be saved.', 'virgol-visual-builder' ), array( 'status' => 500 ) );
                }

                // JSON_UNESCAPED_UNICODE is REQUIRED: WP core wp_unslash()es meta
                // values on write, which strips the backslash of every \uXXXX
                // escape and corrupts Persian text. Literal UTF-8 contains no
                // backslashes and survives the meta pipeline intact.
                update_post_meta( $id, self::META_TREE, wp_json_encode( $tree, JSON_UNESCAPED_UNICODE ) );
                update_post_meta( $id, self::META_CONDITIONS, wp_json_encode( array_values( $conditions ), JSON_UNESCAPED_UNICODE ) );

                return $id;
        }

        /**
         * Loads a template document.
         *
         * @param int $id Template id.
         * @return array<string, mixed>|null
         */
        public function load( int $id ): ?array {
                $post = get_post( $id );

                if ( ! $post || self::SLUG !== $post->post_type ) {
                        return null;
                }

                $tree       = (string) get_post_meta( $id, self::META_TREE, true );
                $conditions = (string) get_post_meta( $id, self::META_CONDITIONS, true );

                return array(
                        'id'         => $id,
                        'title'      => (string) $post->post_title,
                        'status'     => (string) $post->post_status,
                        'updated_at' => (string) $post->post_modified_gmt,
                        'tree'       => json_decode( $tree, true ) ?: array(),
                        'conditions' => json_decode( $conditions, true ) ?: array(),
                );
        }

        /**
         * Template titles for the editor selector.
         *
         * @return array<int, array<string, mixed>>
         */
        public function list_templates(): array {
                $query = get_posts(
                        array(
                                'post_type'      => self::SLUG,
                                'posts_per_page' => 100,
                                'orderby'        => 'modified',
                                'order'          => 'DESC',
                        )
                );

                $out = array();

                foreach ( $query as $post ) {
                        $out[] = array(
                                'id'      => (int) $post->ID,
                                'title'   => (string) $post->post_title,
                                'status'  => (string) $post->post_status,
                        );
                }

                return $out;
        }

        /**
         * Registers hooks.
         */
        public static function init_hooks(): void {
                add_action( 'init', array( self::class, 'register_cpt' ) );
        }

        /**
         * init callback registering the CPT.
         */
        public static function register_cpt(): void {
                ( new self() )->register();
        }
}
