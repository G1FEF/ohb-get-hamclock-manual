<?php
/**
 * Plugin Name: OHB Get Hamclock Manual
 * Plugin URI: https://github.com/G1FEF/ohb-get-hamclock-manual
 * Update URI: https://github.com/G1FEF/ohb-get-hamclock-manual
 * Description: Provides a shortcode that displays the latest HamClock manual PDF URL.
 * Version: 1.3.2
 * Author: G1FEF
 * License: GPLv2+
 * 
 * 
 * It reads the tags at https://api.github.com/repos/openhamclock/hamclock/tags
 * 
 * Puts all the "name" fields in an array, ignoring anything not in the format "^v[0-9]{1,2}\.[0-9]{2}\.[0-9]$"
 * Sorts the array and selects the highest value, then outputs the link:
 * 
 * https://github.com/openhamclock/hamclock/releases/download/{$version}/HamClockUserGuide.pdf
 * Where {$version} is the highest value from the above array.
 * 
 * The $version is also cached for an hour
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

(require __DIR__ . '/github-updates.php')(__FILE__);

const HCM_MANUAL_BASE_RELEASE_URL = 'https://github.com/openhamclock/hamclock/releases/download';
const HCM_MANUAL_FILENAME         = 'HamClockUserGuide.pdf';
const HCM_SETTINGS_PAGE_SLUG      = 'get-hamclock-manual';
const HCM_RESYNC_ACTION           = 'hcm_resync_manual';
const HCM_RESYNC_NONCE_ACTION     = 'hcm_resync_manual_cache';

/**
 * Get the latest valid HamClock release version.
 *
 * @return string|null
 */
function hcm_get_latest_version() {
    $cached_version = get_transient( 'hcm_latest_version' );

    if ( false !== $cached_version ) {
        return $cached_version;
    }

    $response = wp_remote_get(
        'https://api.github.com/repos/openhamclock/hamclock/tags',
        array(
            'headers' => array(
                'Accept'     => 'application/vnd.github+json',
                'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ),
            ),
            'timeout' => 15,
        )
    );

    if ( is_wp_error( $response ) ) {
        return null;
    }

    $body = wp_remote_retrieve_body( $response );
    $tags = json_decode( $body, true );

    if ( ! is_array( $tags ) ) {
        return null;
    }

    $versions = array();

    foreach ( $tags as $tag ) {
        if ( ! isset( $tag['name'] ) ) {
            continue;
        }

        $name = $tag['name'];

        if ( preg_match( '/^v[0-9]{1,2}\.[0-9]{2}\.[0-9]$/', $name ) ) {
            $versions[] = $name;
        }
    }

    if ( empty( $versions ) ) {
        return null;
    }

    usort(
        $versions,
        static function ( $a, $b ) {
            return version_compare( ltrim( $a, 'v' ), ltrim( $b, 'v' ) );
        }
    );

    $latest_version = end( $versions );

    set_transient( 'hcm_latest_version', $latest_version, HOUR_IN_SECONDS );

    return $latest_version;
}

/**
 * Build the HamClock manual URL.
 *
 * @return string
 */
function hcm_get_manual_url() {
    $version = hcm_get_latest_version();

    if ( empty( $version ) ) {
        return '';
    }

    return sprintf(
        HCM_MANUAL_BASE_RELEASE_URL . '/%1$s/' . HCM_MANUAL_FILENAME,
        rawurlencode( $version )
    );
}

/**
 * Get the HamClock manual filename.
 *
 * @return string
 */
function hcm_get_manual_filename() {
    return HCM_MANUAL_FILENAME;
}

/**
 * Build the HamClock manual base URL up to and including the version.
 *
 * @return string
 */
function hcm_get_manual_base_url() {
    $version = hcm_get_latest_version();

    if ( empty( $version ) ) {
        return '';
    }

    return sprintf(
        HCM_MANUAL_BASE_RELEASE_URL . '/%1$s',
        rawurlencode( $version )
    );
}

/**
 * Shortcode handler.
 *
 * Usage: [hamclock_manual_link output="all"]
 *
 * @return string
 */
function callback_hamclock_manual_link( $atts ) {
    $atts = shortcode_atts(
        array(
            'output' => 'all',
        ),
        $atts,
        'hamclock_manual_link'
    );

    $output = strtolower( trim( (string) $atts['output'] ) );
    $version = hcm_get_latest_version();

    if ( empty( $version ) ) {
        return '';
    }

    if ( 'version' === $output ) {
        return esc_html( ltrim( $version, 'v' ) );
    }

    if ( 'base' === $output ) {
        return esc_url( hcm_get_manual_base_url() );
    }

    if ( 'filename' === $output ) {
        return esc_html( hcm_get_manual_filename() );
    }

    return esc_url( hcm_get_manual_url() );
}

add_shortcode( 'hamclock_manual_link', 'callback_hamclock_manual_link' );



/**
 * Add the plugin settings page.
 *
 * @return void
 */
function hcm_register_admin_page() {
    add_menu_page(
        __( 'Get HamClock Manual', 'get-hamclock-manual' ),
        __( 'Get HamClock Manual', 'get-hamclock-manual' ),
        'manage_options',
        HCM_SETTINGS_PAGE_SLUG,
        'hcm_render_admin_page',
        'dashicons-media-document',
        80
    );
}

add_action( 'admin_menu', 'hcm_register_admin_page' );

/**
 * Render the plugin settings page.
 *
 * @return void
 */
function hcm_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to access this page.', 'get-hamclock-manual' ) );
    }

    $resync_status = isset( $_GET['hcm_resync'] ) ? sanitize_key( wp_unslash( $_GET['hcm_resync'] ) ) : '';
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Get HamClock Manual', 'get-hamclock-manual' ); ?></h1>

        <?php if ( 'success' === $resync_status ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The latest HamClock version was re-synced from GitHub.', 'get-hamclock-manual' ); ?></p></div>
        <?php elseif ( 'error' === $resync_status ) : ?>
            <div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'GitHub could not be reached or did not return a valid HamClock version. The cache was cleared.', 'get-hamclock-manual' ); ?></p></div>
        <?php endif; ?>

        <p><?php esc_html_e( 'Clear the cached release version and immediately retrieve the latest version from GitHub.', 'get-hamclock-manual' ); ?></p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr( HCM_RESYNC_ACTION ); ?>" />
            <?php wp_nonce_field( HCM_RESYNC_NONCE_ACTION ); ?>
            <?php submit_button( __( 'Re-Sync', 'get-hamclock-manual' ), 'primary', 'submit', false ); ?>
        </form>
    </div>
    <?php
}

/**
 * Clear the cached version and fetch a fresh one from GitHub.
 *
 * @return void
 */
function hcm_handle_resync() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission to re-sync the manual version.', 'get-hamclock-manual' ) );
    }

    check_admin_referer( HCM_RESYNC_NONCE_ACTION );

    delete_transient( 'hcm_latest_version' );
    $latest_version = hcm_get_latest_version();

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'       => HCM_SETTINGS_PAGE_SLUG,
                'hcm_resync' => empty( $latest_version ) ? 'error' : 'success',
            ),
            admin_url( 'admin.php' )
        )
    );
    exit;
}

add_action( 'admin_post_' . HCM_RESYNC_ACTION, 'hcm_handle_resync' );
