@php
    /*
     * Le contrat en PDF (20 oct. 2026), au gabarit de document du kit Tchin v1.0 (Espace Wintg › Tchin › Kit de marque ›
     * Papier à en-tête) : le papier A4 (cadre à motifs, logo « tchin | Wintg », coordonnées) en fond de chaque page,
     * la police Slabo, le cacao, l'orange. dompdf ne va chercher aucune ressource distante : tout est lu sur le disque.
     */
    $img = function (?string $chemin) {
        if (! $chemin || ! is_file($chemin)) { return null; }
        $type = mime_content_type($chemin) ?: 'image/png';
        return 'data:'.$type.';base64,'.base64_encode(file_get_contents($chemin));
    };
    $kit      = storage_path('app/kit');
    $papier64 = $img($kit.'/tchin_papier_a4_150.png');
    $sceau64  = $img($kit.'/tchin_cachet_sceau_520.png');
    $tchin64  = $img($sigTchin);
    $client64 = $img($sigClient);
    $v = fn ($k) => trim((string) ($valeurs[$k] ?? '')) ?: '-';
    $date = optional($c->signed_at)->format('d/m/Y');
    $heure = optional($c->signed_at)->format('H:i');
    $v2 = ($c->version ?? '1.0') === '2.0';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
    @font-face { font-family: 'Slabo27'; src: url('{{ $kit }}/fonts/Slabo27px-Regular.ttf') format('truetype'); font-weight: normal; }
    @font-face { font-family: 'Slabo13'; src: url('{{ $kit }}/fonts/Slabo13px-Regular.ttf') format('truetype'); font-weight: normal; }
    /* Les marges du gabarit : le texte reste à l'intérieur du cadre. */
    @page { margin: 40mm 30mm 34mm 30mm; }
    .papier     { position: fixed; top: -40mm; left: -30mm; width: 210mm; height: 297mm; z-index: -1; }
    .papier img { width: 210mm; height: 297mm; }

    body   { font-family: 'Slabo27', 'DejaVu Serif', serif; font-size: 10.4pt; line-height: 1.45; color: #3A1C0A; margin: 0; }
    h1, h2, b, strong, th { font-weight: normal; }
    h1     { font-size: 21pt; line-height: 1.1; margin: 7mm 0 0; }
    h2     { font-size: 13pt; line-height: 1.2; margin: 6mm 0 0; page-break-after: avoid; }
    h2 .n  { display: block; font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 7.6pt; letter-spacing: 1.4px; text-transform: uppercase; color: #E67A1E; }
    p      { margin: 2.6mm 0 0; text-align: justify; }
    b, strong { color: #A84A08; }
    .petit { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 8.6pt; line-height: 1.5; color: #6E5846; }
    ul     { margin: 2.6mm 0 0; padding: 0; list-style: none; }
    li     { margin-top: 1.4mm; padding-left: 4.5mm; }
    li .p  { color: #E67A1E; margin-left: -4.5mm; padding-right: 2.2mm; }
    .champ { color: #A84A08; }

    .adresse    { width: 100%; border-collapse: collapse; }
    .adresse td { vertical-align: top; padding: 0; width: 50%; }
    .adresse .d { text-align: right; }

    table.fiche     { width: 100%; border-collapse: collapse; margin-top: 4mm; page-break-inside: avoid; }
    table.fiche th  { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 7.6pt; letter-spacing: 1.4px; text-transform: uppercase; color: #6E5846; text-align: left; padding: 0 0 1.8mm; border-bottom: .3mm solid #3A1C0A; }
    table.fiche th.d, table.fiche td.d { text-align: right; }
    table.fiche td  { padding: 2.1mm 0; border-bottom: .2mm solid #EADFD0; vertical-align: top; }

    .sign        { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 6mm; page-break-inside: avoid; }
    .sign td     { width: 50%; vertical-align: top; padding: 0 5mm 0 0; }
    .sign td.r   { padding: 0 0 0 5mm; }
    .sign .qui   { font-family: 'Slabo13', 'DejaVu Serif', serif; font-size: 7.6pt; letter-spacing: 1.4px; text-transform: uppercase; color: #6E5846; }
    .sign .zone  { height: 26mm; position: relative; }
    .sign .zone .sig   { position: absolute; left: 0; top: 3mm; max-height: 20mm; max-width: 52mm; }
    .sign .zone .sceau { position: absolute; left: 36mm; top: 0; width: 24mm; height: 24mm; opacity: .85; }
    .sign .nom   { font-size: 11pt; border-top: .3mm solid #3A1C0A; padding-top: 1.6mm; }
    .cachet      { margin-top: 5mm; }
</style>
</head>
<body>

{{-- Le papier du kit, en fond de chaque page --}}
@if ($papier64)<div class="papier"><img src="{{ $papier64 }}" alt=""></div>@endif

<table class="adresse petit">
    <tr>
        <td>{{ $v('nom') }}<br>{{ $v('adresse') }}<br>{{ $v('telephone') }}</td>
        <td class="d">{{ $v('fait_a') }}, le {{ $date }}<br>Réf. {{ $c->reference }}<br>Version {{ $c->version }}</td>
    </tr>
</table>

<h1>{{ $v2 ? 'Contrat d’ouverture du coffre' : 'Contrat d’ouverture de compte personnel' }}</h1>
<p>
    Entre <b>Tchin</b>, une solution Wintg, ci-après « Tchin », et <b>{{ $v('nom') }}</b>, ci-après « le Titulaire ».
    Ce contrat est rédigé en termes simples : chaque article dit ce que chacun doit à l’autre ; en cas de doute,
    la lecture la plus favorable au Titulaire prévaut.
</p>

{{-- ===== articles : le contrat du coffre (version 2.0, 20 oct. 2026) ; les contrats 1.0 déjà signés gardent leur texte ===== --}}
@if (($c->version ?? '1.0') === '2.0')
<h2><span class="n">Article 1</span>Le Titulaire</h2>
<p>
    Le coffre est ouvert au nom de <span class="champ">{{ $v('nom') }}</span>, né(e) le
    <span class="champ">{{ $v('naissance') }}</span> à <span class="champ">{{ $v('lieu_naissance') }}</span>,
    titulaire de la pièce d'identité <span class="champ">{{ $v('piece') }}</span>, exerçant l'activité de
    <span class="champ">{{ $v('profession') }}</span>, demeurant à <span class="champ">{{ $v('adresse') }}</span>,
    joignable au <span class="champ">{{ $v('telephone') }}</span> et à l'adresse
    <span class="champ">{{ $v('email') }}</span>.
</p>
<p>
    Le coffre est <b>strictement personnel</b>. Le Titulaire ne peut ni le céder, ni en confier les accès à un tiers.
    Toute opération effectuée depuis ses accès est réputée faite par lui.
</p>

<h2><span class="n">Article 2</span>Objet du contrat</h2>
<p>
    Le coffre permet au Titulaire de mettre de l'argent de côté par des <b>dépôts réguliers en Mobile Money</b> et de le
    garder <b>bloqué</b> jusqu'à une date qu'il choisit. Il s'utilise depuis l'application Tchin. Le coffre ne produit aucun intérêt.
</p>

<h2><span class="n">Article 3</span>Les dépôts</h2>
<p>
    Pour chaque coffre, le Titulaire choisit la fréquence des dépôts (tous les 1, 2, 3 ou 5 jours, toutes les 1, 2 ou 4 semaines,
    ou tous les 1 à 12 mois), le montant de chaque dépôt, le pays, le réseau et le numéro Mobile Money qui paient.
</p>
<ul>
    <li><span class="p">-</span>À chaque échéance, Tchin envoie une <b>demande de paiement</b> sur ce numéro ; le dépôt n'a lieu que si le Titulaire la valide.</li>
    <li><span class="p">-</span>Une demande non validée dans les trente minutes est un <b>dépôt manqué</b>, sans pénalité. Après trois dépôts manqués de suite, les demandes s'arrêtent jusqu'à ce que le Titulaire les reprenne.</li>
    <li><span class="p">-</span>Le Titulaire peut arrêter les dépôts à tout moment ; l'argent déjà déposé reste bloqué jusqu'à la date prévue.</li>
</ul>

<h2><span class="n">Article 4</span>Le blocage et l'ouverture</h2>
<p>
    L'argent déposé est <b>indisponible</b> jusqu'à la date d'ouverture choisie, comptée à partir du premier dépôt. Aucun retrait
    n'est possible avant cette date, ni à la demande du Titulaire, ni à celle de Tchin.
</p>
<ul>
    <li><span class="p">-</span>À la date d'ouverture, tout l'argent du coffre est versé sur le numéro Mobile Money choisi par le Titulaire.</li>
    <li><span class="p">-</span>Si le coffre contient plus de <b>1 000 000 FCFA</b>, ou si le versement ne peut pas se faire, l'argent est crédité sur le solde Tchin du Titulaire, dans le pays du coffre, sans frais de versement.</li>
    <li><span class="p">-</span>Chaque mouvement du coffre est enregistré et ne peut être modifié après coup.</li>
</ul>

<h2><span class="n">Article 5</span>Les frais</h2>
<p>
    L'ouverture et la tenue du coffre sont <b>gratuites</b>. Chaque dépôt supporte les frais d'encaissement du réseau Mobile Money
    utilisé, les mêmes que pour un paiement (4 % à la date du contrat), pris sur le montant déposé. Le versement final supporte les
    frais de versement du réseau qui reçoit (3,4 % à la date du contrat). Ces frais sont affichés avant l'ouverture de chaque coffre.
</p>

<h2><span class="n">Article 6</span>Ce que Tchin s'engage à faire</h2>
<ul>
    <li><span class="p">-</span>Conserver l'argent du coffre et le restituer à la date d'ouverture, de la manière prévue à l'article 4.</li>
    <li><span class="p">-</span>N'envoyer de demande de paiement qu'aux échéances choisies par le Titulaire.</li>
    <li><span class="p">-</span>Informer le Titulaire de chaque dépôt reçu ou manqué, et de l'ouverture du coffre.</li>
    <li><span class="p">-</span>Protéger les données du Titulaire, ne les vendre à personne, et ne les communiquer qu'à une autorité qui les exige légalement.</li>
    <li><span class="p">-</span>Prévenir le Titulaire au moins <b>trente jours</b> avant toute modification de tarif ou de condition ; un coffre déjà ouvert garde ses conditions.</li>
</ul>

<h2><span class="n">Article 7</span>Ce que le Titulaire s'engage à faire</h2>
<ul>
    <li><span class="p">-</span>Fournir des informations exactes et les tenir à jour.</li>
    <li><span class="p">-</span>N'indiquer que des numéros Mobile Money dont il est le titulaire ou qu'il est autorisé à utiliser.</li>
    <li><span class="p">-</span>Garder ses accès et son Tchin PIN secrets. Tchin ne demande jamais de code par téléphone ni par message.</li>
    <li><span class="p">-</span>N'utiliser le coffre que pour de l'argent d'origine licite.</li>
    <li><span class="p">-</span>Signaler sans délai toute opération qu'il ne reconnaît pas.</li>
</ul>

<h2><span class="n">Article 8</span>Responsabilité</h2>
<p>
    Tchin répond des fonds qui lui sont confiés et des erreurs qui lui sont imputables. Tchin ne répond pas des conséquences d'une
    information erronée fournie par le Titulaire, d'un numéro qu'il a mal indiqué, de la divulgation de ses accès par lui-même, ni
    d'une interruption due à un opérateur Mobile Money ou à une panne indépendante de sa volonté.
</p>

<h2><span class="n">Article 9</span>Données personnelles</h2>
<p>
    Les informations recueillies servent à tenir le coffre, à respecter les obligations légales de lutte contre la fraude et le
    blanchiment, et à joindre le Titulaire. Il peut à tout moment demander à les consulter ou à les corriger.
</p>

<h2><span class="n">Article 10</span>Durée et fin du contrat</h2>
<p>
    Le contrat est conclu pour une durée indéterminée. Le Titulaire peut y mettre fin à tout moment, sans frais ; les coffres en
    cours restent bloqués jusqu'à leur date d'ouverture puis sont restitués comme prévu à l'article 4. Tchin peut y mettre fin avec
    un préavis de trente jours, ou immédiatement en cas de fraude, d'usage illicite ou d'informations fausses ; l'argent des coffres
    est alors restitué au Titulaire, sous réserve des obligations légales.
</p>

<h2><span class="n">Article 11</span>Réclamations et droit applicable</h2>
<p>
    Toute réclamation est adressée à Tchin, qui répond dans un délai de quinze jours ouvrés. À défaut d'accord, le litige relève des
    juridictions compétentes du Togo, le droit togolais étant applicable.
</p>
@else
<h2><span class="n">Article 1</span>Le Titulaire</h2>
<p>
    Le compte est ouvert au nom de <span class="champ">{{ $v('nom') }}</span>, né(e) le
    <span class="champ">{{ $v('naissance') }}</span> à <span class="champ">{{ $v('lieu_naissance') }}</span>,
    titulaire de la pièce d'identité <span class="champ">{{ $v('piece') }}</span>, exerçant la profession de
    <span class="champ">{{ $v('profession') }}</span>, demeurant à <span class="champ">{{ $v('adresse') }}</span>,
    joignable au <span class="champ">{{ $v('telephone') }}</span> et à l'adresse
    <span class="champ">{{ $v('email') }}</span>.
</p>
<p>
    Le compte est <b>strictement personnel</b>. Le Titulaire ne peut ni le céder, ni le prêter, ni en confier
    les accès à un tiers. Toute opération effectuée depuis ses accès est réputée faite par lui.
</p>

<h2><span class="n">Article 2</span>Objet du contrat</h2>
<p>
    Tchin met à la disposition du Titulaire un compte permettant de conserver de l'argent, de l'épargner,
    d'emprunter, de suivre ses dépenses et de placer une somme dans un coffre scellé. Ces services sont
    accessibles depuis l'application Tchin.
</p>

<h2><span class="n">Article 3</span>Ce que Tchin s'engage à faire</h2>
<ul>
    <li><span class="p">-</span>Conserver les fonds du Titulaire et les lui restituer à première demande, sous réserve des sommes volontairement bloquées par lui.</li>
    <li><span class="p">-</span>Exécuter les opérations demandées sans délai injustifié, et l'informer de tout échec.</li>
    <li><span class="p">-</span>Afficher chaque frais <b>avant</b> qu'il ne soit prélevé. Aucun frais n'est appliqué sans avoir été annoncé.</li>
    <li><span class="p">-</span>Verser les intérêts d'épargne convenus, au taux de <b>3 % par an</b>, calculés sur les sommes effectivement placées.</li>
    <li><span class="p">-</span>Garantir l'intégrité du coffre : chaque opération y est scellée à la précédente et ne peut être modifiée après coup, y compris par Tchin.</li>
    <li><span class="p">-</span>Protéger les données du Titulaire, ne les vendre à personne, et ne les communiquer qu'à une autorité qui les exige légalement.</li>
    <li><span class="p">-</span>Prévenir le Titulaire au moins <b>trente jours</b> avant toute modification de tarif ou de condition.</li>
</ul>

<h2><span class="n">Article 4</span>Ce que le Titulaire s'engage à faire</h2>
<ul>
    <li><span class="p">-</span>Fournir des informations exactes et les tenir à jour, notamment son numéro de téléphone.</li>
    <li><span class="p">-</span>Garder ses accès secrets. Tchin ne demande jamais de code par téléphone ni par message.</li>
    <li><span class="p">-</span>N'utiliser le compte que pour des opérations licites, à l'exclusion de toute fraude, blanchiment ou financement d'activité interdite.</li>
    <li><span class="p">-</span>Rembourser aux échéances convenues tout prêt qui lui est accordé.</li>
    <li><span class="p">-</span>Signaler sans délai toute opération qu'il ne reconnaît pas.</li>
</ul>

<h2><span class="n">Article 5</span>Les frais</h2>
<p>
    L'ouverture et la tenue du compte sont <b>gratuites</b>. Sont facturés uniquement les mouvements d'argent,
    selon la grille publiée sur le site de Tchin et rappelée dans l'application avant chaque opération.
    L'épargne rapporte <b>3 % par an</b>. Un prêt coûte <b>1,5 % par mois</b> sur le capital restant dû,
    sans frais de dossier ni pénalité de remboursement anticipé. Placer une somme au coffre est gratuit.
</p>

<h2><span class="n">Article 6</span>Le coffre</h2>
<p>
    Le coffre est propre au Titulaire. Les sommes qui y sont placées sont indisponibles jusqu'au terme qu'il a
    lui-même choisi. Chaque mouvement est enregistré de façon scellée : ni le Titulaire ni Tchin ne peuvent en
    réécrire l'historique.
</p>

<h2><span class="n">Article 7</span>Responsabilité</h2>
<p>
    Tchin répond des fonds qui lui sont confiés et des erreurs qui lui sont imputables. Tchin ne répond pas des
    conséquences d'une information erronée fournie par le Titulaire, de la divulgation de ses accès par lui-même,
    ni d'une interruption due à un opérateur de mobile money ou à une panne indépendante de sa volonté.
</p>

<h2><span class="n">Article 8</span>Données personnelles</h2>
<p>
    Les informations recueillies servent à tenir le compte, à respecter les obligations légales de lutte contre la
    fraude et le blanchiment, et à joindre le Titulaire. Il peut à tout moment demander à les consulter, les
    corriger, ou obtenir la fermeture de son compte et l'effacement de ce qui n'est pas légalement conservable.
</p>

<h2><span class="n">Article 9</span>Durée et fin du contrat</h2>
<p>
    Le contrat est conclu pour une durée indéterminée. Le Titulaire peut y mettre fin à tout moment, sans frais ni
    motif ; ses fonds disponibles lui sont alors restitués. Tchin peut y mettre fin avec un préavis de trente jours,
    ou immédiatement en cas de fraude, d'usage illicite ou d'informations fausses. La fin du contrat ne dispense pas
    du remboursement d'un prêt en cours.
</p>

<h2><span class="n">Article 10</span>Réclamations et droit applicable</h2>
<p>
    Toute réclamation est adressée à Tchin, qui répond dans un délai de quinze jours ouvrés. À défaut d'accord, le
    litige relève des juridictions compétentes du Togo, le droit togolais étant applicable.
</p>

@endif

{{-- ===== récapitulatif et signatures ===== --}}
<h2><span class="n">Récapitulatif</span>Informations du Titulaire</h2>
<table class="fiche">
    <tr><th>Information</th><th class="d">Valeur</th></tr>
    @foreach ($champs as $cle => $meta)
        <tr><td>{{ $meta['label'] }}</td><td class="d">{{ $v($cle) }}</td></tr>
    @endforeach
</table>

<p>
    En signant, le Titulaire déclare avoir lu l’ensemble des articles ci-dessus, en accepter les termes, et certifie
    exactes les informations qu’il a renseignées.
</p>

<table class="sign">
    <tr>
        <td>
            <div class="qui">Pour Tchin</div>
            <div class="zone">
                @if ($tchin64)<img class="sig" src="{{ $tchin64 }}" alt="">@endif
                @if ($sceau64)<img class="sceau" src="{{ $sceau64 }}" alt="">@endif
            </div>
            <div class="nom">{{ $signataire ?: 'Tchin' }}</div>
            <div class="petit">{{ $fonction ?: 'Représentant légal' }}</div>
        </td>
        <td class="r">
            <div class="qui">Le Titulaire</div>
            <div class="zone">@if ($client64)<img class="sig" src="{{ $client64 }}" alt="">@endif</div>
            <div class="nom">{{ $v('nom') }}</div>
            <div class="petit">Fait à {{ $v('fait_a') }}, le {{ $date }}</div>
        </td>
    </tr>
</table>

<p class="petit cachet">
    Signature électronique, référence {{ $c->reference }}, horodatée le {{ $date }} à {{ $heure }}@if ($c->signed_ip), depuis l’adresse {{ $c->signed_ip }}@endif.
    Ce document a la même valeur qu’un exemplaire signé de la main : conservez-le.
</p>

</body>
</html>
