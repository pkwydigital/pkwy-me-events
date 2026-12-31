<?php
/**
 * Plugin Name: Parkway ME Events
 * Description: Add-ons for Modern Events Calendar (Lite and Pro). Event Schema module: corrects the event markup Google reads, and lists upcoming events with missing details.
 * Plugin URI: https://github.com/pkwydigital/pkwy-me-events
 * Version: 1.2.0
 * Update URI: https://github.com/pkwydigital/pkwy-me-events
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Parkway Digital
 * Author URI: https://www.pkwydigital.com
 * License: GPL-2.0-or-later
 *
 * Nothing in this plugin may be specific to one client site. Per-site values
 * live in the settings; per-site exceptions use hooks or replaced functions,
 * see EXTENDING.md.
 *
 * Updates itself from the signed releases of its public GitHub repository. To
 * hold one site at its version, put this in wp-config.php:
 *   define( 'PKWY_ME_EVENTS_NO_AUTO_UPDATE', true );
 *
 * To add a feature: create modules/<name>/module.php and list it in
 * pkwy_me_events_modules(). Wrap every function in function_exists() and add
 * every function and hook to EXTENDING.md; tests/test-extend.php checks both.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PKWY_ME_EVENTS_VERSION', '1.2.0' );
define( 'PKWY_ME_EVENTS_SLUG', 'pkwy-me-events' );
define( 'PKWY_ME_EVENTS_BASENAME', plugin_basename( __FILE__ ) );
define( 'PKWY_ME_EVENTS_UPDATE_REPO', 'pkwydigital/pkwy-me-events' );
define( 'PKWY_ME_EVENTS_UPDATE_TRANSIENT', 'pkwy_me_events_latest_release' );
define( 'PKWY_ME_EVENTS_DIR', __DIR__ );

function pkwy_me_events_modules() {
    return apply_filters( 'pkwy_me_events_modules', array( 'event-schema' ) );
}

// Loaded at once, so a site can still update out of trouble in anything below.
// The updater is the one part that cannot be overridden.
require_once __DIR__ . '/includes/updater.php';

// Everything else waits for the theme's functions.php, so that a theme or
// another plugin can replace functions and add hooks first. See EXTENDING.md.
add_action( 'after_setup_theme', 'pkwy_me_events_load', 20 );

function pkwy_me_events_load() {
    require_once __DIR__ . '/includes/settings.php';

    foreach ( pkwy_me_events_modules() as $module ) {
        $module = sanitize_key( $module );
        $file   = apply_filters( 'pkwy_me_events_module_file', __DIR__ . '/modules/' . $module . '/module.php', $module );
        if ( is_string( $file ) && is_readable( $file ) ) {
            require_once $file;
            do_action( 'pkwy_me_events_module_loaded', $module );
        }
    }

    do_action( 'pkwy_me_events_loaded' );
}
