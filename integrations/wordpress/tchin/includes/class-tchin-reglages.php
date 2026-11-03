<?php
/**
 * La page Tchin du menu de WordPress, entièrement au design de Tchin : les réglages (communs au site et à la
 * boutique), les paiements reçus par les boutons Tchin, et les retraits des vendeurs (Dokan, WCFM).
 *
 * Le formulaire est envoyé à admin-post.php (action « tchin_reglages », jeton WordPress, droits vérifiés), puis
 * chaque champ est validé par Tchin_Options::enregistrer().
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Reglages {

	/** Les couleurs proposées d'un toucher dans le nuancier. */
	const NUANCIER = array( '#161616', '#E17A21', '#0B6E4F', '#1F3F6E', '#5B2A86', '#B91C1C', '#F2B950', '#DB2777', '#0E7490', '#FDF6EC' );

	/** Les places de marché actives dont Tchin peut payer les retraits des vendeurs. */
	public static function places_de_marche() {
		$places = array();
		if ( function_exists( 'dokan' ) || class_exists( 'WeDevs_Dokan' ) ) {
			$places['dokan'] = 'Dokan';
		}
		if ( class_exists( 'WCFMmp' ) ) {
			$places['wcfm'] = 'WCFM Marketplace';
		}
		return $places;
	}

	/** Les onglets de la page (les retraits seulement avec une place de marché ou des retraits déjà faits). */
	public static function onglets() {
		$o = array(
			'reglages'  => __( 'Réglages', 'tchin' ),
			'paiements' => __( 'Paiements', 'tchin' ),
		);
		if ( class_exists( 'WooCommerce' ) && ( self::places_de_marche() || 'yes' === Tchin_Options::get( 'retraits' ) ) ) {
			$o['retraits'] = __( 'Retraits des vendeurs', 'tchin' );
		}
		return $o;
	}

	public static function afficher() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple lecture de l'adresse
		$onglet  = isset( $_GET['onglet'] ) ? sanitize_key( wp_unslash( $_GET['onglet'] ) ) : 'reglages';
		$onglets = self::onglets();
		if ( ! isset( $onglets[ $onglet ] ) ) {
			$onglet = 'reglages';
		}
		$cle_avis = 'tchin_avis_' . get_current_user_id();
		$avis     = get_transient( $cle_avis );
		if ( $avis ) {
			delete_transient( $cle_avis );
		}
		if ( get_option( 'tchin_ancienne_remplacee' ) ) {
			delete_option( 'tchin_ancienne_remplacee' );
			$avis   = is_array( $avis ) ? $avis : array();
			$avis[] = array( 'bon', __( 'Tchin remplace « Tchin pour WooCommerce », qui a été désactivée : vos clés, vos couleurs et vos commandes sont gardées. Vous pouvez supprimer l’ancienne extension.', 'tchin' ) );
		}
		?>
		<div class="wrap tchin-r" data-tchin-reglages>
			<h1 class="screen-reader-text">Tchin</h1>
			<?php if ( is_array( $avis ) ) : ?>
				<?php foreach ( $avis as $a ) : ?>
					<p class="tchin-r__avis tchin-r__avis--<?php echo esc_attr( $a[0] ); ?>" role="status"><?php echo esc_html( $a[1] ); ?></p>
				<?php endforeach; ?>
			<?php endif; ?>

			<div class="tchin-r__barre">
				<img class="tchin-r__barre-logo" src="<?php echo esc_url( TCHIN_URL . 'assets/images/tchin-logo-orange.svg' ); ?>" alt="Tchin" width="86" height="23">
				<nav class="tchin-r__onglets" aria-label="<?php esc_attr_e( 'Tchin', 'tchin' ); ?>">
					<?php foreach ( $onglets as $cle => $titre ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=tchin' . ( 'reglages' === $cle ? '' : '&onglet=' . $cle ) ) ); ?>" class="<?php echo $cle === $onglet ? 'actif' : ''; ?>"<?php echo $cle === $onglet ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $titre ); ?></a>
					<?php endforeach; ?>
				</nav>
				<?php if ( 'reglages' === $onglet ) : ?>
					<span class="tchin-r__modifie" data-tchin-modifie hidden><?php esc_html_e( 'Modifications non enregistrées', 'tchin' ); ?></span>
					<button type="submit" form="tchin-formulaire" class="tchin-r__bouton"><?php esc_html_e( 'Enregistrer', 'tchin' ); ?></button>
				<?php endif; ?>
			</div>
			<?php
			if ( 'paiements' === $onglet ) {
				self::paiements();
			} elseif ( 'retraits' === $onglet ) {
				self::retraits();
			} else {
				self::reglages();
			}
			?>
		</div>
		<?php
	}

	// ------------------------------------------------------------------ les réglages

	private static function reglages() {
		$o      = Tchin_Options::tout();
		$wc     = class_exists( 'WooCommerce' );
		$devise = $wc ? get_woocommerce_currency() : 'XOF';
		$cles   = Tchin_Options::api()->prete();
		$actif  = 'yes' === $o['enabled'];
		$mode   = Tchin_Options::mode();
		$secret = Tchin_Options::cle_secrete();
		$places = self::places_de_marche();
		$logo   = Tchin_Options::logo();
		$nom    = static function ( $cle ) {
			return 'tchin[' . $cle . ']';
		};
		?>
		<form id="tchin-formulaire" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tchin_reglages">
			<?php wp_nonce_field( 'tchin-reglages', 'tchin_jeton' ); ?>

			<section class="tchin-r__tete">
				<img class="tchin-r__tete-logo" src="<?php echo esc_url( TCHIN_URL . 'assets/images/tchin-logo.svg' ); ?>" alt="Tchin" width="128" height="34">
				<div class="tchin-r__tete-texte">
					<h2><?php echo $wc ? esc_html__( 'Tchin pour WordPress et WooCommerce', 'tchin' ) : esc_html__( 'Tchin pour WordPress', 'tchin' ); ?></h2>
					<p><?php esc_html_e( 'Mobile Money au Togo, au Bénin et au Burkina Faso, crypto et compte Tchin : vos clients paient dans la feuille Tchin, sans quitter votre site.', 'tchin' ); ?></p>
				</div>
				<ul class="tchin-r__etats">
					<li class="<?php echo $cles ? 'bon' : 'mauvais'; ?>"><?php echo $cles ? esc_html__( 'Clés renseignées', 'tchin' ) : esc_html__( 'Clés à renseigner', 'tchin' ); ?></li>
					<li class="<?php echo 'live' === $mode ? 'bon' : 'test'; ?>"><?php echo 'live' === $mode ? esc_html__( 'Mode réel', 'tchin' ) : esc_html__( 'Mode test', 'tchin' ); ?></li>
					<?php if ( $wc ) : ?>
						<li class="<?php echo $actif ? 'bon' : 'neutre'; ?>"><?php echo $actif ? esc_html__( 'Proposé à la caisse', 'tchin' ) : esc_html__( 'Pas à la caisse', 'tchin' ); ?></li>
						<li class="<?php echo 'XOF' === $devise ? 'bon' : 'mauvais'; ?>"><?php echo 'XOF' === $devise ? esc_html__( 'Franc CFA (XOF)', 'tchin' ) : esc_html( sprintf( /* translators: %s: devise */ __( 'Devise %s : passez en XOF', 'tchin' ), $devise ) ); ?></li>
					<?php endif; ?>
					<li class="neutre"><?php echo esc_html( sprintf( /* translators: %s: numéro de version */ __( 'Version %s', 'tchin' ), TCHIN_VERSION ) ); ?></li>
				</ul>
			</section>

			<div class="tchin-r__grille">
				<div class="tchin-r__colonne">

					<section class="tchin-r__carte">
						<h2><?php esc_html_e( 'Connexion à Tchin', 'tchin' ); ?></h2>
						<p class="tchin-r__aide"><?php esc_html_e( 'Les clés de votre application : tchin.tech, page API › votre application › Voir les clés.', 'tchin' ); ?></p>

						<div class="tchin-r__champ">
							<span class="tchin-r__etiquette" id="tchin-r-mode"><?php esc_html_e( 'Mode', 'tchin' ); ?></span>
							<div class="tchin-r__segments" role="radiogroup" aria-labelledby="tchin-r-mode">
								<label><input type="radio" name="<?php echo esc_attr( $nom( 'mode' ) ); ?>" value="test" <?php checked( $mode, 'test' ); ?>><span><b><?php esc_html_e( 'Test', 'tchin' ); ?></b><small><?php esc_html_e( 'Aucun argent réel', 'tchin' ); ?></small></span></label>
								<label><input type="radio" name="<?php echo esc_attr( $nom( 'mode' ) ); ?>" value="live" <?php checked( $mode, 'live' ); ?>><span><b><?php esc_html_e( 'Réel', 'tchin' ); ?></b><small><?php esc_html_e( 'De vrais paiements', 'tchin' ); ?></small></span></label>
							</div>
							<small class="tchin-r__note"><?php esc_html_e( 'Les mêmes clés servent aux deux modes : commencez en test, passez en réel quand tout marche.', 'tchin' ); ?></small>
						</div>

						<label class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Clé publique', 'tchin' ); ?></span>
							<input class="tchin-r__saisie tchin-r__saisie--code" type="text" name="<?php echo esc_attr( $nom( 'cle_publique' ) ); ?>" value="<?php echo esc_attr( $o['cle_publique'] ); ?>" placeholder="tchin_pk_…" autocomplete="off" spellcheck="false">
						</label>

						<label class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Clé secrète', 'tchin' ); ?> <?php if ( '' !== $secret ) : ?><em class="tchin-r__pastille"><?php esc_html_e( 'Enregistrée', 'tchin' ); ?></em><?php endif; ?></span>
							<input class="tchin-r__saisie tchin-r__saisie--code" type="password" name="<?php echo esc_attr( $nom( 'cle_secrete' ) ); ?>" value="" placeholder="<?php echo esc_attr( '' !== $secret ? Tchin_Cles::masquer( $secret ) : 'tchin_sk_…' ); ?>" autocomplete="new-password" spellcheck="false">
							<small class="tchin-r__note"><?php esc_html_e( 'Gardée chiffrée dans votre base, jamais réaffichée. Laissez vide pour garder celle enregistrée.', 'tchin' ); ?></small>
						</label>

						<div class="tchin-r__ligne">
							<button type="button" class="tchin-r__bouton tchin-r__bouton--clair" data-tchin-tester><?php esc_html_e( 'Tester la connexion', 'tchin' ); ?></button>
							<span class="tchin-r__resultat" data-tchin-resultat aria-live="polite"><?php esc_html_e( 'Enregistrez d’abord, puis testez.', 'tchin' ); ?></span>
						</div>
					</section>

					<section class="tchin-r__carte">
						<h2><?php esc_html_e( 'Sur vos pages', 'tchin' ); ?></h2>
						<p class="tchin-r__aide"><?php esc_html_e( 'Un bouton de paiement dans n’importe quelle page : une cotisation, un billet, un don. Ajoutez le bloc « Paiement Tchin » dans l’éditeur, ou ce code court :', 'tchin' ); ?></p>
						<div class="tchin-r__champ">
							<div class="tchin-r__copie"><code data-tchin-code>[tchin montant="5000" titre="Cotisation 2026"]</code><button type="button" class="tchin-r__bouton tchin-r__bouton--petit" data-tchin-copier="code"><?php esc_html_e( 'Copier', 'tchin' ); ?></button></div>
							<small class="tchin-r__note"><?php esc_html_e( 'Montant libre : [tchin libre="oui" min="500" max="100000" titre="Faire un don"]. Les paiements reçus sont dans l’onglet Paiements.', 'tchin' ); ?></small>
						</div>
					</section>

					<?php if ( $wc ) : ?>
						<section class="tchin-r__carte">
							<h2><?php esc_html_e( 'À la caisse de la boutique', 'tchin' ); ?></h2>
							<input type="hidden" name="<?php echo esc_attr( $nom( 'enabled_vu' ) ); ?>" value="1">
							<label class="tchin-r__interrupteur">
								<input type="checkbox" name="<?php echo esc_attr( $nom( 'enabled' ) ); ?>" value="1" <?php checked( $actif ); ?>>
								<span class="tchin-r__glissiere" aria-hidden="true"></span>
								<span><b><?php esc_html_e( 'Proposer Tchin à la caisse', 'tchin' ); ?></b><small><?php esc_html_e( 'Tchin apparaît dans les moyens de paiement de WooCommerce.', 'tchin' ); ?></small></span>
							</label>
							<label class="tchin-r__champ">
								<span class="tchin-r__etiquette"><?php esc_html_e( 'Nom du moyen', 'tchin' ); ?></span>
								<input class="tchin-r__saisie" type="text" name="<?php echo esc_attr( $nom( 'title' ) ); ?>" value="<?php echo esc_attr( $o['title'] ); ?>" maxlength="80">
								<small class="tchin-r__note"><?php esc_html_e( 'Dans les e-mails et les commandes. À la caisse, le logo de Tchin s’affiche à sa place (sauf logo masqué).', 'tchin' ); ?></small>
							</label>
							<label class="tchin-r__champ">
								<span class="tchin-r__etiquette"><?php esc_html_e( 'Description', 'tchin' ); ?></span>
								<textarea class="tchin-r__saisie" name="<?php echo esc_attr( $nom( 'description' ) ); ?>" rows="3"><?php echo esc_textarea( $o['description'] ); ?></textarea>
								<small class="tchin-r__note"><?php esc_html_e( 'Sous le logo, quand le client choisit Tchin.', 'tchin' ); ?></small>
							</label>
							<ul class="tchin-r__regles">
								<li><?php esc_html_e( 'Le client paie toujours dans la feuille Tchin, sur votre boutique : il n’est jamais envoyé ailleurs.', 'tchin' ); ?></li>
								<li><?php esc_html_e( 'Les frais suivent le réglage de votre application sur tchin.tech : Mobile Money 4 %, crypto 2 %, compte Tchin 0 %.', 'tchin' ); ?></li>
								<li><?php esc_html_e( 'Un paiement validé est définitif : Tchin ne rembourse pas. La feuille le dit au client avant qu’il paie.', 'tchin' ); ?></li>
							</ul>
						</section>
					<?php endif; ?>

					<?php if ( $wc && ( $places || 'yes' === $o['retraits'] ) ) : ?>
						<section class="tchin-r__carte">
							<h2><?php esc_html_e( 'Retraits des vendeurs', 'tchin' ); ?></h2>
							<?php if ( $places ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $nom( 'retraits_vu' ) ); ?>" value="1">
								<p class="tchin-r__aide"><?php echo esc_html( sprintf( /* translators: %s: Dokan, WCFM Marketplace */ __( 'Place de marché détectée : %s. Quand vous validez la demande de retrait d’un vendeur, Tchin lui envoie un lien : il choisit où recevoir (son numéro Mobile Money ou son adresse crypto). L’argent part de votre solde Tchin.', 'tchin' ), implode( ', ', $places ) ) ); ?></p>
								<label class="tchin-r__interrupteur">
									<input type="checkbox" name="<?php echo esc_attr( $nom( 'retraits' ) ); ?>" value="1" <?php checked( 'yes' === $o['retraits'] ); ?>>
									<span class="tchin-r__glissiere" aria-hidden="true"></span>
									<span><b><?php esc_html_e( 'Payer les retraits des vendeurs avec Tchin', 'tchin' ); ?></b><small><?php esc_html_e( 'Tchin devient un moyen de retrait que vos vendeurs peuvent choisir.', 'tchin' ); ?></small></span>
								</label>
								<p class="tchin-r__alerte"><?php esc_html_e( 'Le vendeur vérifie lui-même son numéro ou son adresse : un envoi vers un mauvais numéro ne peut être ni annulé ni remboursé. Les frais de Tchin sont déduits du montant envoyé.', 'tchin' ); ?></p>
							<?php else : ?>
								<p class="tchin-r__aide"><?php esc_html_e( 'Dokan ou WCFM Marketplace n’est plus actif : les retraits par Tchin reprendront quand il le sera.', 'tchin' ); ?></p>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<section class="tchin-r__carte">
						<h2><?php esc_html_e( 'Suivi', 'tchin' ); ?></h2>
						<div class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Adresse du webhook', 'tchin' ); ?></span>
							<div class="tchin-r__copie"><code data-tchin-webhook><?php echo esc_html( Tchin_Options::url_webhook() ); ?></code><button type="button" class="tchin-r__bouton tchin-r__bouton--petit" data-tchin-copier="webhook"><?php esc_html_e( 'Copier', 'tchin' ); ?></button></div>
							<small class="tchin-r__note"><?php esc_html_e( 'Envoyée à Tchin avec chaque paiement : rien à copier. Elle doit être en HTTPS et joignable depuis Internet.', 'tchin' ); ?></small>
						</div>
						<label class="tchin-r__interrupteur">
							<input type="checkbox" name="<?php echo esc_attr( $nom( 'journal' ) ); ?>" value="1" <?php checked( 'yes' === $o['journal'] ); ?>>
							<span class="tchin-r__glissiere" aria-hidden="true"></span>
							<span><b><?php esc_html_e( 'Écrire le détail des échanges avec Tchin', 'tchin' ); ?></b><small><?php echo $wc ? esc_html__( 'WooCommerce › État › Journaux, source « tchin ». Les clés n’y sont jamais écrites.', 'tchin' ) : esc_html__( 'Dans le journal de PHP du site. Les clés n’y sont jamais écrites.', 'tchin' ); ?></small></span>
						</label>
						<p class="tchin-r__liens"><a href="https://doc.wintg.group/tchin/woocommerce/" target="_blank" rel="noopener"><?php esc_html_e( 'Guide', 'tchin' ); ?></a><a href="https://tchin.tech/api" target="_blank" rel="noopener"><?php esc_html_e( 'Mes clés sur tchin.tech', 'tchin' ); ?></a><a href="https://demo.tchin.tech/" target="_blank" rel="noopener"><?php esc_html_e( 'Playground', 'tchin' ); ?></a><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tchin_maj' ), 'tchin-maj', 'tchin_jeton' ) ); ?>"><?php esc_html_e( 'Chercher une mise à jour', 'tchin' ); ?></a></p>
					</section>
				</div>

				<aside class="tchin-r__colonne">
					<section class="tchin-r__carte tchin-r__carte--apparence">
						<h2><?php esc_html_e( 'Apparence', 'tchin' ); ?></h2>
						<p class="tchin-r__aide"><?php esc_html_e( 'La feuille Tchin aux couleurs de votre site, n’importe quelle couleur. Le texte posé dessus se choisit tout seul, clair ou foncé.', 'tchin' ); ?></p>
						<?php
						self::couleur( $o, 'couleur', __( 'Boutons et menus', 'tchin' ), '#161616' );
						self::couleur( $o, 'accent', __( 'Accent', 'tchin' ), '#E17A21' );
						self::couleur( $o, 'panneau', __( 'Panneau (ordinateur)', 'tchin' ), '' );
						?>
						<div class="tchin-r__champ">
							<span class="tchin-r__etiquette" id="tchin-r-logo"><?php esc_html_e( 'Logo Tchin', 'tchin' ); ?></span>
							<div class="tchin-r__logos" role="radiogroup" aria-labelledby="tchin-r-logo">
								<?php
								$choix = array(
									'orange' => __( 'Orange', 'tchin' ),
									'noir'   => __( 'Noir', 'tchin' ),
									'accent' => __( 'Votre accent', 'tchin' ),
									'aucun'  => __( 'Masqué', 'tchin' ),
								);
								foreach ( $choix as $code => $texte ) :
									?>
									<label class="tchin-r__logo tchin-r__logo--<?php echo esc_attr( $code ); ?>">
										<input type="radio" name="<?php echo esc_attr( $nom( 'logo' ) ); ?>" value="<?php echo esc_attr( $code ); ?>" <?php checked( $logo, $code ); ?>>
										<span class="tchin-r__logo-image" aria-hidden="true"></span>
										<span class="tchin-r__logo-nom"><?php echo esc_html( $texte ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<small class="tchin-r__note"><?php esc_html_e( 'Masqué : ni logo ni « sécurisé par Tchin » dans la feuille ; à la caisse, le nom du moyen s’affiche.', 'tchin' ); ?></small>
						</div>

						<div class="tchin-r__apercu" data-tchin-apercu aria-hidden="true">
							<div class="tchin-r__apercu-panneau">
								<span class="tchin-r__apercu-boutique"><i></i><?php echo esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?></span>
								<span class="tchin-r__apercu-petit"><?php esc_html_e( 'Vous payez', 'tchin' ); ?></span>
								<span class="tchin-r__apercu-titre"><?php esc_html_e( 'Commande n° 1042', 'tchin' ); ?></span>
								<span class="tchin-r__apercu-total">25 500 <em>FCFA</em></span>
							</div>
							<div class="tchin-r__apercu-feuille">
								<span class="tchin-r__apercu-onglets"><i><?php esc_html_e( 'Mobile', 'tchin' ); ?></i><b><?php esc_html_e( 'Crypto', 'tchin' ); ?></b><i><?php esc_html_e( 'Tchin', 'tchin' ); ?></i></span>
								<span class="tchin-r__apercu-champ"><?php esc_html_e( 'Votre e-mail (pour le reçu)', 'tchin' ); ?></span>
								<span class="tchin-r__apercu-pastille"><?php esc_html_e( 'Recommandé', 'tchin' ); ?></span>
								<span class="tchin-r__apercu-bouton"><?php esc_html_e( 'Payer en USDT', 'tchin' ); ?></span>
								<span class="tchin-r__apercu-definitif"><?php esc_html_e( 'Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.', 'tchin' ); ?></span>
								<span class="tchin-r__apercu-marque"><?php esc_html_e( 'Paiement sécurisé par', 'tchin' ); ?> <i></i></span>
							</div>
						</div>
					</section>
				</aside>
			</div>
		</form>
		<?php
	}

	/** Un sélecteur de couleur maison : la pastille, puis la palette (saturation, teinte, code, nuancier). */
	private static function couleur( array $o, $cle, $titre, $defaut ) {
		$valeur = strtoupper( (string) $o[ $cle ] );
		$valeur = preg_match( '/^#[0-9A-F]{6}$/', $valeur ) ? $valeur : '';
		?>
		<div class="tchin-r__champ tchin-r__couleur" data-tchin-couleur data-defaut="<?php echo esc_attr( $defaut ); ?>">
			<span class="tchin-r__etiquette"><?php echo esc_html( $titre ); ?></span>
			<input type="hidden" name="tchin[<?php echo esc_attr( $cle ); ?>]" value="<?php echo esc_attr( $valeur ); ?>" data-tchin-couleur-valeur data-cle="<?php echo esc_attr( $cle ); ?>">
			<button type="button" class="tchin-r__couleur-bouton" data-tchin-couleur-ouvrir aria-expanded="false">
				<i data-tchin-couleur-pastille></i><span data-tchin-couleur-texte></span>
			</button>
			<div class="tchin-r__palette" data-tchin-palette hidden>
				<div class="tchin-r__sv" data-tchin-sv><i data-tchin-sv-curseur></i></div>
				<div class="tchin-r__teinte" data-tchin-teinte><i data-tchin-teinte-curseur></i></div>
				<div class="tchin-r__hex"><span>#</span><input type="text" maxlength="6" spellcheck="false" autocomplete="off" data-tchin-hex aria-label="<?php esc_attr_e( 'Code de la couleur', 'tchin' ); ?>"></div>
				<div class="tchin-r__nuancier">
					<?php foreach ( self::NUANCIER as $c ) : ?>
						<button type="button" data-tchin-nuance="<?php echo esc_attr( $c ); ?>" style="background:<?php echo esc_attr( $c ); ?>" aria-label="<?php echo esc_attr( $c ); ?>"></button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="tchin-r__couleur-tchin" data-tchin-couleur-tchin><?php echo '' === $defaut ? esc_html__( 'Comme les boutons', 'tchin' ) : esc_html__( 'La couleur de Tchin', 'tchin' ); ?></button>
			</div>
		</div>
		<?php
	}

	// ------------------------------------------------------------------ les paiements des boutons

	private static function nom_statut( $s ) {
		$n = array(
			'pending'   => __( 'En attente', 'tchin' ),
			'completed' => __( 'Reçu', 'tchin' ),
			'cancelled' => __( 'Annulé', 'tchin' ),
		);
		return isset( $n[ $s ] ) ? $n[ $s ] : $s;
	}

	private static function paiements() {
		$liste = Tchin_Boutons::derniers( 50 );
		$recu  = 0;
		foreach ( $liste as $p ) {
			$recu += 'completed' === $p->statut && 'live' === $p->mode ? (int) $p->montant : 0;
		}
		?>
		<section class="tchin-r__carte tchin-r__carte--large">
			<h2><?php esc_html_e( 'Les paiements des boutons Tchin', 'tchin' ); ?></h2>
			<p class="tchin-r__aide"><?php echo class_exists( 'WooCommerce' ) ? esc_html__( 'Les 50 derniers paiements faits avec un bouton ou un bloc Tchin. Les commandes de la boutique sont dans WooCommerce › Commandes.', 'tchin' ) : esc_html__( 'Les 50 derniers paiements faits avec un bouton ou un bloc Tchin.', 'tchin' ); ?></p>
			<?php if ( ! $liste ) : ?>
				<p class="tchin-r__vide"><?php esc_html_e( 'Aucun paiement pour l’instant. Ajoutez le bloc « Paiement Tchin » à une page, ou le code court [tchin montant="5000" titre="…"].', 'tchin' ); ?></p>
			<?php else : ?>
				<?php if ( $recu ) : ?>
					<p class="tchin-r__total"><?php echo esc_html( sprintf( /* translators: %s: montant */ __( 'Reçu en réel sur ces paiements : %s F', 'tchin' ), number_format_i18n( $recu ) ) ); ?></p>
				<?php endif; ?>
				<div class="tchin-r__tableau">
					<table>
						<thead><tr><th><?php esc_html_e( 'Date', 'tchin' ); ?></th><th><?php esc_html_e( 'Paiement', 'tchin' ); ?></th><th><?php esc_html_e( 'Montant', 'tchin' ); ?></th><th><?php esc_html_e( 'État', 'tchin' ); ?></th><th><?php esc_html_e( 'Référence', 'tchin' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $liste as $p ) : ?>
								<tr>
									<td><?php echo esc_html( wp_date( 'j M Y, H:i', strtotime( $p->cree . ' UTC' ) ) ); ?></td>
									<td><?php echo esc_html( $p->titre ); ?><?php if ( $p->page_id ) : ?> <a href="<?php echo esc_url( get_permalink( (int) $p->page_id ) ); ?>" target="_blank" rel="noopener">↗</a><?php endif; ?><?php if ( 'test' === $p->mode ) : ?> <em class="tchin-r__puce-test"><?php esc_html_e( 'test', 'tchin' ); ?></em><?php endif; ?></td>
									<td><?php echo esc_html( number_format_i18n( (int) $p->montant ) ); ?> F</td>
									<td><span class="tchin-r__retrait-etat tchin-r__retrait-etat--<?php echo esc_attr( $p->statut ); ?>"><?php echo esc_html( self::nom_statut( $p->statut ) ); ?></span><?php if ( $p->moyen ) : ?> <small><?php echo esc_html( Tchin_Options::nom_moyen( $p->moyen ) ); ?></small><?php endif; ?></td>
									<td><code><?php echo esc_html( $p->token ); ?></code></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	// ------------------------------------------------------------------ les retraits des vendeurs

	private static function retraits() {
		$liens = class_exists( 'Tchin_Vendeurs' ) ? Tchin_Vendeurs::derniers( 30 ) : array();
		?>
		<section class="tchin-r__carte tchin-r__carte--large">
			<h2><?php esc_html_e( 'Les retraits des vendeurs', 'tchin' ); ?></h2>
			<p class="tchin-r__aide"><?php esc_html_e( 'Les 30 derniers liens de retrait envoyés à vos vendeurs (Dokan ou WCFM). « Renvoyer » n’est proposé que pour une demande que la place de marché a validée et dont le lien a échoué.', 'tchin' ); ?></p>
			<?php if ( ! $liens ) : ?>
				<p class="tchin-r__vide"><?php esc_html_e( 'Aucun retrait pour l’instant.', 'tchin' ); ?></p>
			<?php else : ?>
				<ul class="tchin-r__retraits">
					<?php foreach ( $liens as $l ) : ?>
						<?php $v = get_userdata( (int) $l->vendeur_id ); ?>
						<li>
							<span class="tchin-r__retrait-qui"><?php echo esc_html( $v ? $v->display_name : '#' . $l->vendeur_id ); ?><small><?php echo esc_html( ( 'dokan' === $l->plateforme ? 'Dokan' : 'WCFM' ) . ' · n° ' . $l->retrait_id . ( 'test' === $l->mode ? ' · ' . __( 'test', 'tchin' ) : '' ) ); ?></small></span>
							<span class="tchin-r__retrait-montant"><?php echo esc_html( number_format_i18n( (float) $l->montant ) ); ?> F</span>
							<span class="tchin-r__retrait-etat tchin-r__retrait-etat--<?php echo esc_attr( $l->statut ); ?>"><?php echo esc_html( Tchin_Vendeurs::nom_statut( $l->statut ) ); ?></span>
							<?php if ( Tchin_Vendeurs::peut_renvoyer( $l ) ) : ?>
								<a class="tchin-r__bouton tchin-r__bouton--petit tchin-r__bouton--clair" href="<?php echo esc_url( Tchin_Vendeurs::url_renvoyer( $l->id ) ); ?>"><?php esc_html_e( 'Renvoyer', 'tchin' ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php
	}
}
