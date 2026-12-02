<?php
/**
 * Renders the admin screens as an administrator and reports PHP notices: wp eval-file tests/screens.php
 *
 * @package RecapKit
 */

defined( 'ABSPATH' ) || exit;
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
require_once RECAPKIT_PATH . 'includes/class-recapkit-builder.php';
require_once RECAPKIT_PATH . 'includes/class-recapkit-transfer.php';

$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admin[0] );
$notices = array();
set_error_handler(
	static function ( $no, $str, $file, $line ) use ( &$notices ) {
		if ( false !== strpos( $file, 'recapkit' ) ) {
			$notices[] = "$str in " . basename( $file ) . ":$line";
		}
		return true;
	}
);
$render = static function ( $label, $fn ) use ( &$notices ) {
	$before = count( $notices );
	ob_start();
	try {
		$fn();
	} catch ( Throwable $e ) {
		$notices[] = $label . ': ' . $e->getMessage() . ' ' . basename( $e->getFile() ) . ':' . $e->getLine();
	}
	$html = ob_get_clean();
	printf( "%-28s %6d bytes  %s\n", $label, strlen( $html ), count( $notices ) === $before ? 'clean' : 'NOTICES' );
	return $html;
};

$tid = RecapKit_Templates::save( 0, 'Screens test', RecapKit_Templates::starter( 'care' ), true );
$_GET = array();
$render( 'templates list', array( 'RecapKit_Builder', 'page' ) );
$_GET = array( 'action' => 'new' );
$render( 'starters', array( 'RecapKit_Builder', 'page' ) );
$_GET = array( 'action' => 'import' );
$render( 'import', array( 'RecapKit_Builder', 'page' ) );
$_GET = array( 'action' => 'edit', 'template' => $tid );
$html = $render( 'builder', array( 'RecapKit_Builder', 'page' ) );
echo strpos( $html, 'recapkit-builder-form' ) ? "  builder form present\n" : "  BUILDER FORM MISSING\n";
$_GET = array();
$render( 'add report chooser', array( 'RecapKit_Reports', 'chooser_page' ) );
$render( 'settings', array( 'RecapKit_Settings', 'page' ) );

// Report edit-screen boxes.
$rid = wp_insert_post( array( 'post_type' => 'recapkit_report', 'post_status' => 'publish', 'post_title' => 'Screens report' ) );
$t   = RecapKit_Templates::get( $tid );
update_post_meta( $rid, RecapKit_Reports::META_DEF, wp_slash( array( 'name' => $t['name'], 'cover' => $t['cover'], 'sections' => $t['sections'] ) ) );
$post = get_post( $rid );
$render( 'report box', static function () use ( $post ) { RecapKit_Reports::box_report( $post ); } );
$render( 'details box', static function () use ( $post ) { RecapKit_Reports::box_details( $post ); } );
foreach ( $t['sections'] as $section ) {
	$render( 'section: ' . substr( $section['title'], 0, 18 ), static function () use ( $post, $section ) { RecapKit_Reports::box_section( $post, array( 'args' => array( 'section' => $section ) ) ); } );
}
foreach ( array( 'recapkit_template', 'recapkit_client', 'recapkit_website', 'recapkit_date' ) as $col ) {
	$render( 'column ' . $col, static function () use ( $col, $rid ) { RecapKit_Reports::column( $col, $rid ); } );
}
wp_delete_post( $rid, true );
wp_delete_post( $tid, true );
restore_error_handler();
echo $notices ? "\nNOTICES:\n" . implode( "\n", array_unique( $notices ) ) . "\n" : "\nno PHP notices\n";
