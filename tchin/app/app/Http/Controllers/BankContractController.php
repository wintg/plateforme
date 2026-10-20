<?php

namespace App\Http\Controllers;

use App\Models\BankContract;
use App\Models\Setting;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Contrat d'ouverture de la banque.
 *
 * Tant qu'il n'est pas signé, la page Banque n'affiche que ce contrat.
 * Le titulaire remplit ses informations directement dans le texte, signe,
 * puis télécharge le document au format PDF avec les deux signatures.
 */
class BankContractController extends Controller
{
    /** Le contrat en cours du marchand, créé au besoin. */
    protected function contrat(Request $request): BankContract
    {
        $u = $request->user();

        // Le contrat du coffre, version 2.0 (20 oct. 2026), prérempli avec la vérification d'identité.
        return BankContract::courant($u);
    }

    /* ===================== SAISIE ===================== */

    /** Enregistre une information au fil de la saisie : rien ne se perd si la page se recharge. */
    public function champ(Request $request)
    {
        // La banque n'ouvre qu'en 2027 : d'ici la, rien ne passe par ici.
        abort_unless($request->user()?->accesBanque(), 404);

        $data = $request->validate([
            'cle'    => 'required|string|max:40',
            'valeur' => 'nullable|string|max:200',
        ]);

        if (! array_key_exists($data['cle'], BankContract::CHAMPS)) {
            return response()->json(['ok' => false, 'message' => 'Champ inconnu.'], 422);
        }

        $c = $this->contrat($request);
        if ($c->estSigne()) {
            return response()->json(['ok' => false, 'message' => 'Le contrat est déjà signé.'], 409);
        }
        // Repris de la vérification d'identité : ne se modifie pas ici.
        if (in_array($data['cle'], BankContract::verrouilles($c), true)) {
            return response()->json(['ok' => false, 'message' => 'Repris de votre vérification d’identité.'], 422);
        }

        $champs = $c->fields ?? [];
        $champs[$data['cle']] = trim((string) $data['valeur']);
        $c->update(['fields' => $champs]);

        return response()->json([
            'ok'       => true,
            'restants' => $c->fresh()->champsRestants(),
            'complet'  => $c->fresh()->estComplet(),
        ]);
    }

    /* ===================== SIGNATURE ===================== */

    public function signer(Request $request)
    {
        // La banque n'ouvre qu'en 2027 : d'ici la, rien ne passe par ici.
        abort_unless($request->user()?->accesBanque(), 404);

        $data = $request->validate(['signature' => 'required|string|max:400000']);

        $c = $this->contrat($request);
        if ($c->estSigne()) {
            return response()->json(['ok' => true, 'deja' => true]);
        }
        if (! $c->estComplet()) {
            return response()->json(['ok' => false, 'message' => 'Remplissez toutes les informations avant de signer.'], 422);
        }

        // La signature arrive du navigateur : on vérifie que c'est bien un PNG.
        if (! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $data['signature'], $m)) {
            return response()->json(['ok' => false, 'message' => 'Signature illisible.'], 422);
        }
        $binaire = base64_decode($m[1], true);
        if ($binaire === false || strncmp($binaire, "\x89PNG\r\n\x1a\n", 8) !== 0 || strlen($binaire) > 300000) {
            return response()->json(['ok' => false, 'message' => 'Signature invalide.'], 422);
        }

        $chemin = 'contrats/'.$c->reference.'.png';
        Storage::disk('public')->put($chemin, $binaire);

        $c->update([
            'signature_path' => $chemin,
            'signed_at'      => now(),
            'signed_ip'      => $request->ip(),
            'signed_agent'   => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        return response()->json(['ok' => true]);
    }

    /* ===================== PDF ===================== */

    public function pdf(Request $request)
    {
        // La banque n'ouvre qu'en 2027 : d'ici la, rien ne passe par ici.
        abort_unless($request->user()?->accesBanque(), 404);

        $c = $this->contrat($request);
        if (! $c->estSigne()) {
            return back()->withErrors(['contrat' => 'Signez le contrat avant de le télécharger.']);
        }

        $html = view('pages.contrat-pdf', [
            'c'          => $c,
            'u'          => $request->user(),
            'champs'     => BankContract::CHAMPS,
            'valeurs'    => $c->fields ?? [],
            'sigTchin'   => $this->fichierLocal(Setting::get('contract_signature')),
            'sigClient'  => $this->cheminLocal($c->signature_path),
            'signataire' => Setting::get('contract_signatory', ''),
            'fonction'   => Setting::get('contract_signatory_role', ''),
            'logo'       => $this->fichierLocal(Setting::get('logo')),
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);   // aucune ressource distante : pas de SSRF
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        // Gabarit du kit (20 oct. 2026) : la police Slabo est lue dans storage/app/kit, et sa version dompdf rangée dans storage/fonts.
        $options->set('chroot', [storage_path('app/kit'), base_path('vendor/dompdf/dompdf')]);
        $options->set('fontDir', storage_path('fonts'));
        $options->set('fontCache', storage_path('fonts'));

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $nom = 'contrat-banque-tchin-'.$c->reference.'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nom.'"',
        ]);
    }

    /** Chemin disque d'un fichier du disque public, à partir de son URL. */
    protected function fichierLocal(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $prefixe = Storage::disk('public')->url('');
        if (! str_starts_with($url, $prefixe)) {
            return null;
        }

        return $this->cheminLocal(ltrim(substr($url, strlen($prefixe)), '/'));
    }

    protected function cheminLocal(?string $chemin): ?string
    {
        if (! $chemin) {
            return null;
        }
        $absolu = Storage::disk('public')->path($chemin);

        return is_file($absolu) ? $absolu : null;
    }
}
