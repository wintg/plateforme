@php
    // La liste est construite depuis la configuration réelle : elle ne peut pas
    // se désynchroniser de ce que le code accepte à la souscription.
    $pays = collect(config('operators.countries'))->keyBy('code');
    $grille = [];
    foreach (config('operators.methods') as $cc => $list) {
        $ok = $ko = [];
        foreach ($list as $m) {
            if (! ($m['active'] ?? false)) { continue; }
            $flow = $m['flow'] ?? 'push';
            $flow === 'push'
                ? $ok[] = $m
                : $ko[] = $m + ['raison' => $flow === 'otp' ? 'code USSD à composer' : 'validation dans une autre application'];
        }
        $grille[$cc] = ['nom' => $pays[$cc]['name'] ?? $cc, 'ok' => $ok, 'ko' => $ko];
    }
    $setup = (int) config('tchin.subscription_setup_fee', 10);

$creer = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/subscriptions \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
        "plan_name":      "Streamy Premium",
        "amount":         2000,
        "interval":       "monthly",
        "country":        "TG",
        "method":         "t-money-togo",
        "customer_phone": "90123456",
        "customer_name":  "Awa Diop",
        "customer_email": "awa@example.com",
        "external_ref":   "CLI-8842",
        "remind_email":   true,
        "callback_url":   "https://votre-site.com/webhook/tchin"
      }'
TXT;

$reponse = <<<'TXT'
{
  "success": true,
  "message": "Demande de confirmation envoyée au client. L’abonnement s’activera dès qu’il aura validé.",
  "subscription": {
    "reference":      "sub_9f2ad91c4e77b0c31a5d",
    "external_ref":   "CLI-8842",
    "plan":           "Streamy Premium",
    "amount":         2000,
    "interval":       "monthly",
    "interval_label": "Tous les mois",
    "status":         "pending",
    "currency":       "XOF",
    "customer":       { "name": "Awa Diop", "email": "awa@example.com", "phone": "90123456" },
    "method":         { "country": "TG", "operator": "t-money-togo" },
    "charges_count":  0,
    "next_charge_at": null,
    "mode":           "live"
  },
  "first_charge": {
    "amount":    2010,
    "setup_fee": 10,
    "note": "Les frais d’enregistrement vérifient le moyen de paiement. Ils ne sont pas remboursés."
  }
}
TXT;

$refus = <<<'TXT'
{
  "success": false,
  "message": "Ce moyen de paiement ne permet pas le prélèvement automatique : il exige la présence du client à chaque échéance.",
  "chargeable_methods": ["mtn-ci", "moov-ci"]
}
TXT;

$eligibles = <<<'TXT'
curl -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
     -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  "https://tchin.tech/api/v1/methods?for=subscription"
TXT;

$evenements = <<<'TXT'
{
  "event":         "subscription.charged",
  "reference":     "sub_9f2ad91c4e77b0c31a5d",
  "status":        "active",
  "amount":        2000,
  "currency":      "XOF",
  "mode":          "live",
  "timestamp":     1786000000,
  "signature":     "3f9c1e…",
  "subscription":  { "next_charge_at": "2026-10-14T09:00:00+00:00", "charges_count": 3, "...": "..." }
}
TXT;

$annuler = <<<'TXT'
curl -X POST https://tchin.tech/api/v1/subscriptions/sub_9f2ad91c4e77b0c31a5d/cancel \
  -H "TCHIN-PUBLIC-KEY: tchin_pk_xxxxxxxx" \
  -H "TCHIN-PRIVATE-KEY: tchin_sk_xxxxxxxx" \
  -d '{"reason":"Demande du client"}'
TXT;
@endphp

<x-layouts.docs title="Abonnements">
    <article class="doc">

        <h1>Abonnements récurrents</h1>
        <p>
            Vous encaissez un montant fixe tous les mois, tous les 3 mois, tous les 6 mois ou une fois par an,
            sans que votre client ait à refaire la démarche. Il valide une seule fois, à la souscription ;
            ensuite chaque échéance part toute seule et vous êtes prévenu du résultat.
        </p>

        {{-- ============ L'AVERTISSEMENT PRINCIPAL ============ --}}
        <div class="mt-6 rounded-2xl border border-brand-300 bg-brand-100/60 p-5">
            <p class="text-sm text-ink">
                <b>À lire avant d'intégrer.</b> En mobile money, un prélèvement automatique n'est possible
                qu'avec les opérateurs qui envoient une <b>demande de confirmation sur le téléphone</b>.
                Ceux qui exigent un code USSD composé par le client (Orange Money Burkina)
                ou un passage par une autre application réclament sa présence à chaque échéance :
                ils sont <b>refusés à la souscription</b>. Le tableau ci-dessous fait foi.
            </p>
        </div>

        {{-- ============ LA GRILLE PAR PAYS ============ --}}
        <h2 id="eligibilite">Moyens acceptés, pays par pays</h2>
        <p>
            Cette grille est la seule qui compte : l'API refuse tout moyen absent de la colonne de gauche.
            Elle est générée depuis notre configuration, elle ne peut donc pas être périmée.
        </p>

        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            @foreach ($grille as $cc => $g)
                <div class="overflow-hidden rounded-2xl border border-ink/10 bg-white">
                    {{-- Le pays en bandeau, puis un moyen par ligne : une seule
                         colonne à lire, la réponse est toujours à droite. --}}
                    <div class="flex items-center gap-2.5 border-b border-ink/10 bg-brand-50 px-4 py-2.5">
                        <img src="{{ asset('images/country/'.($pays[$cc]['flag'] ?? '')) }}" alt="" class="h-5 w-7 shrink-0 rounded object-cover">
                        <p class="text-sm">{{ $g['nom'] }}</p>
                        <span class="ml-auto text-xs text-ink/40">{{ $cc }}</span>
                    </div>

                    <ul class="divide-y divide-ink/5">
                        @foreach ($g['ok'] as $m)
                            <li class="flex items-center gap-3 px-4 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm">{{ $m['name'] }}</p>
                                    <code class="text-[11px]">{{ $m['code'] }}</code>
                                </div>
                                <span class="shrink-0 rounded-full bg-green-100 px-2.5 py-1 text-[11px] text-green-700">Accepté</span>
                            </li>
                        @endforeach

                        @foreach ($g['ko'] as $m)
                            <li class="flex items-center gap-3 bg-ink/[0.02] px-4 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm text-ink/45">{{ $m['name'] }}</p>
                                    <code class="text-[11px] text-ink/40">{{ $m['code'] }}</code>
                                    <p class="mt-0.5 text-[11px] leading-snug text-ink/40">{{ $m['raison'] }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-ink/[0.06] px-2.5 py-1 text-[11px] text-ink/45">Refusé</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <p class="mt-4">
            Vous pouvez aussi demander cette liste au moment d'afficher votre formulaire, pour ne proposer
            que des choix valides :
        </p>
        @include('doc._code', ['lang' => 'cURL', 'code' => $eligibles])
        <p>
            Chaque moyen renvoyé porte désormais <code>subscription_eligible</code>. Sans le paramètre
            <code>for=subscription</code>, l'endpoint <code>/methods</code> renvoie tous les moyens et vous
            filtrez vous-même sur ce champ.
        </p>

        {{-- ============ LE PREMIER PAIEMENT ============ --}}
        <h2 id="premier-paiement">Le premier paiement enregistre le moyen</h2>
        <p>
            Il n'existe pas de « jeton de carte » en mobile money. Ce que nous enregistrons, c'est le triplet
            <b>pays + opérateur + numéro</b>. Pour être sûrs qu'il répond vraiment, le tout premier paiement
            est majoré de <b>{{ $setup }} FCFA</b>. Le client paie donc <code>montant + {{ $setup }}</code> une seule fois,
            à la souscription ; toutes les échéances suivantes sont au montant exact.
        </p>
        <p>
            Ces {{ $setup }} FCFA couvrent la vérification et <b>ne sont pas remboursés</b> — aucun remboursement
            n'est géré sur les abonnements. Annoncez-le sur votre page de souscription.
        </p>

        {{-- ============ CRÉER ============ --}}
        <h2 id="creer">Créer un abonnement</h2>
        @include('doc._code', ['lang' => 'cURL', 'code' => $creer])

        <table>
            <thead><tr><th>Champ</th><th>Obligatoire</th><th>Détail</th></tr></thead>
            <tbody>
                <tr><td><code>plan_name</code></td><td>oui</td><td>Ce que voit le client dans l'email de rappel.</td></tr>
                <tr><td><code>amount</code></td><td>oui</td><td>Montant par échéance, en FCFA. Minimum 200.</td></tr>
                <tr><td><code>interval</code></td><td>oui</td><td><code>monthly</code>, <code>quarterly</code>, <code>biannual</code>, <code>yearly</code>.</td></tr>
                <tr><td><code>country</code> · <code>method</code></td><td>oui</td><td>Doivent figurer dans la grille ci-dessus.</td></tr>
                <tr><td><code>customer_phone</code></td><td>oui</td><td>Le numéro qui sera débité à chaque échéance.</td></tr>
                <tr><td><code>customer_email</code></td><td>non</td><td>Nécessaire si vous voulez le rappel avant échéance.</td></tr>
                <tr><td><code>external_ref</code></td><td>non</td><td>Votre propre identifiant, renvoyé tel quel partout.</td></tr>
                <tr><td><code>remind_email</code></td><td>non</td><td>Rappel au client 3 jours avant. Activé par défaut.</td></tr>
                <tr><td><code>fees_on_customer</code></td><td>non</td><td>Frais Tchin à la charge du client. Par défaut, réglage de l'application.</td></tr>
                <tr><td><code>callback_url</code></td><td>non</td><td>Où recevoir les événements. Par défaut, le webhook de l'application.</td></tr>
                <tr><td><code>env</code></td><td>non</td><td><code>test</code> ou <code>live</code>.</td></tr>
            </tbody>
        </table>

        <h3>Réponse — 201</h3>
        @include('doc._code', ['lang' => 'JSON', 'code' => $reponse])
        <p>
            L'abonnement naît en <code>pending</code>. Une demande de confirmation part sur le téléphone du client.
            Il valide avec son code secret : l'abonnement passe <code>active</code> et vous recevez
            <code>subscription.activated</code>.
        </p>

        <h3>Réponse — 422, moyen non éligible</h3>
        @include('doc._code', ['lang' => 'JSON', 'code' => $refus])

        <x-doc.try method="POST" path="/subscriptions" title="Essayer"
            :body='"{
  \"plan_name\": \"Abonnement de démonstration\",
  \"amount\": 500,
  \"interval\": \"monthly\",
  \"country\": \"TG\",
  \"method\": \"t-money-togo\",
  \"customer_phone\": \"90123456\",
  \"env\": \"test\"
}"' />

        {{-- ============ CYCLE DE VIE ============ --}}
        <h2 id="statuts">Le cycle de vie</h2>
        <table>
            <thead><tr><th>Statut</th><th>Ce que ça veut dire</th></tr></thead>
            <tbody>
                <tr><td><code>pending</code></td><td>Créé, en attente de la toute première validation du client.</td></tr>
                <tr><td><code>active</code></td><td>En cours. <code>next_charge_at</code> donne la prochaine échéance.</td></tr>
                <tr><td><code>past_due</code></td><td>Une échéance a échoué. Le client dispose de <b>3 jours</b> pour régulariser ; nous relançons une fois par jour.</td></tr>
                <tr><td><code>expired</code></td><td>Les 3 jours sont passés sans paiement. Plus aucune tentative.</td></tr>
                <tr><td><code>cancelled</code></td><td>Résilié par vous. La période déjà payée reste acquise au client.</td></tr>
            </tbody>
        </table>

        <h2 id="webhooks">Ce que vous recevez</h2>
        <p>
            Chaque événement part vers votre <code>callback_url</code>, <b>signé</b> comme les webhooks de
            paiement — voir la page <a href="{{ route('doc.webhooks') }}" class="text-brand-500 underline">Webhooks</a>
            pour la vérification de la signature. Vérifiez-la toujours : c'est elle qui prouve que l'appel vient de nous.
        </p>
        <table>
            <thead><tr><th>Événement</th><th>Quand</th></tr></thead>
            <tbody>
                <tr><td><code>subscription.activated</code></td><td>Le client a validé la souscription. C'est le feu vert pour ouvrir son accès.</td></tr>
                <tr><td><code>subscription.charged</code></td><td>Une échéance a été payée. Prolongez son accès.</td></tr>
                <tr><td><code>subscription.payment_failed</code></td><td>Échéance refusée. Le délai de grâce court ; ne coupez pas encore.</td></tr>
                <tr><td><code>subscription.expired</code></td><td>Délai de grâce dépassé. Coupez l'accès.</td></tr>
                <tr><td><code>subscription.cancelled</code></td><td>Résiliation. Coupez à la fin de la période payée.</td></tr>
                <tr><td><code>subscription.activation_failed</code></td><td>La toute première validation n'a jamais abouti.</td></tr>
            </tbody>
        </table>
        @include('doc._code', ['lang' => 'JSON — exemple d’événement', 'code' => $evenements])

        {{-- ============ RÉSILIER ============ --}}
        <h2 id="resilier">Résilier</h2>
        @include('doc._code', ['lang' => 'cURL', 'code' => $annuler])
        <p>
            La résiliation est immédiate : plus aucun prélèvement. <b>Aucun remboursement n'est effectué</b> —
            si le client a payé le mois en cours, il en garde le bénéfice jusqu'au terme. À vous de couper
            l'accès à la bonne date, que <code>next_charge_at</code> vous donnait avant la résiliation.
        </p>

        <h2 id="suivre">Suivre un abonnement</h2>
        <table>
            <thead><tr><th>Appel</th><th>Ce qu'il renvoie</th></tr></thead>
            <tbody>
                <tr><td><code>GET /subscriptions</code></td><td>Vos abonnements. Filtrable par <code>?status=active</code>.</td></tr>
                <tr><td><code>GET /subscriptions/{reference}</code></td><td>Le détail d'un abonnement.</td></tr>
                <tr><td><code>GET /subscriptions/{reference}/charges</code></td><td>L'historique des échéances, tentative par tentative.</td></tr>
                <tr><td><code>POST /subscriptions/{reference}/cancel</code></td><td>Résiliation.</td></tr>
            </tbody>
        </table>

        <x-doc.try method="GET" path="/subscriptions" title="Lister vos abonnements" />

        <h2 id="rappel">Le rappel avant échéance</h2>
        <p>
            Si <code>remind_email</code> est actif et que vous nous avez donné l'email du client, nous lui écrivons
            <b>3 jours avant</b> chaque prélèvement : le plan, le montant, la date et le numéro qui sera débité.
            Un débit qui tombe sans prévenir, c'est une réclamation — et souvent une résiliation.
        </p>
        <p>
            L'email renvoie le client vers vous pour toute résiliation : c'est chez vous qu'il s'est abonné,
            c'est chez vous qu'il arrête.
        </p>

        <h2 id="bon-a-savoir">Bon à savoir</h2>
        <ul>
            <li>Chaque échéance est un encaissement ordinaire : elle apparaît dans vos transactions et suit votre grille de frais habituelle.</li>
            <li>Un prélèvement n'est jamais instantané : nous envoyons la demande, le client valide. Attendez le webhook, ne présumez rien de la réponse à la création.</li>
            <li>Si le numéro du client change, résiliez et créez un nouvel abonnement : le moyen enregistré ne se modifie pas.</li>
            <li>En mode <code>test</code>, aucun argent ne circule et les webhooks portent <code>"mode": "test"</code>.</li>
        </ul>

    </article>
</x-layouts.docs>
