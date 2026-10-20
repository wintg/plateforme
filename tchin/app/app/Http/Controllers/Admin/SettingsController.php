<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        $status = ['master' => (bool) Setting::get('paydunya_master')];
        foreach (['test', 'live'] as $mode) {
            foreach (['public', 'private', 'token'] as $n) {
                $status["{$mode}_{$n}"] = (bool) Setting::get("paydunya_{$mode}_{$n}");
            }
        }

        return view('admin.settings', [
            'status'        => $status,
            'mode'          => Setting::get('paydunya_mode', 'test'),
            'ipn_url'       => url('/api/paydunya/ipn'),
            'tg_token_set'  => (bool) Setting::get('telegram_bot_token'),
            'tg_chat'       => Setting::get('telegram_chat_id'),
            'tron'          => [
                'adresse' => \App\Services\DepotsCrypto::portefeuille(),
                'cle'     => \App\Services\RetraitsCrypto::adresse() !== null,
            ],
            // Les retraits BNB et SOL partent des portefeuilles principaux (30 sept. 2026).
            'bsc'           => [
                'adresse' => \App\Services\DepotsChaines::principal('bsc'),
                'cle'     => \App\Services\RetraitsChaines::adresseBsc() !== null,
            ],
            'sol'           => [
                'adresse' => \App\Services\DepotsChaines::principal('sol'),
                'cle'     => \App\Services\RetraitsChaines::adresseSol() !== null,
            ],
            // TON (17 oct. 2026) : les dépôts arrivent directement sur le principal (commentaire du client).
            'ton'           => [
                'adresse' => \App\Services\DepotsTon::principal(),
                'cle'     => (bool) Setting::get('crypto_ton_cle'),
            ],
        ]);
    }

    /**
     * L'adresse du portefeuille principal d'un réseau (17 oct. 2026) : là où arrivent (ou sont
     * renvoyés) les dépôts des clients, et d'où partent les retraits. Changer d'adresse retire la
     * clé enregistrée (elle n'ouvre plus la nouvelle) : on la saisit de nouveau.
     */
    public function adressePrincipale(Request $request, string $reseau)
    {
        abort_unless(in_array($reseau, ['tron', 'bsc', 'sol', 'ton'], true), 404);
        $request->validate(['adresse' => 'required|string|max:100']);
        $a = trim((string) $request->input('adresse'));
        $valide = match ($reseau) {
            'tron' => \App\Support\Tron::adresseValide($a),
            'bsc'  => \App\Support\Bsc::adresseValide($a),
            'sol'  => \App\Support\Solana::adresseValide($a),
            'ton'  => \App\Services\DepotsTon::adresseValide($a),
        };
        $nom = ['tron' => 'TRON', 'bsc' => 'BNB', 'sol' => 'Solana', 'ton' => 'TON'][$reseau];
        if (! $valide) {
            return back()->withErrors(['adresse_'.$reseau => 'Ce n’est pas une adresse '.$nom.' valide.']);
        }
        $avant = (string) Setting::get('crypto_'.$reseau.'_address');
        if ($avant === $a) {
            return redirect()->route('admin.settings')->with('ok', 'Adresse '.$nom.' inchangée.');
        }
        Setting::put('crypto_'.$reseau.'_address', $a);
        match ($reseau) {
            'tron'         => \App\Services\RetraitsCrypto::retirerCle(),
            'bsc', 'sol'   => \App\Services\RetraitsChaines::retirerCle($reseau),
            'ton'          => Setting::putSecret('crypto_ton_cle', null),
        };
        \App\Models\AdminAuditLog::record('settings.adresse_'.$reseau, null, ['avant' => $avant, 'apres' => $a]);
        app(\App\Services\NotificationEquipe::class)->alerte('🏦 Adresse du portefeuille '.$nom.' principal changée depuis '.$request->ip().' : '.($avant ?: 'aucune').' → '.$a.'. La clé enregistrée a été retirée : à saisir de nouveau.');

        return redirect()->route('admin.settings')->with('ok', 'Adresse '.$nom.' enregistrée. Enregistrez maintenant la clé privée de cette adresse.');
    }

    /**
     * La clé privée du portefeuille TRON principal (le compte TronLink de Tchin) :
     * les retraits en TRON partent de là, signés par le serveur. Vérifiée (elle
     * doit redonner exactement l'adresse du principal), chiffrée, jamais réaffichée.
     */
    public function cleTron(Request $request)
    {
        $request->validate(['cle_tron' => 'required|string|max:80']);
        $erreur = \App\Services\RetraitsCrypto::enregistrerCle((string) $request->input('cle_tron'));
        if ($erreur) {
            return back()->withErrors(['cle_tron' => $erreur]);
        }
        $adresse = \App\Services\DepotsCrypto::portefeuille();
        \App\Models\AdminAuditLog::record('settings.cle_tron', null, ['adresse' => $adresse]);
        app(\App\Services\NotificationEquipe::class)->alerte('🔑 Clé du portefeuille TRON principal enregistrée ('.$adresse.') depuis '.$request->ip().' : les retraits en TRON sont ouverts.');

        return redirect()->route('admin.settings')->with('ok', 'Clé enregistrée : les retraits en TRON partent maintenant de '.$adresse.'.');
    }

    /**
     * Les clés privées des portefeuilles BNB et Solana principaux (MetaMask depuis le 2 oct. 2026)
     * (30 sept. 2026) : les retraits BNB et SOL en partent, signés par le serveur.
     * Vérifiées (elles doivent ouvrir exactement ces adresses), chiffrées, jamais réaffichées.
     */
    public function cleChaine(Request $request, string $reseau)
    {
        abort_unless(in_array($reseau, ['bsc', 'sol', 'ton'], true), 404);
        $request->validate(['cle' => 'required|string|max:800']);
        // TON (17 oct. 2026) : la phrase de 12 mots (Keeper) ou de 24 mots (ou la clé privée en hexadécimal), chiffrée.
        // Elle servira aux retraits en TON ; on la contrôlera contre l'adresse au premier retrait.
        if ($reseau === 'ton') {
            $t = trim(preg_replace('/\s+/', ' ', (string) $request->input('cle')));
            $mots = explode(' ', strtolower($t));
            $ok = (in_array(count($mots), [12, 24], true) && collect($mots)->every(fn ($m) => preg_match('/^[a-z]{3,8}$/', $m)))
                || preg_match('/^(0x)?([0-9a-fA-F]{64}|[0-9a-fA-F]{128})$/', $t);
            if (! \App\Services\DepotsTon::principal()) {
                return back()->withErrors(['cle_ton' => 'Enregistrez d’abord l’adresse du portefeuille TON principal.']);
            }
            if (! $ok) {
                return back()->withErrors(['cle_ton' => 'Ce n’est ni une phrase de 12 ou 24 mots, ni une clé privée (64 caractères).']);
            }
            $phrase = in_array(count($mots), [12, 24], true) ? implode(' ', $mots) : $t;
            // Elle doit ouvrir EXACTEMENT le principal (format TON ou BIP39, portefeuille v4R2 ou W5).
            $trouvee = \App\Support\Ton::trouverCle($phrase, (string) \App\Services\DepotsTon::principal());
            if (! $trouvee) {
                return back()->withErrors(['cle_ton' => 'Cette phrase n’ouvre pas l’adresse '.\App\Services\DepotsTon::principal().' (ni en v4R2, ni en W5). Vérifiez les mots, ou l’adresse.']);
            }
            Setting::putSecret('crypto_ton_cle', $phrase);
            Setting::put('crypto_ton_version', $trouvee['version'].' / '.$trouvee['methode']);
            \App\Models\AdminAuditLog::record('settings.cle_ton', null, ['adresse' => \App\Services\DepotsTon::principal()]);
            app(\App\Services\NotificationEquipe::class)->alerte('🔑 Clé du portefeuille TON principal enregistrée ('.\App\Services\DepotsTon::principal().') depuis '.$request->ip().'.');

            return redirect()->route('admin.settings')->with('ok', 'Clé TON enregistrée.');
        }
        $erreur = $reseau === 'bsc'
            ? \App\Services\RetraitsChaines::enregistrerCleBsc((string) $request->input('cle'))
            : \App\Services\RetraitsChaines::enregistrerCleSol((string) $request->input('cle'));
        if ($erreur) {
            return back()->withErrors(['cle_'.$reseau => $erreur]);
        }
        $nom = $reseau === 'bsc' ? 'BNB' : 'Solana';
        $adresse = \App\Services\DepotsChaines::principal($reseau);
        \App\Models\AdminAuditLog::record('settings.cle_'.$reseau, null, ['adresse' => $adresse]);
        app(\App\Services\NotificationEquipe::class)->alerte('🔑 Clé du portefeuille '.$nom.' principal enregistrée ('.$adresse.') depuis '.$request->ip().' : les retraits en '.($reseau === 'bsc' ? 'BNB' : 'SOL').' sont ouverts.');

        return redirect()->route('admin.settings')->with('ok', 'Clé enregistrée : les retraits en '.($reseau === 'bsc' ? 'BNB' : 'SOL').' partent maintenant de '.$adresse.'.');
    }

    public function retirerCleChaine(Request $request, string $reseau)
    {
        abort_unless(in_array($reseau, ['bsc', 'sol', 'ton'], true), 404);
        if ($reseau === 'ton') {
            Setting::putSecret('crypto_ton_cle', null);
            \App\Models\AdminAuditLog::record('settings.cle_ton_retiree');

            return redirect()->route('admin.settings')->with('ok', 'Clé TON retirée.');
        }
        \App\Services\RetraitsChaines::retirerCle($reseau);
        \App\Models\AdminAuditLog::record('settings.cle_'.$reseau.'_retiree');
        $nom = $reseau === 'bsc' ? 'BNB' : 'SOL';
        app(\App\Services\NotificationEquipe::class)->alerte('🔒 Clé du portefeuille '.$nom.' principal retirée depuis '.$request->ip().' : retraits en '.$nom.' fermés.');

        return redirect()->route('admin.settings')->with('ok', 'Clé retirée : les retraits en '.$nom.' sont fermés.');
    }

    public function retirerCleTron(Request $request)
    {
        \App\Services\RetraitsCrypto::retirerCle();
        \App\Models\AdminAuditLog::record('settings.cle_tron_retiree');
        app(\App\Services\NotificationEquipe::class)->alerte('🔒 Clé du portefeuille TRON principal retirée depuis '.$request->ip().' : retraits en TRON fermés.');

        return redirect()->route('admin.settings')->with('ok', 'Clé retirée : les retraits en TRON sont fermés.');
    }

    public function update(Request $request)
    {
        $request->validate([
            'paydunya_mode'     => 'required|in:test,live',
            'master'            => 'nullable|string|max:255',
            'test_public'       => 'nullable|string|max:255',
            'test_private'      => 'nullable|string|max:255',
            'test_token'        => 'nullable|string|max:255',
            'live_public'       => 'nullable|string|max:255',
            'live_private'      => 'nullable|string|max:255',
            'live_token'        => 'nullable|string|max:255',
            'telegram_bot_token'=> 'nullable|string|max:255',
            'telegram_chat_id'  => 'nullable|string|max:64',
        ]);

        // Garde : refuser le passage en Live si les clés live ne sont pas complètes
        // (déjà stockées OU fournies dans cette requête) → évite un mode prod aux clés vides.
        if ($request->input('paydunya_mode') === 'live') {
            $have = fn ($f, $key) => $request->filled($f) || Setting::get($key);
            $ok = $have('master', 'paydunya_master')
                && $have('live_public', 'paydunya_live_public')
                && $have('live_private', 'paydunya_live_private')
                && $have('live_token', 'paydunya_live_token');
            if (! $ok) {
                return back()->withErrors(['paydunya_mode' => 'Impossible de passer en mode Live : les clés live (master, public, private, token) doivent être configurées.'])->withInput();
            }
        }

        Setting::put('paydunya_mode', $request->input('paydunya_mode'));

        if ($request->filled('master')) {
            Setting::putSecret('paydunya_master', trim($request->input('master')));
        }
        foreach (['test', 'live'] as $mode) {
            foreach (['public', 'private', 'token'] as $n) {
                $field = "{$mode}_{$n}";
                if ($request->filled($field)) {
                    Setting::putSecret("paydunya_{$mode}_{$n}", trim($request->input($field)));
                }
            }
        }

        if ($request->filled('telegram_bot_token')) {
            Setting::putSecret('telegram_bot_token', trim($request->input('telegram_bot_token')));
        }
        if ($request->filled('telegram_chat_id')) {
            Setting::put('telegram_chat_id', trim($request->input('telegram_chat_id')));
        }

        return redirect()->route('admin.settings')->with('ok', 'Paramètres enregistrés.');
    }
}
