<?php
/**
 * M.E. Calendar > Google Check: upcoming events with details still missing.
 * Uses the same rules as the live output, so it only lists what the plugin
 * could not fill in by itself.
 * Functions can be replaced from a theme or plugin: see EXTENDING.md.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Who may open the Google Check screen. */
if ( ! function_exists( 'pkwy_me_events_checker_capability' ) ) {
    function pkwy_me_events_checker_capability() {
        return apply_filters( 'pkwy_me_events_checker_capability', 'edit_others_posts' );
    }
}

add_action( 'admin_menu', function () {
    // MEC removes the post type's own menu, and with it any page added there.
    add_submenu_page( 'mec-intro', 'Google Check', 'Google Check', pkwy_me_events_checker_capability(), 'pkwy-event-check', 'pkwy_me_events_checker_page' );
}, 99 );

if ( ! function_exists( 'pkwy_me_events_check_all' ) ) {
    function pkwy_me_events_check_all() {
        $rows   = pkwy_me_events_upcoming();
        $result = array( 'total' => count( $rows ), 'excluded' => array(), 'events' => array() );

        _prime_post_caches( array_map( 'intval', wp_list_pluck( $rows, 'post_id' ) ) );

        foreach ( $rows as $row ) {
            $post = get_post( (int) $row->post_id );
            if ( ! $post ) {
                continue;
            }
            $markup = pkwy_me_events_correct(
                pkwy_me_events_stored_markup( $post, (int) $row->tstart, $row->dstart ),
                $post->ID,
                (int) $row->tstart
            );
            $item = array( 'post' => $post, 'date' => $row->dstart );
            if ( null === $markup ) {
                $result['excluded'][] = $item;
            } else {
                $problems           = apply_filters( 'pkwy_me_events_problems', Pkwy_Event_Schema_Rules::problems( $markup ), $markup, $post->ID );
                $result['events'][] = $item + $problems;
            }
        }
        return $result;
    }
}

if ( ! function_exists( 'pkwy_me_events_checker_page' ) ) {
    function pkwy_me_events_checker_page() {
        if ( ! current_user_can( pkwy_me_events_checker_capability() ) ) {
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
        if ( current_user_can( pkwy_me_events_settings_capability() ) ) {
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
        do_action( 'pkwy_me_events_checker_page_after', $result );
        echo '</div>';
    }
}
