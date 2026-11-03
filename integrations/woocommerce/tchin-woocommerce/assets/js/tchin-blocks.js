/**
 * Tchin dans la page de commande en blocs : le nom, les logos et la description. Écrit sans outil de construction
 * (window.wc, window.wp), pour marcher tel quel sur toutes les boutiques.
 */
( function () {
	'use strict';

	if ( ! window.wc || ! window.wc.wcBlocksRegistry || ! window.wc.wcSettings || ! window.wp || ! window.wp.element ) {
		return;
	}
	var h = window.wp.element.createElement;
	var decoder = window.wp.htmlEntities ? window.wp.htmlEntities.decodeEntities : function ( t ) {
		return t;
	};
	var s = window.wc.wcSettings.getSetting( 'tchin_data', {} );
	var titre = decoder( s.title || 'Tchin' );

	/*
	 * Le logo complet de Tchin à la place du nom (orange, noir ou à la couleur d'accent, construit par le serveur) ;
	 * le nom reste lu par les lecteurs d'écran. Logo masqué dans les réglages : le nom s'affiche.
	 */
	var sansLogo = 'aucun' === s.logo || ! s.logoHtml;
	function Libelle() {
		return h(
			'span',
			{ className: 'tchin-wc-libelle' },
			sansLogo ? null : h( 'span', { className: 'tchin-wc-libelle__image', dangerouslySetInnerHTML: { __html: s.logoHtml } } ),
			h( 'span', { className: sansLogo ? 'tchin-wc-libelle__nom' : 'tchin-wc-cache' }, titre ),
			h(
				'span',
				{ className: 'tchin-wc-logos' },
				( s.logos || [] ).map( function ( l ) {
					return h( 'img', { key: l.nom, src: l.src, alt: l.nom, width: 24, height: 24 } );
				} )
			)
		);
	}

	function Contenu() {
		return h(
			'div',
			{ className: 'tchin-wc-description' },
			s.test ? h( 'p', { className: 'tchin-wc-description__test' }, decoder( s.texteTest || '' ) ) : null,
			h( 'p', null, decoder( s.description || '' ) )
		);
	}

	window.wc.wcBlocksRegistry.registerPaymentMethod( {
		name: 'tchin',
		label: h( Libelle ),
		content: h( Contenu ),
		edit: h( Contenu ),
		canMakePayment: function () {
			return true;
		},
		ariaLabel: titre,
		supports: { features: s.supports || [ 'products' ] },
	} );
} )();
