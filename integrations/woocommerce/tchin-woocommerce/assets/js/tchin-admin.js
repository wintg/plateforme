/**
 * La page des réglages de Tchin : le sélecteur de couleur maison (saturation, teinte, code, nuancier), l'aperçu de la
 * feuille en direct, « Modifications non enregistrées », copier l'adresse du webhook, tester les clés (appel AJAX
 * protégé par un jeton WordPress). Aucune boîte de dialogue du navigateur.
 */
( function () {
	'use strict';

	var cfg = window.tchinAdmin || {};
	var racine = document.querySelector( '[data-tchin-reglages]' );
	if ( ! racine ) {
		return;
	}

	// ------------------------------------------------------------------ les couleurs

	function hex( v ) {
		v = String( v || '' ).trim().replace( /^#/, '' );
		return /^[0-9a-f]{6}$/i.test( v ) ? '#' + v.toUpperCase() : '';
	}
	function rvb( h ) {
		return [ 0, 2, 4 ].map( function ( i ) {
			return parseInt( h.slice( 1 + i, 3 + i ), 16 );
		} );
	}
	function versHex( c ) {
		return '#' + c.map( function ( v ) {
			return ( '0' + Math.round( v ).toString( 16 ) ).slice( -2 );
		} ).join( '' ).toUpperCase();
	}
	// Le texte lisible posé sur une couleur : encre ou crème, celui qui contraste le plus (comme la feuille Tchin).
	function surCouleur( h ) {
		var l = rvb( h ).reduce( function ( s, v, i ) {
			v /= 255;
			return s + [ 0.2126, 0.7152, 0.0722 ][ i ] * ( v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 ) );
		}, 0 );
		return ( l + 0.05 ) / 0.058 > 0.98 / ( l + 0.05 ) ? '#161616' : '#FDF6EC';
	}
	function versTsv( h ) {
		var c = rvb( h ).map( function ( v ) {
			return v / 255;
		} );
		var max = Math.max.apply( null, c ), min = Math.min.apply( null, c ), d = max - min, t = 0;
		if ( d ) {
			if ( max === c[ 0 ] ) {
				t = ( ( c[ 1 ] - c[ 2 ] ) / d ) % 6;
			} else if ( max === c[ 1 ] ) {
				t = ( c[ 2 ] - c[ 0 ] ) / d + 2;
			} else {
				t = ( c[ 0 ] - c[ 1 ] ) / d + 4;
			}
		}
		return { t: ( t * 60 + 360 ) % 360, s: max ? d / max : 0, v: max };
	}
	function depuisTsv( t, s, v ) {
		var f = function ( n ) {
			var k = ( n + t / 60 ) % 6;
			return 255 * ( v - v * s * Math.max( 0, Math.min( k, 4 - k, 1 ) ) );
		};
		return versHex( [ f( 5 ), f( 3 ), f( 1 ) ] );
	}

	// ------------------------------------------------------------------ l'aperçu

	var apercu = racine.querySelector( '[data-tchin-apercu]' );
	function valeur( cle ) {
		var champ = racine.querySelector( '[data-tchin-couleur-valeur][data-cle="' + cle + '"]' );
		return champ ? hex( champ.value ) : '';
	}
	function logoChoisi() {
		var r = racine.querySelector( 'input[name$="_logo"]:checked' );
		return r ? r.value : 'orange';
	}
	function peindre() {
		var c = valeur( 'couleur' ) || '#161616';
		var a = valeur( 'accent' ) || '#E17A21';
		var p = valeur( 'panneau' ) || c;
		racine.style.setProperty( '--tchin-r-accent', a );
		if ( ! apercu ) {
			return;
		}
		apercu.style.setProperty( '--c', c );
		apercu.style.setProperty( '--c-sur', surCouleur( c ) );
		apercu.style.setProperty( '--a', a );
		apercu.style.setProperty( '--a-sur', surCouleur( a ) );
		apercu.style.setProperty( '--p', p );
		apercu.style.setProperty( '--p-sur', surCouleur( p ) );
		apercu.setAttribute( 'data-logo', logoChoisi() );
	}

	// ------------------------------------------------------------------ « Modifications non enregistrées »

	var modifie = racine.querySelector( '[data-tchin-modifie]' );
	var pastilles = []; // chaque sélecteur se redessine (le panneau vide suit la couleur des boutons)
	function changer() {
		if ( modifie ) {
			modifie.hidden = false;
		}
		peindre();
		pastilles.forEach( function ( f ) {
			f();
		} );
	}
	// Les changements restent ici : WooCommerce n'affiche pas sa propre fenêtre « quitter la page ? ».
	[ 'change', 'input' ].forEach( function ( type ) {
		racine.addEventListener( type, function ( e ) {
			e.stopPropagation();
			changer();
		} );
	} );
	var formulaire = racine.closest( 'form' );
	if ( formulaire ) {
		formulaire.addEventListener( 'submit', function () {
			window.onbeforeunload = null;
			var b = racine.querySelector( '.tchin-r__barre .tchin-r__bouton' );
			if ( b ) {
				b.textContent = cfg.enregistrement || '…';
			}
		} );
	}

	// ------------------------------------------------------------------ le sélecteur de couleur

	var ouvert = null;
	function fermer() {
		if ( ouvert ) {
			ouvert.palette.hidden = true;
			ouvert.bouton.setAttribute( 'aria-expanded', 'false' );
			ouvert = null;
		}
	}
	document.addEventListener( 'click', function ( e ) {
		if ( ouvert && ! ouvert.boite.contains( e.target ) ) {
			fermer();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			fermer();
		}
	} );

	racine.querySelectorAll( '[data-tchin-couleur]' ).forEach( function ( boite ) {
		var champ = boite.querySelector( '[data-tchin-couleur-valeur]' );
		var bouton = boite.querySelector( '[data-tchin-couleur-ouvrir]' );
		var pastille = boite.querySelector( '[data-tchin-couleur-pastille]' );
		var texte = boite.querySelector( '[data-tchin-couleur-texte]' );
		var palette = boite.querySelector( '[data-tchin-palette]' );
		var sv = boite.querySelector( '[data-tchin-sv]' );
		var svCurseur = boite.querySelector( '[data-tchin-sv-curseur]' );
		var teinte = boite.querySelector( '[data-tchin-teinte]' );
		var teinteCurseur = boite.querySelector( '[data-tchin-teinte-curseur]' );
		var saisie = boite.querySelector( '[data-tchin-hex]' );
		var defaut = boite.getAttribute( 'data-defaut' ) || '';
		var etat = versTsv( hex( champ.value ) || defaut || '#161616' );

		function afficher() {
			var v = hex( champ.value );
			var vue = v || defaut || valeur( 'couleur' ) || '#161616';
			pastille.style.background = vue;
			texte.innerHTML = '';
			if ( v ) {
				texte.textContent = v;
			} else {
				var em = document.createElement( 'em' );
				em.textContent = defaut ? ( cfg.couleurTchin || 'Couleur de Tchin' ) : ( cfg.commeBoutons || 'Comme les boutons' );
				texte.appendChild( em );
			}
			sv.style.backgroundColor = depuisTsv( etat.t, 1, 1 );
			svCurseur.style.left = etat.s * 100 + '%';
			svCurseur.style.top = ( 1 - etat.v ) * 100 + '%';
			teinteCurseur.style.left = ( etat.t / 360 ) * 100 + '%';
		}
		function poser( h, depuisSaisie ) {
			champ.value = h;
			if ( h ) {
				etat = versTsv( h );
			}
			if ( ! depuisSaisie ) {
				saisie.value = h ? h.slice( 1 ) : '';
			}
			afficher();
			changer();
		}

		bouton.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			if ( ouvert && ouvert.boite === boite ) {
				fermer();
				return;
			}
			fermer();
			palette.hidden = false;
			bouton.setAttribute( 'aria-expanded', 'true' );
			saisie.value = hex( champ.value ) ? hex( champ.value ).slice( 1 ) : '';
			ouvert = { boite: boite, palette: palette, bouton: bouton };
			afficher();
		} );

		function glisser( zone, quoi ) {
			function bouger( e ) {
				var r = zone.getBoundingClientRect();
				var x = Math.min( 1, Math.max( 0, ( e.clientX - r.left ) / r.width ) );
				var y = Math.min( 1, Math.max( 0, ( e.clientY - r.top ) / r.height ) );
				if ( 'sv' === quoi ) {
					etat.s = x;
					etat.v = 1 - y;
				} else {
					etat.t = x * 360;
				}
				poser( depuisTsv( etat.t, etat.s, etat.v ) );
			}
			zone.addEventListener( 'pointerdown', function ( e ) {
				e.preventDefault();
				zone.setPointerCapture( e.pointerId );
				bouger( e );
				zone.onpointermove = bouger;
			} );
			zone.addEventListener( 'pointerup', function () {
				zone.onpointermove = null;
			} );
		}
		glisser( sv, 'sv' );
		glisser( teinte, 't' );

		saisie.addEventListener( 'input', function () {
			var h = hex( saisie.value );
			if ( h ) {
				poser( h, true );
			}
		} );
		boite.querySelectorAll( '[data-tchin-nuance]' ).forEach( function ( n ) {
			n.addEventListener( 'click', function () {
				poser( hex( n.getAttribute( 'data-tchin-nuance' ) ) );
			} );
		} );
		boite.querySelector( '[data-tchin-couleur-tchin]' ).addEventListener( 'click', function () {
			poser( '' );
			fermer();
		} );
		pastilles.push( afficher );
		afficher();
	} );

	// ------------------------------------------------------------------ copier, tester

	var copier = racine.querySelector( '[data-tchin-copier]' );
	if ( copier ) {
		copier.addEventListener( 'click', function () {
			var url = racine.querySelector( '[data-tchin-webhook]' );
			if ( url && navigator.clipboard ) {
				navigator.clipboard.writeText( url.textContent.trim() ).then( function () {
					var avant = copier.textContent;
					copier.textContent = cfg.copie || 'Copié';
					setTimeout( function () {
						copier.textContent = avant;
					}, 1600 );
				} );
			}
		} );
	}

	var tester = racine.querySelector( '[data-tchin-tester]' );
	var resultat = racine.querySelector( '[data-tchin-resultat]' );
	if ( tester && resultat ) {
		tester.addEventListener( 'click', function () {
			tester.disabled = true;
			resultat.className = 'tchin-r__resultat';
			resultat.textContent = cfg.test || '…';
			var corps = new FormData();
			corps.append( 'action', 'tchin_tester' );
			corps.append( 'jeton', cfg.jeton );
			fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: corps } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					resultat.classList.add( r && r.success ? 'bon' : 'mauvais' );
					resultat.textContent = r && r.data && r.data.message ? r.data.message : '';
				} )
				.catch( function () {
					resultat.classList.add( 'mauvais' );
					resultat.textContent = cfg.reseau || 'Erreur réseau.';
				} )
				.finally( function () {
					tester.disabled = false;
				} );
		} );
	}

	peindre();
} )();
