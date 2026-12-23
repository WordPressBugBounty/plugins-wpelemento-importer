<?php
add_action('admin_notices', 'premium_upsell_banner_admin_notice');
function premium_upsell_banner_admin_notice() {
    $theme = wp_get_theme();
    $theme_author = $theme->get('Author');

    $upsell_banner_html = '';
    if ( $theme_author == 'wpelemento' && ! wpei_upsell_banner_is_dismissed() ) {
        $upsell_banner_html = premium_upsell_banner_notice_html();

        if ($upsell_banner_html != '') { ?>
            <div class="upsell-notice notice" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wpei_dismiss_upsell_banner' ) ); ?>">
                <button type="button" class="wpei-upsell-close" aria-label="<?php esc_attr_e( 'Dismiss this notice', 'wpelemento-importer' ); ?>" title="<?php esc_attr_e( 'Dismiss', 'wpelemento-importer' ); ?>">&times;</button>
                <?php echo $upsell_banner_html; ?>
            </div>
        <?php }
    } ?>

<?php }

// How long the banner stays hidden for a user after they close it.
define( 'WPEI_UPSELL_DISMISS_DURATION', 7 * DAY_IN_SECONDS );

function wpei_upsell_banner_is_dismissed() {
    $dismissed_at = (int) get_user_meta( get_current_user_id(), 'wpei_upsell_banner_dismissed', true );
    return $dismissed_at && ( time() - $dismissed_at ) < WPEI_UPSELL_DISMISS_DURATION;
}

add_action( 'wp_ajax_wpei_dismiss_upsell_banner', 'wpei_dismiss_upsell_banner' );
function wpei_dismiss_upsell_banner() {
    check_ajax_referer( 'wpei_dismiss_upsell_banner', 'nonce' );
    update_user_meta( get_current_user_id(), 'wpei_upsell_banner_dismissed', time() );
    wp_send_json_success();
}

// Own close button: WordPress's default dismiss icon is tiny, sits on top of the banner
// image, and is not added at all on some Elementor admin pages.
add_action( 'admin_footer', 'wpei_upsell_banner_close_script' );
function wpei_upsell_banner_close_script() { ?>
    <script>
    jQuery( function ( $ ) {
        $( document ).on( 'click', '.upsell-notice .wpei-upsell-close', function () {
            var $notice = $( this ).closest( '.upsell-notice' );
            $.post( ajaxurl, { action: 'wpei_dismiss_upsell_banner', nonce: $notice.data( 'nonce' ) } );
            $notice.fadeOut( 200, function () { $notice.remove(); } );
        } );
    } );
    </script>
<?php }

function premium_upsell_banner_notice_html(){

    $transient_key = 'wpel_upsell_banner_' . md5(wp_get_theme()->get('TextDomain'));
    $cached_html = get_transient($transient_key);
    if (false !== $cached_html) {
        return $cached_html;
    }

    $endpoint = WPELEMENTO_CATALOG_API . 'get_elemento_premium_theme_details';
    $body = ['theme_text_domain' => wp_get_theme()->get('TextDomain') ];
    $body = wp_json_encode($body);
    $options = ['timeout' => 20, 'body' => $body, 'headers' => ['Content-Type' => 'application/json', ]];
    $response = wp_remote_post($endpoint, $options);

    $html = '';

    if (!is_wp_error($response)) {

        $response_body = wp_remote_retrieve_body($response);
        $response_body = json_decode($response_body);
        $currency_symbol = isset($response_body->currency_symbol) ? $response_body->currency_symbol : '';

        if (is_object($response_body) && !empty($response_body->data) && is_array($response_body->data) && isset($response_body->data[0]->permalink)) {
            $product_data = $response_body->data[0];

            $product_title = isset($product_data->title) ? esc_html($product_data->title) : '';
            $product_price = isset($product_data->price) ? $product_data->price : '';
            $product_permalink = $product_data->permalink;

            $final_price = esc_html($currency_symbol.''.$product_price);

            $html .= '<section class="ele-banner-main">
                <div class="ele-banner-main-content">
                    <h3 class="ele-banner-heading">Upgrade to Premium | Get 25% OFF</h3>
                    <p class="ele-banner-para">Try Our '.$product_title.' & Explore Some Additional Features At Just '.$final_price.' Use Coupon "<span class="ele-banner-coupon-code">SPOOKY25</span>"</p>
                    <div class="ele-banner-button">
                        <a class="ele-banner-pre-btn ele-premium" target="_blank" href="'.esc_url($product_permalink).'">Get Premium</a>
                        <a class="ele-banner-pre-btn ele-explore" target="_blank" href="'.esc_url(admin_url('admin.php?page=elemento-templates')).'">Explore More Templates</a>
                    </div>
                </div>
            </section>';
        }
    }

    // Cache successful lookups longer than empty/failed ones so a transient outage self-heals quickly.
    set_transient($transient_key, $html, $html !== '' ? 12 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS);

    return $html;

}

function enqueue_custom_admin_notice_styles() {
    wp_enqueue_style('custom-admin-notice-style', EDI_URL . 'assets/css/admin-notice-style.css', array(), EDI_VERSION);
    wp_enqueue_style('custom-font-notice-style', 'https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap');
}
add_action('admin_enqueue_scripts', 'enqueue_custom_admin_notice_styles');