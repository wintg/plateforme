<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemandeCompte;
use App\Models\LetouPiece;
use App\Services\DemandesCompte;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Les demandes déposées par Letou (3 nov. 2026) : l'équipe lit l'avis et les pièces, puis accepte ou refuse en un clic. */
class DemandesCompteController extends Controller
{
    public function index(Request $request)
    {
        $statut = in_array($request->query('statut'), ['attente', 'acceptee', 'refusee'], true) ? $request->query('statut') : 'attente';

        return view('admin.demandes', [
            'statut' => $statut,
            'demandes' => DemandeCompte::with('user')->where('statut', $statut)->latest()->paginate(30),
            'nombres' => DemandeCompte::selectRaw('statut, count(*) n')->groupBy('statut')->pluck('n', 'statut'),
            'ouverte' => $request->query('d') ? DemandeCompte::with('user')->find((int) $request->query('d')) : null,
        ]);
    }

    public function show(DemandeCompte $demande)
    {
        return redirect()->route('admin.demandes', ['statut' => $demande->statut, 'd' => $demande->id]);
    }

    public function accepter(Request $request, DemandeCompte $demande)
    {
        try {
            DemandesCompte::accepter($demande, trim((string) $request->input('note')) ?: null);
        } catch (\DomainException $e) {
            return back()->withErrors(['demande' => $e->getMessage()]);
        }

        return redirect()->route('admin.demandes')->with('ok', 'Demande n° '.$demande->id.' acceptée : c’est fait, le marchand est prévenu.');
    }

    public function refuser(Request $request, DemandeCompte $demande)
    {
        $d = $request->validate(['motif' => 'required|string|min:5|max:500'], ['motif.required' => 'Donnez la raison du refus : le marchand la lira.']);
        try {
            DemandesCompte::refuser($demande, $d['motif']);
        } catch (\DomainException $e) {
            return back()->withErrors(['demande' => $e->getMessage()]);
        }

        return redirect()->route('admin.demandes')->with('ok', 'Demande n° '.$demande->id.' refusée : le marchand est prévenu.');
    }

    /** Une pièce jointe de la demande (seulement celles qu'elle cite). */
    public function piece(DemandeCompte $demande, LetouPiece $piece)
    {
        abort_unless(in_array($piece->id, (array) $demande->pieces, true) && $piece->user_id === $demande->user_id, 404);
        abort_unless(Storage::disk('local')->exists($piece->chemin), 404);

        return response()->file(Storage::disk('local')->path($piece->chemin), ['Content-Type' => $piece->mime ?: 'application/octet-stream', 'Cache-Control' => 'private, no-store']);
    }
}
