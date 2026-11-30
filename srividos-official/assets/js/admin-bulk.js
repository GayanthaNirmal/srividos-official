/**
 * Videos → Bulk Add.
 *
 * Opens the media modal with multi-select on, and lists the chosen files in the
 * order they will be numbered - file-name order, the same sort the server uses.
 */
( function ( $, wp ) {
	'use strict';

	if ( ! $ || ! wp || ! wp.media ) {
		return;
	}

	var l10n = window.sriVideosBulk || {};
	var frame = null;
	var chosen = [];

	var collator = window.Intl && Intl.Collator
		? new Intl.Collator( undefined, { numeric: true, sensitivity: 'base' } )
		: null;

	var byName = function ( a, b ) {
		return collator ? collator.compare( a.name, b.name ) : ( a.name > b.name ? 1 : -1 );
	};

	var paint = function () {
		var list = $( '#sv-bulk-list' ).empty();
		var start = parseInt( $( '#sv_start' ).val(), 10 ) || 1;

		chosen.forEach( function ( item, index ) {
			$( '<li>' ).text( ( start + index ) + '  ←  ' + item.name ).appendTo( list );
		} );

		$( '#sv-bulk-count' ).text(
			chosen.length ? ( l10n.chosen || '%d videos chosen' ).replace( '%d', chosen.length ) : ( l10n.none || '' )
		);

		$( '#sv_files' ).val( chosen.map( function ( item ) { return item.id; } ).join( ',' ) );
		$( '#sv-bulk-submit' ).prop( 'disabled', ! chosen.length || ! $( '#sv_subject' ).val() );
	};

	$( '#sv-bulk-pick' ).on( 'click', function ( event ) {
		event.preventDefault();

		if ( ! frame ) {
			frame = wp.media( {
				title: l10n.pickTitle || 'Choose the class videos',
				button: { text: l10n.pickButton || 'Use these videos' },
				library: { type: 'video' },
				multiple: 'add',
			} );

			frame.on( 'select', function () {
				chosen = frame.state().get( 'selection' ).toJSON().map( function ( item ) {
					return { id: item.id, name: item.filename || item.title || String( item.id ) };
				} );

				chosen.sort( byName );
				chosen = chosen.slice( 0, l10n.max || 300 );
				paint();
			} );
		}

		frame.open();
	} );

	/* Carry the numbering on from what the subject already holds. */
	$( '#sv_subject' ).on( 'change', function () {
		var counts = l10n.counts || {};
		var have = parseInt( counts[ this.value ], 10 ) || 0;

		$( '#sv_start' ).val( have + 1 );
		paint();
	} );

	$( '#sv_start' ).on( 'input', paint );

	$( '#sv-bulk-form' ).on( 'submit', function () {
		$( '#sv-bulk-submit' ).prop( 'disabled', true );
	} );
} )( window.jQuery, window.wp );
