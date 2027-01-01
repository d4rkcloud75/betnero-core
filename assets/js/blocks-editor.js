/* Betnero Core: editor dei blocchi (senza build). */
( function ( wp ) {
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var ToggleControl = wp.components.ToggleControl;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var ServerSideRender = wp.serverSideRender;

	function preview( name, attributes ) {
		var ed = wp.data && wp.data.select( 'core/editor' );
		var postId = ed && ed.getCurrentPostId ? ed.getCurrentPostId() : 0;
		return el( 'div', useBlockProps(), el( ServerSideRender, { block: name, attributes: attributes, urlQueryArgs: postId ? { post_id: postId } : {} } ) );
	}

	function set( props, key ) {
		return function ( v ) {
			var o = {};
			o[ key ] = v;
			props.setAttributes( o );
		};
	}

	wp.blocks.registerBlockType( 'betnero/tabella-casino', {
		title: 'Tabella casino',
		icon: 'list-view',
		category: 'betnero',
		description: 'Tabella dei casino (Operatori > Casino), con filtri.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( ToggleControl, { label: 'Mostra i filtri', checked: a.showFilters, onChange: set( props, 'showFilters' ) } ),
						el( ToggleControl, { label: 'Mostra il parere dell\'esperto', checked: a.showParere, onChange: set( props, 'showParere' ) } ),
						el( RangeControl, { label: 'Numero di casino (0 = tutti)', value: a.limit, min: 0, max: 30, onChange: function ( v ) { props.setAttributes( { limit: v || 0 } ); } } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/tabella-casino', a ) )
			];
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'betnero/tabella-scommesse', {
		title: 'Tabella scommesse',
		icon: 'list-view',
		category: 'betnero',
		description: 'Tabella dei bookmaker (Operatori > Bookmaker).',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( ToggleControl, { label: 'Mostra i filtri', checked: a.showFilters, onChange: set( props, 'showFilters' ) } ),
						el( RangeControl, { label: 'Numero di bookmaker (0 = tutti)', value: a.limit, min: 0, max: 30, onChange: function ( v ) { props.setAttributes( { limit: v || 0 } ); } } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/tabella-scommesse', a ) )
			];
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'betnero/toplist', {
		title: 'Toplist compatta',
		icon: 'star-filled',
		category: 'betnero',
		description: 'Le prime posizioni di casino o bookmaker.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( SelectControl, { label: 'Tipo', value: a.type, options: [ { label: 'Casino', value: 'casino' }, { label: 'Scommesse', value: 'scommesse' } ], onChange: set( props, 'type' ) } ),
						el( SelectControl, { label: 'Aspetto', value: a.layout, options: [ { label: 'Nel testo (righe)', value: 'inline' }, { label: 'Sidebar (card)', value: 'side' } ], onChange: set( props, 'layout' ) } ),
						el( RangeControl, { label: 'Numero di operatori', value: a.limit, min: 1, max: 10, onChange: function ( v ) { props.setAttributes( { limit: v || 5 } ); } } ),
						el( TextControl, { label: 'Titolo (vuoto = automatico)', value: a.title, onChange: set( props, 'title' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/toplist', a ) )
			];
		},
		save: function () { return null; }
	} );

	function OperatorSelect( props ) {
		var state = useState( null );
		var ops = state[ 0 ];
		var setOps = state[ 1 ];
		useEffect( function () {
			wp.apiFetch( { path: '/wp/v2/bn-operatori?per_page=100&orderby=title&order=asc&_fields=id,title,bn_tipo' } ).then( setOps ).catch( function () { setOps( [] ); } );
		}, [] );
		var options = [ { label: props.tipo ? '(scegli)' : 'Quello collegato a questa pagina', value: 0 } ];
		( ops || [] ).forEach( function ( o ) {
			if ( props.tipo && ( o.bn_tipo === 'scommesse' ? 'scommesse' : 'casino' ) !== props.tipo ) {
				return;
			}
			options.push( { label: o.title.rendered + ( o.bn_tipo === 'scommesse' ? ' (bookmaker)' : ' (casino)' ), value: o.id } );
		} );
		return el( SelectControl, { label: 'Operatore', value: props.value, options: options, onChange: function ( v ) { props.onChange( parseInt( v, 10 ) || 0 ); } } );
	}

	wp.blocks.registerBlockType( 'betnero/scheda-operatore', {
		title: 'Scheda operatore',
		icon: 'id-alt',
		category: 'betnero',
		description: 'Testata della recensione (logo, bonus, voto, Vai al sito) e testi presi dall\'operatore.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( OperatorSelect, { value: a.operatore, onChange: set( props, 'operatore' ) } ),
						el( SelectControl, { label: 'Cosa mostrare', value: a.parte, options: [
							{ label: 'Testata e testi', value: 'tutto' },
							{ label: 'Solo testata', value: 'testata' },
							{ label: 'Solo testi', value: 'testi' }
						], onChange: set( props, 'parte' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/scheda-operatore', a ) )
			];
		},
		save: function () { return null; }
	} );
	wp.blocks.registerBlockType( 'betnero/single-cta', {
		title: 'Single CTA',
		icon: 'megaphone',
		category: 'betnero',
		description: 'Un operatore con la grafica della classifica: logo, bonus, voto, Vai al sito.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( SelectControl, { label: 'Tipo', value: a.tipo, options: [ { label: 'Casino', value: 'casino' }, { label: 'Scommesse', value: 'scommesse' } ], onChange: function ( v ) { props.setAttributes( { tipo: v, operatore: 0 } ); } } ),
						el( OperatorSelect, { tipo: a.tipo, value: a.operatore, onChange: set( props, 'operatore' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/single-cta', a ) )
			];
		},
		save: function () { return null; }
	} );
	wp.blocks.registerBlockType( 'betnero/classifica', {
		title: 'Classifica a schede',
		icon: 'awards',
		category: 'betnero',
		description: 'Casino e bookmaker in schede, con selettore Casino/Scommesse e filtri.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Testi' },
						el( TextControl, { label: 'Etichetta sopra il titolo', value: a.eyebrow, onChange: set( props, 'eyebrow' ) } ),
						el( TextControl, { label: 'Titolo casino', value: a.titleCasino, onChange: set( props, 'titleCasino' ) } ),
						el( TextControl, { label: 'Titolo scommesse', value: a.titleSport, onChange: set( props, 'titleSport' ) } ),
						el( TextControl, { label: 'Descrizione', value: a.description, onChange: set( props, 'description' ) } )
					),
					el( PanelBody, { title: 'Impostazioni' },
						el( SelectControl, { label: 'Cosa mostrare', value: a.tipi, options: [ { label: 'Casino e scommesse (con selettore)', value: 'entrambi' }, { label: 'Solo casino', value: 'casino' }, { label: 'Solo scommesse', value: 'scommesse' } ], onChange: set( props, 'tipi' ) } ),
						el( ToggleControl, { label: 'Mostra i filtri', checked: a.showFilters, onChange: set( props, 'showFilters' ) } ),
						el( RangeControl, { label: 'Schede compatte: quante visibili prima di "Mostra tutti" (0 = schede normali)', value: a.visibili, min: 0, max: 20, onChange: function ( v ) { props.setAttributes( { visibili: v || 0 } ); } } ),
						el( RangeControl, { label: 'Numero di casino (0 = tutti)', value: a.limitCasino, min: 0, max: 30, onChange: function ( v ) { props.setAttributes( { limitCasino: v || 0 } ); } } ),
						el( RangeControl, { label: 'Numero di bookmaker (0 = tutti)', value: a.limitSport, min: 0, max: 30, onChange: function ( v ) { props.setAttributes( { limitSport: v || 0 } ); } } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/classifica', a ) )
			];
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'betnero/podio', {
		title: 'Podio operatori',
		icon: 'star-filled',
		category: 'betnero',
		description: 'I primi operatori in schede compatte, per la hero.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( SelectControl, { label: 'Tipo', value: a.type, options: [ { label: 'Casino', value: 'casino' }, { label: 'Scommesse', value: 'scommesse' } ], onChange: set( props, 'type' ) } ),
						el( RangeControl, { label: 'Quanti operatori', value: a.limit, min: 1, max: 5, onChange: function ( v ) { props.setAttributes( { limit: v || 3 } ); } } ),
						el( TextControl, { label: 'Titolo (vuoto = "Podio casinò di" + mese)', value: a.title, onChange: set( props, 'title' ) } ),
						el( SelectControl, { label: 'Colore di titolo e note', value: a.testi || 'chiari', options: [ { label: 'Bianchi (hero con sfondo blu)', value: 'chiari' }, { label: 'Scuri (dentro il testo)', value: 'scuri' } ], onChange: set( props, 'testi' ) } )
					)
				),
				el( 'div', { key: 'p', style: { background: 'scuri' === a.testi ? '#fff' : '#3C95D1', padding: '12px', borderRadius: '12px' } }, preview( 'betnero/podio', a ) )
			];
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'betnero/numeri', {
		title: 'Numeri del sito',
		icon: 'chart-bar',
		category: 'betnero',
		description: 'Operatori, recensioni, pronostici e guide: contati in automatico.',
		edit: function ( props ) {
			return el( 'div', { style: { background: '#3C95D1', padding: '12px', borderRadius: '12px' } }, preview( 'betnero/numeri', props.attributes ) );
		},
		save: function () { return null; }
	} );
	/* 0.6.0: quote da odds-api.io (partita e pronostico nel riquadro "Quote del pronostico"). */
	wp.blocks.registerBlockType( 'betnero/quota-pronostico', {
		title: 'Quota del pronostico',
		icon: 'money-alt',
		category: 'betnero',
		description: 'Il pronostico con la quota migliore tra i bookmaker e il pulsante Vai al sito.',
		edit: function ( props ) {
			return el( 'div', {}, preview( 'betnero/quota-pronostico', props.attributes ) );
		},
		save: function () { return null; }
	} );

	wp.blocks.registerBlockType( 'betnero/confronto-quote', {
		title: 'Confronto quote',
		icon: 'editor-table',
		category: 'betnero',
		description: 'Le quote dei bookmaker per la partita del pronostico, con la migliore evidenziata.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( SelectControl, { label: 'Mercato', value: a.mercato, options: [
							{ label: 'Quello del pronostico', value: 'auto' },
							{ label: 'Esito finale 1X2', value: '1x2' },
							{ label: 'Doppia chance', value: 'dc' },
							{ label: 'Under/Over 2,5', value: 'uo' },
							{ label: 'Goal/No Goal', value: 'gg' }
						], onChange: set( props, 'mercato' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/confronto-quote', a ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.7.0: Tabella partite (quote 1X2 migliori di piu' partite). */
	function TabellaControls( props ) {
		var a = props.attributes;
		var st = useState( null );
		var data = st[ 0 ];
		var setData = st[ 1 ];
		var qs = useState( '' );
		var q = qs[ 0 ];
		var setQ = qs[ 1 ];
		useEffect( function () {
			wp.apiFetch( { path: '/betnero/v1/quote/partite' } ).then( setData ).catch( function () { setData( { campionati: {}, partite: [] } ); } );
		}, [] );
		var camp = [ { label: 'Scegli...', value: '' }, { label: 'Tutto il calcio (i prossimi a giocarsi)', value: 'calcio' }, { label: 'Tutto il tennis', value: 'tennis' }, { label: 'Tutto il basket', value: 'basket' }, { label: 'Tutta la pallavolo', value: 'pallavolo' }, { label: 'Tutti gli sport', value: 'tutti' } ];
		Object.keys( ( data && data.campionati ) || {} ).forEach( function ( k ) {
			camp.push( { label: data.campionati[ k ], value: k } );
		} );
		var sel = a.partite || [];
		var lista = ( ( data && data.partite ) || [] ).filter( function ( p ) {
			var t = ( p.label + ' ' + p.lega ).toLowerCase();
			return sel.indexOf( p.id ) > -1 || ! q || t.indexOf( q.toLowerCase() ) > -1;
		} ).slice( 0, 80 );
		var CheckboxControl = wp.components.CheckboxControl;
		return el( PanelBody, { title: 'Partite' },
			el( SelectControl, { label: 'Scelta delle partite', value: a.modo, options: [ { label: 'Automatica: campionato e giorni', value: 'auto' }, { label: 'A mano: spunta le partite', value: 'manuale' } ], onChange: set( props, 'modo' ) } ),
			a.modo === 'auto' ? [
				el( SelectControl, { key: 'c', label: 'Campionato', value: ( a.campionato || '' ).indexOf( ',' ) > -1 ? '' : a.campionato, options: camp, onChange: set( props, 'campionato' ) } ),
				el( TextControl, { key: 'cm', label: 'Oppure più campionati (slug separati da virgola)', help: 'Es. italy-serie-a,international-clubs-uefa-champions-league', value: a.campionato, onChange: set( props, 'campionato' ) } ),
				el( RangeControl, { key: 'lm', label: 'Numero massimo di partite (0 = tutte)', value: a.limite || 0, min: 0, max: 60, onChange: function ( v ) { props.setAttributes( { limite: v || 0 } ); } } ),
				el( RangeControl, { key: 'g', label: 'Prossimi giorni', value: a.giorni, min: 1, max: 14, onChange: function ( v ) { props.setAttributes( { giorni: v || 7 } ); } } )
			] : [
				el( TextControl, { key: 's', label: 'Cerca squadra o campionato', value: q, onChange: setQ } ),
				el( 'div', { key: 'l', style: { maxHeight: '320px', overflow: 'auto' } }, data ? lista.map( function ( p ) {
					return el( CheckboxControl, { key: p.id, label: p.label, help: p.lega, checked: sel.indexOf( p.id ) > -1, onChange: function ( on ) {
						var n = sel.filter( function ( x ) { return x !== p.id; } );
						if ( on ) { n.push( p.id ); }
						props.setAttributes( { partite: n } );
					} } );
				} ) : 'Caricamento...' ),
				el( 'p', { key: 'n', style: { fontSize: '12px', color: '#757575' } }, sel.length + ' partite scelte' )
			],
			el( ToggleControl, { label: 'Mostra i risultati delle ultime 24 ore', checked: a.risultati, onChange: set( props, 'risultati' ) } ),
			el( TextControl, { label: 'Titolo (vuoto = automatico)', value: a.titolo, onChange: set( props, 'titolo' ) } )
		);
	}

	wp.blocks.registerBlockType( 'betnero/tabella-partite', {
		title: 'Tabella partite',
		icon: 'calendar-alt',
		category: 'betnero',
		description: 'Piu\' partite con le quote 1X2 migliori tra i bookmaker: per campionato o scelte a mano.',
		edit: function ( props ) {
			return [
				el( InspectorControls, { key: 'i' }, el( TabellaControls, props ) ),
				el( 'div', { key: 'p' }, preview( 'betnero/tabella-partite', props.attributes ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.8.0: Quote maggiorate (inserite in Operatori > Quote maggiorate, spariscono alla scadenza). */
	wp.blocks.registerBlockType( 'betnero/quote-maggiorate', {
		title: 'Quote maggiorate',
		icon: 'chart-line',
		category: 'betnero',
		description: 'Le quote maggiorate ancora valide, con il pulsante per giocarle. Alla scadenza spariscono da sole.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( SelectControl, { label: 'Quali offerte', value: a.quali, options: [ { label: 'Tutte quelle valide', value: 'tutte' }, { label: 'Solo quelle della partita del pronostico', value: 'pronostico' } ], onChange: set( props, 'quali' ) } ),
						el( RangeControl, { label: 'Numero massimo', value: a.limite, min: 1, max: 30, onChange: function ( v ) { props.setAttributes( { limite: v || 10 } ); } } ),
						el( TextControl, { label: 'Titolo (vuoto = automatico)', value: a.titolo, onChange: set( props, 'titolo' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/quote-maggiorate', a ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.9.0: Quote piu' alte (quote normali sopra la media dei bookmaker, calcolate da sole). */
	wp.blocks.registerBlockType( 'betnero/quote-top', {
		title: 'Quote più alte',
		icon: 'arrow-up-alt',
		category: 'betnero',
		description: 'Le partite in cui uno dei nostri bookmaker paga molto più della media degli altri. Si aggiorna da solo.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( RangeControl, { label: 'Partite dei prossimi giorni', value: a.giorni, min: 1, max: 7, onChange: function ( v ) { props.setAttributes( { giorni: v || 2 } ); } } ),
						el( RangeControl, { label: 'Quante quote mostrare', value: a.limite, min: 1, max: 15, onChange: function ( v ) { props.setAttributes( { limite: v || 5 } ); } } ),
						el( RangeControl, { label: 'Almeno quanto sopra la media (%)', value: a.soglia, min: 1, max: 30, onChange: function ( v ) { props.setAttributes( { soglia: v || 5 } ); } } ),
						el( TextControl, { label: 'Solo un campionato (slug, vuoto = tutti)', value: a.campionato, onChange: set( props, 'campionato' ) } ),
						el( TextControl, { label: 'Titolo (vuoto = automatico)', value: a.titolo, onChange: set( props, 'titolo' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/quote-top', a ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.9.121: Radar quote. */
	wp.blocks.registerBlockType( 'betnero/radar', {
		title: 'Radar quote',
		icon: 'chart-line',
		category: 'betnero',
		description: 'Le partite di un campionato (o di tutti) con calo delle quote dall\'apertura, quota reale senza margine, valore e bookmaker in ritardo. Si aggiorna da solo.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( TextControl, { label: 'Campionato (slug, es. italy-serie-a, italy-serie-b; "tutti" = tutti i campionati del Radar insieme)', value: a.campionato, onChange: set( props, 'campionato' ) } ),
						el( RangeControl, { label: 'Quante partite mostrare', value: a.limite, min: 1, max: 30, onChange: function ( v ) { props.setAttributes( { limite: v || 8 } ); } } ),
						el( TextControl, { label: 'Titolo (vuoto = automatico)', value: a.titolo, onChange: set( props, 'titolo' ) } ),
						el( ToggleControl, { label: 'Versione compatta (solo 1X2, senza titolo e filtri)', checked: !! a.compatto, onChange: set( props, 'compatto' ) } ),
						el( ToggleControl, { label: 'Domande frequenti sul Radar (anche nei dati strutturati)', checked: false !== a.faq, onChange: set( props, 'faq' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/radar', a ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.9.4: Classifica campionato (API-Football, Operatori > Dati calcio). */
	wp.blocks.registerBlockType( 'betnero/classifica-campionato', {
		title: 'Classifica campionato',
		icon: 'editor-ol',
		category: 'betnero',
		description: 'La classifica del campionato con stemmi, forma e zone. Dati di API-Football, aggiornati due volte al giorno.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( TextControl, { label: 'Id del campionato su API-Football (Serie A = 135)', type: 'number', value: a.campionato, onChange: function ( v ) { props.setAttributes( { campionato: parseInt( v, 10 ) || 135 } ); } } ),
						el( TextControl, { label: 'Titolo (vuoto = automatico)', value: a.titolo, onChange: set( props, 'titolo' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/classifica-campionato', a ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.9.5: pagina partita e blocchi del design Quote v3. */
	wp.blocks.registerBlockType( 'betnero/pagina-partita', {
		title: 'Pagina partita',
		icon: 'tickets-alt',
		category: 'betnero',
		description: 'Va nella pagina con slug "quote-partita": mostra testata, filtri e tutti i mercati della partita aperta da /quote-partita/<id>-<squadre>/. Nell\'editor si vede la prossima partita con quote.',
		edit: function ( props ) { return preview( 'betnero/pagina-partita', props.attributes ); },
		save: function () { return null; }
	} );
	wp.blocks.registerBlockType( 'betnero/bonus-laterale', {
		title: 'Migliori bonus (colonna laterale)',
		icon: 'awards',
		category: 'betnero',
		description: 'Toplist scura per la colonna laterale: logo, bonus, voto e "Prendi il bonus".',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( SelectControl, { label: 'Operatori', value: a.tipo, options: [ { label: 'Bookmaker', value: 'scommesse' }, { label: 'Casinò', value: 'casino' } ], onChange: set( props, 'tipo' ) } ),
						el( RangeControl, { label: 'Quanti', value: a.limite, min: 1, max: 20, onChange: function ( v ) { props.setAttributes( { limite: v || 10 } ); } } ),
						el( TextControl, { label: 'Titolo (vuoto = automatico)', value: a.titolo, onChange: set( props, 'titolo' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/bonus-laterale', a ) )
			];
		},
		save: function () { return null; }
	} );
	wp.blocks.registerBlockType( 'betnero/partite-evidenza', {
		title: 'Partite in evidenza',
		icon: 'star-filled',
		category: 'betnero',
		description: 'Le prossime partite che hanno un pronostico pubblicato, con le quote 1X2 migliori.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( RangeControl, { label: 'Quante partite', value: a.limite, min: 1, max: 6, onChange: function ( v ) { props.setAttributes( { limite: v || 3 } ); } } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/partite-evidenza', a ) )
			];
		},
		save: function () { return null; }
	} );
	wp.blocks.registerBlockType( 'betnero/ultimi-pronostici', {
		title: 'Ultimi pronostici',
		icon: 'list-view',
		category: 'betnero',
		description: 'Gli ultimi articoli di una categoria (di solito "pronostici").',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( TextControl, { label: 'Categoria (slug)', value: a.categoria, onChange: set( props, 'categoria' ) } ),
						el( RangeControl, { label: 'Quanti articoli', value: a.limite, min: 1, max: 10, onChange: function ( v ) { props.setAttributes( { limite: v || 5 } ); } } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/ultimi-pronostici', a ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.9.10: testata della pagina Quote campionato (design v3). */
	wp.blocks.registerBlockType( 'betnero/quote-campionato', {
		title: 'Quote campionato',
		icon: 'tickets-alt',
		category: 'betnero',
		description: 'Titolo della pagina e schede Partite, Risultati e Classifica di un campionato.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( TextControl, { label: 'Campionato delle quote (slug di odds-api.io)', value: a.campionato, onChange: set( props, 'campionato' ) } ),
						el( TextControl, { label: 'Id della classifica su API-Football (Serie A = 135, 0 = nessuna)', type: 'number', value: a.classifica, onChange: function ( v ) { props.setAttributes( { classifica: parseInt( v, 10 ) || 0 } ); } } ),
						el( RangeControl, { label: 'Partite dei prossimi giorni', value: a.giorni, min: 1, max: 14, onChange: function ( v ) { props.setAttributes( { giorni: v || 7 } ); } } ),
						el( TextControl, { label: 'Titolo (vuoto = "Quote" + campionato)', value: a.titolo, onChange: set( props, 'titolo' ) } ),
						el( ToggleControl, { label: 'Pagina completa (colonna laterale, bonus, quote maggiorate e più alte, FAQ)', checked: a.completa, onChange: set( props, 'completa' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/quote-campionato', a ) ),
				// 0.9.64: il testo della pagina va qui dentro: sul sito finisce nella colonna principale, prima delle FAQ.
				el( 'div', { key: 't', style: { border: '1px dashed #8C8F94', padding: '12px', marginTop: '12px' } },
					el( 'p', { style: { margin: '0 0 8px', fontSize: '12px', color: '#50575E' } }, 'Testo della pagina (va nella colonna principale, prima delle domande frequenti):' ),
					el( wp.blockEditor.InnerBlocks, null )
				)
			];
		},
		save: function () { return el( wp.blockEditor.InnerBlocks.Content ); }
	} );
	/* 0.9.28: tabella comparativa dei bonus multipla (dati da Operatori > Bonus multipla). */
	wp.blocks.registerBlockType( 'betnero/tabella-bonus-multiple', {
		title: 'Tabella bonus multiple',
		icon: 'editor-table',
		category: 'betnero',
		description: 'I bookmaker con il bonus multipla: eventi minimi, quota minima, bonus iniziale e massimo. Si compila in Operatori > Bonus multipla.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( TextControl, { label: 'Titolo (vuoto = nessuna testata)', value: a.titolo, onChange: set( props, 'titolo' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/tabella-bonus-multiple', a ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.9.30: Marcatori (quota "segna in qualsiasi momento" di un bookmaker, dal mercato Anytime Goalscorer). */
	function MarcatoriControls( props ) {
		var a = props.attributes;
		var st = useState( null );
		var books = st[ 0 ];
		var setBooks = st[ 1 ];
		useEffect( function () {
			wp.apiFetch( { path: '/betnero/v1/quote/bookmakers' } ).then( setBooks ).catch( function () { setBooks( [] ); } );
		}, [] );
		var opts = [ { label: 'Eurobet (o il primo bookmaker con le quote)', value: '' } ];
		( books || [] ).forEach( function ( b ) {
			opts.push( { label: b.label, value: b.value } );
		} );
		return el( PanelBody, { title: 'Impostazioni' },
			el( SelectControl, { label: 'Bookmaker delle quote', value: a.bookmaker, options: opts, onChange: set( props, 'bookmaker' ) } ),
			el( TextControl, { label: 'Campionato delle quote (slug di odds-api.io, vuoto = tutti)', value: a.campionato, onChange: set( props, 'campionato' ) } ),
			el( RangeControl, { label: 'Prossimi giorni', value: a.giorni, min: 1, max: 14, onChange: function ( v ) { props.setAttributes( { giorni: v || 7 } ); } } ),
			el( RangeControl, { label: 'Quanti giocatori in tutto', value: a.limite, min: 1, max: 30, onChange: function ( v ) { props.setAttributes( { limite: v || 5 } ); } } ),
			el( TextControl, { label: 'Titolo (vuoto = Marcatori e bookmaker)', value: a.titolo, onChange: set( props, 'titolo' ) } )
		);
	}
	wp.blocks.registerBlockType( 'betnero/marcatori', {
		title: 'Marcatori',
		icon: 'groups',
		category: 'betnero',
		description: 'I giocatori con la quota "segna in qualsiasi momento" di un bookmaker, per le prossime partite.',
		edit: function ( props ) {
			return [
				el( InspectorControls, { key: 'i' }, el( MarcatoriControls, props ) ),
				el( 'div', { key: 'p' }, preview( 'betnero/marcatori', props.attributes ) )
			];
		},
		save: function () { return null; }
	} );
	/* 0.9.30: Quote maggiorate e più alte insieme, in un box solo con la testata verde. */
	wp.blocks.registerBlockType( 'betnero/quote-verdi', {
		title: 'Quote maggiorate e più alte',
		icon: 'chart-bar',
		category: 'betnero',
		description: 'Le quote maggiorate valide e le quote normali sopra la media dei bookmaker, in un box solo.',
		edit: function ( props ) {
			var a = props.attributes;
			return [
				el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: 'Impostazioni' },
						el( RangeControl, { label: 'Partite dei prossimi giorni', value: a.giorni, min: 1, max: 7, onChange: function ( v ) { props.setAttributes( { giorni: v || 7 } ); } } ),
						el( RangeControl, { label: 'Quante offerte e quote mostrare', value: a.limite, min: 1, max: 15, onChange: function ( v ) { props.setAttributes( { limite: v || 5 } ); } } ),
						el( TextControl, { label: 'Solo un campionato (slug, vuoto = tutti)', value: a.campionato, onChange: set( props, 'campionato' ) } ),
						el( TextControl, { label: 'Titolo (vuoto = Quote maggiorate e quote più alte)', value: a.titolo, onChange: set( props, 'titolo' ) } )
					)
				),
				el( 'div', { key: 'p' }, preview( 'betnero/quote-verdi', a ) )
			];
		},
		save: function () { return null; }
	} );
} )( window.wp );
