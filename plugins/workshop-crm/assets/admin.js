/* Workshop CRM admin: calculator switching, extra lines, live price, send confirmation. */
( function () {
	'use strict';
	var form = document.getElementById( 'post' );
	var preview = document.querySelector( '.wcrm-preview' );

	// Calculator menu: show only the chosen calculator's inputs (hidden fieldsets are disabled,
	// so their inputs are not submitted).
	var select = document.querySelector( '.wcrm-calc-select' );
	function showCalc() {
		var id = select.value;
		document.querySelectorAll( 'fieldset.wcrm-calc' ).forEach( function ( fs ) {
			var on = fs.dataset.calc === id;
			fs.hidden = ! on;
			fs.disabled = ! on;
		} );
	}
	if ( select ) {
		select.addEventListener( 'change', function () {
			showCalc();
			refresh();
		} );
	}

	// Extra lines: add and remove rows.
	document.addEventListener( 'click', function ( e ) {
		if ( e.target.classList.contains( 'wcrm-add' ) ) {
			var body = e.target.closest( 'p' ).previousElementSibling.querySelector( 'tbody' );
			var last = body.lastElementChild;
			var row = last.cloneNode( true );
			var n = body.children.length;
			row.querySelectorAll( 'input' ).forEach( function ( i ) {
				i.name = i.name.replace( /\[extra\]\[\d+\]/, '[extra][' + n + ']' );
				i.value = i.name.indexOf( '[qty]' ) > -1 ? '1' : '';
			} );
			body.appendChild( row );
			row.querySelector( 'input' ).focus();
		}
		if ( e.target.classList.contains( 'wcrm-del' ) ) {
			var tr = e.target.closest( 'tr' );
			if ( tr.parentNode.children.length > 1 ) {
				tr.remove();
			} else {
				tr.querySelectorAll( 'input' ).forEach( function ( i ) {
					i.value = i.name.indexOf( '[qty]' ) > -1 ? '1' : '';
				} );
			}
			refresh();
		}
	} );

	// Confirm before emailing a client.
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.wcrm-send' );
		if ( b && ! window.confirm( b.dataset.confirm ) ) {
			e.preventDefault();
		}
	} );

	// Live price while typing.
	var timer = null;
	var live = null;
	function refresh() {
		if ( ! form || ! preview || ! window.WCRM ) {
			return;
		}
		clearTimeout( timer );
		timer = setTimeout( function () {
			var data = new FormData();
			new FormData( form ).forEach( function ( v, k ) {
				if ( k.indexOf( 'wcrm[' ) === 0 ) {
					data.append( k, v );
				}
			} );
			data.append( 'action', 'wcrm_preview' );
			data.append( 'nonce', WCRM.nonce );
			data.append( 'type', preview.dataset.type );
			fetch( WCRM.ajax, { method: 'POST', body: data, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					if ( ! r || ! r.success ) {
						return;
					}
					if ( ! live ) {
						live = document.createElement( 'div' );
						live.className = 'wcrm-live';
						var box = document.querySelector( '#wcrm_quote .inside, #wcrm_invoice .inside' );
						if ( box ) {
							box.appendChild( live );
						}
					}
					live.innerHTML = '<h4>Price</h4>' + r.data.html;
				} );
		}, 300 );
	}
	if ( form && preview ) {
		form.addEventListener( 'input', function ( e ) {
			if ( e.target.name && e.target.name.indexOf( 'wcrm[' ) === 0 ) {
				refresh();
			}
		} );
		form.addEventListener( 'change', function ( e ) {
			if ( e.target.name && e.target.name.indexOf( 'wcrm[' ) === 0 ) {
				refresh();
			}
		} );
		refresh();
	}
} )();
