/* global eibOverview, Chart */
( function () {
	var select = document.getElementById( 'eib_jahresuebersicht_select' );
	var container = document.getElementById( 'eib_jahresuebersicht_container' );
	if ( ! select || ! container ) {
		return;
	}
	var chartBox = document.querySelector( '.eib-overview .eib-chart' );
	var chart = null;

	function draw( data ) {
		if ( ! eibOverview.chart || ! chartBox || typeof Chart === 'undefined' ) {
			return;
		}
		chartBox.hidden = data.gesamt === 0;
		chartBox.querySelector( 'strong' ).textContent = data.gesamt;
		var labels = Object.keys( data.kategorien ).filter( function ( key ) { return data.kategorien[ key ] > 0; } );
		var config = {
			labels: labels,
			datasets: [ { data: labels.map( function ( key ) { return data.kategorien[ key ]; } ), backgroundColor: labels.map( function ( key ) { return eibOverview.colors[ key ]; } ) } ]
		};
		var legend = chartBox.parentNode.querySelector( '.eib-legend' );
		legend.innerHTML = '';
		labels.forEach( function ( key ) {
			var item = document.createElement( 'span' );
			var dot = document.createElement( 'i' );
			dot.style.background = eibOverview.colors[ key ];
			item.appendChild( dot );
			item.appendChild( document.createTextNode( eibOverview.labels[ key ] + ': ' + data.kategorien[ key ] ) );
			legend.appendChild( item );
		} );
		if ( chart ) {
			chart.data = config;
			chart.update();
			return;
		}
		chart = new Chart( document.getElementById( 'eib_chart' ), {
			type: 'doughnut',
			data: config,
			options: { responsive: true, cutoutPercentage: 60, legend: { display: false }, plugins: { labels: { render: 'value', fontColor: '#fff', fontStyle: 'bold' } } }
		} );
	}

	function load() {
		container.classList.add( 'eib-loading' );
		fetch( eibOverview.url + ( eibOverview.url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'jahr=' + encodeURIComponent( select.value ), { credentials: 'same-origin' } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( data ) {
				container.innerHTML = data.html; // vom Server escaped (EIB_Overview::year)
				draw( data );
			} )
			.catch( function () { container.textContent = 'Die Einsätze konnten nicht geladen werden.'; } )
			.then( function () { container.classList.remove( 'eib-loading' ); } );
	}

	select.addEventListener( 'change', load );
	load();
}() );
