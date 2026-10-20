@php
$erreur = <<<'TXT'
{
  "success": false,
  "message": "Opérateur « mtn-ci » indisponible pour le pays TG."
}
TXT;

$validation = <<<'TXT'
{
  "message": "The amount field is required.",
  "errors": {
    "amount": ["The amount field is required."]
  }
}
TXT;

$statut = <<<'TXT'
{
  "success":  true,
  "token":    "9d3f7a21c4",
  "status":   "completed",
  "amount":   5000,
  "currency": "XOF",
  "env":      "live",
  "customer": { "name": "Awa Diop", "email": null, "phone": "90123456" }
}
TXT;

$php = <<<'TXT'
<?php
// Un client revient sur votre page « merci » : ne vous fiez pas à l'URL, demandez.
$d = appelTchin('GET', '/payments/'.$token.'/status');

switch ($d['status'] ?? 'pending') {
    case 'completed':
        // Le webhook a peut-être déjà fait le travail : restez idempotent.
        livrerUneSeuleFois($token);
        return vue('merci');

    case 'pending':
        return vue('paiement-en-cours');   // proposez d'actualiser dans 10 s

    case 'failed':
    case 'cancelled':
        return vue('paiement-echoue');     // proposez de réessayer
}
TXT;

    $statuts = [
        ['pending',   'En attente',  'La demande est partie, le client n’a pas encore validé. C’est l’état normal juste après un appel.', 'amber'],
        ['completed', 'Réussi',      'L’argent est arrivé. Votre solde est crédité. C’est le seul état sur lequel on livre.', 'green'],
        ['failed',    'Échoué',      'L’opérateur a refusé : solde insuffisant, code faux, numéro invalide.', 'red'],
        ['cancelled', 'Annulé',      'Le client a abandonné, ou le panier est resté sans suite plus de deux heures.', 'ink'],
    ];

    $codes = [
        ['200', 'Requête traitée. Regardez quand même le champ <code>success</code>.'],
        ['201', 'Créé — utilisé par les abonnements.'],
        ['400', 'Requête refusée : solde insuffisant, déboursement rejeté. Le message dit quoi.'],
        ['401', 'Clés absentes ou fausses. Vérifiez les deux en-têtes.'],
        ['402', 'Paiement refusé par l’opérateur.'],
        ['403', 'Compte suspendu.'],
        ['404', 'Ressource inconnue, ou qui ne vous appartient pas.'],
        ['422', 'Données invalides : champ manquant, opérateur hors du pays, moyen non éligible à l’abonnement.'],
        ['429', 'Trop de requêtes. Attendez et réessayez — 120 par minute et par clé.'],
        ['500', 'Panne de notre côté. Réessayez ; si cela dure, écrivez-nous.'],
    ];
@endphp

<x-layouts.docs title="Statuts & erreurs" lede="Aller plus loin">
    <h1>Statuts &amp; erreurs</h1>
    <p>
        Un paiement mobile money passe par plusieurs mains avant d'aboutir. Cette page dit ce que chaque
        état signifie, comment savoir où en est une transaction, et quoi faire quand ça se passe mal.
    </p>

    <h2 id="statuts">Les quatre statuts</h2>
    <div class="mt-4 space-y-2.5">
        @foreach ($statuts as [$code, $titre, $texte, $couleur])
            @php
                $puce = ['amber' => 'bg-amber-100 text-amber-700', 'green' => 'bg-green-100 text-green-700',
                         'red' => 'bg-red-100 text-red-600', 'ink' => 'bg-ink/10 text-ink/50'][$couleur];
            @endphp
            <div class="rounded-2xl border border-ink/10 bg-white p-4">
                <div class="flex items-center gap-2.5">
                    <span class="rounded-full px-2.5 py-0.5 text-[0.7rem] {{ $puce }}">{{ $code }}</span>
                    <p class="text-sm">{{ $titre }}</p>
                </div>
                <p class="mt-1.5 text-sm leading-relaxed text-ink/55">{{ $texte }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
        <p class="text-sm text-ink">
            Un statut peut changer plusieurs fois : <code>pending</code> puis <code>completed</code>,
            parfois <code>pending</code> puis <code>cancelled</code>. Traitez toujours l'information
            la plus récente, et ne livrez qu'une fois par <code>token</code>.
        </p>
    </div>

    <h2 id="verifier">Vérifier où en est une transaction</h2>
    <p>
        Le webhook reste la source de vérité, mais vous pouvez demander l'état à tout moment — c'est
        recommandé quand un client revient sur votre page de remerciement.
    </p>
    @include('doc._code', ['lang' => 'JSON', 'code' => $statut])
    <x-doc.try method="GET" path="/payments/REMPLACEZ_PAR_LE_TOKEN/status" title="Essayer" />
    @include('doc._code', ['lang' => 'PHP', 'code' => $php])

    <h2 id="rattrapage">Ce que nous vérifions pour vous</h2>
    <p>
        Les webhooks se perdent : votre serveur redémarre, le réseau coupe, un pare-feu bloque. Deux
        services tournent en permanence pour que rien ne reste en suspens.
    </p>
    <table>
        <thead><tr><th>Service</th><th>Cadence</th><th>Ce qu'il fait</th></tr></thead>
        <tbody>
            <tr>
                <td>Encaissements</td><td>5 minutes</td>
                <td>Interroge l'opérateur sur toutes les transactions en attente, met le statut à jour, crédite votre solde et <b>vous renvoie le webhook</b>.</td>
            </tr>
            <tr>
                <td>Déboursements</td><td>2 minutes</td>
                <td>Finalise ou rembourse votre solde selon le résultat réel, et vous notifie.</td>
            </tr>
        </tbody>
    </table>
    <p>
        Un panier jamais payé — page ouverte, rien validé — est clôturé au bout de deux heures et passe
        en <code>cancelled</code>. Vous n'avez donc jamais de transaction éternellement en attente.
    </p>

    <h2 id="http">Les codes HTTP</h2>
    <table>
        <thead><tr><th>Code</th><th>Signification</th></tr></thead>
        <tbody>
            @foreach ($codes as [$c, $t])
                <tr><td><code>{{ $c }}</code></td><td>{!! $t !!}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h3>Forme des erreurs</h3>
    @include('doc._code', ['lang' => 'JSON — erreur métier', 'code' => $erreur])
    @include('doc._code', ['lang' => 'JSON — 422, validation', 'code' => $validation])
    <p>
        Un <code>200</code> ne veut pas dire « ça a marché » : regardez toujours <code>success</code>.
        Le champ <code>message</code> est rédigé pour être montré à un humain — le vôtre, pas forcément
        votre client final.
    </p>

    <h2 id="reflexes">Les erreurs qu'on voit le plus</h2>
    <table>
        <thead><tr><th>Symptôme</th><th>Cause habituelle</th></tr></thead>
        <tbody>
            <tr><td>401 alors que les clés semblent bonnes</td><td>Espace ou retour à la ligne collé dans l'en-tête, ou clés de test utilisées en live.</td></tr>
            <tr><td>422 sur l'opérateur</td><td><code>operator</code> qui n'appartient pas au <code>country</code> envoyé.</td></tr>
            <tr><td>Le client dit avoir payé, vous n'avez rien reçu</td><td>Webhook non joignable en HTTPS, ou réponse autre que 200. Notre rattrapage le renverra.</td></tr>
            <tr><td>Commande livrée deux fois</td><td>Webhook reçu en double. Utilisez <code>token</code> comme clé d'idempotence.</td></tr>
            <tr><td>Livraison sur un paiement de test</td><td>Le champ <code>mode</code> n'est pas vérifié.</td></tr>
            <tr><td>429</td><td>Boucle d'interrogation trop rapide. Espacez à 5 secondes minimum.</td></tr>
        </tbody>
    </table>
</x-layouts.docs>
