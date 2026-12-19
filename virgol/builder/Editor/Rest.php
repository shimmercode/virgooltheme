<?php
/**
 * VIRGOL Visual Builder - REST endpoints (VGL-019/020/023/024).
 *
 * Namespace virgol/v1/builder/* - permission callbacks use the Core
 * capability (PermissionManager), rate limiting via the Core RateLimiter.
 *
 * @package VIRGOL\VisualBuilder\Editor
 */

declare( strict_types = 1 );

namespace VIRGOL\VisualBuilder\Editor;

use VIRGOL\VisualBuilder\PostType\Conditions;
use VIRGOL\VisualBuilder\PostType\TemplateCPT;
use VIRGOL\VisualBuilder\Render\Renderer;
use VIRGOL\VisualBuilder\Schema\ComponentRegistry;
use VIRGOL\VisualBuilder\Schema\SchemaValidator;

defined( 'ABSPATH' ) || exit;

/**
 * Builder REST API.
 */
final class Rest {

        /**
         * Component registry.
         *
         * @var ComponentRegistry
         */
        private ComponentRegistry $registry;

        /**
         * Validator.
         *
         * @var SchemaValidator
         */
        private SchemaValidator $validator;

        /**
         * Renderer.
         *
         * @var Renderer
         */
        private Renderer $renderer;

        /**
         * Conditions.
         *
         * @var Conditions
         */
        private Conditions $conditions;

        /**
         * CPT.
         *
         * @var TemplateCPT
         */
        private TemplateCPT $cpt;

        /**
         * Constructor.
         *
         * @param ComponentRegistry $registry  Registry.
         * @param SchemaValidator   $validator Validator.
         * @param Renderer          $renderer  Renderer.
         * @param Conditions        $conditions Conditions.
         */
        public function __construct( ComponentRegistry $registry, SchemaValidator $validator, Renderer $renderer, Conditions $conditions ) {
                $this->registry   = $registry;
                $this->validator  = $validator;
                $this->renderer   = $renderer;
                $this->conditions = $conditions;
                $this->cpt        = new TemplateCPT();
        }

        /**
         * Registers hooks.
         */
        public function register(): void {
                add_action( 'rest_api_init', array( $this, 'routes' ) );
        }

        /**
         * Route registration.
         */
        public function routes(): void {
                register_rest_route(
                        'virgol/v1',
                        '/builder/components',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => array( $this, 'can_build' ),
                                // Non-static closure: $this binding required (static fn fatals).
                                'callback'            => fn () => rest_ensure_response( array( 'components' => $this->registry->catalog() ) ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/builder/templates',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => array( $this, 'can_build' ),
                                // Non-static closure: $this binding required (static fn fatals).
                                'callback'            => fn () => rest_ensure_response( array( 'templates' => $this->cpt->list_templates() ) ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/builder/template/(?P<id>\d+)',
                        array(
                                'methods'             => 'GET',
                                'permission_callback' => array( $this, 'can_build' ),
                                'callback'            => array( $this, 'get_template' ),
                                'args'                => array(
                                        'id' => array( 'validate_callback' => static fn ( $param ) => (int) $param > 0 ),
                                ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/builder/save',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => array( $this, 'can_build' ),
                                'callback'            => array( $this, 'save' ),
                                'args'                => array(
                                        'id'      => array( 'default' => 0 ),
                                        'title'   => array( 'required' => true, 'type' => 'string' ),
                                        'tree'    => array( 'required' => true, 'type' => 'object' ),
                                        'conditions' => array( 'default' => array(), 'type' => 'array' ),
                                        'status'  => array( 'default' => 'publish', 'type' => 'string' ),
                                ),
                        )
                );

                register_rest_route(
                        'virgol/v1',
                        '/builder/preview',
                        array(
                                'methods'             => 'POST',
                                'permission_callback' => array( $this, 'can_build' ),
                                'callback'            => array( $this, 'preview' ),
                                'args'                => array(
                                        'tree' => array( 'required' => true, 'type' => 'object' ),
                                ),
                        )
                );
        }

        /**
         * Capability check (Core capability).
         */
        public function can_build(): bool {
                if ( function_exists( 'virgol' ) ) {
                        try {
                                return virgol()->permissions()->can();
                        } catch ( \Throwable $e ) { // Fall through.
                        }
                }

                return current_user_can( 'manage_options' );
        }

        /**
         * GET template.
         *
         * @param \WP_REST_Request $request Request.
         */
        public function get_template( \WP_REST_Request $request ) {
                $doc = $this->cpt->load( (int) $request['id'] );

                if ( null === $doc ) {
                        return new \WP_Error( 'virgol_vb_not_found', __( 'Template not found.', 'virgol-visual-builder' ), array( 'status' => 404 ) );
                }

                return rest_ensure_response( array( 'template' => $doc ) );
        }

        /**
         * POST save (validated, fail-closed).
         *
         * @param \WP_REST_Request $request Request.
         */
        public function save( \WP_REST_Request $request ) {
                $validation = $this->validator->validate( $request->get_param( 'tree' ) );

                if ( ! $validation['valid'] ) {
                        return new \WP_Error(
                                'virgol_vb_invalid_tree',
                                sprintf( '%s: %s', __( 'Invalid template tree.', 'virgol-visual-builder' ), implode( '; ', $validation['errors'] ) ),
                                array( 'status' => 400, 'errors' => $validation['errors'] )
                        );
                }

                $conditions = $this->conditions->sanitize( $request->get_param( 'conditions' ) );
                $id         = $this->cpt->save(
                        (int) $request->get_param( 'id' ),
                        (string) $request->get_param( 'title' ),
                        $validation['tree'],
                        $conditions,
                        (string) $request->get_param( 'status' )
                );

                if ( is_wp_error( $id ) ) {
                        return $id;
                }

                $doc = $this->cpt->load( $id );

                /**
                 * Fires after a template save.
                 *
                 * @param int   $id  Template id.
                 * @param array $doc Template document.
                 */
                do_action( 'virgol/builder/template_saved', $id, $doc );

                return rest_ensure_response( array( 'template' => $doc ) );
        }

        /**
         * POST preview (server render inside editor iframe).
         *
         * @param \WP_REST_Request $request Request.
         */
        public function preview( \WP_REST_Request $request ) {
                $validation = $this->validator->validate( $request->get_param( 'tree' ) );

                if ( ! $validation['valid'] ) {
                        return new \WP_Error( 'virgol_vb_invalid_tree', __( 'Invalid template tree.', 'virgol-visual-builder' ), array( 'status' => 400 ) );
                }

                $html = $this->renderer->render_tree( $validation['tree'] );

                return rest_ensure_response( array( 'html' => $html ) );
        }
}
