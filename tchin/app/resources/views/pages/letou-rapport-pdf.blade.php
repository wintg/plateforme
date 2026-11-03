@php
    /*
     * Un rapport de Letou en PDF (21 oct. 2026), au gabarit de document du kit Tchin, comme le contrat :
     * le papier A4 en fond de chaque page, la police Slabo, le cacao et l'orange. Aussi l'export d'une discussion.
     */
    $kit = storage_path('app/kit');
    $papier = is_file($kit.'/tchin_papier_a4_150.png') ? 'data:image/png;base64,'.base64_encode(file_get_contents($kit.'/tchin_papier_a4_150.png')) : null;
    // Un Markdown très simple (gras, listes, lignes) : le texte est échappé d'abord.
    $md = function (?string $t) {
        $t = e((string) $t);
        $t = preg_replace('/\*\*(.+?)\*\*/s', '<b>$1</b>', $t);
        $t = preg_replace('/`([^`]+)`/', '<span class="code">$1</span>', $t);
        $lignes = preg_split("/\n/", $t);
        $h = '';
        $liste = false;
        foreach ($lignes as $l) {
            if (preg_match('/^\s*(?:[-*•]|\d+[.)])\s+(.*)$/', $l, $m)) {
                $h .= ($liste ? '' : '<ul>').'<li><span class="p">•</span>'.$m[1].'</li>';
                $liste = true;
                continue;
            }
            if ($liste) { $h .= '</ul>'; $liste = false; }
            $h .= trim($l) === '' ? '' : '<p>'.preg_replace('/^#{1,4}\s*/', '', $l).'</p>';
        }

        return $h.($liste ? '</ul>' : '');
    };
    $nom = $u->business_name ?: ($u->username ?: $u->name);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
    @font-face { font-family: 'Slabo27'; src: url('{{ $kit }}/fonts/Slabo27px-Regular.ttf') format('truetype'); font-weight: normal; }
    @font-face { font-family: 'Slabo13'; src: url('{{ $kit }}/fonts/Slabo13px-Regular.ttf') format('truetype'); font-weight: normal; }
    @page { margin: 40mm 30mm 34mm 30mm; }
    .papier     { position: fixed; top: -40mm; left: -30mm; width: 210mm; height: 297mm; z-index: -1; }
    .papier img { width: 210mm; height: 297mm; }
    body   { font-family: 'Slabo27', 'DejaVu Serif', serif; font-size: 10.4pt; line-height: 1.45; color: #3A1C0A; margin: 0; }
    h1, h2, b, th { font-weight: normal; }
    h1     { font-size: 21pt; line-height: 1.1; margin: 7mm 0 0; }
    h2     { font-size: 13pt; line-height: 1.2; margin: 6mm 0 0; page-break-after: avoid; }
    p      { margin: 2.4mm 0 0; }
    b      { color: #A84A08; }
    .petit { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 8.6pt; line-height: 1.5; color: #6E5846; }
    ul     { margin: 2.4mm 0 0; padding: 0; list-style: none; }
    li     { margin-top: 1.2mm; padding-left: 4.5mm; }
    li .p  { color: #E67A1E; margin-left: -4.5mm; padding-right: 2.2mm; }
    .code  { font-family: 'DejaVu Sans Mono', monospace; font-size: 8.5pt; background: #F5EDE2; }
    .adresse    { width: 100%; border-collapse: collapse; }
    .adresse td { vertical-align: top; padding: 0; width: 50%; }
    .adresse .d { text-align: right; }
    table.t     { width: 100%; border-collapse: collapse; margin-top: 4mm; }
    table.t th  { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 7.6pt; letter-spacing: 1.2px; text-transform: uppercase; color: #6E5846; text-align: left; padding: 0 2mm 1.8mm 0; border-bottom: .3mm solid #3A1C0A; }
    table.t td  { padding: 2mm 2mm 2mm 0; border-bottom: .2mm solid #EADFD0; vertical-align: top; }
</style>
</head>
<body>
@if ($papier)<div class="papier"><img src="{{ $papier }}" alt=""></div>@endif
<table class="adresse petit">
    <tr>
        <td>{{ $nom }}<br>{{ $u->tchinId() }}</td>
        <td class="d">Lomé, le {{ now()->fuseau()->format('d/m/Y') }}<br>Préparé par Letou</td>
    </tr>
</table>
<h1>{{ $titre }}</h1>
@foreach ($sections as $s)
    @if (! empty($s['titre']))<h2>{{ $s['titre'] }}</h2>@endif
    @if (! empty($s['texte'])){!! $md($s['texte']) !!}@endif
    @if (! empty($s['colonnes']) || ! empty($s['lignes']))
        <table class="t">
            @if (! empty($s['colonnes']))
                <tr>@foreach ((array) $s['colonnes'] as $c)<th>{{ $c }}</th>@endforeach</tr>
            @endif
            @foreach ((array) ($s['lignes'] ?? []) as $l)
                <tr>@foreach ((array) $l as $c)<td>{{ is_scalar($c) ? $c : '' }}</td>@endforeach</tr>
            @endforeach
        </table>
    @endif
@endforeach
<p class="petit" style="margin-top: 8mm">Document préparé par Letou, l’assistant de Tchin, à partir des données de votre compte. Vérifiez les chiffres importants dans votre espace tchin.tech.</p>
</body>
</html>
