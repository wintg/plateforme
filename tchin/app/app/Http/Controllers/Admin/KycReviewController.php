<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\KycSubmission;
use App\Models\Setting;
use App\Services\DecisionKyc;
use App\Services\VerificationAuto;
use App\Support\Kyc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KycReviewController extends Controller
{
    protected array $docLabels = Kyc::PIECES;

    public function index(Request $request)
    {
        $filter = $request->input('filter'); // pending | approved | rejected

        $subs = KycSubmission::with('user')
            ->when(in_array($filter, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $filter))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'rejected' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.kyc.index', [
            'subs'      => $subs,
            'docLabels' => $this->docLabels,
            'filter'    => $filter,
            'mode'      => VerificationAuto::mode(),
            // Pas is_executable() sur le python du venv : c'est un lien vers /usr,
            // interdit au site (open_basedir) — la page tombait en erreur 500.
            'moteur'    => VerificationAuto::pret(),
        ]);
    }

    public function show(KycSubmission $kyc)
    {
        $kyc->load('user');

        return view('admin.kyc.show', ['kyc' => $kyc, 'docLabels' => $this->docLabels]);
    }

    public function file(KycSubmission $kyc, string $type)
    {
        $map = [
            'recto'      => $kyc->doc_recto,
            'verso'      => $kyc->doc_verso,
            'selfie'     => $kyc->selfie,
            'selfie_doc' => $kyc->selfie_doc,
            'entreprise' => $kyc->doc_entreprise,
        ];
        $path = $map[$type] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function approve(KycSubmission $kyc)
    {
        DecisionKyc::approuver($kyc, session('admin_id'));
        AdminAuditLog::record('kyc.approve', $kyc->user);

        return redirect()->route('admin.kyc')->with('ok', 'Vérification approuvée ✓');
    }

    public function reject(Request $request, KycSubmission $kyc)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:200']);

        DecisionKyc::refuser($kyc, $data['reason'] ?? null, session('admin_id'));
        AdminAuditLog::record('kyc.reject', $kyc->user, ['reason' => $data['reason'] ?? null]);

        return redirect()->route('admin.kyc')->with('ok', 'Vérification refusée.');
    }

    /** Le mode de la vérification automatique : automatique, conseil ou désactivée. */
    public function automatique(Request $request)
    {
        $data = $request->validate(['mode' => 'required|in:'.implode(',', VerificationAuto::MODES)]);
        Setting::put('kyc_auto_mode', $data['mode']);
        AdminAuditLog::record('kyc.auto', null, ['mode' => $data['mode']]);

        return back()->with('ok', 'Vérification automatique : '.['conseil' => 'conseil', 'automatique' => 'automatique', 'desactivee' => 'désactivée'][$data['mode']].'.');
    }
}
