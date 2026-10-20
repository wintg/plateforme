<?php

namespace App\Console\Commands;

use App\Models\LetouDiscussion;
use App\Models\LetouPiece;
use App\Models\LetouRessource;
use App\Services\LetouAgent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Letou apprend (21 oct. 2026), toutes les 15 minutes :
 *  1. lit les PDF donnés par l'admin (pdftotext : le site, lui, ne lance pas de programme) ;
 *  2. retient des discussions calmes depuis 30 minutes des connaissances générales (LetouAgent::apprendre) ;
 *  3. efface les pièces jointes déposées mais jamais envoyées (plus d'un jour).
 */
class LetouApprendre extends Command
{
    protected $signature = 'letou:apprendre {--max=10}';

    protected $description = 'Letou lit ses ressources PDF et apprend des discussions';

    public function handle(): int
    {
        foreach (LetouRessource::where('contenu', '')->whereNotNull('fichier')->where('fichier', 'like', '%.pdf')->take(10)->get() as $r) {
            $chemin = Storage::disk('local')->path($r->fichier);
            $sortie = [];
            if (is_file($chemin)) {
                exec('pdftotext -layout -enc UTF-8 '.escapeshellarg($chemin).' - 2>/dev/null', $sortie);
            }
            $texte = trim(implode("\n", $sortie));
            $r->forceFill(['contenu' => $texte !== '' ? mb_substr($texte, 0, 200000) : '(PDF sans texte lisible)', 'actif' => $texte !== ''])->save();
            $this->line('PDF lu : '.$r->titre.' ('.mb_strlen($texte).' caractères)');
        }

        if (LetouAgent::pret()) {
            $l = LetouDiscussion::where('updated_at', '<', now()->subMinutes(30))->where('updated_at', '>', now()->subDays(7))
                ->where(fn ($q) => $q->whereNull('apprise_at')->orWhereColumn('apprise_at', '<', 'updated_at'))
                ->orderBy('updated_at')->take((int) $this->option('max'))->get();
            foreach ($l as $d) {
                $n = LetouAgent::apprendre($d);
                // updated_at ne bouge pas : seule une nouvelle activité relance l'apprentissage.
                LetouDiscussion::whereKey($d->id)->update(['apprise_at' => now(), 'updated_at' => $d->updated_at]);
                if ($n) {
                    $this->line('Discussion #'.$d->id.' : '.$n.' ressource(s) apprise(s)');
                }
            }
        }

        foreach (LetouPiece::whereNull('message_id')->where('created_at', '<', now()->subDay())->take(200)->get() as $p) {
            Storage::disk('local')->delete($p->chemin);
            $p->delete();
        }

        return self::SUCCESS;
    }
}
