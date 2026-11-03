<?php

namespace App\Services;

use App\Models\KycSubmission;
use App\Models\Setting;
use App\Support\Kyc;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * La vérification automatique d'un dossier KYC : scripts/kyc/verifier.py
 * (OpenCV + RapidOCR, sur le serveur, sans IA en ligne), puis la décision
 * selon le mode réglé dans l'admin (Vérifications) :
 *   - automatique : chaque dossier est approuvé ou refusé, avec la raison à
 *                   corriger (par défaut, demandé le 24 sept. 2026) ;
 *   - conseil     : le rapport est rangé, l'équipe tranche ;
 *   - desactivee  : rien ne passe.
 *
 * Le moteur ne tourne qu'en ligne de commande (`kyc:verifier`, planifié et qui
 * guette les nouveaux dossiers) : le PHP du site n'a pas le droit de lancer un
 * programme (proc_open coupé). La page du profil attend donc le verdict.
 */
class VerificationAuto
{
    public const MODES = ['automatique', 'conseil', 'desactivee'];

    public static function mode(): string
    {
        $mode = Setting::get('kyc_auto_mode', 'automatique');

        return in_array($mode, self::MODES, true) ? $mode : 'automatique';
    }

    /**
     * Le moteur est-il installé ? On regarde un fichier du venv plutôt que son
     * `python` : c'est un lien vers /usr, que le site (open_basedir) n'a pas le
     * droit de suivre — la page admin tombait en erreur 500.
     */
    public static function pret(): bool
    {
        return file_exists(base_path('scripts/kyc/.venv/pyvenv.cfg'))
            && file_exists(base_path('scripts/kyc/verifier.py'));
    }

    /** Le rapport du moteur, ou null s'il n'a pas pu tourner ($erreur dit pourquoi). */
    /** Un dossier KYC Tchin, ou une vérification de l'API (mêmes champs, App\Services\VerificationsApi). */
    public static function analyser(KycSubmission|\App\Models\KycApiVerification $kyc, bool $strict, ?string &$erreur = null): ?array
    {
        $chemin = fn (?string $p) => $p ? Storage::disk('local')->path($p) : null;

        $process = new Process([base_path('scripts/kyc/.venv/bin/python'), base_path('scripts/kyc/verifier.py')]);
        $process->setInput(json_encode([
            'recto'          => $chemin($kyc->doc_recto),
            'verso'          => $chemin($kyc->doc_verso),
            'selfie'         => $chemin($kyc->selfie),
            'doc_entreprise' => $chemin($kyc->doc_entreprise),
            'nom'            => $kyc->nom,
            'prenom'         => $kyc->prenom,
            'date_naissance' => $kyc->date_naissance?->toDateString(),
            'entreprise'     => $kyc->entreprise,
            'doc_type'       => $kyc->doc_type,
            'doc_numero'     => $kyc->doc_numero,
            'type_compte'    => $kyc->role,
            'doc_expiration' => $kyc->doc_expiration?->toDateString(),
            'vivacite'       => $kyc->vivacite,
            'strict'         => $strict,
        ]));
        $process->setTimeout(240);
        $process->run();

        $rapport = json_decode($process->getOutput(), true);
        if (! is_array($rapport) || ! isset($rapport['decision'])) {
            $erreur = $rapport['erreur'] ?? (trim($process->getErrorOutput()) ?: 'réponse illisible');

            return null;
        }

        return $rapport;
    }

    /**
     * Analyse le dossier, range le rapport et, en mode automatique, tranche.
     * Rend ce qui a été fait : approuver, refuser, manuel (à l'équipe) ou
     * conseil (rapport rangé, rien de décidé).
     */
    public static function traiter(KycSubmission $kyc): string
    {
        $automatique = self::mode() === 'automatique';
        $rapport = self::analyser($kyc, $automatique, $erreur);

        if ($rapport === null) {
            Log::warning('KYC #'.$kyc->id.' : vérification automatique impossible — '.$erreur);
            $kyc->forceFill(['auto_rapport' => ['erreur' => $erreur], 'auto_decision' => 'manuel', 'auto_verifie_le' => now()])->save();
            self::prevenir($kyc, 'manuel', 'le moteur n’a pas pu analyser le dossier ('.$erreur.')');

            return 'manuel';
        }

        $kyc->forceFill(['auto_rapport' => $rapport, 'auto_decision' => $rapport['decision'], 'auto_verifie_le' => now()])->save();

        if (! $automatique || $kyc->status !== 'pending') {
            return 'conseil';
        }

        // Déjà deux refus automatiques cette semaine : on ne refuse plus une 3e fois, l'équipe regarde (3 nov. 2026).
        if ($rapport['decision'] === 'refuser' && self::refusRecents($kyc) >= 2) {
            $kyc->forceFill(['auto_decision' => 'manuel'])->save();
            self::prevenir($kyc, 'manuel', 'troisième essai de suite : le moteur aurait refusé ('.($rapport['motif'] ?? '-').')');

            return 'manuel';
        }

        match ($rapport['decision']) {
            'approuver' => DecisionKyc::approuver($kyc),
            'refuser'   => DecisionKyc::refuser($kyc, $rapport['motif'] ?? null),
            default     => null,
        };
        self::prevenir($kyc, $rapport['decision'], $rapport['motif'] ?? null);

        return $rapport['decision'];
    }

    /** Les refus automatiques de ce compte ces 7 derniers jours (hors ce dossier). */
    private static function refusRecents(KycSubmission $kyc): int
    {
        return KycSubmission::where('user_id', $kyc->user_id)->whereKeyNot($kyc->id)->where('status', 'rejected')
            ->where('decide_par', 'auto')->where('created_at', '>=', now()->subDays(7))->count();
    }

    /** Les dossiers qui attendent l'équipe depuis plus d'une heure : un rappel Telegram, au plus toutes les 3 heures. */
    public static function rappeler(): int
    {
        $n = 0;
        foreach (KycSubmission::where('status', 'pending')->where('auto_decision', 'manuel')->where('created_at', '<=', now()->subHour())->get() as $kyc) {
            if (! \Illuminate\Support\Facades\Cache::add('kyc_rappel:'.$kyc->id, 1, now()->addHours(3))) {
                continue;
            }
            try {
                (new Telegram())->message('⏰ <b>KYC #'.$kyc->id.' attend l’équipe depuis '.$kyc->created_at->diffForHumans(null, true).'</b>'."\n"
                    .'👤 '.e(trim($kyc->prenom.' '.$kyc->nom))."\n"
                    .'👉 <a href="'.rtrim(config('tchin.url'), '/').'/wintg/verifications/'.$kyc->id.'">Trancher le dossier</a>');
                $n++;
            } catch (\Throwable $e) {
                Log::warning('Telegram rappel KYC #'.$kyc->id.' : '.$e->getMessage());
            }
        }

        return $n;
    }

    /** L'équipe reçoit le verdict sur Telegram, sous le message du dossier. Jamais bloquant. */
    private static function prevenir(KycSubmission $kyc, string $decision, ?string $motif): void
    {
        try {
            $lien = rtrim(config('tchin.url'), '/').'/wintg/verifications/'.$kyc->id;
            $titre = [
                'approuver' => '✅ <b>KYC #'.$kyc->id.' approuvé automatiquement</b>',
                'refuser'   => '❌ <b>KYC #'.$kyc->id.' refusé automatiquement</b>',
            ][$decision] ?? '🟠 <b>KYC #'.$kyc->id.' à trancher par l’équipe</b>';

            (new Telegram())->message(
                $titre."\n".
                '👤 '.e(trim($kyc->prenom.' '.$kyc->nom)).' · '.(Kyc::PIECES[$kyc->doc_type] ?? $kyc->doc_type)."\n".
                ($motif ? '📝 '.e($motif)."\n" : '').
                '👉 <a href="'.$lien.'">Voir le dossier</a>'
            );
        } catch (\Throwable $e) {
            Log::warning('Telegram verdict KYC #'.$kyc->id.' : '.$e->getMessage());
        }
    }
}
