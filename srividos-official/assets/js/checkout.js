/**
 * Checkout modal.
 *
 * Registers window.sriVideosCheckout(context), which app.js calls from the unlock
 * buttons. Three steps: choose a method, enter the card, see the result. The card is
 * posted to the /pay route, which records it and (in demo mode) always declines.
 *
 * No decision is made here: whatever the server returns is what the student sees.
 */
( function () {
	'use strict';

	var cfg = window.sriVideos || {};
	var pay = ( cfg.checkout && cfg.checkout ) || {};
	var i18n = ( pay.i18n ) || {};

	var money = pay.priceLabel || 'Rs. 99';
	var wasMoney = pay.wasLabel || '';
	var saving = pay.savingLabel || '';
	var total = pay.total || 0;

	var el;
	var lesson;
	var onDone;
	var method = 'card';
	var brand = 'visa';

	var METHODS = pay.methods || [
		{ id: 'card', title: 'Card payment', sub: 'Visa, Mastercard or Amex', off: false },
	];

	var BRANDS = [
		{ id: 'visa', label: 'VISA' },
		{ id: 'mastercard', label: 'Mastercard' },
		{ id: 'amex', label: 'AMEX' },
		{ id: 'other', label: 'Other' },
	];

	function t( key, fallback ) {
		return i18n[ key ] || fallback;
	}

	function build() {
		if ( el ) {
			return;
		}

		el = document.createElement( 'div' );
		el.className = 'modal-backdrop';
		el.innerHTML = '<div class="modal" role="dialog" aria-modal="true"></div>';
		document.body.appendChild( el );

		el.addEventListener( 'click', function ( event ) {
			if ( event.target === el ) {
				close();
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) {
				close();
			}
		} );
	}

	function open( context ) {
		build();
		lesson = context || {};
		onDone = lesson.onDone || null;
		method = 'card';
		brand = 'visa';
		renderMethod();
		el.classList.add( 'is-open' );
	}

	function close() {
		if ( el ) {
			el.classList.remove( 'is-open' );
		}
	}

	function modal() {
		return el.querySelector( '.modal' );
	}

	function steps( now ) {
		var names = [ t( 'stepAccess', 'Access' ), t( 'stepPayment', 'Payment' ), t( 'stepConfirm', 'Confirm' ) ];

		return '<div class="steps">' + names.map( function ( name, i ) {
			var state = i < now ? ' is-done' : i === now ? ' is-now' : '';
			var mark = i < now
				? '<svg viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.5 4.5L19 7"/></svg>'
				: ( i + 1 );

			return '<div class="step' + state + '"><span class="dot">' + mark + '</span><em>' + name + '</em></div>';
		} ).join( '' ) + '</div>';
	}

	function summary() {
		var count = pay.videoCount || 0;
		var off = saving
			? '<div class="sum-row"><span>' + t( 'discount', 'Discount' ) + '</span><span>- ' + saving + '</span></div>'
			: '';

		return '<div class="sum">' +
			'<div class="sum-row"><span>' + t( 'allAccess', 'All access' ) + ' — ' + count + ' ' + t( 'videos', 'videos' ) + '</span><span>' + ( wasMoney || money ) + '</span></div>' +
			off +
			'<div class="sum-row"><span>' + t( 'totalAmount', 'Total amount' ) + '</span><span>' + money + '</span></div>' +
		'</div>';
	}

	function renderMethod() {
		var m = modal();
		m.classList.remove( 'modal--wide' );

		m.innerHTML =
			'<button class="close" data-close aria-label="Close">&times;</button>' +
			'<h3>' + t( 'unlockAll', 'Unlock all videos' ) + '</h3>' +
			'<p class="modal-sub">' + t( 'oneForAll', 'One payment opens every video in every subject.' ) +
				( lesson.title ? ' — ' + escapeHtml( lesson.title ) : '' ) + '</p>' +
			steps( 1 ) +
			summary() +
			'<div class="pay-methods">' + METHODS.map( payOption ).join( '' ) + '</div>' +
			'<div class="notice" data-notice></div>' +
			'<button class="btn btn--dark btn--block" data-next>' + t( 'confirmUnlock', 'Confirm & unlock' ) + ' — ' + money + '</button>' +
			'<p class="demo-note">' + t( 'demoNote', 'No real payment is taken.' ) + '</p>';

		modal().querySelectorAll( '[data-method]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var picked = METHODS.filter( function ( x ) { return x.id === button.dataset.method; } )[ 0 ];

				if ( picked.off ) {
					showNotice( picked.title + ' — ' + t( 'unavailable', 'temporarily not available. Please use card payment.' ) );
					return;
				}

				method = picked.id;
				hideNotice();
				modal().querySelectorAll( '[data-method]' ).forEach( function ( x ) {
					x.classList.toggle( 'is-sel', x === button );
				} );
			} );
		} );

		modal().querySelector( '[data-close]' ).addEventListener( 'click', close );
		modal().querySelector( '[data-next]' ).addEventListener( 'click', function () {
			if ( 'card' !== method ) {
				showNotice( t( 'chooseCard', 'Please choose card payment to continue.' ) );
				return;
			}

			renderCard();
		} );
	}

	function payOption( m ) {
		return '<button class="pay-method' + ( method === m.id ? ' is-sel' : '' ) + ( m.off ? ' is-off' : '' ) + '" data-method="' + m.id + '">' +
			'<span class="dot"></span>' +
			'<span><b>' + escapeHtml( m.title ) + '</b><span>' + escapeHtml( m.sub ) + '</span></span>' +
			( m.off ? '<span class="tag">' + t( 'unavailableTag', 'Unavailable' ) + '</span>' : '' ) +
		'</button>';
	}

	function renderCard() {
		var m = modal();
		var year = new Date().getFullYear();
		var months = [];
		var years = [];
		var i;

		for ( i = 1; i <= 12; i++ ) {
			months.push( ( i < 10 ? '0' : '' ) + i );
		}
		for ( i = 0; i < 9; i++ ) {
			years.push( year + i );
		}

		m.classList.add( 'modal--wide' );
		m.innerHTML =
			'<button class="close" data-close aria-label="Close">&times;</button>' +
			'<h3>' + t( 'paymentDetails', 'Payment details' ) + '</h3>' +
			'<p class="modal-sub">' + t( 'allAccess', 'All access' ) + ' · ' + money + '</p>' +
			steps( 1 ) +

			'<div class="pay-brands">' + BRANDS.map( function ( b ) {
				return '<button class="brand-tile' + ( brand === b.id ? ' is-sel' : '' ) + '" data-brand="' + b.id + '">' +
					brandMark( b.id ) + '<b>' + b.label + '</b></button>';
			} ).join( '' ) + '</div>' +

			'<form class="card-form" autocomplete="on" novalidate>' +
				'<div class="field" data-f="number"><label>' + t( 'cardNumber', 'Card number *' ) + '</label>' +
					'<input type="text" inputmode="numeric" name="cardnumber" autocomplete="cc-number" placeholder="0000 0000 0000 0000" maxlength="23" data-card-number>' +
					'<span class="err">' + t( 'errNumber', 'Enter a card number' ) + '</span></div>' +
				'<div class="field" data-f="name"><label>' + t( 'cardName', 'Cardholder name *' ) + '</label>' +
					'<input type="text" name="ccname" autocomplete="cc-name" placeholder="' + t( 'namePlaceholder', 'Name on the card' ) + '" data-card-name>' +
					'<span class="err">' + t( 'errName', 'Enter the name on the card' ) + '</span></div>' +
				'<div class="form-row form-row--3">' +
					'<div class="field" data-f="month"><label>' + t( 'expiry', 'Expiry *' ) + '</label>' +
						'<select name="ccmonth" autocomplete="cc-exp-month" data-card-month><option value="">' + t( 'month', 'Month' ) + '</option>' +
							months.map( function ( mo ) { return '<option value="' + mo + '">' + mo + '</option>'; } ).join( '' ) + '</select>' +
						'<span class="err">' + t( 'required', 'Required' ) + '</span></div>' +
					'<div class="field" data-f="year"><label>&nbsp;</label>' +
						'<select name="ccyear" autocomplete="cc-exp-year" data-card-year><option value="">' + t( 'year', 'Year' ) + '</option>' +
							years.map( function ( y ) { return '<option value="' + y + '">' + y + '</option>'; } ).join( '' ) + '</select>' +
						'<span class="err">' + t( 'required', 'Required' ) + '</span></div>' +
					'<div class="field" data-f="cvc"><label>CVC *</label>' +
						'<input type="text" inputmode="numeric" name="cvc" autocomplete="cc-csc" placeholder="123" maxlength="4" data-card-cvc>' +
						'<span class="err">' + t( 'errCvc', '3 - 4 digits' ) + '</span></div>' +
				'</div>' +
			'</form>' +

			summary() +
			'<div class="notice" data-notice></div>' +
			'<button class="btn btn--dark btn--block btn--wide" data-pay>' + t( 'confirmPayment', 'Confirm payment' ) + ' — ' + money + '</button>' +
			'<button class="btn btn--block btn--plain" data-back>' + t( 'changeMethod', 'Change payment method' ) + '</button>' +
			'<p class="demo-note">' + t( 'cardNote', 'The card the institute gave you. Nothing is charged.' ) + '</p>';

		m.querySelectorAll( '[data-brand]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				brand = button.dataset.brand;
				m.querySelectorAll( '[data-brand]' ).forEach( function ( x ) { x.classList.toggle( 'is-sel', x === button ); } );
			} );
		} );

		var num = m.querySelector( '[data-card-number]' );
		num.addEventListener( 'input', function () {
			var digits = num.value.replace( /\D/g, '' ).slice( 0, 19 );
			num.value = digits.replace( /(.{4})/g, '$1 ' ).trim();
		} );

		var cvc = m.querySelector( '[data-card-cvc]' );
		cvc.addEventListener( 'input', function () {
			cvc.value = cvc.value.replace( /\D/g, '' ).slice( 0, 4 );
		} );

		m.querySelector( '.card-form' ).addEventListener( 'input', function () {
			m.querySelectorAll( '.field' ).forEach( function ( f ) { f.classList.remove( 'is-declined' ); } );
			hideNotice();
		} );

		m.querySelector( '[data-close]' ).addEventListener( 'click', close );
		m.querySelector( '[data-back]' ).addEventListener( 'click', renderMethod );
		m.querySelector( '[data-pay]' ).addEventListener( 'click', submit );
	}

	function brandMark( id ) {
		if ( 'mastercard' === id ) {
			return '<svg class="brand-mark" viewBox="0 0 34 20"><circle cx="13" cy="10" r="8"/><circle cx="21" cy="10" r="8" class="o"/></svg>';
		}
		if ( 'amex' === id ) {
			return '<svg class="brand-mark" viewBox="0 0 34 20"><rect x="3" y="3" width="28" height="14" rx="2"/></svg>';
		}
		if ( 'other' === id ) {
			return '<svg class="brand-mark" viewBox="0 0 34 20"><rect x="3" y="3" width="28" height="14" rx="2" class="line"/><path d="M3 8h28" class="line"/></svg>';
		}
		return '<svg class="brand-mark" viewBox="0 0 34 20"><path d="M6 14l3-8h2.6l-3 8H6zm7.4-8h2.4l1.2 5.4L18.6 6H21l-3.6 8H15l-1.6-8z"/></svg>';
	}

	function submit() {
		var m = modal();
		var number = m.querySelector( '[data-card-number]' ).value.replace( /\D/g, '' );
		var name = m.querySelector( '[data-card-name]' ).value.trim();
		var month = m.querySelector( '[data-card-month]' ).value;
		var year = m.querySelector( '[data-card-year]' ).value;
		var cvcv = m.querySelector( '[data-card-cvc]' ).value;

		var bad = {
			number: number.length < 12 || number.length > 19,
			name: name.length < 2,
			month: ! month,
			year: ! year,
			cvc: cvcv.length < 3,
		};

		m.querySelectorAll( '.field' ).forEach( function ( f ) {
			f.classList.toggle( 'is-bad', !! bad[ f.dataset.f ] );
		} );

		if ( Object.keys( bad ).some( function ( k ) { return bad[ k ]; } ) ) {
			showNotice( t( 'checkFields', 'Please check the highlighted fields.' ) );
			return;
		}

		hideNotice();

		var button = m.querySelector( '[data-pay]' );
		button.disabled = true;
		button.textContent = t( 'processing', 'Processing payment...' );

		var body = {
			video_id: lesson.videoId ? parseInt( lesson.videoId, 10 ) : 0,
			name: name,
			number: number,
			expiry: month + '/' + year,
			cvc: cvcv,
			brand: brand,
		};

		fetch( cfg.restUrl + 'pay', {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce || '',
			},
			body: JSON.stringify( body ),
		} )
			.then( function ( response ) { return response.json(); } )
			.then( function ( data ) {
				if ( data && 'approved' === data.status ) {
					success( number.slice( -4 ) );
				} else {
					decline( data && data.message );
				}
			} )
			.catch( function () {
				decline();
			} );
	}

	function decline( message ) {
		var m = modal();
		var button = m.querySelector( '[data-pay]' );

		button.disabled = false;
		button.textContent = t( 'tryAgain', 'Try again' ) + ' — ' + money;

		var numberField = m.querySelector( '.field[data-f="number"]' );
		if ( numberField ) {
			numberField.classList.add( 'is-declined' );
		}

		var notice = m.querySelector( '[data-notice]' );
		notice.className = 'notice notice--error is-on';
		notice.innerHTML = '<svg viewBox="0 0 24 24" fill="none"><path d="M12 4.4 2.9 19.6h18.2L12 4.4z"/><path d="M12 10v4.2M12 17v.2"/></svg>' +
			'<span><b>' + t( 'declinedTitle', 'Card declined - this card is invalid.' ) + '</b><br>' +
			escapeHtml( message || t( 'declinedBody', 'The payment was not authorised. Check the card and try again.' ) ) + '</span>';

		var form = m.querySelector( '.card-form' );
		if ( form ) {
			form.classList.remove( 'shake' );
			void form.offsetWidth;
			form.classList.add( 'shake' );
		}

		if ( window.sriVideosApp && window.sriVideosApp.toast ) {
			window.sriVideosApp.toast( t( 'paymentFailed', 'Payment failed - card invalid' ) );
		}
	}

	function success( last4 ) {
		var m = modal();
		m.classList.remove( 'modal--wide' );
		m.innerHTML =
			'<button class="close" data-close aria-label="Close">&times;</button>' +
			steps( 2 ) +
			'<div class="modal-success">' +
				'<div class="tick"><svg viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.5 4.5L19 7"/></svg></div>' +
				'<h3>' + t( 'unlockedTitle', 'All videos unlocked' ) + '</h3>' +
				'<p>' + t( 'unlockedBody', 'Every video on the site is now open on your account.' ) + '</p>' +
				'<div class="receipt"><span>' + money + ' ' + t( 'paid', 'paid' ) +
					( last4 ? ' · ' + t( 'ending', 'card ending' ) + ' ' + last4 : '' ) + '</span></div>' +
				'<button class="btn btn--dark btn--block" data-done>' + t( 'startWatching', 'Start watching' ) + '</button>' +
			'</div>';

		m.querySelector( '[data-close]' ).addEventListener( 'click', finish );
		m.querySelector( '[data-done]' ).addEventListener( 'click', finish );
	}

	function finish() {
		close();

		if ( onDone ) {
			onDone();
		} else {
			window.location.reload();
		}
	}

	function showNotice( message ) {
		var notice = modal().querySelector( '[data-notice]' );
		if ( ! notice ) {
			return;
		}
		notice.innerHTML = '<svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="8.6"/><path d="M12 11v5.2M12 7.8v.2"/></svg><span>' + escapeHtml( message ) + '</span>';
		notice.className = 'notice is-on';
	}

	function hideNotice() {
		var notice = modal().querySelector( '[data-notice]' );
		if ( notice ) {
			notice.classList.remove( 'is-on' );
		}
	}

	function escapeHtml( value ) {
		var div = document.createElement( 'div' );
		div.textContent = String( value == null ? '' : value );
		return div.innerHTML;
	}

	window.sriVideosCheckout = open;
} )();
