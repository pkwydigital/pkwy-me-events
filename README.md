# Parkway ME Events

Add-ons for Modern Events Calendar (Lite and Pro), by Parkway Digital.

## Event Schema

- Corrects the Event markup Modern Events Calendar prints, following [Google's event rules](https://developers.google.com/search/docs/appearance/structured-data/event). If anything is not as expected, the calendar's own markup goes out unchanged.
- **M.E. Calendar > Google Check** lists upcoming events with missing details.
- Site values are entered at **Settings > Parkway ME Events**.

- **Performers** come from the calendar's speakers, or from a repeating custom field named in the settings.

## Extending

Themes and other plugins can replace functions and use hooks: see [EXTENDING.md](EXTENDING.md).

## Updates

Sites install new releases of this repository automatically, normally within a day. Each release carries `pkwy-me-events.zip` and its signature, `pkwy-me-events.zip.sig`; an update that is unsigned, altered or not this plugin is refused.

To hold a site at its installed version, add this to `wp-config.php`:

```php
define( 'PKWY_ME_EVENTS_NO_AUTO_UPDATE', true );
```

## Tests

`bash tests/run-all.sh` (no WordPress needed)
