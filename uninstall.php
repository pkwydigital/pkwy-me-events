<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}
delete_option( 'pkwy_me_events' );
delete_site_transient( 'pkwy_me_events_latest_release' );
