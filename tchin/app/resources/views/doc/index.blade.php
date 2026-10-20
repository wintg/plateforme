@php
    $api = rtrim(config('tchin.url', 'https://tchin.tech'), '/').'/api/v1';

$auth = <<<'TXT'
curl -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
     -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
     -H "Accept: application/json" \
  https://tchin.tech/api/v1/methods
TXT;

$premier = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/payments \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
        "amount":       5000,
        "description":  "Commande CMD-1042",
        "env":          "test",
        "return_url":   "https://votre-site.com/merci",
        "callback_url": "https://votre-site.com/webhook/tchin"
      }'
TXT;

$reponse = <<<'TXT'
{
  "success": true,
  "token": "inv_9d3f7a21c4",
  "payment_url": "https://tchin.tech/pay/9d3f7a21c4",
  "env": "test"
}
TXT;

    $parcours = [
        ['Page de paiement', 'Avec redirection : vous créez le paiement, notre page propose Mobile Money et/ou crypto. Le plus rapide à intégrer.', 'doc.encaissement', 'Une requête'],
        ['Paiement direct', 'Sans redirection : votre propre écran, les moyens lus chez nous. Le client ne quitte jamais votre site.', 'doc.direct', 'Trois requêtes'],
        ['Payer en crypto', 'USDT, TRON, BNB, Solana : un montant exact et votre adresse, la commande passe toute seule.', 'doc.crypto', 'Crypto'],
        ['Abonnements', 'Un montant fixe prélevé tous les mois, trimestres, semestres ou années.', 'doc.abonnements', 'Récurrent'],
        ['Décaissement', 'Envoyer de l’argent vers un numéro Mobile Money depuis votre solde.', 'doc.retrait', 'Sortant'],
        ['Retraits en crypto', 'Envoyer de la crypto depuis votre solde crypto vers n’importe quelle adresse.', 'doc.retrait.crypto', 'Sortant'],
    ];
@endphp

<x-layouts.docs title="Introduction" lede="Démarrer">
    <h1>L'API Tchin</h1>
    <p>
        Encaissez et décaissez en <b>Mobile Money au Togo, au Bénin et au Burkina Faso</b>, et en
        <b>crypto</b> (USDT, TRON, BNB, Solana), depuis votre site ou votre application. Une seule
        intégration couvre tous les réseaux — vous n'avez pas à traiter avec chacun d'eux.
    </p>

    <a href="{{ route('doc.fonctionnement') }}" class="mt-6 block rounded-2xl border border-brand-300 bg-brand-100/60 p-5 no-underline transition-colors hover:border-brand-500">
        <div class="flex items-start justify-between gap-3">
            <p class="text-[1.02rem] text-ink">Commencez par comprendre le système</p>
            <span class="shrink-0 rounded-full bg-white px-2.5 py-0.5 text-[0.68rem]">5 minutes</span>
        </div>
        <p class="mt-1.5 text-sm leading-relaxed text-ink/60">
            Deux canaux par opérateur, un solde par pays qui se partage entre voisins, ce qui arrive quand
            un versement échoue. Six points qui évitent la quasi-totalité des mauvaises surprises.
        </p>
    </a>

    <h2 id="commencer">Trois étapes pour commencer</h2>
    <ol>
        <li>Créez une application dans votre espace Tchin, onglet <b>API</b>. Vous y choisissez ce que vos clients peuvent utiliser (Mobile Money, crypto, ou les deux) et qui paie les frais — des paiements et des retraits. Vous obtenez une paire de clés.</li>
        <li>Faites vos essais avec <code>"env": "test"</code> : le parcours est identique, aucun argent ne circule.</li>
        <li>Branchez votre webhook, vérifiez la signature, puis passez en <code>live</code>.</li>
    </ol>

    <h2 id="authentification">S'authentifier</h2>
    <p>
        Chaque appel porte vos deux clés en en-têtes. Elles vivent <b>sur votre serveur</b> : jamais dans
        une page web, jamais dans une application mobile, jamais dans un dépôt de code. Quiconque les
        possède peut encaisser et décaisser à votre place.
    </p>
    @include('doc._code', ['lang' => 'cURL', 'code' => $auth])

    <x-doc.try method="GET" path="/methods" title="Essayer avec vos clés" />

    <h2 id="parcours">Quel parcours choisir</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach ($parcours as [$titre, $texte, $route, $tag])
            <a href="{{ route($route) }}" class="block rounded-2xl border border-ink/10 bg-white p-4 transition-colors hover:border-brand-300">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[1.02rem]">{{ $titre }}</p>
                    <span class="shrink-0 rounded-full bg-brand-100 px-2.5 py-0.5 text-[0.68rem]">{{ $tag }}</span>
                </div>
                <p class="mt-1.5 text-sm leading-relaxed text-ink/55">{{ $texte }}</p>
            </a>
        @endforeach
    </div>

    <h2 id="premier-appel">Votre premier encaissement</h2>
    <p>
        Le chemin le plus court : vous créez le paiement, nous renvoyons une adresse, vous y envoyez
        votre client.
    </p>
    @include('doc._code', ['lang' => 'cURL', 'code' => $premier])
    @include('doc._code', ['lang' => 'Réponse', 'code' => $reponse])

    <x-doc.try
        method="POST"
        path="/payments"
        title="Essayer"
        :body='"{
  \"amount\": 5000,
  \"description\": \"Commande de démonstration\",
  \"env\": \"test\"
}"' />

    <h2 id="regles">Quatre règles qui évitent les ennuis</h2>
    <div class="mt-4 space-y-3">
        <div class="rounded-2xl border border-ink/10 bg-white p-4">
            <p class="text-sm text-ink">Ne livrez que sur un webhook signé</p>
            <p class="mt-1 text-sm leading-relaxed text-ink/55">
                La réponse à un appel dit « la demande est partie », pas « l'argent est arrivé ».
                Attendez <code>completed</code> et <a href="{{ route('doc.webhooks') }}">vérifiez la signature</a>.
            </p>
        </div>
        <div class="rounded-2xl border border-ink/10 bg-white p-4">
            <p class="text-sm text-ink">Traitez chaque token une seule fois</p>
            <p class="mt-1 text-sm leading-relaxed text-ink/55">
                Un webhook peut arriver en double. Le champ <code>token</code> est votre clé d'idempotence.
            </p>
        </div>
        <div class="rounded-2xl border border-ink/10 bg-white p-4">
            <p class="text-sm text-ink">Regardez le champ <code>mode</code></p>
            <p class="mt-1 text-sm leading-relaxed text-ink/55">
                Un webhook <code>test</code> ne doit rien déclencher de réel. C'est l'oubli le plus courant.
            </p>
        </div>
        <div class="rounded-2xl border border-ink/10 bg-white p-4">
            <p class="text-sm text-ink">Les montants sont des entiers, en FCFA</p>
            <p class="mt-1 text-sm leading-relaxed text-ink/55">
                Pas de décimales, pas d'espaces. <code>5000</code> vaut cinq mille francs. Seuls les
                montants <i>en crypto</i> (bloc <code>crypto</code>, retraits en crypto) sont décimaux.
            </p>
        </div>
    </div>

    <h2 id="limites">Limites et disponibilité</h2>
    <table>
        <thead><tr><th>Sujet</th><th>Valeur</th></tr></thead>
        <tbody>
            <tr><td>Base de l'API</td><td><code>{{ $api }}</code></td></tr>
            <tr><td>Débit autorisé</td><td>120 requêtes/minute par clé, 300/minute par adresse IP</td></tr>
            <tr><td>Devise</td><td>XOF (FCFA), montants entiers ; crypto en décimal</td></tr>
            <tr><td>Pays couverts</td><td>Togo, Bénin, Burkina Faso (<a href="{{ route('doc.methods') }}#transition">applications d'avant le 2 octobre 2026</a> : anciens pays jusqu'au {{ \App\Models\ApiApp::finTransition()->locale('fr')->isoFormat('Do MMMM YYYY') }})</td></tr>
            <tr><td>Cryptos</td><td>USDT (TRC-20), TRX, BNB (BNB Smart Chain), SOL</td></tr>
            <tr><td>Depuis un navigateur</td><td>Impossible — l'API n'accepte que nos propres origines. Appelez-la depuis votre serveur.</td></tr>
        </tbody>
    </table>
</x-layouts.docs>
