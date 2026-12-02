<?php
/**
 * Smoke test, run on a test site: wp eval-file tests/smoke.php [keep]
 * Makes a template from every starter, a report from each with sample values, renders it to HTML and PDF
 * (/tmp/recapkit-<starter>.pdf) and checks the result. Deletes what it made unless "keep" is passed.
 *
 * @package RecapKit
 */

defined( 'ABSPATH' ) || exit;
require_once RECAPKIT_PATH . 'includes/class-recapkit-builder.php';

$keep   = in_array( 'keep', (array) ( $args ?? array() ), true );
$sample = new ReflectionMethod( 'RecapKit_Builder', 'sample' );
$sample->setAccessible( true );
$fail = 0;
$made = array();
$ok   = static function ( $cond, $what ) use ( &$fail ) {
	echo ( $cond ? '  ok   ' : '  FAIL ' ) . $what . "\n";
	$fail += $cond ? 0 : 1;
};

foreach ( RecapKit_Templates::starters() as $key => $starter ) {
	echo "$key\n";
	$tid = RecapKit_Templates::save( 0, $starter['name'], $starter, true );
	$ok( is_int( $tid ), 'template saved' );
	$made[] = $tid;
	$t = RecapKit_Templates::get( $tid );
	$ok( count( $t['sections'] ) === count( $starter['sections'] ), 'all sections kept (' . count( $t['sections'] ) . ')' );

	$rid    = wp_insert_post( array( 'post_type' => 'recapkit_report', 'post_status' => 'publish', 'post_title' => 'Smoke – ' . $starter['name'] ) );
	$made[] = $rid;
	$values = array();
	foreach ( $t['sections'] as $section ) {
		foreach ( $section['blocks'] as $block ) {
			$v = RecapKit_Blocks::sanitize_value( $block, $sample->invoke( null, $block ) );
			if ( null !== $v && array() !== $v && '' !== $v ) {
				$values[ $block['id'] ] = $v;
			}
		}
	}
	update_post_meta( $rid, RecapKit_Reports::META_TEMPLATE, $tid );
	update_post_meta( $rid, RecapKit_Reports::META_DEF, wp_slash( array( 'name' => $t['name'], 'cover' => $t['cover'], 'sections' => $t['sections'] ) ) );
	update_post_meta( $rid, RecapKit_Reports::META_VALUES, wp_slash( $values ) );
	update_post_meta( $rid, RecapKit_Reports::META_DETAILS, array( 'client' => 'Northwind Bakery', 'website' => 'https://www.northwind.example', 'date' => '2026-11-28', 'period' => 'November 2026', 'prepared' => '' ) );

	$data = RecapKit_Render::data( $rid );
	$ok( count( $data['sections'] ) > 0, 'sections to print: ' . count( $data['sections'] ) );
	$html = RecapKit_PDF::render_html( $data );
	$ok( false !== strpos( $html, esc_html( $t['cover'] ) ), 'cover title in HTML' );
	$ok( false === stripos( $html, '<script' ), 'no script in report HTML' );
	$web = RecapKit_PDF::render_html( $data, true );
	$ok( false !== strpos( $web, 'class="sheet"' ), 'preview HTML has sheets' );
	try {
		$start = microtime( true );
		$pdf   = RecapKit_PDF::build( $data );
		$out   = $pdf->output();
		file_put_contents( '/tmp/recapkit-' . $key . '.pdf', $out );
		$ok( 0 === strpos( $out, '%PDF' ), sprintf( 'PDF built: %d pages, %d KB, %.1fs', $pdf->getCanvas()->get_page_count(), strlen( $out ) / 1024, microtime( true ) - $start ) );
	} catch ( Throwable $e ) {
		$ok( false, 'PDF: ' . $e->getMessage() );
	}
	$ok( RecapKit_PDF::filename( $data ) === 'northwind-bakery-' . sanitize_title( $t['name'] ) . '-2026-11-28.pdf', 'file name: ' . RecapKit_PDF::filename( $data ) );
}

if ( ! $keep ) {
	foreach ( $made as $id ) {
		wp_delete_post( $id, true );
	}
}
echo $fail ? "\n$fail FAILED\n" : "\nall passed\n";
