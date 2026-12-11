<?php
/**
 * Override tests, run on a test site: wp eval-file tests/overrides.php
 * The ways people change RecapKit without editing it: Custom CSS and paper size settings, the theme template, and
 * the filters. Uses a template preview (no posts written) and removes every filter it adds.
 *
 * @package RecapKit
 */

defined( 'ABSPATH' ) || exit;
require_once RECAPKIT_PATH . 'includes/class-recapkit-builder.php';

$fail = 0;
$ok   = static function ( $cond, $what ) use ( &$fail ) {
	echo ( $cond ? '  ok   ' : '  FAIL ' ) . $what . "\n";
	$fail += $cond ? 0 : 1;
};
$sample = new ReflectionMethod( 'RecapKit_Builder', 'sample' );
$sample->setAccessible( true );
$starter = RecapKit_Templates::starter( 'care' );
$def     = RecapKit_Templates::sanitize( $starter );
$values  = array();
foreach ( $def['sections'] as $section ) {
	foreach ( $section['blocks'] as $block ) {
		$values[ $block['id'] ] = RecapKit_Blocks::sanitize_value( $block, $sample->invoke( null, $block ) );
	}
}
$details = array( 'client' => 'Northwind Bakery', 'website' => 'https://northwind.example', 'date' => '2026-11-28', 'period' => 'November 2026', 'prepared' => '' );
$make    = static function ( array $d = null ) use ( $starter, $def, $values, $details ) {
	return RecapKit_Render::assemble( 0, 'Override test', array_merge( $def, array( 'name' => $starter['name'] ) ), $values, null === $d ? $details : $d, false );
};
$settings = static function ( array $over ) {
	$f = static function ( $s ) use ( $over ) {
		return array_merge( (array) $s, $over );
	};
	add_filter( 'option_recapkit_settings', $f );
	return $f;
};

echo "Custom CSS setting\n";
$ok( RecapKit_Settings::css( 'a{color:red}</style><script>alert(1)</script>' ) === 'a{color:red}', 'tags (and script contents) stripped from custom CSS' );
$ok( false === strpos( RecapKit_Settings::css( 'b{content:"</style>"}' ), '</' ), 'custom CSS cannot close the style element' );
$ok( 20000 === strlen( RecapKit_Settings::css( str_repeat( 'a', 30000 ) ) ), 'custom CSS capped at 20000 characters' );
$saved = RecapKit_Settings::sanitize( array( 'css' => 'h2{color:#123456}', 'paper' => 'tabloid' ) );
$ok( 'h2{color:#123456}' === $saved['css'] && 'a4' === $saved['paper'], 'settings keep CSS, unknown paper falls back to A4' );
$f    = $settings( array( 'css' => '.section-head h2 { color: #0a0b0c; }' ) );
$data = $make();
$html = RecapKit_PDF::render_html( $data );
$web  = RecapKit_PDF::render_html( $data, true );
$ok( false !== strpos( $html, '#0a0b0c' ) && false !== strpos( $web, '#0a0b0c' ), 'custom CSS in the PDF and the preview' );
$ok( strpos( $html, '#0a0b0c' ) > strpos( $html, '.ho-code' ), 'custom CSS comes after RecapKit\'s styles' );
remove_filter( 'option_recapkit_settings', $f );

echo "Paper size\n";
$pages = static function ( array $d ) {
	$pdf = RecapKit_PDF::build( $d );
	return array( $pdf->getCanvas()->get_page_count(), round( $pdf->getCanvas()->get_width() ), round( $pdf->getCanvas()->get_height() ) );
};
$a4     = $pages( $make() );
$f      = $settings( array( 'paper' => 'letter' ) );
$letter = $pages( $make() );
$ok( array( 612.0, 792.0 ) === array( (float) $letter[1], (float) $letter[2] ), 'Letter setting: 612 x 792 pt pages' );
$ok( false !== strpos( RecapKit_PDF::render_html( $make(), true ), '215.9mm' ), 'Letter preview sheets are 215.9mm wide' );
$empty = $make();
$empty['sections'] = array();
$ok( 2 === $pages( $empty )[0], 'Letter cover fits on one page (empty report: cover + 1 page)' );
remove_filter( 'option_recapkit_settings', $f );
$ok( array( 595.0, 842.0 ) === array( (float) $a4[1], (float) $a4[2] ), 'A4 by default: 595 x 842 pt pages' );
$ok( 2 === $pages( $empty )[0], 'A4 cover fits on one page' );
$f = static function () {
	return 'a5';
};
add_filter( 'recapkit_pdf_paper', $f );
$a5 = $pages( $make() );
$ok( 420.0 === (float) $a5[1], 'recapkit_pdf_paper filter: A5' );
remove_filter( 'recapkit_pdf_paper', $f );
$f = static function () {
	return 'nonsense';
};
add_filter( 'recapkit_pdf_paper', $f );
$ok( 'a4' === RecapKit_PDF::paper( $make() )['size'], 'unknown paper from the filter falls back to A4' );
remove_filter( 'recapkit_pdf_paper', $f );

echo "Filters\n";
$f = static function ( $d, $post_id ) {
	$d['cover']             = 'Cover From Filter';
	$d['brand']['footer']   = 'Footer From Filter';
	$d['details']['client'] = 0 === $post_id ? 'Client From Filter' : $d['details']['client'];
	return $d;
};
add_filter( 'recapkit_report_data', $f, 10, 2 );
$html = RecapKit_PDF::render_html( $make() );
$ok( false !== strpos( $html, 'Cover From Filter' ) && false !== strpos( $html, 'Footer From Filter' ) && false !== strpos( $html, 'Client From Filter' ), 'recapkit_report_data changes cover, footer and details' );
remove_filter( 'recapkit_report_data', $f, 10 );

$f = static function ( $html, $block ) {
	return 'checklist' === $block['type'] ? '<p class="my-checks">Checks replaced</p>' : $html;
};
add_filter( 'recapkit_block_html', $f, 10, 2 );
$html = RecapKit_PDF::render_html( $make() );
$ok( false !== strpos( $html, 'Checks replaced' ) && false === strpos( $html, 'class="ho-checklist"' ), 'recapkit_block_html replaces one block type' );
remove_filter( 'recapkit_block_html', $f, 10 );

$f = static function ( $css ) {
	return $css . ' .my-filter-css { color: #fedcba; } </style><script>x</script>';
};
add_filter( 'recapkit_report_css', $f );
$html = RecapKit_PDF::render_html( $make() );
$ok( false !== strpos( $html, '#fedcba' ) && false === stripos( $html, '<script' ), 'recapkit_report_css adds CSS, cleaned like the setting' );
remove_filter( 'recapkit_report_css', $f );

$f = static function ( $html, $data, $web ) {
	return str_replace( '</body>', '<div class="my-end">' . ( $web ? 'web' : 'pdf' ) . '</div></body>', $html );
};
add_filter( 'recapkit_report_html', $f, 10, 3 );
$ok( false !== strpos( RecapKit_PDF::render_html( $make() ), 'my-end">pdf' ) && false !== strpos( RecapKit_PDF::render_html( $make(), true ), 'my-end">web' ), 'recapkit_report_html sees PDF and preview' );
remove_filter( 'recapkit_report_html', $f, 10 );

$f = static function () {
	return 'Monthly report – Northwind';
};
add_filter( 'recapkit_pdf_filename', $f );
$name = RecapKit_PDF::filename( $make() );
$ok( 'Monthly-report-Northwind.pdf' === $name, 'recapkit_pdf_filename: plain ASCII, always .pdf (' . $name . ')' );
remove_filter( 'recapkit_pdf_filename', $f );

echo "Theme template\n";
$dir  = trailingslashit( get_stylesheet_directory() ) . 'recapkit';
$file = $dir . '/report.php';
$had  = file_exists( $file );
if ( $had ) {
	echo "  skip theme override test: $file already exists\n";
} else {
	wp_mkdir_p( $dir );
	file_put_contents( $file, "<?php defined( 'ABSPATH' ) || exit; ?><html><body><h1 class=\"theme-copy\"><?php echo esc_html( \$data['cover'] ); ?></h1></body></html>" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- test fixture
	$html = RecapKit_PDF::render_html( $make() );
	$ok( false !== strpos( $html, 'class="theme-copy"' ), 'recapkit/report.php in the theme replaces the template' );
	$ok( 0 === strpos( RecapKit_PDF::build( $make() )->output(), '%PDF' ), 'PDF builds from the theme template' );
	wp_delete_file( $file );
	rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- test fixture
}
$f = static function () {
	return '/nope/missing.php';
};
add_filter( 'recapkit_template_file', $f );
$ok( RECAPKIT_PATH . 'templates/report.php' === RecapKit_PDF::template(), 'missing template from the filter falls back to the plugin\'s' );
remove_filter( 'recapkit_template_file', $f );

echo "Starters\n";
$f = static function ( $starters ) {
	$starters['seo'] = array(
		'name'        => 'SEO report',
		'description' => 'Rankings and fixes.',
		'cover'       => 'SEO Report',
		'sections'    => array(
			array(
				'title'  => 'Rankings',
				'blocks' => array( array( 'type' => 'text', 'label' => 'Summary' ) ),
			),
		),
	);
	$starters['broken'] = 'not an array';
	unset( $starters['blank'] );
	return $starters;
};
add_filter( 'recapkit_starters', $f );
$all = RecapKit_Templates::starters();
$ok( isset( $all['seo'] ) && ! isset( $all['broken'] ) && ! isset( $all['blank'] ), 'recapkit_starters adds, removes, and drops invalid starters' );
$clean = RecapKit_Templates::sanitize( RecapKit_Templates::starter( 'seo' ) );
$ok( 1 === count( $clean['sections'] ) && 'text' === $clean['sections'][0]['blocks'][0]['type'], 'a filtered starter is cleaned like any template' );
remove_filter( 'recapkit_starters', $f );
$ok( isset( RecapKit_Templates::starters()['blank'] ), 'starters back to normal' );

echo $fail ? "\n$fail FAILED\n" : "\nall passed\n";
