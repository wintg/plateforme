@php
    /*
     * Le relevé des transactions demandé à une IA (serveur MCP, Letou), 1er nov. 2026 : au format des documents
     * du kit Tchin v1.0 (comme pdf/rapport-liens) - papier à en-tête en fond de chaque page, Slabo, marges
     * 40/30/34/30 mm, tableaux du gabarit, signature de l'équipe. Rendu par ReleveTransactions::pdf.
     */
    $kit = base_path('resources/kit');
    $f = fn ($n) => number_format((int) $n, 0, ',', ' '); // Slabo n'a pas l'espace fine insécable
    $t = $d['totaux'];
    $jour = now()->fuseau()->locale('fr');
    $debut = $d['debut']->copy()->locale('fr');
    $fin = $d['fin']->copy()->locale('fr');
    $genres = ['paiement' => 'les paiements reçus', 'depot' => 'les dépôts', 'retrait' => 'les retraits', 'envoi' => 'les envois', 'recu' => 'l’argent reçu',
        'deplacement' => 'les déplacements', 'cashback' => 'le cashback', 'parrainage' => 'le parrainage', 'epargne' => 'l’épargne', 'ajustement' => 'les ajustements'];
    $statuts = ['reussi' => 'Réussi', 'en_attente' => 'En attente', 'echoue' => 'Échoué', 'annule' => 'Annulé'];
    $signe = fn ($l) => ['entree' => '+ ', 'sortie' => '- '][$l['sens']] ?? '';
    $mouvement = $t['entrees_xof'] - $t['sorties_xof'];
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Relevé de vos transactions - Tchin</title>
<style>
@font-face { font-family: "Slabo 27px"; src: url("{{ $kit }}/Slabo27px-Regular.ttf") format("truetype"); font-weight: normal; }
@font-face { font-family: "Slabo 13px"; src: url("{{ $kit }}/Slabo13px-Regular.ttf") format("truetype"); font-weight: normal; }
@page { size: A4; margin: 40mm 30mm 34mm 30mm; }
body { margin: 0; font-family: "Slabo 27px", serif; font-size: 11.4pt; line-height: 1.45; font-weight: normal; color: #3A1C0A; }
.papier { position: fixed; top: -40mm; left: -30mm; width: 210mm; height: 297mm; z-index: -1; }
h1, h2, b, strong, th { font-weight: normal; }
h1 { font-size: 21pt; line-height: 1.1; margin: 9mm 0 0; }
h2 { font-size: 14pt; line-height: 1.2; margin: 8mm 0 0; page-break-after: avoid; }
p { margin: 3mm 0 0; }
b, strong { color: #A84A08; }
.petit { font-family: "Slabo 13px", serif; font-size: 9pt; line-height: 1.5; color: #6E5846; }
.adresse { width: 100%; border-collapse: collapse; }
.adresse td { padding: 0; border: 0; vertical-align: top; }
table.t { width: 100%; border-collapse: collapse; margin-top: 5mm; page-break-inside: avoid; }
table.t th { font-family: "Slabo 13px", serif; font-size: 8pt; line-height: 1.2; letter-spacing: .14em; text-transform: uppercase; color: #6E5846; text-align: left; padding: 0 0 2mm; border-bottom: .3mm solid #3A1C0A; }
table.t td { padding: 2.4mm 0; border-bottom: .2mm solid #EADFD0; vertical-align: top; }
table.t td.d, table.t th.d { text-align: right; white-space: nowrap; padding-left: 4mm; }
table.t tr.total td { border-bottom: .3mm solid #3A1C0A; font-size: 12.5pt; }
table.liste { page-break-inside: auto; font-size: 10pt; }
table.liste tr { page-break-inside: avoid; }
table.liste td { padding: 2mm 0; }
table.liste td.date { width: 23mm; padding-right: 3mm; white-space: nowrap; }
table.liste td.statut { width: 19mm; padding-left: 3mm; }
.rate { color: #B5A08C; }
.signature { margin-top: 6mm; page-break-inside: avoid; }
</style>
</head>
<body>
<img class="papier" src="{{ $kit }}/tchin_papier_a4.jpg" alt="">

<table class="adresse petit"><tr>
    <td>{{ $u->business_name ?: ($u->name ?: 'Compte Tchin') }}@if ($u->tchinId())<br>{{ $u->tchinId() }}@endif<br>{{ $u->email }}</td>
    <td style="text-align: right">Lomé, le {{ $jour->translatedFormat('j F Y') }}<br>Réf. {{ $d['ref'] }}</td>
</tr></table>

<h1>Relevé de vos transactions</h1>
<p>Du <b>{{ $debut->translatedFormat('j F Y') }}</b> au <b>{{ $fin->translatedFormat('j F Y') }}</b>@if (isset($genres[$d['genre'] ?? ''])), {{ $genres[$d['genre']] }} seulement @endif :
    {{ $t['operations'] }} opération{{ $t['operations'] > 1 ? 's' : '' }}{{ ['test' => ' de test (sans argent réel)', 'tous' => ', réelles et de test'][$d['mode']] ?? '' }}.</p>

<h2>En résumé</h2>
<table class="t">
    <tr><th>Indicateur</th><th class="d">Valeur</th></tr>
    <tr><td>Entrées (crédité sur vos soldes)</td><td class="d">{{ $t['entrees_xof'] > 0 ? '+ ' : '' }}{{ $f($t['entrees_xof']) }} F</td></tr>
    <tr><td>Sorties (débité de vos soldes)</td><td class="d">{{ $t['sorties_xof'] > 0 ? '- ' : '' }}{{ $f($t['sorties_xof']) }} F</td></tr>
    <tr><td>Frais</td><td class="d">{{ $f($t['frais_xof']) }} F</td></tr>
    <tr><td>Opérations réussies</td><td class="d">{{ $t['reussies'] }}</td></tr>
    <tr><td>En attente / échouées ou annulées</td><td class="d">{{ $t['en_attente'] }} / {{ $t['echouees'] }}</td></tr>
    <tr class="total"><td>Mouvement de la période</td><td class="d">{{ $mouvement > 0 ? '+ ' : ($mouvement < 0 ? '- ' : '') }}{{ $f(abs($mouvement)) }} F</td></tr>
</table>

<h2>Le détail</h2>
@if ($d['lignes'] === [])
    <p>Aucune opération sur cette période.</p>
@else
    <table class="t liste">
        <tr><th>Date</th><th>Opération</th><th>Statut</th><th class="d">Montant</th></tr>
        @foreach ($d['lignes'] as $l)
            @php $rate = in_array($l['statut'], ['echoue', 'annule'], true); @endphp
            <tr @class(['rate' => $rate])>
                <td class="date petit">{{ $l['heure'] }}</td>
                <td>{{ \Illuminate\Support\Str::limit($l['operation'], 60) }}<br><span class="petit">{{ implode(' · ', array_filter([($l['moyen'] ?? null) !== $l['operation'] ? ($l['moyen'] ?? null) : null, $l['pays'] ?? null, $l['crypto'] ?? null, 'Réf. '.$l['reference'], ! empty($l['test']) ? 'Test' : null])) }}</span></td>
                <td class="statut petit">{{ $statuts[$l['statut']] ?? $l['statut'] }}</td>
                <td class="d">{{ $signe($l) }}{{ $f($l['montant_xof']) }} F @if ($l['frais_xof'] > 0)<br><span class="petit">frais {{ $f($l['frais_xof']) }} F</span>@endif</td>
            </tr>
        @endforeach
    </table>
@endif
@if ($d['tronque'])
    <p class="petit">Ce relevé montre les {{ $f(count($d['lignes'])) }} opérations les plus récentes de la période ; les totaux comptent toutes les opérations.</p>
@endif
<p class="petit">Montants en francs CFA (XOF). Entrées : le net crédité ; sorties : le montant débité. Le détail de chaque opération est sur tchin.tech, page Transactions.</p>

<p>Cordialement,</p>
<div class="signature">
    L’équipe Tchin<br><span class="petit">Tchin, une solution Wintg</span>
</div>
</body>
</html>
