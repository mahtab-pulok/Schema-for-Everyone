( function () {
	'use strict';

	var root = document.querySelector( '.sfe-admin' );
	if ( ! root ) {
		return;
	}

	var params = new URLSearchParams( window.location.search );
	var tabs = [].slice.call( root.querySelectorAll( '[data-tab-target]' ) );
	var panes = [].slice.call( root.querySelectorAll( '[data-tab]' ) );
	var navBtns = [].slice.call( root.querySelectorAll( '[data-panel-target]' ) );
	var panels = [].slice.call( root.querySelectorAll( '[data-panel]' ) );
	var titleEl = root.querySelector( '[data-panel-title]' );
	var descEl = root.querySelector( '[data-panel-desc]' );

	function has( list, attr, value ) {
		return list.some( function ( el ) {
			return el.getAttribute( attr ) === value;
		} );
	}

	var state = {
		tab: has( panes, 'data-tab', params.get( 'tab' ) ) ? params.get( 'tab' ) : 'settings',
		panel: has( panels, 'data-panel', params.get( 'panel' ) ) ? params.get( 'panel' ) : 'defaults'
	};

	// Keep the tab/panel after "Save Changes": options.php redirects back to _wp_http_referer.
	function syncUrl() {
		var q = new URLSearchParams( window.location.search );
		q.set( 'tab', state.tab );
		q.set( 'panel', state.panel );
		var url = window.location.pathname + '?' + q.toString();
		try {
			window.history.replaceState( null, '', url );
		} catch ( e ) {}
		var ref = root.querySelector( 'input[name="_wp_http_referer"]' ) || document.querySelector( 'input[name="_wp_http_referer"]' );
		if ( ref ) {
			ref.value = url;
		}
	}

	function apply() {
		tabs.forEach( function ( b ) {
			b.classList.toggle( 'is-active', b.getAttribute( 'data-tab-target' ) === state.tab );
		} );
		panes.forEach( function ( p ) {
			p.classList.toggle( 'is-active', p.getAttribute( 'data-tab' ) === state.tab );
		} );
		navBtns.forEach( function ( b ) {
			var on = b.getAttribute( 'data-panel-target' ) === state.panel;
			b.classList.toggle( 'is-active', on );
			if ( on && titleEl && descEl ) {
				titleEl.textContent = b.getAttribute( 'data-title' );
				descEl.textContent = b.getAttribute( 'data-desc' );
			}
		} );
		panels.forEach( function ( p ) {
			p.classList.toggle( 'is-active', p.getAttribute( 'data-panel' ) === state.panel );
		} );
		syncUrl();
	}

	tabs.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			state.tab = b.getAttribute( 'data-tab-target' );
			apply();
		} );
	} );
	navBtns.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			state.panel = b.getAttribute( 'data-panel-target' );
			apply();
		} );
	} );

	// Click-to-copy for the Variables List.
	function flash( btn ) {
		btn.classList.add( 'is-copied' );
		setTimeout( function () {
			btn.classList.remove( 'is-copied' );
		}, 1200 );
	}
	function fallbackCopy( text ) {
		var ta = document.createElement( 'textarea' );
		ta.value = text;
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild( ta );
		ta.select();
		try {
			document.execCommand( 'copy' );
		} catch ( e ) {}
		document.body.removeChild( ta );
	}
	[].slice.call( root.querySelectorAll( '[data-copy]' ) ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var text = btn.getAttribute( 'data-copy' );
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( function () {
					flash( btn );
				}, function () {
					fallbackCopy( text );
					flash( btn );
				} );
			} else {
				fallbackCopy( text );
				flash( btn );
			}
		} );
	} );

	// Person or Company: show only the rows that belong to the chosen kind
	[].slice.call( root.querySelectorAll( '[data-sfe-kind-select] select' ) ).forEach( function ( sel ) {
		var apply = function () {
			[].slice.call( root.querySelectorAll( '[data-sfe-kind]' ) ).forEach( function ( row ) {
				row.hidden = row.getAttribute( 'data-sfe-kind' ) !== sel.value;
			} );
		};
		sel.addEventListener( 'change', apply );
		apply();
	} );

	// Local SEO > Use Multiple Locations: the single business URL is not needed, every location uses its own page
	// The scrollbar of the tab strip (phones) is hidden until the tabs are scrolled
	[].slice.call( root.querySelectorAll( '.sfe-a-nav' ) ).forEach( function ( nav ) {
		var timer;
		nav.addEventListener( 'scroll', function () {
			nav.classList.add( 'is-scrolling' );
			clearTimeout( timer );
			timer = setTimeout( function () {
				nav.classList.remove( 'is-scrolling' );
			}, 900 );
		}, { passive: true } );
	} );

	[].slice.call( root.querySelectorAll( '[data-sfe-local-multi]' ) ).forEach( function ( sw ) {
		var apply = function () {
			[].slice.call( root.querySelectorAll( 'input[name$="[local_url]"]' ) ).forEach( function ( i ) {
				var row = i.closest( '.sfe-a-row' );
				if ( row ) {
					row.hidden = sw.checked;
				}
			} );
		};
		sw.addEventListener( 'change', apply );
		apply();
	} );

	// Local SEO > Opening Hours Format: the example times in the rows follow the switch
	[].slice.call( root.querySelectorAll( '[data-sfe-hours-format]' ) ).forEach( function ( sw ) {
		var apply = function () {
			var twelve = sw.checked;
			[].slice.call( root.querySelectorAll( '[data-sfe-ph-open]' ) ).forEach( function ( i ) { if ( ! i.disabled ) { i.placeholder = twelve ? '9:00 AM' : '09:00'; } } );
			[].slice.call( root.querySelectorAll( '[data-sfe-ph-close]' ) ).forEach( function ( i ) { if ( ! i.disabled ) { i.placeholder = twelve ? '5:30 PM' : '17:30'; } } );
			[].slice.call( root.querySelectorAll( '.sfe-hr-tpl' ) ).forEach( function ( t ) {
				t.innerHTML = t.innerHTML
					.replace( /placeholder="(?:09:00|9:00 AM)"/, 'placeholder="' + ( twelve ? '9:00 AM' : '09:00' ) + '"' )
					.replace( /placeholder="(?:17:30|5:30 PM)"/, 'placeholder="' + ( twelve ? '5:30 PM' : '17:30' ) + '"' );
			} );
		};
		sw.addEventListener( 'change', apply );
	} );

	// Local SEO > Opening Hours: add and remove rows
	[].slice.call( root.querySelectorAll( '[data-sfe-hours]' ) ).forEach( function ( box ) {
		var rows = box.querySelector( '.sfe-hr-rows' );
		var tpl = box.querySelector( '.sfe-hr-tpl' );
		var next = rows.children.length;
		// Open 24 hours ticked: the opening and closing time of the row can not be typed in
		box.addEventListener( 'change', function ( e ) {
			var t = e.target;
			if ( ! t.matches || ! t.matches( '.sfe-hr-24 input' ) ) {
				return;
			}
			var row = t.parentNode.parentNode;
			var sw = root.querySelector( '[data-sfe-hours-format]' );
			var twelve = !! ( sw && sw.checked );
			[ [ '[data-sfe-ph-open]', '00:00', twelve ? '9:00 AM' : '09:00' ], [ '[data-sfe-ph-close]', '23:59', twelve ? '5:30 PM' : '17:30' ] ].forEach( function ( p ) {
				var i = row.querySelector( p[ 0 ] );
				if ( ! i ) {
					return;
				}
				if ( t.checked ) {
					if ( ! i.disabled ) {
						i.setAttribute( 'data-prev', i.value );
					}
					i.value = '';
					i.disabled = true;
					i.placeholder = p[ 1 ];
				} else {
					i.disabled = false;
					i.value = i.getAttribute( 'data-prev' ) || '';
					i.removeAttribute( 'data-prev' );
					i.placeholder = p[ 2 ];
				}
			} );
		} );
		box.addEventListener( 'click', function ( e ) {
			var t = e.target;
			if ( t.classList.contains( 'sfe-hr-del' ) ) {
				e.preventDefault();
				t.parentNode.parentNode.removeChild( t.parentNode );
			} else if ( t.classList.contains( 'sfe-hr-add' ) && tpl ) {
				e.preventDefault();
				var holder = document.createElement( 'div' );
				holder.innerHTML = tpl.innerHTML.replace( /__i__/g, String( next++ ) );
				while ( holder.firstChild ) {
					rows.appendChild( holder.firstChild );
				}
			}
		} );
	} );

	// Select with a search box (Rank Math style). The real <select> stays in the form (hidden) and keeps the value.
	[].slice.call( root.querySelectorAll( 'select.sfe-pick' ) ).forEach( function ( sel ) {
		var opts = [].slice.call( sel.options ).map( function ( o ) {
			return { value: o.value, label: o.textContent, depth: parseInt( o.getAttribute( 'data-depth' ), 10 ) || 0 };
		} );
		var wrap = document.createElement( 'div' );
		wrap.className = 'sfe-pk';
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'sfe-pk-btn';
		btn.setAttribute( 'aria-haspopup', 'listbox' );
		btn.setAttribute( 'aria-expanded', 'false' );
		var val = document.createElement( 'span' );
		val.className = 'sfe-pk-val';
		var caret = document.createElement( 'span' );
		caret.className = 'sfe-pk-caret';
		caret.setAttribute( 'aria-hidden', 'true' );
		btn.appendChild( val );
		btn.appendChild( caret );
		var pop = document.createElement( 'div' );
		pop.className = 'sfe-pk-pop';
		pop.hidden = true;
		var q = document.createElement( 'input' );
		q.type = 'text';
		q.className = 'sfe-pk-q';
		q.setAttribute( 'aria-label', 'Search' );
		q.setAttribute( 'autocomplete', 'off' );
		q.setAttribute( 'spellcheck', 'false' );
		var list = document.createElement( 'ul' );
		list.className = 'sfe-pk-list';
		list.setAttribute( 'role', 'listbox' );
		var empty = document.createElement( 'div' );
		empty.className = 'sfe-pk-empty';
		empty.textContent = 'Nothing found';
		empty.hidden = true;
		pop.appendChild( q );
		pop.appendChild( list );
		pop.appendChild( empty );
		wrap.appendChild( btn );
		wrap.appendChild( pop );
		sel.classList.add( 'sfe-pick-on' );
		sel.parentNode.insertBefore( wrap, sel.nextSibling );

		var items = [];
		var active = -1;

		function labelOf( v ) {
			for ( var i = 0; i < opts.length; i++ ) {
				if ( opts[ i ].value === v ) {
					return opts[ i ].label;
				}
			}
			return '';
		}
		function showValue() {
			val.textContent = labelOf( sel.value );
			items.forEach( function ( li ) {
				var on = li.getAttribute( 'data-value' ) === sel.value;
				li.classList.toggle( 'is-selected', on );
				li.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );
		}
		function visible() {
			return items.filter( function ( li ) {
				return ! li.hidden;
			} );
		}
		function setActive( i ) {
			var v = visible();
			if ( ! v.length ) {
				active = -1;
				return;
			}
			active = Math.max( 0, Math.min( v.length - 1, i ) );
			items.forEach( function ( li ) {
				li.classList.remove( 'is-active' );
			} );
			v[ active ].classList.add( 'is-active' );
			var top = v[ active ].offsetTop;
			var bottom = top + v[ active ].offsetHeight;
			if ( top < list.scrollTop ) {
				list.scrollTop = top;
			} else if ( bottom > list.scrollTop + list.clientHeight ) {
				list.scrollTop = bottom - list.clientHeight;
			}
		}
		function filter() {
			var term = q.value.trim().toLowerCase();
			items.forEach( function ( li ) {
				li.hidden = term !== '' && li.textContent.toLowerCase().indexOf( term ) === -1;
			} );
			var v = visible();
			empty.hidden = v.length > 0;
			var cur = v.map( function ( li ) {
				return li.getAttribute( 'data-value' );
			} ).indexOf( sel.value );
			setActive( cur > -1 && term === '' ? cur : 0 );
		}
		function choose( v ) {
			if ( sel.value !== v ) {
				sel.value = v;
				sel.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
			showValue();
			close( true );
		}
		function open() {
			if ( ! pop.hidden ) {
				return;
			}
			[].slice.call( root.querySelectorAll( '.sfe-pk-pop' ) ).forEach( function ( p ) {
				if ( p !== pop ) {
					p.hidden = true;
					p.parentNode.classList.remove( 'is-open' );
					p.parentNode.firstChild.setAttribute( 'aria-expanded', 'false' );
				}
			} );
			pop.hidden = false;
			wrap.classList.add( 'is-open' );
			btn.setAttribute( 'aria-expanded', 'true' );
			q.value = '';
			filter();
			q.focus();
			var sv = list.querySelector( '.is-selected' );
			if ( sv ) {
				list.scrollTop = Math.max( 0, sv.offsetTop - list.clientHeight / 2 + sv.offsetHeight / 2 );
			}
		}
		function close( refocus ) {
			if ( pop.hidden ) {
				return;
			}
			pop.hidden = true;
			wrap.classList.remove( 'is-open' );
			btn.setAttribute( 'aria-expanded', 'false' );
			if ( refocus ) {
				btn.focus();
			}
		}

		opts.forEach( function ( o ) {
			var li = document.createElement( 'li' );
			li.setAttribute( 'role', 'option' );
			li.setAttribute( 'data-value', o.value );
			li.textContent = o.label;
			if ( o.depth ) {
				// a type under another type (Business Type): with an em dash per level in front (the dashes show the level, so there is no extra indent)
				li.classList.add( 'sfe-pk-sub' );
				li.setAttribute( 'data-dash', new Array( o.depth + 1 ).join( '\u2014' ) + '\u00a0' ); // one em dash for a direct subtype, two for the next level, and so on
			}
			li.addEventListener( 'mousedown', function ( e ) {
				e.preventDefault();
			} );
			li.addEventListener( 'click', function () {
				choose( o.value );
			} );
			li.addEventListener( 'mousemove', function () {
				var i = visible().indexOf( li );
				if ( i !== active ) {
					setActive( i );
				}
			} );
			list.appendChild( li );
			items.push( li );
		} );

		btn.addEventListener( 'click', function () {
			if ( pop.hidden ) {
				open();
			} else {
				close( false );
			}
		} );
		btn.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				open();
			}
		} );
		q.addEventListener( 'input', filter );
		q.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowDown' ) {
				e.preventDefault();
				setActive( active + 1 );
			} else if ( e.key === 'ArrowUp' ) {
				e.preventDefault();
				setActive( active - 1 );
			} else if ( e.key === 'Enter' ) {
				e.preventDefault(); // never submits the settings form
				var v = visible();
				if ( v[ active ] ) {
					choose( v[ active ].getAttribute( 'data-value' ) );
				}
			} else if ( e.key === 'Escape' ) {
				e.preventDefault();
				e.stopPropagation();
				close( true );
			} else if ( e.key === 'Tab' ) {
				close( false );
			}
		} );
		document.addEventListener( 'mousedown', function ( e ) {
			if ( ! wrap.contains( e.target ) ) {
				close( false );
			}
		} );
		showValue();
	} );

	// Reset All Settings: the button stays disabled until RESET is typed.
	var rform = root.querySelector( '[data-sfe-reset]' );
	if ( rform ) {
		var rin = rform.querySelector( 'input[name="sfe_reset_confirm"]' );
		var rbtn = rform.querySelector( 'button[type="submit"]' );
		rin.addEventListener( 'input', function () {
			rbtn.disabled = rin.value.trim() !== 'RESET';
		} );
		rform.addEventListener( 'submit', function ( e ) {
			if ( rin.value.trim() !== 'RESET' || ! window.confirm( 'Reset all settings and schema data? This cannot be undone.' ) ) {
				e.preventDefault();
			}
		} );
	}

	apply();
} )();

/* Dismiss the "other SEO plugin is active" notice and remember it for this user */
document.addEventListener( 'click', function ( e ) {
	if ( ! e.target.closest || ! e.target.closest( '.sfe-conflict .notice-dismiss' ) || ! window.SFE_ADMIN ) {
		return;
	}
	var body = new URLSearchParams();
	body.append( 'action', 'sfe_dismiss_conflict' );
	body.append( 'nonce', window.SFE_ADMIN.nonce );
	fetch( window.SFE_ADMIN.ajax, { method: 'POST', credentials: 'same-origin', body: body } );
} );
