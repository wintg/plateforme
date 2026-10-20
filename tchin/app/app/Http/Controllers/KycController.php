<?php

namespace App\Http\Controllers;

use App\Models\KycSubmission;
use App\Models\User;
use App\Services\Telegram;
use App\Services\VerificationAuto;
use App\Support\Kyc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * La vérification d'identité, dans l'onglet KYC du profil.
 *
 * Elle a ses propres informations (nom, prénom, date de naissance, entreprise,
 * pièce) et ne touche plus au profil. Le dossier part « en attente » ; la
 * vérification automatique (`kyc:verifier`, qui guette les nouveaux dossiers)
 * l'approuve ou le refuse en quelques secondes, et la page, qui attend
 * (`etat`), affiche le verdict. En mode conseil, l'équipe tranche.
 *
 * Elle se fait au TÉLÉPHONE seulement (28 sept. 2026) : sur ordinateur, l'onglet
 * montre un code à scanner (`qr`) qui ouvre `ouvrir` sur le téléphone — un lien à
 * usage unique, valable 10 minutes, qui connecte le téléphone au bon compte.
 */
class KycController extends Controller
{
    /** L'ancienne page de vérification : tout se fait désormais dans le profil. */
    public function show()
    {
        return redirect()->route('profil', ['onglet' => 'kyc']);
    }

    /** L'ancien formulaire (page /verification) mène au nouveau. */
    public function submit(Request $request)
    {
        return $this->envoyer($request);
    }

    public function envoyer(Request $request)
    {
        $u = $request->user();
        $retour = redirect()->route('profil', ['onglet' => 'kyc']);

        if (in_array($u->kyc_status ?? 'none', ['pending', 'approved'], true)) {
            return $retour;
        }

        $data = $request->validate([
            'nom'            => 'required|string|max:80',
            'prenom'         => 'required|string|max:80',
            'date_naissance' => 'required|date|after:1900-01-01|before_or_equal:'.now()->subYears(Kyc::AGE_MINIMUM)->toDateString(),
            'entreprise'     => 'required|string|max:120',
            'type_compte'    => 'required|in:'.implode(',', array_keys(Kyc::COMPTES)),
            'doc_type'       => 'required|in:carte_etudiant,cni,passeport,permis',
            'doc_numero'     => 'required|string|min:4|max:40',
            // La pièce doit rester valable au moins 3 mois après la demande.
            'doc_expiration' => 'required|date|after_or_equal:'.now()->addMonthsNoOverflow(3)->toDateString(),
            'vivacite'       => ['nullable', 'string', 'max:40', 'regex:/^(non|[a-z,]+)$/'],
            'doc_recto'      => 'required|image|max:10240',
            'doc_verso'      => 'nullable|image|max:10240',
            'doc_entreprise' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'selfie'         => 'required|string',
        ], [
            'nom.required'                   => 'Indiquez votre nom de famille.',
            'prenom.required'                => 'Indiquez votre prénom.',
            'date_naissance.required'        => 'Indiquez votre date de naissance.',
            'date_naissance.before_or_equal' => 'Il faut avoir au moins '.Kyc::AGE_MINIMUM.' ans.',
            'entreprise.required'            => 'Indiquez le nom de votre entreprise.',
            'type_compte.required'           => 'Choisissez le type de compte.',
            'doc_type.required'              => 'Choisissez votre pièce d’identité.',
            'doc_numero.required'            => 'Indiquez le numéro de la pièce.',
            'doc_numero.min'                 => 'Le numéro de la pièce paraît trop court.',
            'doc_expiration.required'        => 'Indiquez la date d’expiration de la pièce.',
            'doc_expiration.after_or_equal'  => 'Votre pièce expire dans moins de 3 mois : utilisez une pièce valable plus longtemps.',
            'doc_recto.required'             => 'Photographiez le recto de la pièce.',
            'doc_recto.image'                => 'Le recto doit être une photo.',
            'doc_verso.image'                => 'Le verso doit être une photo.',
            'doc_entreprise.mimes'           => 'Le document de l’entreprise : une photo ou un PDF.',
            'selfie.required'                => 'Prenez votre selfie.',
        ]);

        // La pièce doit convenir au type de compte, la carte d'identité se
        // montre des deux côtés, une entreprise joint son document.
        if (! in_array($data['doc_type'], Kyc::PIECES_PAR_COMPTE[$data['type_compte']], true)) {
            return back()->withInput()->withErrors(['doc_type' => 'Cette pièce ne convient pas à ce type de compte.']);
        }
        if (Kyc::verso($data['doc_type']) && ! $request->hasFile('doc_verso')) {
            return back()->withInput()->withErrors(['doc_verso' => 'Photographiez aussi le verso de la carte d’identité.']);
        }
        if ($data['type_compte'] === 'business' && ! $request->hasFile('doc_entreprise')) {
            return back()->withInput()->withErrors(['doc_entreprise' => 'Joignez un document qui atteste votre entreprise.']);
        }

        // Une même pièce ne vérifie qu'un seul compte.
        $numero = Kyc::numero($data['doc_numero']);
        $dejaServie = KycSubmission::where('doc_numero', $numero)->where('user_id', '!=', $u->id)
            ->where('status', '!=', 'rejected')->exists();
        if ($dejaServie) {
            return back()->withInput()->withErrors(['doc_numero' => 'Cette pièce vérifie déjà un autre compte. Écrivez-nous si c’est une erreur.']);
        }

        // Le selfie arrive de la caméra, en image encodée.
        if (! preg_match('#^data:image/(png|jpeg);base64,#', $data['selfie'], $m)) {
            return back()->withInput()->withErrors(['selfie' => 'Selfie invalide. Reprenez la photo.']);
        }
        $selfie = base64_decode(substr($data['selfie'], strpos($data['selfie'], ',') + 1), true);
        if (! $selfie || ! @imagecreatefromstring($selfie)) {
            return back()->withInput()->withErrors(['selfie' => 'Selfie invalide. Reprenez la photo.']);
        }

        $dir = "kyc/{$u->id}";
        $recto = $request->file('doc_recto')->store($dir, 'local');
        $verso = Kyc::verso($data['doc_type']) ? $request->file('doc_verso')->store($dir, 'local') : null;
        $docEntreprise = $data['type_compte'] === 'business' ? $request->file('doc_entreprise')->store($dir, 'local') : null;
        $selfiePath = $dir.'/selfie_'.now()->timestamp.'.'.($m[1] === 'png' ? 'png' : 'jpg');
        Storage::disk('local')->put($selfiePath, $selfie);

        $sub = KycSubmission::create([
            'user_id'        => $u->id,
            'role'           => $data['type_compte'],
            'nom'            => trim($data['nom']),
            'prenom'         => trim($data['prenom']),
            'date_naissance' => $data['date_naissance'],
            'entreprise'     => trim($data['entreprise']),
            'doc_type'       => $data['doc_type'],
            'doc_numero'     => $numero,
            'doc_expiration' => $data['doc_expiration'],
            'vivacite'       => $data['vivacite'] ?? 'non',
            'doc_recto'      => $recto,
            'doc_verso'      => $verso,
            'doc_entreprise' => $docEntreprise,
            'selfie'         => $selfiePath,
            'status'         => 'pending',
        ]);

        $u->kyc_status = 'pending';
        $u->save();

        $this->prevenirEquipe($sub);

        return $retour->with('ok', VerificationAuto::mode() === 'automatique'
            ? 'Dossier envoyé. Vérification en cours…'
            : 'Dossier envoyé. Nous le vérifions.');
    }

    /** Où en est la vérification ? La page l'interroge en attendant le verdict ; sur
     *  ordinateur, elle apprend aussi que le téléphone a ouvert le code. */
    public function etat(Request $request)
    {
        $u = $request->user();
        $dossier = KycSubmission::where('user_id', $u->id)->latest('id')->first();

        return response()->json([
            'statut'    => $u->kyc_status ?? 'none',
            'motif'     => $u->kyc_status === 'rejected' ? $dossier?->review_note : null,
            'telephone' => Cache::has("kyc_qr_ouvert:{$u->id}"),
        ]);
    }

    /** Le code de l'ordinateur : un lien neuf à chaque fois (l'ancien ne sert plus). */
    public function qr(Request $request)
    {
        $u = $request->user();
        if (! in_array($u->kyc_status ?? 'none', ['none', 'rejected'], true)) {
            return response()->json(['ok' => false], 409);
        }
        // Un nouveau code : le téléphone n'est plus « connecté » pour la page.
        Cache::forget("kyc_qr_ouvert:{$u->id}");

        return response()->json(['ok' => true, 'lien' => self::lienTelephone($u), 'duree' => 600]);
    }

    /**
     * Le lien du code : court (le code en est plus gros, donc plus vite lu), à usage
     * unique, 10 minutes, un seul valable par compte — le dernier affiché. Il ouvre
     * le compte : c'est pourquoi il ne sert qu'une fois.
     */
    public static function lienTelephone(User $u): string
    {
        $ancien = Cache::get("kyc_qr:{$u->id}");
        if ($ancien) {
            Cache::forget("kyc_qr_jeton:{$ancien}");
        }
        $jeton = Str::random(24);
        Cache::put("kyc_qr:{$u->id}", $jeton, now()->addMinutes(10));
        Cache::put("kyc_qr_jeton:{$jeton}", $u->id, now()->addMinutes(10));

        return route('kyc.qr.ouvrir', $jeton);
    }

    /** Le téléphone a scanné le code : il est connecté au compte et arrive sur l'onglet KYC. */
    public function ouvrir(Request $request, string $jeton)
    {
        $uid = Cache::pull("kyc_qr_jeton:{$jeton}");
        $user = $uid && hash_equals((string) Cache::get("kyc_qr:{$uid}"), $jeton) ? User::find($uid) : null;
        if (! $user || $user->blocked) {
            return response()->view('pages.kyc-code', [], 410);
        }
        Cache::forget("kyc_qr:{$uid}");
        Cache::put("kyc_qr_ouvert:{$uid}", now()->timestamp, now()->addMinutes(30));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('profil', ['onglet' => 'kyc']);
    }

    /** L'équipe est prévenue sur Telegram, photos comprises. Jamais bloquant. */
    private function prevenirEquipe(KycSubmission $sub): void
    {
        try {
            $u = $sub->user;
            $adminUrl = rtrim(config('tchin.url'), '/').'/wintg/verifications/'.$sub->id;
            $tg = new Telegram();
            $tg->message(
                "🆕 <b>NOUVELLE VÉRIFICATION KYC</b>  <code>#{$sub->id}</code>\n".
                "━━━━━━━━━━━━━━━━━━\n".
                "👤 <b>Titulaire</b> : ".e($sub->prenom.' '.$sub->nom)."\n".
                "🎂 <b>Né(e) le</b> : ".$sub->date_naissance->format('d/m/Y')."\n".
                "🏢 <b>Entreprise</b> : ".e($sub->entreprise)."\n".
                "🎯 <b>Compte</b> : ".(Kyc::COMPTES[$sub->role][0] ?? $sub->role)."\n".
                "🪪 <b>Pièce</b> : ".(Kyc::PIECES[$sub->doc_type] ?? $sub->doc_type)." · <code>".e($sub->doc_numero)."</code> · expire le ".$sub->doc_expiration->format('d/m/Y')."\n".
                "🙂 <b>Vivacité</b> : ".($sub->vivacite && $sub->vivacite !== 'non' ? e($sub->vivacite) : 'non contrôlée')."\n".
                "✉️ <b>Email</b> : <code>".e($u->email)."</code> · compte #{$u->id}\n".
                "🕐 ".now()->format('d/m/Y à H:i')."\n\n".
                "🤖 Vérification automatique en cours : le verdict suit.\n".
                "👉 <a href=\"{$adminUrl}\">Voir le dossier dans l’admin</a>"
            );
            $tg->photo($sub->doc_recto, "🪪 Pièce — RECTO · #{$sub->id}");
            if ($sub->doc_verso) {
                $tg->photo($sub->doc_verso, "🪪 Pièce — VERSO · #{$sub->id}");
            }
            $tg->photo($sub->selfie, "🤳 Selfie · #{$sub->id}");
            if ($sub->doc_entreprise && ! str_ends_with(strtolower($sub->doc_entreprise), '.pdf')) {
                $tg->photo($sub->doc_entreprise, "🏢 Document de l’entreprise · #{$sub->id}");
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Telegram KYC #'.$sub->id.' : '.$e->getMessage());
        }
    }
}
