<?php
add_action( 'elementor/editor/after_enqueue_scripts', 'wp_elemento_templates_enqueue_scripts' );
function wp_elemento_templates_enqueue_scripts() {
    wp_register_script(
        'elemento-modal-templates-script',
        EDI_URL . 'assets/js/modal-script.js',
        array('jquery'),
        EDI_VERSION
    );

    wp_localize_script('elemento-modal-templates-script', 'modal_templates_script',[
        'ajaxurl' => admin_url( 'admin-ajax.php' ),
        'wpnonce' => wp_create_nonce( 'wpel_modal_nonce' )
    ]);

    wp_enqueue_script('elemento-modal-templates-script');

    if ( did_action('elementor/loaded') ) {
        if (isset($_GET['elementor-preview']) || \Elementor\Plugin::$instance->editor->is_edit_mode()) {
            wp_enqueue_style('wpel-elementor-editor-styles', EDI_URL . 'assets/css/wpel-elementor-editor-styles.css', array(), time());
        }
    }
}

function get_collections() {
    if ( ! check_ajax_referer( 'wpel_modal_nonce', 'wpnonce', false ) || ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( array( 'collections' => [], 'code' => 403, 'msg' => 'Insufficient permissions.' ) );
    }

    $response_body = wpei_catalog_request( 'getCollections' );

    // If no catalogue server answered, send an empty list so the popup still opens and shows its themes.
    $collections = array();
    if ( isset( $response_body->data ) && is_array( $response_body->data ) ) {
        $collections = $response_body->data;
    }

    wp_send_json_success(
        array(
            'collections' => $collections,
            'code'  => 200,
            'msg'   => $collections ? 'Collections Fetched' : 'Collections unavailable'
        )
    );
}

add_action('wp_ajax_get_collections','get_collections');

function get_filtered_products() {
    if ( ! check_ajax_referer( 'wpel_modal_nonce', 'wpnonce', false ) || ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( array( 'products' => [], 'code' => 403, 'msg' => 'Insufficient permissions.' ) );
    }

    $handle = isset($_POST['handle']) ? sanitize_text_field( wp_unslash( $_POST['handle'] ) ) : '';
    $collectionIds = isset($_POST['collectionIds']) && is_array($_POST['collectionIds']) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['collectionIds'] ) ) : '';
    $page = isset($_POST['page']) ? absint( $_POST['page'] ) : 0;

    $response_body = wpei_catalog_request( 'getFilteredProductsModal', array(
        'productHandle' => $handle,
        'paginationParams' => array(
            "page" => $page,
            "size" => 24
        ),
        "collectionIds" => $collectionIds
    ) );

    if ( ! is_object( $response_body ) ) {
        wp_send_json_error(
            array(
                'products' => [],
                'code'  => 100,
                'msg' => "Something went wrong!"
            )
        );

    } else {

        $products = array();
        if (isset($response_body->data) && isset($response_body->data->products)) {
            $products = $response_body->data->products;
        }

        $totalCount = isset($response_body->data->totalCount) ? $response_body->data->totalCount : 0;
        $paginationParams = isset($response_body->data->paginationParams) ? $response_body->data->paginationParams : '';

        wp_send_json_success(
            array(
                'products' => $products,
                'pagination' => $paginationParams,
                'totalCount' => $totalCount,
                'code'  => 200,
                'msg'   => 'Products Fetched'
            )
        );
    }

    wp_die();
}

add_action('wp_ajax_get_filtered_products','get_filtered_products');