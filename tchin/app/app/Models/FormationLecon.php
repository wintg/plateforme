<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Une leçon d'une formation de Wintg Académie. Ses blocs (JSON), dans l'ordre :
 *   ['type' => 'texte',  'texte' => '…']                     (## titre, - liste, **gras**, [lien](https://…))
 *   ['type' => 'image',  'chemin' => '…', 'legende' => '…']
 *   ['type' => 'video',  'chemin' => '…', 'affiche' => '…', 'legende' => '…']   (fichier envoyé par nous, pas YouTube)
 *   ['type' => 'astuce', 'texte' => '…']
 *   ['type' => 'quiz',   'question' => '…', 'choix' => ['…', '…'], 'bonne' => 0, 'explication' => '…']
 */
class FormationLecon extends Model
{
    protected $table = 'formation_lecons';

    protected $fillable = ['formation_id', 'ordre', 'titre', 'duree', 'blocs'];

    protected $casts = ['blocs' => 'array'];

    public const TYPES = ['texte' => 'Texte', 'image' => 'Image', 'video' => 'Vidéo', 'astuce' => 'Astuce', 'quiz' => 'Quiz'];

    public function formation()
    {
        return $this->belongsTo(Formation::class);
    }

    /** L'adresse publique d'un fichier de bloc (images et vidéos rangées dans public_html/academie/medias). */
    public static function url(?string $chemin): ?string
    {
        if (! $chemin) {
            return null;
        }

        return str_starts_with($chemin, 'http') ? $chemin : rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/'.ltrim($chemin, '/');
    }

    /** Le texte d'un bloc, mis en forme sans risque : titres, listes, gras, liens. */
    public static function texte(?string $t): string
    {
        $lignes = preg_split('/\R/', (string) $t);
        $html = ''; $liste = false; $para = [];
        $enLigne = function (string $s) {
            $s = e($s);
            $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
            $s = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $s);

            return $s;
        };
        $fermerPara = function () use (&$para, &$html, $enLigne) {
            if ($para) { $html .= '<p>'.$enLigne(implode(' ', $para)).'</p>'; $para = []; }
        };
        foreach ($lignes as $l) {
            $l = rtrim($l);
            if (preg_match('/^##\s+(.+)$/', $l, $m)) {
                $fermerPara(); if ($liste) { $html .= '</ul>'; $liste = false; }
                $html .= '<h3>'.$enLigne($m[1]).'</h3>';
            } elseif (preg_match('/^[-•]\s+(.+)$/', $l, $m)) {
                $fermerPara(); if (! $liste) { $html .= '<ul>'; $liste = true; }
                $html .= '<li>'.$enLigne($m[1]).'</li>';
            } elseif (trim($l) === '') {
                $fermerPara(); if ($liste) { $html .= '</ul>'; $liste = false; }
            } else {
                if ($liste) { $html .= '</ul>'; $liste = false; }
                $para[] = trim($l);
            }
        }
        $fermerPara(); if ($liste) { $html .= '</ul>'; }

        return $html;
    }
}
