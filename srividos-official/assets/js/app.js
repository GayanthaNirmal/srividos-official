/**
 * Sri-Videos Official — front end behaviour.
 *
 * The markup and every access decision come from PHP. This file only adds the
 * behaviour on top: the header that hides on scroll, the mobile menu, the theme
 * switch, hover previews, the search overlay and the preview timer on the player.
 *
 * Nothing here decides who may watch what. A visitor without access is never sent
 * the full video address in the first place, so this script has nothing to leak.
 */
( function () {
	'use strict';

	var cfg = window.sriVideos || {};
	var i18n = cfg.i18n || {};

	var $ = function ( sel, root ) { return ( root || document ).querySelector( sel ); };
	var $$ = function ( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	};

	/* ---------------------------------------------------------------- storage */
	var store = {
		read: function ( key, fallback ) {
			try {
				var raw = localStorage.getItem( 'srividos:' + key );
				return null === raw ? fallback : JSON.parse( raw );
			} catch ( e ) {
				return fallback;
			}
		},
		write: function ( key, value ) {
			try {
				localStorage.setItem( 'srividos:' + key, JSON.stringify( value ) );
			} catch ( e ) {}
		},
	};

	/* ------------------------------------------------------------------ toast */
	var toastEl;
	var toastTimer;

	function toast( message ) {
		if ( ! toastEl ) {
			toastEl = document.createElement( 'div' );
			toastEl.className = 'toast';
			document.body.appendChild( toastEl );
		}

		toastEl.textContent = message;
		toastEl.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			toastEl.classList.remove( 'is-on' );
		}, 2600 );
	}

	/* --------------------------------------------------------------- checkout */
	/* The checkout is added by the payment step. Until then the unlock buttons say
	   so rather than failing silently. */
	function openCheckout( context ) {
		if ( typeof window.sriVideosCheckout === 'function' ) {
			window.sriVideosCheckout( context || {} );
			return;
		}

		toast( i18n.checkoutMissing || 'Checkout is not set up yet.' );
	}

	/* ---------------------------------------------------------------- reveal */
	var revealObserver = 'IntersectionObserver' in window
		? new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						entry.target.classList.add( 'is-in' );
						revealObserver.unobserve( entry.target );
					}
				} );
		  }, { threshold: 0.08 } )
		: null;

	function revealScan( root ) {
		$$( '.reveal', root ).forEach( function ( element, index ) {
			if ( element.classList.contains( 'is-in' ) ) {
				return;
			}

			if ( ! revealObserver || prefersCalm() ) {
				element.classList.add( 'is-in' );
				return;
			}

			element.style.transitionDelay = Math.min( index % 8, 7 ) * 40 + 'ms';
			revealObserver.observe( element );
		} );
	}

	/* --------------------------------------------------------- hover preview */
	var HOVER_PREVIEW = 5000;

	/* Somebody who has asked their system for less movement should not get a video
	   starting itself under the cursor. */
	var calmMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' );

	function prefersCalm() {
		return !! ( calmMotion && calmMotion.matches );
	}

	function hoverPreview( box, video ) {
		var stop;

		box.addEventListener( 'mouseenter', function () {
			if ( prefersCalm() ) {
				return;
			}

			clearTimeout( stop );
			video.play().catch( function () {} );
			stop = setTimeout( function () { video.pause(); }, HOVER_PREVIEW );
		} );

		box.addEventListener( 'mouseleave', function () {
			clearTimeout( stop );
			video.pause();
			try { video.currentTime = 1; } catch ( e ) {}
		} );
	}

	/* ------------------------------------------------------------------ cards */
	function initCards( root ) {
		$$( '.card-media video', root ).forEach( function ( video ) {
			var card = video.closest( '.card' );
			if ( card ) { hoverPreview( card, video ); }
		} );

		$$( '.tile video', root ).forEach( function ( video ) {
			var tile = video.closest( '.tile' );
			if ( tile ) { hoverPreview( tile, video ); }
		} );

		var favourites = store.read( 'favs', [] );

		$$( '[data-fav]', root ).forEach( function ( button ) {
			var id = button.getAttribute( 'data-fav' );

			if ( favourites.indexOf( id ) > -1 ) {
				button.classList.add( 'is-on' );
			}

			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();

				var list = store.read( 'favs', [] );
				var at = list.indexOf( id );

				if ( at > -1 ) {
					list.splice( at, 1 );
					button.classList.remove( 'is-on' );
					toast( i18n.unsaved || 'Removed from your list' );
				} else {
					list.push( id );
					button.classList.add( 'is-on' );
					toast( i18n.saved || 'Saved to your list' );
				}

				store.write( 'favs', list );
			} );
		} );
	}

	/* ----------------------------------------------------------------- header */
	function initHeader() {
		var nav = $( '.nav' );
		if ( ! nav ) { return; }

		var topbar = $( '.topbar' );
		var last = window.scrollY;
		var ticking = false;

		/* Anything parked under the header reads --sv-nav-bottom, so it clears the
		   header wherever the header currently is. It deliberately ignores the header
		   hiding on scroll: a panel that jumped up and down with it would be worse
		   than one that simply stays put. */
		var setBottom = function ( navTop ) {
			document.documentElement.style.setProperty(
				'--sv-nav-bottom',
				( navTop + nav.offsetHeight ) + 'px'
			);
		};

		var setHeight = function () {
			document.documentElement.style.setProperty( '--nav-h', nav.offsetHeight + 'px' );
			setBottom( parseFloat( nav.style.top ) || 0 );
		};
		setHeight();
		window.addEventListener( 'resize', setHeight );

		var update = function () {
			ticking = false;

			var y = Math.max( 0, window.scrollY );
			var strip = topbar ? topbar.offsetHeight : 0;
			var navTop = Math.max( 0, strip - y );

			nav.style.top = navTop + 'px';
			setBottom( navTop );
			nav.classList.toggle( 'is-stuck', y > strip );

			var past = y > strip + nav.offsetHeight;

			if ( y > last && past && ! menuIsOpen() ) {
				nav.classList.add( 'is-hidden' );
			} else if ( y < last || ! past ) {
				nav.classList.remove( 'is-hidden' );
			}

			last = y;
		};

		window.addEventListener( 'scroll', function () {
			if ( ! ticking ) {
				ticking = true;
				requestAnimationFrame( update );
			}
		}, { passive: true } );

		update();
	}

	/* ------------------------------------------------------------ mobile menu */
	function menuIsOpen() {
		var links = $( '.nav-links' );
		return !! links && links.classList.contains( 'is-open' );
	}

	function initMenu() {
		var burger = $( '[data-menu]' );
		var links = $( '.nav-links' );

		if ( ! burger || ! links ) { return; }

		var setOpen = function ( on ) {
			links.classList.toggle( 'is-open', on );
			burger.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
			/* The menu drops out of the header over the paid members card, so the
			   stylesheet takes the card out of the way while it is open. */
			document.documentElement.classList.toggle( 'sv-menu-open', on );
		};

		burger.addEventListener( 'click', function ( event ) {
			event.stopPropagation();
			setOpen( ! menuIsOpen() );
		} );

		$$( 'a', links ).forEach( function ( link ) {
			link.addEventListener( 'click', function () { setOpen( false ); } );
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( menuIsOpen() && ! event.target.closest( '.nav' ) ) { setOpen( false ); }
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) { setOpen( false ); }
		} );

		window.addEventListener( 'resize', function () {
			if ( window.innerWidth > 860 ) { setOpen( false ); }
		} );
	}

	/* ------------------------------------------------------------------ theme */
	function initTheme() {
		var root = document.documentElement;
		var buttons = $$( '[data-theme-toggle]' );

		if ( ! buttons.length ) { return; }

		var label = function () {
			var dark = 'dark' === root.getAttribute( 'data-theme' );

			buttons.forEach( function ( button ) {
				button.setAttribute( 'aria-label', dark
					? ( i18n.themeLight || 'Switch to light mode' )
					: ( i18n.themeDark || 'Switch to dark mode' ) );
			} );
		};

		label();

		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var next = 'dark' === root.getAttribute( 'data-theme' ) ? 'light' : 'dark';
				root.setAttribute( 'data-theme', next );
				store.write( 'theme', next );
				label();
			} );
		} );
	}

	/* -------------------------------------------------------------- countdown */
	function initCountdown() {
		var element = $( '[data-countdown]' );
		if ( ! element ) { return; }

		var left = parseInt( element.getAttribute( 'data-countdown' ), 10 );
		left = isNaN( left ) || left < 1 ? 48 * 60 + 30 : left;

		var tick = function () {
			var h = Math.floor( left / 3600 );
			var m = Math.floor( ( left % 3600 ) / 60 );
			var s = left % 60;

			element.textContent =
				( h ? String( h ).padStart( 2, '0' ) + ':' : '' ) +
				String( m ).padStart( 2, '0' ) + ':' +
				String( s ).padStart( 2, '0' );

			if ( left > 0 ) { left--; }
		};

		tick();
		setInterval( tick, 1000 );
	}

	/* ----------------------------------------------------------------- player */
	function initPlayer() {
		var wrap = $( '[data-player-wrap]' );
		if ( ! wrap ) { return; }

		var video = $( '[data-player]', wrap );
		if ( ! video ) { return; }

		var gated = '1' === wrap.getAttribute( 'data-gated' );
		/* No free preview at all: the server sent no file, so there is nothing here
		   to play, seek or time. */
		var locked = '1' === wrap.getAttribute( 'data-locked' );
		var paywall = $( '[data-paywall]', wrap );
		var chip = $( '[data-preview-chip]', wrap );
		var left = $( '[data-preview-left]', wrap );
		/* Not `|| 30`: nought is a real setting and must not fall through to it. */
		var seconds = parseInt( wrap.getAttribute( 'data-preview' ), 10 );
		if ( isNaN( seconds ) || seconds < 0 ) { seconds = 30; }
		var ratio = parseFloat( wrap.getAttribute( 'data-ratio' ) ) || 0.4;
		var limit = seconds;
		var guard = false;

		var secs = function ( n ) { return Math.ceil( n ) + 's'; };

		/* A short clip would end before the limit, so cap the preview at a share of
		   whatever the file actually is. */
		var computeLimit = function () {
			var d = video.duration;
			limit = ( isFinite( d ) && d > 0 )
				? Math.min( seconds, Math.max( 4, d * ratio ) )
				: seconds;
		};

		video.addEventListener( 'loadedmetadata', computeLimit );

		/* Buttons exist whether or not the video is gated. */
		$$( '[data-restart]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				if ( paywall ) { paywall.classList.remove( 'is-open' ); }
				if ( chip && gated ) { chip.classList.add( 'is-on' ); }
				try { video.currentTime = 0; } catch ( e ) {}
				video.play().catch( function () {} );
			} );
		} );

		$$( '[data-buy], [data-paywall-buy]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				if ( ! gated ) {
					if ( paywall ) { paywall.classList.remove( 'is-open' ); }
					video.play().catch( function () {} );
					return;
				}

				openCheckout( { videoId: wrap.getAttribute( 'data-video' ) } );
			} );
		} );

		/* Nothing was sent to play. The unlock panel is already up from the server;
		   leave it there and do not go near the empty video element. */
		if ( locked ) {
			video.removeAttribute( 'controls' );
			return;
		}

		if ( ! gated ) { return; }

		var gate = function () {
			video.pause();
			if ( paywall ) { paywall.classList.add( 'is-open' ); }
			if ( chip ) { chip.classList.remove( 'is-on' ); }
		};

		video.addEventListener( 'timeupdate', function () {
			if ( left ) {
				left.textContent = ( i18n.previewLeft || 'Free preview - %s left' )
					.replace( '%s', secs( Math.max( 0, limit - video.currentTime ) ) );
			}

			if ( video.currentTime >= limit ) {
				try { video.currentTime = Math.max( 0, limit - 0.05 ); } catch ( e ) {}
				gate();
			}
		} );

		video.addEventListener( 'ended', gate );

		video.addEventListener( 'seeking', function () {
			if ( video.currentTime > limit && ! guard ) {
				guard = true;
				try { video.currentTime = Math.max( 0, limit - 0.05 ); } catch ( e ) {}
				if ( paywall ) { paywall.classList.add( 'is-open' ); }
				setTimeout( function () { guard = false; }, 60 );
			}
		} );

		video.addEventListener( 'play', function () {
			if ( video.currentTime >= limit ) { gate(); }
		} );
	}

	/* ----------------------------------------------------------------- search */
	var searchEl;
	var searchInput;
	var searchList;
	var searchHits = [];
	var searchIndex = 0;
	var searchTimer;

	function initSearch() {
		if ( ! $( '[data-search]' ) ) { return; }

		searchEl = document.createElement( 'div' );
		searchEl.className = 'search-overlay';
		searchEl.innerHTML =
			'<div class="search-panel" role="dialog" aria-modal="true">' +
				'<div class="search-head">' +
					'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>' +
					'<input type="search" data-search-input aria-label="' +
						( i18n.searchPlaceholder || 'Search' ) + '" placeholder="' +
						( i18n.searchPlaceholder || 'Search' ) + '">' +
					'<span class="esc">ESC</span>' +
				'</div>' +
				'<div class="search-results" data-search-results></div>' +
			'</div>';

		document.body.appendChild( searchEl );

		searchInput = $( '[data-search-input]', searchEl );
		searchList = $( '[data-search-results]', searchEl );

		$$( '[data-search]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				openSearch();
			} );
		} );

		searchEl.addEventListener( 'click', function ( event ) {
			if ( event.target === searchEl ) { closeSearch(); }
		} );

		searchInput.addEventListener( 'input', function () {
			clearTimeout( searchTimer );
			searchTimer = setTimeout( function () {
				runSearch( searchInput.value );
			}, 180 );
		} );

		searchInput.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) { closeSearch(); return; }
			if ( ! searchHits.length ) { return; }

			if ( 'ArrowDown' === event.key ) { event.preventDefault(); moveSearch( 1 ); }
			if ( 'ArrowUp' === event.key ) { event.preventDefault(); moveSearch( -1 ); }
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				window.location.href = searchHits[ searchIndex ].url;
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			var typing = /^(INPUT|TEXTAREA|SELECT)$/.test( document.activeElement.tagName );

			if ( '/' === event.key && ! typing ) {
				event.preventDefault();
				openSearch();
			}
		} );
	}

	function openSearch() {
		searchEl.classList.add( 'is-open' );
		runSearch( searchInput.value );
		setTimeout( function () { searchInput.focus(); }, 40 );
	}

	function closeSearch() {
		searchEl.classList.remove( 'is-open' );
	}

	function runSearch( term ) {
		if ( ! cfg.restUrl ) { return; }

		var url = cfg.restUrl + 'search?per_page=8&q=' + encodeURIComponent( ( term || '' ).trim() );

		fetch( url, { credentials: 'same-origin' } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( data ) {
				searchHits = ( data && data.results ) || [];
				searchIndex = 0;
				paintSearch( ( term || '' ).trim() );
			} )
			.catch( function () {
				searchList.innerHTML = '<div class="search-empty">' +
					( i18n.searchFailed || 'Search is unavailable right now.' ) + '</div>';
			} );
	}

	function paintSearch( term ) {
		if ( ! searchHits.length ) {
			searchList.innerHTML = '<div class="search-empty">' +
				( i18n.noResults || 'Nothing found.' ) + '</div>';
			return;
		}

		searchList.innerHTML = searchHits.map( function ( hit, index ) {
			var open = hit.free || hit.open;
			var icon = open
				? '<path d="M8 5.5v13l11-6.5-11-6.5z" fill="currentColor"/>'
				: '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/>';

			var media = hit.clip
				? '<video muted playsinline preload="metadata" src="' + hit.clip + '#t=1"></video>'
				: ( hit.thumb ? '<img src="' + hit.thumb + '" alt="" loading="lazy">' : '' );

			var sub = [ hit.subject, hit.label, hit.duration ].filter( Boolean ).join( ' · ' );

			return '<a class="search-row' + ( 0 === index ? ' is-active' : '' ) + '" href="' + hit.url + '">' +
				'<span class="search-thumb">' + media + '</span>' +
				'<span class="txt"><b></b><span></span></span>' +
				'<span class="flag' + ( open ? ' is-free' : '' ) + '">' +
					'<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">' + icon + '</svg>' +
				'</span>' +
			'</a>';
		} ).join( '' );

		/* Titles are written as text, never as HTML, so a video called
		   "<script>" stays a title. */
		$$( '.search-row', searchList ).forEach( function ( row, index ) {
			var hit = searchHits[ index ];
			$( 'b', row ).textContent = hit.title;
			$( 'span span', row ).textContent = [ hit.subject, hit.label, hit.duration ]
				.filter( Boolean ).join( ' · ' );
		} );

		void term;
	}

	function moveSearch( step ) {
		searchIndex = ( searchIndex + step + searchHits.length ) % searchHits.length;

		$$( '.search-row', searchList ).forEach( function ( row, index ) {
			row.classList.toggle( 'is-active', index === searchIndex );
		} );

		var active = $( '.search-row.is-active', searchList );
		if ( active ) { active.scrollIntoView( { block: 'nearest' } ); }
	}

	/* ------------------------------------------------------ sliding rail */
	function initVideoRails() {
		$$( '[data-video-rail]' ).forEach( function ( rail ) {
			var track = $( '[data-rail-track]', rail );
			var nav = $( '[data-rail-nav]', rail );
			var prev = $( '[data-rail-prev]', rail );
			var next = $( '[data-rail-next]', rail );

			if ( ! track || ! nav ) {
				return;
			}

			/* One press moves a whole screenful, so a page of the rail lines up with
			   the grid it replaced rather than drifting half a card at a time. */
			var step = function () {
				return Math.max( 1, track.clientWidth );
			};

			var paint = function () {
				var slack = track.scrollWidth - track.clientWidth;

				/* Nothing to slide to: the arrows would only be something to press
				   that does nothing. */
				nav.hidden = slack < 8;

				if ( nav.hidden ) {
					return;
				}

				/* A couple of pixels of slack - browsers land on fractions. */
				prev.disabled = track.scrollLeft <= 2;
				next.disabled = track.scrollLeft >= slack - 2;
			};

			/* The scroll event repaints the arrows as the rail moves, but it is not
			   relied on alone: a smooth scroll that is interrupted, or a browser that
			   coalesces the events away, would otherwise leave a button greyed out
			   when it should not be. Each press checks again once the slide is over. */
			var slide = function ( direction ) {
				track.scrollBy( {
					left: direction * step(),
					behavior: prefersCalm() ? 'instant' : 'smooth',
				} );

				setTimeout( paint, 60 );
				setTimeout( paint, 450 );
				setTimeout( paint, 900 );
			};

			if ( prev ) {
				prev.addEventListener( 'click', function () { slide( -1 ); } );
			}

			if ( next ) {
				next.addEventListener( 'click', function () { slide( 1 ); } );
			}

			track.addEventListener( 'scroll', function () {
				if ( ! rail.__ticking ) {
					rail.__ticking = true;
					requestAnimationFrame( function () {
						rail.__ticking = false;
						paint();
					} );
				}
			}, { passive: true } );

			window.addEventListener( 'resize', paint );

			/* The cards carry videos and images, so the width is not final at boot. */
			window.addEventListener( 'load', paint );
			setTimeout( paint, 400 );
			paint();
		} );
	}

	/* --------------------------------------------------- paid students panel */
	function initMembersPanel() {
		var panel = $( '[data-members-panel]' );
		var backdrop = $( '[data-members-backdrop]' );
		var buttons = $$( '[data-members-open]' );

		if ( ! panel ) {
			return;
		}

		/* The header takes a transform when it hides on scroll, and a transformed
		   element becomes the containing block for anything fixed inside it - which
		   would drag the button and the panel off the top of the screen with the
		   header. Moving all three to the end of the body pins them to the window,
		   and takes the button out of the navigation bar's layout entirely. */
		buttons.forEach( function ( button ) {
			document.body.appendChild( button );
		} );

		if ( backdrop ) {
			document.body.appendChild( backdrop );
		}

		document.body.appendChild( panel );

		var setOpen = function ( on ) {
			panel.classList.toggle( 'is-open', on );
			panel.setAttribute( 'aria-hidden', on ? 'false' : 'true' );

			if ( backdrop ) {
				backdrop.classList.toggle( 'is-on', on );
			}

			buttons.forEach( function ( button ) {
				button.setAttribute( 'aria-expanded', on ? 'true' : 'false' );
			} );

			document.documentElement.classList.toggle( 'sv-members-open', on );

			if ( on ) {
				var close = $( '[data-members-close]', panel );
				if ( close ) {
					setTimeout( function () { close.focus(); }, 60 );
				}
			}
		};

		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				event.stopPropagation();
				setOpen( ! panel.classList.contains( 'is-open' ) );
			} );
		} );

		$$( '[data-members-close]', panel ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				setOpen( false );

				if ( buttons[ 0 ] ) {
					buttons[ 0 ].focus();
				}
			} );
		} );

		if ( backdrop ) {
			backdrop.addEventListener( 'click', function () { setOpen( false ); } );
		}

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && panel.classList.contains( 'is-open' ) ) {
				setOpen( false );

				if ( buttons[ 0 ] ) {
					buttons[ 0 ].focus();
				}
			}
		} );

		/* Whatever the block was saved with, the panel state and the button agree. */
		setOpen( panel.classList.contains( 'is-open' ) );
	}

	/* --------------------------------------------------------------- age gate */
	function initAgeGate() {
		var gate = $( '[data-age-gate]' );
		if ( ! gate ) {
			return;
		}

		var yes = $( '[data-age-yes]', gate );
		var no = $( '[data-age-no]', gate );

		if ( yes ) {
			yes.addEventListener( 'click', function () {
				store.write( 'age', 'ok' );
				document.documentElement.setAttribute( 'data-age', 'ok' );
			} );
		}

		if ( no ) {
			no.addEventListener( 'click', function () {
				var card = $( '[data-age-card]', gate );
				if ( ! card ) {
					return;
				}

				card.innerHTML =
					'<div class="lock"><svg viewBox="0 0 24 24" fill="none"><rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/></svg></div>' +
					'<h2>' + ( i18n.ageNoTitle || 'Sorry, you cannot enter' ) + '</h2>' +
					'<p>' + ( i18n.ageNoBody || 'You must be at least 18 years of age to view this content. Please close this page.' ) + '</p>';
			} );
		}
	}

	/* ------------------------------------------------------------ review form */
	function initReviewForm() {
		var form = $( '[data-review-form]' );
		if ( ! form ) {
			return;
		}

		var ratingField = $( '[data-review-rating]', form );
		var stars = $$( '.star-pick__star', form );
		var notice = $( '[data-review-notice]', form );
		var submit = $( '[data-review-submit]', form );

		var paint = function ( value ) {
			stars.forEach( function ( star, index ) {
				var on = index < value;
				star.classList.toggle( 'is-on', on );
				star.setAttribute( 'aria-checked', index + 1 === value ? 'true' : 'false' );
			} );
		};

		stars.forEach( function ( star ) {
			star.addEventListener( 'click', function () {
				var value = parseInt( star.getAttribute( 'data-value' ), 10 ) || 5;
				ratingField.value = value;
				paint( value );
			} );
		} );

		var say = function ( message, kind ) {
			notice.textContent = message;
			notice.className = 'notice is-on' + ( 'error' === kind ? ' notice--error' : '' );
		};

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();

			var name = $( '[data-review-name]', form );
			var text = $( '[data-review-text]', form );

			var bad = {
				name: name.value.trim().length < 2,
				text: text.value.trim().length < 10,
			};

			$$( '.field', form ).forEach( function ( field ) {
				field.classList.toggle( 'is-bad', !! bad[ field.getAttribute( 'data-f' ) ] );
			} );

			if ( bad.name || bad.text ) {
				say( i18n.reviewCheck || 'Please add your name and a few words.', 'error' );
				return;
			}

			submit.disabled = true;
			var original = submit.textContent;
			submit.textContent = i18n.reviewSending || 'Sending…';

			fetch( cfg.restUrl + 'review', {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': cfg.nonce || '',
				},
				body: JSON.stringify( {
					name: name.value.trim(),
					text: text.value.trim(),
					rating: parseInt( ratingField.value, 10 ) || 5,
				} ),
			} )
				.then( function ( response ) { return response.json(); } )
				.then( function ( data ) {
					if ( data && 'pending' === data.status ) {
						form.innerHTML = '<div class="review-thanks">' +
							'<div class="tick"><svg viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.5 4.5L19 7"/></svg></div>' +
							'<p></p></div>';
						$( '.review-thanks p', form ).textContent = data.message;
						return;
					}

					submit.disabled = false;
					submit.textContent = original;
					say( ( data && data.message ) || ( i18n.reviewFailed || 'Could not send that. Please try again.' ), 'error' );
				} )
				.catch( function () {
					submit.disabled = false;
					submit.textContent = original;
					say( i18n.reviewFailed || 'Could not send that. Please try again.', 'error' );
				} );
		} );
	}

	/* ------------------------------------------------------------- protection */
	function initProtection() {
		if ( ! cfg.protect ) { return; }

		document.addEventListener( 'contextmenu', function ( event ) {
			if ( event.target.closest( 'video, .card-media, .player, .tile' ) ) {
				event.preventDefault();
				toast( i18n.protected || 'Downloading is not allowed' );
			}
		} );

		document.addEventListener( 'dragstart', function ( event ) {
			if ( 'VIDEO' === event.target.tagName ) { event.preventDefault(); }
		} );

		document.addEventListener( 'keydown', function ( event ) {
			var key = event.key.toLowerCase();

			if ( ( event.ctrlKey || event.metaKey ) && ( 's' === key || 'u' === key ) ) {
				event.preventDefault();
				toast( i18n.protected || 'This page is protected' );
			}
		} );
	}

	/* ------------------------------------------------------------------- boot */
	function boot() {
		initAgeGate();
		initHeader();
		initMenu();
		initTheme();
		initCountdown();
		initCards( document );
		initVideoRails();
		initPlayer();
		initSearch();
		initMembersPanel();
		initReviewForm();
		initProtection();
		revealScan( document );

		window.addEventListener( 'load', function () { revealScan( document ); } );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}

	/* Let the payment step and any plugin reuse these. */
	window.sriVideosApp = {
		toast: toast,
		revealScan: revealScan,
		initCards: initCards,
		store: store,
	};
} )();
