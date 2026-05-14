<?php
/**
 * Plugin Name: Get HamClock Manual Link
 * Plugin URI: https://github.com/GIFEF/wp-plugin-get-hamclock-manual-link
 * Description: Provides a shortcode that displays the latest HamClock manual PDF URL.
 * Version: 1.0.0
 * Author: GIFEF
 * License: GPL2+
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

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
        'https://github.com/openhamclock/hamclock/releases/download/%1$s/HamClockKey.pdf',
        rawurlencode( $version )
    );
}

/**
 * Shortcode handler.
 *
 * Usage: [hamclock_manual_link]
 *
 * @return string
 */
function callback_hamclock_manual_link() {
    $url = hcm_get_manual_url();

    if ( empty( $url ) ) {
        return '';
    }

    return esc_url( $url );
}

add_shortcode( 'hamclock_manual_link', 'callback_hamclock_manual_link' );

