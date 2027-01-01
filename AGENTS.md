RecapKit – Client & Website Reports for Agencies: a generic WordPress plugin (slug recapkit) for branded client reports built from templates, made for wp.org.

- Repo: github.com/ethicaladitya/recapkit (public). Never commit secrets, client data or anything specific to one company's process.
- Prefix `recapkit_` / `RecapKit_` everywhere (options, meta, hooks, post types `recapkit_report`, `recapkit_template`); Dompdf is bundled under `RecapKit\Vendor\` (`composer install` runs Strauss).
- Test only on a test site (`tools/deploy.sh [host] [wp-path]`, then `wp eval-file tests/smoke.php`, `tests/overrides.php`, `tests/next.php` and `tests/screens.php` there). Local test site: WordPress Studio in `.studio` (localhost:8882).
- Keep PHP 7.4 compatible; run PHPCompatibilityWP and Plugin Check before every release.
