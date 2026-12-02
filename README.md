# RecapKit – Client & Website Reports for Agencies

A WordPress plugin for branded client reports: design templates from blocks (text, checklists, tables, before & after numbers, images, links, highlights, sign-off), fill them in per client, and send a PDF.

- Templates are built in **Reports › Templates**, from scratch or from a starter (monthly care, project handover, website audit).
- Each report keeps its own copy of the template, so template changes never alter sent reports.
- Branding (logo, accent colour, cover style, footer), optional approval with a draft watermark, template export/import.
- No outside services: everything stays on the site.

See [readme.txt](readme.txt) for the full description.

## Development

```bash
composer install          # builds vendor-prefixed/ (Dompdf under RecapKit\Vendor\) with Strauss
tools/deploy.sh           # copies the plugin to a test site over SSH
tools/build-zip.sh        # makes build/recapkit.zip
```

WordPress.org: see [docs/wporg-submission.md](docs/wporg-submission.md) (assets in `.wordpress-org/`, release with `tools/svn-release.sh`; screenshots are rebuilt with `tools/screens/`).

Tests run on a test site with WP-CLI: `wp eval-file tests/smoke.php` (see the file).

Requires PHP 7.4+ and WordPress 6.4+. GPL-2.0-or-later.
