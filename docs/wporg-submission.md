# Submitting Handover to WordPress.org

Everything below is ready in this repo. The steps marked **you** need your WordPress.org account.

## What's ready

| Item | Where | Status |
|---|---|---|
| Plugin zip | `build/handover-reports.zip` (run `tools/build-zip.sh`), also attached to each GitHub release | folder `handover-reports/`, development files left out |
| readme.txt | repo root | standard sections only; Contributors `ethicaladitya`; Tested up to 7.1; Stable tag = plugin version |
| Icon | `.wordpress-org/icon-128x128.png`, `icon-256x256.png` | for SVN `assets/` |
| Banner | `.wordpress-org/banner-772x250.png`, `banner-1544x500.png` | for SVN `assets/` |
| Screenshots | `.wordpress-org/screenshot-1.png` … `screenshot-5.png` | captions are in readme.txt › Screenshots, in the same order |
| SVN release | `tools/svn-release.sh` | after approval |

Checks run on the release build (see the last release's notes in GitHub for the date):

- Plugin Check, all categories and the experimental checks: no errors, no warnings.
- WordPress Coding Standards with prefixes `handover` / `Handover` and text domain `handover-reports`: clean (only doc-comment style left).
- PHPCompatibilityWP, PHP 7.4 and newer: clean.
- Tests on a test site: `tests/smoke.php`, `tests/screens.php`, `tests/flows.php`.
- No calls to outside services; no tracking; nothing on the front end.

## 1. Submit (you)

1. Sign in at https://wordpress.org/ as **ethicaladitya**, and turn on two-factor authentication if it isn't on (the plugin directory asks for it).
2. Go to https://wordpress.org/plugins/developers/add/
3. Upload `build/handover-reports.zip` and accept the guidelines.
4. **The slug.** WordPress.org makes the slug from the plugin name, so "Handover – Service Reports for Agencies" would become `handover-service-reports-for-agencies`. The plugin's text domain, folder and prefixes all use `handover-reports`, so ask for that slug:
   - if the upload page shows the slug it will use, and it isn't `handover-reports`, reply to the confirmation email right away with: *"Please set the slug to handover-reports. It matches the plugin's text domain and folder (checked: it's not in use)."*
   - the slug can only be changed **before** approval.
5. You get an automated email with a review queue position. Reviews usually take a few days to a few weeks.

## 2. If the reviewers ask for changes

- Reply to their email (not a new submission), with what changed.
- Fix it here, bump the version (plugin header, `HANDOVER_VERSION`, readme Stable tag and Changelog), run the checks again, rebuild the zip, and upload it where their email says.
- Usual questions and the answers for this plugin:
  - *Prefix*: everything uses `handover_` / `Handover_`; the bundled Dompdf is namespaced `Handover\Vendor\` (Strauss), so it can't clash with another copy.
  - *Bundled libraries*: Dompdf and its libraries are GPL-compatible (LGPL/MIT), listed in readme › Credits; the build (`composer install`) is reproducible from `composer.json`.
  - *Direct file access*: every plugin PHP file starts with `defined( 'ABSPATH' ) || exit;`. The vendor files only declare classes.
  - *Remote requests*: none. Dompdf runs with remote loading turned off; images are read from the uploads folder only.
  - *Data on uninstall*: removed only when the "Delete all reports, templates and settings" setting is on; the font cache is always removed.

## 3. After approval (you, then the script)

1. You get SVN access at `https://plugins.svn.wordpress.org/handover-reports`.
2. Install Subversion if needed: `brew install subversion`.
3. Stage the release: `tools/svn-release.sh` (checks out SVN into `build/svn`, copies the build to `trunk`, the images to `assets`, and tags the version). Check the file list it prints.
4. Commit: `tools/svn-release.sh --commit` (asks for your SVN password: WordPress.org › Edit profile › Account & Security › SVN password).
5. The plugin page appears at https://wordpress.org/plugins/handover-reports/ within a few minutes; the banner, icon and screenshots can take a little longer.

For later releases: bump the version, run the checks, then `tools/svn-release.sh --commit`.
