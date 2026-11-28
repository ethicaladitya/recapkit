/**
 * Settings: colour picker and logo from the media library.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '.handover-color' ).wpColorPicker();

		var $field = $( '.handover-logo-field' );
		var frame;
		$field.on( 'click', '.handover-logo-choose', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = wp.media( {
					title: handoverSettings.choose,
					button: { text: handoverSettings.use },
					library: { type: 'image' },
					multiple: false
				} );
				frame.on( 'select', function () {
					var a = frame.state().get( 'selection' ).first().toJSON();
					$field.find( '.handover-logo-id' ).val( a.id );
					$field.find( '.handover-logo-preview' ).attr( 'src', a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url ).prop( 'hidden', false );
					$field.find( '.handover-logo-remove' ).prop( 'hidden', false );
				} );
			}
			frame.open();
		} );
		$field.on( 'click', '.handover-logo-remove', function ( e ) {
			e.preventDefault();
			$field.find( '.handover-logo-id' ).val( '0' );
			$field.find( '.handover-logo-preview' ).attr( 'src', '' ).prop( 'hidden', true );
			$( this ).prop( 'hidden', true );
			$field.find( '.handover-logo-choose' ).trigger( 'focus' );
		} );
	} );
}( jQuery ) );
