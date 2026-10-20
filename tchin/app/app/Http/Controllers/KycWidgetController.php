<?php

namespace App\Http\Controllers;

use App\Models\KycApiVerification;
use App\Services\VerificationsApi;
use App\Support\Kyc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * La fenêtre de vérification que le site d'un marchand ouvre avec js/tchin-kyc.js
 * (17 oct. 2026). Elle vit dans une iframe sur un autre site : ni session, ni
 * jeton CSRF (le cookie n'y passe pas) ; c'est l'identifiant de la vérification
 * qui ouvre la porte, et un dossier ne s'envoie qu'une fois.
 *
 *  - téléphone (?vue=feuille, ou ouvert depuis le code QR) : le formulaire par étapes ;
 *  - ordinateur (?vue=qr) : notre code QR, qui ouvre cette page sur le téléphone,
 *    puis le suivi jusqu'au verdict.
 */
class KycWidgetController extends Controller
{
    public function page(Request $request, string $jeton)
    {
        $v = $this->trouver($jeton);
        $telephone = (bool) preg_match('/Mobi|Android|iPhone|iPod|iPad/i', (string) $request->userAgent());
        $vue = $request->query('vue');
        $mode = $vue === 'qr' || ($vue !== 'feuille' && ! $telephone) ? 'qr' : 'formulaire';

        if ($mode === 'formulaire' && $v->statut === 'cree') {
            $v->forceFill(['statut' => 'ouvert', 'ouvert_le' => now()])->save();
        }

        return response()->view('pages.kyc-widget', [
            'v'      => $v,
            'mode'   => $mode,
            'integre' => in_array($vue, ['qr', 'feuille'], true),
            'config' => [
                'comptes'       => ['individuel' => Kyc::COMPTES['individuel'][0]],
                'pieces'        => ['individuel' => collect(Kyc::PIECES_PAR_COMPTE['individuel'])->map(fn ($p) => ['cle' => $p, 'nom' => Kyc::PIECES[$p], 'court' => Kyc::PIECES_COURTES[$p] ?? Kyc::PIECES[$p]])->values()],
                'ancien'        => ['type_compte' => 'individuel', 'doc_type' => null],
                'naissanceMax'  => now()->subYears(Kyc::AGE_MINIMUM)->toDateString(),
                'ageMin'        => Kyc::AGE_MINIMUM,
                'expirationMin' => now()->addMonthsNoOverflow(3)->toDateString(),
                'sansCompte'    => true,
                'ajax'          => true,
            ],
        ]);
    }

    /** Le dossier du client du marchand : une seule fois, puis le moteur (ou la simulation en test). */
    public function envoyer(Request $request, string $jeton)
    {
        $v = $this->trouver($jeton);
        if (! in_array($v->statut, ['cree', 'ouvert'], true)) {
            return response()->json(['message' => $v->statut === 'expire' ? 'Cette vérification a expiré.' : 'Ce dossier a déjà été envoyé.', 'statut' => $v->statutApi()], 409);
        }

        // Le validateur à la main : le site ne répond en JSON que sous api/* (bootstrap/app.php),
        // et la fenêtre attend toujours du JSON (une redirection passerait pour un succès).
        $validateur = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'nom'            => 'required|string|max:80',
            'prenom'         => 'required|string|max:80',
            'date_naissance' => 'required|date|after:1900-01-01|before_or_equal:'.now()->subYears(Kyc::AGE_MINIMUM)->toDateString(),
            'doc_type'       => 'required|in:'.implode(',', Kyc::PIECES_PAR_COMPTE['individuel']),
            'doc_numero'     => 'required|string|min:4|max:40',
            'doc_expiration' => 'required|date|after_or_equal:'.now()->addMonthsNoOverflow(3)->toDateString(),
            'vivacite'       => ['nullable', 'string', 'max:40', 'regex:/^(non|[a-z,]+)$/'],
            'doc_recto'      => 'required|image|max:10240',
            'doc_verso'      => 'nullable|image|max:10240',
            'selfie'         => 'required|string',
        ], [
            'nom.required'                   => 'Indiquez votre nom de famille.',
            'prenom.required'                => 'Indiquez votre prénom.',
            'date_naissance.required'        => 'Indiquez votre date de naissance.',
            'date_naissance.before_or_equal' => 'Il faut avoir au moins '.Kyc::AGE_MINIMUM.' ans.',
            'doc_type.required'              => 'Choisissez votre pièce d’identité.',
            'doc_numero.required'            => 'Indiquez le numéro de la pièce.',
            'doc_numero.min'                 => 'Le numéro de la pièce paraît trop court.',
            'doc_expiration.required'        => 'Indiquez la date d’expiration de la pièce.',
            'doc_expiration.after_or_equal'  => 'Votre pièce expire dans moins de 3 mois : utilisez une pièce valable plus longtemps.',
            'doc_recto.required'             => 'Photographiez le recto de la pièce.',
            'doc_recto.image'                => 'Le recto doit être une photo.',
            'doc_verso.image'                => 'Le verso doit être une photo.',
            'selfie.required'                => 'Prenez votre selfie.',
        ]);
        if ($validateur->fails()) {
            return response()->json(['message' => $validateur->errors()->first(), 'errors' => $validateur->errors()], 422);
        }
        $data = $validateur->validated();
        if (Kyc::verso($data['doc_type']) && ! $request->hasFile('doc_verso')) {
            return response()->json(['message' => 'Photographiez aussi le verso de la carte d’identité.'], 422);
        }
        if (! preg_match('#^data:image/(png|jpeg);base64,#', $data['selfie'], $m)) {
            return response()->json(['message' => 'Selfie invalide. Reprenez la photo.'], 422);
        }
        $selfie = base64_decode(substr($data['selfie'], strpos($data['selfie'], ',') + 1), true);
        if (! $selfie || ! @imagecreatefromstring($selfie)) {
            return response()->json(['message' => 'Selfie invalide. Reprenez la photo.'], 422);
        }

        // Le prix, avant tout : sans solde chez le marchand, rien n'est gardé.
        try {
            VerificationsApi::facturer($v);
        } catch (\DomainException) {
            return response()->json(['message' => 'La vérification n’est pas disponible pour le moment. Réessayez plus tard.'], 402);
        }

        $dir = 'kyc-api/'.$v->id;
        $selfiePath = $dir.'/selfie_'.now()->timestamp.'.'.($m[1] === 'png' ? 'png' : 'jpg');
        Storage::disk('local')->put($selfiePath, $selfie);
        $v->forceFill([
            'nom'            => trim($data['nom']),
            'prenom'         => trim($data['prenom']),
            'date_naissance' => $data['date_naissance'],
            'doc_type'       => $data['doc_type'],
            'doc_numero'     => Kyc::numero($data['doc_numero']),
            'doc_expiration' => $data['doc_expiration'],
            'vivacite'       => $data['vivacite'] ?? 'non',
            'doc_recto'      => $request->file('doc_recto')->store($dir, 'local'),
            'doc_verso'      => Kyc::verso($data['doc_type']) ? $request->file('doc_verso')->store($dir, 'local') : null,
            'selfie'         => $selfiePath,
            'statut'         => 'soumis',
            'soumis_le'      => now(),
        ])->save();

        if ($v->env !== 'live') {
            VerificationsApi::simuler($v);
        }

        return response()->json(['ok' => true] + $this->etatDe($v->fresh()));
    }

    /** Où en est la vérification : la fenêtre (téléphone ou code QR) l'interroge jusqu'au verdict. */
    public function etat(string $jeton)
    {
        return response()->json($this->etatDe($this->trouver($jeton)));
    }

    private function etatDe(KycApiVerification $v): array
    {
        return [
            'statut' => $v->statutApi(),
            // La raison d'un refus, pour que la personne sache quoi corriger auprès du marchand.
            'motif'  => $v->statut === 'refuse' ? $v->motif : null,
        ];
    }

    private function trouver(string $jeton): KycApiVerification
    {
        $v = KycApiVerification::where('jeton', $jeton)->with('apiApp')->firstOrFail();
        if ($v->perimee()) {
            $v->forceFill(['statut' => 'expire', 'termine_le' => now()])->save();
            VerificationsApi::notifier($v);
        }

        return $v;
    }
}
