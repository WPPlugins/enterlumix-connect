<?php
/**
 * Plugin Name: Enterlumix Connect
 * Description: Connect your WooCommerce store to Enterlumix using a read-only REST API key.
 * Version: 1.0.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: Enterlumix
 * Author URI: https://enterlumix.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: enterlumix-connect
 */

defined( 'ABSPATH' ) || exit;

define(
    'ENTERLUMIX_CONNECT_URL',
    'https://platform.enterlumix.com/api/channels/woocommerce/pair'
);

add_action( 'admin_menu', 'enterlumix_connect_admin_menu' );

function enterlumix_connect_admin_menu() {
    add_submenu_page(
        'woocommerce',
        __( 'Enterlumix Connect', 'enterlumix-connect' ),
        __( 'Enterlumix Connect', 'enterlumix-connect' ),
        'manage_woocommerce',
        'enterlumix-connect',
        'enterlumix_connect_page'
    );
}

function enterlumix_connect_page() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_die(
            esc_html__( 'Access denied.', 'enterlumix-connect' )
        );
    }

    $notice = '';
    $error  = false;

    if ( isset( $_POST['enterlumix_action'] ) ) {
        check_admin_referer(
            'enterlumix_connect_action',
            'enterlumix_nonce'
        );

        $action = sanitize_key(
            wp_unslash( $_POST['enterlumix_action'] )
        );

        if ( 'disconnect' === $action ) {
            $result = enterlumix_connect_disconnect();
        } elseif ( 'connect' === $action ) {
            $code = isset( $_POST['enterlumix_code'] )
                ? sanitize_text_field(
                    wp_unslash( $_POST['enterlumix_code'] )
                )
                : '';

            $result = enterlumix_connect_store( $code );
        } else {
            $result = new WP_Error(
                'invalid_action',
                __( 'Invalid action.', 'enterlumix-connect' )
            );
        }

        $error  = is_wp_error( $result );
        $notice = $error
            ? $result->get_error_message()
            : $result;
    }

    $connection = get_option( 'enterlumix_connect', array() );
    ?>
    <div class="wrap">
        <h1>
            <?php esc_html_e( 'Enterlumix Connect', 'enterlumix-connect' ); ?>
        </h1>

        <?php if ( $notice ) : ?>
            <div class="notice <?php echo esc_attr( $error ? 'notice-error' : 'notice-success' ); ?> is-dismissible">
                <p><?php echo esc_html( $notice ); ?></p>
            </div>
        <?php endif; ?>

        <p>
            <?php esc_html_e(
                'Connect your WooCommerce store to your Enterlumix merchant workspace.',
                'enterlumix-connect'
            ); ?>
        </p>

        <h2>
            <?php esc_html_e( 'Connection status', 'enterlumix-connect' ); ?>
        </h2>

        <?php if ( ! empty( $connection['key_id'] ) ) : ?>
            <p>
                <strong>
                    <?php esc_html_e( 'Connected locally', 'enterlumix-connect' ); ?>
                </strong>
            </p>

            <p>
                <?php echo esc_html( $connection['store_name'] ?? '' ); ?>
            </p>

            <form method="post">
                <?php wp_nonce_field( 'enterlumix_connect_action', 'enterlumix_nonce' ); ?>
                <input type="hidden" name="enterlumix_action" value="disconnect">
                <?php submit_button(
                    __( 'Disconnect', 'enterlumix-connect' ),
                    'secondary'
                ); ?>
            </form>
        <?php else : ?>
            <p>
                <?php esc_html_e( 'Not connected', 'enterlumix-connect' ); ?>
            </p>
        <?php endif; ?>

        <h2>
            <?php esc_html_e( 'Connect your store', 'enterlumix-connect' ); ?>
        </h2>

        <p>
            <?php esc_html_e(
                'Create a connect code in Enterlumix under Sales Channels > WooCommerce.',
                'enterlumix-connect'
            ); ?>
        </p>

        <h3>
            <?php esc_html_e( 'External service and data sharing', 'enterlumix-connect' ); ?>
        </h3>

        <p>
            <?php esc_html_e(
                'When you connect, this plugin sends your connect code, store URL and a newly generated read-only WooCommerce REST API key and secret to Enterlumix.',
                'enterlumix-connect'
            ); ?>
        </p>

        <p>
            <?php esc_html_e(
                'Enterlumix uses these credentials to retrieve product and order information, including customer contact and billing information contained in orders. No connection request is sent when the plugin is activated.',
                'enterlumix-connect'
            ); ?>
        </p>

        <p>
            <a href="https://enterlumix.com/platform/legal/terms" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e( 'Terms of Service', 'enterlumix-connect' ); ?>
            </a>
            |
            <a href="https://enterlumix.com/platform/legal/privacy" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e( 'Privacy Policy', 'enterlumix-connect' ); ?>
            </a>
        </p>

        <form method="post">
            <?php wp_nonce_field( 'enterlumix_connect_action', 'enterlumix_nonce' ); ?>

            <input type="hidden" name="enterlumix_action" value="connect">

            <p>
                <label for="enterlumix_code">
                    <?php esc_html_e( 'Connect code', 'enterlumix-connect' ); ?>
                </label>
            </p>

            <input
                type="text"
                id="enterlumix_code"
                name="enterlumix_code"
                class="regular-text"
                placeholder="XXXX-XXXX-XXXX-XXXX"
                maxlength="40"
                autocomplete="off"
                required
            >

            <?php submit_button(
                __( 'Connect and authorize data access', 'enterlumix-connect' )
            ); ?>
        </form>
    </div>
    <?php
}

function enterlumix_connect_store( $code ) {
    global $wpdb;

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return new WP_Error(
            'access_denied',
            __( 'Access denied.', 'enterlumix-connect' )
        );
    }

    $code = strtoupper(
        str_replace( '-', '', trim( $code ) )
    );

    if ( ! preg_match( '/^[A-F0-9]{16}$/D', $code ) ) {
        return new WP_Error(
            'invalid_code',
            __( 'Enter a valid Enterlumix connect code.', 'enterlumix-connect' )
        );
    }

    if (
        ! function_exists( 'wc_rand_hash' )
        || ! function_exists( 'wc_api_hash' )
    ) {
        return new WP_Error(
            'woocommerce_required',
            __( 'WooCommerce must be active.', 'enterlumix-connect' )
        );
    }

    $store_url = home_url( '/' );

    if ( 'https' !== wp_parse_url( $store_url, PHP_URL_SCHEME ) ) {
        return new WP_Error(
            'https_required',
            __( 'Your WooCommerce store must use HTTPS.', 'enterlumix-connect' )
        );
    }

    $previous = get_option( 'enterlumix_connect', array() );

    $consumer_key    = 'ck_' . wc_rand_hash();
    $consumer_secret = 'cs_' . wc_rand_hash();

    // WooCommerce REST credentials must be persisted in its API key table.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- WooCommerce does not expose a public API key creation helper for this operation.
    $inserted = $wpdb->insert(
        $wpdb->prefix . 'woocommerce_api_keys',
        array(
            'user_id'         => get_current_user_id(),
            'description'     => 'Enterlumix Connect',
            'permissions'     => 'read',
            'consumer_key'    => wc_api_hash( $consumer_key ),
            'consumer_secret' => $consumer_secret,
            'truncated_key'   => substr( $consumer_key, -7 ),
        ),
        array( '%d', '%s', '%s', '%s', '%s', '%s' )
    );

    if ( false === $inserted ) {
        return new WP_Error(
            'key_creation_failed',
            __( 'Could not create a WooCommerce REST API key.', 'enterlumix-connect' )
        );
    }

    $key_id = (int) $wpdb->insert_id;

    $response = wp_remote_post(
        ENTERLUMIX_CONNECT_URL,
        array(
            'timeout'     => 60,
            'redirection' => 0,
            'sslverify'   => true,
            'headers'     => array(
                'Accept'       => 'application/json',
                'Content-Type' => 'application/json',
            ),
            'body'        => wp_json_encode(
                array(
                    'code'            => implode( '-', str_split( $code, 4 ) ),
                    'store_url'       => $store_url,
                    'consumer_key'    => $consumer_key,
                    'consumer_secret' => $consumer_secret,
                )
            ),
        )
    );

    if ( is_wp_error( $response ) ) {
        enterlumix_connect_delete_key( $key_id );

        return new WP_Error(
            'connection_failed',
            __( 'Could not confirm the connection. Create a new connect code and try again.', 'enterlumix-connect' )
        );
    }

    $status = wp_remote_retrieve_response_code( $response );
    $body   = json_decode(
        wp_remote_retrieve_body( $response ),
        true
    );

    if (
        200 !== (int) $status
        || ! is_array( $body )
        || ! isset( $body['store_name'] )
        || ! is_string( $body['store_name'] )
    ) {
        enterlumix_connect_delete_key( $key_id );

        $message = __( 'Connection failed. Create a new connect code and try again.', 'enterlumix-connect' );

        if (
            is_array( $body )
            && isset( $body['message'] )
            && is_string( $body['message'] )
        ) {
            $message = sanitize_text_field( $body['message'] );
        }

        return new WP_Error( 'pairing_failed', $message );
    }

    $connection = array(
        'key_id'       => $key_id,
        'store_name'   => sanitize_text_field( $body['store_name'] ),
        'connected_at' => gmdate( 'c' ),
    );

    update_option(
        'enterlumix_connect',
        $connection,
        false
    );

    if ( get_option( 'enterlumix_connect' ) !== $connection ) {
        enterlumix_connect_delete_key( $key_id );

        return new WP_Error(
            'save_failed',
            __( 'The connection could not be saved locally. Reconnect using a new code.', 'enterlumix-connect' )
        );
    }

    if (
        ! empty( $previous['key_id'] )
        && (int) $previous['key_id'] !== $key_id
    ) {
        if ( ! enterlumix_connect_delete_key( (int) $previous['key_id'] ) ) {
            return __(
                'Connected, but the previous API key could not be removed. Review your WooCommerce REST API keys.',
                'enterlumix-connect'
            );
        }
    }

    return __( 'WooCommerce is connected to Enterlumix.', 'enterlumix-connect' );
}

function enterlumix_connect_delete_key( $key_id ) {
    global $wpdb;

    if ( $key_id <= 0 ) {
        return false;
    }

    // Revoke the tracked credential immediately; cached results must not be used.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Immediate credential revocation requires a direct database write.
    $deleted = $wpdb->delete(
        $wpdb->prefix . 'woocommerce_api_keys',
        array(
            'key_id'      => (int) $key_id,
            'description' => 'Enterlumix Connect',
        ),
        array( '%d', '%s' )
    );

    return false !== $deleted;
}

function enterlumix_connect_disconnect() {
    $connection = get_option(
        'enterlumix_connect',
        array()
    );

    if ( ! empty( $connection['key_id'] ) ) {
        if ( ! enterlumix_connect_delete_key( (int) $connection['key_id'] ) ) {
            return new WP_Error(
                'disconnect_failed',
                __( 'The REST API key could not be removed. Please try again.', 'enterlumix-connect' )
            );
        }
    }

    delete_option( 'enterlumix_connect' );

    return __(
        'Disconnected locally. Also disconnect WooCommerce in your Enterlumix workspace.',
        'enterlumix-connect'
    );
}
