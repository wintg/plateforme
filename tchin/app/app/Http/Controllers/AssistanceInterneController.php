<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AideTchin;
use App\Services\DemandesCompte;
use App\Services\PaiementsConversation;
use App\Support\GardeIA;
use App\Support\MasqueDonnees;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * L'accès interne de l'assistance WhatsApp (Espace Wintg, 4 nov. 2026) : la même base de connaissances que Letou
 * (aide_tchin), l'état d'un paiement, et la demande de déblocage d'un compte suspendu. Seule l'assistance l'appelle :
 * chaque appel est signé (HMAC-SHA256 de « horodatage.corps » avec la clé partagée ASSISTANCE_INTERNE_CLE) et daté
 * (5 minutes au plus). Personne ne se connecte à un compte par là : rien n'est lu ni changé sur un compte, sauf le
 * dépôt d'une demande de déblocage, que l'équipe accepte ou refuse dans /wintg/demandes.
 */
class AssistanceInterneController extends Controller
{
    public function __invoke(Request $request)
    {
        $cle = (string) config('services.assistance_interne.cle');
        $ts = (int) $request->header('X-Horodatage');
        $sig = (string) $request->header('X-Signature');
        if ($cle === '' || abs(time() - $ts) > 300 || ! hash_equals(hash_hmac('sha256', $ts.'.'.$request->getContent(), $cle), $sig)) {
            abort(403);
        }

        try {
            return response()->json(match ((string) $request->input('quoi')) {
                'aide' => ['ok' => true] + AideTchin::chercher(Str::limit((string) $request->input('question'), 300, '')),
                'paiement' => ['ok' => true] + MasqueDonnees::appliquer(GardeIA::proteger(PaiementsConversation::etat((string) $request->input('lien')))),
                'deblocage' => $this->deblocage($request),
                'statut_whatsapp' => $this->statutWhatsApp($request),
                default => ['ok' => false, 'erreur' => 'Demande inconnue.'],
            });
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'erreur' => $e->getMessage()]);
        }
    }

    /**
     * L'état d'un message WhatsApp envoyé par Tchin (9 nov. 2026), passé par le webhook de l'Espace : gardé 2 jours
     * (WhatsAppTchin::suivre l'attend) ; un échec qui arrive après la réponse de Letou est écrit dans sa discussion.
     */
    private function statutWhatsApp(Request $r): array
    {
        $id = (string) $r->input('wamid');
        if (! preg_match('/^wamid\.[A-Za-z0-9+\/=_-]{10,300}$/', $id)) {
            return ['ok' => false, 'erreur' => 'Message inconnu.'];
        }
        $s = ['statut' => (string) $r->input('statut'), 'code' => $r->input('code') !== null ? (int) $r->input('code') : null,
            'titre' => Str::limit((string) $r->input('titre'), 200, ''), 'details' => Str::limit((string) $r->input('details'), 300, '')];
        // Un état ne recule pas (un « remis » arrivé après « lu » ne change rien), sauf l'échec.
        $rang = ['sent' => 1, 'delivered' => 2, 'read' => 3, 'failed' => 4];
        $avant = \Illuminate\Support\Facades\Cache::get('wa-statut:'.$id);
        if (! is_array($avant) || ($rang[$s['statut']] ?? 0) > ($rang[$avant['statut'] ?? ''] ?? 0)) {
            \Illuminate\Support\Facades\Cache::put('wa-statut:'.$id, $s, now()->addDays(2));
        }
        if ($s['statut'] === 'failed' && is_array($suivi = \Illuminate\Support\Facades\Cache::pull('wa-envoi:'.$id))) {
            \App\Services\WhatsAppTchin::echecEnvoi($suivi, $s);
        }

        return ['ok' => true];
    }

    /**
     * Une demande de déblocage venue de WhatsApp. La réponse pour le client est la même que le compte existe ou non
     * (personne ne peut deviner les adresses des comptes) ; « pour_equipe » dit à l'équipe ce qui s'est passé.
     */
    private function deblocage(Request $r): array
    {
        $email = strtolower(trim((string) $r->input('email')));
        $explication = Str::limit(trim(strip_tags((string) $r->input('explication'))), 1500, '');
        $numero = preg_replace('/\D/', '', (string) $r->input('numero'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'erreur' => 'Adresse e-mail invalide.'];
        }
        $client = 'C’est transmis. Si un compte Tchin suspendu correspond à cette adresse, l’équipe étudie la demande et répond par e-mail, en général sous 24 à 48 h.';
        $u = User::where('email', $email)->first();
        if (! $u || $u->closed_at) {
            return ['ok' => true, 'pour_client' => $client, 'pour_equipe' => 'Aucun compte ouvert avec cette adresse : rien n’a été déposé.'];
        }
        if (! $u->blocked) {
            return ['ok' => true, 'pour_client' => $client, 'pour_equipe' => 'Le compte #'.$u->id.' n’est pas suspendu : rien n’a été déposé.'];
        }
        // Le numéro WhatsApp qui écrit est-il celui du compte ? Une indication pour l'équipe, rien de plus.
        $compte = preg_replace('/\D/', '', (string) ($u->whatsapp ?? ''));
        $meme = $numero !== '' && $compte !== '' && (str_ends_with($numero, substr($compte, -8)) || str_ends_with($compte, substr($numero, -8)));
        try {
            $d = DemandesCompte::deposer($u, 'deblocage', [
                'explication' => $explication !== '' ? $explication : 'Demande de déblocage reçue par l’assistance WhatsApp.',
                'analyse' => 'Reçue par l’assistance WhatsApp (sans connexion au compte), depuis le +'.substr($numero, 0, 3).'••••'.substr($numero, -2).'. '
                    .($meme ? 'Ce numéro est celui du compte.' : ($compte !== '' ? 'Ce numéro N’EST PAS celui du compte : vérifiez l’identité avant de décider.' : 'Le compte n’a pas de numéro WhatsApp : vérifiez l’identité avant de décider.')),
                'avis' => 'a_verifier',
            ], null);
        } catch (\DomainException $e) {
            return ['ok' => true, 'pour_client' => $client, 'pour_equipe' => 'Pas de nouvelle demande : '.$e->getMessage()];
        }
        Log::info('assistance.deblocage', ['user' => $u->id, 'demande' => $d->id, 'meme_numero' => $meme]);

        return ['ok' => true, 'pour_client' => $client, 'pour_equipe' => 'Demande de déblocage n° '.$d->id.' déposée pour le compte #'.$u->id.($meme ? ' (même numéro WhatsApp).' : ' (numéro WhatsApp différent : à vérifier).')];
    }
}
