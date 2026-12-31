<?php
/**
 * Settings: one option (pkwy_me_events), one admin screen.
 * Functions can be replaced from a theme or plugin: see EXTENDING.md.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** key => array( section, label, type, help ) */
if ( ! function_exists( 'pkwy_me_events_fields' ) ) {
    function pkwy_me_events_fields() {
        $fields = array(
            'org_name'       => array( 'Organization', 'Organization name', 'text', 'Must match the organizer name used on your events, so the web address below can be added to it.' ),
            'org_url'        => array( 'Organization', 'Web address', 'url', '' ),
            'street'         => array( 'Main venue address', 'Street', 'text', '' ),
            'city'           => array( 'Main venue address', 'City', 'text', '' ),
            'region'         => array( 'Main venue address', 'State', 'text', 'Two-letter code, for example NY.' ),
            'postal'         => array( 'Main venue address', 'ZIP code', 'text', '' ),
            'country'        => array( 'Main venue address', 'Country', 'text', 'Two-letter code, for example US.' ),
            'home_venues'    => array( 'Main venue address', 'Locations at this address', 'textarea', 'One location name per line. If one of these has no address of its own, the address above is used.' ),
            'default_image'  => array( 'Photos', 'Default photo', 'url', 'Full address of a photo at least 720 pixels wide (1920 is best). Used when an event, its category and its venue have no photo.' ),
            'cat_image_key'  => array( 'Photos', 'Category photo field', 'text', 'Optional. Name of the custom field that holds a category photo.' ),
            'free_key'       => array( 'Prices', 'Free event field', 'text', 'Optional. Name of the event field that marks an event as free. Events with a cost of 0 are already treated as free.' ),
            'free_value'     => array( 'Prices', 'Value that means free', 'text', '' ),
            'performer_key'  => array( 'Performers', 'Performer list field', 'text', 'Optional. Name of the repeating event field that lists performers. Used when an event has no speakers in Modern Events Calendar.' ),
            'performer_name_key' => array( 'Performers', 'Name field inside the list', 'text', 'Name of the field in each row that holds the performer\'s name, for example name.' ),
            'online_names'   => array( 'Leave out of Google', 'Online locations', 'textarea', 'One location name per line. Google does not support online-only events, so these get no event markup.' ),
            'closed_phrases' => array( 'Leave out of Google', 'Closure titles', 'textarea', 'One per line. Entries whose title starts with one of these get no event markup.' ),
        );

        return apply_filters( 'pkwy_me_events_fields', $fields );
    }
}

if ( ! function_exists( 'pkwy_me_events_defaults' ) ) {
    function pkwy_me_events_defaults() {
        $defaults = array_fill_keys( array_keys( pkwy_me_events_fields() ), '' );

        $defaults['org_name']       = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
        $defaults['org_url']        = home_url( '/' );
        $defaults['country']        = 'US';
        $defaults['online_names']   = "Online\nVirtual\nZoom";
        $defaults['closed_phrases'] = "Closed\nOffice closed\nNo classes";

        return apply_filters( 'pkwy_me_events_defaults', $defaults );
    }
}

if ( ! function_exists( 'pkwy_me_events_settings' ) ) {
    function pkwy_me_events_settings() {
        $saved = get_option( 'pkwy_me_events', array() );
        $settings = array_merge( pkwy_me_events_defaults(), is_array( $saved ) ? $saved : array() );
        $filtered = apply_filters( 'pkwy_me_events_settings', $settings );
        return is_array( $filtered ) ? $filtered : $settings;
    }
}

/** Who may open and save the settings screen. */
if ( ! function_exists( 'pkwy_me_events_settings_capability' ) ) {
    function pkwy_me_events_settings_capability() {
        return apply_filters( 'pkwy_me_events_settings_capability', 'manage_options' );
    }
}

if ( ! function_exists( 'pkwy_me_events_sanitize' ) ) {
    function pkwy_me_events_sanitize( $input ) {
        $input = is_array( $input ) ? $input : array();
        $clean = array();
        foreach ( pkwy_me_events_fields() as $key => $field ) {
            $value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
            if ( 'url' === $field[2] ) {
                $clean[ $key ] = esc_url_raw( trim( $value ) );
            } elseif ( 'textarea' === $field[2] ) {
                $clean[ $key ] = sanitize_textarea_field( $value );
            } else {
                $clean[ $key ] = sanitize_text_field( $value );
            }
        }
        return apply_filters( 'pkwy_me_events_sanitize', $clean, $input );
    }
}

add_action( 'admin_init', function () {
    register_setting( 'pkwy_me_events', 'pkwy_me_events', array(
        'type'              => 'array',
        'sanitize_callback' => 'pkwy_me_events_sanitize',
    ) );
} );

// options.php checks this when the form is saved.
add_filter( 'option_page_capability_pkwy_me_events', 'pkwy_me_events_settings_capability' );

add_action( 'admin_menu', function () {
    add_options_page( 'Parkway ME Events', 'Parkway ME Events', pkwy_me_events_settings_capability(), 'pkwy-me-events', 'pkwy_me_events_settings_page' );
} );

if ( ! function_exists( 'pkwy_me_events_settings_page' ) ) {
    function pkwy_me_events_settings_page() {
        if ( ! current_user_can( pkwy_me_events_settings_capability() ) ) {
            return;
        }
        $values  = pkwy_me_events_settings();
        $section = '';
        echo '<div class="wrap"><h1 class="wp-heading-inline">Parkway ME Events</h1>';
        // The Google Check page hangs on MEC's menu, so it exists only with MEC.
        if ( class_exists( 'MEC' ) && function_exists( 'pkwy_me_events_checker_page' ) ) {
            echo ' <a href="' . esc_url( admin_url( 'admin.php?page=pkwy-event-check' ) ) . '" class="page-title-action">Google Check</a>';
        }
        echo '<hr class="wp-header-end">';
        if ( ! class_exists( 'MEC' ) ) {
            echo '<div class="notice notice-warning inline"><p>Modern Events Calendar is not active, so this plugin is doing nothing.</p></div>';
        }
        echo '<form method="post" action="options.php">';
        settings_fields( 'pkwy_me_events' );
        foreach ( pkwy_me_events_fields() as $key => $field ) {
            list( $group, $label, $type, $help ) = $field;
            if ( $group !== $section ) {
                echo ( '' === $section ? '' : '</table>' ) . '<h2>' . esc_html( $group ) . '</h2><table class="form-table" role="presentation">';
                $section = $group;
            }
            $id   = 'pkwy-me-' . $key;
            $name = 'pkwy_me_events[' . $key . ']';
            echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
            if ( 'textarea' === $type ) {
                echo '<textarea class="regular-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $values[ $key ] ) . '</textarea>';
            } else {
                echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $values[ $key ] ) . '">';
            }
            echo ( '' !== $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>';
        }
        echo '</table>';
        submit_button();
        echo '</form>';
        do_action( 'pkwy_me_events_settings_page_after', $values );
        echo '</div>';
    }
}
