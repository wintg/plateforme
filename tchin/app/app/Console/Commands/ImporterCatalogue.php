<?php

namespace App\Console\Commands;

use App\Models\PaymentMethod;
use App\Services\Catalogue;
use Illuminate\Console\Command;

/**
 * Verse dans la base les opérateurs écrits dans le fichier de configuration.
 *
 * On lit le FICHIER, jamais la configuration en mémoire : au démarrage,
 * celle-ci a déjà pu être remplacée par la base, et on réimporterait alors ce
 * qu'on vient d'en sortir.
 */
class ImporterCatalogue extends Command
{
    protected $signature = 'catalogue:importer {--force : réécrire les lignes déjà présentes}';

    protected $description = 'Importe les opérateurs Mobile Money du fichier de configuration vers la base.';

    public function handle(): int
    {
        $fichier = require config_path('operators.php');
        $methodes = (array) ($fichier['methods'] ?? []);

        if (! $methodes) {
            $this->error('Aucun opérateur dans le fichier de configuration.');

            return self::FAILURE;
        }

        $ajoutes = 0;
        $mis = 0;

        foreach ($methodes as $pays => $liste) {
            foreach (array_values($liste) as $rang => $m) {
                // Tout ce qui n'est pas une colonne part dans `meta` :
                // payout_mode, ussd, otp_hint…
                $meta = collect($m)->except(['code', 'name', 'img', 'flow', 'active'])->all();

                $existant = PaymentMethod::where('country', $pays)->where('code', $m['code'])->first();

                if ($existant && ! $this->option('force')) {
                    continue;
                }

                PaymentMethod::updateOrCreate(
                    ['country' => $pays, 'code' => $m['code']],
                    [
                        'type'     => 'mobile_money',
                        'name'     => $m['name'],
                        'img'      => $m['img'] ?? null,
                        'flow'     => $m['flow'] ?? 'push',
                        'payin'    => true,
                        // Le versement reste ouvert partout : c'est la sonde qui
                        // dit chaque minute si le canal répond. Fermer ici
                        // couperait des versements qui marchent aujourd'hui.
                        'payout'   => true,
                        'active'   => (bool) ($m['active'] ?? true),
                        'position' => $rang,
                        'meta'     => $meta ?: null,
                    ],
                );

                $existant ? $mis++ : $ajoutes++;
            }
        }

        Catalogue::videCache();

        $this->info($ajoutes.' ajouté(s), '.$mis.' mis à jour. Total en base : '.PaymentMethod::count().'.');

        return self::SUCCESS;
    }
}
