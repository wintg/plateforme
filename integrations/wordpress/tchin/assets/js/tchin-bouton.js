/**
 * Le bouton de paiement Tchin : le serveur du site crée le paiement (ses réglages signés), la feuille Tchin s'ouvre
 * par-dessus la page, puis la page demande au site si le paiement est reçu (relu chez Tchin, jamais sur la seule
 * parole du navigateur). Aucune boîte de dialogue du navigateur.
 */
( function () {
	'use strict';

	var cfg = window.tchinBoutons || {};
	var t = cfg.textes || {};

	function dire( boite, texte ) {
		var p = boite.querySelector( '[data-tchin-texte]' );
		if ( p ) {
			p.textContent = texte || '';
		}
	}

	function merci( boite ) {
		boite.classList.add( 'tchin-bouton--paye' );
		var bouton = boite.querySelector( '[data-tchin-payer]' );
		if ( bouton ) {
			bouton.hidden = true;
		}
		dire( boite, boite.getAttribute( 'data-merci' ) || '' );
	}

	// Demande l'état au site : 3 s, puis de plus en plus espacé ; au-delà, le webhook prend le relais.
	function suivre( boite, token, essais ) {
		essais = essais || 0;
		fetch( cfg.rest + 'paiement/' + encodeURIComponent( token ), { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				if ( r && 'completed' === r.statut ) {
					merci( boite );
				} else if ( essais < 20 ) {
					setTimeout( function () {
						suivre( boite, token, essais + 1 );
					}, essais < 10 ? 3000 : 8000 );
				}
			} )
			.catch( function () {
				if ( essais < 20 ) {
					setTimeout( function () {
						suivre( boite, token, essais + 1 );
					}, 8000 );
				}
			} );
	}

	function payer( boite ) {
		var bouton = boite.querySelector( '[data-tchin-payer]' );
		var champ = boite.querySelector( '[data-tchin-montant]' );
		var corps = { c: boite.getAttribute( 'data-c' ), s: boite.getAttribute( 'data-s' ) };
		if ( champ ) {
			var m = parseInt( champ.value, 10 );
			if ( ! m || m < parseInt( champ.min, 10 ) || m > parseInt( champ.max, 10 ) ) {
				dire( boite, t.montant );
				champ.focus();
				return;
			}
			corps.montant = m;
		}
		if ( ! window.TchinPay ) {
			dire( boite, t.erreur );
			return;
		}
		bouton.disabled = true;
		dire( boite, t.creation );
		fetch( cfg.rest + 'paiement', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
			body: JSON.stringify( corps ),
		} )
			.then( function ( r ) {
				return r.json().then( function ( j ) {
					return { ok: r.ok, j: j };
				} );
			} )
			.then( function ( r ) {
				bouton.disabled = false;
				if ( ! r.ok || ! r.j || ! r.j.token ) {
					dire( boite, ( r.j && r.j.message ) || t.erreur );
					return;
				}
				var token = r.j.token;
				dire( boite, '' );
				window.TchinPay.open( {
					token: token,
					apparence: cfg.apparence || {},
					onSuccess: function () {
						dire( boite, t.verifie );
						suivre( boite, token );
					},
					onPending: function () {
						dire( boite, t.attente );
						suivre( boite, token );
					},
					onClose: function ( x ) {
						if ( x && 'success' === x.reason ) {
							return;
						}
						dire( boite, t.ferme );
						suivre( boite, token, 15 ); // un dernier coup d'œil : le client a pu valider sur son téléphone
					},
				} );
			} )
			.catch( function () {
				bouton.disabled = false;
				dire( boite, t.erreur );
			} );
	}

	document.querySelectorAll( '[data-tchin-bouton]' ).forEach( function ( boite ) {
		var bouton = boite.querySelector( '[data-tchin-payer]' );
		if ( bouton ) {
			bouton.addEventListener( 'click', function () {
				payer( boite );
			} );
		}
	} );
} )();
