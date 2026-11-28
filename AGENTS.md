Handover – Service Reports for Agencies: a generic WordPress plugin (slug handover-reports) for branded client reports built from templates, made for wp.org.

- Repo: github.com/ethicaladitya/wp-handover-reports (public). Never commit secrets, client data or anything specific to one company's process.
- Prefix `handover_` / `Handover_` everywhere (options, meta, hooks, post types `handover_report`, `handover_template`); Dompdf is bundled under `Handover\Vendor\` (`composer install` runs Strauss).
- Test only on a test site (`tools/deploy.sh [host] [wp-path]`, then `wp eval-file tests/smoke.php` and `tests/screens.php` there).
- Keep PHP 7.4 compatible; run PHPCompatibilityWP and Plugin Check before every release.
