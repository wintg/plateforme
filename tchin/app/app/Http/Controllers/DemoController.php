<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DemoController extends Controller
{
    public const PRICE = 400;      // prix du produit digital
    public const WITHDRAW = 300;   // montant retirable dans la démo

    /** En-têtes API (clés réelles du compte de démo — live). */
    protected function headers(): array
    {
        return [
            'TCHIN-PUBLIC-KEY'  => config('tchin.demo_pk'),
            'TCHIN-PRIVATE-KEY' => config('tchin.demo_sk'),
            'Accept'            => 'application/json',
        ];
    }

    protected function statusOf(?string $token): ?string
    {
        if (! $token) {
            return null;
        }
        try {
            $r = Http::withHeaders($this->headers())->timeout(20)->get(url('/api/v1/payments/'.$token.'/status'));

            return $r->json()['status'] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function index(Request $request)
    {
        $token = $request->query('token') ?: session('demo_token');
        $status = $this->statusOf($token);
        if ($status === 'completed' && $token) {
            session(['demo_paid' => $token]);
        }

        // Moyens de retrait disponibles
        $methods = [];
        foreach (config('operators.methods') as $cc => $list) {
            foreach ($list as $m) {
                if ($m['active']) {
                    $methods[] = ['code' => $m['code'], 'label' => $m['name'].' · '.$cc];
                }
            }
        }

        return view('demo.shop', [
            'price'     => self::PRICE,
            'withdraw'  => self::WITHDRAW,
            'returned'  => $request->query('status'),
            'payStatus' => $status,
            'paid'      => (bool) session('demo_paid'),
            'methods'   => $methods,
        ]);
    }

    /** Encaissement : crée un paiement live et redirige le client. */
    public function checkout(Request $request)
    {
        try {
            $res = Http::withHeaders($this->headers())->timeout(25)->post(url('/api/v1/payments'), [
                'amount'       => self::PRICE,
                'description'  => 'Document digital — Awaki',
                'env'          => 'live',
                'return_url'   => route('demo'),
                'callback_url' => route('demo.webhook'),
            ]);
            $data = $res->json() ?? [];
        } catch (\Throwable $e) {
            return back()->withErrors(['demo' => 'Service de paiement indisponible.']);
        }

        if (! empty($data['payment_url'])) {
            session(['demo_token' => $data['token'], 'demo_paid' => null]);

            return redirect()->away($data['payment_url']);
        }

        return back()->withErrors(['demo' => $data['message'] ?? 'Paiement indisponible (vérifiez les clés API).']);
    }

    /** Téléchargement du document (seulement si le paiement est confirmé). */
    public function download()
    {
        $token = session('demo_paid') ?: session('demo_token');
        abort_unless($token && $this->statusOf($token) === 'completed', 403, 'Paiement non confirmé.');

        $path = storage_path('app/demo/produit.pdf');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'Document-Awaki.pdf');
    }

    /** Retrait live : reverse 300 FCFA sur un numéro Mobile Money. */
    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'phone'  => 'required|string|max:20',
            'method' => 'required|string|max:60',
        ]);

        // PayDunya attend un numéro local sans espaces ni indicatif.
        $phone = preg_replace('/\D+/', '', $data['phone']);
        if (strlen($phone) < 6) {
            return back()->withErrors(['retrait' => 'Numéro invalide.']);
        }

        try {
            $init = Http::withHeaders($this->headers())->timeout(40)->post(url('/api/v1/disburse/initiate'), [
                'account_alias' => $phone,
                'amount'        => self::WITHDRAW,
                'withdraw_mode' => $data['method'],
                'callback_url'  => rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/api/paydunya/ipn',
            ])->json() ?? [];

            if (empty($init['disburse_token'])) {
                return back()->withErrors(['retrait' => $init['message'] ?? 'Retrait refusé (solde insuffisant sur ce pays ?).']);
            }

            $sub = Http::withHeaders($this->headers())->timeout(40)->post(url('/api/v1/disburse/submit'), [
                'disburse_token' => $init['disburse_token'],
            ])->json() ?? [];
        } catch (\Throwable $e) {
            return back()->withErrors(['retrait' => 'Service de retrait indisponible.']);
        }

        $ok = ($sub['success'] ?? false) === true || in_array($sub['status'] ?? '', ['success', 'pending'], true);
        if ($ok) {
            return back()->with('ok', 'Retrait de '.self::WITHDRAW.' FCFA envoyé sur le '.$data['phone'].'.');
        }

        return back()->withErrors(['retrait' => $sub['message'] ?? 'Retrait échoué.']);
    }

    /** Récepteur de webhook (notification serveur). */
    public function webhook(Request $request)
    {
        $d = $request->input('data', []);
        if ($ref = ($d['reference'] ?? null)) {
            Cache::put('demo_wh:'.$ref, $d['status'] ?? 'inconnu', 3600);
        }

        return response()->json(['received' => true]);
    }
}
