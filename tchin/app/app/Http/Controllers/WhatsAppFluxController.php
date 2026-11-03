<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\User;
use App\Support\FluxWhatsApp;
use App\Support\LettreWintg;
use App\Support\Pays;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * La connexion à Tchin depuis WhatsApp (Flow « tchin account », 27 oct. 2026).
 *
 * Même logique que la bulle de connexion du site (Auth\OtpController) : l'e-mail, puis un code
 * à 6 chiffres envoyé par la boîte des codes, puis le compte (créé s'il n'existe pas, avec les
 * informations de /compte/nom). À la fin, le numéro WhatsApp est noté sur le compte s'il n'en
 * avait pas, et le Flow se ferme en renvoyant le compte relié à Letou (espace Wintg).
 *
 * Écrans : CONNEXION (e-mail) → CODE → PROFIL (nouveau compte seulement) → fin.
 */
class WhatsAppFluxController extends Controller
{
    public function __invoke(Request $request)
    {
        // La requête vient bien de Meta : signée avec le secret de l'application.
        $secret = (string) config('flux_whatsapp.app_secret');
        if ($secret !== '' && ! hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('X-Hub-Signature-256'))) {
            return response('', 432);
        }
        try {
            [$requete, $aes, $iv] = FluxWhatsApp::dechiffrer($request->json()->all());
        } catch (\Throwable $e) {
            Log::warning('[Flux WhatsApp] '.$e->getMessage());

            return response('', 421); // WhatsApp recharge la clé publique et réessaie
        }

        try {
            $reponse = $this->traiter($requete);
        } catch (\Throwable $e) {
            report($e);
            $reponse = $this->ecran('CONNEXION', ['erreur' => 'Un souci est survenu. Réessayez dans un instant.']);
        }

        return response(FluxWhatsApp::chiffrer($reponse, $aes, $iv), 200)->header('Content-Type', 'text/plain');
    }

    private function traiter(array $r): array
    {
        if (($r['action'] ?? '') === 'ping') {
            return ['data' => ['status' => 'active']];
        }
        if (isset($r['data']['error'])) {
            Log::warning('[Flux WhatsApp] erreur signalée par WhatsApp', $r['data']);

            return ['data' => ['acknowledged' => true]];
        }

        $jeton = (string) ($r['flow_token'] ?? '');
        $numero = FluxWhatsApp::numeroDuJeton($jeton);
        if (! $numero) {
            return $this->ecran('CONNEXION', ['erreur' => 'Ce formulaire a expiré. Demandez-en un nouveau à Letou.']);
        }
        $d = (array) ($r['data'] ?? []);

        return match ($d['etape'] ?? '') {
            'email' => $this->envoyerCode($d, false),
            'renvoyer' => $this->envoyerCode($d, true),
            'code' => $this->verifierCode($d, $jeton, $numero),
            'profil' => $this->creerProfil($d, $jeton, $numero),
            default => $this->ecran('CONNEXION', ['erreur' => '']),
        };
    }

    private function envoyerCode(array $d, bool $renvoi): array
    {
        $email = strtolower(trim((string) ($d['email'] ?? '')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->ecran('CONNEXION', ['erreur' => 'Cette adresse e-mail n’est pas valide.']);
        }
        $cle = 'otp-req:'.$email;
        if (RateLimiter::tooManyAttempts($cle, 3)) {
            return $this->ecranCode($email, 'Trop de demandes : patientez une minute avant de redemander un code.');
        }
        RateLimiter::hit($cle, 60);

        $code = (string) random_int(100000, 999999);
        Cache::put('otp:'.$email, ['hash' => Hash::make($code), 'tries' => 0], now()->addMinutes(10));
        try {
            Mail::mailer('connexion')->to($email)->send(new OtpMail($code));
        } catch (\Throwable $e) {
            Log::error('[Flux WhatsApp] code non envoyé : '.$e->getMessage());

            return $this->ecran('CONNEXION', ['erreur' => 'Impossible d’envoyer le code pour le moment. Réessayez.']);
        }

        return $this->ecranCode($email, '', $renvoi);
    }

    private function verifierCode(array $d, string $jeton, string $numero): array
    {
        $email = strtolower(trim((string) ($d['email'] ?? '')));
        $code = preg_replace('/\D/', '', (string) ($d['code'] ?? ''));
        $rec = Cache::get('otp:'.$email);
        if (! $rec) {
            return $this->ecranCode($email, 'Ce code a expiré : appuyez sur « Renvoyer le code ».');
        }
        if ($rec['tries'] >= 5) {
            Cache::forget('otp:'.$email);

            return $this->ecranCode($email, 'Trop d’essais : appuyez sur « Renvoyer le code ».');
        }
        if (strlen($code) !== 6 || ! Hash::check($code, $rec['hash'])) {
            $rec['tries']++;
            Cache::put('otp:'.$email, $rec, now()->addMinutes(10));

            return $this->ecranCode($email, 'Code incorrect. Vérifiez l’e-mail reçu de Tchin.');
        }
        Cache::forget('otp:'.$email);

        // L'e-mail est prouvé : la suite (profil) n'est permise que pour ce Flow, pendant 15 minutes.
        Cache::put('flux-verifie:'.sha1($jeton), ['email' => $email, 'nouvelles' => filter_var($d['nouvelles'] ?? false, FILTER_VALIDATE_BOOLEAN)], now()->addMinutes(15));

        $user = User::where('email', $email)->first();
        if ($user?->blocked) {
            return $this->ecranCode($email, 'Ce compte est suspendu. Écrivez à contact@wintg.group.');
        }
        if ($user && filled($user->business_name)) {
            return $this->terminer($user, $jeton, $numero, false);
        }

        return $this->ecran('PROFIL', ['email' => $email, 'erreur' => '', 'pays' => $this->pays()]);
    }

    private function creerProfil(array $d, string $jeton, string $numero): array
    {
        $verifie = Cache::get('flux-verifie:'.sha1($jeton));
        $email = strtolower(trim((string) ($d['email'] ?? '')));
        if (! $verifie || $verifie['email'] !== $email) {
            return $this->ecran('CONNEXION', ['erreur' => 'Votre code a expiré : recommencez avec votre e-mail.']);
        }
        $activite = trim((string) ($d['activite'] ?? ''));
        $nom = trim((string) ($d['nom'] ?? ''));
        $pays = strtoupper((string) ($d['pays'] ?? ''));
        $erreur = match (true) {
            mb_strlen($activite) < 2 || mb_strlen($activite) > 60 => 'Le nom de votre activité doit faire entre 2 et 60 caractères.',
            mb_strlen($nom) < 2 || mb_strlen($nom) > 80 => 'Écrivez votre nom complet.',
            ! in_array($pays, Pays::codes(), true) => 'Choisissez votre pays.',
            ! filter_var($d['cgu'] ?? false, FILTER_VALIDATE_BOOLEAN) => 'Acceptez les conditions d’utilisation pour continuer.',
            default => '',
        };
        if ($erreur !== '') {
            return $this->ecran('PROFIL', ['email' => $email, 'erreur' => $erreur, 'pays' => $this->pays()]);
        }

        $user = User::firstOrCreate(['email' => $email], ['name' => Str::before($email, '@'), 'password' => Hash::make(Str::random(40))]);
        $nouveau = $user->wasRecentlyCreated;
        if ($user->blocked) {
            return $this->ecran('CONNEXION', ['erreur' => 'Ce compte est suspendu. Écrivez à contact@wintg.group.']);
        }
        if (! $user->identityLocked() || blank($user->business_name)) {
            $user->business_name = $activite;
            $user->owner_name = $nom;
            $user->country = $pays;
        }
        if (blank($user->phone)) {
            $user->phone = '+'.$numero;
        }
        $user->save();

        return $this->terminer($user, $jeton, $numero, $nouveau);
    }

    /** Relie le numéro au compte et ferme le Flow : WhatsApp renvoie ces informations à Letou. */
    private function terminer(User $user, string $jeton, string $numero, bool $nouveau): array
    {
        if (blank($user->whatsapp)) {
            $user->whatsapp = '+'.$numero;
            $user->save();
        }
        $verifie = Cache::pull('flux-verifie:'.sha1($jeton));
        if (! empty($verifie['nouvelles'])) {
            LettreWintg::abonner('', '+'.$numero);
        }
        Log::info('[Flux WhatsApp] compte relié', ['compte' => $user->id, 'numero' => substr($numero, 0, 5).'…', 'nouveau' => $nouveau]);

        return ['screen' => 'SUCCESS', 'data' => ['extension_message_response' => ['params' => [
            'flow_token' => $jeton,
            'tchin_id' => $user->id,
            'email' => $user->email,
            'activite' => (string) $user->business_name,
            'nom' => (string) ($user->owner_name ?: $user->name),
            'nouveau' => $nouveau,
            'preuve' => FluxWhatsApp::preuve($numero, $user->id),
        ]]]];
    }

    private function ecranCode(string $email, string $erreur, bool $renvoi = false): array
    {
        [$nom, $domaine] = explode('@', $email) + [1 => ''];
        $masque = mb_substr($nom, 0, 2).str_repeat('•', max(1, min(6, mb_strlen($nom) - 2))).'@'.$domaine;

        return $this->ecran('CODE', [
            'email' => $email,
            'info' => ($renvoi ? 'Nouveau code envoyé à ' : 'Nous avons envoyé un code à 6 chiffres à ').$masque.'. Il est valable 10 minutes (pensez aux indésirables).',
            'erreur' => $erreur,
        ]);
    }

    /** @return list<array{id: string, title: string}> */
    private function pays(): array
    {
        return Pays::actifs()->map(fn ($p) => ['id' => $p['code'], 'title' => $p['name']])->values()->all();
    }

    private function ecran(string $nom, array $donnees): array
    {
        return ['screen' => $nom, 'data' => $donnees];
    }
}
