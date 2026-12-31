<?php
/**
 * Plugin Name: Parkway ME Events
 * Description: Add-ons for Modern Events Calendar (Lite and Pro). Event Schema module: corrects the event markup Google reads, and lists upcoming events with missing details.
 * Plugin URI: https://github.com/pkwydigital/pkwy-me-events
 * Version: 1.1.0
 * Update URI: https://github.com/pkwydigital/pkwy-me-events
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Parkway Digital
 * Author URI: https://www.pkwydigital.com
 * License: GPL-2.0-or-later
 *
 * Nothing in this plugin may be specific to one client site. Per-site values
 * live in the settings; per-site exceptions use the filters.
 *
 * Updates itself from the signed releases of its public GitHub repository. To
 * hold one site at its version, put this in wp-config.php:
 *   define( 'PKWY_ME_EVENTS_NO_AUTO_UPDATE', true );
 *
 * To add a feature: create modules/<name>/module.php and list it in
 * pkwy_me_events_modules().
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PKWY_ME_EVENTS_VERSION', '1.1.0' );
define( 'PKWY_ME_EVENTS_SLUG', 'pkwy-me-events' );
define( 'PKWY_ME_EVENTS_BASENAME', plugin_basename( __FILE__ ) );
define( 'PKWY_ME_EVENTS_UPDATE_REPO', 'pkwydigital/pkwy-me-events' );
define( 'PKWY_ME_EVENTS_UPDATE_TRANSIENT', 'pkwy_me_events_latest_release' );
define( 'PKWY_ME_EVENTS_DIR', __DIR__ );

function pkwy_me_events_modules() {
    return apply_filters( 'pkwy_me_events_modules', array( 'event-schema' ) );
}

// First, so a site can still update out of trouble in anything below.
require_once __DIR__ . '/includes/updater.php';
require_once __DIR__ . '/includes/settings.php';

add_action( 'plugins_loaded', 'pkwy_me_events_load', 20 );

function pkwy_me_events_load() {
    foreach ( pkwy_me_events_modules() as $module ) {
        $file = __DIR__ . '/modules/' . sanitize_key( $module ) . '/module.php';
        if ( is_readable( $file ) ) {
            require_once $file;
        }
    }
}
