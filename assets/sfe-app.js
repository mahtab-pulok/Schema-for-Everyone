/*
 * Schema for Everyone - shared editor UI (Gutenberg / Classic / Elementor).
 * Mounts into every `.sfe-mount[data-post-id]` element. No dependencies.
 */
( function () {
	'use strict';

	var CFG = window.SFE_CFG;
	if ( ! CFG ) {
		return;
	}

	/* ---------------- helpers ---------------- */

	// Custom display condition: what is tested, and how
	var FIELD_LABELS = { url: 'Page URL', title: 'Page Title', slug: 'Slug' };
	var OPERATORS = [
		[ 'equals', 'Equals' ], [ 'contains', 'Contains' ], [ 'contains_any', 'Contains Any' ], [ 'starts_with', 'Starts With' ],
		[ 'ends_with', 'Ends With' ], [ 'regex', 'Regex' ], [ 'matches', 'Matches' ], [ 'matches_any', 'Matches Any' ],
		[ 'not_equals', 'Do not Equals' ], [ 'not_contains', 'Do not Contains' ], [ 'not_regex', 'Do not Match Regex' ], [ 'not_matches', 'Do not Match' ]
	];
	var OP_LABELS = {};
	OPERATORS.forEach( function ( o ) {
		OP_LABELS[ o[ 0 ] ] = o[ 1 ];
	} );

	var ICONS = {
		article: '<svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M8.5 8h7M8.5 12h7M8.5 16h4"/></svg>',
		product: '<svg viewBox="0 0 24 24"><path d="M3 4h2.5l2.2 10.2a1 1 0 0 0 1 .8h8.6a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9.5" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/></svg>',
		organization: '<svg viewBox="0 0 24 24"><path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-6h6v6M8.5 10.5h1M14.5 10.5h1"/></svg>',
		website: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9S14.500 18.300 12 21c-2.500-2.700-3.800-5.700-3.800-9S9.500 5.700 12 3z"/></svg>',
		collection: '<svg viewBox="0 0 24 24"><rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/></svg>',
		custom: '<svg viewBox="0 0 24 24"><path d="M8.500 8 4 12l4.500 4M15.500 8 20 12l-4.500 4M13.500 5l-3 14"/></svg>',
		profile: '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3-6 7-6s7 2.4 7 6"/></svg>',
		aboutpage: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.01"/></svg>',
		contactpage: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>',
		faq: '<svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/><path d="M10 9.5a2 2 0 1 1 3 1.7c-.7.4-1 .8-1 1.5M12 14.8v.01"/></svg>',
		qapage: '<svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/><path d="M10 9.5a2 2 0 1 1 3 1.7c-.7.4-1 .8-1 1.5M12 14.8v.01"/></svg>',
		howto: '<svg viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><path d="m3.5 6 1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/></svg>',
		review: '<svg viewBox="0 0 24 24"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>',
		software: '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M6.5 6.5h.01M9.5 6.5h.01"/></svg>',
		video: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m10 9.5 5 2.5-5 2.5z"/></svg>',
		event: '<svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/></svg>',
		recipe: '<svg viewBox="0 0 24 24"><path d="M7 3v7M5 3v4a2 2 0 0 0 4 0V3M7 10v11"/><path d="M17 3c-2 1.500-3 4-3 7h3v11"/></svg>',
		service: '<svg viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="12" rx="2"/><path d="M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/></svg>',
		music: '<svg viewBox="0 0 24 24"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
		sitenav: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/></svg>',
		course: '<svg viewBox="0 0 24 24"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.500V16c0 1.400 2.700 3 6 3s6-1.600 6-3v-4.500"/><path d="M22 9v6"/></svg>',
		jobposting: '<svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/></svg>',
		book: '<svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
		localbusiness: '<svg viewBox="0 0 24 24"><path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.500 11-6.500 11z"/><circle cx="12" cy="10" r="2.300"/></svg>',
		itemlist: '<svg viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.500" cy="6" r="1"/><circle cx="4.500" cy="12" r="1"/><circle cx="4.500" cy="18" r="1"/></svg>',
		breadcrumb: '<svg viewBox="0 0 24 24"><circle cx="4" cy="12" r="1.500"/><path d="M9 8l4 4-4 4"/><path d="M15 8l4 4-4 4"/></svg>',
		calendar: '<svg viewBox="0 0 24 24"><rect x="3.500" y="5" width="17" height="15.500" rx="2"/><path d="M3.500 10h17M8 3v4M16 3v4"/></svg>',
		factcheck: '<svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.500-3.200 8-8 9-4.800-1-8-4.500-8-9V6z"/><path d="M8.500 12l2.500 2.500L15.500 9.500"/></svg>',
		dataset: '<svg viewBox="0 0 24 24"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.700 3.600 3 8 3s8-1.300 8-3V5"/><path d="M4 11v6c0 1.700 3.600 3 8 3s8-1.300 8-3v-6"/></svg>',
		movie: '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 5v14M17 5v14M3 9.500h4M3 14.500h4M17 9.500h4M17 14.500h4"/></svg>',
		carousel: '<svg viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="1"/><path d="M2 9l2 3-2 3M22 9l-2 3 2 3"/></svg>',
		productgroup: '<svg viewBox="0 0 24 24"><path d="M12 3l8 4.500v9L12 21l-8-4.500v-9z"/><path d="M12 12l8-4.500M12 12v9M12 12L4 7.500"/></svg>',
		eddproduct: '<svg viewBox="0 0 24 24"><path d="M3 4h2.5l2.2 10.2a1 1 0 0 0 1 .8h8.6a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9.5" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/></svg>',
		podcast: '<svg viewBox="0 0 24 24"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"/></svg>',
		person: '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.600-7 8-7s8 3 8 7"/></svg>',
		personorg: '<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.200 2.700-5.500 6-5.500s6 2.300 6 5.500"/><rect x="15" y="11" width="6" height="9" rx="1"/></svg>',
		edit: '<svg viewBox="0 0 24 24"><path d="M4 20h4L19 9a2.100 2.100 0 0 0-3-3L5 17v3z"/><path d="m14 7 3 3"/></svg>',
		trash: '<svg viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>',
		plus: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.500"/><path d="M12 8v8M8 12h8"/></svg>',
		copy: '<svg viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>',
		close: '<svg viewBox="0 0 24 24"><path d="M5 5l14 14M19 5 5 19"/></svg>'
	};

	// Common schema.org types offered as suggestions in Display Conditions > Insert > Custom (the first ones are the types this plugin outputs)
	var SCHEMA_TYPES = [ 'Article', 'BlogPosting', 'NewsArticle', 'Product', 'Organization', 'WebSite', 'WebPage', 'CollectionPage', 'ProfilePage', 'SearchResultsPage', 'Person', 'LocalBusiness', 'Event', 'Recipe', 'FAQPage', 'HowTo', 'Review', 'VideoObject', 'ImageObject', 'BreadcrumbList', 'ItemList', 'ListItem', 'Offer', 'AggregateOffer', 'AggregateRating', 'Rating', 'Course', 'JobPosting', 'SoftwareApplication', 'MobileApplication', 'WebApplication', 'Book', 'Movie', 'Brand', 'Service', 'QAPage', 'Question', 'Answer', 'ContactPage', 'AboutPage', 'CheckoutPage', 'MedicalWebPage', 'PodcastEpisode', 'PodcastSeries', 'MusicRecording', 'Dataset', 'Place', 'PostalAddress', 'ContactPoint', 'OpeningHoursSpecification', 'GeoCoordinates', 'Corporation', 'NGO', 'EducationalOrganization', 'Store', 'Restaurant', 'Hotel', 'Physician', 'Dentist', 'TechArticle', 'Report', 'ScholarlyArticle', 'SocialMediaPosting', 'DiscussionForumPosting', 'Comment', 'Thing', 'CreativeWork', 'SpeakableSpecification', 'ProductGroup', 'ProductModel', 'Vehicle', 'RealEstateListing', 'Claim', 'ClaimReview', 'Quiz', 'Clip', 'Audience', 'Audiobook', 'MerchantReturnPolicy', 'ShippingService', 'VideoGame', 'Game', 'TouristAttraction', 'Painting', 'Photograph', 'MediaObject', 'AudioObject', 'Table', 'WPHeader', 'WPFooter', 'SiteNavigationElement' ];

	function h( tag, attrs, kids ) {
		var n = document.createElement( tag );
		var k;
		for ( k in ( attrs || {} ) ) {
			if ( ! Object.prototype.hasOwnProperty.call( attrs, k ) || attrs[ k ] === null || attrs[ k ] === undefined ) {
				continue;
			}
			if ( k === 'class' ) {
				n.className = attrs[ k ];
			} else if ( k === 'html' ) {
				n.innerHTML = attrs[ k ]; // only used with the constant ICONS above
			} else if ( k.slice( 0, 2 ) === 'on' ) {
				n.addEventListener( k.slice( 2 ), attrs[ k ] );
			} else {
				n.setAttribute( k, attrs[ k ] );
			}
		}
		( [].concat( kids === undefined ? [] : kids ) ).forEach( function ( c ) {
			if ( c === null || c === undefined || c === false ) {
				return;
			}
			n.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c );
		} );
		return n;
	}

	function icon( name, cls ) {
		return h( 'span', { 'class': 'sfe-ico ' + ( cls || '' ), html: ICONS[ name ] || ICONS.custom } );
	}

	function api( method, path, body ) {
		// with plain permalinks the root is "?rest_route=/sfe/v1/": a second "?" in the path would break it
		var url = CFG.root.indexOf( '?' ) > -1 ? CFG.root + path.replace( '?', '&' ) : CFG.root + path;
		return fetch( url, {
			method: method,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': CFG.nonce, 'Content-Type': 'application/json' },
			body: body ? JSON.stringify( body ) : undefined
		} ).then( function ( r ) {
			return r.json().then( function ( j ) {
				if ( ! r.ok ) {
					throw new Error( ( j && j.message ) || 'Request failed (' + r.status + ')' );
				}
				return j;
			}, function () {
				throw new Error( 'Invalid server response (' + r.status + ')' );
			} );
		} );
	}

	// saved Custom Schema Templates (declared up here: the first mount runs before the code further down)
	var CT = { list: null, error: '', promise: null };

	function uid() {
		return 's' + Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2, 6 );
	}

	function clone( o ) {
		return JSON.parse( JSON.stringify( o ) );
	}

	// Copy text to the clipboard and flash "Copied!" on the button.
	function copyText( text, btn ) {
		var done = function ( ok ) {
			var old = 'Copy';
			btn.textContent = ok ? 'Copied!' : 'Copy failed';
			btn.classList.toggle( 'is-ok', ok );
			setTimeout( function () {
				btn.textContent = old;
				btn.classList.remove( 'is-ok' );
			}, 1500 );
		};
		var fallback = function () {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
			document.body.appendChild( ta );
			ta.select();
			var ok = false;
			try {
				ok = document.execCommand( 'copy' );
			} catch ( e ) {}
			document.body.removeChild( ta );
			done( ok );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( function () {
				done( true );
			}, fallback );
		} else {
			fallback();
		}
	}

	// Colour JSON for the Code Validation pane. Built from text nodes only (no innerHTML), so the visible text stays identical to the raw JSON.
	function highlightJson( text ) {
		var src = String( text || '' );
		var pre = document.createDocumentFragment();
		if ( ! /^\s*[\[{]/.test( src ) ) {
			pre.appendChild( document.createTextNode( src ) );
			return pre;
		}
		var re = /("(?:\\.|[^"\\])*")(\s*:)?|\b(?:true|false)\b|\bnull\b|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?|[{}\[\],:]/g;
		var last = 0;
		var m;
		var add = function ( cls, str ) {
			var sp = document.createElement( 'span' );
			sp.className = cls;
			sp.textContent = str;
			pre.appendChild( sp );
		};
		while ( ( m = re.exec( src ) ) !== null ) {
			if ( m.index > last ) {
				pre.appendChild( document.createTextNode( src.slice( last, m.index ) ) );
			}
			if ( m[ 1 ] !== undefined ) {
				if ( m[ 2 ] ) {
					add( 'sfe-j-key', m[ 1 ] );
					add( 'sfe-j-pun', m[ 2 ] );
				} else {
					add( 'sfe-j-str', m[ 1 ] );
				}
			} else if ( m[ 0 ] === 'true' || m[ 0 ] === 'false' ) {
				add( 'sfe-j-bool', m[ 0 ] );
			} else if ( m[ 0 ] === 'null' ) {
				add( 'sfe-j-null', m[ 0 ] );
			} else if ( /^[-\d]/.test( m[ 0 ] ) ) {
				add( 'sfe-j-num', m[ 0 ] );
			} else {
				add( 'sfe-j-pun', m[ 0 ] );
			}
			last = re.lastIndex;
		}
		if ( last < src.length ) {
			pre.appendChild( document.createTextNode( src.slice( last ) ) );
		}
		return pre;
	}

	function stripScript( s ) {
		return String( s || '' ).replace( /<\/?script[^>]*>/gi, '' ).trim();
	}

	/* ---------------- mounting ---------------- */

	function mountAll() {
		var list = document.querySelectorAll( '.sfe-mount:not([data-sfe-ready])' );
		for ( var i = 0; i < list.length; i++ ) {
			var kind = list[ i ].getAttribute( 'data-kind' );
			kind = ( kind === 'term' || kind === 'user' || kind === 'archive' || kind === 'global' || kind === 'ctemplates' ) ? kind : 'post';
			// archive mounts are identified by a string key (author, date, search, pt_product); the others by a numeric ID
			var id = kind === 'global' || kind === 'ctemplates' ? 'all' : kind === 'archive' ? String( list[ i ].getAttribute( 'data-key' ) || '' ).replace( /[^A-Za-z0-9_-]/g, '' ) : parseInt( list[ i ].getAttribute( 'data-post-id' ), 10 );
			if ( id ) {
				list[ i ].setAttribute( 'data-sfe-ready', '1' );
				mount( list[ i ], id, kind );
			}
		}
	}

	var scheduled = false;
	function schedule() {
		if ( scheduled ) {
			return;
		}
		scheduled = true;
		( window.requestAnimationFrame || setTimeout )( function () {
			scheduled = false;
			mountAll();
		} );
	}

	new MutationObserver( schedule ).observe( document.documentElement, { childList: true, subtree: true } );
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', mountAll );
	} else {
		mountAll();
	}

	/* ---------------- Custom Schema Templates (saved Custom JSON-LD, shared by the Generator and the settings tab) ---------------- */

	function ctLoad( force ) {
		if ( CT.promise && ! force ) {
			return CT.promise;
		}
		CT.promise = api( 'GET', 'ctemplates' ).then( function ( p ) {
			CT.list = p.templates || [];
			CT.error = '';
			return CT.list;
		} ).catch( function ( e ) {
			CT.list = null;
			CT.error = e.message;
			CT.promise = null;
			throw e;
		} );
		return CT.promise;
	}

	// every create / update / delete answers with the full list
	function ctApply( p ) {
		CT.list = ( p && p.templates ) || [];
		CT.error = '';
		CT.promise = Promise.resolve( CT.list );
		return CT.list;
	}

	function ctDate( ts ) {
		if ( ! ts ) {
			return '';
		}
		try {
			return new Date( ts * 1000 ).toLocaleDateString( undefined, { year: 'numeric', month: 'short', day: 'numeric' } );
		} catch ( e ) {
			return '';
		}
	}

	// "Custom JSON-LD" text -> error message, or '' when it is usable
	function ctJsonError( raw ) {
		raw = stripScript( raw );
		if ( ! raw ) {
			return 'Enter the Custom JSON-LD first.';
		}
		try {
			JSON.parse( raw );
		} catch ( e ) {
			return 'Invalid JSON: ' + e.message;
		}
		return '';
	}

	// Small editor used by the Edit button of the settings tab: name + JSON of one saved template.
	function openTemplateEditor( t, onSaved ) {
		var name = h( 'input', { type: 'text', id: 'sfe-ct-name', value: t.name, maxlength: '80' } );
		var status = h( 'div', { 'class': 'sfe-json-status' } );
		var ta = h( 'textarea', { 'class': 'sfe-code', rows: '16', spellcheck: 'false', oninput: check }, t.json );
		var err = h( 'span', { 'class': 'sfe-foot-err' } );
		var save = h( 'button', { type: 'button', 'class': 'sfe-btn sfe-btn-primary', onclick: submit }, 'Save Template' );
		var overlay = h( 'div', { 'class': 'sfe-overlay', role: 'dialog', 'aria-modal': 'true' } );
		var dialog = h( 'div', { 'class': 'sfe-modal' }, [
			h( 'div', { 'class': 'sfe-modal-head' }, [
				h( 'span', { 'class': 'sfe-modal-title' }, 'Edit Custom Schema Template' ),
				h( 'button', { type: 'button', 'class': 'sfe-iconbtn sfe-close', 'aria-label': 'Close', onclick: close, html: ICONS.close } )
			] ),
			h( 'div', { 'class': 'sfe-body' }, [
				h( 'label', { 'class': 'sfe-ct-label', 'for': 'sfe-ct-name' }, 'Template name' ),
				name,
				h( 'label', { 'class': 'sfe-ct-label' }, 'Custom JSON-LD' ),
				ta,
				status
			] ),
			h( 'div', { 'class': 'sfe-modal-foot' }, [ err, save ] )
		] );
		overlay.appendChild( dialog );

		function close() {
			document.removeEventListener( 'keydown', onKey );
			if ( overlay.parentNode ) {
				overlay.parentNode.removeChild( overlay );
			}
		}
		function onKey( e ) {
			if ( e.key === 'Escape' ) {
				close();
			}
		}
		function check() {
			var raw = stripScript( ta.value );
			status.className = 'sfe-json-status';
			if ( ! raw ) {
				status.textContent = '';
				return;
			}
			try {
				JSON.parse( raw );
				status.textContent = '✓ Valid JSON';
				status.className += ' is-ok';
			} catch ( e ) {
				status.textContent = '✗ ' + e.message;
				status.className += ' is-bad';
			}
		}
		function submit() {
			var n = name.value.trim();
			var bad = ! n ? 'Enter a name for this template.' : ctJsonError( ta.value );
			if ( bad ) {
				err.textContent = bad;
				return;
			}
			err.textContent = '';
			save.disabled = true;
			save.textContent = 'Saving…';
			api( 'POST', 'ctemplates/' + encodeURIComponent( t.id ), { name: n, json: stripScript( ta.value ) } ).then( function ( p ) {
				ctApply( p );
				close();
				onSaved();
			} ).catch( function ( e ) {
				save.disabled = false;
				save.textContent = 'Save Template';
				err.textContent = e.message;
			} );
		}

		check();
		document.addEventListener( 'keydown', onKey );
		overlay.addEventListener( 'mousedown', function ( e ) {
			if ( e.target === overlay ) {
				close();
			}
		} );
		document.body.appendChild( overlay );
		name.focus();
	}

	// Settings tab "Custom Schema Templates": a table like the Global Schema one, with a filter bar.
	function mountTemplates( root ) {
		var f = { q: '', type: '' };
		var failed = '';

		function draw() {
			var box = h( 'div', { 'class': 'sfe-box sfe-global sfe-ctpl' } );
			if ( failed ) {
				box.appendChild( h( 'div', { 'class': 'sfe-notice sfe-notice-err' }, failed ) );
			}
			if ( ! CT.list && ! failed ) {
				box.appendChild( h( 'div', { 'class': 'sfe-muted' }, 'Loading…' ) );
			}
			if ( CT.list ) {
				var list = CT.list;
				var tbody = h( 'tbody' );
				var count = h( 'span', { 'class': 'sfe-gcount' } );
				var clear = h( 'button', { type: 'button', 'class': 'sfe-glink', onclick: function () {
					f.q = '';
					f.type = '';
					draw();
				} }, 'Clear filters' );

				var matches = function ( t ) {
					if ( f.type && t.type !== f.type ) {
						return false;
					}
					var q = f.q.trim().toLowerCase();
					if ( q ) {
						var hay = ( t.name + ' ' + t.type ).toLowerCase();
						return q.split( /\s+/ ).every( function ( w ) {
							return hay.indexOf( w ) > -1;
						} );
					}
					return true;
				};

				var rowFor = function ( t ) {
					return h( 'tr', {}, [
						h( 'td', { 'class': 'sfe-gname', 'data-label': 'Template' }, h( 'span', { 'class': 'sfe-gname-in' }, [ icon( 'custom' ), h( 'span', {}, t.name ) ] ) ),
						h( 'td', { 'data-label': 'Schema Type' }, t.type ? h( 'span', { 'class': 'sfe-chip' }, t.type ) : h( 'span', { 'class': 'sfe-muted' }, '—' ) ),
						h( 'td', { 'data-label': 'Created' }, ctDate( t.created ) ),
						h( 'td', { 'class': 'sfe-gact' }, [
							h( 'button', { type: 'button', 'class': 'sfe-iconbtn', title: 'Edit', 'aria-label': 'Edit', onclick: function () {
								openTemplateEditor( t, draw );
							}, html: ICONS.edit } ),
							h( 'button', { type: 'button', 'class': 'sfe-iconbtn sfe-del', title: 'Delete', 'aria-label': 'Delete', onclick: function () {
								if ( ! window.confirm( 'Delete this template? Schemas already created from it are not changed.' ) ) {
									return;
								}
								api( 'DELETE', 'ctemplates/' + encodeURIComponent( t.id ) ).then( function ( p ) {
									ctApply( p );
									draw();
								} ).catch( function ( e ) {
									window.alert( e.message );
								} );
							}, html: ICONS.trash } )
						] )
					] );
				};

				// only the table body is rebuilt while typing, so the search box keeps focus
				var fill = function () {
					tbody.textContent = '';
					var shown = list.filter( matches );
					if ( ! list.length ) {
						tbody.appendChild( h( 'tr', {}, h( 'td', { colspan: '4', 'class': 'sfe-gempty' }, 'No custom schema template yet. In the Schema Generator, open the Custom Schema tab, paste your JSON-LD and click "Save as Template".' ) ) );
					} else if ( ! shown.length ) {
						tbody.appendChild( h( 'tr', {}, h( 'td', { colspan: '4', 'class': 'sfe-gempty' }, 'No template matches these filters.' ) ) );
					}
					shown.forEach( function ( t ) {
						tbody.appendChild( rowFor( t ) );
					} );
					count.textContent = list.length ? 'Showing ' + shown.length + ' of ' + list.length : '';
					clear.hidden = ! ( f.q || f.type );
				};

				if ( list.length ) {
					var types = [ [ '', 'All schema types' ] ];
					var seen = {};
					list.forEach( function ( t ) {
						if ( t.type && ! seen[ t.type ] ) {
							seen[ t.type ] = 1;
							types.push( [ t.type, t.type ] );
						}
					} );
					if ( f.type && ! seen[ f.type ] ) {
						f.type = '';
					}
					var search = h( 'input', { type: 'search', 'class': 'sfe-gsearch', placeholder: 'Search templates…', 'aria-label': 'Search templates', value: f.q, oninput: function ( e ) {
						f.q = e.target.value;
						fill();
					} } );
					var typeSel = h( 'select', { 'class': 'sfe-gfilter', 'aria-label': 'Filter by schema type', onchange: function ( e ) {
						f.type = e.target.value;
						fill();
					} }, types.map( function ( o ) {
						var e = h( 'option', { value: o[ 0 ] }, o[ 1 ] );
						if ( o[ 0 ] === f.type ) {
							e.selected = true;
						}
						return e;
					} ) );
					box.appendChild( h( 'div', { 'class': 'sfe-gfbar' }, [ h( 'span', { 'class': 'sfe-gflabel' }, 'Filter:' ), search, typeSel, clear, count ] ) );
				}
				fill();
				box.appendChild( h( 'table', { 'class': 'sfe-gtable' }, [
					h( 'thead', {}, h( 'tr', {}, [ h( 'th', {}, 'Template' ), h( 'th', {}, 'Schema Type' ), h( 'th', {}, 'Created' ), h( 'th', { 'class': 'sfe-gact' }, 'Actions' ) ] ) ),
					tbody
				] ) );
			}
			root.textContent = '';
			root.appendChild( box );
		}

		draw();
		ctLoad( true ).then( draw ).catch( function ( e ) {
			failed = e.message;
			draw();
		} );
	}

	/* ---------------- "Schema in Use" list ---------------- */

	function mount( root, postId, kind ) {
		if ( kind === 'ctemplates' ) {
			mountTemplates( root );
			return;
		}
		var st = { kind: kind, postId: postId, schemas: [], templates: {}, meta: null, permalink: '', loaded: false, error: '', globals: [], globalsOff: [], canGlobal: false };
		var path = kind === 'global' ? 'global' : kind + '/' + postId;

		function label( entry ) {
			if ( entry.type === 'custom' ) {
				return entry.name || 'Custom Schema';
			}
			return ( st.templates[ entry.type ] && st.templates[ entry.type ].label ) || entry.name || entry.type;
		}

		function applyPayload( p ) {
			st.schemas = p.schemas || [];
			st.templates = p.templates || {};
			st.permalink = p.permalink || '';
			st.meta = p.meta || st.meta;
			st.globals = p.globals || [];
			st.globalsOff = p.globals_off || [];
			st.canGlobal = !! p.can_global;
			st.loaded = true;
			st.error = '';
		}

		function persist( schemas ) {
			return api( 'POST', path, { schemas: schemas } ).then( function ( p ) {
				applyPayload( p );
				render();
				return p;
			} );
		}

		/* ----- Global Schema: table of schemas with their display conditions ----- */
		function describeRow( c ) {
			var meta = st.meta || { post_types: {}, taxonomies: {}, archives: [] };
			var arrow = ' → ';
			if ( c.action === 'insert' ) {
				var where = {
					publisher: 'In Publisher (Organization Or Person Schema)',
					website: 'In WebSite Schema',
					webpage: 'In WebPage Schema',
					author: 'In Author (On Single Posts)',
					custom: 'Custom' + ( c.schema_type ? ': ' + c.schema_type : '' )
				};
				return 'Insert: ' + ( where[ c.where ] || c.where );
			}
			if ( c.action === 'custom' ) {
				return 'Custom: ' + ( FIELD_LABELS[ c.field ] || c.field ) + ' ' + ( OP_LABELS[ c.op ] || c.op ) + ' ' + ( c.value || '' );
			}
			var a = c.action === 'exclude' ? 'Exclude: ' : 'Include: ';
			if ( c.target === 'archive' ) {
				var lbl = 'All Archives';
				( meta.archives || [] ).forEach( function ( x ) {
					if ( x[ 0 ] === c.sub ) {
						lbl = x[ 1 ];
					}
				} );
				return a + 'Archives' + arrow + lbl + ( c.value_label ? arrow + c.value_label : '' );
			}
			if ( c.target === 'singular' ) {
				var t = 'Singular' + arrow + ( c.sub && c.sub !== 'all' ? ( meta.post_types[ c.sub ] || c.sub ) : 'All Post Types' );
				if ( c.tax && c.tax !== 'all' ) {
					t += arrow + ( meta.taxonomies[ c.tax ] || c.tax ) + arrow + ( c.value_label || 'All' );
				}
				return a + t;
			}
			return a + 'Entire Site';
		}

		function renderGlobal() {
			var box = h( 'div', { 'class': 'sfe-box sfe-global' } );
			if ( st.error ) {
				box.appendChild( h( 'div', { 'class': 'sfe-notice sfe-notice-err' }, st.error ) );
			}
			if ( ! st.loaded && ! st.error ) {
				box.appendChild( h( 'div', { 'class': 'sfe-muted' }, 'Loading…' ) );
			}
			if ( st.loaded ) {
				var f = st.filter = st.filter || { q: '', type: '', where: '' };
				var tbody = h( 'tbody' );
				var count = h( 'span', { 'class': 'sfe-gcount' } );
				var clear = h( 'button', { type: 'button', 'class': 'sfe-glink', onclick: function () {
					f.q = '';
					f.type = '';
					f.where = '';
					render();
				} }, 'Clear filters' );

				function opts( list, value ) {
					return list.map( function ( o ) {
						var e = h( 'option', { value: o[ 0 ] }, o[ 1 ] );
						if ( o[ 0 ] === value ) {
							e.selected = true;
						}
						return e;
					} );
				}
				function typeName( t ) {
					return t === 'custom' ? 'Custom Schema' : ( ( st.templates[ t ] || {} ).label || t );
				}
				// which kind of rule a row is, for the "Display Conditions" filter
				function rowKind( c ) {
					if ( c.action === 'insert' ) {
						return 'insert';
					}
					if ( c.action === 'custom' ) {
						return 'custom';
					}
					return c.target || 'entire';
				}
				function matches( entry ) {
					var rows = entry.conditions || [];
					if ( f.type && entry.type !== f.type ) {
						return false;
					}
					if ( f.where === 'none' && rows.length ) {
						return false;
					}
					if ( f.where && f.where !== 'none' && ! rows.some( function ( c ) {
						return rowKind( c ) === f.where;
					} ) ) {
						return false;
					}
					var q = f.q.trim().toLowerCase();
					if ( q ) {
						var hay = [ label( entry ), typeName( entry.type ) ].concat( rows.map( describeRow ) ).join( ' ' ).toLowerCase();
						return q.split( /\s+/ ).every( function ( w ) {
							return hay.indexOf( w ) > -1;
						} );
					}
					return true;
				}

				function rowFor( entry ) {
					var rows = entry.conditions || [];
					var chips = rows.length ? rows.map( function ( c ) {
						return h( 'span', { 'class': 'sfe-chip sfe-chip-' + ( c.action || 'include' ) }, describeRow( c ) );
					} ) : [ h( 'span', { 'class': 'sfe-chip sfe-chip-none' }, 'No display condition (not shown anywhere)' ) ];
					return h( 'tr', {}, [
						h( 'td', { 'class': 'sfe-gname', 'data-label': 'Schema' }, h( 'span', { 'class': 'sfe-gname-in' }, [ icon( entry.type ), h( 'span', {}, label( entry ) ) ] ) ),
						h( 'td', { 'data-label': 'Display Conditions' }, h( 'div', { 'class': 'sfe-chips' }, chips ) ),
						h( 'td', { 'class': 'sfe-gact' }, [
							h( 'button', { type: 'button', 'class': 'sfe-iconbtn', title: 'Edit', 'aria-label': 'Edit', onclick: function () {
								openModal( st, { entry: entry, save: save } );
							}, html: ICONS.edit } ),
							h( 'button', { type: 'button', 'class': 'sfe-iconbtn sfe-del', title: 'Delete', 'aria-label': 'Delete', onclick: function () {
								if ( ! window.confirm( 'Delete this global schema?' ) ) {
									return;
								}
								persist( st.schemas.filter( function ( x ) {
									return x.id !== entry.id;
								} ) ).catch( function ( e ) {
									window.alert( e.message );
								} );
							}, html: ICONS.trash } )
						] )
					] );
				}

				// only the table body is rebuilt while typing, so the search box keeps focus
				function fillRows() {
					tbody.textContent = '';
					var shown = st.schemas.filter( matches );
					if ( ! st.schemas.length ) {
						tbody.appendChild( h( 'tr', {}, h( 'td', { colspan: '3', 'class': 'sfe-gempty' }, 'No global schema yet. Click "Add New Global Schema" to create one.' ) ) );
					} else if ( ! shown.length ) {
						tbody.appendChild( h( 'tr', {}, h( 'td', { colspan: '3', 'class': 'sfe-gempty' }, 'No global schema matches these filters.' ) ) );
					}
					shown.forEach( function ( entry ) {
						tbody.appendChild( rowFor( entry ) );
					} );
					var active = !! ( f.q || f.type || f.where );
					count.textContent = st.schemas.length ? 'Showing ' + shown.length + ' of ' + st.schemas.length : '';
					clear.hidden = ! active;
				}

				var bar = [ h( 'button', { type: 'button', 'class': 'sfe-btn sfe-btn-primary', onclick: function () {
					openModal( st, { save: save } );
				} }, 'Add New Global Schema' ) ];

				var fbar = null;
				if ( st.schemas.length ) {
					var types = [ [ '', 'All schema types' ] ];
					var seen = {};
					st.schemas.forEach( function ( x ) {
						if ( ! seen[ x.type ] ) {
							seen[ x.type ] = 1;
							types.push( [ x.type, typeName( x.type ) ] );
						}
					} );
					if ( f.type && ! seen[ f.type ] ) {
						f.type = '';
					}
					var wheres = [ [ '', 'All display conditions' ], [ 'entire', 'Entire Site' ], [ 'archive', 'Archives' ], [ 'singular', 'Singular' ], [ 'custom', 'Custom (URL / title / slug)' ], [ 'insert', 'Insert' ], [ 'none', 'Not shown anywhere' ] ];
					var search = h( 'input', { type: 'search', 'class': 'sfe-gsearch', placeholder: 'Search global schema…', 'aria-label': 'Search global schema', value: f.q, oninput: function ( e ) {
						f.q = e.target.value;
						fillRows();
					} } );
					var typeSel = h( 'select', { 'class': 'sfe-gfilter', 'aria-label': 'Filter by schema type', onchange: function ( e ) {
						f.type = e.target.value;
						fillRows();
					} }, opts( types, f.type ) );
					var whereSel = h( 'select', { 'class': 'sfe-gfilter', 'aria-label': 'Filter by display condition', onchange: function ( e ) {
						f.where = e.target.value;
						fillRows();
					} }, opts( wheres, f.where ) );
					fbar = h( 'div', { 'class': 'sfe-gfbar' }, [ h( 'span', { 'class': 'sfe-gflabel' }, 'Filter:' ), search, typeSel, whereSel, clear, count ] );
				}
				box.appendChild( h( 'div', { 'class': 'sfe-gbar' }, bar ) );
				if ( fbar ) {
					box.appendChild( fbar );
				}
				fillRows();
				box.appendChild( h( 'table', { 'class': 'sfe-gtable' }, [
					h( 'thead', {}, h( 'tr', {}, [ h( 'th', {}, 'Schema' ), h( 'th', {}, 'Display Conditions' ), h( 'th', { 'class': 'sfe-gact' }, 'Actions' ) ] ) ),
					tbody
				] ) );
			}
			root.textContent = '';
			root.appendChild( box );
		}

		/* ----- "Global Templates in Use": global schemas that apply to this page ----- */
		function reloadPage() {
			return api( 'GET', path ).then( function ( p ) {
				applyPayload( p );
				render();
			} );
		}

		function setOff( ids ) {
			return api( 'POST', path + '/globals', { off: ids } ).then( function ( p ) {
				applyPayload( p );
				render();
			} ).catch( function ( e ) {
				window.alert( e.message );
			} );
		}

		function editGlobal( g ) {
			api( 'GET', 'global' ).then( function ( p ) {
				var gst = { kind: 'global', postId: 'all', schemas: p.schemas || [], templates: p.templates || {}, meta: p.meta || null, permalink: p.permalink || '', loaded: true, error: '' };
				var entry = null;
				gst.schemas.forEach( function ( x ) {
					if ( x.id === g.id ) {
						entry = x;
					}
				} );
				if ( ! entry ) {
					window.alert( 'This global schema no longer exists.' );
					reloadPage();
					return;
				}
				openModal( gst, { entry: entry, fromPage: true, save: function ( e ) {
					var list = gst.schemas.map( function ( x ) {
						return x.id === e.id ? e : x;
					} );
					return api( 'POST', 'global', { schemas: list } ).then( function () {
						return reloadPage();
					} );
				} } );
			} ).catch( function ( e ) {
				window.alert( e.message );
			} );
		}

		function globalsBlock( box ) {
			if ( ! st.globals || ! st.globals.length ) {
				return; // no global schema applies here: show nothing
			}
			box.appendChild( h( 'h4', { 'class': 'sfe-title2' }, 'Global Templates in Use' ) );
			st.globals.forEach( function ( g ) {
				var own = st.globalsOff.indexOf( g.id ) > -1;
				var off = g.disabled;
				var kids = [ icon( g.type ), h( 'span', { 'class': 'sfe-item-name' }, g.title + ( off ? ' (off)' : '' ) ) ];
				if ( st.canGlobal ) {
					kids.push( h( 'button', { type: 'button', 'class': 'sfe-iconbtn', title: 'Edit global template', 'aria-label': 'Edit global template', onclick: function () {
						editGlobal( g );
					}, html: ICONS.edit } ) );
				}
				if ( off && own ) {
					kids.push( h( 'button', { type: 'button', 'class': 'sfe-iconbtn', title: 'Use on this page again', 'aria-label': 'Use on this page again', onclick: function () {
						setOff( st.globalsOff.filter( function ( x ) {
							return x !== g.id;
						} ) );
					}, html: ICONS.plus } ) );
				} else if ( ! off ) {
					kids.push( h( 'button', { type: 'button', 'class': 'sfe-iconbtn sfe-del', title: 'Remove from this page', 'aria-label': 'Remove from this page', onclick: function () {
						if ( ! window.confirm( 'Remove this global template from this page only? It stays active everywhere else, and you can turn it back on here.' ) ) {
							return;
						}
						setOff( st.globalsOff.concat( [ g.id ] ) );
					}, html: ICONS.trash } ) );
				}
				box.appendChild( h( 'div', { 'class': 'sfe-item sfe-gitem' + ( off ? ' is-off' : '' ) }, kids ) );
			} );
		}

		function render() {
			if ( st.kind === 'global' ) {
				renderGlobal();
				return;
			}
			var box = h( 'div', { 'class': 'sfe-box' } );
			box.appendChild( h( 'h4', { 'class': 'sfe-title' }, 'Schema in Use' ) );

			if ( st.error ) {
				box.appendChild( h( 'div', { 'class': 'sfe-notice sfe-notice-err' }, st.error ) );
			}
			if ( ! st.loaded && ! st.error ) {
				box.appendChild( h( 'div', { 'class': 'sfe-muted' }, 'Loading…' ) );
			}

			if ( st.loaded ) {
				if ( ! st.schemas.length ) {
					box.appendChild( h( 'div', { 'class': 'sfe-muted' }, ( st.kind === 'post' ? 'No schema has been added to this page yet.' : 'No schema has been added to this archive yet.' ) ) );
				}
				st.schemas.forEach( function ( entry ) {
					box.appendChild( h( 'div', { 'class': 'sfe-item' }, [
						icon( entry.type ),
						h( 'span', { 'class': 'sfe-item-name' }, label( entry ) ),
						h( 'button', { type: 'button', 'class': 'sfe-iconbtn', title: 'Edit', 'aria-label': 'Edit', onclick: function () {
							openModal( st, { entry: entry, save: save } );
						}, html: ICONS.edit } ),
						h( 'button', { type: 'button', 'class': 'sfe-iconbtn sfe-del', title: 'Delete', 'aria-label': 'Delete', onclick: function () {
							if ( ! window.confirm( 'Delete this schema?' ) ) {
								return;
							}
							persist( st.schemas.filter( function ( s ) {
								return s.id !== entry.id;
							} ) ).catch( function ( e ) {
								window.alert( e.message );
							} );
						}, html: ICONS.trash } )
					] ) );
				} );

				globalsBlock( box );

				box.appendChild( h( 'button', { type: 'button', 'class': 'sfe-btn sfe-btn-primary', onclick: function () {
					openModal( st, { save: save } );
				} }, 'Schema Generator' ) );
			}

			root.textContent = '';
			root.appendChild( box );
		}

		// upsert one entry then persist everything
		function save( entry ) {
			var list = st.schemas.slice();
			var found = false;
			list = list.map( function ( s ) {
				if ( s.id === entry.id ) {
					found = true;
					return entry;
				}
				return s;
			} );
			if ( ! found ) {
				list.push( entry );
			}
			return persist( list );
		}

		render();
		api( 'GET', path ).then( function ( p ) {
			applyPayload( p );
			render();
		} ).catch( function ( e ) {
			st.error = e.message;
			render();
		} );
	}

	/* ---------------- Schema Generator popup ---------------- */

	function openModal( st, opts ) {
		var m = {
			view: 'templates', // templates | custom | form
			entry: null,
			formTab: 'edit',
			preview: '',
			previewErr: '',
			saving: false,
			err: '',
			editing: false,
			tplBusy: false,
			tplMsg: ''
		};

		var isGlobal = st.kind === 'global';
		var fromPage = !! opts.fromPage;
		function defaultConditions() {
			return isGlobal ? [ { action: 'include', target: 'entire' } ] : undefined;
		}

		if ( opts.entry ) {
			m.entry = clone( opts.entry );
			if ( isGlobal && ! m.entry.conditions ) {
				m.entry.conditions = [];
			}
			m.editing = true;
			m.view = m.entry.type === 'custom' ? 'custom' : 'form';
		}

		var overlay = h( 'div', { 'class': 'sfe-overlay', role: 'dialog', 'aria-modal': 'true' } );
		var dialog = h( 'div', { 'class': 'sfe-modal' } );
		overlay.appendChild( dialog );

		function close() {
			document.removeEventListener( 'keydown', onKey );
			if ( overlay.parentNode ) {
				overlay.parentNode.removeChild( overlay );
			}
		}
		function onKey( e ) {
			if ( e.key === 'Escape' ) {
				close();
			}
		}
		document.addEventListener( 'keydown', onKey );
		overlay.addEventListener( 'mousedown', function ( e ) {
			if ( e.target === overlay ) {
				close();
			}
		} );

		function header( title, back ) {
			return h( 'div', { 'class': 'sfe-modal-head' }, [
				back ? h( 'button', { type: 'button', 'class': 'sfe-back', onclick: back }, '← Back' ) : null,
				h( 'span', { 'class': 'sfe-modal-title' }, title ),
				h( 'button', { type: 'button', 'class': 'sfe-iconbtn sfe-close', 'aria-label': 'Close', onclick: close, html: ICONS.close } )
			] );
		}

		function tabs( items ) {
			return h( 'div', { 'class': 'sfe-tabs' }, items.map( function ( t ) {
				return h( 'button', { type: 'button', 'class': 'sfe-tab' + ( t.active ? ' is-active' : '' ), onclick: t.onclick }, [ t.icon ? icon( t.icon ) : null, t.label ] );
			} ) );
		}

		function blankRow( f ) {
			var r = {};
			f.fields.forEach( function ( sf ) {
				if ( sf.type === 'heading' ) {
					return; // a title inside a row, holds no data
				}
				r[ sf.key ] = sf.type === 'radio' && sf.default ? sf.default : '';
			} );
			return r;
		}

		function startTemplate( type ) {
			var data = {};
			( st.templates[ type ].fields || [] ).forEach( function ( f ) {
				if ( f.type === 'repeater' ) {
					data[ f.key ] = [ blankRow( f ) ]; // start with one empty row so the form is not empty
					while ( f.min_rows && data[ f.key ].length < f.min_rows ) {
						data[ f.key ].push( blankRow( f ) );
					}
				} else {
					if ( f.type === 'heading' ) {
						return; // a title inside the form, holds no data
					}
					data[ f.key ] = f.type === 'radio' || f.type === 'select' ? ( f.default || '' ) : '';
				}
			} );
			m.entry = { id: uid(), type: type, name: st.templates[ type ].label, data: data, conditions: defaultConditions() };
			m.view = 'form';
			m.formTab = 'edit';
			m.err = '';
			render();
		}

		/* ----- view: Schema Templates ----- */
		function viewTemplates() {
			var grid = h( 'div', { 'class': 'sfe-grid' } );
			// types already in use on this page / archive are highlighted: the ones added here and the ones
			// coming from a Global Schema that is switched on for this page (not on the Global Schema screen)
			var used = {};
			if ( ! isGlobal ) {
				st.schemas.forEach( function ( x ) {
					used[ x.type ] = true;
				} );
				( st.globals || [] ).forEach( function ( g ) {
					if ( ! g.disabled ) {
						used[ g.type ] = true;
					}
				} );
			}
			Object.keys( st.templates ).forEach( function ( type ) {
				var open = function () {
					startTemplate( type );
				};
				grid.appendChild( h( 'div', { 'class': 'sfe-card' + ( used[ type ] ? ' is-used' : '' ), role: 'button', tabindex: '0', onclick: open, onkeydown: function ( e ) {
					if ( e.key === 'Enter' || e.key === ' ' ) {
						e.preventDefault();
						open();
					}
				} }, [
					h( 'span', { 'class': 'sfe-radio' } ),
					icon( type, 'sfe-card-ico' ),
					h( 'span', { 'class': 'sfe-card-name' }, st.templates[ type ].label ),
					h( 'span', { 'class': 'sfe-use' }, [ icon( 'plus' ), 'Use' ] )
				] ) );
			} );
			return [
				tabs( [
					{ label: 'Schema Templates', icon: 'article', active: true, onclick: function () {} },
					{ label: 'Custom Schema', icon: 'custom', active: false, onclick: function () {
						m.entry = { id: uid(), type: 'custom', name: 'Custom Schema', data: { json: '' }, conditions: defaultConditions() };
						m.view = 'custom';
						m.formTab = 'edit';
						m.err = '';
						render();
					} }
				] ),
				h( 'div', { 'class': 'sfe-body' }, [
					h( 'h4', { 'class': 'sfe-sub' }, 'Available Schema Types' ),
					grid
				].concat( customTemplatesSection() ) )
			];
		}

		/* ----- Custom Schema Templates: the saved Custom JSON-LD, below the built-in types ----- */
		function startFromSaved( t ) {
			m.entry = { id: uid(), type: 'custom', name: 'Custom Schema', data: { json: t.json }, conditions: defaultConditions() };
			m.view = 'custom';
			m.formTab = 'edit';
			m.err = '';
			m.tplMsg = '';
			render();
		}

		function customTemplatesSection() {
			if ( ! CT.list ) {
				return []; // still loading, or this user may not use templates: show nothing
			}
			var out = [ h( 'h4', { 'class': 'sfe-sub sfe-sub-ct' }, 'Custom Schema Templates' ) ];
			if ( ! CT.list.length ) {
				out.push( h( 'p', { 'class': 'sfe-help sfe-ct-empty' }, 'No custom template yet. Open the Custom Schema tab, paste your JSON-LD and click "Save as Template".' ) );
				return out;
			}
			var g = h( 'div', { 'class': 'sfe-grid' } );
			// like the built-in cards: a template whose JSON is already on this page / archive as a Custom Schema is highlighted
			// (whitespace and key layout do not matter; nothing is highlighted on the Global Schema screen)
			var norm = function ( j ) {
				j = stripScript( j || '' );
				try {
					return JSON.stringify( JSON.parse( j ) );
				} catch ( e ) {
					return j;
				}
			};
			var usedJson = {};
			if ( ! isGlobal ) {
				st.schemas.forEach( function ( x ) {
					if ( x.type === 'custom' && x.data && x.data.json ) {
						usedJson[ norm( x.data.json ) ] = true;
					}
				} );
			}
			CT.list.forEach( function ( t ) {
				var open = function () {
					startFromSaved( t );
				};
				g.appendChild( h( 'div', { 'class': 'sfe-card sfe-card-ct' + ( usedJson[ norm( t.json ) ] ? ' is-used' : '' ), role: 'button', tabindex: '0', title: t.type || '', onclick: open, onkeydown: function ( e ) {
					if ( e.key === 'Enter' || e.key === ' ' ) {
						e.preventDefault();
						open();
					}
				} }, [
					h( 'span', { 'class': 'sfe-radio' } ),
					icon( 'custom', 'sfe-card-ico' ),
					h( 'span', { 'class': 'sfe-card-name' }, t.name ),
					h( 'span', { 'class': 'sfe-use' }, [ icon( 'plus' ), 'Use' ] )
				] ) );
			} );
			out.push( g );
			return out;
		}

		/* ----- view: template form ----- */
		// A list of rows (FAQ questions, HowTo steps): add, remove and move rows up or down.
		function repeaterControl( f ) {
			var d = m.entry.data;
			if ( ! Array.isArray( d[ f.key ] ) ) {
				d[ f.key ] = [];
			}
			var rows = d[ f.key ];
			// a repeater that asks for a first set of rows (Speakable: two selectors) shows them when it is still empty
			while ( f.min_rows && rows.length < f.min_rows && ! rows.seeded ) {
				rows.push( blankRow( f ) );
			}
			rows.seeded = true;
			var wrap = h( 'div', { 'class': 'sfe-rep' } );
			function rowBtn( label, text, disabled, fn ) {
				return h( 'button', { type: 'button', 'class': 'sfe-rep-btn', 'aria-label': label, title: label, disabled: disabled ? 'disabled' : null, onclick: fn }, text );
			}
			function draw() {
				wrap.textContent = '';
				rows.forEach( function ( row, i ) {
					var head = h( 'div', { 'class': 'sfe-rep-head' }, [
						h( 'span', { 'class': 'sfe-rep-title' }, f.item_label + ' ' + ( i + 1 ) ),
						h( 'span', { 'class': 'sfe-rep-actions' }, [
							rowBtn( 'Move up', '↑', i === 0, function () {
								rows.splice( i - 1, 0, rows.splice( i, 1 )[ 0 ] );
								draw();
							} ),
							rowBtn( 'Move down', '↓', i === rows.length - 1, function () {
								rows.splice( i + 1, 0, rows.splice( i, 1 )[ 0 ] );
								draw();
							} ),
							rowBtn( 'Remove', '✕', false, function () {
								rows.splice( i, 1 );
								draw();
							} )
						] )
					] );
					var subField = function ( sf ) {
						var onV = function ( e ) {
							row[ sf.key ] = e.target.value;
						};
						// a field that can not be typed in while another field of the row has a value (Opening Hours: Open 24 hours = Yes)
						var off = !! sf.disable_if && Object.keys( sf.disable_if ).every( function ( dk ) {
							return ( row[ dk ] || '' ) === sf.disable_if[ dk ];
						} );
						// a field that others of the row depend on shows the rows again when it changes
						var controls = f.fields.some( function ( x ) {
							return x.disable_if && x.disable_if[ sf.key ] !== undefined;
						} );
						var ctl;
						if ( sf.type === 'select' ) {
							ctl = h( 'select', { onchange: function ( e ) {
								row[ sf.key ] = e.target.value;
								if ( controls ) {
									draw();
								}
							} } );
							Object.keys( sf.options ).forEach( function ( ov ) {
								var op = h( 'option', { value: ov }, sf.options[ ov ] );
								if ( ( row[ sf.key ] || '' ) === ov ) {
									op.selected = true;
								}
								ctl.appendChild( op );
							} );
						} else if ( sf.type === 'radio' ) {
							// a choice inside a row (Book edition format); the default shows as chosen on rows saved without it
							var rcur = row[ sf.key ] || sf.default || '';
							row[ sf.key ] = rcur;
							ctl = h( 'div', { 'class': 'sfe-radios' }, Object.keys( sf.options ).map( function ( rv ) {
								var rinp = h( 'input', { type: 'radio', name: 'sfe-rr-' + f.key + '-' + i + '-' + sf.key, value: rv, onchange: function () {
									row[ sf.key ] = rv;
								} } );
								if ( rcur === rv ) {
									rinp.checked = true;
								}
								return h( 'label', { 'class': 'sfe-radio-row' }, [ rinp, sf.options[ rv ] ] );
							} ) );
						} else if ( sf.type === 'date' ) {
							ctl = h( 'input', { type: 'date', value: /^\d{4}-\d{2}-\d{2}/.test( row[ sf.key ] || '' ) ? row[ sf.key ].slice( 0, 10 ) : '', oninput: onV } );
						} else if ( sf.type === 'textarea' ) {
							ctl = h( 'textarea', { rows: '3', placeholder: sf.placeholder || '', oninput: onV }, row[ sf.key ] || '' );
						} else {
							ctl = h( 'input', { type: 'text', placeholder: off ? ( sf.disabled_placeholder || '' ) : ( ( sf.placeholders && sf.placeholders[ i ] ) || sf.placeholder || '' ), value: off ? '' : ( row[ sf.key ] || '' ), disabled: off ? 'disabled' : null, oninput: onV } );
						}
						return h( 'div', { 'class': 'sfe-rep-field' }, [
							sf.label ? h( 'label', {}, [ sf.label, sf.required ? h( 'span', { 'class': 'sfe-req' }, ' *' ) : null ] ) : null,
							ctl,
							sf.help ? h( 'p', { 'class': 'sfe-field-help' }, sf.help ) : null
						] );
					};
					// a title inside a row (Creator) holds the next fields of the row on a tree branch, like a title of the form
					var kids = [];
					var si = 0;
					while ( si < f.fields.length ) {
						var sf0 = f.fields[ si ];
						si++;
						if ( sf0.type !== 'heading' ) {
							kids.push( subField( sf0 ) );
							continue;
						}
						var inner = [];
						while ( si < f.fields.length && f.fields[ si ].type !== 'heading' && ( ! sf0.span || inner.length < sf0.span ) ) {
							inner.push( subField( f.fields[ si ] ) );
							si++;
						}
						kids.push( h( 'div', { 'class': 'sfe-rep-group' }, [ h( 'span', { 'class': 'sfe-field-title' }, sf0.label ), inner.length ? h( 'div', { 'class': 'sfe-adv-children sfe-form-tree' }, inner ) : null ] ) );
					}
					var body = h( 'div', { 'class': 'sfe-rep-body' }, kids );
					wrap.appendChild( h( 'div', { 'class': 'sfe-rep-row' }, [ head, body ] ) );
				} );
				wrap.appendChild( h( 'button', { type: 'button', 'class': 'sfe-btn sfe-rep-add', onclick: function () {
					rows.push( blankRow( f ) );
					draw();
				} }, '+ ' + f.add_label ) );
			}
			draw();
			return wrap;
		}

		function fieldControl( f ) {
			var d = m.entry.data;
			var id = 'sfe-f-' + f.key;
			var onVal = function ( e ) {
				d[ f.key ] = e.target.value;
			};
			if ( f.type === 'repeater' ) {
				return repeaterControl( f );
			}
			if ( f.type === 'textarea' ) {
				return h( 'textarea', { id: id, rows: '4', placeholder: f.placeholder || '', oninput: onVal }, d[ f.key ] || '' );
			}
			if ( f.type === 'select' ) {
				var sel = h( 'select', { id: id, onchange: function ( e ) {
					onVal( e );
					var dep = st.templates[ m.entry.type ].fields.some( function ( x ) {
						return x.show_if && x.show_if[ f.key ] !== undefined;
					} );
					if ( dep ) {
						var box = document.querySelector( '.sfe-overlay .sfe-body' );
						var top = box ? box.scrollTop : 0;
						render(); // the fields that depend on this choice appear or disappear
						box = document.querySelector( '.sfe-overlay .sfe-body' );
						if ( box ) {
							box.scrollTop = top;
						}
					}
				} } );
				var scur = d[ f.key ] || f.default || '';
				Object.keys( f.options ).forEach( function ( v ) {
					var o = h( 'option', { value: v }, f.options[ v ] );
					if ( f.depths && f.depths[ v ] ) {
						o.style.paddingLeft = ( f.depths[ v ] * 14 ) + 'px'; // a type under another type (Business Type) is indented
					}
					if ( scur === v ) {
						o.selected = true;
						d[ f.key ] = v;
					}
					sel.appendChild( o );
				} );
				return sel;
			}
			if ( f.type === 'radio' ) {
				var cur = d[ f.key ] || f.default || '';
				return h( 'div', { 'class': 'sfe-radios' }, Object.keys( f.options ).map( function ( v ) {
					var inp = h( 'input', { type: 'radio', name: 'sfe-r-' + f.key, value: v, onchange: function () {
						d[ f.key ] = v;
						var dep = st.templates[ m.entry.type ].fields.some( function ( x ) {
							return x.show_if && x.show_if[ f.key ] !== undefined;
						} );
						if ( dep ) {
							var box = document.querySelector( '.sfe-overlay .sfe-body' );
							var top = box ? box.scrollTop : 0;
							render(); // the fields that depend on this choice appear or disappear
							box = document.querySelector( '.sfe-overlay .sfe-body' );
							if ( box ) {
								box.scrollTop = top;
							}
						}
					} } );
					if ( cur === v ) {
						inp.checked = true;
						d[ f.key ] = v;
					}
					return h( 'label', { 'class': 'sfe-radio-row' }, [ inp, f.options[ v ] ] );
				} ) );
			}
			if ( f.type === 'checkboxes' ) {
				// several choices; "None" excludes the others. Saved as a comma separated list.
				var chosen = ( d[ f.key ] || '' ).split( ',' );
				var cbox = h( 'div', { 'class': 'sfe-radios' } );
				Object.keys( f.options ).forEach( function ( k ) {
					var cinp = h( 'input', { type: 'checkbox', value: k, onchange: function () {
						var all = cbox.querySelectorAll( 'input' );
						Array.prototype.forEach.call( all, function ( o ) {
							if ( cinp.checked && o !== cinp && ( k === 'none' || o.value === 'none' ) ) {
								o.checked = false;
							}
						} );
						d[ f.key ] = Array.prototype.filter.call( all, function ( o ) {
							return o.checked;
						} ).map( function ( o ) {
							return o.value;
						} ).join( ',' );
					} } );
					cinp.checked = chosen.indexOf( k ) !== -1;
					cbox.appendChild( h( 'label', { 'class': 'sfe-radio-row' }, [ cinp, f.options[ k ] ] ) );
				} );
				return cbox;
			}
			if ( f.type === 'date' && f.placeholder ) {
				// a date with a variable as its placeholder (%date%): a text box that also takes a date from a calendar
				var txt = h( 'input', { id: id, type: 'text', placeholder: f.placeholder, value: d[ f.key ] || '', oninput: onVal } );
				var cal = h( 'input', { type: 'date', 'class': 'sfe-datebox-cal', tabindex: '-1', 'aria-hidden': 'true', value: /^\d{4}-\d{2}-\d{2}/.test( d[ f.key ] || '' ) ? ( d[ f.key ] ).slice( 0, 10 ) : '' } );
				cal.addEventListener( 'change', function () {
					txt.value = cal.value;
					d[ f.key ] = cal.value;
				} );
				var calbtn = h( 'button', { type: 'button', 'class': 'sfe-iconbtn sfe-datebox-btn', 'aria-label': 'Choose a date', html: ICONS.calendar } );
				calbtn.addEventListener( 'click', function () {
					if ( cal.showPicker ) {
						try { cal.showPicker(); return; } catch ( err ) { /* fall through */ }
					}
					cal.focus();
					cal.click();
				} );
				return h( 'div', { 'class': 'sfe-datebox' }, [ txt, calbtn, cal ] );
			}
			if ( f.type === 'date' ) {
				var dd = /^\d{4}-\d{2}-\d{2}/.test( d[ f.key ] || '' ) ? ( d[ f.key ] ).slice( 0, 10 ) : '';
				return h( 'input', { id: id, type: 'date', value: dd, oninput: onVal } );
			}
			if ( f.type === 'datetime' ) {
				// a date and time picker; a value with variables (%date%) or one that is not a date shows as empty
				var dv = /^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?/.test( d[ f.key ] || '' ) ? ( d[ f.key ] ).slice( 0, 16 ) : '';
				return h( 'input', { id: id, type: 'datetime-local', value: dv, oninput: onVal } );
			}
			return h( 'input', { id: id, type: 'text', placeholder: f.placeholder || '', value: d[ f.key ] || '', oninput: onVal } );
		}

		/* ----- shared: Code Validation body, tab bar ----- */
		function codeBody() {
			var tools = [];
			if ( isGlobal ) {
				// a global schema has no single page, so the tools open without a URL: paste the copied code into their Code tab
				tools = [
					h( 'div', { 'class': 'sfe-links' }, [
						h( 'a', { 'class': 'sfe-btn', target: '_blank', rel: 'noopener', href: 'https://search.google.com/test/rich-results' }, 'Google Rich Results Test' ),
						h( 'a', { 'class': 'sfe-btn', target: '_blank', rel: 'noopener', href: 'https://validator.schema.org/' }, 'Schema.org Validator' )
					] ),
					h( 'p', { 'class': 'sfe-help' }, 'Copy the code above and paste it into the Code tab of either tool.' )
				];
			} else {
				tools = [
					h( 'div', { 'class': 'sfe-links' }, [
						h( 'a', { 'class': 'sfe-btn', target: '_blank', rel: 'noopener', href: 'https://search.google.com/test/rich-results?url=' + encodeURIComponent( st.permalink ) }, 'Google Rich Results Test' ),
						h( 'a', { 'class': 'sfe-btn', target: '_blank', rel: 'noopener', href: 'https://validator.schema.org/#url=' + encodeURIComponent( st.permalink ) }, 'Schema.org Validator' )
					] ),
					h( 'p', { 'class': 'sfe-help' }, 'The Rich Results Test checks the live URL of the page, so save the schema and publish/update the page first.' )
				];
			}
			return h( 'div', { 'class': 'sfe-body' }, [
				m.previewErr ? h( 'div', { 'class': 'sfe-notice sfe-notice-err' }, m.previewErr ) : null,
				isGlobal ? h( 'p', { 'class': 'sfe-help' }, 'Preview built from a sample page of your site. On the real pages the variables are filled from each page.' ) : null,
				h( 'div', { 'class': 'sfe-codewrap' }, [
					m.preview ? h( 'button', { type: 'button', 'class': 'sfe-copy', onclick: function ( e ) {
						copyText( m.preview, e.currentTarget );
					} }, 'Copy' ) : null,
					h( 'pre', { 'class': 'sfe-pre' }, m.preview ? highlightJson( m.preview ) : 'Loading…' )
				] )
			].concat( tools ) );
		}

		// shown when a Global Template is opened from a page's edit screen
		function addNote( b ) {
			if ( fromPage && b && b.insertBefore ) {
				b.insertBefore( h( 'div', { 'class': 'sfe-notice sfe-notice-info' }, 'This is a Global Template. Changes you save here apply everywhere it is displayed, not only on this page.' ), b.firstChild );
			}
			return b;
		}

		function formTabs() {
			var items = [
				{ label: 'Edit', active: m.formTab === 'edit', onclick: function () {
					m.formTab = 'edit';
					render();
				} },
				{ label: 'Code Validation', active: m.formTab === 'code', onclick: function () {
					m.formTab = 'code';
					m.preview = '';
					m.previewErr = '';
					render();
					api( 'POST', 'preview', { kind: st.kind, id: st.postId, schema: m.entry } ).then( function ( r ) {
						m.preview = r.json || '// Nothing to output: with the sample page used for this preview the schema is empty.';
					} ).catch( function ( e ) {
						m.previewErr = e.message;
						m.preview = '';
					} ).then( function () {
						if ( m.formTab === 'code' ) {
							render();
						}
					} );
				} }
			];
			if ( isGlobal ) {
				items.push( { label: 'Display Conditions', active: m.formTab === 'cond', onclick: function () {
					m.formTab = 'cond';
					render();
				} } );
			}
			return tabs( items );
		}

		/* ----- Display Conditions (Global Schema only) ----- */
		function opt( list, value ) {
			return list.map( function ( o ) {
				var e = h( 'option', { value: o[ 0 ] }, o[ 1 ] );
				if ( o[ 0 ] === value ) {
					e.selected = true;
				}
				return e;
			} );
		}

		function csel( list, value, onchange ) {
			return h( 'select', { 'class': 'sfe-csel', onchange: function ( e ) {
				onchange( e.target.value );
				render();
			} }, opt( list, value ) );
		}

		function resetRow( c, fields ) {
			Object.keys( c ).forEach( function ( k ) {
				delete c[ k ];
			} );
			Object.keys( fields ).forEach( function ( k ) {
				c[ k ] = fields[ k ];
			} );
		}

		// "Search & select" box: authors or terms, 10 matches at a time, empty = All
		function lookupField( c, type, tax ) {
			var inp = h( 'input', { type: 'text', 'class': 'sfe-look-in', placeholder: 'All', autocomplete: 'off', value: c.value_label || '' } );
			var list = h( 'ul', { 'class': 'sfe-look-list', role: 'listbox' } );
			list.hidden = true;
			var timer = null;
			var seq = 0;

			function fetchList( q ) {
				var my = ++seq;
				var url = 'lookup?type=' + type + ( tax ? '&tax=' + encodeURIComponent( tax ) : '' ) + '&q=' + encodeURIComponent( q );
				api( 'GET', url ).then( function ( rows ) {
					if ( my !== seq ) {
						return;
					}
					list.textContent = '';
					if ( ! rows.length ) {
						list.appendChild( h( 'li', { 'class': 'sfe-look-empty' }, 'No results' ) );
					}
					rows.forEach( function ( it ) {
						list.appendChild( h( 'li', { role: 'option', onmousedown: function ( e ) {
							e.preventDefault();
							c.value = it.id;
							c.value_label = it.label;
							inp.value = it.label;
							list.hidden = true;
						} }, it.label ) );
					} );
					list.hidden = false;
				} ).catch( function () {
					list.hidden = true;
				} );
			}

			inp.addEventListener( 'focus', function () {
				fetchList( '' );
			} );
			inp.addEventListener( 'input', function () {
				if ( ! inp.value ) {
					c.value = 0;
					c.value_label = '';
				}
				clearTimeout( timer );
				timer = setTimeout( function () {
					fetchList( inp.value );
				}, 250 );
			} );
			inp.addEventListener( 'blur', function () {
				setTimeout( function () {
					list.hidden = true;
					inp.value = c.value ? ( c.value_label || '' ) : ''; // typed text that was never selected is dropped
				}, 150 );
			} );
			return h( 'div', { 'class': 'sfe-look' }, [ inp, list ] );
		}

		// Schema type box with suggestions (Art -> Article, prod -> Product); any other schema.org type can still be typed
		function typeField( c ) {
			var inp = h( 'input', { type: 'text', 'class': 'sfe-ctext', placeholder: 'Enter Schema Type (e.g. Article, Product, Event, Recipe, FAQPage)', autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', value: c.schema_type || '' } );
			var list = h( 'ul', { 'class': 'sfe-look-list', role: 'listbox' } );
			list.hidden = true;
			var items = [];
			var active = -1;

			function mark() {
				for ( var i = 0; i < list.children.length; i++ ) {
					list.children[ i ].classList.toggle( 'is-active', i === active );
				}
				if ( active > -1 && list.children[ active ] && list.children[ active ].scrollIntoView ) {
					list.children[ active ].scrollIntoView( { block: 'nearest' } );
				}
			}
			function pick( t ) {
				c.schema_type = t;
				inp.value = t;
				list.hidden = true;
			}
			function show() {
				var q = inp.value.toLowerCase();
				var starts = [];
				var inside = [];
				SCHEMA_TYPES.forEach( function ( t ) {
					var l = t.toLowerCase();
					if ( ! q || l.indexOf( q ) === 0 ) {
						starts.push( t );
					} else if ( l.indexOf( q ) > -1 ) {
						inside.push( t );
					}
				} );
				items = starts.concat( inside ).slice( 0, 12 );
				active = -1;
				list.textContent = '';
				if ( ! items.length ) {
					list.hidden = true;
					return;
				}
				items.forEach( function ( t ) {
					list.appendChild( h( 'li', { role: 'option', onmousedown: function ( e ) {
						e.preventDefault(); // keep focus in the box so the tap is not lost on touch screens
						pick( t );
					} }, t ) );
				} );
				list.hidden = false;
			}

			inp.addEventListener( 'focus', show );
			inp.addEventListener( 'input', function () {
				var clean = inp.value.replace( /[^A-Za-z0-9_]/g, '' );
				if ( clean !== inp.value ) {
					inp.value = clean;
				}
				c.schema_type = clean;
				show();
			} );
			inp.addEventListener( 'blur', function () {
				// "article" -> "Article": use the canonical spelling when the typed text matches a known type
				var low = inp.value.toLowerCase();
				SCHEMA_TYPES.forEach( function ( t ) {
					if ( t.toLowerCase() === low ) {
						inp.value = t;
						c.schema_type = t;
					}
				} );
				setTimeout( function () {
					list.hidden = true;
				}, 150 );
			} );
			inp.addEventListener( 'keydown', function ( e ) {
				if ( list.hidden ) {
					if ( e.key === 'ArrowDown' ) {
						show();
					}
					return;
				}
				if ( e.key === 'ArrowDown' ) {
					e.preventDefault();
					active = Math.min( active + 1, items.length - 1 );
					mark();
				} else if ( e.key === 'ArrowUp' ) {
					e.preventDefault();
					active = Math.max( active - 1, 0 );
					mark();
				} else if ( e.key === 'Enter' && active > -1 ) {
					e.preventDefault();
					pick( items[ active ] );
				} else if ( e.key === 'Escape' ) {
					e.stopPropagation(); // close the list, not the popup
					list.hidden = true;
				}
			} );
			return h( 'div', { 'class': 'sfe-look sfe-look-wide' }, [ inp, list ] );
		}

		// Value box of a Custom condition. Plain operators suggest page titles / URLs / slugs while you type.
		function valueField( c ) {
			var op = c.op || 'contains';
			var field = c.field || 'url';
			var suggest = [ 'equals', 'not_equals', 'contains', 'not_contains', 'starts_with', 'ends_with' ].indexOf( op ) > -1;
			var hint = {
				regex: 'Regular expression, e.g. ^/blog/.*',
				not_regex: 'Regular expression, e.g. ^/blog/.*',
				matches: 'Use * for any text, e.g. /blog/*',
				not_matches: 'Use * for any text, e.g. /blog/*',
				matches_any: 'Several patterns separated by commas, e.g. /blog/*, /news/*',
				contains_any: 'Several values separated by commas, e.g. /shop, /cart'
			}[ op ];
			if ( ! hint ) {
				hint = field === 'url' ? 'e.g. /blog/my-post/' : ( field === 'slug' ? 'e.g. my-post' : 'e.g. Best AI Writing Tools' );
				if ( suggest ) {
					hint += ' (type to see suggestions)';
				}
			}
			var inp = h( 'input', { type: 'text', 'class': 'sfe-ctext', placeholder: hint, autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', value: c.value || '' } );
			var list = h( 'ul', { 'class': 'sfe-look-list', role: 'listbox' } );
			var warn = h( 'div', { 'class': 'sfe-cond-warn' } );
			list.hidden = true;
			var timer = null;
			var seq = 0;
			var active = -1;
			var items = [];

			function mark() {
				for ( var i = 0; i < list.children.length; i++ ) {
					list.children[ i ].classList.toggle( 'is-active', i === active );
				}
			}
			function pick( it ) {
				c.value = it.value;
				inp.value = it.value;
				list.hidden = true;
				check();
			}
			function check() {
				warn.textContent = '';
				if ( ( op === 'regex' || op === 'not_regex' ) && inp.value ) {
					try {
						new RegExp( inp.value, 'i' );
					} catch ( e ) {
						warn.textContent = 'This regular expression does not look valid.';
					}
				}
			}
			function fetchList( q ) {
				if ( ! suggest ) {
					return;
				}
				var my = ++seq;
				api( 'GET', 'lookup?type=page&field=' + field + '&q=' + encodeURIComponent( q ) ).then( function ( rows ) {
					if ( my !== seq ) {
						return;
					}
					items = rows;
					active = -1;
					list.textContent = '';
					if ( ! rows.length ) {
						list.hidden = true;
						return;
					}
					rows.forEach( function ( it ) {
						list.appendChild( h( 'li', { role: 'option', onmousedown: function ( e ) {
							e.preventDefault();
							pick( it );
						} }, [ it.label, it.note ? h( 'span', { 'class': 'sfe-look-note' }, ' ' + it.note ) : null ] ) );
					} );
					list.hidden = false;
				} ).catch( function () {
					list.hidden = true;
				} );
			}

			inp.addEventListener( 'focus', function () {
				fetchList( inp.value );
			} );
			inp.addEventListener( 'input', function () {
				c.value = inp.value;
				check();
				clearTimeout( timer );
				timer = setTimeout( function () {
					fetchList( inp.value );
				}, 250 );
			} );
			inp.addEventListener( 'keydown', function ( e ) {
				if ( list.hidden || ! items.length ) {
					return;
				}
				if ( e.key === 'ArrowDown' ) {
					active = ( active + 1 ) % items.length;
					mark();
					e.preventDefault();
				} else if ( e.key === 'ArrowUp' ) {
					active = ( active - 1 + items.length ) % items.length;
					mark();
					e.preventDefault();
				} else if ( e.key === 'Enter' && active > -1 ) {
					pick( items[ active ] );
					e.preventDefault();
				} else if ( e.key === 'Escape' ) {
					list.hidden = true;
				}
			} );
			inp.addEventListener( 'blur', function () {
				setTimeout( function () {
					list.hidden = true;
				}, 150 );
			} );
			check();
			return h( 'div', { 'class': 'sfe-look sfe-look-wide' }, [ inp, list, warn ] );
		}

		function condRow( c, i ) {
			var meta = st.meta || { post_types: {}, taxonomies: {}, pt_taxes: {}, archives: [] };
			var parts = [];

			parts.push( csel( [ [ 'include', 'Include' ], [ 'exclude', 'Exclude' ], [ 'insert', 'Insert' ], [ 'custom', 'Custom' ] ], c.action || 'include', function ( v ) {
				if ( v === 'insert' ) {
					resetRow( c, { action: 'insert', where: 'publisher' } );
				} else if ( v === 'custom' ) {
					resetRow( c, { action: 'custom', field: 'url', op: 'contains', value: '' } );
				} else {
					resetRow( c, { action: v, target: 'entire' } );
				}
			} ) );

			if ( c.action === 'insert' ) {
				parts.push( csel( [
					[ 'publisher', 'In Publisher (Organization Or Person Schema)' ],
					[ 'website', 'In WebSite Schema' ],
					[ 'webpage', 'In WebPage Schema' ],
					[ 'author', 'In Author (On Single Posts)' ],
					[ 'custom', 'Custom' ]
				], c.where || 'publisher', function ( v ) {
					c.where = v;
					if ( v !== 'custom' ) {
						delete c.schema_type;
					}
				} ) );
				if ( c.where === 'custom' ) {
					parts.push( typeField( c ) );
				}
			} else if ( c.action === 'custom' ) {
				parts.push( csel( [ [ 'url', 'Page URL' ], [ 'title', 'Page Title' ], [ 'slug', 'Slug' ] ], c.field || 'url', function ( v ) {
					c.field = v;
				} ) );
				parts.push( csel( OPERATORS, c.op || 'contains', function ( v ) {
					c.op = v;
				} ) );
				parts.push( valueField( c ) );
			} else {
				parts.push( csel( [ [ 'entire', 'Entire Site' ], [ 'archive', 'Archives' ], [ 'singular', 'Singular' ] ], c.target || 'entire', function ( v ) {
					if ( v === 'archive' ) {
						resetRow( c, { action: c.action, target: 'archive', sub: 'all' } );
					} else if ( v === 'singular' ) {
						resetRow( c, { action: c.action, target: 'singular', sub: 'all', tax: 'all' } );
					} else {
						resetRow( c, { action: c.action, target: 'entire' } );
					}
				} ) );

				if ( c.target === 'archive' ) {
					parts.push( csel( meta.archives || [], c.sub || 'all', function ( v ) {
						c.sub = v;
						c.value = 0;
						c.value_label = '';
					} ) );
					if ( c.sub === 'author' ) {
						parts.push( lookupField( c, 'author', '' ) );
					} else if ( ( c.sub || '' ).indexOf( 'tax:' ) === 0 ) {
						parts.push( lookupField( c, 'term', c.sub.slice( 4 ) ) );
					}
				} else if ( c.target === 'singular' ) {
					var pts = [ [ 'all', 'All Post Types' ] ];
					Object.keys( meta.post_types || {} ).forEach( function ( k ) {
						pts.push( [ k, meta.post_types[ k ] ] );
					} );
					parts.push( csel( pts, c.sub || 'all', function ( v ) {
						c.sub = v;
						c.tax = 'all';
						c.value = 0;
						c.value_label = '';
					} ) );
					if ( c.sub && c.sub !== 'all' ) {
						var taxes = [ [ 'all', 'All Taxonomies' ] ];
						( ( meta.pt_taxes || {} )[ c.sub ] || [] ).forEach( function ( k ) {
							taxes.push( [ k, meta.taxonomies[ k ] || k ] );
						} );
						parts.push( csel( taxes, c.tax || 'all', function ( v ) {
							c.tax = v;
							c.value = 0;
							c.value_label = '';
						} ) );
						if ( c.tax && c.tax !== 'all' ) {
							parts.push( lookupField( c, 'term', c.tax ) );
						}
					}
				}
			}

			return h( 'div', { 'class': 'sfe-cond' }, [
				h( 'div', { 'class': 'sfe-cond-main' }, parts ),
				h( 'button', { type: 'button', 'class': 'sfe-remove', onclick: function () {
					m.entry.conditions.splice( i, 1 );
					render();
				} }, 'Remove' )
			] );
		}

		function condBody() {
			var rows = m.entry.conditions = m.entry.conditions || [];
			var body = h( 'div', { 'class': 'sfe-body' }, [
				h( 'h4', { 'class': 'sfe-sub' }, 'Where do you want to use this Schema template?' ),
				h( 'p', { 'class': 'sfe-help' }, 'Set up display rules to control where this Schema template is used on your website. For example, choose "Entire Site" to use the template on all pages on your website.' )
			] );
			if ( ! rows.length ) {
				body.appendChild( h( 'div', { 'class': 'sfe-notice' }, 'No condition yet: this schema will not be shown anywhere. Add a condition below.' ) );
			}
			rows.forEach( function ( c, i ) {
				body.appendChild( condRow( c, i ) );
			} );
			body.appendChild( h( 'button', { type: 'button', 'class': 'sfe-btn sfe-btn-primary sfe-addcond', onclick: function () {
				rows.push( { action: 'include', target: 'entire' } );
				render();
			} }, 'Add New Condition' ) );
			body.appendChild( h( 'p', { 'class': 'sfe-help sfe-cond-help' }, 'Exclude beats Include, and Archives / Singular / Custom rules beat Entire Site. A Custom rule includes this schema on pages whose URL, title or slug passes the test. Insert does not add a new schema: it merges the properties of this schema into an existing one (Publisher, WebSite, WebPage, Author or any schema type you name).' ) );
			return body;
		}

		/* ----- Advanced Editor: the schema as a tree of properties ----- */
		var ADV_MAX_NODES = 400; // same limits as the server (SFE_Templates::ADV_MAX_*)
		var ADV_MAX_LEVEL = 4; // deepest level a group can sit on

		// JSON-LD node -> tree. The same name used twice (a JSON list) becomes repeated rows.
		function nodeToTree( node ) {
			var out = [];
			function add( k, x ) {
				if ( x === null || x === undefined ) {
					return;
				}
				if ( Array.isArray( x ) ) {
					x.forEach( function ( y ) {
						add( k, y );
					} );
				} else if ( typeof x === 'object' ) {
					out.push( { k: k, g: nodeToTree( x ) } );
				} else {
					out.push( { k: k, v: x } );
				}
			}
			Object.keys( node || {} ).forEach( function ( k ) {
				add( k, node[ k ] );
			} );
			return out;
		}

		function countNodes( items ) {
			var n = 0;
			items.forEach( function ( it ) {
				n += 1 + ( it.g ? countNodes( it.g ) : 0 );
			} );
			return n;
		}

		function enterAdvanced() {
			if ( ! window.confirm( 'Switch to the Advanced Editor? The values from the Standard form will be carried over.' ) ) {
				return;
			}
			m.advBusy = true;
			m.err = '';
			render();
			api( 'POST', 'preview', { kind: st.kind, id: st.postId, schema: m.entry, skeleton: true } ).then( function ( r ) {
				m.advBusy = false;
				var tree = nodeToTree( r && r.node && ! Array.isArray( r.node ) ? r.node : {} );
				if ( ! tree.length ) {
					tree = [ { k: '@type', v: st.templates[ m.entry.type ].label } ];
				}
				m.entry.advanced = tree;
				m.formTab = 'edit';
				render();
			} ).catch( function ( e ) {
				m.advBusy = false;
				m.err = e.message;
				render();
			} );
		}

		function leaveAdvanced() {
			if ( ! window.confirm( 'Switch back to the standard editor? Changes made in the Advanced Editor will be discarded.' ) ) {
				return;
			}
			delete m.entry.advanced;
			m.formTab = 'edit';
			render();
		}

		// the button at the bottom left of the form
		function advancedButton() {
			if ( m.view !== 'form' || m.entry.type === 'custom' ) {
				return null;
			}
			var on = Array.isArray( m.entry.advanced );
			return h( 'button', { type: 'button', 'class': 'sfe-btn sfe-btn-adv', disabled: m.advBusy || m.saving ? 'disabled' : null, onclick: on ? leaveAdvanced : enterAdvanced },
				m.advBusy ? 'Loading…' : ( on ? 'Standard Editor' : 'Advanced Editor' ) );
		}

		/* ----- "Save as Template" (Custom Schema tab only) ----- */
		function templateButton() {
			if ( m.view !== 'custom' ) {
				return null;
			}
			return h( 'button', { type: 'button', 'class': 'sfe-btn sfe-btn-adv', disabled: m.saving || m.tplBusy ? 'disabled' : null, onclick: saveAsTemplate }, m.tplBusy ? 'Saving…' : 'Save as Template' );
		}

		// saved at once, named after the schema type (the server adds 2, 3... when that name is taken)
		function saveAsTemplate() {
			m.tplMsg = '';
			var bad = ctJsonError( m.entry.data.json || '' );
			if ( bad ) {
				m.err = bad;
				render();
				return;
			}
			m.err = '';
			m.tplBusy = true;
			render();
			api( 'POST', 'ctemplates', { json: stripScript( m.entry.data.json ) } ).then( function ( p ) {
				ctApply( p );
				var made = CT.list[ CT.list.length - 1 ];
				m.tplBusy = false;
				m.tplMsg = 'Saved as template “' + ( made ? made.name : '' ) + '”.';
				render();
			} ).catch( function ( e ) {
				m.tplBusy = false;
				m.err = e.message;
				render();
			} );
		}

		var advRO = null;

		// The connector line of a branch starts right under its name box. A wrapped toolbar can sit between the name box and the
		// first row, so measure that distance and give it to the CSS (--sfe-up) instead of guessing.
		function layoutTree( holder ) {
			if ( ! holder.isConnected ) {
				return;
			}
			var boxes = [ holder ].concat( Array.prototype.slice.call( holder.querySelectorAll( '.sfe-adv-children' ) ) );
			boxes.forEach( function ( c ) {
				var head = c.previousElementSibling;
				var box = head && head.firstElementChild;
				if ( ! box || ! c.firstElementChild ) {
					return;
				}
				var up = c.getBoundingClientRect().top - box.getBoundingClientRect().bottom;
				c.style.setProperty( '--sfe-up', ( Math.max( 0, Math.round( up * 100 ) / 100 ) ) + 'px' );
			} );
		}

		function advBody() {
			var tpl = st.templates[ m.entry.type ];
			var tree = m.entry.advanced;
			var holder = h( 'div', { 'class': 'sfe-adv-tree sfe-adv-children' } );
			var topTools = h( 'div', { 'class': 'sfe-adv-toptools' } );
			var bottomTools = h( 'div', { 'class': 'sfe-adv-bottomtools' } );
			var top = h( 'div', { 'class': 'sfe-adv-top sfe-adv-ghead' }, [
				h( 'div', { 'class': 'sfe-typebox' }, [ icon( m.entry.type ), tpl.label ] ),
				topTools
			] );
			var focusNext = null;
			var focusEl = null;

			function draw() {
				holder.textContent = '';
				focusEl = null;
				drawItems( tree, 0 ).forEach( function ( el ) {
					holder.appendChild( el );
				} );
				topTools.textContent = '';
				topTools.appendChild( rootTools() );
				bottomTools.textContent = '';
				bottomTools.appendChild( rootTools() );
				top.classList.toggle( 'has-kids', tree.length > 0 );
				layoutTree( holder );
				if ( focusEl ) {
					focusEl.focus();
				}
				focusNext = null;
			}

			function tool( label, ic, fn, off, why ) {
				return h( 'button', { type: 'button', 'class': 'sfe-adv-tool', disabled: off ? 'disabled' : null, title: off ? why : null, onclick: fn }, [ icon( ic ), label ] );
			}

			function iconBtn( label, ic, fn ) {
				return h( 'button', { type: 'button', 'class': 'sfe-adv-ibtn', title: label, 'aria-label': label, onclick: fn, html: ICONS[ ic ] } );
			}

			function nameInput( item, placeholder ) {
				var i = h( 'input', { type: 'text', 'class': 'sfe-adv-name', value: item.k || '', placeholder: placeholder, 'aria-label': placeholder, spellcheck: 'false', autocomplete: 'off', oninput: function ( e ) {
					item.k = e.target.value;
				} } );
				if ( focusNext === item ) {
					focusEl = i;
				}
				return i;
			}

			function valueInput( item ) {
				var val = item.v === undefined || item.v === null ? '' : String( item.v );
				var onV = function ( e ) {
					item.v = e.target.value;
				};
				if ( val.length > 70 || val.indexOf( '\n' ) > -1 ) {
					return h( 'textarea', { 'class': 'sfe-adv-val', rows: String( Math.min( 6, Math.max( 2, Math.ceil( val.length / 70 ) ) ) ), 'aria-label': 'Value', oninput: onV }, val );
				}
				return h( 'input', { type: 'text', 'class': 'sfe-adv-val', value: val, placeholder: 'Value, or a variable such as %title%', 'aria-label': 'Value', autocomplete: 'off', oninput: onV } );
			}

			function drawItems( items, level ) {
				var full = countNodes( tree ) >= ADV_MAX_NODES;
				return items.map( function ( item, idx ) {
					if ( item.g ) {
						return groupEl( items, idx, item, level, full );
					}
					return h( 'div', { 'class': 'sfe-adv-row' }, [
						nameInput( item, 'Property' ),
						valueInput( item ),
						h( 'span', { 'class': 'sfe-adv-acts' }, [
							iconBtn( 'Duplicate property', 'copy', function () {
								items.splice( idx + 1, 0, clone( item ) );
								draw();
							} ),
							iconBtn( 'Delete property', 'trash', function () {
								items.splice( idx, 1 );
								draw();
							} )
						] )
					] );
				} );
			}

			function groupEl( items, idx, item, level, full ) {
				var addProp = function () {
					var n = { k: '', v: '' };
					item.g.push( n );
					focusNext = n;
					draw();
				};
				var addGroup = function () {
					var n = { k: '', g: [] };
					item.g.push( n );
					focusNext = n;
					draw();
				};
				return h( 'div', { 'class': 'sfe-adv-group' }, [
					h( 'div', { 'class': 'sfe-adv-ghead' + ( item.g.length ? ' has-kids' : '' ) }, [
						nameInput( item, 'Group name' ),
						h( 'span', { 'class': 'sfe-adv-tools' }, [
							tool( 'Add Property', 'plus', addProp, full, 'Too many properties' ),
							tool( 'Add Property Group', 'plus', addGroup, full || level + 1 > ADV_MAX_LEVEL, full ? 'Too many properties' : 'Groups cannot be nested any deeper' ),
							tool( 'Duplicate Group', 'plus', function () {
								items.splice( idx + 1, 0, clone( item ) );
								draw();
							}, full, 'Too many properties' ),
							tool( 'Delete', 'trash', function () {
								items.splice( idx, 1 );
								draw();
							} )
						] )
					] ),
					h( 'div', { 'class': 'sfe-adv-children' }, drawItems( item.g, level + 1 ) )
				] );
			}

			function rootTools() {
				var full = countNodes( tree ) >= ADV_MAX_NODES;
				return h( 'div', { 'class': 'sfe-adv-rtools' }, [ h( 'span', { 'class': 'sfe-adv-tools' }, [
					tool( 'Add Property', 'plus', function () {
						var n = { k: '', v: '' };
						tree.push( n );
						focusNext = n;
						draw();
					}, full, 'Too many properties' ),
					tool( 'Add Property Group', 'plus', function () {
						var n = { k: '', g: [] };
						tree.push( n );
						focusNext = n;
						draw();
					}, full, 'Too many properties' ),
					tool( 'Delete', 'trash', function () {
						if ( window.confirm( 'Remove every property from this schema?' ) ) {
							tree.length = 0;
							draw();
						}
					} )
				] ) ] );
			}

			draw();
			if ( advRO ) {
				advRO.disconnect();
				advRO = null;
			}
			if ( window.ResizeObserver ) {
				advRO = new window.ResizeObserver( function () {
					layoutTree( holder );
				} );
				advRO.observe( holder );
			}
			return h( 'div', { 'class': 'sfe-body sfe-adv' }, [
				top,
				holder,
				bottomTools
			] );
		}

		/**
		 * The fields of a schema as a tree. A title (heading) holds the fields under it on a branch of its own:
		 * up to the next title, or only the next "span" fields; "level: 2" is a title inside another title;
		 * "group: false" is a plain title with nothing hanging from it.
		 */
		function formTree( list ) {
			var pos = 0;
			function fieldEl( f ) {
				return h( 'div', { 'class': 'sfe-field' }, [
					f.label ? h( 'label', { 'for': 'sfe-f-' + f.key, 'class': f.type === 'checkboxes' ? 'sfe-label-title' : '' }, [ f.label, f.required ? h( 'span', { 'class': 'sfe-req' }, ' *' ) : null ] ) : null,
					fieldControl( f ),
					f.help ? h( 'p', { 'class': 'sfe-field-help' }, f.help ) : null
				] );
			}
			function parse( level, limit ) {
				var out = [];
				var count = 0;
				while ( pos < list.length ) {
					var f = list[ pos ];
					if ( f.type === 'heading' ) {
						var lv = f.level || 1;
						if ( lv <= level ) {
							break; // a title of the same or a higher level: this branch is finished
						}
						pos++;
						var title = h( 'span', { 'class': 'sfe-field-title' }, f.label );
						var kids = f.group === false ? [] : parse( lv, f.span || 0 );
						out.push( kids.length ? h( 'div', { 'class': 'sfe-field sfe-field-head sfe-field-group' }, [ title, h( 'div', { 'class': 'sfe-adv-children sfe-form-tree' }, kids ) ] ) : h( 'div', { 'class': 'sfe-field sfe-field-head' }, [ title ] ) );
						continue;
					}
					if ( limit && count >= limit ) {
						break;
					}
					pos++;
					// a nested field hangs from the field before it, inside that field's own box (Article: Enable Speakable > Speakable)
					if ( f.nested && out.length && out[ out.length - 1 ].className === 'sfe-field' ) {
						var parent = out[ out.length - 1 ];
						var box = parent.querySelector( ':scope > .sfe-adv-children' );
						if ( ! box ) {
							box = h( 'div', { 'class': 'sfe-adv-children sfe-form-tree' } );
							parent.appendChild( box );
						}
						box.appendChild( fieldEl( f ) );
						continue;
					}
					count++;
					out.push( fieldEl( f ) );
				}
				return out;
			}
			return parse( 0, 0 );
		}

		function viewForm() {
			var tpl = st.templates[ m.entry.type ];
			var body;

			if ( m.formTab === 'edit' && Array.isArray( m.entry.advanced ) ) {
				body = advBody();
			} else if ( m.formTab === 'edit' ) {
				// the schema name on top, every field hangs from it on a tree line (same look as the Advanced Editor)
				body = h( 'div', { 'class': 'sfe-body' }, [
					h( 'div', { 'class': 'sfe-adv-top sfe-adv-ghead' }, [ h( 'div', { 'class': 'sfe-typebox' }, [ icon( m.entry.type ), tpl.label ] ) ] ),
					h( 'div', { 'class': 'sfe-adv-children sfe-form-tree' }, formTree( tpl.fields.filter( function ( f ) {
						// a field with show_if is only shown while the other field has the wanted value (Recipe: single text or steps)
						return ! f.show_if || Object.keys( f.show_if ).every( function ( k ) {
							var o = tpl.fields.filter( function ( x ) {
								return x.key === k;
							} )[ 0 ];
							return ( m.entry.data[ k ] || ( o && o.default ) || '' ) === f.show_if[ k ];
						} );
					} ) ) )
				] );
			} else if ( m.formTab === 'cond' && isGlobal ) {
				body = condBody();
			} else {
				body = codeBody();
			}

			return [ formTabs(), addNote( body ), footer() ];
		}

		/* ----- view: Custom Schema ----- */
		function viewCustom() {
			var status = h( 'div', { 'class': 'sfe-json-status' } );
			var customHelp = 'Paste JSON-LD for any schema.org type (without the script tag). A single object, an array, or an @graph is accepted. Available variables: %title% %excerpt% %image% %url% %sitename% %author% %date% %modified% %category% %keywords% %customfield(name)% %seo_title% %seo_description% %focuskw% %categories% %tags% %date(F jS, Y)% %currentyear% %org_name% and, on WooCommerce products, %wc_price% %wc_currency% %wc_sku% %wc_shortdesc% %wc_brand% %wc_rating% %wc_review_count% %wc_availability%. Also %siteurl% %language% %author_url% %author_id% %registered%. The full list is in Settings > Variables List.';
			var ta = h( 'textarea', {
				'class': 'sfe-code', rows: '16', spellcheck: 'false',
				placeholder: '{\n  "@type": "Review",\n  "name": "%title%",\n  "reviewBody": "%excerpt%"\n}',
				oninput: function ( e ) {
					m.entry.data.json = e.target.value;
					check();
				}
			}, m.entry.data.json || '' );

			function check() {
				var raw = stripScript( ta.value );
				status.className = 'sfe-json-status';
				if ( ! raw ) {
					status.textContent = '';
					return;
				}
				try {
					JSON.parse( raw );
					status.textContent = '✓ Valid JSON';
					status.className += ' is-ok';
				} catch ( e ) {
					status.textContent = '✗ ' + e.message;
					status.className += ' is-bad';
				}
			}
			check();


			if ( isGlobal ) {
				// Global Schema: same Edit / Code Validation / Display Conditions tabs as the template form
				var gbody;
				if ( m.formTab === 'cond' ) {
					gbody = condBody();
				} else if ( m.formTab === 'code' ) {
					gbody = codeBody();
				} else {
					gbody = h( 'div', { 'class': 'sfe-body' }, [
						h( 'div', { 'class': 'sfe-typebox' }, [ icon( 'custom' ), 'Custom Schema' ] ),
						h( 'p', { 'class': 'sfe-help' }, customHelp + ' With an Insert condition, the properties of this JSON are merged into the chosen schema (@type and @id are ignored).' ),
						ta,
						status
					] );
				}
				return [ formTabs(), addNote( gbody ), footer() ];
			}

			var tabItems = [
				{ label: 'Schema Templates', icon: 'article', active: false, onclick: function () {
					if ( m.editing ) {
						return;
					}
					m.view = 'templates';
					m.err = '';
					render();
				} },
				{ label: 'Custom Schema', icon: 'custom', active: true, onclick: function () {} }
			];

			return [
				tabs( tabItems ),
				h( 'div', { 'class': 'sfe-body' }, [
					h( 'h4', { 'class': 'sfe-sub' }, 'Custom JSON-LD' ),
					h( 'p', { 'class': 'sfe-help' }, customHelp ),
					ta,
					status
				] ),
				footer()
			];
		}

		/* ----- footer with Save ----- */
		function footer() {
			return h( 'div', { 'class': 'sfe-modal-foot' }, [
				advancedButton() || templateButton(),
				m.err ? h( 'span', { 'class': 'sfe-foot-err' }, m.err ) : ( m.tplMsg ? h( 'span', { 'class': 'sfe-foot-ok' }, m.tplMsg ) : null ),
				h( 'button', { type: 'button', 'class': 'sfe-btn sfe-btn-primary', disabled: m.saving ? 'disabled' : null, onclick: function () {
					if ( isGlobal ) {
						var conds = m.entry.conditions || [];
						var bad = '';
						if ( ! conds.length ) {
							bad = 'Add at least one display condition, otherwise this schema is not shown anywhere.';
						}
						conds.forEach( function ( c ) {
							if ( c.action === 'insert' && c.where === 'custom' && ! c.schema_type ) {
								bad = 'Enter a schema type for the Custom insert condition.';
							}
							if ( c.action === 'custom' ) {
								if ( ! String( c.value || '' ).trim() ) {
									bad = 'Enter a value for every Custom condition.';
								} else if ( c.op === 'regex' || c.op === 'not_regex' ) {
									try {
										new RegExp( c.value, 'i' );
									} catch ( e ) {
										bad = 'The regular expression "' + c.value + '" in a Custom condition is not valid.';
									}
								}
							}
						} );
						if ( bad ) {
							m.err = bad;
							m.formTab = 'cond';
							render();
							return;
						}
					}
					if ( m.entry.type === 'custom' ) {
						m.entry.data.json = stripScript( m.entry.data.json );
						try {
							JSON.parse( m.entry.data.json );
						} catch ( e ) {
							m.err = 'Invalid JSON: ' + e.message;
							render();
							return;
						}
					}
					m.saving = true;
					m.err = '';
					render();
					opts.save( m.entry ).then( close ).catch( function ( e ) {
						m.saving = false;
						m.err = e.message;
						render();
					} );
				} }, m.saving ? 'Saving…' : ( isGlobal ? 'Save' : ( st.kind === 'post' ? 'Save for this Page' : 'Save for this Archive' ) ) )
			] );
		}

		/* ----- render ----- */
		function render() {
			var top = document.activeElement && dialog.contains( document.activeElement ) ? document.activeElement : null;
			var scroll = dialog.querySelector( '.sfe-body' );
			var y = scroll ? scroll.scrollTop : 0;

			var title, back = null, parts;
			if ( m.view === 'templates' ) {
				title = 'Schema Generator';
				parts = viewTemplates();
			} else if ( m.view === 'custom' ) {
				title = isGlobal ? 'Schema Builder' : 'Schema Generator';
				if ( isGlobal && ! m.editing ) {
					back = function () {
						m.view = 'templates';
						m.err = '';
						render();
					};
				}
				parts = viewCustom();
			} else {
				title = 'Schema Builder';
				if ( ! m.editing ) {
					back = function () {
						m.view = 'templates';
						m.err = '';
						render();
					};
				}
				parts = viewForm();
			}

			dialog.textContent = '';
			dialog.appendChild( header( title, back ) );
			parts.forEach( function ( p ) {
				dialog.appendChild( p );
			} );

			var nb = dialog.querySelector( '.sfe-body' );
			if ( nb && y ) {
				nb.scrollTop = y;
			}
			if ( top && top.id ) {
				var again = dialog.querySelector( '#' + top.id );
				if ( again ) {
					again.focus();
				}
			}
		}

		render();
		document.body.appendChild( overlay );

		// the saved Custom Schema Templates show below the built-in types; fetch them once
		if ( ! opts.entry && ! CT.list ) {
			ctLoad().then( function () {
				if ( overlay.parentNode && m.view === 'templates' ) {
					render();
				}
			} ).catch( function () {} );
		}
	}
} )();
