<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Une tâche programmée de Letou (21 oct. 2026) : « chaque lundi, le rapport de la semaine » (consigne), ou
 * « préviens-moi si un paiement échoue » (alerte). Faite par letou:taches ; le marchand est prévenu par un avis.
 */
class LetouTache extends Model
{
    protected $table = 'letou_taches';

    protected $fillable = ['user_id', 'discussion_id', 'agent_id', 'genre', 'titre', 'consigne', 'condition', 'frequence', 'jour', 'heure', 'prochaine_at', 'derniere_at', 'actif'];

    protected $casts = ['condition' => 'array', 'prochaine_at' => 'datetime', 'derniere_at' => 'datetime', 'actif' => 'boolean'];

    public const JOURS = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];

    /** La prochaine fois, dans le fuseau du marchand, à partir de $depuis. */
    public function calculer(?CarbonInterface $depuis = null): void
    {
        $tz = \App\Support\Fuseau::de($this->user);
        $depuis = ($depuis ?: now())->copy()->setTimezone($tz);
        [$h, $m] = array_map('intval', explode(':', preg_match('/^\d{1,2}:\d{2}$/', (string) $this->heure) ? $this->heure : '08:00'));
        $t = $depuis->copy()->setTime($h, $m);
        switch ($this->frequence) {
            case 'heure':
                $t = $depuis->copy()->addHour()->startOfHour();
                break;
            case 'jour':
                if ($t->lte($depuis)) {
                    $t->addDay();
                }
                break;
            case 'mois':
                $t->day(min(28, max(1, (int) ($this->jour ?: 1))));
                if ($t->lte($depuis)) {
                    $t->addMonthNoOverflow();
                }
                break;
            default: // semaine
                $j = min(7, max(1, (int) ($this->jour ?: 1)));
                $t = $t->copy()->startOfWeek()->addDays($j - 1)->setTime($h, $m);
                if ($t->lte($depuis)) {
                    $t->addWeek();
                }
        }
        $this->prochaine_at = $t->setTimezone(config('app.timezone'));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** « Chaque lundi à 08:00 ». */
    public function rythme(): string
    {
        return match ($this->frequence) {
            'heure' => 'Toutes les heures',
            'jour' => 'Chaque jour à '.$this->heure,
            'mois' => 'Le '.($this->jour ?: 1).' de chaque mois à '.$this->heure,
            default => 'Chaque '.(self::JOURS[$this->jour ?: 1] ?? 'lundi').' à '.$this->heure,
        };
    }
}
