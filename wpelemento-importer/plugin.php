<?php
/*
  Plugin Name:       WPElemento Importer
  Plugin URI:        
  Description:       Effortlessly set up WordPress themes with WPelemento Importer. One-click demo imports, Elementor compatibility, and support for diverse themes.
  Version:           0.7.6
  Requires at least: 5.2
  Requires PHP:      7.2
  Author:            wpelemento
  Author URI:        https://www.wpelemento.com/
  License:           GPL v2 or later
  License URI:       https://www.gnu.org/licenses/gpl-2.0.html
  Text Domain:       wpelemento-importer
*/
register_activation_hook(__FILE__, 'wpelemento_importer_activate');
add_action('admin_init', 'wpelemento_importer_redirect');

function wpelemento_importer_activate() {
  add_option('wpelemento_importer_do_activation_redirect', true);
}
function wpelemento_importer_redirect() {
  if (get_option('wpelemento_importer_do_activation_redirect', false)) {
    delete_option('wpelemento_importer_do_activation_redirect');
    wp_redirect("admin.php?page=wpelementoimporter-wizard");
    exit;
  }
}

define( 'EDI_FILE', __FILE__ );
define( 'EDI_BASE', plugin_basename( EDI_FILE ) );
define( 'EDI_DIR', plugin_dir_path( EDI_FILE ) );
define( 'EDI_URL', plugins_url( '/', EDI_FILE ) );
define( 'EDI_NAME', 'WPElemento Importer' );
define( 'EDI_VERSION', '0.7.6' );
define( 'WPELEMENTO_IMPORTER_TEXT_DOMAIN', "wpelemento-importer" );

define( 'WPELEMENTO_MAIN_URL', "https://preview.wpelemento.com/" );
define( 'WPEI_SHOPIFY_LICENCE_ENDPOINT', 'https://license.wpelemento.com/api/public/' );
// Theme catalogue API (categories, theme lists, upgrade banner details). License calls stay on WPEI_SHOPIFY_LICENCE_ENDPOINT.
if ( ! defined( 'WPELEMENTO_CATALOG_API' ) ) {
	define( 'WPELEMENTO_CATALOG_API', 'https://api.wpelemento.com/api/public/' );
}

/**
 * Send a request to the theme catalogue API and return the decoded JSON object.
 *
 * The catalogue API sits behind bot protection that some web hosts cannot pass
 * (they get an HTML challenge page instead of JSON). When that happens the
 * license server is tried next, and the blocked server is skipped for 10 minutes
 * so admin pages do not wait on it every time.
 *
 * @param string $endpoint API method name, e.g. 'getCollections'.
 * @param array  $body     Request data, sent as JSON.
 * @return object|null Decoded response, or null when no server returned valid JSON.
 */
function wpei_catalog_request( $endpoint, $body = array() ) {
	$bases = apply_filters( 'wpei_catalog_api_bases', array( WPELEMENTO_CATALOG_API, WPEI_SHOPIFY_LICENCE_ENDPOINT ) );
	$bases = array_values( array_unique( array_filter( (array) $bases, 'is_string' ) ) );

	$available = array();
	foreach ( $bases as $base ) {
		if ( ! get_transient( 'wpei_api_down_' . md5( $base ) ) ) {
			$available[] = $base;
		}
	}
	if ( empty( $available ) ) {
		$available = $bases;
	}

	foreach ( $available as $base ) {
		$response = wp_remote_post( $base . rawurlencode( $endpoint ), array(
			'timeout' => 15,
			'headers' => array(
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
			'body'    => wp_json_encode( empty( $body ) ? new stdClass() : $body ),
		) );

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$data = ( 200 === $code ) ? json_decode( wp_remote_retrieve_body( $response ) ) : null;

		if ( is_object( $data ) ) {
			delete_transient( 'wpei_api_down_' . md5( $base ) );
			return $data;
		}

		// Blocked, unreachable or not JSON: remember it briefly and try the next server.
		if ( 0 === $code || 403 === $code || 429 === $code || 200 === $code ) {
			set_transient( 'wpei_api_down_' . md5( $base ), 1, 10 * MINUTE_IN_SECONDS );
		}
	}

	return null;
}

add_action( 'init', 'wpelemento_importer_enqueue_plugins_files' );
function wpelemento_importer_enqueue_plugins_files() {
  require EDI_DIR .'classes/bdi-notice.php';
  require EDI_DIR .'classes/upsell-notice.php';
  require EDI_DIR .'modal/modal.php';
  require EDI_DIR .'theme-wizard/setup-wizard-skip.php';
}
require EDI_DIR .'theme-wizard/config.php';