<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Services\Catalogue;
use App\Support\Tarifs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Les moyens de paiement : types, pays, sens.
 *
 * Toute écriture vide le cache du catalogue — sans quoi le site continuerait
 * de servir l'ancienne liste, et on chercherait longtemps pourquoi un
 * changement « ne prend pas ».
 */
class PaymentMethodController extends Controller
{
    public function index()
    {
        $pays = collect(config('operators.countries'))->keyBy('code');

        return view('admin.moyens', [
            'pays'     => $pays,
            'methodes' => PaymentMethod::orderBy('country')->orderBy('type')->orderBy('position')->orderBy('id')->get()->groupBy('country'),
            'types'    => PaymentMethod::TYPES,
            'transferts' => [
                'compte'  => Tarifs::compte(),
                'comptes' => Tarifs::transfertComptes(),
                'soldes'  => Tarifs::transfertSoldes(),
            ],
            'actifs'   => collect(PaymentMethod::TYPES)->keys()
                ->mapWithKeys(fn ($t) => [$t => Catalogue::typeActif($t)])->all(),
        ]);
    }

    /** Ouvrir ou fermer un type entier. Le Mobile Money n'a pas d'interrupteur. */
    public function type(Request $request)
    {
        $data = $request->validate([
            'type'  => 'required|in:card,crypto,bank',
            'actif' => 'required|boolean',
        ]);

        Setting::put('type_actif:'.$data['type'], $data['actif'] ? '1' : '');
        Catalogue::videCache();

        return back()->with('ok', PaymentMethod::TYPES[$data['type']].($data['actif'] ? ' : ouvert au public.' : ' : refermé.'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'country' => 'required|string|size:2',
            'type'    => 'required|in:'.implode(',', array_keys(PaymentMethod::TYPES)),
            'code'    => 'required|string|max:60|regex:/^[a-z0-9][a-z0-9._-]*$/',
            'name'    => 'required|string|max:80',
            'flow'    => 'nullable|in:push,otp,redirect',
            'logo'    => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:1024',
            'reseau'  => 'nullable|string|max:60',   // crypto : le réseau (TRC20, ERC20…)
            'banque'  => 'nullable|string|max:80',   // virement : le nom de la banque
            'payin_fee'  => 'nullable|numeric|min:0|max:100',
            'payout_fee' => 'nullable|numeric|min:0|max:100',
        ], [
            'code.regex' => 'Le code ne prend que des minuscules, des chiffres, des tirets et des points.',
        ]);

        if (PaymentMethod::where('country', $data['country'])->where('code', $data['code'])->exists()) {
            return back()->withErrors(['code' => 'Ce code existe déjà pour ce pays.'])->withInput();
        }

        $sens = PaymentMethod::sens($data['type']);

        $meta = array_filter([
            'reseau' => $data['reseau'] ?? null,
            'banque' => $data['banque'] ?? null,
        ]);

        $img = null;
        if ($request->hasFile('logo')) {
            $img = Storage::disk('public')->url($request->file('logo')->store('moyens', 'public'));
        }

        PaymentMethod::create([
            'country'  => strtoupper($data['country']),
            'type'     => $data['type'],
            'code'     => $data['code'],
            'name'     => $data['name'],
            'img'      => $img,
            'flow'     => $data['type'] === 'mobile_money' ? ($data['flow'] ?? 'push') : null,
            'payin'    => $sens['payin'],
            'payout'   => $sens['payout'],
            // Un tarif par sens que le type permet ; l'autre reste vide.
            'payin_fee'  => $sens['payin'] ? self::taux($data['payin_fee'] ?? null) : null,
            'payout_fee' => $sens['payout'] ? self::taux($data['payout_fee'] ?? null) : null,
            // Rien ne s'allume tout seul : on ajoute d'abord, on ouvre ensuite.
            'active'   => false,
            'position' => (int) PaymentMethod::where('country', $data['country'])->max('position') + 1,
            'meta'     => $meta ?: null,
        ]);

        Catalogue::videCache();

        return back()->with('ok', $data['name'].' ajouté — éteint pour l’instant, à vous de l’allumer.');
    }

    /** Bascule un drapeau : actif, encaissement ou versement. */
    public function toggle(Request $request, PaymentMethod $methode)
    {
        $data = $request->validate(['champ' => 'required|in:active,payin,payout']);
        $champ = $data['champ'];

        // Un type qui n'autorise pas ce sens ne peut pas l'ouvrir : une carte
        // ne verse pas, un virement n'encaisse pas.
        $sens = PaymentMethod::sens($methode->type);
        if (in_array($champ, ['payin', 'payout'], true) && ! $sens[$champ]) {
            return back()->with('ok', 'Ce type ne permet pas ce sens.');
        }

        $methode->update([$champ => ! $methode->{$champ}]);
        Catalogue::videCache();

        $mots = ['active' => 'Affichage', 'payin' => 'Encaissement', 'payout' => 'Versement'];

        return back()->with('ok', $methode->name.' — '.$mots[$champ].' : '.($methode->{$champ} ? 'ouvert.' : 'fermé.'));
    }

    /**
     * Les tarifs d'un moyen, en pour cent.
     *
     * C'est ici qu'une promotion se fera : un moyen, un pays, un chiffre. Un
     * sens que le type ne permet pas n'a jamais de tarif, même si on en envoie.
     */
    public function tarifs(Request $request, PaymentMethod $methode)
    {
        $data = $request->validate([
            'payin_fee'  => 'nullable|numeric|min:0|max:100',
            'payout_fee' => 'nullable|numeric|min:0|max:100',
        ], [
            'payin_fee.max'  => 'Un tarif ne dépasse pas 100 %.',
            'payout_fee.max' => 'Un tarif ne dépasse pas 100 %.',
        ]);

        $sens = PaymentMethod::sens($methode->type);

        $methode->update([
            'payin_fee'  => $sens['payin'] ? self::taux($data['payin_fee'] ?? null) : null,
            'payout_fee' => $sens['payout'] ? self::taux($data['payout_fee'] ?? null) : null,
        ]);

        return back()->with('ok', $methode->name.' ('.$methode->country.') — tarifs enregistrés.');
    }

    /** Les tarifs maison : paiement par compte Tchin et transferts internes. */
    public function transferts(Request $request)
    {
        $data = $request->validate([
            'compte_tchin'      => 'required|numeric|min:0|max:100',
            'transfert_comptes' => 'required|numeric|min:0|max:100',
            'transfert_soldes'  => 'required|numeric|min:0|max:100',
        ]);

        Setting::put(Tarifs::COMPTE, (string) self::taux($data['compte_tchin']));
        Setting::put(Tarifs::TRANSFERT_COMPTES, (string) self::taux($data['transfert_comptes']));
        Setting::put(Tarifs::TRANSFERT_SOLDES, (string) self::taux($data['transfert_soldes']));

        return back()->with('ok', 'Tarifs du compte Tchin enregistrés.');
    }

    /** Une saisie vide reste vide ; sinon, deux décimales. */
    private static function taux($valeur): ?float
    {
        return ($valeur === null || $valeur === '') ? null : round((float) $valeur, 2);
    }

    public function destroy(PaymentMethod $methode)
    {
        $nom = $methode->name;
        $etaitMobile = $methode->type === 'mobile_money';

        if ($methode->img && str_starts_with($methode->img, Storage::disk('public')->url(''))) {
            Storage::disk('public')->delete(substr($methode->img, strlen(Storage::disk('public')->url(''))));
        }

        $methode->delete();
        Catalogue::videCache();

        $mot = $nom.' retiré.';
        if ($etaitMobile && PaymentMethod::where('type', 'mobile_money')->count() === 0) {
            $mot .= ' Plus aucun opérateur en base : la liste du fichier reprend la main, le site ne reste jamais sans moyen de paiement.';
        }

        return back()->with('ok', $mot);
    }
}
