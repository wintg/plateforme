<?php
/**
 * La page des réglages de Tchin, entièrement au design de Tchin (WooCommerce › Réglages › Paiements › Tchin).
 *
 * Les champs portent les noms que WooCommerce attend (woocommerce_tchin_…) : l'enregistrement passe par WooCommerce
 * (jeton de la page, droits du gestionnaire, validation de chaque champ par la passerelle). Le formulaire, les onglets
 * et le bouton de WooCommerce sont seulement masqués sur cette page (assets/css/tchin-admin.css).
 *
 * @package Tchin_WooCommerce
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

	public static function est_la_page() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- simple lecture de l'adresse
		return is_admin() && isset( $_GET['page'], $_GET['tab'], $_GET['section'] )
			&& 'wc-settings' === sanitize_key( wp_unslash( $_GET['page'] ) )
			&& 'checkout' === sanitize_key( wp_unslash( $_GET['tab'] ) )
			&& 'tchin' === sanitize_key( wp_unslash( $_GET['section'] ) );
		// phpcs:enable
	}

	public static function classe_body( $classes ) {
		return self::est_la_page() ? $classes . ' tchin-wc-page' : $classes;
	}

	/** La page. $g : la passerelle (ses réglages, ses clés). */
	public static function afficher( WC_Gateway_Tchin $g ) {
		$nom    = static function ( $cle ) use ( $g ) {
			return $g->get_field_key( $cle );
		};
		$devise = get_woocommerce_currency();
		$cles   = $g->api()->prete();
		$actif  = 'yes' === $g->get_option( 'enabled' );
		$mode   = $g->mode();
		$secret = $g->cle_secrete();
		$places = self::places_de_marche();
		$logo   = $g->logo();
		$avis   = get_transient( 'tchin_wc_avis_' . get_current_user_id() );
		if ( $avis ) {
			delete_transient( 'tchin_wc_avis_' . get_current_user_id() );
		}
		?>
		<div class="tchin-r" data-tchin-reglages>
			<?php if ( $avis ) : ?>
				<p class="tchin-r__avis" role="alert"><?php echo esc_html( $avis ); ?></p>
			<?php endif; ?>

			<div class="tchin-r__barre">
				<a class="tchin-r__retour" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ); ?>">‹ <?php esc_html_e( 'Moyens de paiement', 'tchin-woocommerce' ); ?></a>
				<span class="tchin-r__modifie" data-tchin-modifie hidden><?php esc_html_e( 'Modifications non enregistrées', 'tchin-woocommerce' ); ?></span>
				<button type="submit" name="save" value="<?php esc_attr_e( 'Enregistrer les modifications', 'tchin-woocommerce' ); ?>" class="tchin-r__bouton"><?php esc_html_e( 'Enregistrer', 'tchin-woocommerce' ); ?></button>
			</div>

			<section class="tchin-r__tete">
				<img class="tchin-r__tete-logo" src="<?php echo esc_url( TCHIN_WC_URL . 'assets/images/tchin-logo.svg' ); ?>" alt="Tchin" width="128" height="34">
				<div class="tchin-r__tete-texte">
					<h1><?php esc_html_e( 'Tchin pour WooCommerce', 'tchin-woocommerce' ); ?></h1>
					<p><?php esc_html_e( 'Mobile Money au Togo, au Bénin et au Burkina Faso, crypto et compte Tchin : vos clients paient dans la feuille Tchin, sans quitter votre boutique.', 'tchin-woocommerce' ); ?></p>
				</div>
				<ul class="tchin-r__etats">
					<li class="<?php echo $actif ? 'bon' : 'neutre'; ?>"><?php echo $actif ? esc_html__( 'Activé', 'tchin-woocommerce' ) : esc_html__( 'Désactivé', 'tchin-woocommerce' ); ?></li>
					<li class="<?php echo $cles ? 'bon' : 'mauvais'; ?>"><?php echo $cles ? esc_html__( 'Clés renseignées', 'tchin-woocommerce' ) : esc_html__( 'Clés à renseigner', 'tchin-woocommerce' ); ?></li>
					<li class="<?php echo 'XOF' === $devise ? 'bon' : 'mauvais'; ?>"><?php echo 'XOF' === $devise ? esc_html__( 'Franc CFA (XOF)', 'tchin-woocommerce' ) : esc_html( sprintf( /* translators: %s: devise */ __( 'Devise %s : passez en XOF', 'tchin-woocommerce' ), $devise ) ); ?></li>
					<li class="<?php echo 'live' === $mode ? 'bon' : 'test'; ?>"><?php echo 'live' === $mode ? esc_html__( 'Mode réel', 'tchin-woocommerce' ) : esc_html__( 'Mode test', 'tchin-woocommerce' ); ?></li>
				</ul>
			</section>

			<div class="tchin-r__grille">
				<div class="tchin-r__colonne">

					<section class="tchin-r__carte">
						<h2><?php esc_html_e( 'Connexion à Tchin', 'tchin-woocommerce' ); ?></h2>
						<p class="tchin-r__aide"><?php esc_html_e( 'Les clés de votre application : tchin.tech, page API › votre application › Voir les clés.', 'tchin-woocommerce' ); ?></p>

						<label class="tchin-r__interrupteur">
							<input type="checkbox" name="<?php echo esc_attr( $nom( 'enabled' ) ); ?>" value="1" <?php checked( $actif ); ?>>
							<span class="tchin-r__glissiere" aria-hidden="true"></span>
							<span><b><?php esc_html_e( 'Proposer Tchin à vos clients', 'tchin-woocommerce' ); ?></b><small><?php esc_html_e( 'Tchin apparaît dans les moyens de paiement de la caisse.', 'tchin-woocommerce' ); ?></small></span>
						</label>

						<div class="tchin-r__champ">
							<span class="tchin-r__etiquette" id="tchin-r-mode"><?php esc_html_e( 'Mode', 'tchin-woocommerce' ); ?></span>
							<div class="tchin-r__segments" role="radiogroup" aria-labelledby="tchin-r-mode">
								<label><input type="radio" name="<?php echo esc_attr( $nom( 'mode' ) ); ?>" value="test" <?php checked( $mode, 'test' ); ?>><span><b><?php esc_html_e( 'Test', 'tchin-woocommerce' ); ?></b><small><?php esc_html_e( 'Aucun argent réel', 'tchin-woocommerce' ); ?></small></span></label>
								<label><input type="radio" name="<?php echo esc_attr( $nom( 'mode' ) ); ?>" value="live" <?php checked( $mode, 'live' ); ?>><span><b><?php esc_html_e( 'Réel', 'tchin-woocommerce' ); ?></b><small><?php esc_html_e( 'De vrais paiements', 'tchin-woocommerce' ); ?></small></span></label>
							</div>
							<small class="tchin-r__note"><?php esc_html_e( 'Les mêmes clés servent aux deux modes : commencez en test, passez en réel quand tout marche.', 'tchin-woocommerce' ); ?></small>
						</div>

						<label class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Clé publique', 'tchin-woocommerce' ); ?></span>
							<input class="tchin-r__saisie tchin-r__saisie--code" type="text" name="<?php echo esc_attr( $nom( 'cle_publique' ) ); ?>" value="<?php echo esc_attr( $g->get_option( 'cle_publique' ) ); ?>" placeholder="tchin_pk_…" autocomplete="off" spellcheck="false">
						</label>

						<label class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Clé secrète', 'tchin-woocommerce' ); ?> <?php if ( '' !== $secret ) : ?><em class="tchin-r__pastille"><?php esc_html_e( 'Enregistrée', 'tchin-woocommerce' ); ?></em><?php endif; ?></span>
							<input class="tchin-r__saisie tchin-r__saisie--code" type="password" name="<?php echo esc_attr( $nom( 'cle_secrete' ) ); ?>" value="" placeholder="<?php echo esc_attr( '' !== $secret ? Tchin_Cles::masquer( $secret ) : 'tchin_sk_…' ); ?>" autocomplete="new-password" spellcheck="false">
							<small class="tchin-r__note"><?php esc_html_e( 'Gardée chiffrée dans votre base, jamais réaffichée. Laissez vide pour garder celle enregistrée.', 'tchin-woocommerce' ); ?></small>
						</label>

						<div class="tchin-r__ligne">
							<button type="button" class="tchin-r__bouton tchin-r__bouton--clair" data-tchin-tester><?php esc_html_e( 'Tester la connexion', 'tchin-woocommerce' ); ?></button>
							<span class="tchin-r__resultat" data-tchin-resultat aria-live="polite"><?php esc_html_e( 'Enregistrez d’abord, puis testez.', 'tchin-woocommerce' ); ?></span>
						</div>
					</section>

					<section class="tchin-r__carte">
						<h2><?php esc_html_e( 'À la caisse', 'tchin-woocommerce' ); ?></h2>
						<label class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Nom du moyen', 'tchin-woocommerce' ); ?></span>
							<input class="tchin-r__saisie" type="text" name="<?php echo esc_attr( $nom( 'title' ) ); ?>" value="<?php echo esc_attr( $g->get_option( 'title' ) ); ?>" maxlength="80">
							<small class="tchin-r__note"><?php esc_html_e( 'Dans les e-mails et les commandes. À la caisse, le logo de Tchin s’affiche à sa place (sauf logo masqué).', 'tchin-woocommerce' ); ?></small>
						</label>
						<label class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Description', 'tchin-woocommerce' ); ?></span>
							<textarea class="tchin-r__saisie" name="<?php echo esc_attr( $nom( 'description' ) ); ?>" rows="3"><?php echo esc_textarea( $g->get_option( 'description' ) ); ?></textarea>
							<small class="tchin-r__note"><?php esc_html_e( 'Sous le logo, quand le client choisit Tchin.', 'tchin-woocommerce' ); ?></small>
						</label>
						<ul class="tchin-r__regles">
							<li><?php esc_html_e( 'Le client paie toujours dans la feuille Tchin, sur votre boutique : il n’est jamais envoyé ailleurs.', 'tchin-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Les frais suivent le réglage de votre application sur tchin.tech : Mobile Money 4 %, crypto 2 %, compte Tchin 0 %.', 'tchin-woocommerce' ); ?></li>
							<li><?php esc_html_e( 'Un paiement validé est définitif : Tchin ne rembourse pas. La feuille le dit au client avant qu’il paie.', 'tchin-woocommerce' ); ?></li>
						</ul>
					</section>

					<?php if ( $places || 'yes' === $g->get_option( 'retraits' ) ) : ?>
						<section class="tchin-r__carte">
							<h2><?php esc_html_e( 'Retraits des vendeurs', 'tchin-woocommerce' ); ?></h2>
							<?php if ( $places ) : ?>
								<p class="tchin-r__aide"><?php echo esc_html( sprintf( /* translators: %s: Dokan, WCFM Marketplace */ __( 'Place de marché détectée : %s. Quand vous validez la demande de retrait d’un vendeur, Tchin lui envoie un lien : il choisit où recevoir (son numéro Mobile Money ou son adresse crypto). L’argent part de votre solde Tchin.', 'tchin-woocommerce' ), implode( ', ', $places ) ) ); ?></p>
								<label class="tchin-r__interrupteur">
									<input type="checkbox" name="<?php echo esc_attr( $nom( 'retraits' ) ); ?>" value="1" <?php checked( 'yes' === $g->get_option( 'retraits' ) ); ?>>
									<span class="tchin-r__glissiere" aria-hidden="true"></span>
									<span><b><?php esc_html_e( 'Payer les retraits des vendeurs avec Tchin', 'tchin-woocommerce' ); ?></b><small><?php esc_html_e( 'Tchin devient un moyen de retrait que vos vendeurs peuvent choisir.', 'tchin-woocommerce' ); ?></small></span>
								</label>
								<p class="tchin-r__alerte"><?php esc_html_e( 'Le vendeur vérifie lui-même son numéro ou son adresse : un envoi vers un mauvais numéro ne peut être ni annulé ni remboursé. Les frais de Tchin sont déduits du montant envoyé.', 'tchin-woocommerce' ); ?></p>
								<?php $liens = Tchin_Vendeurs::derniers(); ?>
								<?php if ( $liens ) : ?>
									<div class="tchin-r__champ" id="tchin-retraits">
										<span class="tchin-r__etiquette"><?php esc_html_e( 'Derniers retraits', 'tchin-woocommerce' ); ?></span>
										<ul class="tchin-r__retraits">
											<?php foreach ( $liens as $l ) : ?>
												<?php $v = get_userdata( (int) $l->vendeur_id ); ?>
												<li>
													<span class="tchin-r__retrait-qui"><?php echo esc_html( $v ? $v->display_name : '#' . $l->vendeur_id ); ?><small><?php echo esc_html( ( 'dokan' === $l->plateforme ? 'Dokan' : 'WCFM' ) . ' · n° ' . $l->retrait_id . ( 'test' === $l->mode ? ' · ' . __( 'test', 'tchin-woocommerce' ) : '' ) ); ?></small></span>
													<span class="tchin-r__retrait-montant"><?php echo esc_html( number_format_i18n( (float) $l->montant ) ); ?> F</span>
													<span class="tchin-r__retrait-etat tchin-r__retrait-etat--<?php echo esc_attr( $l->statut ); ?>"><?php echo esc_html( Tchin_Vendeurs::nom_statut( $l->statut ) ); ?></span>
													<?php if ( Tchin_Vendeurs::peut_renvoyer( $l ) ) : ?>
														<a class="tchin-r__bouton tchin-r__bouton--petit tchin-r__bouton--clair" href="<?php echo esc_url( Tchin_Vendeurs::url_renvoyer( $l->id ) ); ?>"><?php esc_html_e( 'Renvoyer', 'tchin-woocommerce' ); ?></a>
													<?php endif; ?>
												</li>
											<?php endforeach; ?>
										</ul>
									</div>
								<?php endif; ?>
							<?php else : ?>
								<input type="hidden" name="<?php echo esc_attr( $nom( 'retraits' ) ); ?>" value="1">
								<p class="tchin-r__aide"><?php esc_html_e( 'Dokan ou WCFM Marketplace n’est plus actif : les retraits par Tchin reprendront quand il le sera.', 'tchin-woocommerce' ); ?></p>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<section class="tchin-r__carte">
						<h2><?php esc_html_e( 'Suivi', 'tchin-woocommerce' ); ?></h2>
						<div class="tchin-r__champ">
							<span class="tchin-r__etiquette"><?php esc_html_e( 'Adresse du webhook', 'tchin-woocommerce' ); ?></span>
							<div class="tchin-r__copie"><code data-tchin-webhook><?php echo esc_html( WC_Gateway_Tchin::url_webhook() ); ?></code><button type="button" class="tchin-r__bouton tchin-r__bouton--petit" data-tchin-copier><?php esc_html_e( 'Copier', 'tchin-woocommerce' ); ?></button></div>
							<small class="tchin-r__note"><?php esc_html_e( 'Envoyée à Tchin avec chaque paiement : rien à copier. Elle doit être en HTTPS et joignable depuis Internet.', 'tchin-woocommerce' ); ?></small>
						</div>
						<label class="tchin-r__interrupteur">
							<input type="checkbox" name="<?php echo esc_attr( $nom( 'journal' ) ); ?>" value="1" <?php checked( 'yes' === $g->get_option( 'journal' ) ); ?>>
							<span class="tchin-r__glissiere" aria-hidden="true"></span>
							<span><b><?php esc_html_e( 'Écrire le détail des échanges avec Tchin', 'tchin-woocommerce' ); ?></b><small><?php esc_html_e( 'WooCommerce › État › Journaux, source « tchin ». Les clés n’y sont jamais écrites.', 'tchin-woocommerce' ); ?></small></span>
						</label>
						<p class="tchin-r__liens"><a href="https://doc.wintg.group/tchin/woocommerce/" target="_blank" rel="noopener"><?php esc_html_e( 'Guide d’installation', 'tchin-woocommerce' ); ?></a><a href="https://tchin.tech/api" target="_blank" rel="noopener"><?php esc_html_e( 'Mes clés sur tchin.tech', 'tchin-woocommerce' ); ?></a><a href="https://demo.tchin.tech/" target="_blank" rel="noopener"><?php esc_html_e( 'Playground', 'tchin-woocommerce' ); ?></a></p>
					</section>
				</div>

				<aside class="tchin-r__colonne">
					<section class="tchin-r__carte tchin-r__carte--apparence">
						<h2><?php esc_html_e( 'Apparence', 'tchin-woocommerce' ); ?></h2>
						<p class="tchin-r__aide"><?php esc_html_e( 'La feuille Tchin aux couleurs de votre boutique, n’importe quelle couleur. Le texte posé dessus se choisit tout seul, clair ou foncé.', 'tchin-woocommerce' ); ?></p>
						<?php
						self::couleur( $g, 'couleur', __( 'Boutons et menus', 'tchin-woocommerce' ), '#161616' );
						self::couleur( $g, 'accent', __( 'Accent', 'tchin-woocommerce' ), '#E17A21' );
						self::couleur( $g, 'panneau', __( 'Panneau (ordinateur)', 'tchin-woocommerce' ), '' );
						?>
						<div class="tchin-r__champ">
							<span class="tchin-r__etiquette" id="tchin-r-logo"><?php esc_html_e( 'Logo Tchin', 'tchin-woocommerce' ); ?></span>
							<div class="tchin-r__logos" role="radiogroup" aria-labelledby="tchin-r-logo">
								<?php
								$choix = array(
									'orange' => __( 'Orange', 'tchin-woocommerce' ),
									'noir'   => __( 'Noir', 'tchin-woocommerce' ),
									'accent' => __( 'Votre accent', 'tchin-woocommerce' ),
									'aucun'  => __( 'Masqué', 'tchin-woocommerce' ),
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
							<small class="tchin-r__note"><?php esc_html_e( 'Masqué : ni logo ni « sécurisé par Tchin » dans la feuille ; à la caisse, le nom du moyen s’affiche.', 'tchin-woocommerce' ); ?></small>
						</div>

						<div class="tchin-r__apercu" data-tchin-apercu aria-hidden="true" style="--tchin-r-logo-noir:url(<?php echo esc_url( WC_Gateway_Tchin::logo_complet( 'noir' ) ); ?>)">
							<div class="tchin-r__apercu-panneau">
								<span class="tchin-r__apercu-boutique"><i></i><?php echo esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?></span>
								<span class="tchin-r__apercu-petit"><?php esc_html_e( 'Vous payez', 'tchin-woocommerce' ); ?></span>
								<span class="tchin-r__apercu-titre"><?php esc_html_e( 'Commande n° 1042', 'tchin-woocommerce' ); ?></span>
								<span class="tchin-r__apercu-total">25 500 <em>FCFA</em></span>
							</div>
							<div class="tchin-r__apercu-feuille">
								<span class="tchin-r__apercu-onglets"><i><?php esc_html_e( 'Mobile', 'tchin-woocommerce' ); ?></i><b><?php esc_html_e( 'Crypto', 'tchin-woocommerce' ); ?></b><i><?php esc_html_e( 'Tchin', 'tchin-woocommerce' ); ?></i></span>
								<span class="tchin-r__apercu-champ"><?php esc_html_e( 'Votre e-mail (pour le reçu)', 'tchin-woocommerce' ); ?></span>
								<span class="tchin-r__apercu-pastille"><?php esc_html_e( 'Recommandé', 'tchin-woocommerce' ); ?></span>
								<span class="tchin-r__apercu-bouton"><?php esc_html_e( 'Payer en USDT', 'tchin-woocommerce' ); ?></span>
								<span class="tchin-r__apercu-definitif"><?php esc_html_e( 'Un paiement validé est définitif : il ne peut être ni annulé ni remboursé.', 'tchin-woocommerce' ); ?></span>
								<span class="tchin-r__apercu-marque"><?php esc_html_e( 'Paiement sécurisé par', 'tchin-woocommerce' ); ?> <i></i></span>
							</div>
						</div>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}

	/** Un sélecteur de couleur maison : la pastille, puis la palette (saturation, teinte, code, nuancier). */
	private static function couleur( WC_Gateway_Tchin $g, $cle, $titre, $defaut ) {
		$valeur = strtoupper( (string) $g->get_option( $cle ) );
		$valeur = preg_match( '/^#[0-9A-F]{6}$/', $valeur ) ? $valeur : '';
		?>
		<div class="tchin-r__champ tchin-r__couleur" data-tchin-couleur data-defaut="<?php echo esc_attr( $defaut ); ?>">
			<span class="tchin-r__etiquette"><?php echo esc_html( $titre ); ?></span>
			<input type="hidden" name="<?php echo esc_attr( $g->get_field_key( $cle ) ); ?>" value="<?php echo esc_attr( $valeur ); ?>" data-tchin-couleur-valeur data-cle="<?php echo esc_attr( $cle ); ?>">
			<button type="button" class="tchin-r__couleur-bouton" data-tchin-couleur-ouvrir aria-expanded="false">
				<i data-tchin-couleur-pastille></i><span data-tchin-couleur-texte></span>
			</button>
			<div class="tchin-r__palette" data-tchin-palette hidden>
				<div class="tchin-r__sv" data-tchin-sv><i data-tchin-sv-curseur></i></div>
				<div class="tchin-r__teinte" data-tchin-teinte><i data-tchin-teinte-curseur></i></div>
				<div class="tchin-r__hex"><span>#</span><input type="text" maxlength="6" spellcheck="false" autocomplete="off" data-tchin-hex aria-label="<?php esc_attr_e( 'Code de la couleur', 'tchin-woocommerce' ); ?>"></div>
				<div class="tchin-r__nuancier">
					<?php foreach ( self::NUANCIER as $c ) : ?>
						<button type="button" data-tchin-nuance="<?php echo esc_attr( $c ); ?>" style="background:<?php echo esc_attr( $c ); ?>" aria-label="<?php echo esc_attr( $c ); ?>"></button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="tchin-r__couleur-tchin" data-tchin-couleur-tchin><?php echo '' === $defaut ? esc_html__( 'Comme les boutons', 'tchin-woocommerce' ) : esc_html__( 'La couleur de Tchin', 'tchin-woocommerce' ); ?></button>
			</div>
		</div>
		<?php
	}
}
