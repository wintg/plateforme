@php
$prix = \App\Services\VerificationsApi::prix();

$creer = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/kyc/verifications \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Accept: application/json" \
  -d reference=client-4821 \
  -d callback_url=https://votre-site.com/tchin/kyc \
  -d env=live
TXT;

$repCreer = <<<'TXT'
{
  "success": true,
  "data": {
    "id":         "kyc_Vq3nT8aLx2Kp0YdRm7Wc4sHe1BfZ",
    "reference":  "client-4821",
    "status":     "created",
    "mode":       "live",
    "url":        "https://tchin.tech/verifier/kyc_Vq3nT8aLx2Kp0YdRm7Wc4sHe1BfZ",
    "expires_at": "2026-10-18T09:30:00+00:00",
    "fee":        0,
    "currency":   "XOF"
    // … les autres champs restent vides tant que le client n'a rien envoyé
  }
}
TXT;

$html = <<<'TXT'
<button id="verifier">Vérifier mon identité</button>

<script src="https://tchin.tech/js/tchin-kyc.js"></script>
<script>
document.getElementById('verifier').addEventListener('click', async () => {
  // 1. Votre serveur crée la vérification (vos clés ne vont JAMAIS dans le navigateur).
  const { id } = await fetch('/mon-serveur/kyc', { method: 'POST' }).then(r => r.json());

  // 2. La fenêtre Tchin s'ouvre : feuille sur téléphone, code QR sur ordinateur.
  TchinKYC.open({
    id: id,
    onComplete: (r) => {
      // r.status : approved | rejected | review | expired
      // Un indice pour votre écran seulement : le verdict qui compte arrive sur votre serveur.
      afficherAttente();
    },
    onClose: () => console.log('fenêtre fermée'),
  });
});
</script>
TXT;

$rappel = <<<'TXT'
POST /tchin/kyc HTTP/1.1
Content-Type: application/x-www-form-urlencoded
Tchin-Timestamp: 1786000000
Tchin-Signature: v1=4be1c0…

data[kind]=kyc&data[event]=kyc.approved
&data[id]=kyc_Vq3nT8aLx2Kp0YdRm7Wc4sHe1BfZ&data[token]=kyc_Vq3nT8aLx2Kp0YdRm7Wc4sHe1BfZ
&data[reference]=client-4821&data[status]=approved&data[mode]=live
&data[amount]=150&data[net]=0&data[score]=91
&data[person][last_name]=DIOP&data[person][first_name]=AWA&data[person][birth_date]=1998-04-12
&data[document][type]=cni&data[document][number]=AB1234567&data[document][expiry_date]=2031-02-28
&data[liveness]=1&data[timestamp]=1786000000&data[signature]=4be1c0…
TXT;

$repStatut = <<<'TXT'
{
  "success": true,
  "data": {
    "id":        "kyc_Vq3nT8aLx2Kp0YdRm7Wc4sHe1BfZ",
    "reference": "client-4821",
    "status":    "rejected",
    "mode":      "live",
    "score":     38,
    "reason":    "numéro « AB1234567 » introuvable tel quel sur la pièce : recopiez-le chiffre pour chiffre",
    "person":    { "last_name": "DIOP", "first_name": "AWA", "birth_date": "1998-04-12" },
    "document":  { "type": "cni", "number": "AB1234567", "expiry_date": "2031-02-28" },
    "liveness":  true,
    "checks": [
      { "check": "ressemblance", "label": "Même personne",      "result": "ok" },
      { "check": "numero",       "label": "Numéro de la pièce", "result": "alerte" }
      // …
    ],
    "fee":          150,
    "currency":     "XOF",
    "submitted_at": "2026-10-17T09:41:12+00:00",
    "completed_at": "2026-10-17T09:41:19+00:00"
  }
}
TXT;
@endphp

<x-layouts.docs title="Vérification d’identité" lede="Vérifier">
    <h1>Vérification d’identité</h1>
    <p>
        Vérifiez l’identité de vos clients avec le moteur de Tchin : la pièce photographiée dans un cadre,
        un selfie avec des gestes (pour s’assurer que la personne est bien là), la lecture de la pièce et la
        comparaison des visages. Votre client fait tout <b>dans votre site</b> : pas de redirection.
    </p>
    <div class="my-6 rounded-2xl border border-ink/10 bg-white p-5">
        <p class="text-sm text-ink">{{ number_format($prix, 0, ',', ' ') }}&nbsp;FCFA par vérification, pris sur votre solde Tchin</p>
        <p class="mt-1.5 text-sm leading-relaxed text-ink/60">
            Vous ne payez que les dossiers que vos clients envoient : une vérification ouverte puis abandonnée,
            ou expirée, ne coûte rien. Le mode test est gratuit. Chaque vérification payée apparaît dans votre
            historique. Mêmes clés que le reste de l’API.
        </p>
    </div>

    <h2 id="etapes">En trois étapes</h2>
    <ol>
        <li><b>Votre serveur</b> crée une vérification avec vos clés : il reçoit un identifiant <code>kyc_…</code>.</li>
        <li><b>Votre page</b> l’ouvre avec notre script : sur téléphone, une feuille monte du bas avec le formulaire
            par étapes ; sur ordinateur, notre code QR s’affiche et le client continue sur son téléphone.</li>
        <li><b>Votre serveur</b> reçoit le verdict sur votre <code>callback_url</code>, signé.</li>
    </ol>

    <h2 id="creer">1. Créer une vérification</h2>
    <p>
        <code>POST /kyc/verifications</code>. Tout est facultatif : <code>reference</code> (votre identifiant
        du client, jusqu’à 120 signes), <code>callback_url</code> (où recevoir le verdict) et <code>env</code>
        (<code>live</code> par défaut, ou <code>test</code>). Une vérification non envoyée expire au bout de 24 heures.
    </p>
    @include('doc._code', ['lang' => 'cURL', 'code' => $creer])
    @include('doc._code', ['lang' => 'JSON', 'code' => $repCreer])
    <p>
        En <code>live</code>, il faut au moins {{ number_format($prix, 0, ',', ' ') }}&nbsp;FCFA sur l’un de vos
        soldes : sinon la réponse est <code>402</code>. Le prix est pris au moment où votre client envoie son dossier.
    </p>

    <h2 id="ouvrir">2. L’ouvrir dans votre page</h2>
    @include('doc._code', ['lang' => 'HTML', 'code' => $html])
    <ul>
        <li><b>Sur téléphone</b> : une feuille (bottom sheet) qui monte du bas, avec les mêmes étapes que la vérification
            des comptes Tchin : vous, la pièce (photographiée dans un cadre), le selfie guidé, l’envoi. Tout se passe dedans.</li>
        <li><b>Sur ordinateur</b> : notre code QR. Le client le scanne, finit sur son téléphone, et la fenêtre de
            l’ordinateur suit jusqu’au verdict.</li>
        <li>La fenêtre est servie par Tchin, avec « Propulsé par Wintg » en bas : son design ne se modifie pas.</li>
        <li>Vous pouvez aussi envoyer le lien <code>url</code> de la réponse (SMS, WhatsApp) : il ouvre la même fenêtre en pleine page.</li>
    </ul>

    <h2 id="verdict">3. Recevoir le verdict</h2>
    <p>
        Dès que le moteur a conclu (quelques secondes), nous appelons votre <code>callback_url</code>, signé comme
        nos autres webhooks : même en-tête <code>Tchin-Signature</code>, même calcul, avec <code>token</code> (l’identifiant
        de la vérification), <code>amount</code> (le prix payé) et <code>net</code> (<code>0</code>). Voir
        <a href="{{ route('doc.webhooks') }}">Webhooks &amp; signature</a>.
    </p>
    @include('doc._code', ['lang' => 'HTTP', 'code' => $rappel])
    <p>Vous pouvez aussi demander où elle en est, à tout moment :</p>
    <x-doc.try method="GET" path="/kyc/verifications/REMPLACEZ_PAR_L_ID" title="Essayer" />
    @include('doc._code', ['lang' => 'JSON', 'code' => $repStatut])

    <h2 id="statuts">Les statuts</h2>
    <table>
        <thead><tr><th>Statut</th><th>Ce qu’il veut dire</th></tr></thead>
        <tbody>
            <tr><td><code>created</code></td><td>Créée, pas encore ouverte par le client.</td></tr>
            <tr><td><code>opened</code></td><td>Le client a ouvert le formulaire.</td></tr>
            <tr><td><code>processing</code></td><td>Dossier envoyé (et payé) : le moteur l’analyse.</td></tr>
            <tr><td><code>approved</code></td><td>Tout concorde : la pièce, le visage, ce que le client a déclaré.</td></tr>
            <tr><td><code>rejected</code></td><td>Refusée : <code>reason</code> dit pourquoi (visages différents, nom ou numéro absents de la pièce, pièce expirée…).</td></tr>
            <tr><td><code>review</code></td><td>Le moteur n’a pas pu conclure (photo de la carte floue, gestes non contrôlés…) mais rien ne cloche dans ce qui est déclaré : à vous de trancher avec <code>checks</code> et <code>score</code>.</td></tr>
            <tr><td><code>expired</code></td><td>Jamais envoyée dans les 24 heures. Rien n’est payé.</td></tr>
        </tbody>
    </table>

    <h2 id="test">Le mode test</h2>
    <p>
        Avec <code>env=test</code>, rien n’est pris sur votre solde et le moteur ne tourne pas : le verdict est simulé
        tout de suite après l’envoi. <code>approved</code> par défaut ; mettez <b>REFUS</b> dans le nom pour obtenir
        <code>rejected</code>.
    </p>

    <h2 id="notes">À savoir</h2>
    <ul>
        <li>Pièces acceptées : carte d’identité (recto et verso), passeport, permis de conduire, valables encore au moins 3 mois.</li>
        <li>Le client doit avoir au moins {{ \App\Support\Kyc::AGE_MINIMUM }} ans : le formulaire ne va pas plus loin sinon.</li>
        <li>Un dossier ne s’envoie qu’une fois. Pour recommencer, créez une nouvelle vérification.</li>
        <li>Les photos de vos clients sont effacées {{ \App\Services\VerificationsApi::JOURS_PHOTOS }} jours après le verdict ; le résultat reste consultable.</li>
        <li>Ne concluez jamais depuis le navigateur : <code>onComplete</code> sert à votre écran, le verdict qui compte est celui reçu par votre serveur.</li>
    </ul>
</x-layouts.docs>
