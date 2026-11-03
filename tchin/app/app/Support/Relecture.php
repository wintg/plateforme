<?php

namespace App\Support;

use App\Models\PaymentLink;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Le compte de relecture des annuaires d'IA (1er nov. 2026) : OpenAI et Anthropic exigent un compte de test avec un
 * identifiant et un mot de passe. Un SEUL compte fictif, « Boutique démo », peut se connecter par mot de passe, et
 * seulement pour les pages des IA (autoriser une IA, ouvrir un relevé) : jamais le site connecté. Tout y est en mode
 * test (données d'exemple), sa vérification d'identité n'est pas faite (personne ne peut lui envoyer d'argent), aucune
 * sortie n'est possible (Sceau::compteSain, McpDemandes). Le mot de passe est choisi par l'admin (/wintg/annuaires) et
 * seule son empreinte est gardée ; sans mot de passe, la connexion est fermée.
 */
class Relecture
{
    public const COMPTE = 'relecture_user_id';

    public const MDP = 'relecture_mdp';

    public const EMAIL = 'relecture@tchin.tech';

    public static function compte(): ?User
    {
        $id = (int) Setting::get(self::COMPTE);

        return $id ? User::find($id) : null;
    }

    public static function est(User|int|null $u): bool
    {
        $id = (int) Setting::get(self::COMPTE);

        return $id > 0 && ($u instanceof User ? $u->id : (int) $u) === $id;
    }

    public static function ouverte(): bool
    {
        return (string) Setting::get(self::MDP) !== '' && self::compte() !== null;
    }

    /** Le compte de relecture connecté dans cette session (pages des IA seulement), ou null. */
    public static function session(): ?User
    {
        $id = (int) session('ia_relecture');

        return $id && self::ouverte() && self::est($id) ? self::compte() : null;
    }

    /** E-mail + mot de passe du compte de relecture, ou null. */
    public static function verifier(string $email, string $mdp): ?User
    {
        $c = self::compte();
        $h = (string) Setting::get(self::MDP);
        if (! $c || $h === '' || mb_strtolower(trim($email)) !== mb_strtolower((string) $c->email)) {
            Hash::check($mdp, '$2y$12$'.str_repeat('a', 53)); // même durée qu'un vrai essai

            return null;
        }

        return Hash::check($mdp, $h) ? $c : null;
    }

    /** Crée le compte (s'il n'existe pas) et ses données d'exemple, toutes en mode test. */
    public static function creer(): User
    {
        if ($c = self::compte()) {
            return $c;
        }
        $nom = 'boutique.demo';
        while (User::where('username', $nom)->exists()) {
            $nom = 'boutique.demo'.random_int(2, 99);
        }
        $u = new User(['name' => 'Boutique démo', 'email' => self::EMAIL, 'password' => Str::random(48), 'business_name' => 'Boutique démo', 'country' => 'TG']);
        $u->forceFill(['username' => $nom, 'kyc_status' => 'none']);
        $u->save();
        Setting::put(self::COMPTE, (string) $u->id);
        self::donnees($u);

        return $u;
    }

    /** Des liens et quelques dizaines d'opérations de test sur 90 jours : un compte « bien rempli » pour les relecteurs. */
    public static function donnees(User $u): int
    {
        $liens = [];
        foreach ([['Robe wax taille M', 15000, 'momo'], ['Formation Excel (en ligne)', 25000, 'both'], ['Panier de fruits', null, 'both']] as $i => [$titre, $montant, $moyens]) {
            // Le premier a une adresse fixe, citée dans les cas de test des annuaires : tchin.tech/pay/boutiquedemo.
            $jeton = $i === 0 && ! PaymentLink::where('token', 'boutiquedemo')->exists() ? 'boutiquedemo' : Str::lower(Str::random(10));
            $liens[] = PaymentLink::create([
                'user_id' => $u->id, 'token' => $jeton, 'title' => $titre, 'description' => 'Article de démonstration (mode test, aucun argent réel).',
                'amount' => $montant, 'is_fixed' => $montant !== null, 'fees_on_customer' => true, 'env' => 'sandbox',
                'active' => true, 'referer' => 'demo', 'payment_methods' => $moyens,
            ]);
        }
        $reseaux = [['TG', 't-money-togo', 'Yas'], ['TG', 'moov-togo', 'Moov'], ['BJ', 'mtn-benin', 'MTN'], ['BJ', 'moov-benin', 'Moov'], ['BF', 'orange-money-burkina', 'Orange Money']];
        $clients = ['Awa K.', 'Kossi A.', 'Mariam S.', 'Yao D.', 'Fatou B.', 'Edem T.', 'Aïcha O.', 'Komla G.'];
        $n = 0;
        for ($i = 0; $i < 46; $i++) {
            [$pays, $code, $reseau] = $reseaux[$i % count($reseaux)];
            $quand = Carbon::now()->subDays(random_int(0, 89))->subMinutes(random_int(0, 1400));
            $genre = $i % 9;
            [$type, $montant, $taux] = match (true) {
                $genre <= 4 => ['payment', [15000, 25000, 8000, 12000, 5000][$i % 5], 0.04],
                $genre === 5 => ['deposit', 10000 * random_int(1, 5), 0.0],
                $genre === 6 => ['payout', 5000 * random_int(1, 6), 0.034],
                $genre === 7 => ['transfer_out', 2500 * random_int(1, 4), 0.0],
                default => ['transfer_in', 3000 * random_int(1, 5), 0.0],
            };
            $frais = (int) ceil($montant * $taux);
            $statut = $i % 11 === 3 ? 'failed' : ($i % 17 === 5 ? 'pending' : 'completed');
            $lien = $type === 'payment' ? $liens[$i % 3] : null;
            $t = new Transaction([
                'user_id' => $u->id, 'payment_link_id' => $lien?->id, 'type' => $type, 'country' => $pays,
                'method' => in_array($type, ['transfer_out', 'transfer_in'], true) ? 'tchin' : $code,
                'method_name' => match ($type) { 'transfer_out' => 'Envoi à client.demo', 'transfer_in' => 'Reçu de client.demo', default => $reseau },
                'amount' => $montant, 'fee' => $frais, 'net' => $type === 'payout' ? $montant : $montant - $frais,
                'customer_name' => $type === 'payment' ? $clients[$i % count($clients)] : null,
                'status' => $statut, 'env' => 'sandbox', 'provider_token' => 'demo_'.Str::uuid(), 'credited' => $statut === 'completed', 'source' => 'demo',
            ]);
            $t->created_at = $quand;
            $t->updated_at = $quand;
            $t->save();
            $n++;
        }

        return $n;
    }
}
