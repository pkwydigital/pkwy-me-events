<?php
/**
 * Google's event rules. Plain PHP: no WordPress or MEC calls, so it can be
 * tested on its own and reused with another calendar plugin.
 *
 * Source: https://developers.google.com/search/docs/appearance/structured-data/event
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Pkwy_Event_Schema_Rules {

    /**
     * @param array $e        Decoded Event markup from the calendar plugin.
     * @param array $x        Extra facts: ticket_url, is_free, fallback_image, performers.
     * @param array $settings Plugin settings.
     * @param bool  $check_excluded False when the caller has already decided.
     * @return array|null Corrected markup, or null when it should not be published.
     */
    public static function correct( array $e, array $x, array $settings, $check_excluded = true ) {
        $e['name'] = self::text( $e['name'] ?? '' );

        if ( $check_excluded && self::excluded( $e, $settings ) ) {
            return null;
        }

        $e['@context'] = 'https://schema.org';

        $description = self::text( $e['description'] ?? '' );
        if ( '' === $description ) {
            unset( $e['description'] );
        } else {
            $e['description'] = $description;
        }

        if ( empty( $e['image'] ) ) {
            if ( empty( $x['fallback_image'] ) ) {
                unset( $e['image'] );
            } else {
                $e['image'] = $x['fallback_image'];
            }
        }

        $e = self::location( $e, $settings );
        $e = self::organizer( $e, $settings );
        $e = self::offers( $e, $x );
        $e = self::performer( $e, $x );

        return $e;
    }

    /** What Google still lacks after correction. Plain words, for the checker. */
    public static function problems( array $e ) {
        $out     = array( 'required' => array(), 'recommended' => array() );
        $place   = isset( $e['location'] ) && is_array( $e['location'] ) ? $e['location'] : array();
        $offer   = isset( $e['offers'] ) && is_array( $e['offers'] ) ? $e['offers'] : array();
        $checks  = array(
            array( 'required', empty( $e['name'] ), 'Title' ),
            array( 'required', empty( $e['startDate'] ), 'Start date' ),
            array( 'required', empty( $place['address'] ), empty( $place['name'] ) ? 'Location' : 'Street address for the location' ),
            array( 'recommended', empty( $e['image'] ), 'Photo' ),
            array( 'recommended', empty( $e['description'] ), 'Description' ),
            array( 'recommended', ! isset( $offer['price'] ), 'Price (enter 0 if free)' ),
            array( 'recommended', empty( $e['organizer'] ), 'Organizer' ),
        );
        foreach ( $checks as $check ) {
            if ( $check[1] ) {
                $out[ $check[0] ][] = $check[2];
            }
        }
        return $out;
    }

    public static function excluded( array $e, array $settings ) {
        if ( 'EventMovedOnline' === basename( (string) ( $e['eventStatus'] ?? '' ) ) ) {
            return true;
        }
        $place = self::key( is_array( $e['location'] ?? null ) ? ( $e['location']['name'] ?? '' ) : '' );
        if ( '' !== $place && in_array( $place, self::lines( $settings['online_names'] ?? '' ), true ) ) {
            return true;
        }
        $title = self::key( $e['name'] ?? '' );
        if ( 0 === strpos( $title, 'closed caption' ) ) {
            return false; // A captioned event, not a closure.
        }
        foreach ( self::lines( $settings['closed_phrases'] ?? '' ) as $phrase ) {
            // Whole words only: "Closed" must not match "Closedown Party".
            if ( $title === $phrase || 0 === strpos( $title, $phrase . ' ' ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Lowest price in a cost the editor typed: 10, "$10", "10 - 25", "Free".
     * Anything with other words in it is ambiguous, so it returns null.
     */
    public static function price( $cost ) {
        $cost = trim( (string) $cost );
        if ( 0 === strcasecmp( $cost, 'free' ) ) {
            return '0';
        }
        if ( ! preg_match( '/^[\s$\x{20AC}\x{00A3}]*\d[\d.,\s$\x{20AC}\x{00A3}\x{2013}-]*$/u', $cost ) ) {
            return null;
        }
        preg_match_all( '/\d+(?:\.\d+)?/', str_replace( ',', '', $cost ), $found );
        return (string) min( array_map( 'floatval', $found[0] ) );
    }

    private static function location( array $e, array $settings ) {
        if ( ! isset( $e['location'] ) || ! is_array( $e['location'] ) ) {
            return $e;
        }
        $place         = $e['location'];
        $place['name'] = self::text( $place['name'] ?? '' );
        $address       = is_string( $place['address'] ?? '' ) ? self::text( $place['address'] ?? '' ) : $place['address'];
        $main          = self::main_address( $settings );

        if ( $main ) {
            $is_home  = in_array( self::key( $place['name'] ), self::lines( $settings['home_venues'] ?? '' ), true );
            $one_line = "{$main['streetAddress']} {$main['addressLocality']} {$main['addressRegion']} {$main['postalCode']}";
            if ( ( '' === $address && $is_home ) || ( is_string( $address ) && self::key( $address ) === self::key( $one_line ) ) ) {
                $address = $main;
            }
        }
        $place['address'] = $address;

        // Keep @type only if there is something to say about the place.
        $place = array_filter( $place );
        if ( count( $place ) < 2 ) {
            unset( $e['location'] );
        } else {
            $e['location'] = $place;
        }
        return $e;
    }

    private static function main_address( array $s ) {
        if ( '' === trim( $s['street'] ?? '' ) || '' === trim( $s['city'] ?? '' ) ) {
            return null;
        }
        return array(
            '@type'           => 'PostalAddress',
            'streetAddress'   => $s['street'],
            'addressLocality' => $s['city'],
            'addressRegion'   => $s['region'] ?? '',
            'postalCode'      => $s['postal'] ?? '',
            'addressCountry'  => $s['country'] ?? '',
        );
    }

    private static function organizer( array $e, array $settings ) {
        if ( ! isset( $e['organizer'] ) || ! is_array( $e['organizer'] ) ) {
            return $e;
        }
        $host = $e['organizer'];
        $name = self::text( $host['name'] ?? '' );
        if ( '' === $name ) {
            // Never guess: a blank organizer may be an outside rental.
            unset( $e['organizer'] );
            return $e;
        }
        $host['name'] = $name;
        // MEC labels every organizer a Person. Only the site's own
        // organization is known not to be one.
        if ( self::key( $name ) === self::key( $settings['org_name'] ?? '' ) ) {
            $host['@type'] = 'Organization';
            if ( empty( $host['url'] ) ) {
                $host['url'] = $settings['org_url'] ?? '';
            }
        }
        $e['organizer'] = array_filter( $host );
        return $e;
    }

    /**
     * MEC's own speakers win; otherwise the names from the site's field.
     * Names are never taken from the event title.
     */
    private static function performer( array $e, array $x ) {
        $given = isset( $e['performer'] ) && is_array( $e['performer'] ) ? $e['performer'] : array();
        $given = isset( $given['name'] ) || isset( $given['@type'] ) ? array( $given ) : $given;
        unset( $e['performer'] );

        $custom = array();
        foreach ( (array) ( $x['performers'] ?? array() ) as $name ) {
            $custom[] = array( '@type' => 'Person', 'name' => $name );
        }

        foreach ( array( $given, $custom ) as $list ) {
            $people = array();
            foreach ( $list as $person ) {
                $name = is_array( $person ) ? self::text( $person['name'] ?? '' ) : '';
                if ( '' !== $name && ! isset( $people[ self::key( $name ) ] ) ) {
                    // MEC sends image and sameAs even when they are blank.
                    $people[ self::key( $name ) ] = array_filter( array_merge( $person, array( 'name' => $name ) ) );
                }
            }
            if ( $people ) {
                $e['performer'] = array_values( $people );
                break;
            }
        }
        return $e;
    }

    private static function offers( array $e, array $x ) {
        if ( ! isset( $e['offers'] ) || ! is_array( $e['offers'] ) ) {
            return $e;
        }
        $offer = $e['offers'];

        // MEC writes the event date here, which tells Google that tickets do
        // not go on sale until the event has started.
        unset( $offer['validFrom'] );

        $price = isset( $offer['price'] ) ? self::price( $offer['price'] ) : null;
        if ( null === $price && ! isset( $offer['price'] ) && ! empty( $x['is_free'] ) ) {
            $price = '0';
        }
        if ( null === $price ) {
            unset( $offer['price'] );
        } else {
            $offer['price'] = $price;
        }

        if ( ! empty( $x['ticket_url'] ) ) {
            $offer['url'] = $x['ticket_url'];
        } elseif ( null === $price ) {
            // No price and no ticket link: there is no offer to describe.
            unset( $e['offers'] );
            return $e;
        }

        $e['offers'] = array( '@type' => 'Offer' ) + $offer;
        return $e;
    }

    /** Decode entities and collapse whitespace. */
    public static function text( $value ) {
        $value = html_entity_decode( is_scalar( $value ) ? (string) $value : '', ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        return trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $value ) );
    }

    /** Comparison key: lower case, punctuation ignored. */
    private static function key( $value ) {
        $value = strtolower( self::text( $value ) );
        return trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value ) );
    }

    private static function lines( $value ) {
        return array_values( array_filter( array_map( array( __CLASS__, 'key' ), preg_split( '/\R/', (string) $value ) ) ) );
    }
}
