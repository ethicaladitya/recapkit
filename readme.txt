=== RecapKit – Client & Website Reports for Agencies ===
Contributors: ethicaladitya
Tags: client report, website report, maintenance report, pdf report, agency
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build report templates from simple blocks, fill them in for each client and send a branded PDF.

== Description ==

RecapKit turns the work you do for clients into clear, branded reports: monthly care reports, project handovers, audits, or anything else you deliver.

**Templates you design.** A template is a list of sections, each made of blocks:

* **Text** written per report, with basic formatting
* **Fixed text** that's the same in every report
* **Details**: label and value pairs, such as plan, period or contact
* **Checklist**: tasks marked done, not done or not applicable (unanswered items are left out)
* **Table** with the columns you choose
* **Before & after** numbers, with the change worked out and coloured
* **Images** from the media library, with captions
* **Links** to docs, dashboards or recordings
* **Highlight**: a short coloured box for the key point
* **Code**: code, commands or settings, kept exactly as typed
* **Sign-off** with names and dates, or blank lines to sign on paper

Drag sections and blocks into place, preview the template with sample content, and save. Start blank or from a ready-made template: monthly website care, project handover or website audit.

**Reports in minutes.** Pick a template, fill in the client's details and the blocks, preview, download the PDF. Each report keeps the version of the template it was made from, so improving a template never changes reports you've already sent.

**The next report in one click.** Monthly client? Choose "Start next report" on last month's report. The client, template and links are carried over, the period moves on, and last month's "after" numbers become this month's "before". Details, checklists, texts, tables, sign-off and approval start fresh, and the report you already sent stays exactly as it was.

**Your brand.** Logo, accent colour, a bold or clean cover, your own footer on every page, and A4 or US Letter paper.

**Make it yours.** Add your own CSS in Settings, or override anything in code: copy the report template into your theme, or use the filters for the report data, each block, the styles, the paper and the file name.

**Optional approval.** Turn on review and reports carry a watermark until an approver signs them off; approved reports are locked.

**Share templates.** Export templates to a file and import them on another site.

= Privacy =

RecapKit makes no requests to outside services and adds nothing to your site's front end. Reports, templates and PDFs stay on your site; reports have no public pages.

= Credits =

PDFs are made with [Dompdf](https://github.com/dompdf/dompdf) (LGPL-2.1), bundled with php-font-lib (LGPL-2.1), php-svg-lib (LGPL-3.0), masterminds/html5 (MIT) and sabberworm/php-css-parser (MIT), and the DejaVu fonts (Bitstream Vera licence). Reports are set in Roboto (SIL Open Font License 1.1, see assets/fonts/OFL.txt).


== Installation ==

1. Install and activate the plugin.
2. Go to **Reports › Templates** and start from a ready-made template or a blank one.
3. Set your logo and colours in **Reports › Settings**.
4. Go to **Reports › Add report**, pick a template and fill it in.

== Frequently Asked Questions ==

= Who can write reports? =

Anyone who can write posts (Authors and up) can add and edit their own reports; Editors and Administrators can edit everyone's. Only Administrators manage templates and settings.

= Are reports public? =

No. Reports have no public pages. They're seen in wp-admin and shared as PDFs.

= Does editing a template change old reports? =

No. A report copies its template when it's created. Later changes to the template only affect new reports.

= The PDF button shows a page instead of a download =

Your server lacks something the PDF library needs (the PHP mbstring, dom or gd extension). RecapKit then shows the report in the browser so you can use Print › Save as PDF, and says what's missing.

= How do I make next month's report for the same client? =

Open last month's report, or find it in the list, and choose **Start next report**. You get a new report for the same client on the current version of its template. The client's name and website, the links and last month's numbers (as "before") are filled in. Plan and other details blocks, checklists, tables, images and sign-off are empty, and texts go back to the template's own. Check that the links still apply. The period moves on when it's written like "November 2026", "2026-11" or "Q4 2026"; otherwise you type it. A title that names the period moves on with it; any other title is made again from the client and template. The new report is kept once you save it.

= Can I put passwords in a report? =

Please don't. PDFs get forwarded. Share passwords through a password manager.

= Can I change how the PDF looks? =

Yes, in three ways:

1. **Custom CSS** (Reports › Settings): rules you add there come after RecapKit's own, so they win. Use pt and mm for sizes in PDFs. For example, `.section-head h2 { font-size: 18pt; }`.
2. **Your own template**: copy `wp-content/plugins/recapkit/templates/report.php` to `recapkit/report.php` in your child theme and edit the copy. RecapKit uses it for every PDF and preview. Plugin updates don't touch it.
3. **Filters**, in a small plugin or your theme's functions.php:

* `recapkit_report_data` ($data, $post_id): change anything the report shows: cover title, client details, branding, sections and blocks.
* `recapkit_block_html` ($html, $block, $value, $images): replace or adjust the HTML of one block.
* `recapkit_report_css` ($css, $data, $web): add CSS in code.
* `recapkit_report_html` ($html, $data, $web): the finished HTML, just before it becomes a PDF or a preview.
* `recapkit_pdf_paper` ($size, $data): a4, letter, legal or a5.
* `recapkit_pdf_filename` ($name, $data): the download's file name.
* `recapkit_template_file` ($file): load the report template from anywhere.
* `recapkit_starters` ($starters): add, change or remove the ready-made templates on the Templates screen.

= What happens to my data if I delete the plugin? =

It stays, unless you tick "Delete all reports, templates and settings when the plugin is deleted" in Reports › Settings first.

== Screenshots ==

1. A finished report: the cover and the first pages of the PDF.
2. The template builder: sections of blocks, reordered by dragging.
3. Filling in a report from its template.
4. Starting a template from blank or a ready-made one.
5. Branding: logo, accent colour, cover style and footer.
6. Start next report: the same client and template, with the period moved on and a fresh draft status.

== Changelog ==

= 1.3.0 =
* New: Start next report. One click on a saved report starts the next period's report for the same client: client, template and links carried over, the period moved on, and the previous "after" numbers as the new "before". Details, checklists, texts, tables, images, sign-off and approval start fresh. The original report isn't changed.

= 1.2.0 =
* New: Custom CSS in Settings, added after RecapKit's styles in every PDF and preview.
* New: paper size setting, A4 or US Letter. The cover adapts to the page.
* New: override the report template from your theme (recapkit/report.php), and filters for the report data, each block's HTML, CSS, the finished HTML, paper size, file name, template file and starter templates. See the FAQ.

= 1.1.4 =
* PDF: the details card on the cover now keeps the same margin on both sides.
* PDF: status and change badges line up with the text of their row.
* The Report box with the Save button stays in view while you scroll a long report.
* Tested with WordPress 7.2.

= 1.1.3 =
* New name: RecapKit.
* The import screen now checks a nonce before showing an uploaded file's templates.

= 1.1.2 =
* A report you start but never save no longer stays in the list: it's removed automatically after a week, like an unsaved post.
* Before a report's first save, its side box says why Preview and PDF aren't there yet.

= 1.1.1 =
* The plugin zip leaves out the bundled libraries' development files (test configuration, a command-line script, readmes).
* Code follows the WordPress Coding Standards throughout.

= 1.1.0 =
* New Code block: code, commands or settings kept exactly as typed, in a monospace font.
* Small percentage changes in Before & after keep one decimal (+0.1% instead of +0%).

= 1.0.0 =
* First release: template builder with ten block types, four starter templates, reports with preview and PDF, branding, optional approval, template export and import.

== Upgrade Notice ==

= 1.3.0 =
Repeat monthly client reports in one click: start the next period's report from the last one.

= 1.2.0 =
Make reports your own: Custom CSS, US Letter paper, theme template overrides and developer filters.

= 1.1.4 =
Cleaner PDF layout and an always-visible Save button on long reports.

= 1.1.3 =
New name, RecapKit, and a security hardening on template import.

= 1.1.2 =
Unsaved new reports no longer clutter the list.

= 1.1.1 =
Housekeeping: smaller package, no changes to how reports work.

= 1.1.0 =
Adds a Code block for templates.

= 1.0.0 =
First release.
