<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Services\Checkout;
use App\Services\Paydunya;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentLinkController extends Controller
{
    protected function rules(): array
    {
        return [
            'title'       => 'required|string|max:80',
            'description' => 'nullable|string|max:255',
            'is_fixed'    => 'required|boolean',
            'amount'      => 'nullable|required_if:is_fixed,1|integer|min:100|max:100000000',
            'env'         => 'required|in:sandbox,live',
            'logo'        => 'nullable|image|max:2048',
            'payment_methods' => 'required|in:momo,crypto,both',
        ];
    }

    public function index(Request $request)
    {
        return view('pages.links', [
            // On n'affiche que les liens créés manuellement (pas ceux générés via l'API du marchand).
            // Avec les ventes réelles de chaque lien (18 oct. 2026 : affichées sur sa carte).
            'links' => $request->user()->paymentLinks()->whereNull('api_app_id')->where(fn ($q) => $q->whereNull('kind')->orWhere('kind', '!=', 'conversation'))
                ->withCount(['transactions as ventes_count' => fn ($q) => $q->where('status', 'completed')->where('env', 'live')])
                ->withSum(['transactions as ventes_sum_amount' => fn ($q) => $q->where('status', 'completed')->where('env', 'live')], 'amount')
                ->latest()->get(),
            'kyc'   => $request->user()->kyc_status ?? 'none',
            // Les liens de retrait envoyés (18 oct. 2026), leur état suivi, et les soldes pour en créer.
            'retraits'      => \App\Models\LienRetrait::where('user_id', $request->user()->id)->whereNull('api_app_id')->latest()->take(30)->get()->map(fn ($l) => \App\Services\LiensRetrait::suivre($l)),
            'soldesRetrait' => \App\Services\LiensRetrait::soldes($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        $u = $request->user();
        abort_unless(($u->kyc_status ?? 'none') === 'approved', 403, 'Compte non vérifié.');

        $data = $request->validate($this->rules());

        do {
            $token = Str::lower(Str::random(10));
        } while (PaymentLink::where('token', $token)->exists());

        $logo = $request->hasFile('logo') ? $request->file('logo')->store('payment-logos', 'public') : null;

        $link = $u->paymentLinks()->create([
            'token'       => $token,
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'is_fixed'    => (bool) $data['is_fixed'],
            'fees_on_customer' => true, // 19 oct. 2026 : le client paie les frais, le marchand reçoit son prix
            'payment_methods'  => $data['payment_methods'],
            'amount'      => $data['is_fixed'] ? $data['amount'] : null,
            'env'         => $data['env'],
            'logo'        => $logo,
            'active'      => true,
        ]);

        return back()->with('created_url', $link->url())->with('created_title', $link->title);
    }

    public function update(Request $request)
    {
        $u = $request->user();
        $link = $u->paymentLinks()->where('token', $request->input('token'))->firstOrFail();

        $data = $request->validate($this->rules());

        if ($request->hasFile('logo')) {
            if ($link->logo) {
                Storage::disk('public')->delete($link->logo);
            }
            $link->logo = $request->file('logo')->store('payment-logos', 'public');
        }

        $link->title       = $data['title'];
        $link->description = $data['description'] ?? null;
        $link->is_fixed    = (bool) $data['is_fixed'];
        $link->fees_on_customer = true; // 19 oct. 2026 : le client paie les frais
        $link->payment_methods = $data['payment_methods'];
        $link->amount      = $data['is_fixed'] ? $data['amount'] : null;
        $link->env         = $data['env'];
        $link->save();

        return back()->with('ok', 'Lien modifié.');
    }

    public function destroy(Request $request)
    {
        $u = $request->user();
        $link = $u->paymentLinks()->where('token', $request->input('token'))->firstOrFail();

        if ($link->logo) {
            Storage::disk('public')->delete($link->logo);
        }
        $link->delete();

        return back()->with('ok', 'Lien supprimé.');
    }

    /** Annulation par le client : marque la transaction échouée (live) et renvoie au marchand. */
    public function cancel(PaymentLink $link)
    {
        abort_unless($link->active, 404);

        if (! $link->isSandbox()) {
            $tx = Payments::initiate([
                'user_id'         => $link->user_id,
                'payment_link_id' => $link->id,
                'amount'          => (int) ($link->amount ?? 0),
                'token'           => 'cnl_'.Str::lower(Str::random(16)),
                'env'             => 'live',
            ], 'failed');
            Payments::webhook($tx); // on prévient aussi le marchand de l'échec
        } else {
            Payments::webhookTest($link, 'cancelled'); // webhook de test à l'annulation
        }

        return redirect()->away($this->merchantUrl($link, 'cancel') ?: config('tchin.url', 'https://tchin.tech'));
    }

    /**
     * URL de retour vers le SITE MARCHAND (jamais une page Tchin), avec ?status= & ?token=.
     * Ordre : URL explicite (cancel_url / return_url) puis la page d'origine (referer). Null si aucune.
     */
    protected function merchantUrl(PaymentLink $link, string $status): ?string
    {
        $base = $status === 'cancel'
            ? ($link->cancel_url ?: $link->return_url ?: $link->referer)
            : ($link->return_url ?: $link->referer);

        // referer peut être une étiquette (« ia ») et pas une adresse : on ne redirige que vers http(s).
        if (! $base || ! preg_match('#^https?://#i', $base)) {
            return null;
        }
        $sep = str_contains($base, '?') ? '&' : '?';

        return $base.$sep.'status='.$status.'&token='.$link->token;
    }

    /**
     * Où en est le paiement que CE client vient de lancer.
     *
     * La page d'attente l'interroge toutes les quelques secondes. Seul le jeton
     * de facture — que le client tient dans son adresse, et que personne
     * d'autre ne connaît — donne la réponse : un lien réutilisable sert
     * plusieurs clients, et aucun ne doit lire le paiement d'un autre.
     *
     * Pas de contrôle « lien actif » ici : un paiement réglé doit toujours
     * pouvoir dire qu'il l'est.
     */
    public function statut(Request $request, PaymentLink $link)
    {
        $tx = self::transactionEnAttente($link, (string) $request->query('attente', ''));

        return response()
            ->json(['status' => $tx ? self::etat($tx) : 'unknown'])
            ->header('Cache-Control', 'no-store');
    }

    /** Le paiement de ce lien qui porte ce jeton de facture, ou rien. */
    protected static function montantDe(PaymentLink $link, array $data): int
    {
        return (int) ($link->is_fixed ? $link->amount : ($data['amount'] ?? 0));
    }

    /** La réduction Mobile Money : un ancien bon d'e-mail encore valable, sinon la réduction du jour (Promo). */
    public static function remiseMomo(PaymentLink $link, array $data): int
    {
        $montant = self::montantDe($link, $data);
        if (! empty($data['remise']) && ($bon = \App\Services\Relances::remisePour($link, $data['remise'], $montant, (string) $data['country'], (string) $data['method'])) > 0) {
            return $bon;
        }
        $q = \App\Services\FeeSchedule::quotePayin($montant, (string) $data['country'], $link->user_id, (bool) $link->fees_on_customer);

        return \App\Services\Promo::pour(\App\Services\Promo::moyenDuLien($link), 'momo', (int) $q['charged'], (int) $q['fee'], $link->isSandbox());
    }

    public static function transactionEnAttente(PaymentLink $link, string $jeton): ?\App\Models\Transaction
    {
        if ($jeton === '' || strlen($jeton) > 120) {
            return null;
        }

        return \App\Models\Transaction::where('payment_link_id', $link->id)
            ->where('provider_token', $jeton)
            ->first();
    }

    /** Le statut réduit aux trois écrans de la page : attente, réussite, échec. */
    public static function etat(\App\Models\Transaction $tx): string
    {
        return match ($tx->status) {
            'completed'           => 'completed',
            'failed', 'cancelled' => 'failed',
            default               => 'pending',
        };
    }

    /* ---------- Payer en crypto sur la page (2 oct. 2026) ---------- */

    public function crypto(Request $request, PaymentLink $link)
    {
        $data = $request->validate([
            'devise' => 'required|string|in:USDT,TRX,BNB,SOL,GRAM',
            'amount' => $link->is_fixed ? 'nullable' : 'required|integer|min:100|max:100000000',
            'reponse' => 'nullable|uuid',
        ]);
        if ($link->kind === 'formulaire' && ! FormulairesPaiementController::reponseValide($link, $data['reponse'] ?? null)) {
            return response()->json(['ok' => false, 'message' => 'Remplissez d’abord le formulaire.'], 422);
        }
        try {
            $p = \App\Services\PaiementsCrypto::creer($link, $data['devise'], $link->is_fixed ? null : (int) $data['amount']);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        // La réponse (formulaire) ou le contact (encaissement, 19 oct. 2026) suit ce paiement.
        FormulairesPaiementController::relier($link, $data['reponse'] ?? null, null, $p->jeton);

        return response()->json(['ok' => true] + \App\Services\PaiementsCrypto::etat($p));
    }

    public function cryptoEtat(PaymentLink $link, string $jeton)
    {
        $p = \App\Models\PaiementCrypto::where('payment_link_id', $link->id)->where('jeton', $jeton)->firstOrFail();

        return response()->json(['ok' => true] + \App\Services\PaiementsCrypto::etat(\App\Services\PaiementsCrypto::verifier($p)))
            ->header('Cache-Control', 'no-store');
    }

    public function cryptoSimuler(PaymentLink $link, string $jeton)
    {
        $p = \App\Models\PaiementCrypto::where('payment_link_id', $link->id)->where('jeton', $jeton)->firstOrFail();
        try {
            $p = \App\Services\PaiementsCrypto::simuler($p);
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true] + \App\Services\PaiementsCrypto::etat($p));
    }

    /* ---------- Public ---------- */

    public function show(Request $request, PaymentLink $link)
    {
        abort_unless($link->active, 404);

        // Mémorise la page d'origine du marchand pour y renvoyer le client,
        // même si le marchand n'a pas défini de return_url.
        if (! $link->return_url && ! $link->referer) {
            $ref = $request->headers->get('referer');
            $host = parse_url(config('tchin.url', 'https://tchin.tech'), PHP_URL_HOST);
            if ($ref && $host && ! str_contains($ref, $host)) {
                $link->forceFill(['referer' => mb_substr($ref, 0, 255)])->save();
            }
        }

        $link->load('user');
        if (! $request->query('status') && ! $request->query('attente')) {
            \App\Services\RapportsLiens::visite($link);
        }

        return view('pay.show', ['link' => $link]);
    }

    public function pay(Request $request, PaymentLink $link, Checkout $checkout)
    {
        abort_unless($link->active, 404);

        $embed = $request->boolean('embed'); // paiement dans une iframe (plugin Bubble / popup)
        // La feuille du kit tchin-pay.js (19 oct. 2026) : on y reste après « Payer ».
        $vue = $embed && $request->input('vue') === 'feuille' ? 'feuille' : null;

        $rules = [
            'country' => 'required|string|size:2',
            'method'  => 'required|string|max:60',
            'phone'   => 'required|string|max:20',
            'amount'  => $link->is_fixed ? 'nullable' : 'required|integer|min:100|max:100000000',
            // Le client ne saisit plus son nom/email ; ils restent acceptés (optionnels).
            'name'    => 'nullable|string|max:80',
            'email'   => 'nullable|email|max:120',
            'reponse' => 'nullable|uuid', // formulaire de paiement (18 oct. 2026)
            'remise'  => 'nullable|uuid',  // bon de remise d'une relance (18 oct. 2026)
        ];
        if ($link->isSandbox()) {
            $rules['password'] = 'required|string|max:60'; // mot de passe du compte test PayDunya
        } else {
            $rules['otp'] = 'nullable|string|max:12';
        }
        $data = $request->validate($rules);
        if ($link->kind === 'formulaire' && ! FormulairesPaiementController::reponseValide($link, $data['reponse'] ?? null)) {
            return back()->withErrors(['pay' => 'Remplissez d’abord le formulaire.']);
        }
        // Paiement par l'API : un pays de l'application (2 oct. 2026).
        if ($link->api_app_id && $link->apiApp && ! in_array(strtoupper($data['country']), $link->apiApp->paysPermis(), true)) {
            return back()->withErrors(['pay' => 'Ce pays n’est pas pris en charge : Togo, Bénin ou Burkina Faso.'])->withInput();
        }

        // Toute la logique d'encaissement est mutualisée dans le service Checkout (partagé avec l'API).
        $result = $checkout->charge($link, [
            'country'    => $data['country'],
            'method'     => $data['method'],
            'phone'      => $data['phone'],
            'otp'        => $data['otp'] ?? null,
            'password'   => $data['password'] ?? null,
            'name'       => $data['name'] ?? null,
            'email'      => $data['email'] ?? null,
            'amount'     => $link->is_fixed ? null : ($data['amount'] ?? null),
            'remise'     => $remise = self::remiseMomo($link, $data),
            'return_url' => url('/pay/'.$link->token.'?status=success'.($embed ? '&embed=1' : '').($vue ? '&vue=feuille' : '')),
            'cancel_url' => url('/pay/'.$link->token.'?status=cancel'.($embed ? '&embed=1' : '').($vue ? '&vue=feuille' : '')),
        ]);

        if (($remise ?? 0) > 0 && ! empty($result['invoice_token'])) {
            if (! empty($data['remise']) && \App\Services\Relances::remisePour($link, $data['remise'], self::montantDe($link, $data), (string) $data['country'], (string) $data['method']) > 0) {
                \App\Services\Relances::noterUsage($data['remise'], (string) $result['invoice_token'], (int) $remise);
            } else {
                \App\Services\Promo::noter($link->id, (string) $result['invoice_token'], (int) $remise, $data['email'] ?? null, $link->isSandbox());
            }
        }
        // Formulaire de paiement : la réponse suit ce paiement (18 oct. 2026).
        if (! empty($result['invoice_token'])) {
            FormulairesPaiementController::relier($link, $data['reponse'] ?? null, (string) $result['invoice_token']);
        }

        // Redirection opérateur (Wave / Orange Money QR / Djamo) — sandbox & live.
        if (($result['action'] ?? null) === 'redirect' && ! empty($result['redirect_url'])) {
            return redirect()->away($result['redirect_url']);
        }

        // Mode test : succès affiché mais AUCUN crédit réel.
        if ($link->isSandbox()) {
            if (($result['status'] ?? null) === 'completed') {
                if ($embed) {
                    return redirect()->route('pay.show', ['link' => $link->token, 'embed' => 1, 'vue' => $vue])->with('paid', true);
                }
                if ($url = $this->merchantUrl($link, 'success')) {
                    return redirect()->away($url); // retour direct au site marchand
                }

                return redirect()->route('pay.show', $link->token)->with('paid', true);
            }

            // Sans réponse du fournisseur, l'essai attend, comme en réel.
            if (($result['status'] ?? null) === 'pending') {
                return redirect()->route('pay.show', array_filter([
                    'link'    => $link->token,
                    'attente' => $result['invoice_token'] ?? null,
                    'embed'   => $embed ? 1 : null, 'vue' => $vue,
                ]))->with('processing', $result['message'] ?? 'Paiement en cours.');
            }

            return back()->withErrors(['pay' => $result['message'] ?? 'Paiement refusé.'])->withInput();
        }

        // Live : accepté = en attente (confirmation + crédit via le webhook IPN).
        // Le jeton de facture voyage dans l'adresse : la page d'attente s'en sert
        // pour suivre CE paiement et renvoyer le client chez le marchand dès la
        // confirmation — y compris après un rechargement.
        if ($result['ok'] ?? false) {
            return redirect()->route('pay.show', array_filter([
                'link'    => $link->token,
                'attente' => $result['invoice_token'] ?? null,
                'embed'   => $embed ? 1 : null, 'vue' => $vue,
            ]))->with('processing', $result['message'] ?? 'Paiement en cours, confirmez sur votre téléphone.');
        }

        return back()->withErrors(['pay' => $result['message'] ?? 'Paiement refusé.'])->withInput();
    }
}
