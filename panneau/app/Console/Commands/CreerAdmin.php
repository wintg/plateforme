<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crée un administrateur (ou change son mot de passe avec --reinitialiser), depuis le serveur.
 * Le mot de passe se tape sans s'afficher ; ou arrive par l'entrée standard (« echo … | php artisan … »).
 * Il n'est jamais écrit dans un fichier ni dans les journaux : seule son empreinte (argon2id) est gardée.
 */
class CreerAdmin extends Command
{
    protected $signature = 'panneau:admin {identifiant} {--nom= : nom affiché} {--reinitialiser : changer le mot de passe d\'un compte existant}';

    protected $description = 'Créer un administrateur du panneau (ou changer son mot de passe)';

    public function handle(): int
    {
        $identifiant = trim((string) $this->argument('identifiant'));
        $existant = User::parIdentifiant($identifiant);

        if ($existant && ! $this->option('reinitialiser')) {
            $this->error("« {$existant->username} » existe déjà (ajoutez --reinitialiser pour changer son mot de passe).");

            return self::FAILURE;
        }
        if (! $existant && $this->option('reinitialiser')) {
            $this->error("Aucun administrateur « {$identifiant} ».");

            return self::FAILURE;
        }

        $mdp = stream_isatty(STDIN) ? (string) $this->secret('Mot de passe') : rtrim((string) fgets(STDIN), "\r\n");

        $v = Validator::make(
            ['username' => $identifiant, 'mot_de_passe' => $mdp],
            [
                'username' => ['required', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
                'mot_de_passe' => ['required', Password::min(8)->letters()->numbers()],
            ]
        );
        if ($v->fails()) {
            foreach ($v->errors()->all() as $erreur) {
                $this->error($erreur);
            }

            return self::FAILURE;
        }

        if ($existant) {
            $existant->password = $mdp;
            $existant->mot_de_passe_change_at = now();
            $existant->actif = true;
            $existant->save();
            $this->info("Mot de passe de « {$existant->username} » changé.");

            return self::SUCCESS;
        }

        $nouveau = User::create([
            'username' => $identifiant,
            'name' => $this->option('nom') ?: null,
            'password' => $mdp,
            'actif' => true,
        ]);
        $nouveau->forceFill(['mot_de_passe_change_at' => now()])->save();
        $this->info("Administrateur « {$nouveau->username} » créé.");

        return self::SUCCESS;
    }
}
