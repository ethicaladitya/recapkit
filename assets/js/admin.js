/**
 * Shared on the plugin's screens: buttons with data-confirm ask first.
 */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest ? e.target.closest( '[data-confirm]' ) : null;
		if ( button && ! window.confirm( button.getAttribute( 'data-confirm' ) ) ) {
			e.preventDefault();
		}
	} );
}() );
