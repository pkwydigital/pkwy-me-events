<?php
/**
 * Reads what the rules need from Modern Events Calendar.
 * Everything that knows how MEC stores data is in this file.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Extra facts for one event. $timestamp picks a recurring event's occurrence. */
function pkwy_me_events_facts( $event_id, $timestamp = 0 ) {
    $settings = pkwy_me_events_settings();

    $facts = array(
        'ticket_url'     => pkwy_me_events_ticket_url( $event_id, $timestamp ),
        'is_free'        => '' !== $settings['free_key'] && '' !== $settings['free_value']
            && (string) $settings['free_value'] === (string) get_post_meta( $event_id, $settings['free_key'], true ),
        'fallback_image' => pkwy_me_events_fallback_image( $event_id, $settings ),
    );

    return apply_filters( 'pkwy_me_events_facts', $facts, $event_id );
}

function pkwy_me_events_param( $event_id, $timestamp, $key, $default ) {
    if ( $timestamp && class_exists( 'MEC_feature_occurrences' ) ) {
        $value = MEC_feature_occurrences::param( $event_id, $timestamp, $key, $default );
        return is_scalar( $value ) ? (string) $value : $default;
    }
    return $default;
}

/** The event's button link, but only when its label says it is for tickets. */
function pkwy_me_events_ticket_url( $event_id, $timestamp = 0 ) {
    $url   = pkwy_me_events_param( $event_id, $timestamp, 'more_info', (string) get_post_meta( $event_id, 'mec_more_info', true ) );
    $label = pkwy_me_events_param( $event_id, $timestamp, 'more_info_title', (string) get_post_meta( $event_id, 'mec_more_info_title', true ) );

    if ( ! preg_match( '#^https?://[^/\s]+#i', trim( $url ) ) ) {
        return '';
    }
    if ( ! preg_match( '/\b(tickets?|regist\w*|rsvp|book|reserve|buy|purchase|sign[ -]?up|enrol\w*)\b/i', $label ) ) {
        return '';
    }
    return esc_url_raw( trim( $url ) );
}

/**
 * Category photo, then venue photo, then the site default. A photo known to be
 * under Google's 720 pixel minimum is passed over if a later one is not.
 */
function pkwy_me_events_fallback_image( $event_id, array $settings ) {
    $choices = array();

    if ( '' !== $settings['cat_image_key'] ) {
        $terms = wp_get_post_terms( $event_id, 'mec_category', array( 'fields' => 'ids' ) );
        $terms = is_wp_error( $terms ) ? array() : $terms;

        $primary = (int) get_post_meta( $event_id, '_yoast_wpseo_primary_mec_category', true );
        if ( in_array( $primary, $terms, true ) ) {
            array_unshift( $terms, $primary );
        }
        foreach ( array_unique( $terms ) as $term_id ) {
            $value     = get_term_meta( $term_id, $settings['cat_image_key'], true );
            $choices[] = is_numeric( $value ) ? wp_get_attachment_url( (int) $value ) : $value;
        }
    }

    $location  = (int) get_post_meta( $event_id, 'mec_location_id', true );
    $choices[] = $location > 1 ? get_term_meta( $location, 'thumbnail', true ) : '';
    $choices[] = $settings['default_image'];

    $choices = array_values( array_filter( $choices, function ( $url ) {
        return is_string( $url ) && preg_match( '#^https?://#', $url );
    } ) );

    foreach ( $choices as $url ) {
        if ( ! pkwy_me_events_image_too_small( $url ) ) {
            return $url;
        }
    }
    return $choices ? $choices[0] : '';
}

/** True only when the media library says the photo is under 720 pixels wide. */
function pkwy_me_events_image_too_small( $url ) {
    static $known = array();
    if ( ! isset( $known[ $url ] ) ) {
        $id            = attachment_url_to_postid( $url );
        $meta          = $id ? wp_get_attachment_metadata( $id ) : array();
        $known[ $url ] = ! empty( $meta['width'] ) && (int) $meta['width'] < 720;
    }
    return $known[ $url ];
}

/** Remove shortcode tags but keep the words between them (page builders). */
function pkwy_me_events_strip_shortcodes( $text ) {
    global $shortcode_tags;
    if ( false === strpos( $text, '[' ) || empty( $shortcode_tags ) ) {
        return $text;
    }
    $tags = implode( '|', array_map( 'preg_quote', array_keys( $shortcode_tags ) ) );
    $out  = preg_replace( '~\[/?(?:' . $tags . ')(?![\w-])[^\]]*\]~', ' ', $text );
    return null === $out ? $text : $out;
}

/** Markup for one event built from its stored fields, for the checker. */
function pkwy_me_events_stored_markup( WP_Post $post, $timestamp, $start ) {
    $location  = (int) get_post_meta( $post->ID, 'mec_location_id', true );
    $organizer = (int) get_post_meta( $post->ID, 'mec_organizer_id', true );
    $place     = $location > 1 ? get_term( $location, 'mec_location' ) : null;
    $host      = $organizer > 1 ? get_term( $organizer, 'mec_organizer' ) : null;
    $status    = pkwy_me_events_param( $post->ID, $timestamp, 'event_status', (string) get_post_meta( $post->ID, 'mec_event_status', true ) );
    $cost      = pkwy_me_events_param( $post->ID, $timestamp, 'cost', (string) get_post_meta( $post->ID, 'mec_cost', true ) );
    $offer     = array( 'url' => get_permalink( $post ) );
    if ( '' !== trim( $cost ) ) {
        $offer['price'] = $cost;
    }

    return array(
        '@type'       => 'Event',
        'name'        => get_the_title( $post ),
        'eventStatus' => $status ? $status : 'EventScheduled',
        'startDate'   => $start,
        'description' => pkwy_me_events_strip_shortcodes( wp_strip_all_tags( $post->post_content ) ),
        'image'       => (string) get_the_post_thumbnail_url( $post, 'full' ),
        'location'    => array(
            '@type'   => 'Place',
            'name'    => $place instanceof WP_Term ? $place->name : '',
            'address' => $place instanceof WP_Term ? (string) get_term_meta( $location, 'address', true ) : '',
        ),
        'organizer'   => array( '@type' => 'Person', 'name' => $host instanceof WP_Term ? $host->name : '' ),
        'offers'      => $offer,
    );
}

/** Next date of each upcoming event: rows of post_id, tstart, dstart. */
function pkwy_me_events_upcoming( $limit = 300 ) {
    global $wpdb;
    $table = $wpdb->prefix . 'mec_dates';
    if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
        return array();
    }
    return $wpdb->get_results( $wpdb->prepare(
        "SELECT d.post_id, MIN(d.tstart) AS tstart, MIN(d.dstart) AS dstart
           FROM `{$table}` d
           JOIN {$wpdb->posts} p ON p.ID = d.post_id AND p.post_type = 'mec-events' AND p.post_status = 'publish'
          WHERE d.dstart >= %s
          GROUP BY d.post_id ORDER BY dstart, tstart LIMIT %d",
        current_time( 'Y-m-d' ),
        $limit
    ) );
}
