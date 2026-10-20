@php
    /*
     * Le rapport du soir des liens (18 oct. 2026), au format des documents du kit Tchin v1.0
     * (documents/tchin_document_gabarit.html) : le papier à en-tête « tchin | Wintg » en fond de
     * chaque page, Slabo, marges 40/30/34/30 mm, tableaux du gabarit, signature de l'équipe.
     * Rendu par dompdf (RapportsLiens::pdf) ; le numéro de page est posé après le rendu.
     */
    $kit = base_path('resources/kit');
    $f = fn ($n) => number_format((int) $n, 0, ',', ' '); // Slabo n'a pas l'espace fine insécable
    $jour = $d['jour']->copy()->locale('fr');
    $taux = $d['total']['essais'] ? round($d['total']['reussis'] / $d['total']['essais'] * 100) : 0;
    $lignes = collect(preg_split('/\R+/', trim((string) $conseils)))->map(fn ($l) => trim($l))->filter();
    $bilan = $lignes->first(fn ($l) => ! preg_match('/^\d+[\.\)]/', $l));
    $points = $lignes->filter(fn ($l) => preg_match('/^\d+[\.\)]/', $l))->map(fn ($l) => preg_replace('/^\d+[\.\)]\s*/', '', $l));
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Rapport de vos liens de paiement - Tchin</title>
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
ul { margin: 3mm 0 0; padding: 0; list-style: none; }
li { margin-top: 1.6mm; padding-left: 5mm; text-indent: -5mm; }
.puce { color: #E67A1E; }
.signature { margin-top: 6mm; page-break-inside: avoid; }
</style>
</head>
<body>
<img class="papier" src="{{ $kit }}/tchin_papier_a4.jpg" alt="">

<table class="adresse petit"><tr>
    <td>{{ $u->business_name ?: 'Marchand Tchin' }}<br>{{ $u->email }}</td>
    <td style="text-align: right">Lomé, le {{ $jour->translatedFormat('j F Y') }}<br>Réf. RL-{{ $jour->format('Ymd') }}-{{ $u->id }}</td>
</tr></table>

<h1>Rapport de vos liens de paiement</h1>
<p>Le {{ $jour->translatedFormat('l j F Y') }}, vos liens ont reçu <b>{{ $d['total']['reussis'] }} paiement{{ $d['total']['reussis'] > 1 ? 's' : '' }} réussi{{ $d['total']['reussis'] > 1 ? 's' : '' }}</b> sur {{ $d['total']['essais'] }} tenté{{ $d['total']['essais'] > 1 ? 's' : '' }}, pour <b>{{ $f($d['total']['encaisse']) }} F CFA</b> encaissés.</p>

<h2>En chiffres</h2>
<table class="t">
    <tr><th>Indicateur</th><th class="d">Valeur</th></tr>
    <tr><td>Paiements tentés</td><td class="d">{{ $d['total']['essais'] }}</td></tr>
    <tr><td>Paiements réussis</td><td class="d">{{ $d['total']['reussis'] }} ({{ $taux }} %)</td></tr>
    <tr><td>Montant encaissé</td><td class="d">{{ $f($d['total']['encaisse']) }} F</td></tr>
    <tr class="total"><td>Arrivé sur votre solde</td><td class="d">{{ $f($d['total']['net']) }} F</td></tr>
</table>

<h2>Lien par lien</h2>
<table class="t" style="page-break-inside: auto">
    <tr><th>Lien</th><th class="d">Visites</th><th class="d">Réussis</th><th class="d">Encaissé</th></tr>
    @foreach ($d['liens'] as $l)
        <tr>
            <td>{{ $l['titre'] }}<br><span class="petit">{{ implode(' · ', $l['reseaux']) }}</span></td>
            <td class="d">{{ $l['visites'] }}</td>
            <td class="d">{{ $l['reussis'] }} / {{ $l['essais'] }}</td>
            <td class="d">{{ $f($l['encaisse']) }} F</td>
        </tr>
    @endforeach
</table>
<p class="petit">Visites : ouvertures de la page de paiement. Réseaux : paiements réussis / tentés. Le détail de chaque transaction est dans le fichier CSV joint.</p>

@if ($lignes->isNotEmpty())
    <h2>Les conseils de Letou</h2>
    @if ($bilan)<p>{{ $bilan }}</p>@endif
    @if ($points->isNotEmpty())
        <ul>
            @foreach ($points as $p)
                <li><span class="puce">•</span>&nbsp;&nbsp;{{ $p }}</li>
            @endforeach
        </ul>
    @endif
@endif

<p>Bonne soirée,</p>
<div class="signature">
    L’équipe Tchin<br><span class="petit">Tchin, une solution Wintg</span>
</div>
</body>
</html>
