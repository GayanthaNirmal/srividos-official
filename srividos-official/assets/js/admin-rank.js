/**
 * Ranking on the Videos list.
 *
 * Each row carries a small number. Type one and it is saved on its own as soon as
 * the box is left, so ordering a library never means opening fourteen videos.
 *
 * 0 means the video is not ranked and stays in the newest-first run. 1 and up pin it
 * to the front of "New Videos" in that order, when the block is set to rank them.
 */
( function () {
	'use strict';

	var cfg = window.sriVideosRank || {};

	function save( input ) {
		var id = parseInt( input.getAttribute( 'data-id' ), 10 );
		var rank = parseInt( input.value, 10 );

		if ( ! id ) {
			return;
		}

		if ( isNaN( rank ) || rank < 0 ) {
			rank = 0;
			input.value = 0;
		}

		/* Nothing changed since the last save, so nothing to send. */
		if ( String( rank ) === input.getAttribute( 'data-saved' ) ) {
			return;
		}

		var note = input.parentNode.querySelector( '.sv-rank-note' );

		var say = function ( text, state ) {
			if ( ! note ) {
				return;
			}
			note.textContent = text;
			note.className = 'sv-rank-note' + ( state ? ' is-' + state : '' );
		};

		say( cfg.saving || 'Saving…', 'saving' );

		var body = new window.FormData();
		body.append( 'action', 'sri_videos_save_rank' );
		body.append( 'nonce', cfg.nonce || '' );
		body.append( 'id', id );
		body.append( 'rank', rank );

		window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( data ) {
				if ( data && data.success ) {
					input.setAttribute( 'data-saved', String( rank ) );
					say( cfg.saved || 'Saved', 'ok' );
					window.setTimeout( function () { say( '' ); }, 1600 );
					return;
				}

				say( ( data && data.data && data.data.message ) || cfg.failed || 'Not saved', 'bad' );
			} )
			.catch( function () {
				say( cfg.failed || 'Not saved', 'bad' );
			} );
	}

	function ready() {
		var inputs = Array.prototype.slice.call( document.querySelectorAll( '.sv-rank' ) );

		inputs.forEach( function ( input ) {
			input.setAttribute( 'data-saved', input.value );

			input.addEventListener( 'change', function () { save( input ); } );
			input.addEventListener( 'blur', function () { save( input ); } );

			/* Enter saves and stays put, rather than submitting the filter form. */
			input.addEventListener( 'keydown', function ( event ) {
				if ( 'Enter' === event.key ) {
					event.preventDefault();
					save( input );
				}
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ready );
	} else {
		ready();
	}
} )();
