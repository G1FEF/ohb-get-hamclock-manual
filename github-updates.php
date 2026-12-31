<?php
/**
 * Register updates for one active OHB plugin. Each plugin ships its own copy
 * so it can be installed or upgraded independently.
 */

defined( 'ABSPATH' ) || exit;

return static function ( $main_file ) {
    $file = plugin_basename( $main_file );
    $slug = basename( $main_file, '.php' );
    $repo = 'G1FEF/ohb-' . $slug;
    $home = 'https://github.com/' . $repo;

    // Keep the native toggle available even when a failed check leaves no
    // cached release. This declares support without enabling updates or
    // supplying a download URL.
    add_filter(
        'all_plugins',
        static function ( $plugins ) use ( $file, $home ) {
            if ( $home === ( $plugins[ $file ]['UpdateURI'] ?? null ) ) {
                $plugins[ $file ]['update-supported'] = true;
            }
            return $plugins;
        }
    );

    // WordPress schedules checks, compares versions and caches the result.
    add_filter(
        'update_plugins_github.com',
        static function ( $update, $headers, $plugin_file ) use ( $file, $slug, $repo, $home ) {
            if ( $file !== $plugin_file || $home !== $headers['UpdateURI'] ) {
                return $update;
            }

            $response = wp_safe_remote_get(
                'https://api.github.com/repos/' . $repo . '/releases/latest',
                array(
                    'headers'             => array( 'Accept' => 'application/vnd.github+json' ),
                    'timeout'             => 5,
                    'redirection'         => 0,
                    'limit_response_size' => 524288,
                )
            );
            if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
                return false;
            }

            $release = json_decode( wp_remote_retrieve_body( $response ), true );
            $tag = $release['tag_name'] ?? '';
            if ( ! is_string( $tag ) || ! preg_match( '/^v([0-9]+\.[0-9]+\.[0-9]+)$/D', $tag, $matches )
                || false !== ( $release['draft'] ?? null ) || false !== ( $release['prerelease'] ?? null )
                || ! is_array( $release['assets'] ?? null ) ) {
                return false;
            }

            // Never install GitHub's source archive or a ZIP from another project.
            $version = $matches[1];
            $name = $slug . '-' . $version . '.zip';
            $package = "$home/releases/download/$tag/$name";
            foreach ( $release['assets'] as $asset ) {
                if ( $name === ( $asset['name'] ?? null )
                    && 'uploaded' === ( $asset['state'] ?? null )
                    && $package === ( $asset['browser_download_url'] ?? null ) ) {
                    return array(
                        'slug'    => $slug,
                        'version' => $version,
                        'url'     => "$home/releases/tag/$tag",
                        'package' => $package,
                    );
                }
            }
            return false;
        },
        10,
        3
    );

    // Use the same cached release for the dashboard's "View version details" dialog.
    add_filter(
        'plugins_api',
        static function ( $result, $action, $args ) use ( $file, $slug, $home ) {
            if ( 'plugin_information' !== $action || $slug !== ( $args->slug ?? '' ) ) {
                return $result;
            }

            $updates = get_site_transient( 'update_plugins' );
            $release = $updates->response[ $file ] ?? $updates->no_update[ $file ] ?? null;
            if ( $home !== ( $release->id ?? null ) || empty( $release->package ) ) {
                return $result;
            }

            $headers = get_plugins()[ $file ];
            return (object) array(
                'name'          => esc_html( $headers['Name'] ),
                'slug'          => $slug,
                'version'       => $release->new_version,
                'homepage'      => $home,
                'external'      => true,
                'download_link' => $release->package,
                'sections'      => array(
                    'description' => esc_html( $headers['Description'] ),
                    'changelog'   => '<a href="' . esc_url( $release->url ) . '" target="_blank" rel="noopener">View this release on GitHub</a>',
                ),
            );
        },
        10,
        3
    );
};
