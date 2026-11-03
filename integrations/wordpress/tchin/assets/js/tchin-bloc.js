/**
 * Le bloc « Paiement Tchin » dans l'éditeur : ses réglages à droite (titre, montant fixe ou libre, bornes, texte du
 * bouton, message après le paiement), l'aperçu rendu par le serveur au milieu. Écrit sans outil de construction.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}
	var h = wp.element.createElement;
	var ui = wp.components;
	var editeur = wp.blockEditor || wp.editor;
	var Apercu = wp.serverSideRender;

	var icone = h(
		'svg',
		{ viewBox: '0 0 24 24', width: 24, height: 24 },
		h( 'path', { fill: '#E17A21', d: 'M12 3c5 0 9 1.6 9 3.6v2.1c0 2-4 3.6-9 3.6S3 10.7 3 8.7V6.6C3 4.6 7 3 12 3zm-9 9.5c1.6 1.4 5 2.3 9 2.3s7.4-.9 9-2.3v2.3c0 2-4 3.6-9 3.6s-9-1.6-9-3.6v-2.3z' } )
	);

	wp.blocks.registerBlockType( 'tchin/paiement', {
		apiVersion: 3,
		title: 'Paiement Tchin',
		description: 'Un bouton de paiement : Mobile Money, crypto ou compte Tchin, dans la feuille Tchin.',
		category: 'widgets',
		icon: icone,
		keywords: [ 'paiement', 'mobile money', 'don', 'tchin' ],
		supports: { html: false },
		attributes: {
			titre: { type: 'string', default: 'Paiement' },
			description: { type: 'string', default: '' },
			montant: { type: 'number', default: 5000 },
			libre: { type: 'boolean', default: false },
			min: { type: 'number', default: 500 },
			max: { type: 'number', default: 500000 },
			bouton: { type: 'string', default: '' },
			merci: { type: 'string', default: '' },
		},
		edit: function ( props ) {
			var a = props.attributes;
			var poser = function ( cle ) {
				return function ( v ) {
					var o = {};
					o[ cle ] = v;
					props.setAttributes( o );
				};
			};
			var nombre = function ( cle ) {
				return function ( v ) {
					var o = {};
					o[ cle ] = parseInt( v, 10 ) || 0;
					props.setAttributes( o );
				};
			};
			var montants = a.libre
				? [
						h( ui.TextControl, { key: 'm', label: 'Montant proposé (F CFA)', type: 'number', value: a.montant, onChange: nombre( 'montant' ) } ),
						h( ui.TextControl, { key: 'n', label: 'Minimum (F CFA)', type: 'number', value: a.min, onChange: nombre( 'min' ) } ),
						h( ui.TextControl, { key: 'x', label: 'Maximum (F CFA)', type: 'number', value: a.max, onChange: nombre( 'max' ) } ),
				  ]
				: [ h( ui.TextControl, { key: 'm', label: 'Montant (F CFA)', type: 'number', value: a.montant, onChange: nombre( 'montant' ) } ) ];
			var proprietes = editeur && editeur.useBlockProps ? editeur.useBlockProps() : {};
			return h(
				'div',
				proprietes,
				h(
					editeur.InspectorControls,
					null,
					h(
						ui.PanelBody,
						{ title: 'Le paiement', initialOpen: true },
						h( ui.TextControl, { label: 'Titre', value: a.titre, onChange: poser( 'titre' ) } ),
						h( ui.TextareaControl, { label: 'Description', value: a.description, onChange: poser( 'description' ) } ),
						h( ui.ToggleControl, { label: 'Montant libre (un don, par exemple)', checked: !! a.libre, onChange: poser( 'libre' ) } ),
						montants,
						h( ui.TextControl, { label: 'Texte du bouton (facultatif)', value: a.bouton, onChange: poser( 'bouton' ) } ),
						h( ui.TextControl, { label: 'Message après le paiement (facultatif)', value: a.merci, onChange: poser( 'merci' ) } )
					)
				),
				Apercu ? h( Apercu, { block: 'tchin/paiement', attributes: a } ) : h( 'p', null, 'Paiement Tchin' )
			);
		},
		save: function () {
			return null; // rendu par le serveur : le montant y est signé
		},
	} );
} )( window.wp );
