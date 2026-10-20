<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\ApiApp;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ApiAppController extends Controller
{
    protected function unlocked(Request $request): bool
    {
        $until = $request->session()->get('api_unlock_until');

        return $until && now()->lt(Carbon::parse($until));
    }

    public function index(Request $request)
    {
        // Le formulaire (2 oct. 2026) : les réseaux Mobile Money des pays actifs et leurs tarifs, lus en base.
        $momo = \App\Models\PaymentMethod::where('type', 'mobile_money')->where('active', true)
            ->whereIn('country', \App\Support\Pays::codes())->orderBy('position')->get();
        $icone = (string) \App\Models\Setting::get('favicon', config('tchin.favicon'));

        return view('pages.api', [
            'apps'     => $request->user()->apiApps()->latest()->get(),
            'kyc'      => $request->user()->kyc_status ?? 'none',
            'unlocked' => $this->unlocked($request),
            'logosMomo' => $momo->pluck('img')->unique()->take(4)->map(fn ($i) => asset('images/operators/'.$i))->values()->all(),
            'paysActifs' => \App\Support\Pays::actifs()->pluck('name')->implode(' · '),
            'tauxEncaissement' => (float) ($momo->where('payin', true)->max('payin_fee') ?? 4),
            'tauxVersement' => (float) ($momo->where('payout', true)->max('payout_fee') ?? 3.4),
            'iconeTchin' => $icone !== '' ? (str_starts_with($icone, 'http') || str_starts_with($icone, '/') ? $icone : asset($icone)) : asset('favicon.ico'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(($request->user()->kyc_status ?? 'none') === 'approved', 403);

        $data = $request->validate(self::regles());
        if ($erreur = self::moyensInvalides($request)) {
            return back()->withErrors(['moyens' => $erreur])->withInput();
        }

        $logo = $request->hasFile('logo') ? $request->file('logo')->store('app-logos', 'public') : null;

        $request->user()->apiApps()->create([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            // Plus de webhook à la création (17 oct. 2026) : chaque requête envoie son callback_url.
            'webhook_url' => null,
            'logo'        => $logo,
        ] + self::reglages($request) + ['fees_on_customer' => false] + [
            'public_key'  => 'tchin_pk_'.Str::random(32),
            'secret_key'  => 'tchin_sk_'.Str::random(40),
        ]);

        return back()->with('ok', 'Application créée.');
    }

    public function update(Request $request)
    {
        $app = $request->user()->apiApps()->findOrFail($request->input('id'));

        $data = $request->validate(self::regles());
        if ($erreur = self::moyensInvalides($request)) {
            return back()->withErrors(['moyens' => $erreur])->withInput();
        }

        if ($request->hasFile('logo')) {
            if ($app->logo) {
                Storage::disk('public')->delete($app->logo);
            }
            $app->logo = $request->file('logo')->store('app-logos', 'public');
        }
        $app->name = $data['name'];
        $app->description = $data['description'] ?? null;
        // Les applications créées avant le 17 oct. 2026 gardent leur webhook (repli quand une
        // requête n'envoie pas de callback_url) : on peut le changer ou le vider, pas en ajouter un.
        if ($app->webhook_url && $request->has('webhook_url')) {
            $app->webhook_url = $data['webhook_url'] ?: null;
        }
        $app->fill(self::reglages($request));
        $app->save();

        return back()->with('ok', 'Application modifiée.');
    }

    /** Les champs du formulaire (2 oct. 2026 : moyens acceptés, qui paie les frais). */
    protected static function regles(): array
    {
        return [
            'name'        => 'required|string|max:80',
            'description' => 'nullable|string|max:255',
            'webhook_url' => 'nullable|url|max:255',
            'logo'        => 'nullable|image|max:2048',
            'moyen_momo'  => 'nullable|boolean',
            'moyen_crypto' => 'nullable|boolean',
            'moyen_tchin' => 'nullable|boolean',
            'frais_paiement' => 'nullable|in:client,marchand',
            'frais_retrait'  => 'nullable|in:marchand,destinataire',
        ];
    }

    /** Au moins un moyen qui fonctionne : Mobile Money, ou la crypto quand elle sera ouverte. */
    protected static function moyensInvalides(Request $request): ?string
    {
        if (! $request->has('frais_paiement')) {
            return null; // ancien formulaire : rien ne change
        }
        $crypto = ApiApp::CRYPTO_PRET && $request->boolean('moyen_crypto');

        return $request->boolean('moyen_momo') || $crypto ? null : 'Choisissez au moins un moyen de paiement.';
    }

    /** Les réglages lus dans le formulaire ; un ancien formulaire sans ces champs ne change rien. */
    protected static function reglages(Request $request): array
    {
        if (! $request->has('frais_paiement')) {
            return [];
        }

        return [
            'moyen_momo'   => $request->boolean('moyen_momo'),
            'moyen_crypto' => ApiApp::CRYPTO_PRET && $request->boolean('moyen_crypto'),
            'moyen_tchin'  => $request->boolean('moyen_tchin'),
            'fees_on_customer' => $request->input('frais_paiement') === 'client',
            'retrait_frais_destinataire' => $request->input('frais_retrait') === 'destinataire',
        ];
    }

    public function destroy(Request $request)
    {
        $app = $request->user()->apiApps()->findOrFail($request->input('id'));
        if ($app->logo) {
            Storage::disk('public')->delete($app->logo);
        }
        $app->delete();

        return back()->with('ok', 'Application supprimée.');
    }

    /* ---------- Révélation des clés protégée par OTP (valable 1h) ---------- */

    public function otpRequest(Request $request)
    {
        $user = $request->user();
        $key = 'api-otp:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json(['ok' => false, 'message' => 'Trop de demandes. Patientez une minute.'], 429);
        }
        RateLimiter::hit($key, 60);

        $code = (string) random_int(100000, 999999);
        Cache::put('api-otp-code:'.$user->id, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(10));

        try {
            Mail::to($user->email)->send(new OtpMail($code));
        } catch (\Throwable $e) {
            Log::error('API OTP mail: '.$e->getMessage());

            return response()->json(['ok' => false, 'message' => 'Envoi du code impossible.'], 500);
        }

        return response()->json(['ok' => true]);
    }

    public function otpVerify(Request $request)
    {
        $data = $request->validate(['code' => 'required|digits:6']);
        $user = $request->user();
        $ck = 'api-otp-code:'.$user->id;
        $rec = Cache::get($ck);

        if (! $rec) {
            return response()->json(['ok' => false, 'message' => 'Code expiré.'], 422);
        }
        if ($rec['tries'] >= 5) {
            Cache::forget($ck);

            return response()->json(['ok' => false, 'message' => 'Trop d’essais.'], 429);
        }
        if (! Hash::check($data['code'], $rec['hash'])) {
            $rec['tries']++;
            Cache::put($ck, $rec, now()->addMinutes(10));

            return response()->json(['ok' => false, 'message' => 'Code incorrect.'], 422);
        }

        Cache::forget($ck);
        $request->session()->put('api_unlock_until', now()->addHour()->toIso8601String());

        return response()->json(['ok' => true]);
    }

    /**
     * Voir les clés (19 oct. 2026) : le Tchin PIN ou la biométrie, À CHAQUE FOIS (plus de code par e-mail).
     * 1. le défi : le PIN existe-t-il, et les options de la biométrie pour CETTE application.
     */
    public function clesDefi(Request $request, ApiApp $app)
    {
        abort_unless($app->user_id === $request->user()->id, 403);
        $u = $request->user();

        return response()->json([
            'ok' => true,
            'pin' => \App\Support\TchinPin::defini($u),
            'options' => \App\Support\Biometrie::optionsConfirmation($u, 'cles-api-'.$app->id),
        ]);
    }

    /** 2. Le PIN (ou la signature de la biométrie) vérifié : les clés. */
    public function clesVoir(Request $request, ApiApp $app)
    {
        abort_unless($app->user_id === $request->user()->id, 403);
        $u = $request->user();
        $d = $request->validate([
            'pin' => 'nullable|string|max:12',
            'bio' => 'nullable|array',
            'bio.id' => 'required_with:bio|string|max:1400',
            'bio.clientDataJSON' => 'required_with:bio|string|max:8000',
            'bio.authenticatorData' => 'required_with:bio|string|max:4000',
            'bio.signature' => 'required_with:bio|string|max:2000',
        ]);
        // Un PIN vide ou mal formé ne compte pas comme un essai (19 oct. 2026).
        if (empty($d['bio']) && ! preg_match('/^\d{6}$/', (string) ($d['pin'] ?? ''))) {
            return response()->json(['ok' => false, 'pin' => true, 'message' => 'Tapez votre Tchin PIN à 6 chiffres.'], 422);
        }
        try {
            if (! empty($d['bio'])) {
                \App\Support\Biometrie::verifier($u, $d['bio'], 'cles-api-'.$app->id);
            } else {
                \App\Support\TchinPin::verifier($u, (string) ($d['pin'] ?? ''));
            }
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'pin' => true, 'message' => $e->getMessage()], 422);
        }
        Log::info('Clés API vues', ['user' => $u->id, 'app' => $app->id, 'par' => ! empty($d['bio']) ? 'biometrie' : 'pin']);

        return response()->json([
            'ok' => true,
            'public_key' => $app->public_key,
            'secret_key' => $app->secret_key,
        ]);
    }

    public function keys(Request $request, ApiApp $app)
    {
        abort_unless($app->user_id === $request->user()->id, 403);
        if (! $this->unlocked($request)) {
            return response()->json(['ok' => false, 'message' => 'Vérification requise.'], 403);
        }

        return response()->json([
            'ok'          => true,
            'public_key'  => $app->public_key,
            'secret_key'  => $app->secret_key,
            'webhook_url' => $app->webhook_url,
        ]);
    }
}
