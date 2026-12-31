<?php
/**
 * Event Schema module.
 *
 * MEC queues its Event markup and prints it in wp_footer at priority 9999.
 * This buffers only that step, corrects the JSON and prints the result. If
 * anything is not as expected, MEC's own output goes out untouched.
 * Deactivating the plugin restores MEC's markup.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/rules.php';
require_once __DIR__ . '/mec.php';
if ( is_admin() ) {
    require_once __DIR__ . '/checker.php';
}

class Pkwy_Event_Schema_Output {

    /** permalink => array( event id, occurrence timestamp ) */
    private static $events = array();
    private static $level  = 0;

    public static function init() {
        add_action( 'mec_schema', array( __CLASS__, 'remember' ), 5 );
        add_action( 'wp_footer', array( __CLASS__, 'start' ), 9998 );
        add_action( 'wp_footer', array( __CLASS__, 'finish' ), 10000 );
    }

    public static function remember( $event ) {
        if ( empty( $event->ID ) || empty( $event->data->permalink ) ) {
            return;
        }
        $key = self::url_key( $event->data->permalink );
        if ( ! isset( self::$events[ $key ] ) ) {
            self::$events[ $key ] = array( (int) $event->ID, (int) ( $event->date['start']['timestamp'] ?? 0 ) );
        }
    }

    public static function start() {
        if ( self::$events && ob_start() ) {
            self::$level = ob_get_level();
        }
    }

    public static function finish() {
        // Only close the buffer opened above.
        if ( self::$level && ob_get_level() === self::$level ) {
            self::$level = 0;
            $html        = ob_get_clean();
            echo self::correct_html( $html ); // phpcs:ignore WordPress.Security.EscapeOutput
        }
    }

    public static function correct_html( $html ) {
        $out = preg_replace_callback(
            '#<script type="application/ld\+json">(.*?)</script>#s',
            array( __CLASS__, 'correct_script' ),
            $html
        );
        return null === $out ? $html : $out;
    }

    private static function correct_script( $match ) {
        try {
            $markup = json_decode( $match[1], true );
            if ( ! is_array( $markup ) || 'Event' !== ( $markup['@type'] ?? '' ) ) {
                return $match[0];
            }
            $key = self::url_key( $markup['offers']['url'] ?? '' );
            if ( ! isset( self::$events[ $key ] ) ) {
                return $match[0];
            }
            list( $id, $timestamp ) = self::$events[ $key ];

            $markup['description'] = pkwy_me_events_strip_shortcodes( (string) ( $markup['description'] ?? '' ) );

            $markup = Pkwy_Event_Schema_Rules::correct( $markup, pkwy_me_events_facts( $id, $timestamp ), pkwy_me_events_settings() );
            $markup = apply_filters( 'pkwy_me_events_schema', $markup, $id );
            if ( ! $markup ) {
                return '';
            }
            // JSON_HEX_TAG: no event text can close the script tag.
            $json = wp_json_encode( $markup, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
            return $json ? '<script type="application/ld+json">' . $json . '</script>' : $match[0];
        } catch ( \Throwable $error ) {
            return $match[0];
        }
    }

    private static function url_key( $url ) {
        return untrailingslashit( html_entity_decode( (string) $url, ENT_QUOTES ) );
    }
}

Pkwy_Event_Schema_Output::init();
