/* global wp, eibBlocks */
/**
 * Editor der Blöcke von Einsatzberichte OÖ. Ohne Build-Schritt geschrieben (wp.element.createElement statt JSX),
 * damit der ausgelieferte Code der Quellcode ist. Die Vorschau rendert der Server (ServerSideRender), die
 * Metadaten kommen aus den block.json-Dateien.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var blockEditor = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var data = window.eibBlocks || { districts: [], titles: {}, hasUnit: true, firstYear: 2016, currentYear: new Date().getFullYear() };

	function toggle( props, key, label, help ) {
		return el( c.ToggleControl, {
			key: key,
			label: label,
			help: help,
			checked: !! props.attributes[ key ],
			onChange: function ( value ) {
				var next = {};
				next[ key ] = value;
				props.setAttributes( next );
			},
			__nextHasNoMarginBottom: true
		} );
	}

	function number( props, key, label, min, max ) {
		return el( c.RangeControl, {
			key: key,
			label: label,
			min: min,
			max: max,
			value: props.attributes[ key ],
			onChange: function ( value ) {
				var next = {};
				next[ key ] = value || min;
				props.setAttributes( next );
			},
			__nextHasNoMarginBottom: true
		} );
	}

	function select( props, key, label, options, help ) {
		return el( c.SelectControl, {
			key: key,
			label: label,
			help: help,
			value: String( props.attributes[ key ] ),
			options: options,
			onChange: function ( value ) {
				var next = {};
				next[ key ] = typeof props.attributes[ key ] === 'number' ? parseInt( value, 10 ) : value;
				props.setAttributes( next );
			},
			__nextHasNoMarginBottom: true
		} );
	}

	function common( props, name ) {
		return [
			el( c.TextControl, {
				key: 'titel',
				label: __( 'Überschrift', 'einsatzberichte-oo' ),
				help: name === 'statistik' ? __( '{year} wird durch das Jahr ersetzt. Leer lassen für keine Überschrift.', 'einsatzberichte-oo' ) : __( 'Leer lassen für keine Überschrift.', 'einsatzberichte-oo' ),
				value: props.attributes.titel === undefined ? data.titles[ name ] : props.attributes.titel,
				onChange: function ( value ) {
					props.setAttributes( { titel: value } );
				},
				__nextHasNoMarginBottom: true
			} ),
			select( props, 'farbschema', __( 'Farbschema', 'einsatzberichte-oo' ), [
				{ value: 'auto', label: __( 'Automatisch (wie das Gerät)', 'einsatzberichte-oo' ) },
				{ value: 'hell', label: __( 'Hell', 'einsatzberichte-oo' ) },
				{ value: 'dunkel', label: __( 'Dunkel', 'einsatzberichte-oo' ) }
			] )
		];
	}

	function years() {
		var options = [ { value: '0', label: __( 'Laufendes Jahr', 'einsatzberichte-oo' ) } ];
		for ( var year = data.currentYear; year >= data.firstYear; year-- ) {
			options.push( { value: String( year ), label: String( year ) } );
		}
		return options;
	}

	function areas() {
		var options = [ { value: 'ooe', label: __( 'Ganz Oberösterreich', 'einsatzberichte-oo' ) } ];
		if ( data.unitDistrict ) {
			options.push( { value: 'eigener', label: __( 'Bezirk der eigenen Feuerwehr', 'einsatzberichte-oo' ) } );
		}
		return options.concat( data.districts.map( function ( district ) {
			/* translators: %s: Bezirk. */
			return { value: district.value, label: wp.i18n.sprintf( __( 'Bezirk %s', 'einsatzberichte-oo' ), district.label ) };
		} ) );
	}

	var settings = {
		'letzte-einsaetze': function ( props ) {
			return [
				number( props, 'anzahl', __( 'Anzahl der Einsätze', 'einsatzberichte-oo' ), 1, 50 ),
				toggle( props, 'zeigeDatum', __( 'Datum und Uhrzeit zeigen', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeOhneBericht', __( 'Einsätze ohne Bericht zeigen', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeBerichtSymbol', __( 'Hinweis „Bericht“ zeigen', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeFeuerwehren', __( 'Anzahl der Feuerwehren zeigen', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeFarben', __( 'Einsatzart als Farbe zeigen', 'einsatzberichte-oo' ) )
			];
		},
		'laufende-einsaetze': function ( props ) {
			return [
				number( props, 'anzahl', __( 'Anzahl der Einsätze', 'einsatzberichte-oo' ), 1, 50 ),
				toggle( props, 'nurBezirk', __( 'Nur Einsätze im Bezirk der eigenen Feuerwehr', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeDatum', __( 'Datum und Uhrzeit zeigen', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeFeuerwehren', __( 'Anzahl der Feuerwehren zeigen', 'einsatzberichte-oo' ) ),
				toggle( props, 'verlinken', __( 'Einsatz auf feuerwehr.autos verlinken', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeFarben', __( 'Einsatzart als Farbe zeigen', 'einsatzberichte-oo' ) )
			];
		},
		statistik: function ( props ) {
			return [
				select( props, 'jahr', __( 'Jahr', 'einsatzberichte-oo' ), years() ),
				toggle( props, 'zeigeMonate', __( 'Einsätze je Monat zeigen', 'einsatzberichte-oo' ) )
			];
		},
		jahresuebersicht: function ( props ) {
			return [
				toggle( props, 'diagramm', __( 'Diagramm nach Einsatzart zeigen', 'einsatzberichte-oo' ) ),
				el( 'p', { key: 'hint', className: 'components-base-control__help' }, __( 'Besucher können das Jahr auf der Seite wählen.', 'einsatzberichte-oo' ) )
			];
		},
		karte: function ( props ) {
			return [
				select( props, 'bereich', __( 'Gebiet', 'einsatzberichte-oo' ), areas() ),
				select( props, 'format', __( 'Format', 'einsatzberichte-oo' ), [
					{ value: 'og', label: __( 'Breit (1200 × 630)', 'einsatzberichte-oo' ) },
					{ value: 'quadrat', label: __( 'Quadrat (1080 × 1080)', 'einsatzberichte-oo' ) },
					{ value: 'story', label: __( 'Hochformat (1080 × 1920)', 'einsatzberichte-oo' ) },
					{ value: 'bildschirm', label: __( 'Bildschirm (1920 × 1080)', 'einsatzberichte-oo' ) }
				] ),
				number( props, 'stunden', __( 'Einsätze der letzten Stunden', 'einsatzberichte-oo' ), 1, 24 ),
				toggle( props, 'unwetter', __( 'Unwetterwarnungen zeigen', 'einsatzberichte-oo' ) ),
				toggle( props, 'zeigeAnzahl', __( 'Anzahl der laufenden Einsätze zeigen', 'einsatzberichte-oo' ) )
			];
		}
	};

	Object.keys( settings ).forEach( function ( name ) {
		wp.blocks.registerBlockType( 'einsatzberichte-oo/' + name, {
			edit: function ( props ) {
				var blockProps = blockEditor.useBlockProps();
				var notice = null;
				if ( ! data.hasUnit && name !== 'laufende-einsaetze' && name !== 'karte' ) {
					notice = el( c.Notice, { status: 'warning', isDismissible: false },
						__( 'Noch keine Feuerwehr gewählt.', 'einsatzberichte-oo' ) + ' ',
						data.settingsUrl ? el( 'a', { href: data.settingsUrl }, __( 'Jetzt unter „EIB-Konfig“ einstellen', 'einsatzberichte-oo' ) ) : null
					);
				}
				return el( 'div', blockProps,
					el( blockEditor.InspectorControls, null,
						el( c.PanelBody, { title: __( 'Einstellungen', 'einsatzberichte-oo' ), initialOpen: true }, settings[ name ]( props ) ),
						el( c.PanelBody, { title: __( 'Darstellung', 'einsatzberichte-oo' ), initialOpen: false }, common( props, name ) )
					),
					notice,
					el( c.Disabled, null,
						el( ServerSideRender, {
							block: 'einsatzberichte-oo/' + name,
							attributes: props.attributes,
							skipBlockSupportAttributes: true
						} )
					)
				);
			},
			save: function () {
				return null;
			}
		} );
	} );
}( window.wp ) );
