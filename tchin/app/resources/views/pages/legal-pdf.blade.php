@php
    /*
     * Les informations légales en PDF (23 oct. 2026), au gabarit du kit Tchin v1.0 : le papier A4 (cadre à motifs,
     * logo, coordonnées) en fond de chaque page, la police Slabo, le cacao et l'orange. Même texte que /legal :
     * chaque document est le fichier de pages/legal/, rendu ici avec les mêmes valeurs. Aucune ressource distante.
     */
    $kit = storage_path('app/kit');
    $papier = is_file($kit.'/tchin_papier_a4_150.png') ? 'data:image/png;base64,'.base64_encode(file_get_contents($kit.'/tchin_papier_a4_150.png')) : null;
    $documents = [
        ['cgu', 'Conditions générales d’utilisation', 'Le contrat qui vous lie à Tchin : compte, accès, obligations de chacun.'],
        ['cgs', 'Conditions générales de services', 'Chaque service en détail : encaisser, payer, envoyer, retirer, crypto, coffre, Letou, API.'],
        ['confidentialite', 'Politique de confidentialité', 'Les données que nous traitons, pourquoi, combien de temps, et vos droits.'],
        ['kyc', 'Politique KYC', 'Comment et pourquoi nous vérifions l’identité de nos utilisateurs.'],
        ['lcb-ft', 'Politique LCB-FT', 'Notre dispositif contre le blanchiment de capitaux et le financement du terrorisme.'],
        ['securite', 'Politique de sécurité des transactions', 'Comment chaque opération est protégée, de votre accord à son exécution.'],
        ['remboursement', 'Politique de remboursement', 'Quand et comment l’argent vous est rendu, et dans quels délais.'],
        ['mentions', 'Mentions légales', 'L’éditeur, le directeur de la publication, l’hébergeur et la propriété du site.'],
        ['charte', 'Charte d’utilisation responsable', 'Les bons usages, les usages interdits et ce qui arrive en cas d’abus.'],
        ['services-produits', 'Services et produits vendus', 'Ce que Tchin vend, ce que nos marchands peuvent vendre, et ce qui est exclu.'],
        ['retour', 'Conditions de retour, de remboursement et d’annulation', 'Annuler une opération, un abonnement, un coffre ; retourner un achat fait chez un marchand.'],
    ];
    $fr = fn (string $html) => preg_replace(['/ ([:;?!»])/u', '/« /u'], ["\u{00A0}$1", "«\u{00A0}"], $html);
    $valeurs = compact('waDisp', 'waUrl', 'mail', 'site', 'hote', 'resume', 'crypto', 'prixKyc', 'f', 'pays', 'retMin', 'retMax', 'cofMin', 'cofMax', 'cofPlaf', 'version', 'vigueur');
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

    body   { font-family: 'Slabo27', 'DejaVu Serif', serif; font-size: 10pt; line-height: 1.45; color: #3A1C0A; margin: 0; }
    h1, h2, h3, h4, b, strong, dt { font-weight: normal; }
    .sur   { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 7.6pt; letter-spacing: 1.4px; text-transform: uppercase; color: #E67A1E; }
    .petit { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 8.6pt; line-height: 1.5; color: #6E5846; }

    .couverture h1 { font-size: 26pt; line-height: 1.05; margin: 6mm 0 0; }
    .couverture .chapeau { font-size: 12pt; color: #6E5846; margin-top: 4mm; }
    table.sommaire { width: 100%; border-collapse: collapse; margin-top: 6mm; }
    table.sommaire td { padding: 2.2mm 0; border-bottom: .2mm solid #EADFD0; vertical-align: top; }
    table.sommaire td.n { width: 10mm; font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 8pt; color: #E67A1E; padding-top: 2mm; }
    table.sommaire td .o { display: block; font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 8.4pt; color: #6E5846; margin-top: .6mm; }

    .doc        { page-break-before: always; }
    .doc-tete   { padding-bottom: 4mm; border-bottom: .4mm solid #3A1C0A; margin-bottom: 4mm; }
    .doc-tete h2 { font-size: 20pt; line-height: 1.1; margin: 2mm 0 0; }
    .doc-tete .objet { margin-top: 2mm; color: #6E5846; }

    article     { margin-top: 5mm; }
    h3          { font-size: 12.5pt; line-height: 1.25; margin: 0; page-break-after: avoid; }
    h3 span     { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 8pt; color: #E67A1E; padding-right: 3mm; }
    h4          { font-size: 10.8pt; margin: 3mm 0 0; page-break-after: avoid; }
    p           { margin: 2.2mm 0 0; text-align: justify; }
    strong      { color: #A84A08; }
    a           { color: #A84A08; text-decoration: none; }
    ul, ol      { margin: 2.2mm 0 0; padding-left: 6mm; }
    li          { margin-top: 1.2mm; text-align: justify; }
    ol.lg-liste { list-style-type: lower-alpha; }
    dl          { margin: 2.2mm 0 0; }
    dt          { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 7.6pt; letter-spacing: 1.2px; text-transform: uppercase; color: #6E5846; margin-top: 2mm; }
    dd          { margin: .4mm 0 0; }
    .lg-tableau > div { padding: 2.4mm 0; border-bottom: .2mm solid #EADFD0; page-break-inside: avoid; }
    .lg-tableau > div > strong { display: block; color: #3A1C0A; font-size: 10.8pt; }
    .lg-tableau > div > p { margin-top: 1mm; }
    .lg-note    { margin-top: 3mm; padding: 3mm 4mm; background: #FDE8D4; color: #3A1C0A; }
</style>
</head>
<body>
@if ($papier)<div class="papier"><img src="{{ $papier }}" alt=""></div>@endif

<div class="couverture">
    <p class="sur">Tchin, une solution Wintg</p>
    <h1>Informations légales</h1>
    <p class="chapeau">Tous les textes qui encadrent Tchin : nos conditions, nos politiques et nos engagements.</p>
    <p class="petit">Version {{ $version }} · en vigueur le {{ $vigueur }} · {{ $hote }}/legal</p>
    <table class="sommaire">
        @foreach ($documents as $i => [$id, $titre, $objet])
            <tr><td class="n">{{ sprintf('%02d', $i + 1) }}</td><td>{{ $titre }}</td></tr>
        @endforeach
    </table>
    <p class="petit" style="margin-top: 5mm">Wintg · Légbassito (Mandjikpeto), Lomé, Togo · {{ $mail }} · WhatsApp {{ $waDisp }}</p>
</div>

@foreach ($documents as $i => [$id, $titre, $objet])
    <div class="doc">
        <div class="doc-tete">
            <p class="sur">Document {{ sprintf('%02d', $i + 1) }}</p>
            <h2>{{ $titre }}</h2>
            <p class="objet">{{ $objet }}</p>
            <p class="petit">Version {{ $version }} · en vigueur le {{ $vigueur }}</p>
        </div>
        {!! $fr(view('pages.legal.'.$id, $valeurs + ['d' => $i + 1])->render()) !!}
    </div>
@endforeach
</body>
</html>
