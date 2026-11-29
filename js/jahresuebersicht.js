/* global eibOverview */
/**
 * Jahresübersicht: lädt nach einem Wechsel des Jahres Diagramm und Tabelle über die REST-API von WordPress nach.
 * Das HTML kommt fertig escaped vom Server (EIB_Overview::year).
 */
( function () {
	function setup( body ) {
		var select = body.querySelector( '.eib-overview__year' );
		var content = body.querySelector( '.eib-overview__content' );
		if ( ! select || ! content || typeof eibOverview === 'undefined' ) {
			return;
		}
		var request = 0;
		select.addEventListener( 'change', function () {
			var current = ++request;
			var url = eibOverview.url + ( eibOverview.url.indexOf( '?' ) === -1 ? '?' : '&' ) +
				'jahr=' + encodeURIComponent( select.value ) + '&diagramm=' + ( body.getAttribute( 'data-chart' ) === '1' ? '1' : '0' );
			content.classList.add( 'eib-loading' );
			content.setAttribute( 'aria-busy', 'true' );
			fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( response.status );
					}
					return response.json();
				} )
				.then( function ( data ) {
					if ( current === request ) {
						content.innerHTML = data.html;
					}
				} )
				.catch( function () {
					if ( current === request ) {
						var p = document.createElement( 'p' );
						p.className = 'eib-empty';
						p.textContent = eibOverview.error;
						content.innerHTML = '';
						content.appendChild( p );
					}
				} )
				.then( function () {
					content.classList.remove( 'eib-loading' );
					content.removeAttribute( 'aria-busy' );
				} );
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.eib-overview__body' ), setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
