<?php

namespace App\Services;

use App\Models\LetouMemoire;
use App\Models\LetouPiece;
use App\Models\LetouTache;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Les outils de Letou v3 (21 oct. 2026), à côté de LetouAgent : les graphiques dans la discussion, les rapports en
 * PDF (gabarit du kit Tchin) ou Excel, la mémoire du marchand, les tâches programmées et les clés publiques pour
 * le code des développeurs. Les agents (du marchand et spécialisés) sont retirés le 3 nov. 2026 : Letou fait tout, seul.
 */
class LetouOutils
{
    // ------------------------------------------------------------------ les définitions (format MCP, traduites par LetouAgent)

    public static function definitions(bool $live = false): array
    {
        $d = [
            ['name' => 'graphique', 'description' => 'Affiche un graphique dans la discussion (barres, courbe ou camembert) avec des chiffres que tu as LUS avec un outil. À utiliser pour un rapport de ventes, une comparaison par pays, par moyen, par jour…',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'type' => ['type' => 'string', 'enum' => ['barres', 'courbe', 'camembert']], 'titre' => ['type' => 'string', 'maxLength' => 80],
                    'etiquettes' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 31],
                    'series' => ['type' => 'array', 'maxItems' => 3, 'items' => ['type' => 'object', 'properties' => [
                        'nom' => ['type' => 'string'], 'valeurs' => ['type' => 'array', 'items' => ['type' => 'number']],
                    ], 'required' => ['nom', 'valeurs']]],
                    'unite' => ['type' => 'string', 'description' => 'Ex. « F » ou « paiements ».'],
                ], 'required' => ['type', 'titre', 'etiquettes', 'series'], 'additionalProperties' => false]],
            ['name' => 'fichier_rapport', 'description' => 'Crée un fichier à télécharger : un rapport PDF au papier à en-tête de Tchin, ou un tableau Excel (xlsx) ou CSV. Avec des chiffres LUS avec un outil.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'format' => ['type' => 'string', 'enum' => ['pdf', 'xlsx', 'csv']], 'titre' => ['type' => 'string', 'maxLength' => 100],
                    'sections' => ['type' => 'array', 'maxItems' => 20, 'items' => ['type' => 'object', 'properties' => [
                        'titre' => ['type' => 'string'], 'texte' => ['type' => 'string'],
                        'colonnes' => ['type' => 'array', 'items' => ['type' => 'string']],
                        'lignes' => ['type' => 'array', 'items' => ['type' => 'array', 'items' => new \stdClass]],
                    ]]],
                ], 'required' => ['format', 'titre', 'sections'], 'additionalProperties' => false]],
            ['name' => 'memoriser', 'description' => 'Retient une préférence durable du marchand pour les prochaines discussions (prix habituels, clients fréquents, numéro de retrait préféré, test ou réel par défaut, langue de code…). Une phrase courte. Jamais de code secret ni de mot de passe.',
                'inputSchema' => ['type' => 'object', 'properties' => ['texte' => ['type' => 'string', 'maxLength' => 300]], 'required' => ['texte'], 'additionalProperties' => false]],
            ['name' => 'oublier', 'description' => 'Oublie une chose retenue (par son numéro, donné dans « CE QUE TU SAIS DE LUI »).',
                'inputSchema' => ['type' => 'object', 'properties' => ['numero' => ['type' => 'integer']], 'required' => ['numero'], 'additionalProperties' => false]],
            ['name' => 'mes_taches', 'description' => 'Les tâches programmées et alertes du marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false]],
            ['name' => 'programmer_tache', 'description' => 'Programme une tâche répétée (genre consigne : « chaque lundi, le rapport de la semaine ») ou une alerte (genre alerte : paiement_echoue, paiement_recu au-dessus d’un montant, solde_bas d’un pays). Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => [
                    'genre' => ['type' => 'string', 'enum' => ['consigne', 'alerte']], 'titre' => ['type' => 'string', 'maxLength' => 120],
                    'consigne' => ['type' => 'string', 'description' => 'Ce que Letou doit faire à chaque fois (genre consigne).'],
                    'alerte' => ['type' => 'string', 'enum' => ['paiement_echoue', 'paiement_recu', 'solde_bas']],
                    'montant' => ['type' => 'integer', 'description' => 'Seuil en F CFA (paiement_recu : à partir de ; solde_bas : en dessous de).'],
                    'pays' => ['type' => 'string', 'description' => 'TG, BJ ou BF (solde_bas).'],
                    'frequence' => ['type' => 'string', 'enum' => ['heure', 'jour', 'semaine', 'mois']],
                    'jour' => ['type' => 'integer', 'description' => '1 = lundi … 7 = dimanche (semaine) ; 1 à 28 (mois).'],
                    'heure' => ['type' => 'string', 'description' => 'HH:MM, heure du marchand.'],
                    'maintenant' => ['type' => 'boolean', 'description' => 'true : faire une première fois tout de suite.'],
                ], 'required' => ['genre', 'titre', 'frequence'], 'additionalProperties' => false]],
            ['name' => 'supprimer_tache', 'description' => 'Arrête et supprime une tâche programmée (par son numéro). Confirmé par le marchand.',
                'inputSchema' => ['type' => 'object', 'properties' => ['numero' => ['type' => 'integer']], 'required' => ['numero'], 'additionalProperties' => false]],
            ['name' => 'mes_cles_publiques', 'description' => 'Les applications API du marchand et leur clé PUBLIQUE (tchin_pk_…), pour écrire son code d’intégration. La clé secrète n’est jamais donnée : elle se voit dans la page API avec le Tchin PIN.',
                'inputSchema' => ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false]],
        ];
        return $d;
    }

    /** Les outils qui demandent la confirmation du marchand. */
    public const A_CONFIRMER = ['programmer_tache', 'supprimer_tache'];

    public static function noms(): array
    {
        return array_column(self::definitions(), 'name');
    }

    // ------------------------------------------------------------------ l'appel

    /** Un outil sans confirmation : [réponse pour le modèle, visuel pour l'écran ou null, étape]. */
    public static function appeler(User $u, string $nom, array $x): array
    {
        return match ($nom) {
            'graphique' => self::graphique($x),
            'fichier_rapport' => self::fichier($u, $x),
            'memoriser' => self::memoriser($u, (string) ($x['texte'] ?? '')),
            'oublier' => self::oublier($u, (int) ($x['numero'] ?? 0)),
            'mes_taches' => [['taches' => self::taches($u)], null, 'A relu vos tâches programmées'],
            'mes_cles_publiques' => [['applications' => $u->apiApps()->latest()->get()->map(fn ($a) => ['nom' => $a->name, 'cle_publique' => $a->public_key,
                'env_test' => 'test', 'base_api' => rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/api/v1'])->all(),
                'cle_secrete' => 'Jamais donnée ici : à lire dans la page API (Tchin PIN), à mettre dans la variable d’environnement TCHIN_SECRET_KEY.'], null, 'A pris les clés publiques de vos applications'],
            default => throw new \DomainException('Outil inconnu.'),
        };
    }

    private static function graphique(array $x): array
    {
        $etiq = array_values(array_map(fn ($e) => Str::limit((string) $e, 24, ''), array_slice((array) ($x['etiquettes'] ?? []), 0, 31)));
        $series = [];
        foreach (array_slice((array) ($x['series'] ?? []), 0, 3) as $s) {
            $series[] = ['nom' => Str::limit((string) ($s['nom'] ?? ''), 40, ''), 'valeurs' => array_map(fn ($v) => round((float) $v, 2), array_slice((array) ($s['valeurs'] ?? []), 0, count($etiq)))];
        }
        if (! $etiq || ! $series) {
            return [['erreur' => 'Graphique vide : donne des étiquettes et des valeurs.'], null, ''];
        }
        $v = ['type' => 'graphique', 'forme' => in_array($x['type'] ?? '', ['barres', 'courbe', 'camembert'], true) ? $x['type'] : 'barres',
            'titre' => Str::limit((string) ($x['titre'] ?? ''), 80, ''), 'etiquettes' => $etiq, 'series' => $series, 'unite' => Str::limit((string) ($x['unite'] ?? ''), 16, '')];

        return [['affiche' => true, 'note' => 'Le graphique est montré sous ta réponse : ne le redessine pas en texte.'], $v, 'A dessiné un graphique : '.$v['titre']];
    }

    private static function memoriser(User $u, string $t): array
    {
        $t = trim(Str::limit(strip_tags(str_replace(['—', '–'], '-', $t)), 300, ''));
        if ($t === '' || preg_match('/\b(pin|mot de passe|password|cl[ée] secr[èe]te|sk_|code secret)\b/iu', $t)) {
            return [['erreur' => 'Rien retenu : jamais de code secret.'], null, ''];
        }
        if (LetouMemoire::where('user_id', $u->id)->count() >= 60) {
            LetouMemoire::where('user_id', $u->id)->orderBy('id')->limit(1)->delete();
        }
        $m = LetouMemoire::create(['user_id' => $u->id, 'texte' => $t]);

        return [['retenu' => $t, 'numero' => $m->id], ['type' => 'memoire', 'texte' => $t], 'A retenu : '.$t];
    }

    private static function oublier(User $u, int $id): array
    {
        $m = LetouMemoire::where('user_id', $u->id)->find($id);
        if (! $m) {
            return [['erreur' => 'Rien à oublier sous ce numéro.'], null, ''];
        }
        $t = $m->texte;
        $m->delete();

        return [['oublie' => $t], null, 'A oublié : '.$t];
    }

    /** Ce que Letou sait du marchand, pour ses consignes. */
    public static function memoires(User $u): string
    {
        return LetouMemoire::where('user_id', $u->id)->orderBy('id')->get()->map(fn ($m) => '#'.$m->id.' '.$m->texte)->implode("\n");
    }

    public static function taches(User $u): array
    {
        return LetouTache::where('user_id', $u->id)->orderBy('id')->get()->map(fn ($t) => ['numero' => $t->id, 'titre' => $t->titre, 'genre' => $t->genre,
            'rythme' => $t->rythme(), 'prochaine' => $t->prochaine_at?->fuseau()->format('d/m/Y H:i'), 'active' => $t->actif])->all();
    }

    // ------------------------------------------------------------------ les tâches (confirmées)

    public static function programmer(User $u, array $x, ?int $discussionId): array
    {
        $genre = ($x['genre'] ?? 'consigne') === 'alerte' ? 'alerte' : 'consigne';
        if (LetouTache::where('user_id', $u->id)->count() >= 20) {
            throw new \DomainException('20 tâches au plus : supprimez-en une d’abord.');
        }
        $cond = null;
        if ($genre === 'alerte') {
            $a = (string) ($x['alerte'] ?? '');
            if (! in_array($a, ['paiement_echoue', 'paiement_recu', 'solde_bas'], true)) {
                throw new \DomainException('Choisissez quoi surveiller : paiement échoué, paiement reçu ou solde bas.');
            }
            $cond = ['alerte' => $a, 'montant' => max(0, (int) ($x['montant'] ?? 0)), 'pays' => strtoupper((string) ($x['pays'] ?? ''))];
        } elseif (trim((string) ($x['consigne'] ?? '')) === '') {
            throw new \DomainException('Dites ce que Letou doit faire à chaque fois.');
        }
        $t = new LetouTache(['user_id' => $u->id, 'discussion_id' => $discussionId, 'genre' => $genre, 'titre' => Str::limit(trim((string) ($x['titre'] ?? 'Tâche')), 120, ''),
            'consigne' => trim((string) ($x['consigne'] ?? '')) ?: null, 'condition' => $cond,
            'frequence' => in_array($x['frequence'] ?? '', ['heure', 'jour', 'semaine', 'mois'], true) ? $x['frequence'] : ($genre === 'alerte' ? 'heure' : 'semaine'),
            'jour' => isset($x['jour']) ? (int) $x['jour'] : null, 'heure' => preg_match('/^\d{1,2}:\d{2}$/', (string) ($x['heure'] ?? '')) ? $x['heure'] : '08:00', 'actif' => true]);
        $t->setRelation('user', $u);
        $t->calculer();
        if (! empty($x['maintenant'])) {
            $t->prochaine_at = now();
        }
        // Une alerte part de maintenant : elle ne prévient que de ce qui arrive après sa création.
        $t->derniere_at = now();
        $t->save();

        return ['tache' => $t->titre, 'rythme' => $t->rythme(), 'prochaine' => $t->prochaine_at?->fuseau()->format('d/m/Y H:i'), 'message' => 'Tâche programmée.'];
    }

    public static function supprimerTache(User $u, int $id): array
    {
        $t = LetouTache::where('user_id', $u->id)->find($id) ?: throw new \DomainException('Je ne trouve pas cette tâche.');
        $titre = $t->titre;
        $t->delete();

        return ['supprimee' => $titre, 'message' => 'Tâche « '.$titre.' » arrêtée.'];
    }

    // ------------------------------------------------------------------ les fichiers

    private static function fichier(User $u, array $x): array
    {
        $format = in_array($x['format'] ?? '', ['pdf', 'xlsx', 'csv'], true) ? $x['format'] : 'pdf';
        $titre = Str::limit(trim((string) ($x['titre'] ?? 'Rapport')), 100, '') ?: 'Rapport';
        $sections = array_slice((array) ($x['sections'] ?? []), 0, 20);
        $nom = Str::slug($titre).'-'.now()->fuseau()->format('Y-m-d').'.'.$format;
        $chemin = 'letou/'.$u->id.'/rapports/'.Str::random(24).'.'.$format;
        $contenu = match ($format) {
            'pdf' => self::pdf($u, $titre, $sections),
            'xlsx' => self::xlsx($titre, $sections),
            default => self::csv($sections),
        };
        Storage::disk('local')->put($chemin, $contenu);
        $p = LetouPiece::create(['user_id' => $u->id, 'genre' => 'fichier', 'nom' => $nom, 'mime' => ['pdf' => 'application/pdf', 'csv' => 'text/csv',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'][$format], 'chemin' => $chemin, 'taille' => strlen($contenu)]);

        return [['fichier' => $nom, 'pret' => true, 'note' => 'Le fichier est proposé au téléchargement sous ta réponse.'],
            ['type' => 'fichier', 'piece' => $p->id, 'nom' => $nom, 'format' => $format, 'taille' => strlen($contenu)], 'A préparé le fichier '.$nom];
    }

    private static function csv(array $sections): string
    {
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        foreach ($sections as $s) {
            if (! empty($s['titre'])) {
                fputcsv($f, [(string) $s['titre']], ';');
            }
            if (! empty($s['colonnes'])) {
                fputcsv($f, array_map('strval', (array) $s['colonnes']), ';');
            }
            foreach ((array) ($s['lignes'] ?? []) as $l) {
                fputcsv($f, array_map(fn ($c) => is_scalar($c) ? (string) $c : '', (array) $l), ';');
            }
            fputcsv($f, [], ';');
        }
        rewind($f);

        return (string) stream_get_contents($f);
    }

    /** Un classeur Excel minimal (une feuille), écrit à la main : pas de bibliothèque sur le serveur. */
    private static function xlsx(string $titre, array $sections): string
    {
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $col = function (int $i) { $s = ''; $i++; while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m).$s; $i = intdiv($i - 1, 26); } return $s; };
        $rows = [];
        $r = 1;
        $ligne = function (array $cells, bool $gras = false) use (&$rows, &$r, $col, $esc) {
            $x = '<row r="'.$r.'">';
            foreach (array_values($cells) as $i => $c) {
                $ref = $col($i).$r;
                if (is_int($c) || is_float($c) || (is_string($c) && preg_match('/^-?\d+(\.\d+)?$/', $c))) {
                    $x .= '<c r="'.$ref.'"'.($gras ? ' s="1"' : '').'><v>'.$c.'</v></c>';
                } else {
                    $x .= '<c r="'.$ref.'" t="inlineStr"'.($gras ? ' s="1"' : '').'><is><t xml:space="preserve">'.$esc($c).'</t></is></c>';
                }
            }
            $rows[] = $x.'</row>';
            $r++;
        };
        $ligne([$titre], true);
        $r++;
        foreach ($sections as $s) {
            if (! empty($s['titre'])) {
                $ligne([(string) $s['titre']], true);
            }
            if (! empty($s['texte'])) {
                $ligne([(string) $s['texte']]);
            }
            if (! empty($s['colonnes'])) {
                $ligne((array) $s['colonnes'], true);
            }
            foreach ((array) ($s['lignes'] ?? []) as $l) {
                $ligne(array_map(fn ($c) => is_scalar($c) ? $c : '', (array) $l));
            }
            $r++;
        }
        $feuille = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="12" width="22" customWidth="1"/></cols><sheetData>'.implode('', $rows).'</sheetData></worksheet>';
        $tmp = tempnam(sys_get_temp_dir(), 'lx');
        $z = new \ZipArchive;
        $z->open($tmp, \ZipArchive::OVERWRITE);
        $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.$esc(Str::limit(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $titre), 30, '')).'" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFA84A08"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf fontId="0"/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>');
        $z->addFromString('xl/worksheets/sheet1.xml', $feuille);
        $z->close();
        $b = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $b;
    }

    /** Un rapport PDF au gabarit du kit Tchin (papier à en-tête, Slabo), comme le contrat. */
    public static function pdf(User $u, string $titre, array $sections): string
    {
        $html = view('pages.letou-rapport-pdf', ['titre' => $titre, 'sections' => $sections, 'u' => $u])->render();
        $o = new Options;
        $o->set('isRemoteEnabled', false);
        $o->set('defaultFont', 'DejaVu Sans');
        $o->set('chroot', [storage_path('app/kit'), base_path('vendor/dompdf/dompdf')]);
        $o->set('fontDir', storage_path('fonts'));
        $o->set('fontCache', storage_path('fonts'));
        $p = new Dompdf($o);
        $p->loadHtml($html, 'UTF-8');
        $p->setPaper('A4', 'portrait');
        $p->render();

        return (string) $p->output();
    }
}
