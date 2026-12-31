<?php
require_once __DIR__ . '/bootstrap.php';
define( 'PKWY_ME_EVENTS_BASENAME', 'pkwy-me-events/pkwy-me-events.php' );
define( 'PKWY_ME_EVENTS_SLUG', 'pkwy-me-events' );
define( 'PKWY_ME_EVENTS_UPDATE_REPO', 'pkwydigital/pkwy-me-events' );
require_once __DIR__ . '/../includes/updater.php';

// --- deciding whether a release is newer -------------------------------
pkwy_me_events_assert( 'newer release wins',        pkwy_me_events_update_is_newer( '1.0.0', '1.0.1' ), true );
pkwy_me_events_assert( 'same version does not',     pkwy_me_events_update_is_newer( '1.0.1', '1.0.1' ), false );
pkwy_me_events_assert( 'older release does not',    pkwy_me_events_update_is_newer( '1.1.0', '1.0.9' ), false );
pkwy_me_events_assert( 'v prefix tolerated',        pkwy_me_events_update_is_newer( '1.0.0', 'v1.0.1' ), true );
pkwy_me_events_assert( 'whitespace tolerated',      pkwy_me_events_update_is_newer( '1.0.0', ' 1.0.1 ' ), true );
pkwy_me_events_assert( 'empty tag is not newer',    pkwy_me_events_update_is_newer( '1.0.0', '' ), false );
pkwy_me_events_assert( 'rubbish tag is not newer',  pkwy_me_events_update_is_newer( '1.0.0', 'latest' ), false );
pkwy_me_events_assert( 'prerelease is not newer',   pkwy_me_events_update_is_newer( '1.0.0', '1.0.1-beta1' ), false );

// --- the GitHub zip unpacks to the wrong folder name -------------------
// GitHub names the zipball <owner>-<repo>-<sha>, which would rename the plugin
// directory on every update and silently deactivate it.
pkwy_me_events_assert( 'github folder is corrected',
	pkwy_me_events_update_target_dirname( 'pkwydigital-pkwy-me-events-8f3a9c1', 'pkwy-me-events' ),
	'pkwy-me-events' );
pkwy_me_events_assert( 'already correct is untouched',
	pkwy_me_events_update_target_dirname( 'pkwy-me-events', 'pkwy-me-events' ),
	'pkwy-me-events' );
pkwy_me_events_assert( 'an unrelated folder is left alone',
	pkwy_me_events_update_target_dirname( 'some-other-plugin', 'pkwy-me-events' ),
	'some-other-plugin' );

// --- which release asset to download -----------------------------------
// Only the exact built zip under this repository's releases (audit 2026-11-14):
// the first ".zip" by name could be anything attached, and the zipball carries
// tests/ and .github/ and unpacks to the wrong folder.
$ours = 'https://github.com/pkwydigital/pkwy-me-events/releases/download/v1.2.0/pkwy-me-events.zip';
$release = array(
	'tag_name' => 'v1.2.0',
	'zipball_url' => 'https://api.github.com/repos/pkwydigital/pkwy-me-events/zipball/v1.2.0',
	'assets' => array(
		array( 'name' => 'aaa-other.zip', 'browser_download_url' => 'https://github.com/pkwydigital/pkwy-me-events/releases/download/v1.2.0/aaa-other.zip' ),
		array( 'name' => 'notes.txt', 'browser_download_url' => 'https://example.com/notes.txt' ),
		array( 'name' => 'pkwy-me-events.zip', 'browser_download_url' => $ours ),
	),
);
pkwy_me_events_assert( 'the exact built zip is chosen over another zip', pkwy_me_events_update_package_url( $release ), $ours );
pkwy_me_events_assert( 'no zipball fallback',
	pkwy_me_events_update_package_url( array( 'tag_name' => 'v1.2.0', 'zipball_url' => 'https://api.github.com/repos/pkwydigital/pkwy-me-events/zipball/v1.2.0' ) ),
	'' );
pkwy_me_events_assert( 'a pkwy-me-events.zip hosted elsewhere is refused',
	pkwy_me_events_update_package_url( array( 'assets' => array( array( 'name' => 'pkwy-me-events.zip', 'browser_download_url' => 'https://example.com/pkwy-me-events.zip' ) ) ) ),
	'' );
pkwy_me_events_assert( 'nothing usable returns empty', pkwy_me_events_update_package_url( array( 'tag_name' => 'v1.2.0' ) ), '' );

// --- is a package ours ----------------------------------------------------
pkwy_me_events_assert( 'ours: release download', pkwy_me_events_update_package_is_ours( $ours ), true );
pkwy_me_events_assert( 'ours: other repo refused', pkwy_me_events_update_package_is_ours( 'https://github.com/someone/pkwy-me-events/releases/download/v9/pkwy-me-events.zip' ), false );
pkwy_me_events_assert( 'ours: wordpress.org refused', pkwy_me_events_update_package_is_ours( 'https://downloads.wordpress.org/plugin/pkwy-me-events.9.0.zip' ), false );
pkwy_me_events_assert( 'ours: lookalike host refused', pkwy_me_events_update_package_is_ours( 'https://github.com/pkwydigital/pkwy-me-events.evil.example/x.zip' ), false );
pkwy_me_events_assert( 'ours: http refused', pkwy_me_events_update_package_is_ours( 'http://github.com/pkwydigital/pkwy-me-events/releases/download/v1/pkwy-me-events.zip' ), false );

// --- forced auto-update only for our own package --------------------------
// A wordpress.org plugin with the same slug would otherwise be auto-installed
// on every site (audit 2026-11-14).
$item_ours  = (object) array( 'plugin' => PKWY_ME_EVENTS_BASENAME, 'package' => $ours );
$item_other = (object) array( 'plugin' => PKWY_ME_EVENTS_BASENAME, 'package' => 'https://downloads.wordpress.org/plugin/pkwy-me-events.9.0.zip' );
pkwy_me_events_assert( 'auto: our package is forced on', pkwy_me_events_update_force_auto( null, $item_ours ), true );
pkwy_me_events_assert( 'auto: a foreign package keeps the site default', pkwy_me_events_update_force_auto( null, $item_other ), null );
pkwy_me_events_assert( 'auto: another plugin untouched', pkwy_me_events_update_force_auto( false, (object) array( 'plugin' => 'x/x.php', 'package' => $ours ) ), false );

// --- the unpacked package must be this plugin at the offered version -------
// A zip with the wrong root would make WordPress delete pkwy-me-events/ on every
// site, updater included, with no way back (audit 2026-11-14).
$tmp = sys_get_temp_dir() . '/pkwy-me-events-src-' . getmypid();
@mkdir( $tmp . '/pkwy-me-events', 0777, true );
file_put_contents( $tmp . '/pkwy-me-events/pkwy-me-events.php', "<?php\n/**\n * Plugin Name: Parkway ME Events\n * Version:     1.4.0\n */\n" );
pkwy_me_events_assert( 'source: right plugin and version passes', pkwy_me_events_update_source_problem( $tmp . '/pkwy-me-events/', '1.4.0' ), '' );
pkwy_me_events_assert( 'source: version mismatch refused', pkwy_me_events_update_source_problem( $tmp . '/pkwy-me-events/', '1.5.0' ) !== '', true );
pkwy_me_events_assert( 'source: wrong root refused', pkwy_me_events_update_source_problem( $tmp . '/', '1.4.0' ) !== '', true );
@mkdir( $tmp . '/other', 0777, true );
file_put_contents( $tmp . '/other/pkwy-me-events.php', "<?php\n/**\n * Plugin Name: Something Else\n * Version:     1.4.0\n */\n" );
pkwy_me_events_assert( 'source: another plugin refused', pkwy_me_events_update_source_problem( $tmp . '/other/', '1.4.0' ) !== '', true );
pkwy_me_events_assert( 'source: unknown expected version checks identity only', pkwy_me_events_update_source_problem( $tmp . '/pkwy-me-events/', '' ), '' );

// --- "Check again" on Dashboard, Updates refetches the release -------------
pkwy_me_events_assert( 'refetch on force-check', pkwy_me_events_update_should_refetch( array( 'force-check' => '1' ) ), true );
pkwy_me_events_assert( 'no refetch otherwise', pkwy_me_events_update_should_refetch( array() ), false );

// --- the header names where updates come from ------------------------------
$head = file_get_contents( __DIR__ . '/../pkwy-me-events.php' );
pkwy_me_events_assert( 'header: Update URI points at the repo', (bool) preg_match( '/^ \* Update URI:\s+https:\/\/github\.com\/pkwydigital\/pkwy-me-events\s*$/m', $head ), true );

// --- signed releases (2026-11-15) -------------------------------------------
// Every update must carry pkwy-me-events.zip.sig, an Ed25519 signature made
// with a key that lives only in Parkway's Keychain. Taking over the GitHub
// account is then not enough to push code to every site.
pkwy_me_events_assert( 'two trusted keys, primary and backup', pkwy_me_events_update_signing_keys(), array(
	'N2tGO3ECp20L9TvccWAkxqWVKVGYpa69M9560EiYc94=',
	'yVz85jt2hVUIXEHRf4KTIeVto/hXQG7ucyc7OzxGSeo=',
) );
pkwy_me_events_assert( 'signature sits beside our package', pkwy_me_events_update_signature_url( $ours ), $ours . '.sig' );
pkwy_me_events_assert( 'no signature url for a foreign package', pkwy_me_events_update_signature_url( 'https://example.com/pkwy-me-events.zip' ), '' );

$k1   = sodium_crypto_sign_keypair();
$k2   = sodium_crypto_sign_keypair();
$k3   = sodium_crypto_sign_keypair();
$keys = array( base64_encode( sodium_crypto_sign_publickey( $k1 ) ), base64_encode( sodium_crypto_sign_publickey( $k2 ) ) );
$zip  = $tmp . '/signed.zip';
file_put_contents( $zip, 'PK pretend zip bytes ' . str_repeat( 'x', 500 ) );
$sig1 = base64_encode( sodium_crypto_sign_detached( file_get_contents( $zip ), sodium_crypto_sign_secretkey( $k1 ) ) );
$sig2 = base64_encode( sodium_crypto_sign_detached( file_get_contents( $zip ), sodium_crypto_sign_secretkey( $k2 ) ) );
$sig3 = base64_encode( sodium_crypto_sign_detached( file_get_contents( $zip ), sodium_crypto_sign_secretkey( $k3 ) ) );
pkwy_me_events_assert( 'signed with the primary key: accepted', pkwy_me_events_update_signature_problem( $zip, $sig1 . "\n", $keys ), '' );
pkwy_me_events_assert( 'signed with the backup key: accepted', pkwy_me_events_update_signature_problem( $zip, $sig2, $keys ), '' );
pkwy_me_events_assert( 'signed with another key: refused', pkwy_me_events_update_signature_problem( $zip, $sig3, $keys ) !== '', true );
pkwy_me_events_assert( 'no signature: refused', pkwy_me_events_update_signature_problem( $zip, '', $keys ) !== '', true );
pkwy_me_events_assert( 'malformed signature: refused', pkwy_me_events_update_signature_problem( $zip, 'not base64 !!', $keys ) !== '', true );
pkwy_me_events_assert( 'short signature: refused', pkwy_me_events_update_signature_problem( $zip, base64_encode( 'short' ), $keys ) !== '', true );
pkwy_me_events_assert( 'no trusted keys: refused', pkwy_me_events_update_signature_problem( $zip, $sig1, array() ) !== '', true );
pkwy_me_events_assert( 'malformed trusted key is skipped, good one still works', pkwy_me_events_update_signature_problem( $zip, $sig2, array( 'junk', $keys[1] ) ), '' );
pkwy_me_events_assert( 'missing zip: refused', pkwy_me_events_update_signature_problem( $tmp . '/nope.zip', $sig1, $keys ) !== '', true );
file_put_contents( $zip, 'tampered', FILE_APPEND );
pkwy_me_events_assert( 'tampered zip: refused', pkwy_me_events_update_signature_problem( $zip, $sig1, $keys ) !== '', true );

pkwy_me_events_results();
