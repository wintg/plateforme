<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\MessageAdmin;
use App\Models\User;
use App\Services\Diffusion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi d'un message à un marchand ou à un groupe de marchands.
 *
 * À ne pas confondre avec `ClientController::email`, qui écrit aux PAYEURS.
 * Ici les destinataires sont nos marchands, le message reprend l'habillage des
 * mails Tchin, et chaque envoi est personnalisé — d'où un message par
 * destinataire plutôt qu'un envoi unique en copie cachée.
 */
class DiffusionController extends Controller
{
    /** Audiences proposées, dans l'ordre d'affichage. */
    public const AUDIENCES = [
        'tous'          => ['Tous les marchands', 'Tous les comptes non bloqués'],
        'kyc_approuve'  => ['Vérification approuvée', 'Comptes prêts à encaisser'],
        'kyc_attente'   => ['Vérification en attente', 'Identité non encore approuvée'],
        'sans_app'      => ['Sans application', 'Aucune clé API créée'],
        'jamais_actifs' => ['Jamais démarrés', 'Ni application ni transaction'],
        'pays'          => ['Un pays', 'Les marchands d’un pays précis'],
        'un'            => ['Un seul marchand', 'Par adresse email'],
    ];

    protected function base()
    {
        return User::query()->where('blocked', false);
    }

    /** Construit la requête des destinataires pour une audience donnée. */
    protected function cible(string $audience, ?string $pays = null, ?string $email = null)
    {
        $q = $this->base();

        $sansApp = fn ($q) => $q->whereNotExists(fn ($s) => $s->selectRaw(1)
            ->from('api_apps')->whereColumn('api_apps.user_id', 'users.id'));

        return match ($audience) {
            'kyc_approuve'  => $q->where('kyc_status', 'approved'),
            'kyc_attente'   => $q->where('kyc_status', '!=', 'approved'),
            'sans_app'      => $sansApp($q),
            'jamais_actifs' => $sansApp($q)->whereNotExists(fn ($s) => $s->selectRaw(1)
                ->from('transactions')->whereColumn('transactions.user_id', 'users.id')),
            'pays'          => $q->where('country', (string) $pays),
            'un'            => $q->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $email))]),
            default         => $q,
        };
    }

    public function index()
    {
        $compte = [];
        foreach (array_keys(self::AUDIENCES) as $a) {
            $compte[$a] = in_array($a, ['pays', 'un'], true) ? null : $this->cible($a)->count();
        }

        $pays = $this->base()
            ->whereNotNull('country')->where('country', '!=', '')
            ->selectRaw('country, count(*) as n')
            ->groupBy('country')->orderByDesc('n')->get();

        return view('admin.diffusion', [
            'audiences' => self::AUDIENCES,
            'compte'    => $compte,
            'pays'      => $pays,
        ]);
    }

    public function send(Request $request, Diffusion $diffusion)
    {
        $d = $request->validate([
            'audience'  => 'required|in:'.implode(',', array_keys(self::AUDIENCES)),
            'nature'    => 'required|in:admin,promotion',
            'pays'      => 'nullable|string|max:2',
            'email'     => 'nullable|email|max:190',
            'objet'     => 'required|string|max:150',
            'message'   => 'required|string|max:5000',
            'url'       => 'nullable|url|max:300',
            'url_texte' => 'nullable|string|max:40',
            'test'      => 'nullable|email|max:190',
        ]);

        if ($d['audience'] === 'un' && empty($d['email'])) {
            return back()->withInput()->withErrors(['email' => 'Indiquez l’adresse du marchand.']);
        }
        if ($d['audience'] === 'pays' && empty($d['pays'])) {
            return back()->withInput()->withErrors(['pays' => 'Choisissez un pays.']);
        }

        $url     = $d['url'] ?: null;
        $libelle = trim((string) ($d['url_texte'] ?? '')) ?: 'Ouvrir Tchin';

        // Ceux qui ont coupé ce type (Paramètres, Notifications) ne le reçoivent
        // pas — sauf un message adressé à un seul marchand, qui passe toujours.
        $cibles = $this->cible($d['audience'], $d['pays'] ?? null, $d['email'] ?? null)
            ->when($d['audience'] !== 'un', fn ($q) => $q->acceptant($d['nature']))
            ->orderBy('id')->get();

        // Un test part vers une seule adresse, avec le premier destinataire réel
        // comme modèle : on voit le mail exactement tel qu'il sera reçu.
        if (! empty($d['test'])) {
            $modele = $cibles->first() ?: $this->base()->first();
            if (! $modele) {
                return back()->withInput()->withErrors(['test' => 'Aucun marchand pour servir de modèle.']);
            }

            try {
                Mail::to($d['test'])->send(new MessageAdmin($modele, $d['objet'], $d['message'], $url, $libelle));
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['test' => 'Envoi du test échoué : '.$e->getMessage()]);
            }

            return back()->withInput()->with('ok', 'Test envoyé à '.$d['test'].'.');
        }

        if ($cibles->isEmpty()) {
            return back()->withInput()->withErrors(['audience' => 'Aucun destinataire pour cette audience.']);
        }

        [$envoyes, $echecs] = $diffusion->envoyer(
            $cibles,
            fn (User $u) => new MessageAdmin($u, $d['objet'], $d['message'], $url, $libelle),
        );

        // Le même message dans la cloche de chacun.
        foreach ($cibles as $u) {
            \App\Notifications\Avis::envoyer($u, new \App\Notifications\Avis(
                $d['nature'] === 'promotion' ? 'promotion' : 'message',
                $d['objet'],
                \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $d['message'])), 160),
                lien: $url,
                type: $d['nature'] === 'promotion' ? 'promotion' : 'admin',
            ));
        }

        return back()->with('ok', $envoyes.' message(s) envoyé(s)'.($echecs ? ', '.$echecs.' échec(s)' : '').'.');
    }
}
