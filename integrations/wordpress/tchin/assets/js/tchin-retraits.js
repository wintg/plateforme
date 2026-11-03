/**
 * Le tableau de bord du vendeur (Dokan, WCFM) : « Recevoir mon argent » ouvre la feuille Tchin (TchinPay.receive),
 * aux couleurs de la boutique. Le vendeur y choisit son numéro Mobile Money ou son adresse crypto.
 */
( function () {
	'use strict';

	var cfg = window.tchinRetraits || {};
	document.querySelectorAll( '[data-tchin-recevoir]' ).forEach( function ( bouton ) {
		bouton.addEventListener( 'click', function () {
			if ( ! window.TchinPay ) {
				return;
			}
			window.TchinPay.receive( {
				token: bouton.getAttribute( 'data-tchin-recevoir' ),
				apparence: cfg.apparence || {},
				onSuccess: function () {
					bouton.disabled = true;
				},
				onClose: function ( r ) {
					if ( r && 'success' === r.reason ) {
						window.location.reload();
					}
				},
			} );
		} );
	} );
} )();
