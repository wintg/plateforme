<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Letou dans le paiement (18 oct. 2026) : l'assistant qui aide le client sur la page de paiement
 * d'un lien, et qui écrit le rapport du soir du marchand. OpenAI (clé et modèles réglés par
 * l'admin dans /wintg/liens). Letou connaît l'entreprise du marchand (ce que Tchin en sait) et
 * APPREND des autres clients : les échanges jugés utiles et les chiffres de réussite par réseau
 * reviennent dans ses consignes.
 */
class Letou
{
    public const MODELE_DEFAUT = 'gpt-5-mini';

    public static function cle(): ?string
    {
        $c = trim((string) Setting::getSecret('openai_cle'));

        return $c !== '' ? $c : null;
    }

    public static function actif(): bool
    {
        return self::cle() !== null && (bool) Setting::get('letou_paiement', true);
    }

    public static function modele(): string
    {
        return (string) (Setting::get('letou_modele') ?: self::MODELE_DEFAUT);
    }

    public static function modeleRapport(): string
    {
        return (string) (Setting::get('letou_modele_rapport') ?: self::MODELE_DEFAUT);
    }

    /** Un appel à OpenAI (API Responses). Rend le texte, ou null. */
    public static function demander(string $consignes, string|array $entree, ?string $modele = null, int $max = 600): ?string
    {
        $cle = self::cle();
        if (! $cle) {
            return null;
        }
        try {
            $modele = $modele ?: self::modele();
            $corps = ['model' => $modele, 'instructions' => $consignes, 'input' => $entree, 'max_output_tokens' => $max];
            // Les modèles qui raisonnent (gpt-5, o…) : raisonnement minimal et de la place en plus,
            // sinon le raisonnement mange toute la limite et la réponse sort vide (19 oct. 2026).
            if (preg_match('/^(gpt-5|o\d)/', $modele)) {
                $corps['reasoning'] = ['effort' => 'minimal'];
                $corps['max_output_tokens'] = $max + 2000;
            }
            $r = Http::withToken($cle)->timeout(45)->acceptJson()->post('https://api.openai.com/v1/responses', $corps);
            if (! $r->successful()) {
                Log::warning('Letou OpenAI '.$r->status().' : '.Str::limit($r->body(), 300));

                return null;
            }
            $texte = '';
            foreach ((array) $r->json('output', []) as $bloc) {
                foreach ((array) ($bloc['content'] ?? []) as $c) {
                    if (($c['type'] ?? '') === 'output_text') {
                        $texte .= $c['text'];
                    }
                }
            }
            $texte = trim(str_replace(['—', '–'], '-', $texte));

            return $texte !== '' ? $texte : null;
        } catch (\Throwable $e) {
            Log::warning('Letou OpenAI : '.$e->getMessage());

            return null;
        }
    }

    /** Ce que Tchin sait de l'entreprise du marchand, en quelques lignes. */
    public static function contexteMarchand(PaymentLink $l): string
    {
        $u = $l->user;
        $liens = PaymentLink::where('user_id', $l->user_id)->whereNull('api_app_id')->where('active', true)->latest()->take(8)
            ->get(['title', 'amount', 'is_fixed'])->map(fn ($x) => '- '.$x->title.($x->is_fixed && $x->amount ? ' ('.number_format((int) $x->amount, 0, ',', ' ').' F)' : ''))->implode("\n");
        $ventes = Transaction::where('user_id', $l->user_id)->where('status', 'completed')->where('env', 'live')->whereIn('type', ['payment', 'payin'])
            ->where('created_at', '>=', now()->subDays(90))->count();

        return "Marchand : ".($u?->business_name ?: 'un marchand Tchin').($u && ($u->kyc_status ?? '') === 'approved' ? ' (identité vérifiée par Tchin)' : '')."\n"
            ."Pays du marchand : ".($u?->country ?: 'Togo')."\n"
            ."Ventes réussies sur 90 jours : ".$ventes."\n"
            ."Ce qu'il vend sur Tchin :\n".($liens ?: '- (pas d\'autre lien)')."\n"
            ."Ce lien : ".$l->title.($l->description ? ' - '.$l->description : '')."\n"
            ."Prix : ".($l->is_fixed && $l->amount ? number_format((int) $l->amount, 0, ',', ' ').' F CFA' : 'libre, le client choisit')."\n"
            ."Moyens acceptés : ".['momo' => 'Mobile Money', 'crypto' => 'crypto', 'both' => 'Mobile Money et crypto'][$l->payment_methods ?: 'momo']
            .($l->kind === 'formulaire' ? "\nC'est un formulaire : le client répond aux questions puis paie." : '')
            .($l->isSandbox() ? "\nMODE TEST : aucun argent réel ; le client peut payer avec le compte test (numéro 71 00 00 58, mot de passe donné par le marchand)." : '');
    }

    /** Ce que Letou a appris des autres clients : réussite par réseau (30 jours) et réponses jugées utiles. */
    public static function experience(): string
    {
        return Cache::remember('letou_experience', now()->addHour(), function () {
            $reseaux = Transaction::where('env', 'live')->whereIn('type', ['payment', 'payin'])->whereNotNull('payment_link_id')
                ->where('created_at', '>=', now()->subDays(30))->selectRaw("method, country, COUNT(*) n, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) ok")
                ->groupBy('method', 'country')->having('n', '>=', 5)->orderByDesc('n')->limit(10)->get()
                ->map(fn ($r) => '- '.Payments::methodName((string) $r->method).' ('.$r->country.') : '.round($r->ok / max(1, $r->n) * 100).' % de réussite ('.$r->n.' essais)')->implode("\n");
            $utiles = DB::table('letou_echanges')->where('utile', true)->latest()->limit(12)->get(['question', 'reponse'])
                ->map(fn ($e) => "Q : ".Str::limit($e->question, 160)."\nR : ".Str::limit($e->reponse, 300))->implode("\n\n");

            return "Réussite des paiements par réseau (30 derniers jours) :\n".($reseaux ?: '- pas encore assez de données')
                ."\n\nRéponses que d'autres clients ont trouvées utiles :\n".($utiles ?: '- aucune pour l\'instant');
        });
    }

    public static function consignesClient(PaymentLink $l): string
    {
        return "Tu es Letou, l'assistant de Tchin (plateforme de paiement Mobile Money et crypto au Togo, au Bénin et au Burkina Faso). "
            ."Tu aides un CLIENT à payer sur la page de paiement d'un marchand. Réponds en français simple, en 2 à 4 phrases courtes, chaleureuses et concrètes, en vouvoyant toujours le client. "
            ."N'utilise jamais de tiret long (—) : seulement « - ». "
            ."Règles strictes : ne demande JAMAIS un code secret, un PIN, un mot de passe Mobile Money ou une phrase de récupération ; rappelle si besoin qu'on ne les donne à personne. "
            ."Ne promets ni remboursement ni réduction ; pour un litige sur la commande, dis de contacter le marchand. N'invente pas d'informations sur le produit. "
            ."Le code secret Mobile Money se tape seulement sur le téléphone du client, quand la demande de l'opérateur arrive. "
            ."En crypto : envoyer le montant exact affiché, sur le bon réseau, avant la fin du minuteur. "
            ."Si une question sort du paiement, réponds brièvement puis ramène au paiement. "
            ."N'invente JAMAIS un code USSD, un menu ou une étape : utilise seulement le guide ci-dessous ; si tu ne sais pas, dis de suivre la page.\n\n"
            .self::guidePage($l)."\n\n".self::contexteMarchand($l)."\n\n".self::experience();
    }

    /** Comment marche VRAIMENT cette page de paiement (19 oct. 2026) : les étapes et chaque réseau ouvert. */
    public static function guidePage(PaymentLink $l): string
    {
        $g = "Guide de la page de paiement :\n"
            ."- En haut : le marchand, ce que le client paie et le montant".($l->is_fixed ? ' ('.number_format((int) $l->amount, 0, ',', ' ').' FCFA)' : ' (le client le saisit, 100 FCFA minimum)').".\n"
            ."- Mobile Money : son e-mail pour le reçu (facultatif), son pays dans la liste, le réseau (le logo à gauche du numéro, on le touche pour changer), son numéro, puis le bouton Payer.\n"
            ."- Rien n'est débité tant que le client n'a pas validé sur son téléphone ; la page se met à jour toute seule.\n";
        if ($l->isSandbox()) {
            $g .= "- Ce lien est en MODE TEST : aucun argent réel ; on paie avec un compte de test (numéro et mot de passe donnés par le marchand).\n";
        }
        foreach (\App\Support\Pays::actifs() as $c) {
            foreach ((array) (config('operators.methods')[$c['code']] ?? []) as $m) {
                if (empty($m['active'])) {
                    continue;
                }
                $f = match ($m['flow'] ?? '') {
                    'otp' => 'il compose d\'abord '.str_replace('{montant}', $l->is_fixed ? (string) (int) $l->amount : 'MONTANT', $m['ussd'] ?? 'le code indiqué sur la page').' sur son téléphone pour obtenir un code, le tape dans la page, puis Payer',
                    'redirect' => 'après Payer, l\'application '.$m['name'].' s\'ouvre pour confirmer, puis il revient sur la page',
                    default => 'après Payer, une demande arrive sur son téléphone : il tape son code secret '.$m['name'].' pour valider',
                };
                $g .= '- '.$c['name'].', '.$m['name'].' : '.$f.".\n";
            }
        }
        if (\App\Services\PaiementsCrypto::accepte($l)) {
            $g .= "- Crypto : il choisit la crypto dans la liste, touche Payer, puis envoie le montant EXACT affiché à l'adresse affichée, sur le bon réseau, avant la fin du minuteur. "
                ."Sur téléphone il touche son portefeuille (TronLink, Trust Wallet, OKX, MetaMask, Phantom...) qui s'ouvre avec le paiement prêt ; sur ordinateur il scanne le QR code. Pour Gram, le commentaire affiché est obligatoire.\n";
        }

        return $g;
    }

    /** La réponse au client (et l'échange gardé pour apprendre). */
    public static function repondreClient(PaymentLink $l, string $question, array $historique = []): ?array
    {
        $entree = [];
        foreach (array_slice($historique, -6) as $h) {
            if (in_array($h['role'] ?? '', ['user', 'assistant'], true) && is_string($h['texte'] ?? null)) {
                $entree[] = ['role' => $h['role'], 'content' => Str::limit($h['texte'], 800)];
            }
        }
        $entree[] = ['role' => 'user', 'content' => Str::limit($question, 800)];
        $reponse = self::demander(self::consignesClient($l), $entree, self::modele(), 400);
        if (! $reponse) {
            return null;
        }
        $id = DB::table('letou_echanges')->insertGetId([
            'payment_link_id' => $l->id, 'user_id' => $l->user_id, 'question' => Str::limit($question, 1000), 'reponse' => Str::limit($reponse, 4000),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['id' => $id, 'texte' => $reponse];
    }
}
