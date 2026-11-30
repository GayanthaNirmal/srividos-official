/**
 * Video picker for the Subject term screens.
 *
 * The term screens are not block editor screens, so the media modal is opened the
 * classic way with wp.media.
 */
( function ( $, wp ) {
	'use strict';

	if ( ! $ || ! wp || ! wp.media ) {
		return;
	}

	var frame = null;

	$( document ).on( 'click', '.sv-pick-video', function ( event ) {
		event.preventDefault();

		var button = $( this );
		var target = button.data( 'target' );

		frame = wp.media( {
			title: window.sriVideosTerm ? window.sriVideosTerm.pickTitle : 'Choose a video',
			button: { text: window.sriVideosTerm ? window.sriVideosTerm.pickButton : 'Use this video' },
			library: { type: 'video' },
			multiple: false,
		} );

		frame.on( 'select', function () {
			var item = frame.state().get( 'selection' ).first().toJSON();

			$( '#' + target ).val( item.id );
			$( '.sv-picked[data-for="' + target + '"]' ).text( item.filename || item.title );
			button.text( window.sriVideosTerm ? window.sriVideosTerm.replace : 'Replace video' );
		} );

		frame.open();
	} );

	/* The add-term form is cleared over ajax, so clear our field with it. */
	$( document ).on( 'ajaxSuccess', function ( event, xhr, settings ) {
		if ( settings.data && settings.data.indexOf( 'action=add-tag' ) !== -1 ) {
			$( '#sv_video_id' ).val( 0 );
			$( '.sv-picked' ).text( '' );
			$( '.sv-pick-video' ).text( window.sriVideosTerm ? window.sriVideosTerm.choose : 'Choose video' );
		}
	} );
} )( window.jQuery, window.wp );
