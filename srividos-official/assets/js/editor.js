/**
 * Video fields in the block editor sidebar.
 *
 * Written against the wp.* globals rather than JSX so the theme needs no build
 * step - a site owner can edit this file straight on the server if they have to.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var registerPlugin = wp.plugins.registerPlugin;

	/* PluginDocumentSettingPanel moved from wp.editPost to wp.editor in WP 6.6.
	   Read whichever one this install provides. */
	var PluginDocumentSettingPanel =
		( wp.editor && wp.editor.PluginDocumentSettingPanel ) ||
		( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	if ( ! PluginDocumentSettingPanel ) {
		return;
	}

	var components = wp.components;
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var RadioControl = components.RadioControl;
	var Button = components.Button;
	var Notice = components.Notice;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var MediaUpload = wp.blockEditor ? wp.blockEditor.MediaUpload : wp.editor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor ? wp.blockEditor.MediaUploadCheck : wp.editor.MediaUploadCheck;

	var POST_TYPE = ( window.sriVideosEditor && window.sriVideosEditor.postType ) || 'sv_video';
	var REVIEW_TYPE = ( window.sriVideosEditor && window.sriVideosEditor.reviewType ) || 'sv_review';
	var MEMBER_TYPE = ( window.sriVideosEditor && window.sriVideosEditor.memberType ) || 'sv_member';

	/**
	 * One video picker row.
	 */
	function VideoField( props ) {
		var id = props.value ? parseInt( props.value, 10 ) : 0;

		var media = useSelect(
			function ( select ) {
				return id ? select( 'core' ).getMedia( id ) : null;
			},
			[ id ]
		);

		var name = media ? ( media.title && media.title.rendered ) || media.slug : '';

		return el(
			'div',
			{ className: 'sv-field' },
			el( 'span', { className: 'sv-field__label' }, props.label ),
			el(
				MediaUploadCheck,
				{},
				el( MediaUpload, {
					allowedTypes: props.allowedTypes || [ 'video' ],
					value: id,
					onSelect: function ( item ) {
						props.onChange( item.id );
					},
					render: function ( picker ) {
						return el(
							'div',
							{ className: 'sv-field__row' },
							el(
								Button,
								{ variant: 'secondary', onClick: picker.open },
								id ? __( 'Replace video', 'sri-videos' ) : __( 'Choose video', 'sri-videos' )
							),
							id
								? el(
										Button,
										{
											variant: 'tertiary',
											isDestructive: true,
											onClick: function () {
												props.onChange( 0 );
											},
										},
										__( 'Remove', 'sri-videos' )
								  )
								: null
						);
					},
				} )
			),
			id
				? el( 'p', { className: 'sv-field__file' }, name || __( 'Attachment #', 'sri-videos' ) + id )
				: el( 'p', { className: 'sv-field__help' }, props.help ),
			props.help && id ? el( 'p', { className: 'sv-field__help' }, props.help ) : null
		);
	}

	/**
	 * The sidebar panel itself.
	 */
	function VideoPanel() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );

		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );

		/* The thumbnail is WordPress's own featured image. It is repeated here beside
		   the video files because that is where somebody adding a class looks for it,
		   rather than in the Featured image box further down the sidebar. Both write
		   the same thing, so either one works. */
		var thumbId = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'featured_media' ) || 0;
		}, [] );

		var editPost = useDispatch( 'core/editor' ).editPost;

		if ( postType !== POST_TYPE ) {
			return null;
		}

		function set( key, value ) {
			var next = {};
			next[ key ] = value;
			editPost( { meta: next } );
		}

		var isFree = meta._sv_access === 'free';
		var keypoints = Array.isArray( meta._sv_keypoints ) ? meta._sv_keypoints : [];

		return el(
			Fragment,
			{},
			el(
				PluginDocumentSettingPanel,
				{
					name: 'sri-videos-access',
					title: __( 'Access & price', 'sri-videos' ),
					className: 'sv-panel',
				},
				el( RadioControl, {
					label: __( 'Who can watch this video?', 'sri-videos' ),
					selected: isFree ? 'free' : 'paid',
					options: [
						{ label: __( 'Free — anyone can watch it all', 'sri-videos' ), value: 'free' },
						{ label: __( 'Paid — preview only until unlocked', 'sri-videos' ), value: 'paid' },
					],
					onChange: function ( value ) {
						set( '_sv_access', value );
					},
				} ),
				isFree
					? null
					: el( TextControl, {
							label: __( 'Free preview (seconds)', 'sri-videos' ),
							type: 'number',
							min: 0,
							help: __( 'How much of this class anyone may watch before paying. Set it to 0 for no free preview at all - then nothing plays and the file is never sent to the browser.', 'sri-videos' ),
							value: ( meta._sv_preview_seconds === undefined || meta._sv_preview_seconds === null )
								? 30
								: meta._sv_preview_seconds,
							onChange: function ( value ) {
								var seconds = parseInt( value, 10 );
								set( '_sv_preview_seconds', isNaN( seconds ) || seconds < 0 ? 0 : seconds );
							},
					  } ),
				el(
					Notice,
					{ status: 'info', isDismissible: false },
					__( 'There is one price for the whole library, set under Videos → Settings. A paid video needs no price of its own.', 'sri-videos' )
				)
			),
			el(
				PluginDocumentSettingPanel,
				{
					name: 'sri-videos-files',
					title: __( 'Video files', 'sri-videos' ),
					className: 'sv-panel',
				},
				el( VideoField, {
					label: __( 'Thumbnail', 'sri-videos' ),
					help: __( 'The picture on the card and behind the player. Leave it out and the card shows the video itself, or a placeholder if there is no file yet.', 'sri-videos' ),
					allowedTypes: [ 'image' ],
					value: thumbId,
					onChange: function ( value ) {
						editPost( { featured_media: value ? parseInt( value, 10 ) : 0 } );
					},
				} ),
				el( VideoField, {
					label: __( 'Full class', 'sri-videos' ),
					help: __( 'The complete video. Only sent to the browser once the viewer has access.', 'sri-videos' ),
					value: meta._sv_video_id,
					onChange: function ( value ) {
						set( '_sv_video_id', value );
					},
				} ),
				el( VideoField, {
					label: __( 'Free preview', 'sri-videos' ),
					help: __( 'A short cut of the class. Leave empty to preview the first seconds of the full file.', 'sri-videos' ),
					value: meta._sv_preview_id,
					onChange: function ( value ) {
						set( '_sv_preview_id', value );
					},
				} ),
				el( TextControl, {
					label: __( 'Or an external video URL', 'sri-videos' ),
					help: __( 'Used when the file is hosted elsewhere, for example Bunny Stream.', 'sri-videos' ),
					value: meta._sv_video_url || '',
					onChange: function ( value ) {
						set( '_sv_video_url', value );
					},
				} )
			),
			el(
				PluginDocumentSettingPanel,
				{
					name: 'sri-videos-details',
					title: __( 'Class details', 'sri-videos' ),
					className: 'sv-panel',
				},
				el( TextControl, {
					label: __( 'Teacher', 'sri-videos' ),
					placeholder: __( 'Nuwan Perera Sir', 'sri-videos' ),
					value: meta._sv_teacher || '',
					onChange: function ( value ) {
						set( '_sv_teacher', value );
					},
				} ),
				el( TextControl, {
					label: __( 'Class label', 'sri-videos' ),
					placeholder: __( 'Theory Class 04', 'sri-videos' ),
					value: meta._sv_label || '',
					onChange: function ( value ) {
						set( '_sv_label', value );
					},
				} ),
				el( TextControl, {
					label: __( 'Duration', 'sri-videos' ),
					placeholder: '1:12:40',
					help: __( 'Shown on the card and next to the player.', 'sri-videos' ),
					value: meta._sv_duration || '',
					onChange: function ( value ) {
						set( '_sv_duration', value );
					},
				} ),
				el( TextControl, {
					label: __( 'Badge', 'sri-videos' ),
					placeholder: __( 'New', 'sri-videos' ),
					help: __( 'Small tag on the card corner. Leave empty for none.', 'sri-videos' ),
					value: meta._sv_badge || '',
					onChange: function ( value ) {
						set( '_sv_badge', value );
					},
				} ),
				el( TextareaControl, {
					label: __( 'What this class covers', 'sri-videos' ),
					help: __( 'One point per line. Shown as a ticked list under the player.', 'sri-videos' ),
					rows: 5,
					value: keypoints.join( '\n' ),
					onChange: function ( value ) {
						set(
							'_sv_keypoints',
							value.split( '\n' ).map( function ( line ) {
								return line.trim();
							} ).filter( Boolean )
						);
					},
				} )
			)
		);
	}

	/**
	 * The review sidebar: a star rating and the two small labels.
	 */
	function ReviewPanel() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );

		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );

		var editPost = useDispatch( 'core/editor' ).editPost;

		if ( postType !== REVIEW_TYPE ) {
			return null;
		}

		function set( key, value ) {
			var next = {};
			next[ key ] = value;
			editPost( { meta: next } );
		}

		var rating = parseInt( meta._sv_rating, 10 ) || 5;

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'sri-videos-review',
				title: __( 'Review', 'sri-videos' ),
				className: 'sv-panel',
			},
			el( RadioControl, {
				label: __( 'Star rating', 'sri-videos' ),
				selected: String( rating ),
				options: [
					{ label: '★★★★★', value: '5' },
					{ label: '★★★★☆', value: '4' },
					{ label: '★★★☆☆', value: '3' },
					{ label: '★★☆☆☆', value: '2' },
					{ label: '★☆☆☆☆', value: '1' },
				],
				onChange: function ( value ) {
					set( '_sv_rating', parseInt( value, 10 ) );
				},
			} ),
			el( TextControl, {
				label: __( 'Under the name', 'sri-videos' ),
				placeholder: __( 'A/L 2026 · Physics', 'sri-videos' ),
				help: __( 'Optional second line beside the name.', 'sri-videos' ),
				value: meta._sv_role || '',
				onChange: function ( value ) {
					set( '_sv_role', value );
				},
			} ),
			el( TextControl, {
				label: __( 'Where it came from', 'sri-videos' ),
				placeholder: __( 'Website, WhatsApp, Facebook…', 'sri-videos' ),
				value: meta._sv_source || '',
				onChange: function ( value ) {
					set( '_sv_source', value );
				},
			} ),
			el(
				Notice,
				{ status: 'info', isDismissible: false },
				__( 'The title is the reviewer name and the body is what they wrote.', 'sri-videos' )
			)
		);
	}

	/**
	 * The paid student sidebar: which version they paid for.
	 *
	 * The name is the post title and the comment is the post body, so this panel
	 * only carries the one extra field.
	 */
	function MemberPanel() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );

		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );

		var editPost = useDispatch( 'core/editor' ).editPost;

		if ( postType !== MEMBER_TYPE ) {
			return null;
		}

		function set( key, value ) {
			var next = {};
			next[ key ] = value;
			editPost( { meta: next } );
		}

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'sri-videos-member',
				title: __( 'Paid student', 'sri-videos' ),
				className: 'sv-panel',
			},
			el( TextControl, {
				label: __( 'Paid version', 'sri-videos' ),
				placeholder: __( 'All Access', 'sri-videos' ),
				help: __( 'The tag beside the name in the panel, e.g. All Access or Term Pass.', 'sri-videos' ),
				value: meta._sv_plan || '',
				onChange: function ( value ) {
					set( '_sv_plan', value );
				},
			} ),
			el(
				Notice,
				{ status: 'info', isDismissible: false },
				__( 'The title is the student name and the body is the short comment shown under it.', 'sri-videos' )
			)
		);
	}

	registerPlugin( 'sri-videos-panels', { render: VideoPanel } );
	registerPlugin( 'sri-videos-review-panel', { render: ReviewPanel } );
	registerPlugin( 'sri-videos-member-panel', { render: MemberPanel } );
} )( window.wp );
