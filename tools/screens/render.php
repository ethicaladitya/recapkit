<?php
/**
 * Renders the plugin's admin screens as standalone HTML pages (wp-admin styles and the plugin's scripts, loaded from
 * the site by URL) for wp.org screenshots. Run on a test site: wp eval-file render.php <out-dir>
 * Uses a sample template and report it creates and deletes; changes no settings.
 *
 * @package Handover
 */

defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once HANDOVER_PATH . 'includes/class-handover-builder.php';

$out = rtrim( (string) ( $args[0] ?? '/tmp/handover-screens' ), '/' );
wp_mkdir_p( $out );
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );

// Neutral sample branding for the screenshots only (not saved).
add_filter(
	'option_handover_settings',
	static function ( $s ) {
		return array_merge( (array) $s, array( 'company' => 'Northstar Studio', 'logo' => 0, 'accent' => '#2f5bea', 'cover' => 'bold', 'footer' => '© {year} {company}', 'review' => false ) );
	}
);

$page = static function ( $file, $title, $body, array $scripts = array(), $width_class = '', $extra = '' ) use ( $out ) {
	wp_styles()->done  = array(); // every page is its own document: print the styles and scripts again
	wp_scripts()->done = array();
	ob_start();
	wp_print_styles( array( 'common', 'forms', 'buttons', 'dashicons', 'list-tables', 'edit', 'admin-menu', 'wp-color-picker', 'editor-buttons', 'handover-admin' ) );
	$styles = ob_get_clean();
	ob_start();
	wp_print_scripts( $scripts );
	$js = ob_get_clean();
	$html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . esc_html( $title ) . '</title>' . $styles
		. '<style>html,body{background:#f0f0f1;margin:0}#wpcontent{margin-left:0;padding:8px 28px 40px}' . '.notice{display:none}</style></head>'
		. '<body class="wp-admin wp-core-ui js ' . esc_attr( $width_class ) . '"><div id="wpwrap"><div id="wpcontent"><div id="wpbody"><div id="wpbody-content">'
		. $body . '</div></div></div></div>' . $js . $extra . '</body></html>';
	file_put_contents( $out . '/' . $file, $html );
	echo $file, "\n";
};
wp_register_style( 'handover-admin', HANDOVER_URL . 'assets/css/admin.css', array(), HANDOVER_VERSION );
// WordPress registers its colour picker only on admin pages; register it here so the Settings screen draws it.
if ( ! wp_script_is( 'wp-color-picker', 'registered' ) ) {
	wp_register_script( 'iris', admin_url( 'js/iris.min.js' ), array( 'jquery-ui-draggable', 'jquery-ui-slider', 'jquery-touch-punch' ), '1.1.1', true );
	wp_register_script( 'wp-color-picker', admin_url( 'js/color-picker.min.js' ), array( 'iris', 'wp-i18n' ), false, true );
}

// Sample template (care starter) and a filled-in report.
$tid = Handover_Templates::save( 0, 'Monthly website care', Handover_Templates::starter( 'care' ), true );
$t   = Handover_Templates::get( $tid );

// 1. Builder, with the checklist block open.
$_GET = array( 'page' => 'handover-templates', 'action' => 'edit', 'template' => $tid );
Handover_Builder::assets( 'handover_report_page_handover-templates' );
ob_start();
Handover_Builder::page();
$page( 'builder.html', 'Template builder', ob_get_clean(), array( 'handover-builder' ) );

// 2. Starters.
$_GET = array( 'action' => 'new' );
ob_start();
Handover_Builder::page();
$page( 'starters.html', 'Add template', ob_get_clean() );

// 3. Report screen: the boxes as wp-admin draws them.
$rid = wp_insert_post( array( 'post_type' => 'handover_report', 'post_status' => 'publish', 'post_title' => 'Northwind Bakery – Monthly website care' ) );
update_post_meta( $rid, Handover_Reports::META_TEMPLATE, $tid );
update_post_meta( $rid, Handover_Reports::META_DEF, wp_slash( array( 'name' => $t['name'], 'cover' => $t['cover'], 'sections' => $t['sections'] ) ) );
$values = array();
foreach ( $t['sections'] as $s ) {
	foreach ( $s['blocks'] as $b ) {
		$c = $b['config'];
		if ( 'callout' === $b['type'] ) {
			$values[ $b['id'] ] = 'All updates applied, no downtime, and the home page loads 0.6s faster.';
		} elseif ( 'facts' === $b['type'] ) {
			$values[ $b['id'] ] = array_combine( wp_list_pluck( $c['rows'], 'id' ), array( 'Growth plan', '4.5 of 6', '15 December 2026' ) );
		} elseif ( 'text' === $b['type'] && 'Summary' === $b['label'] ) {
			$values[ $b['id'] ] = 'A quiet, healthy month. We updated WordPress and two plugins, checked that last week\'s backup restores cleanly, and resized the images on the home page.'; // plain: the editor shows in text mode in the screenshot
		} elseif ( 'text' === $b['type'] ) {
			$values[ $b['id'] ] = '<p>Replace the slider on the home page with a single image: it is the slowest part of the page on phones. We can do it within this month\'s plan hours.</p>';
		} elseif ( 'table' === $b['type'] ) {
			$cols = wp_list_pluck( $c['columns'], 'id' );
			$rows = 'Updates applied' === $b['label']
				? array( array( 'WordPress', '7.1.4', '7.1.5' ), array( 'Contact form plugin', '5.9', '6.0' ), array( 'SEO plugin', '24.1', '24.3' ) )
				: array( array( '4 Nov', 'Resized home page images', '1.5 h' ), array( '12 Nov', 'Fixed mobile menu overlap', '1 h' ), array( '20 Nov', 'Monthly updates and checks', '2 h' ) );
			$values[ $b['id'] ] = array_map( static function ( $r ) use ( $cols ) { return array_combine( $cols, $r ); }, $rows );
		} elseif ( 'metrics' === $b['type'] ) {
			$nums = array( array( '99.95', '100' ), array( '2.4', '1.8' ), array( '61', '78' ), array( '1240', '1395' ) );
			foreach ( $c['metrics'] as $i => $m ) {
				$values[ $b['id'] ][ $m['id'] ] = array( 'b' => $nums[ $i ][0], 'a' => $nums[ $i ][1] );
			}
		} elseif ( 'links' === $b['type'] ) {
			$values[ $b['id'] ] = array( array( 't' => 'How to add a blog post (video)', 'u' => 'https://example.com/videos/blog-post' ), array( 't' => 'Uptime dashboard', 'u' => 'https://status.example.com' ) );
		} elseif ( 'checklist' === $b['type'] ) {
			$st = array( 'done', 'done', 'done', 'done', 'done', 'todo', 'na', 'done' );
			foreach ( $c['items'] as $i => $it ) {
				$values[ $b['id'] ][ $it['id'] ] = array( 's' => $st[ $i ], 'n' => 5 === $i ? 'Scheduled for next week' : '' );
			}
		}
	}
}
update_post_meta( $rid, Handover_Reports::META_VALUES, wp_slash( $values ) );
update_post_meta( $rid, Handover_Reports::META_DETAILS, array( 'client' => 'Northwind Bakery', 'website' => 'https://northwind.example', 'date' => '2026-11-28', 'period' => 'November 2026', 'prepared' => '' ) );
$post = get_post( $rid );
$box  = static function ( $title, $cb ) {
	ob_start();
	$cb();
	return '<div class="postbox"><div class="postbox-header"><h2 class="hndle">' . esc_html( $title ) . '</h2></div><div class="inside">' . ob_get_clean() . '</div></div>';
};
$main = $box( 'Client and report', static function () use ( $post ) { Handover_Reports::box_details( $post ); } );
foreach ( array_slice( $t['sections'], 0, 2 ) as $section ) {
	$main .= $box( $section['title'], static function () use ( $post, $section ) { Handover_Reports::box_section( $post, array( 'args' => array( 'section' => $section ) ) ); } );
}
$side = $box( 'Report', static function () use ( $post ) { Handover_Reports::box_report( $post ); } );
$body = '<div class="wrap"><h1 class="wp-heading-inline">Edit report</h1><div id="poststuff"><div id="post-body" class="metabox-holder columns-2">'
	. '<div id="post-body-content"><div id="titlediv"><div id="titlewrap"><input type="text" id="title" value="' . esc_attr( $post->post_title ) . '" size="30"></div></div><p class="handover-template-name">Template: Monthly website care</p></div>'
	. '<div id="postbox-container-1" class="postbox-container">' . $side . '</div><div id="postbox-container-2" class="postbox-container">' . $main . '</div></div></div></div>';
wp_scripts()->done = array();
ob_start();
_WP_Editors::print_tinymce_scripts();
wp_print_scripts( array( 'quicktags', 'editor' ) );
_WP_Editors::editor_js();
$editor = ob_get_clean();
$page( 'report.html', 'Edit report', $body, array(), 'post-php', $editor );

// 4. Settings.
ob_start();
Handover_Settings::page();
$page( 'settings.html', 'Report settings', ob_get_clean(), array( 'handover-settings' ) );

// 5. The PDF, for the first screenshot.
file_put_contents( $out . '/report.pdf', Handover_PDF::build( Handover_Render::data( $rid ) )->output() );
echo "report.pdf\n";

wp_delete_post( $rid, true );
wp_delete_post( $tid, true );
