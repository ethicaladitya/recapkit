<?php
/**
 * Fixes class names Strauss can't see because they're built at runtime. Build-time only. Fails the build when a patch
 * no longer applies, so a dependency update that moves the code is noticed.
 */
$recapkit_root    = dirname( __DIR__, 2 );
$recapkit_patches = [
	// php-font-lib builds the directory-entry class name from the font type; used for every TTF font.
	'vendor-prefixed/dompdf/php-font-lib/src/FontLib/TrueType/File.php' => [
		'"FontLib\\\\$type\\\\TableDirectoryEntry"' => '"RecapKit\\\\Vendor\\\\FontLib\\\\$type\\\\TableDirectoryEntry"',
		// getFontType() reads the font type as the 2nd namespace part; with the prefix it's the 2nd-last.
		'return $class_parts[1];'                   => 'return $class_parts[ count( $class_parts ) - 2 ];',
	],
];
foreach ( $recapkit_patches as $recapkit_file => $recapkit_pairs ) {
	$recapkit_path = $recapkit_root . '/' . $recapkit_file;
	$recapkit_code = (string) file_get_contents( $recapkit_path );
	foreach ( $recapkit_pairs as $recapkit_from => $recapkit_to ) {
		if ( false !== strpos( $recapkit_code, $recapkit_to ) ) {
			continue;
		}
		if ( false === strpos( $recapkit_code, $recapkit_from ) ) {
			fwrite( STDERR, "prefix patch no longer applies in $recapkit_file: $recapkit_from\n" );
			exit( 1 );
		}
		$recapkit_code = str_replace( $recapkit_from, $recapkit_to, $recapkit_code );
	}
	file_put_contents( $recapkit_path, $recapkit_code );
}
echo "Prefix patches applied.\n";
