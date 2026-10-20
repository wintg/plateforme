<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Referral;
use App\Support\Pays;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * La page Parrainage (refaite le 17 oct. 2026, parrainage v2 : tout sur la marge, voir
 * App\Services\Referral) : les gains, le code et le lien d'invitation, le palier, les filleuls,
 * le parrain ; le lien /r/{code} relie un nouveau compte à son parrain.
 */
class ReferralController extends Controller
{
    /** Le cookie posé par le lien d'invitation (30 jours). */
    public const COOKIE = 'tchin_parrain';

    public function show(Request $request)
    {
        $u = $request->user();

        // Code généré automatiquement à la 1re visite (modifiable une seule fois ensuite).
        if (! $u->referral_code) {
            $u->referral_code = $this->generateCode();
            $u->save();
        }

        $parrain = $u->referred_by ? User::find($u->referred_by) : null;

        // Les filleuls : ce que chacun a rapporté, et s'il est actif (une opération réussie en 30 jours).
        $rapporte = DB::table('referral_commissions')->where('parrain_id', $u->id)
            ->selectRaw('filleul_id, SUM(amount) s')->groupBy('filleul_id')->pluck('s', 'filleul_id');
        $actifs = DB::table('transactions')->whereIn('user_id', $u->filleuls()->pluck('id'))
            ->where('status', 'completed')->where('env', 'live')->where('created_at', '>=', now()->subDays(30))
            ->distinct()->pluck('user_id')->flip();
        $filleuls = $u->filleuls()->latest()->take(50)->get()->map(fn ($f) => [
            'nom'     => $f->business_name ?: Str::before((string) $f->email, '@'),
            'photo'   => method_exists($f, 'avatarUrl') ? $f->avatarUrl() : null,
            'depuis'  => ($f->parraine_le ?? $f->created_at)?->fuseau()->locale('fr')->translatedFormat('j M Y'),
            'gains'   => (int) ($rapporte[$f->id] ?? 0),
            'actif'   => isset($actifs[$f->id]),
        ]);

        $gagne = (int) DB::table('referral_commissions')->where('parrain_id', $u->id)->sum('amount');
        $ceMois = (int) DB::table('referral_commissions')->where('parrain_id', $u->id)
            ->where('created_at', '>=', now()->fuseau()->startOfMonth()->utc())->sum('amount');

        // Données nécessaires à la sortie des gains (transfert ou retrait) : les pays de Tchin.
        $countries = Pays::actifs()->map(fn ($c) => [
            'code' => $c['code'],
            'name' => $c['code'] === 'BF' ? 'Burkina' : $c['name'],
            'dial' => $c['dial'],
            'flag' => asset('images/country/'.$c['flag']),
        ])->values()->all();

        $methods = [];
        $rates   = [];
        foreach (Pays::codes() as $cc) {
            $methods[$cc] = collect(config('operators.methods.'.$cc, []))->where('active', true)->map(fn ($m) => [
                'code' => $m['code'],
                'name' => $m['name'],
                'img'  => asset('images/operators/'.$m['img']),
            ])->values()->all();
            $rates[$cc] = \App\Services\FeeSchedule::payoutRate($cc, \App\Services\FeeSchedule::monthlyPayoutVolume($u->id));
        }

        return view('pages.parrainage', [
            'u'             => $u,
            'parrain'       => $parrain,
            'palier'        => Referral::palier($u->id),
            'filleuls'      => $filleuls,
            'nbFilleuls'    => $u->filleuls()->count(),
            'gagne'         => $gagne,
            'ceMois'        => $ceMois,
            'lien'          => url('/r/'.$u->referral_code),
            'bienvenue'     => Referral::bienvenueActive($u),
            'gainCountries' => $countries,
            'gainMethods'   => $methods,
            'gainRates'     => $rates,
        ]);
    }

    /** Le lien d'invitation : on garde le code 30 jours, le compte créé ensuite sera relié. */
    public function invitation(Request $request, string $code)
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
        $cible = $request->user() ? route('parrainage') : url('/');
        if ($code === '' || ! User::where('referral_code', $code)->exists()) {
            return redirect($cible);
        }

        return redirect($cible)->withCookie(cookie(self::COOKIE, $code, 60 * 24 * 30));
    }

    /** Appelé à la création d'un compte (OtpController) : le relier au parrain du lien d'invitation. */
    public static function lierDepuisCookie(Request $request, User $nouveau): void
    {
        try {
            $code = strtoupper((string) $request->cookie(self::COOKIE));
            if ($code === '' || $nouveau->referred_by) {
                return;
            }
            $parrain = User::where('referral_code', $code)->first();
            if ($parrain) {
                Referral::lier($nouveau, $parrain);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Parrainage par lien : '.$e->getMessage());
        }
    }

    public function updateCode(Request $request)
    {
        $u = $request->user();

        if ($u->referral_code_locked) {
            return back()->withErrors(['referral_code' => 'Vous avez déjà modifié votre code : il est désormais définitif.']);
        }

        $data = $request->validate([
            'referral_code' => ['required', 'string', 'min:4', 'max:16', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'referral_code.regex' => 'Uniquement des lettres et des chiffres (sans espace ni symbole).',
        ]);

        $code = strtoupper($data['referral_code']);

        if (User::where('referral_code', $code)->where('id', '!=', $u->id)->exists()) {
            return back()->withErrors(['referral_code' => 'Ce code est déjà pris, choisissez-en un autre.']);
        }

        $u->referral_code = $code;
        $u->referral_code_locked = true;
        $u->save();

        return back()->with('ok', 'Votre code de parrainage est enregistré : '.$code.'.');
    }

    public function setParrain(Request $request)
    {
        $u = $request->user();

        $data = $request->validate([
            'parrain_code' => ['required', 'string', 'max:16'],
        ]);

        $code = strtoupper(trim($data['parrain_code']));
        $parrain = User::where('referral_code', $code)->first();

        if (! $parrain) {
            return back()->withErrors(['parrain_code' => 'Ce code de parrain est introuvable.']);
        }
        if ($erreur = Referral::lier($u, $parrain)) {
            return back()->withErrors(['parrain_code' => $erreur]);
        }

        return back()->with('ok', 'C’est fait : vous êtes parrainé par '.($parrain->business_name ?: $parrain->referral_code).'. Pendant 90 jours, vos opérations vous rapportent des cartes Cashback.');
    }

    private function generateCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}
