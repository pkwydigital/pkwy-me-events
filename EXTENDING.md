# Extending Parkway ME Events

Put your code in the active theme's `functions.php` (use a child theme) or in a small plugin of your own. Never edit this plugin's files: every update replaces them.

There are two ways to change what it does. Prefer a hook when one fits, because the plugin's own code keeps running and keeps getting fixes. A function you replace is yours to maintain.

## 1. Hooks

Add them at the top level of `functions.php` or your plugin.

```php
// Add the season's sponsor to every event.
add_filter( 'pkwy_me_events_schema', function ( $markup, $event_id, $timestamp ) {
    if ( $markup ) {
        $markup['sponsor'] = array( '@type' => 'Organization', 'name' => 'Example Bank' );
    }
    return $markup;
}, 10, 3 );

// Keep one category of events out of Google.
add_filter( 'pkwy_me_events_exclude', function ( $exclude, $markup, $event_id ) {
    return $exclude || has_term( 'staff-only', 'mec_category', $event_id );
}, 10, 3 );
```

### Event markup

The live page and the Google Check screen both use these, in this order.

| Filter | Value | Other arguments |
|---|---|---|
| `pkwy_me_events_raw_schema` | Markup as MEC made it, before any correction | event ID, timestamp |
| `pkwy_me_events_exclude` | True to publish no markup for the event | markup, event ID, timestamp |
| `pkwy_me_events_facts` | Array: `ticket_url`, `is_free`, `fallback_image`, `performers` | event ID, timestamp |
| `pkwy_me_events_schema` | Corrected markup, or null when excluded. Return null to publish none | event ID, timestamp |

`timestamp` is the start of the occurrence, or 0. On a live page, an error in any of these leaves MEC's own markup in place.

### Details

| Filter | Value | Other arguments |
|---|---|---|
| `pkwy_me_events_ticket_url` | Ticket link, or an empty string | event ID, timestamp |
| `pkwy_me_events_ticket_label_pattern` | Regular expression a button label must match to count as a ticket link | |
| `pkwy_me_events_image_choices` | Fallback photo addresses, best first | event ID |
| `pkwy_me_events_min_image_width` | Smallest acceptable photo width, 720 | |
| `pkwy_me_events_performers` | Performer names from the site's own field | event ID |

### Settings and screens

| Hook | Value | Other arguments |
|---|---|---|
| `pkwy_me_events_fields` | Settings fields: `key => array( section, label, type, help )`; type is `text`, `url` or `textarea` | |
| `pkwy_me_events_defaults` | Default values | |
| `pkwy_me_events_settings` | Settings in use, after the saved values are read | |
| `pkwy_me_events_sanitize` | Cleaned values about to be saved | submitted values |
| `pkwy_me_events_settings_capability` | Who may use the settings screen, `manage_options` | |
| `pkwy_me_events_checker_capability` | Who may use Google Check, `edit_others_posts` | |
| `pkwy_me_events_problems` | One event's missing details: `required` and `recommended` lists | markup, event ID |
| `pkwy_me_events_settings_page_after` | Action: below the settings form | settings |
| `pkwy_me_events_checker_page_after` | Action: below the Google Check lists | results |

### Modules

| Hook | Value | Other arguments |
|---|---|---|
| `pkwy_me_events_modules` | Names of the modules to load. Remove one to turn it off, or add your own | |
| `pkwy_me_events_module_file` | Full path of a module's file, for a module kept outside this plugin | module name |
| `pkwy_me_events_module_loaded` | Action: one module has loaded | module name |
| `pkwy_me_events_loaded` | Action: everything has loaded | |

## 2. Replacing a function

Define a function with the same name and arguments. Yours is used and the plugin's is skipped.

```php
function pkwy_me_events_ticket_url( $event_id, $timestamp = 0 ) {
    return 'https://tickets.example.org/event/' . $event_id;
}
```

Define it when `functions.php` or your plugin loads, or on `after_setup_theme` at priority 10 or earlier. The plugin loads its own at priority 20; any later and PHP stops with "Cannot redeclare".

| Function | Job |
|---|---|
| `pkwy_me_events_correct( $markup, $event_id, $timestamp )` | Corrects one event, running the markup hooks above. Replacing it skips them |
| `pkwy_me_events_facts( $event_id, $timestamp )` | Collects the extra facts the rules need |
| `pkwy_me_events_performers( $event_id, $settings )` | Reads performer names from the site's field |
| `pkwy_me_events_param( $event_id, $timestamp, $key, $default )` | Reads a value set for one occurrence of a repeating event |
| `pkwy_me_events_ticket_url( $event_id, $timestamp )` | Finds the ticket link |
| `pkwy_me_events_fallback_image( $event_id, $settings )` | Picks a photo for an event without one |
| `pkwy_me_events_image_too_small( $url )` | Says whether a photo is too narrow |
| `pkwy_me_events_strip_shortcodes( $text )` | Removes shortcode tags from a description |
| `pkwy_me_events_stored_markup( $post, $timestamp, $start )` | Builds an event's markup for Google Check |
| `pkwy_me_events_upcoming( $limit )` | Lists upcoming events for Google Check |
| `pkwy_me_events_check_all()` | Checks them all |
| `pkwy_me_events_checker_page()` | Prints the Google Check screen |
| `pkwy_me_events_checker_capability()` | Who may open Google Check |
| `pkwy_me_events_fields()` | Lists the settings fields |
| `pkwy_me_events_defaults()` | Default settings |
| `pkwy_me_events_settings()` | Settings in use |
| `pkwy_me_events_sanitize( $input )` | Cleans submitted settings |
| `pkwy_me_events_settings_capability()` | Who may open the settings |
| `pkwy_me_events_settings_page()` | Prints the settings screen |

## What cannot be replaced

- The updater (`includes/updater.php`): it checks that every update is signed by Parkway.
- The loader (`pkwy_me_events_load()` and `pkwy_me_events_modules()`): use the module hooks.
- The classes `Pkwy_Event_Schema_Output` and `Pkwy_Event_Schema_Rules`: use the markup hooks.
