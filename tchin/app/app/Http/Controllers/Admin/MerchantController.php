<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\CountryBalance;
use App\Models\FraisMarchand;
use App\Models\KycSubmission;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MerchantController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $filter = $request->input('filter'); // blocked | unverified | pending

        $merchants = User::withCount(['transactions', 'paymentLinks', 'apiApps'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('business_name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            }))
            ->when($filter === 'blocked', fn ($query) => $query->where('blocked', true))
            ->when($filter === 'unverified', fn ($query) => $query->where(fn ($w) => $w->whereNull('kyc_status')->orWhere('kyc_status', '!=', 'approved')))
            ->when($filter === 'pending', fn ($query) => $query->where('kyc_status', 'pending'))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.merchants', compact('merchants', 'q', 'filter'));
    }

    /** Fiche marchand 360°. */
    public function show(User $user)
    {
        $user->loadCount(['transactions', 'paymentLinks', 'apiApps']);

        $balances     = $user->countryBalances()->orderBy('country')->get();
        $apps         = $user->apiApps()->withCount('paymentLinks')->latest()->get();
        $links        = $user->paymentLinks()->latest()->take(10)->get();
        $transactions = $user->transactions()->latest()->take(15)->get();
        $kycs         = KycSubmission::where('user_id', $user->id)->latest()->get();

        $payinVolume   = (int) $user->transactions()->where('status', 'completed')->whereIn('type', ['payment', 'payin'])->sum('amount');
        $payoutVolume  = (int) $user->transactions()->where('type', 'payout')->whereIn('status', ['completed', 'pending'])->sum('amount');
        $feesGenerated = (int) $user->transactions()->where('status', 'completed')->sum('fee');

        $audit = AdminAuditLog::where('target_type', 'User')->where('target_id', $user->id)->latest()->take(15)->get();
        $fraisPerso = FraisMarchand::where('user_id', $user->id)->get()->keyBy('operation');

        return view('admin.merchant-show', compact(
            'user', 'balances', 'apps', 'links', 'transactions', 'kycs',
            'payinVolume', 'payoutVolume', 'feesGenerated', 'audit', 'fraisPerso'
        ));
    }

    /**
     * Frais personnalisés du marchand (recharge Mobile Money, dépôt crypto).
     * Un champ vide = le tarif normal ; la ligne est alors supprimée.
     */
    public function frais(Request $request, User $user)
    {
        $data = $request->validate([
            'depot_mobile_money_taux' => 'nullable|numeric|min:0|max:20',
            'depot_crypto_taux'       => 'nullable|numeric|min:0|max:20',
            'depot_crypto_minimum'    => 'nullable|numeric|min:0|max:100',
            'retrait_mobile_money_taux' => 'nullable|numeric|min:0|max:20',
            'retrait_crypto_taux'     => 'nullable|numeric|min:0|max:20',
            'retrait_crypto_minimum'  => 'nullable|numeric|min:0|max:100',
        ]);
        $valeurs = [
            'depot_mobile_money' => ['taux' => $data['depot_mobile_money_taux'] ?? null, 'minimum' => null],
            'depot_crypto'       => ['taux' => $data['depot_crypto_taux'] ?? null, 'minimum' => $data['depot_crypto_minimum'] ?? null],
            'retrait_mobile_money' => ['taux' => $data['retrait_mobile_money_taux'] ?? null, 'minimum' => null],
            'retrait_crypto'     => ['taux' => $data['retrait_crypto_taux'] ?? null, 'minimum' => $data['retrait_crypto_minimum'] ?? null],
        ];
        foreach ($valeurs as $operation => $v) {
            if ($v['taux'] === null && $v['minimum'] === null) {
                FraisMarchand::where('user_id', $user->id)->where('operation', $operation)->delete();
            } else {
                FraisMarchand::updateOrCreate(['user_id' => $user->id, 'operation' => $operation], $v);
            }
        }
        AdminAuditLog::record('merchant.frais', $user, $valeurs);

        return back()->with('ok', 'Frais personnalisés enregistrés.');
    }

    /** Note interne : ce que l'équipe doit savoir sur ce compte. */
    public function note(Request $request, User $user)
    {
        $data = $request->validate(['admin_note' => 'nullable|string|max:2000']);

        $user->forceFill(['admin_note' => $data['admin_note'] ?: null])->save();
        AdminAuditLog::record('merchant.note', $user, ['longueur' => mb_strlen((string) $data['admin_note'])]);

        return back()->with('ok', 'Note enregistrée.');
    }

    /**
     * Voir la plateforme avec les yeux du marchand, pour le dépanner.
     * L'identifiant de l'administrateur reste en session : un bandeau permet
     * de revenir, et rien n'est fait au nom du marchand sans trace.
     */
    public function impersonate(Request $request, User $user)
    {
        if ($user->blocked) {
            return back()->withErrors(['imp' => 'Ce compte est bloqué : débloquez-le avant.']);
        }

        AdminAuditLog::record('merchant.impersonate', $user, ['email' => $user->email]);

        $adminId = session('admin_id');
        \Illuminate\Support\Facades\Auth::login($user);
        session(['impersonated_by' => $adminId, 'admin_id' => $adminId]);

        return redirect()->route('dashboard');
    }

    /** Ajustement manuel d'un solde pays (crédit/débit) — tracé. */
    public function adjust(Request $request, User $user)
    {
        $data = $request->validate([
            'country'   => 'required|string|size:2',
            'direction' => 'required|in:credit,debit',
            'amount'    => 'required|integer|min:1|max:100000000',
            'reason'    => 'required|string|max:200',
        ]);

        $codes = collect(config('operators.countries'))->pluck('code')->all();
        if (! in_array($data['country'], $codes, true)) {
            return back()->withErrors(['adjust' => 'Pays non pris en charge.']);
        }

        $amount = (int) $data['amount'];
        $delta  = $data['direction'] === 'credit' ? $amount : -$amount;

        // Tout dans UNE transaction : mutation des soldes (pays + global) + écriture ledger + audit.
        // Un échec quelconque annule tout (avant, les soldes étaient modifiés hors transaction).
        try {
            DB::transaction(function () use ($user, $data, $amount, $delta) {
                CountryBalance::firstOrCreate(['user_id' => $user->id, 'country' => $data['country']], ['balance' => 0]);
                $cb = CountryBalance::where('user_id', $user->id)->where('country', $data['country'])->lockForUpdate()->first();
                $before = (int) $cb->balance;

                if ($data['direction'] === 'debit' && $before < $amount) {
                    throw new \RuntimeException('insufficient:'.$before);
                }

                if ($data['direction'] === 'debit') {
                    $cb->decrement('balance', $amount);
                    $user->decrement('balance', $amount);
                } else {
                    $cb->increment('balance', $amount);
                    $user->increment('balance', $amount);
                }

                Transaction::create([
                    'user_id'        => $user->id,
                    'type'           => 'adjustment',
                    'country'        => $data['country'],
                    'method'         => 'adjustment',
                    'method_name'    => 'Ajustement admin',
                    'amount'         => $delta,
                    'fee'            => 0,
                    'net'            => $delta,
                    'status'         => 'completed',
                    'env'            => 'live',
                    'provider_token' => 'adj_'.Str::lower(Str::random(16)),
                    'credited'       => true,
                ]);

                AdminAuditLog::record('balance.adjust', $user, [
                    'country'   => $data['country'],
                    'direction' => $data['direction'],
                    'amount'    => $amount,
                    'before'    => $before,
                    'after'     => $before + $delta,
                    'reason'    => $data['reason'],
                ]);
            });
        } catch (\RuntimeException $e) {
            if (str_starts_with($e->getMessage(), 'insufficient:')) {
                $bal = (int) substr($e->getMessage(), 12);

                return back()->withErrors(['adjust' => 'Solde insuffisant sur '.$data['country'].' ('.number_format($bal, 0, ',', ' ').' FCFA).']);
            }
            throw $e;
        }

        return back()->with('ok', 'Solde '.$data['country'].' ajusté : '.($delta >= 0 ? '+' : '').number_format($delta, 0, ',', ' ').' FCFA.');
    }

    public function block(User $user)
    {
        // set direct : 'blocked' n'est pas dans le $fillable du modèle (update() l'ignorerait).
        $user->blocked = true;
        // La raison (3 nov. 2026) : Letou l'explique au marchand, qui peut demander le déblocage.
        $user->motif_blocage = \Illuminate\Support\Str::limit(trim((string) request('motif')), 500, '') ?: null;
        $user->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        AdminAuditLog::record('merchant.block', $user);

        return back()->with('ok', 'Compte de '.($user->business_name ?: $user->email).' bloqué.');
    }

    public function unblock(User $user)
    {
        $user->blocked = false;
        $user->motif_blocage = null;
        $user->save();
        AdminAuditLog::record('merchant.unblock', $user);

        return back()->with('ok', 'Compte de '.($user->business_name ?: $user->email).' débloqué.');
    }

    /**
     * Le sceau doré, à côté du nom : l'entreprise est partenaire de Tchin.
     * Un clic le pose, un autre le retire.
     */
    public function partner(User $user)
    {
        $user->partner = ! $user->partner;
        $user->save();
        AdminAuditLog::record($user->partner ? 'merchant.partner' : 'merchant.unpartner', $user);

        if ($user->partner) {
            \App\Notifications\Avis::envoyer($user, new \App\Notifications\Avis(
                'partenaire', 'Vous êtes partenaire de Tchin',
                'Le sceau doré s’affiche désormais à côté de votre nom.',
            ));
        }

        return back()->with('ok', $user->partner
            ? 'Sceau doré posé : '.($user->business_name ?: $user->email).' est partenaire.'
            : 'Sceau doré retiré.');
    }

    /** Le nom d'utilisateur (Tchin ID) : le marchand le choisit, l'équipe peut le changer. */
    public function username(Request $request, User $user)
    {
        $request->merge(['username' => \App\Support\NomUtilisateur::normaliser($request->input('username'))]);
        $data = $request->validate(
            ['username' => \App\Support\NomUtilisateur::regles($user->id)],
            \App\Support\NomUtilisateur::messages(),
        );

        $avant = $user->username;
        $user->forceFill(['username' => $data['username']])->save();
        AdminAuditLog::record('merchant.username', $user, ['avant' => $avant, 'apres' => $data['username']]);

        return back()->with('ok', 'Tchin ID : '.$user->tchinId());
    }

    public function rename(Request $request, User $user)
    {
        $data = $request->validate(['business_name' => 'required|string|max:60']);
        $old = $user->business_name;
        $user->update(['business_name' => trim($data['business_name'])]);
        AdminAuditLog::record('merchant.rename', $user, ['from' => $old, 'to' => $user->business_name]);

        return back()->with('ok', 'Nom du marchand mis à jour : '.$user->business_name);
    }
}
