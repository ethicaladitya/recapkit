/**
 * Report screen: add and remove table/link rows, pick images from the media library.
 */
( function ( $ ) {
	'use strict';

	var counter = Date.now();

	// Rows of tables and link lists: the next row is the block's <template> with a fresh index.
	$( document ).on( 'click', '.recapkit-add-row', function () {
		var $block = $( this ).closest( '.recapkit-block' );
		var $tbody = $block.find( 'table tbody' ).first();
		var html = $block.find( 'template.recapkit-row-template' ).html();
		if ( ! html ) {
			return;
		}
		var $row = $( html.replace( /__i__/g, 'n' + ( counter++ ) ) );
		$tbody.append( $row );
		$row.find( 'input' ).first().trigger( 'focus' );
	} );

	$( document ).on( 'click', '.recapkit-remove-row', function () {
		var $item = $( this ).closest( 'tr, li' );
		var $next = $item.next().length ? $item.next() : $item.prev();
		$item.remove();
		( $next.find( 'input, button' ).first().length ? $next.find( 'input, button' ).first() : $( '.recapkit-add-row, .recapkit-add-images' ).first() ).trigger( 'focus' );
	} );

	// Images: the media library, several at once.
	$( document ).on( 'click', '.recapkit-add-images', function ( e ) {
		e.preventDefault();
		var $block = $( this ).closest( '.recapkit-block' );
		var $list = $block.find( '.recapkit-images-input' );
		var html = $block.find( 'template.recapkit-image-template' ).html();
		var frame = wp.media( {
			title: recapkitReport.choose,
			button: { text: recapkitReport.use },
			library: { type: 'image' },
			multiple: 'add'
		} );
		frame.on( 'select', function () {
			frame.state().get( 'selection' ).each( function ( attachment ) {
				var a = attachment.toJSON();
				var $item = $( html.replace( /__i__/g, 'n' + ( counter++ ) ) );
				$item.find( '.recapkit-image-id' ).val( a.id );
				$item.find( 'img' ).attr( 'src', a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url );
				$item.find( 'input[type="text"]' ).val( a.caption || '' );
				$list.append( $item );
			} );
		} );
		frame.open();
	} );
}( jQuery ) );
