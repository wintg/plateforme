<?php

namespace App\Console\Commands;

use App\Services\OperatorStatus;
use App\Services\Paydunya;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Va demander à chaque réseau s'il répond, au lieu d'attendre qu'un client échoue.
 *
 * Un seul des deux canaux se sonde sans nuire :
 *
 *  - VERSEMENT : réserver un ordre de retrait (`disburse/get-invoice`) interroge
 *    le canal et ne déplace pas un franc — seule la soumission le ferait, et on
 *    ne la fait jamais. Aucun frais, aucun mouvement, aucun client dérangé.
 *  - ENCAISSEMENT : il n'existe aucun équivalent. Demander un paiement enverrait
 *    une vraie demande sur le téléphone de quelqu'un. On se contente donc de
 *    vérifier que l'API répond et que nos clés ouvrent bien une facture ; la
 *    santé réseau par réseau continue de se déduire des paiements réels.
 *
 * Cadence (27 sept. 2026) : la commande passe toutes les 30 secondes. Les
 * ENCAISSEMENTS sont réévalués à chaque passage d'après les vrais paiements
 * (OperatorStatus::evaluerEncaissements) ; côté VERSEMENT, un réseau en panne est
 * resondé toutes les 30 s pour rouvrir vite, un réseau qui va bien toutes les
 * 2 minutes, décalé d'un réseau à l'autre (vingt demandes à la fois toutes les
 * 30 s feraient bloquer nos clés chez le fournisseur).
 */
class SonderReseaux extends Command
{
    protected $signature = 'reseaux:sonder
                            {--tous : sonde tous les réseaux, sans attendre leur tour}
                            {--code= : ne sonder qu\'un réseau}';

    protected $description = 'Interroge les canaux de versement des opérateurs (sans mouvement d\'argent).';

    /** Secondes entre deux sondages : serré quand c'est coupé, calme sinon. */
    protected const PERIODE_PANNE = 30;
    protected const PERIODE_OK = 120;

    public function handle(Paydunya $pd): int
    {
        if (! $pd->configured('live')) {
            $this->warn('Service de paiement non configuré : sondage impossible.');

            return self::SUCCESS;
        }

        // Les encaissements, d'après les vrais paiements des dernières minutes.
        foreach (OperatorStatus::evaluerEncaissements() as $code => $e) {
            if ($e['coupe'] || $this->output->isVerbose()) {
                $this->line(sprintf('  %-24s encaissement : %d réussi(s), %d refus immédiat(s), %d numéro(s)%s', $code, $e['reussis'], $e['refus'], $e['numeros'], $e['coupe'] ? ' → GRISÉ' : ''));
            }
        }

        $bilan = [OperatorStatus::OUVERT => 0, OperatorStatus::FERME => 0, OperatorStatus::INDETERMINE => 0];
        $sondes = 0;
        $bascules = [];

        foreach (config('operators.methods', []) as $cc => $liste) {
            foreach ($liste as $m) {
                $code = $m['code'] ?? null;
                if (! $code || ! ($m['active'] ?? false)) {
                    continue;
                }

                if (! $this->sonTour($code)) {
                    continue;
                }

                $avant = OperatorStatus::isPayoutDown($code);
                $issue = OperatorStatus::sonderVersement($pd, $code);

                OperatorStatus::noterSondage($code, $issue);
                Cache::put('op_out_probe_last:'.$code, time(), now()->addDay());
                $bilan[$issue]++;
                $sondes++;


                // « Indéterminé » ne conclut rien : on ne coupe ni ne rétablit
                // un réseau sur un message ambigu.
                if ($issue === OperatorStatus::FERME) {
                    OperatorStatus::recordPayout($code, false, 'Withdraw mode sent is unvailable (sonde).');
                } elseif ($issue === OperatorStatus::OUVERT) {
                    OperatorStatus::recordPayout($code, true);
                }

                $apres = OperatorStatus::isPayoutDown($code);
                if ($avant !== $apres) {
                    $bascules[] = $code.' : '.($apres ? 'COUPÉ' : 'RÉTABLI');
                }

                $this->line(sprintf('  %-24s %-12s %s', $code, $issue, $apres ? '(coupé)' : ''));
            }
        }

        foreach ($bascules as $b) {
            $this->warn('  ↳ '.$b);
        }
        // Les fenêtres relisent l'état : qu'elles aient le nouveau tout de suite.
        Cache::forget('reseaux_etat_json');

        $this->info(sprintf('%d réseau(x) sondé(s) : %d ouvert(s), %d fermé(s), %d indéterminé(s).',
            $sondes, $bilan[OperatorStatus::OUVERT], $bilan[OperatorStatus::FERME], $bilan[OperatorStatus::INDETERMINE]));

        return self::SUCCESS;
    }

    /** Ce réseau doit-il être sondé maintenant ? */
    protected function sonTour(string $code): bool
    {
        if ($this->option('tous')) {
            return true;
        }
        if ($this->option('code')) {
            return $this->option('code') === $code;
        }

        $dernier = (int) Cache::get('op_out_probe_last:'.$code, 0);
        $periode = OperatorStatus::isPayoutDown($code) ? self::PERIODE_PANNE : self::PERIODE_OK;

        // Décalage propre à chaque réseau : sans lui, tous arriveraient à
        // échéance en même temps et partiraient en rafale.
        $decalage = crc32($code) % $periode;

        return (time() + $decalage) - $dernier >= $periode;
    }
}
