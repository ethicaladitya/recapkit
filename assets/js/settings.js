/**
 * Settings: colour picker and logo from the media library.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '.recapkit-color' ).wpColorPicker();

		var $field = $( '.recapkit-logo-field' );
		var frame;
		$field.on( 'click', '.recapkit-logo-choose', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = wp.media( {
					title: recapkitSettings.choose,
					button: { text: recapkitSettings.use },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					$field.find( '.recapkit-logo-id' ).val( a.id );
					$field.find( '.recapkit-logo-preview' ).attr( 'src', a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url ).prop( 'hidden', false );
					$field.find( '.recapkit-logo-remove' ).prop( 'hidden', false );
				} );
			}
			frame.open();
		} );
		$field.on( 'click', '.recapkit-logo-remove', function ( e ) {
			e.preventDefault();
			$field.find( '.recapkit-logo-id' ).val( '0' );
			$field.find( '.recapkit-logo-preview' ).attr( 'src', '' ).prop( 'hidden', true );
			$( this ).prop( 'hidden', true );
			$field.find( '.recapkit-logo-choose' ).trigger( 'focus' );
		} );
	} );
}( jQuery ) );
