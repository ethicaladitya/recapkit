<?php
/**
 * Fixes class names Strauss can't see because they're built at runtime. Build-time only. Fails the build when a patch
 * no longer applies, so a dependency update that moves the code is noticed.
 */
$handover_root    = dirname( __DIR__, 2 );
$handover_patches = [
	// php-font-lib builds the directory-entry class name from the font type; used for every TTF font.
	'vendor-prefixed/dompdf/php-font-lib/src/FontLib/TrueType/File.php' => [
		'"FontLib\\\\$type\\\\TableDirectoryEntry"' => '"Handover\\\\Vendor\\\\FontLib\\\\$type\\\\TableDirectoryEntry"',
		// getFontType() reads the font type as the 2nd namespace part; with the prefix it's the 2nd-last.
		'return $class_parts[1];'                   => 'return $class_parts[ count( $class_parts ) - 2 ];',
	],
];
foreach ( $handover_patches as $handover_file => $handover_pairs ) {
	$handover_path = $handover_root . '/' . $handover_file;
	$handover_code = (string) file_get_contents( $handover_path );
	foreach ( $handover_pairs as $handover_from => $handover_to ) {
		if ( false !== strpos( $handover_code, $handover_to ) ) {
			continue;
		}
		if ( false === strpos( $handover_code, $handover_from ) ) {
			fwrite( STDERR, "prefix patch no longer applies in $handover_file: $handover_from\n" );
			exit( 1 );
		}
		$handover_code = str_replace( $handover_from, $handover_to, $handover_code );
	}
	file_put_contents( $handover_path, $handover_code );
}
echo "Prefix patches applied.\n";
