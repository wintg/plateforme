<?php
/**
 * Le cœur : mettre une commande à jour d'après l'état lu CHEZ TCHIN (GET /payments/{token}/status), jamais d'après ce
 * que dit le navigateur. Appelé par le webhook (après sa signature), par le retour du client, par la page de
 * remerciement et par la vérification de rattrapage (toutes les 5 minutes). Un verrou par commande : deux appels en
 * même temps ne payent pas deux fois la même commande.
 *
 * @package Tchin
 */

defined( 'ABSPATH' ) || exit;

class Tchin_Commandes {

	const META_TOKEN   = '_tchin_token';
	const META_MONTANT = '_tchin_montant';
	const META_MODE    = '_tchin_mode';
	const META_STATUT  = '_tchin_statut';
	const META_MOYEN   = '_tchin_moyen';

	public static function brancher() {
		add_action( 'tchin_rattraper', array( __CLASS__, 'rattraper' ) ); // toutes les 5 minutes (voir tchin.php)
		add_action( 'wp_ajax_tchin_confirmer', array( __CLASS__, 'ajax_confirmer' ) );
		add_action( 'wp_ajax_nopriv_tchin_confirmer', array( __CLASS__, 'ajax_confirmer' ) );
		add_action( 'woocommerce_thankyou_tchin', array( __CLASS__, 'merci' ), 5 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'fiche_admin' ) );
	}

	/** Un réglage de Tchin (gardé pour les appels de la version 1.0). */
	public static function reglage( $cle, $defaut = '' ) {
		$v = Tchin_Options::get( $cle );
		return '' !== $v ? $v : $defaut;
	}

	/** La passerelle (ses réglages), ou null si elle n'est pas chargée. */
	public static function passerelle() {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return null;
		}
		$toutes = WC()->payment_gateways()->payment_gateways();
		return isset( $toutes['tchin'] ) ? $toutes['tchin'] : null;
	}

	public static function api() {
		return Tchin_Options::api();
	}

	public static function journal( $message, $niveau = 'info' ) {
		Tchin_Options::journal( $message, $niveau );
	}

	/** La commande Tchin qui porte ce token, ou null. */
	public static function par_token( $token ) {
		if ( ! preg_match( '/^[a-z0-9]{8,32}$/i', (string) $token ) ) {
			return null;
		}
		$liste = wc_get_orders(
			array(
				'limit'          => 1,
				'payment_method' => 'tchin',
				'meta_query'     => array( array( 'key' => self::META_TOKEN, 'value' => $token ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $liste ? $liste[0] : null;
	}

	/**
	 * Lit l'état chez Tchin et met la commande à jour. Rend « completed », « pending », « failed », « cancelled »,
	 * ou une WP_Error.
	 */
	public static function synchroniser( WC_Order $commande, $source = 'verification' ) {
		$token = (string) $commande->get_meta( self::META_TOKEN );
		if ( '' === $token || 'tchin' !== $commande->get_payment_method() ) {
			return new WP_Error( 'tchin_commande', __( 'Cette commande n’est pas payée par Tchin.', 'tchin' ) );
		}
		if ( $commande->is_paid() ) {
			return 'completed';
		}
		if ( ! self::verrouiller( $commande->get_id() ) ) {
			return 'pending'; // une autre vérification est en cours : elle s'en charge
		}
		try {
			$etat = self::api()->etat_paiement( $token );
			if ( is_wp_error( $etat ) ) {
				return $etat;
			}
			$statut = isset( $etat['status'] ) ? (string) $etat['status'] : 'pending';
			$moyen  = isset( $etat['method'] ) ? sanitize_text_field( (string) $etat['method'] ) : '';

			// Le token rendu est bien celui de la commande, et le mode celui de sa création.
			if ( ! hash_equals( $token, (string) ( isset( $etat['token'] ) ? $etat['token'] : '' ) ) ) {
				return new WP_Error( 'tchin_token', 'Token différent.' );
			}
			$mode = (string) $commande->get_meta( self::META_MODE );
			if ( '' !== $mode && isset( $etat['env'] ) && $etat['env'] !== $mode ) {
				$commande->add_order_note( __( 'Tchin : le mode du paiement ne correspond pas à celui de la commande. Rien n’a été validé.', 'tchin' ) );
				return new WP_Error( 'tchin_mode', 'Mode différent.' );
			}

			if ( 'completed' === $statut ) {
				self::payer( $commande, $etat, $moyen, $source );
				return 'completed';
			}

			if ( $statut !== $commande->get_meta( self::META_STATUT ) ) {
				$commande->update_meta_data( self::META_STATUT, $statut );
				if ( 'failed' === $statut ) {
					// Un essai refusé : le client peut réessayer dans la feuille avec le même token. La commande reste à payer.
					$commande->add_order_note( __( 'Tchin : une tentative de paiement a été refusée (code faux, solde du client insuffisant ou demande expirée). Le client peut réessayer.', 'tchin' ) );
				} elseif ( 'cancelled' === $statut ) {
					$commande->add_order_note( __( 'Tchin : le paiement a été annulé.', 'tchin' ) );
				}
				$commande->save();
			}
			return $statut;
		} finally {
			self::deverrouiller( $commande->get_id() );
		}
	}

	/** Payée chez Tchin : on vérifie le montant, puis WooCommerce valide la commande (stock, e-mails…), une seule fois. */
	private static function payer( WC_Order $commande, array $etat, $moyen, $source ) {
		$attendu = (int) $commande->get_meta( self::META_MONTANT );
		$recu    = isset( $etat['amount'] ) ? (int) $etat['amount'] : -1;
		$total   = (int) round( (float) $commande->get_total() );
		$test    = 'test' === (string) $commande->get_meta( self::META_MODE );

		if ( $recu !== $attendu || $attendu !== $total ) {
			$commande->update_status(
				'on-hold',
				sprintf(
					/* translators: 1: montant payé, 2: total de la commande */
					__( 'Tchin : paiement reçu de %1$s F mais la commande est de %2$s F. À vérifier avant de livrer.', 'tchin' ),
					number_format_i18n( $recu ),
					number_format_i18n( $total )
				)
			);
			return;
		}

		$commande->update_meta_data( self::META_STATUT, 'completed' );
		if ( '' !== $moyen ) {
			$commande->update_meta_data( self::META_MOYEN, $moyen );
		}
		$commande->save();
		$commande->payment_complete( (string) $commande->get_meta( self::META_TOKEN ) );
		$commande->add_order_note(
			sprintf(
				/* translators: 1: montant, 2: moyen de paiement, 3: mention du mode test */
				__( 'Paiement Tchin reçu : %1$s F, par %2$s.%3$s', 'tchin' ),
				number_format_i18n( $recu ),
				'' !== $moyen ? self::nom_moyen( $moyen ) : __( 'Tchin', 'tchin' ),
				$test ? ' ' . __( '(Mode test : aucun argent réel.)', 'tchin' ) : ''
			)
		);
		self::journal( 'Commande #' . $commande->get_id() . ' payée (' . $source . ').' );
	}

	public static function nom_moyen( $code ) {
		return Tchin_Options::nom_moyen( $code );
	}

	// ------------------------------------------------------------------ le verrou

	private static function verrouiller( $id ) {
		$cle = 'tchin_verrou_' . (int) $id;
		if ( add_option( $cle, time(), '', 'no' ) ) {
			return true;
		}
		if ( (int) get_option( $cle ) < time() - 60 ) { // un verrou oublié (plus d'une minute) ne bloque pas pour toujours
			delete_option( $cle );
			return add_option( $cle, time(), '', 'no' );
		}
		return false;
	}

	private static function deverrouiller( $id ) {
		delete_option( 'tchin_verrou_' . (int) $id );
	}

	// ------------------------------------------------------------------ le retour du client (page de paiement)

	/**
	 * La feuille dit « payé » : la page demande à notre serveur de vérifier chez Tchin. Protégé par la clé de la
	 * commande (dans l'adresse de la page de paiement) et un jeton WordPress ; la réponse ne dit rien d'autre que l'état.
	 */
	public static function ajax_confirmer() {
		$id  = isset( $_POST['commande'] ) ? absint( wp_unslash( $_POST['commande'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$cle = isset( $_POST['cle'] ) ? sanitize_text_field( wp_unslash( $_POST['cle'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $id || ! check_ajax_referer( 'tchin-confirmer-' . $id, 'jeton', false ) ) {
			wp_send_json_error( array( 'message' => __( 'La page a expiré : rechargez-la.', 'tchin' ) ), 403 );
		}
		$commande = wc_get_order( $id );
		if ( ! $commande || '' === $cle || ! hash_equals( $commande->get_order_key(), $cle ) ) {
			wp_send_json_error( array( 'message' => __( 'Commande introuvable.', 'tchin' ) ), 404 );
		}
		$leger = ! empty( $_POST['leger'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $leger || get_transient( 'tchin_vu_' . $id ) ) {
			// Le coup d'œil de la page (ou une vérification il y a moins de 5 s) : la commande seule, sans appeler Tchin.
			$statut = $commande->is_paid() ? 'completed' : 'pending';
		} else {
			set_transient( 'tchin_vu_' . $id, 1, 5 );
			$statut = self::synchroniser( $commande, 'retour du client' );
		}
		if ( is_wp_error( $statut ) ) {
			wp_send_json_error( array( 'message' => $statut->get_error_message() ), 502 );
		}
		$payee = 'completed' === $statut;
		wp_send_json_success(
			array(
				'payee'    => $payee,
				'statut'   => $statut,
				'redirect' => $payee ? $commande->get_checkout_order_received_url() : '',
			)
		);
	}

	/** La page de remerciement : si le webhook n'est pas encore arrivé, on vérifie tout de suite. */
	public static function merci( $id ) {
		$commande = wc_get_order( $id );
		if ( $commande && ! $commande->is_paid() && $commande->get_meta( self::META_TOKEN ) ) {
			self::synchroniser( $commande, 'page de remerciement' );
		}
	}

	// ------------------------------------------------------------------ le rattrapage

	/** Les commandes Tchin encore à payer des 48 dernières heures : leur état est relu chez Tchin. */
	public static function rattraper() {
		$liste = wc_get_orders(
			array(
				'limit'          => 25,
				'payment_method' => 'tchin',
				'status'         => array( 'pending', 'failed' ),
				'date_created'   => '>' . ( time() - 2 * DAY_IN_SECONDS ),
				'meta_query'     => array( array( 'key' => self::META_TOKEN, 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $liste as $commande ) {
			self::synchroniser( $commande, 'rattrapage' );
		}
	}

	// ------------------------------------------------------------------ dans l'administration

	public static function fiche_admin( $commande ) {
		if ( ! $commande instanceof WC_Order || 'tchin' !== $commande->get_payment_method() ) {
			return;
		}
		$token = (string) $commande->get_meta( self::META_TOKEN );
		if ( '' === $token ) {
			return;
		}
		$mode  = (string) $commande->get_meta( self::META_MODE );
		$moyen = (string) $commande->get_meta( self::META_MOYEN );
		echo '<div class="tchin-wc-fiche"><h3>' . esc_html__( 'Tchin', 'tchin' ) . '</h3><p>';
		echo esc_html__( 'Référence', 'tchin' ) . ' : <code>' . esc_html( $token ) . '</code><br>';
		echo esc_html__( 'Mode', 'tchin' ) . ' : ' . esc_html( 'test' === $mode ? __( 'test (aucun argent réel)', 'tchin' ) : __( 'réel', 'tchin' ) );
		if ( '' !== $moyen ) {
			echo '<br>' . esc_html__( 'Payé par', 'tchin' ) . ' : ' . esc_html( self::nom_moyen( $moyen ) );
		}
		echo '</p></div>';
	}
}
