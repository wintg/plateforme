/**
 * La page de paiement de la boutique : la feuille Tchin s'ouvre toute seule, par-dessus. Quand elle dit « payé »,
 * la page demande au serveur de la boutique de vérifier CHEZ TCHIN (jamais sur la seule parole du navigateur), puis
 * va à la page de remerciement. Sans réponse tout de suite (Mobile Money à valider), elle réessaie quelques fois.
 */
( function () {
	'use strict';

	var cfg = window.tchinPaiement;
	var boite = document.querySelector( '[data-tchin-paiement]' );
	if ( ! cfg || ! boite ) {
		return;
	}
	var texte = boite.querySelector( '[data-tchin-texte]' );
	var bouton = boite.querySelector( '[data-tchin-payer]' );
	var essais = 0;
	var minuterie = null;
	var fini = false;

	function dire( t ) {
		if ( texte ) {
			texte.textContent = t;
		}
	}

	// leger : la boutique regarde seulement sa commande (le webhook l'a peut-être déjà validée), sans appeler Tchin.
	function demander( leger ) {
		var corps = new FormData();
		corps.append( 'action', 'tchin_confirmer' );
		corps.append( 'commande', String( cfg.commande ) );
		corps.append( 'cle', cfg.cle );
		corps.append( 'jeton', cfg.jeton );
		if ( leger ) {
			corps.append( 'leger', '1' );
		}
		return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: corps } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				if ( ! fini && r && r.success && r.data && r.data.payee && r.data.redirect ) {
					fini = true;
					clearInterval( veille );
					window.location.href = r.data.redirect;
				}
				return fini;
			} );
	}

	function verifier() {
		if ( fini ) {
			return;
		}
		demander( false )
			.then( function ( paye ) {
				if ( ! paye ) {
					relancer();
				}
			} )
			.catch( relancer );
	}

	// Feuille ouverte : toutes les 6 s, un coup d'œil à la commande, pendant 15 minutes au plus.
	var veille = null;
	function veiller() {
		var debut = Date.now();
		clearInterval( veille );
		veille = setInterval( function () {
			if ( fini || Date.now() - debut > 15 * 60 * 1000 ) {
				clearInterval( veille );
				return;
			}
			demander( true ).catch( function () {} );
		}, 6000 );
	}

	// 3 s, puis de plus en plus espacé ; au-delà de 2 minutes, le webhook et la vérification de la boutique prennent le relais.
	function relancer() {
		essais++;
		if ( essais > 20 ) {
			dire( cfg.textes.long );
			return;
		}
		clearTimeout( minuterie );
		minuterie = setTimeout( verifier, essais < 10 ? 3000 : 8000 );
	}

	function ouvrir() {
		if ( ! window.TchinPay ) {
			dire( cfg.textes.erreur );
			return;
		}
		bouton.hidden = true;
		veiller();
		window.TchinPay.open( {
			token: cfg.token,
			apparence: cfg.apparence || {}, // les couleurs et le logo choisis dans les réglages
			onSuccess: function () {
				dire( cfg.textes.verifie );
				essais = 0;
				verifier();
			},
			onPending: function () {
				dire( cfg.textes.attente );
				essais = 0;
				relancer();
			},
			onFailed: function () {
				dire( cfg.textes.refuse );
			},
			onClose: function ( r ) {
				if ( r && 'success' === r.reason ) {
					return;
				}
				if ( ! fini ) {
					bouton.hidden = false;
					dire( cfg.textes.ferme );
					// Le client a pu valider sur son téléphone puis fermer : on regarde quand même.
					essais = 0;
					verifier();
				}
			},
		} );
	}

	bouton.addEventListener( 'click', ouvrir );
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ouvrir );
	} else {
		ouvrir();
	}
} )();
