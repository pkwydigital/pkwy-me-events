# Changelog

## 1.1.1

- The Google Check and Settings screens link to each other.

## 1.1.0

- The plugin updates itself. Sites check this repository's latest release about every 12 hours and install a newer version automatically.
- An update installs only if it is the attached `pkwy-me-events.zip`, signed with one of Parkway's release keys, and really is this plugin at the offered version.
- `define( 'PKWY_ME_EVENTS_NO_AUTO_UPDATE', true );` in `wp-config.php` holds a site at its installed version.
- Fixed: the Google Check screen would not open. It is now under the M.E. Calendar menu.
- Fixed: an event titled "Closed Captioned ..." was treated as a closure and left out of Google.
- Version 1.0.0 has no updater, so a site running it needs 1.1.0 installed once by hand.

## 1.0.0

- First version. Event Schema module: corrects the Event markup Modern Events Calendar prints for Google, and lists upcoming events with missing details.
