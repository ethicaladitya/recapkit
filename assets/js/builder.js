/**
 * Template builder: edits the template's sections and blocks as data, and posts them as JSON on save.
 * Every value is cleaned again on the server (Handover_Templates::sanitize()).
 */
( function ( $ ) {
	'use strict';

	var cfg = window.handoverBuilder;
	var t = cfg.i18n;
	var def = { sections: ( cfg.definition && cfg.definition.sections ) || [] };
	var open = {}; // block id => editor open
	var dirty = false;
	var $root = $( '#handover-sections' );
	var $form = $( '#handover-builder-form' );

	/* ------------------------------------------------------------ helpers */

	function uid( prefix ) {
		return prefix + Math.random().toString( 36 ).slice( 2, 9 );
	}

	function el( tag, attrs, children ) {
		var $e = $( document.createElement( tag ) );
		$.each( attrs || {}, function ( k, v ) {
			if ( 'text' === k ) {
				$e.text( v );
			} else if ( 'value' === k ) {
				$e.val( v );
			} else if ( 'class' === k ) {
				$e.addClass( v );
			} else if ( v !== false && v !== null && v !== undefined ) {
				$e.attr( k, true === v ? '' : v );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				$e.append( c );
			}
		} );
		return $e;
	}

	function iconButton( cls, icon, label, extra ) {
		return el( 'button', $.extend( { type: 'button', 'class': 'button-link hb-icon ' + cls, 'aria-label': label, title: label }, extra || {} ), [
			el( 'span', { 'class': 'dashicons dashicons-' + icon, 'aria-hidden': 'true' } )
		] );
	}

	function speak( text ) {
		if ( window.wp && wp.a11y && wp.a11y.speak ) {
			wp.a11y.speak( text );
		}
	}

	function changed() {
		dirty = true;
		stats();
	}

	function stats() {
		var blocks = 0;
		def.sections.forEach( function ( s ) {
			blocks += s.blocks.length;
		} );
		$( '.handover-stats' ).text( t.counts.replace( '%1$d', def.sections.length ).replace( '%2$d', blocks ) );
	}

	function findSection( id ) {
		for ( var i = 0; i < def.sections.length; i++ ) {
			if ( def.sections[ i ].id === id ) {
				return def.sections[ i ];
			}
		}
		return null;
	}

	function findBlock( id ) {
		for ( var i = 0; i < def.sections.length; i++ ) {
			for ( var j = 0; j < def.sections[ i ].blocks.length; j++ ) {
				if ( def.sections[ i ].blocks[ j ].id === id ) {
					return { section: def.sections[ i ], index: j, block: def.sections[ i ].blocks[ j ] };
				}
			}
		}
		return null;
	}

	function defaults( type ) {
		var label = cfg.types[ type ].label;
		switch ( type ) {
			case 'text': return { placeholder: '', 'default': '' };
			case 'note': return { content: '' };
			case 'facts': return { rows: [ { id: uid( 'r' ), label: t.label, placeholder: '' } ] };
			case 'checklist': return { items: [ { id: uid( 'i' ), label: label } ], notes: false };
			case 'table': return { columns: [ { id: uid( 'c' ), label: t.title }, { id: uid( 'c' ), label: t.columns } ] };
			case 'metrics': return { metrics: [ { id: uid( 'm' ), label: label, unit: '', better: 'up' } ], before: '', after: '' };
			case 'images': return { columns: 1 };
			case 'links': return { defaults: [] };
			case 'callout': return { tone: 'info', placeholder: '' };
			case 'signoff': return { parties: [ { id: uid( 'p' ), label: t.parties } ] };
			case 'code': return { placeholder: '' };
		}
		return {};
	}

	/* ------------------------------------------------------------ rendering */

	function render( focus ) {
		$root.empty();
		if ( ! def.sections.length ) {
			$root.append( el( 'p', { 'class': 'hb-empty', text: t.noSections } ) );
		}
		def.sections.forEach( function ( section, i ) {
			$root.append( renderSection( section, i ) );
		} );
		sortable();
		stats();
		if ( focus ) {
			var $f = $root.find( focus ).first();
			if ( $f.length ) {
				$f.trigger( 'focus' );
			}
		}
	}

	function renderSection( section, i ) {
		var $blocks = el( 'div', { 'class': 'hb-blocks', 'data-section': section.id } );
		if ( ! section.blocks.length ) {
			$blocks.append( el( 'p', { 'class': 'hb-empty hb-blocks-empty', text: t.empty } ) );
		}
		section.blocks.forEach( function ( block ) {
			$blocks.append( renderBlock( block ) );
		} );

		var picker = el( 'div', { 'class': 'hb-picker', hidden: true, role: 'group', 'aria-label': t.chooseBlock } );
		$.each( cfg.types, function ( key, type ) {
			picker.append( el( 'button', { type: 'button', 'class': 'hb-type-choice', 'data-type': key }, [
				el( 'span', { 'class': 'dashicons dashicons-' + type.icon, 'aria-hidden': 'true' } ),
				el( 'strong', { text: type.label } ),
				el( 'span', { text: type.about } )
			] ) );
		} );
		picker.append( el( 'button', { type: 'button', 'class': 'button hb-picker-cancel', text: t.cancel } ) );

		return el( 'section', { 'class': 'hb-section', 'data-id': section.id }, [
			el( 'div', { 'class': 'hb-section-head' }, [
				el( 'span', { 'class': 'hb-handle dashicons dashicons-move', title: t.drag, 'aria-hidden': 'true' } ),
				el( 'span', { 'class': 'hb-num', text: String( i + 1 ), 'aria-hidden': 'true' } ),
				el( 'input', { type: 'text', 'class': 'hb-section-title', value: section.title, maxlength: 120, placeholder: t.sectionTitle, 'aria-label': t.sectionTitle + ' ' + ( i + 1 ) } ),
				el( 'span', { 'class': 'hb-tools' }, [
					iconButton( 'hb-section-up', 'arrow-up-alt2', t.moveUp, { disabled: 0 === i } ),
					iconButton( 'hb-section-down', 'arrow-down-alt2', t.moveDown, { disabled: i === def.sections.length - 1 } ),
					iconButton( 'hb-section-remove', 'trash', t.remove )
				] )
			] ),
			el( 'textarea', { 'class': 'hb-intro', rows: 2, maxlength: 1000, placeholder: t.intro, 'aria-label': t.intro, value: section.intro || '' } ),
			$blocks,
			el( 'p', { 'class': 'hb-add' }, [
				el( 'button', { type: 'button', 'class': 'button hb-add-block', 'aria-expanded': 'false' }, [
					el( 'span', { 'class': 'dashicons dashicons-plus-alt2', 'aria-hidden': 'true' } ),
					document.createTextNode( ' ' + t.addBlock )
				] )
			] ),
			picker
		] );
	}

	function renderBlock( block ) {
		var type = cfg.types[ block.type ];
		var isOpen = !! open[ block.id ];
		var loc = findBlock( block.id );
		var first = loc && 0 === loc.index && def.sections[ 0 ] === loc.section;
		var last = loc && loc.index === loc.section.blocks.length - 1 && def.sections[ def.sections.length - 1 ] === loc.section;
		return el( 'div', { 'class': 'hb-block' + ( isOpen ? ' is-open' : '' ), 'data-id': block.id }, [
			el( 'div', { 'class': 'hb-block-head' }, [
				el( 'span', { 'class': 'hb-handle dashicons dashicons-move', title: t.drag, 'aria-hidden': 'true' } ),
				el( 'span', { 'class': 'hb-type' }, [
					el( 'span', { 'class': 'dashicons dashicons-' + type.icon, 'aria-hidden': 'true' } ),
					el( 'span', { text: type.label } )
				] ),
				el( 'input', { type: 'text', 'class': 'hb-block-label', value: block.label, maxlength: 120, placeholder: t.label, 'aria-label': t.label + ' (' + type.label + ')' } ),
				el( 'span', { 'class': 'hb-tools' }, [
					el( 'button', { type: 'button', 'class': 'button button-small hb-toggle', 'aria-expanded': isOpen ? 'true' : 'false', text: isOpen ? t.done : t.edit } ),
					iconButton( 'hb-block-up', 'arrow-up-alt2', t.moveUp, { disabled: !! first } ),
					iconButton( 'hb-block-down', 'arrow-down-alt2', t.moveDown, { disabled: !! last } ),
					iconButton( 'hb-block-remove', 'trash', t.remove )
				] )
			] ),
			isOpen ? renderEditor( block ) : null
		] );
	}

	function field( label, input, help ) {
		var id = uid( 'hbf' );
		input.attr( 'id', id );
		return el( 'p', { 'class': 'hb-field' }, [
			el( 'label', { 'for': id, text: label } ),
			input,
			help ? el( 'span', { 'class': 'description', text: help } ) : null
		] );
	}

	function cfgInput( key, value, attrs ) {
		return el( 'input', $.extend( { type: 'text', 'class': 'widefat', 'data-cfg': key, value: value || '' }, attrs || {} ) );
	}

	function select( key, value, options ) {
		var $s = el( 'select', { 'data-cfg': key } );
		$.each( options, function ( v, label ) {
			$s.append( el( 'option', { value: v, text: label, selected: String( value ) === String( v ) } ) );
		} );
		return $s;
	}

	/**
	 * A list editor (rows, items, columns…): one row of inputs per entry.
	 *
	 * @param {string} list   Config key of the list.
	 * @param {Array}  fields [ { key, label, type, options, size } ].
	 * @param {string} addLabel Button text.
	 * @param {number} max    Most entries.
	 */
	function listEditor( block, list, legend, fields, addLabel, max ) {
		var entries = block.config[ list ] || [];
		var $rows = el( 'div', { 'class': 'hb-list-rows' } );
		entries.forEach( function ( entry, i ) {
			var $row = el( 'div', { 'class': 'hb-list-row', 'data-i': i } );
			fields.forEach( function ( f ) {
				var $input;
				if ( f.options ) {
					$input = el( 'select', { 'data-field': f.key, 'aria-label': f.label } );
					$.each( f.options, function ( v, label ) {
						$input.append( el( 'option', { value: v, text: label, selected: entry[ f.key ] === v } ) );
					} );
				} else {
					$input = el( 'input', { type: f.type || 'text', 'data-field': f.key, value: entry[ f.key ] || '', placeholder: f.label, 'aria-label': f.label, maxlength: f.max || 160, 'class': f.size || 'hb-grow' } );
				}
				$row.append( $input );
			} );
			$row.append( iconButton( 'hb-list-up', 'arrow-up-alt2', t.moveUp, { disabled: 0 === i } ) );
			$row.append( iconButton( 'hb-list-remove', 'no-alt', t.remove ) );
			$rows.append( $row );
		} );
		return el( 'fieldset', { 'class': 'hb-list', 'data-list': list }, [
			el( 'legend', { text: legend } ),
			$rows,
			el( 'button', { type: 'button', 'class': 'button button-small hb-list-add', disabled: entries.length >= max, text: addLabel } )
		] );
	}

	function renderEditor( block ) {
		var c = block.config;
		var $body = el( 'div', { 'class': 'hb-block-body' } );
		$body.append( field( t.help, el( 'input', { type: 'text', 'class': 'widefat hb-help', value: block.help || '', maxlength: 300 } ) ) );
		var max = cfg.limits.items;
		switch ( block.type ) {
			case 'text':
				$body.append( field( t.placeholder, cfgInput( 'placeholder', c.placeholder, { maxlength: 200 } ) ) );
				$body.append( field( t.defaultText, el( 'textarea', { 'class': 'widefat', rows: 3, 'data-cfg': 'default', value: c[ 'default' ] || '' } ) ) );
				break;
			case 'note':
				$body.append( field( t.content, el( 'textarea', { 'class': 'widefat', rows: 4, 'data-cfg': 'content', value: c.content || '' } ) ) );
				break;
			case 'facts':
				$body.append( listEditor( block, 'rows', t.rows, [ { key: 'label', label: t.label }, { key: 'placeholder', label: t.placeholder, max: 200 } ], t.addRow, max ) );
				break;
			case 'checklist':
				$body.append( listEditor( block, 'items', t.items, [ { key: 'label', label: t.label } ], t.addItem, max ) );
				$body.append( el( 'p', {}, [ el( 'label', {}, [ el( 'input', { type: 'checkbox', 'data-cfg': 'notes', checked: !! c.notes } ), document.createTextNode( ' ' + t.notes ) ] ) ] ) );
				break;
			case 'table':
				$body.append( listEditor( block, 'columns', t.columns, [ { key: 'label', label: t.label } ], t.addColumn, 8 ) );
				break;
			case 'metrics':
				$body.append( listEditor( block, 'metrics', t.measures, [
					{ key: 'label', label: t.label },
					{ key: 'unit', label: t.unit, max: 12, size: 'hb-small' },
					{ key: 'better', label: t.better, options: { up: t.better + ': ' + t.higher, down: t.better + ': ' + t.lower, none: t.neither } }
				], t.addMeasure, max ) );
				$body.append( field( t.beforeLabel, cfgInput( 'before', c.before, { maxlength: 40 } ) ) );
				$body.append( field( t.afterLabel, cfgInput( 'after', c.after, { maxlength: 40 } ) ) );
				break;
			case 'images':
				$body.append( field( t.perRow, select( 'columns', c.columns || 1, { 1: '1', 2: '2' } ) ) );
				break;
			case 'links':
				$body.append( listEditor( block, 'defaults', t.links, [ { key: 't', label: t.title, max: 200 }, { key: 'u', label: t.url, type: 'url', max: 2000 } ], t.addLink, 30 ) );
				break;
			case 'callout':
				$body.append( field( t.tone, select( 'tone', c.tone || 'info', t.tones ) ) );
				$body.append( field( t.placeholder, cfgInput( 'placeholder', c.placeholder, { maxlength: 200 } ) ) );
				break;
			case 'signoff':
				$body.append( listEditor( block, 'parties', t.parties, [ { key: 'label', label: t.label } ], t.addParty, 4 ) );
				break;
			case 'code':
				$body.append( field( t.placeholder, cfgInput( 'placeholder', c.placeholder, { maxlength: 200 } ) ) );
				break;
		}
		return $body;
	}

	function rerenderBlock( id, focus ) {
		var loc = findBlock( id );
		var $old = $root.find( '.hb-block[data-id="' + id + '"]' );
		if ( ! loc || ! $old.length ) {
			return;
		}
		var $new = renderBlock( loc.block );
		$old.replaceWith( $new );
		if ( focus ) {
			$new.find( focus ).first().trigger( 'focus' );
		}
	}

	/* ------------------------------------------------------------ drag and drop */

	function sortable() {
		if ( ! $.fn.sortable ) {
			return;
		}
		$root.sortable( {
			items: '> .hb-section',
			handle: '.hb-section-head .hb-handle',
			placeholder: 'hb-placeholder',
			forcePlaceholderSize: true,
			update: function () {
				var order = $root.children( '.hb-section' ).map( function () {
					return $( this ).data( 'id' );
				} ).get();
				def.sections = order.map( findSection );
				changed();
				render();
				speak( t.moved );
			}
		} );
		$root.find( '.hb-blocks' ).sortable( {
			items: '> .hb-block',
			handle: '.hb-block-head .hb-handle',
			connectWith: '.hb-blocks',
			placeholder: 'hb-placeholder',
			forcePlaceholderSize: true,
			stop: function () {
				var blocks = {};
				def.sections.forEach( function ( s ) {
					s.blocks.forEach( function ( b ) {
						blocks[ b.id ] = b;
					} );
				} );
				$root.find( '.hb-blocks' ).each( function () {
					var section = findSection( $( this ).data( 'section' ) );
					section.blocks = $( this ).children( '.hb-block' ).map( function () {
						return blocks[ $( this ).data( 'id' ) ];
					} ).get();
				} );
				changed();
				render();
				speak( t.moved );
			}
		} );
	}

	/* ------------------------------------------------------------ events */

	function sectionOf( elm ) {
		return findSection( $( elm ).closest( '.hb-section' ).data( 'id' ) );
	}

	function blockOf( elm ) {
		var loc = findBlock( $( elm ).closest( '.hb-block' ).data( 'id' ) );
		return loc ? loc.block : null;
	}

	$root.on( 'input change', '.hb-section-title', function () {
		sectionOf( this ).title = this.value;
		changed();
	} );
	$root.on( 'input change', '.hb-intro', function () {
		sectionOf( this ).intro = this.value;
		changed();
	} );
	$root.on( 'input change', '.hb-block-label', function () {
		blockOf( this ).label = this.value;
		changed();
	} );
	$root.on( 'input change', '.hb-help', function () {
		blockOf( this ).help = this.value;
		changed();
	} );
	$root.on( 'input change', '[data-cfg]', function () {
		var block = blockOf( this );
		var key = $( this ).data( 'cfg' );
		if ( 'checkbox' === this.type ) {
			block.config[ key ] = this.checked;
		} else if ( 'columns' === key ) {
			block.config[ key ] = parseInt( this.value, 10 ) || 1;
		} else {
			block.config[ key ] = this.value;
		}
		changed();
	} );
	$root.on( 'input change', '.hb-list [data-field]', function () {
		var block = blockOf( this );
		var list = $( this ).closest( '.hb-list' ).data( 'list' );
		var i = $( this ).closest( '.hb-list-row' ).data( 'i' );
		block.config[ list ][ i ][ $( this ).data( 'field' ) ] = this.value;
		changed();
	} );

	$root.on( 'click', '.hb-list-add', function () {
		var block = blockOf( this );
		var list = $( this ).closest( '.hb-list' ).data( 'list' );
		var entry = { id: uid( list.charAt( 0 ) ), label: '' };
		if ( 'metrics' === list ) {
			entry.unit = '';
			entry.better = 'up';
		}
		if ( 'defaults' === list ) {
			entry = { t: '', u: '' };
		}
		block.config[ list ] = block.config[ list ] || [];
		block.config[ list ].push( entry );
		changed();
		rerenderBlock( block.id );
		$root.find( '.hb-block[data-id="' + block.id + '"] .hb-list[data-list="' + list + '"] .hb-list-row' ).last().find( 'input, select' ).first().trigger( 'focus' );
	} );
	$root.on( 'click', '.hb-list-remove, .hb-list-up', function () {
		var block = blockOf( this );
		var list = $( this ).closest( '.hb-list' ).data( 'list' );
		var i = $( this ).closest( '.hb-list-row' ).data( 'i' );
		var entries = block.config[ list ];
		var up = $( this ).hasClass( 'hb-list-up' );
		if ( up && i > 0 ) {
			entries.splice( i - 1, 0, entries.splice( i, 1 )[ 0 ] );
		} else if ( ! up ) {
			entries.splice( i, 1 );
		}
		changed();
		rerenderBlock( block.id );
		var $rows = $root.find( '.hb-block[data-id="' + block.id + '"] .hb-list[data-list="' + list + '"] .hb-list-row' );
		var target = up ? Math.max( 0, i - 1 ) : Math.min( i, $rows.length - 1 );
		( $rows.eq( target ).find( up ? '.hb-list-up' : 'input' ).first().length ? $rows.eq( target ).find( up ? '.hb-list-up' : 'input' ).first() : $root.find( '.hb-block[data-id="' + block.id + '"] .hb-list-add' ) ).trigger( 'focus' );
		speak( up ? t.moved : t.removed );
	} );

	$( '.handover-add-section' ).on( 'click', function () {
		if ( def.sections.length >= cfg.limits.sections ) {
			speak( t.limit );
			return;
		}
		var section = { id: uid( 's' ), title: '', intro: '', blocks: [] };
		def.sections.push( section );
		changed();
		render( '.hb-section[data-id="' + section.id + '"] .hb-section-title' );
		speak( t.added );
	} );

	$root.on( 'click', '.hb-section-up, .hb-section-down', function () {
		var section = sectionOf( this );
		var i = def.sections.indexOf( section );
		var j = $( this ).hasClass( 'hb-section-up' ) ? i - 1 : i + 1;
		if ( j < 0 || j >= def.sections.length ) {
			return;
		}
		def.sections.splice( j, 0, def.sections.splice( i, 1 )[ 0 ] );
		changed();
		var cls = $( this ).hasClass( 'hb-section-up' ) ? '.hb-section-up' : '.hb-section-down';
		render( '.hb-section[data-id="' + section.id + '"] .hb-section-head ' + cls + ':not([disabled])' );
		if ( ! $( document.activeElement ).closest( '.hb-section' ).length ) {
			$root.find( '.hb-section[data-id="' + section.id + '"] .hb-section-title' ).trigger( 'focus' );
		}
		speak( t.moved );
	} );

	$root.on( 'click', '.hb-section-remove', function () {
		var section = sectionOf( this );
		if ( section.blocks.length && ! window.confirm( t.confirmRemove ) ) {
			return;
		}
		var i = def.sections.indexOf( section );
		def.sections.splice( i, 1 );
		changed();
		render();
		var $next = $root.find( '.hb-section' ).eq( Math.min( i, def.sections.length - 1 ) );
		( $next.length ? $next.find( '.hb-section-title' ) : $( '.handover-add-section' ) ).trigger( 'focus' );
		speak( t.removed );
	} );

	$root.on( 'click', '.hb-add-block', function () {
		var $picker = $( this ).closest( '.hb-section' ).find( '.hb-picker' );
		var show = $picker.prop( 'hidden' );
		$picker.prop( 'hidden', ! show );
		$( this ).attr( 'aria-expanded', show ? 'true' : 'false' );
		if ( show ) {
			$picker.find( '.hb-type-choice' ).first().trigger( 'focus' );
		}
	} );
	$root.on( 'click', '.hb-picker-cancel', function () {
		var $section = $( this ).closest( '.hb-section' );
		$section.find( '.hb-picker' ).prop( 'hidden', true );
		$section.find( '.hb-add-block' ).attr( 'aria-expanded', 'false' ).trigger( 'focus' );
	} );
	$root.on( 'keydown', '.hb-picker', function ( e ) {
		if ( 'Escape' === e.key ) {
			$( this ).find( '.hb-picker-cancel' ).trigger( 'click' );
		}
	} );
	$root.on( 'click', '.hb-type-choice', function () {
		var section = sectionOf( this );
		if ( section.blocks.length >= cfg.limits.blocks ) {
			speak( t.limit );
			return;
		}
		var type = $( this ).data( 'type' );
		var block = { id: uid( 'b' ), type: type, label: cfg.types[ type ].label, help: '', config: defaults( type ) };
		section.blocks.push( block );
		open[ block.id ] = true;
		changed();
		render( '.hb-block[data-id="' + block.id + '"] .hb-block-label' );
		speak( t.added );
	} );

	$root.on( 'click', '.hb-toggle', function () {
		var block = blockOf( this );
		open[ block.id ] = ! open[ block.id ];
		rerenderBlock( block.id, '.hb-toggle' );
	} );

	$root.on( 'click', '.hb-block-up, .hb-block-down', function () {
		var loc = findBlock( $( this ).closest( '.hb-block' ).data( 'id' ) );
		var up = $( this ).hasClass( 'hb-block-up' );
		var si = def.sections.indexOf( loc.section );
		var blocks = loc.section.blocks;
		blocks.splice( loc.index, 1 );
		if ( up ) {
			if ( loc.index > 0 ) {
				blocks.splice( loc.index - 1, 0, loc.block );
			} else if ( si > 0 ) {
				def.sections[ si - 1 ].blocks.push( loc.block ); // to the end of the section above
			} else {
				blocks.unshift( loc.block );
			}
		} else if ( loc.index < blocks.length ) {
			blocks.splice( loc.index + 1, 0, loc.block );
		} else if ( si < def.sections.length - 1 ) {
			def.sections[ si + 1 ].blocks.unshift( loc.block ); // to the start of the section below
		} else {
			blocks.push( loc.block );
		}
		changed();
		var cls = up ? '.hb-block-up' : '.hb-block-down';
		render( '.hb-block[data-id="' + loc.block.id + '"] ' + cls + ':not([disabled])' );
		if ( ! $( document.activeElement ).closest( '.hb-block' ).length ) {
			$root.find( '.hb-block[data-id="' + loc.block.id + '"] .hb-block-label' ).trigger( 'focus' );
		}
		speak( t.moved );
	} );

	$root.on( 'click', '.hb-block-remove', function () {
		var loc = findBlock( $( this ).closest( '.hb-block' ).data( 'id' ) );
		loc.section.blocks.splice( loc.index, 1 );
		changed();
		render();
		var $section = $root.find( '.hb-section[data-id="' + loc.section.id + '"]' );
		var $next = $section.find( '.hb-block' ).eq( Math.min( loc.index, loc.section.blocks.length - 1 ) );
		( $next.length ? $next.find( '.hb-block-label' ) : $section.find( '.hb-add-block' ) ).trigger( 'focus' );
		speak( t.removed );
	} );

	/* ------------------------------------------------------------ save, preview, leave */

	function serialize() {
		return JSON.stringify( { sections: def.sections } );
	}

	$form.on( 'submit', function () {
		$( '#handover-definition' ).val( serialize() );
		dirty = false;
	} );

	$form.on( 'input change', '.handover-template-head input, input[name="active"]', function () {
		dirty = true;
	} );

	$( '.handover-preview-template' ).on( 'click', function () {
		var $p = $( '#handover-preview-form' );
		$p.find( 'input[name="definition"]' ).val( serialize() );
		$p.find( 'input[name="name"]' ).val( $( '#handover-name' ).val() );
		$p.find( 'input[name="cover"]' ).val( $( '#handover-cover' ).val() );
		$p.trigger( 'submit' );
	} );

	$( window ).on( 'beforeunload', function () {
		if ( dirty ) {
			return t.unsaved;
		}
	} );

	render();
}( jQuery ) );
