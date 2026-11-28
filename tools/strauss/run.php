<?php
/**
 * Runs Strauss from the plugin root (composer prefix-namespaces). Build-time only.
 *
 * Strauss's launcher would load ./vendor/autoload.php (the plugin's autoloader) when run from the plugin root, so
 * Strauss's own autoloader is loaded first.
 */
set_error_handler( static function () { return true; }, E_DEPRECATED | E_USER_DEPRECATED );
require __DIR__ . '/vendor/autoload.php';
restore_error_handler();
( new BrianHenryIE\Strauss\Console\Application( (string) \Composer\InstalledVersions::getPrettyVersion( 'brianhenryie/strauss' ) ) )->run();
