<?php
/**
 * Tchin - kit PHP (serveur). Créer un paiement, lire son état, vérifier un webhook.
 * Documentation : https://doc.wintg.group
 *
 *   require 'src/Tchin.php';
 *   $tchin = new Tchin\Client('tchin_pk_…', 'tchin_sk_…');
 *   $p = $tchin->creerPaiement(5000, 'Commande #12', 'https://votre-site.com/webhook-tchin');
 *   // donnez $p['token'] à votre page : TchinPay.open({ token: … })
 */

namespace Tchin;

class Client
{
    public const API = 'https://tchin.tech/api/v1';

    public function __construct(private string $clePublique, private string $cleSecrete, private string $api = self::API) {}

    /** Crée un paiement. Rend ['token' => …, 'payment_url' => …, 'env' => 'test'|'live']. */
    public function creerPaiement(int $montant, string $description, ?string $callbackUrl = null, array $options = []): array
    {
        return $this->appeler('POST', '/payments', array_filter([
            'amount' => $montant,
            'description' => $description,
            'callback_url' => $callbackUrl,
        ] + $options, fn ($v) => $v !== null));
    }

    /** L'état d'un paiement : pending | completed | failed | cancelled. */
    public function etatPaiement(string $token): array
    {
        return $this->appeler('GET', '/payments/'.rawurlencode($token).'/status');
    }

    /**
     * Crée un abonnement : le client l'accepte et choisit son moyen (Mobile Money, crypto, compte Tchin)
     * dans la feuille. Rend ['token' => …, 'subscription' => [...]] ; ouvrez TchinPay.open({ token }).
     * $intervalle : monthly | quarterly | biannual | yearly.
     */
    public function creerAbonnement(int $montant, string $nomOffre, string $intervalle = 'monthly', ?string $callbackUrl = null, array $options = []): array
    {
        return $this->appeler('POST', '/subscriptions', array_filter([
            'amount' => $montant,
            'plan_name' => $nomOffre,
            'interval' => $intervalle,
            'callback_url' => $callbackUrl,
        ] + $options, fn ($v) => $v !== null));
    }

    /** Les abonnements de l'application ($statut : active, past_due, pending, cancelled, expired). */
    public function abonnements(?string $statut = null): array
    {
        return $this->appeler('GET', '/subscriptions'.($statut ? '?status='.rawurlencode($statut) : ''));
    }

    public function abonnement(string $reference): array
    {
        return $this->appeler('GET', '/subscriptions/'.rawurlencode($reference));
    }

    public function resilierAbonnement(string $reference): array
    {
        return $this->appeler('POST', '/subscriptions/'.rawurlencode($reference).'/cancel');
    }

    /**
     * Envoie de l'argent à un client ($montant en F CFA) : dans la feuille (TchinPay.receive({ token })), il choisit
     * Mobile Money (pays, réseau, numéro) ou crypto (son adresse). $options : env, message, external_ref, customer_email.
     */
    public function creerVersement(float $montant, array $options = [], ?string $callbackUrl = null): array
    {
        return $this->appeler('POST', '/payouts/links', array_filter([
            'amount' => $montant,
            'callback_url' => $callbackUrl,
        ] + $options, fn ($v) => $v !== null));
    }

    /** L'état d'un versement : open | processing | completed | failed | cancelled. */
    public function versement(string $token): array
    {
        return $this->appeler('GET', '/payouts/links/'.rawurlencode($token));
    }

    public function annulerVersement(string $token): array
    {
        return $this->appeler('POST', '/payouts/links/'.rawurlencode($token).'/cancel');
    }

    /** Le solde du compte. */
    public function solde(): array
    {
        return $this->appeler('GET', '/balance');
    }

    /**
     * Vérifie un webhook reçu (POST, champ « data »). Rend les données si la signature est bonne, sinon null.
     * Usage : $d = $tchin->verifierWebhook($_POST['data'] ?? []);
     */
    public function verifierWebhook(array $data, int $toleranceSecondes = 600): ?array
    {
        $ts = (int) ($data['timestamp'] ?? 0);
        if (! $ts || abs(time() - $ts) > $toleranceSecondes) {
            return null;
        }
        $chaine = implode('.', [$ts, $data['reference'] ?? '', $data['token'] ?? '', $data['status'] ?? '', $data['amount'] ?? '', $data['net'] ?? '', $data['mode'] ?? '']);
        $attendue = hash_hmac('sha256', $chaine, $this->cleSecrete);

        return hash_equals($attendue, (string) ($data['signature'] ?? '')) ? $data : null;
    }

    private function appeler(string $methode, string $chemin, array $corps = []): array
    {
        $c = curl_init($this->api.$chemin);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $methode,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'TCHIN-PUBLIC-KEY: '.$this->clePublique,
                'TCHIN-PRIVATE-KEY: '.$this->cleSecrete,
            ],
        ]);
        if ($methode !== 'GET') {
            curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($corps));
        }
        $reponse = curl_exec($c);
        $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        $erreur = curl_error($c);
        curl_close($c);
        if ($reponse === false) {
            throw new \RuntimeException('Tchin injoignable : '.$erreur);
        }
        $json = json_decode($reponse, true) ?: [];
        if ($code >= 400 || ($json['success'] ?? true) === false) {
            throw new \RuntimeException($json['message'] ?? ('Erreur Tchin (HTTP '.$code.')'));
        }

        return $json;
    }
}
