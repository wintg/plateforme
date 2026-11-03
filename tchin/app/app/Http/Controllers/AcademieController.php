<?php

namespace App\Http\Controllers;

use App\Mail\AcademieCodeMail;
use App\Models\Formation;
use App\Models\User;
use App\Support\PartnerToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Wintg Académie (24 oct. 2026), servie par l'app Tchin sur etude.wintg.group : les formations, et la connexion
 * avec le compte Tchin.
 *  - « Se connecter » : la bulle (feuille sur téléphone) montre les animations Wintg et Tchin, puis passe par
 *    tchin.tech/sso : déjà connecté à Tchin = connecté ici ; sinon retour avec ?connexion=email.
 *  - Par e-mail : code à 6 chiffres envoyé par la boîte de connexion de Tchin, au logo Wintg Académie.
 *    Le compte Tchin est créé s'il n'existe pas, et on pose aussi la session sur tchin.tech (/sso/poser).
 */
class AcademieController extends Controller
{
    public static function domaine(): string
    {
        return (string) config('tchin.academie_domaine', 'etude.wintg.group');
    }

    public function accueil(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $formations = Formation::publiees()
            ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('titre', 'like', '%'.$q.'%')->orWhere('resume', 'like', '%'.$q.'%')))
            ->get();

        return view('academie.accueil', ['formations' => $formations, 'q' => $q]);
    }

    public function formation(string $slug)
    {
        [$f, $lecons, $quiz] = $this->charger($slug);

        return view('academie.formation', ['f' => $f, 'lecons' => $lecons, 'quiz' => $quiz, 'objectifs' => $f->listeObjectifs(),
            'autres' => Formation::publiees()->where('id', '!=', $f->id)->limit(3)->get()]);
    }

    /** Une leçon, sur sa propre page. */
    public function lecon(string $slug, int $n)
    {
        [$f, $lecons, $quiz] = $this->charger($slug);
        abort_unless($n >= 1 && $n <= $lecons->count(), 404);

        return view('academie.lecon', ['f' => $f, 'lecons' => $lecons, 'quiz' => $quiz, 'l' => $lecons[$n - 1], 'n' => $n]);
    }

    /** Le quiz final : toutes les questions des leçons, à la suite. */
    public function quiz(string $slug)
    {
        [$f, $lecons, $quiz] = $this->charger($slug);
        abort_unless($quiz->count() && $lecons->count(), 404);

        return view('academie.lecon', ['f' => $f, 'lecons' => $lecons, 'quiz' => $quiz, 'l' => null, 'n' => null]);
    }

    /** La formation publiée, ses leçons et les questions de quiz de toutes ses leçons. */
    private function charger(string $slug): array
    {
        $f = Formation::where('slug', $slug)->where('publiee', true)->firstOrFail();
        $lecons = $f->lecons()->get()->values();
        $quiz = $lecons->flatMap(fn ($l) => array_values(array_filter($l->blocs ?? [], fn ($b) => ($b['type'] ?? '') === 'quiz' && ! empty($b['choix']))))->values();

        return [$f, $lecons, $quiz];
    }

    /** Vers tchin.tech/sso : il nous rend un jeton si la personne y est connectée. */
    public function versTchin()
    {
        $retour = 'https://'.self::domaine().'/connexion/retour';

        return redirect(rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/sso?to='.urlencode($retour));
    }

    public function retour(Request $request)
    {
        $jeton = (string) $request->query('sso', '');
        $charge = $jeton !== 'none' ? PartnerToken::read($jeton) : null;
        if (! $charge || empty($charge['id'])) {
            return redirect('/?connexion=email');
        }
        $user = User::find((int) $charge['id']);
        if (! $user || $user->blocked) {
            return redirect('/?connexion=email');
        }
        Auth::login($user);
        session(['connecte_le' => time()]);
        $request->session()->regenerate();

        return redirect('/?connecte=1');
    }

    /** Le code par e-mail (boîte de connexion de Tchin, logo Wintg Académie). */
    public function code(Request $request)
    {
        $data = $this->valider($request, ['email' => 'required|email'], ['email.required' => 'Entrez votre e-mail.', 'email.email' => 'E-mail invalide.']);
        $email = strtolower(trim($data['email']));
        $cle = 'acad-otp-req:'.$email;
        if (RateLimiter::tooManyAttempts($cle, 3)) {
            return response()->json(['ok' => false, 'message' => 'Trop de demandes. Patientez une minute.'], 429);
        }
        RateLimiter::hit($cle, 60);

        $code = (string) random_int(100000, 999999);
        Cache::put('acad-otp:'.$email, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(10));
        try {
            Mail::mailer('connexion')->to($email)->send(new AcademieCodeMail($code));
        } catch (\Throwable $e) {
            Log::error('Académie, code non envoyé : '.$e->getMessage());

            return response()->json(['ok' => false, 'message' => 'Impossible d’envoyer le code pour le moment.'], 500);
        }

        return response()->json(['ok' => true]);
    }

    public function verifier(Request $request)
    {
        $data = $this->valider($request, ['email' => 'required|email', 'code' => 'required|digits:6'], ['code.digits' => 'Le code a 6 chiffres.', 'email.email' => 'E-mail invalide.']);
        $email = strtolower(trim($data['email']));
        $rec = Cache::get('acad-otp:'.$email);
        if (! $rec) {
            return response()->json(['ok' => false, 'message' => 'Code expiré. Demandez-en un nouveau.'], 422);
        }
        if ($rec['tries'] >= 5) {
            Cache::forget('acad-otp:'.$email);

            return response()->json(['ok' => false, 'message' => 'Trop d’essais. Demandez un nouveau code.'], 429);
        }
        if (! Hash::check($data['code'], $rec['hash'])) {
            $rec['tries']++;
            Cache::put('acad-otp:'.$email, $rec, now()->addMinutes(10));

            return response()->json(['ok' => false, 'message' => 'Code incorrect.'], 422);
        }
        Cache::forget('acad-otp:'.$email);

        $user = User::firstOrCreate(['email' => $email], ['name' => Str::before($email, '@'), 'password' => Hash::make(Str::random(40))]);
        if ($user->blocked) {
            return response()->json(['ok' => false, 'message' => 'Ce compte est suspendu. Contactez le support.'], 403);
        }
        Auth::login($user);
        session(['connecte_le' => time()]);
        $request->session()->regenerate();

        // Connecté aussi sur tchin.tech : un passage éclair par /sso/poser, qui revient ici.
        $jeton = Str::random(48);
        Cache::put('sso-poser:'.$jeton, $user->id, now()->addMinutes(2));
        $retour = 'https://'.self::domaine().'/?connecte=1';

        return response()->json(['ok' => true, 'redirect' => rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/sso/poser?jeton='.$jeton.'&to='.urlencode($retour)]);
    }

    /** Valide et répond toujours en JSON (la bulle affiche le message), même hors de /api. */
    protected function valider(Request $request, array $regles, array $messages): array
    {
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), $regles, $messages);
        if ($v->fails()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json(['ok' => false, 'message' => $v->errors()->first()], 422));
        }

        return $v->validated();
    }

    public function deconnexion(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /** Côté tchin.tech : pose la session à partir d'un jeton à usage unique de l'Académie, puis renvoie. */
    public function poser(Request $request)
    {
        $to = (string) $request->query('to', '');
        $hote = parse_url($to, PHP_URL_HOST);
        $id = Cache::pull('sso-poser:'.(string) $request->query('jeton', ''));
        if ($id && ($user = User::find($id)) && ! $user->blocked) {
            Auth::login($user);
            session(['connecte_le' => time()]);
            $request->session()->regenerate();
        }

        return redirect(in_array($hote, [self::domaine(), 'demo.tchin.tech'], true) ? $to : '/');
    }
}
