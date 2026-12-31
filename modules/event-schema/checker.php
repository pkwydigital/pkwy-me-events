<?php
/**
 * M.E. Calendar > Google Check: upcoming events with details still missing.
 * Uses the same rules as the live output, so it only lists what the plugin
 * could not fill in by itself.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', function () {
    // MEC removes the post type's own menu, and with it any page added there.
    add_submenu_page( 'mec-intro', 'Google Check', 'Google Check', 'edit_others_posts', 'pkwy-event-check', 'pkwy_me_events_checker_page' );
}, 99 );

function pkwy_me_events_check_all() {
    $settings = pkwy_me_events_settings();
    $rows     = pkwy_me_events_upcoming();
    $result   = array( 'total' => count( $rows ), 'excluded' => array(), 'events' => array() );

    _prime_post_caches( array_map( 'intval', wp_list_pluck( $rows, 'post_id' ) ) );

    foreach ( $rows as $row ) {
        $post = get_post( (int) $row->post_id );
        if ( ! $post ) {
            continue;
        }
        $markup = Pkwy_Event_Schema_Rules::correct(
            pkwy_me_events_stored_markup( $post, (int) $row->tstart, $row->dstart ),
            pkwy_me_events_facts( $post->ID, (int) $row->tstart ),
            $settings
        );
        $item = array( 'post' => $post, 'date' => $row->dstart );
        if ( null === $markup ) {
            $result['excluded'][] = $item;
        } else {
            $result['events'][] = $item + Pkwy_Event_Schema_Rules::problems( $markup );
        }
    }
    return $result;
}

function pkwy_me_events_checker_page() {
    if ( ! current_user_can( 'edit_others_posts' ) ) {
        return;
    }
    $result = pkwy_me_events_check_all();
    $rows   = array_filter( $result['events'], function ( $item ) {
        return $item['required'] || $item['recommended'];
    } );
    usort( $rows, function ( $a, $b ) {
        return array( empty( $a['required'] ), $a['date'] ) <=> array( empty( $b['required'] ), $b['date'] );
    } );

    echo '<div class="wrap"><h1 class="wp-heading-inline">Google Check</h1>';
    if ( current_user_can( 'manage_options' ) ) {
        echo ' <a href="' . esc_url( admin_url( 'options-general.php?page=pkwy-me-events' ) ) . '" class="page-title-action">Settings</a>';
    }
    echo '<hr class="wp-header-end"><p>';
    printf(
        '%d upcoming events. %d have details to add. %d are left out because they are online only or a closure.',
        (int) $result['total'],
        count( $rows ),
        count( $result['excluded'] )
    );
    echo '</p>';

    if ( $rows ) {
        echo '<table class="widefat striped"><thead><tr><th>Date</th><th>Event</th><th>Google requires</th><th>Google recommends</th></tr></thead><tbody>';
        foreach ( $rows as $item ) {
            printf(
                '<tr><td>%s</td><td><a href="%s">%s</a></td><td><strong>%s</strong></td><td>%s</td></tr>',
                esc_html( mysql2date( 'M j, Y', $item['date'] ) ),
                esc_url( (string) get_edit_post_link( $item['post'] ) ),
                esc_html( Pkwy_Event_Schema_Rules::text( get_the_title( $item['post'] ) ) ),
                esc_html( implode( ', ', $item['required'] ) ),
                esc_html( implode( ', ', $item['recommended'] ) )
            );
        }
        echo '</tbody></table>';
    }

    if ( $result['excluded'] ) {
        echo '<h2>Left out of Google</h2><ul class="ul-disc">';
        foreach ( $result['excluded'] as $item ) {
            echo '<li>' . esc_html( mysql2date( 'M j, Y', $item['date'] ) . ': ' . Pkwy_Event_Schema_Rules::text( get_the_title( $item['post'] ) ) ) . '</li>';
        }
        echo '</ul>';
    }
    echo '</div>';
}
