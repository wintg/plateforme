@php
    $wa     = config('tchin.contact.whatsapp', '22871230758');
    $waDisp = config('tchin.contact.whatsapp_display', '+228 71 23 07 58');
    $waUrl  = 'https://wa.me/'.$wa;
    $site   = rtrim(config('tchin.url', 'https://tchin.tech'), '/');
    $doc    = config('tchin.docs_url', 'https://doc.wintg.group');

    $envoi   = config('tchin.envoi', []);
    $tauxEnv = rtrim(rtrim(number_format(($envoi['frais'] ?? 0.06) * 100, 1, ',', ' '), '0'), ',');
    $minEnv  = number_format($envoi['min'] ?? 500, 0, ',', ' ');
    $maxEnv  = number_format($envoi['max'] ?? 100000, 0, ',', ' ');
    $jourEnv = $envoi['par_jour'] ?? 2;

    $maj     = config('tchin.legal.updated_at', 'septembre 2026');
    $version = config('tchin.legal.version', '2.0');

    /* Six chapitres plutôt qu'une liste plate de dix-huit points : on trouve
       ce qu'on cherche sans lire le sommaire en entier. */
    $chapitres = [
        ['Qui nous sommes', [
            ['editeur', 'Éditeur du service'],
            ['statut', 'Notre statut réglementaire'],
            ['definitions', 'Définitions'],
            ['acceptation', 'Objet et acceptation'],
        ]],
        ['Ce que nous proposons', [
            ['service', 'Le service en général'],
            ['encaissement', 'Encaissement et liens de paiement'],
            ['abonnements', 'Abonnements récurrents'],
            ['api', 'API, clés et webhooks'],
            ['transfert', 'Envoi d’argent entre réseaux'],
            ['parrainage', 'Parrainage'],
            ['avenir', 'Le coffre'],
        ]],
        ['Votre compte', [
            ['compte', 'Inscription et compte'],
            ['kyc', 'Vérification d’identité'],
            ['obligations', 'Vos obligations'],
            ['securite', 'Sécurité de votre compte'],
        ]],
        ['L’argent', [
            ['tarifs', 'Tarifs et commissions'],
            ['soldes', 'Soldes et règlements'],
            ['retraits', 'Retraits'],
            ['remboursements', 'Remboursements et litiges'],
            ['lbc', 'Lutte contre le blanchiment'],
        ]],
        ['Vos données', [
            ['donnees', 'Données que nous traitons'],
            ['partage', 'Avec qui nous les partageons'],
            ['conservation', 'Combien de temps'],
            ['droits', 'Vos droits'],
            ['cookies', 'Cookies'],
        ]],
        ['Le cadre', [
            ['responsabilite', 'Responsabilité'],
            ['disponibilite', 'Disponibilité du service'],
            ['interdits', 'Usages interdits'],
            ['suspension', 'Suspension et résiliation'],
            ['propriete', 'Propriété intellectuelle'],
            ['modifications', 'Modifications'],
            ['droit', 'Droit applicable'],
            ['contact', 'Nous écrire'],
        ]],
    ];

    $numero = 0;
@endphp

<x-layouts.public title="Informations légales"
    description="Conditions générales d'utilisation, statut réglementaire, tarifs, envoi d'argent, données personnelles et politique d'usage de la plateforme de paiement Tchin.">

<style>
    .lg-txt h2{font-size:1.3rem;letter-spacing:-.015em;margin-top:3rem;scroll-margin-top:6.5rem;color:#161616}
    .lg-txt h2:first-child{margin-top:0}
    .lg-txt h3{font-size:.98rem;font-weight:600;margin-top:1.6rem;color:#161616}
    .lg-txt p{margin-top:.75rem;font-size:.94rem;line-height:1.78;color:#43403d}
    .lg-txt ul{margin-top:.7rem;list-style:none;padding-left:0;font-size:.94rem;line-height:1.75;color:#43403d}
    .lg-txt li{margin-top:.45rem;padding-left:1.15rem;position:relative}
    .lg-txt li::before{content:"";position:absolute;left:.15rem;top:.72em;width:.3rem;height:.3rem;border-radius:99px;background:#F2A949}
    .lg-txt strong{color:#161616;font-weight:600}
    .lg-txt a.in{color:#E17A21;text-decoration:underline;text-underline-offset:3px}
    .lg-num{font-size:.7rem;letter-spacing:.16em;text-transform:uppercase;color:#E17A21;display:block;margin-bottom:.35rem}
    /* Encadré : ce qu'il ne faut surtout pas manquer dans un pavé de texte. */
    .lg-note{margin-top:1.1rem;border-radius:1.25rem;padding:1.05rem 1.3rem;font-size:.9rem;line-height:1.7}
    .lg-note p{margin-top:.45rem;font-size:.9rem;color:inherit}
    .lg-note p:first-child{margin-top:0}
    .lg-note.att{background:#FEF6E7;border:1px solid #F6DDB0;color:#7a5518}
    .lg-note.inf{background:#fff;border:1px solid rgba(20,20,20,.1);color:#43403d}
    .lg-tbl{margin-top:1rem;width:100%;border-collapse:collapse;font-size:.9rem}
    .lg-tbl th{text-align:left;font-weight:500;color:#8b8179;font-size:.78rem;padding:.55rem .9rem;border-bottom:1px solid rgba(20,20,20,.1)}
    .lg-tbl td{padding:.7rem .9rem;border-bottom:1px solid rgba(20,20,20,.06);color:#43403d}
    .lg-tbl tr:last-child td{border-bottom:0}
    @media print{
        .lg-hide{display:none!important}
        .lg-txt h2{margin-top:1.6rem;page-break-after:avoid}
        .lg-txt p,.lg-txt li{font-size:.82rem;line-height:1.5}
    }
</style>

{{-- ===================== EN-TÊTE ===================== --}}
<section class="border-b border-ink/10 bg-white">
    <div class="mx-auto max-w-6xl px-4 py-12 lg:px-6 lg:py-16">
        <p class="text-xs uppercase tracking-[0.25em] text-brand-500">Légal</p>
        <h1 class="mt-3 max-w-2xl text-3xl leading-tight tracking-tight sm:text-4xl">
            Conditions générales et informations légales
        </h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-ink/60">
            Tout ce qui régit votre utilisation de Tchin : ce que nous faisons, ce que nous ne faisons pas,
            ce que coûte le service, ce que deviennent vos données et ce qui se passe en cas de problème.
            Écrit pour être lu, pas seulement pour être accepté.
        </p>
        <div class="mt-6 flex flex-wrap items-center gap-2.5 text-xs">
            <span class="rounded-full bg-brand-50 px-3.5 py-1.5 text-ink/60">Version {{ $version }}</span>
            <span class="rounded-full bg-brand-50 px-3.5 py-1.5 text-ink/60">Mise à jour : {{ $maj }}</span>
            <button type="button" onclick="window.print()" class="lg-hide rounded-full border border-ink/15 px-3.5 py-1.5 text-ink/60 transition-colors hover:border-brand-500 hover:text-ink">
                Imprimer
            </button>
        </div>
    </div>
</section>

{{-- Le sommaire suit la lecture. Un simple calcul sur l'evenement de defilement
     plutot qu'un IntersectionObserver : celui-ci depend du rendu et ne se
     declenche pas dans un onglet en arriere-plan, ce qui laisserait le sommaire
     figé sans qu'on s'en apercoive. Ici la fonction est appelable et donc
     verifiable. --}}
<div class="mx-auto flex max-w-6xl gap-12 px-4 py-10 lg:px-6 lg:py-14"
     x-data="{
        actif: '',
        cibles: [],
        init() { this.cibles = [...document.querySelectorAll('.lg-txt h2[id]')]; this.suivre() },
        suivre() {
            // La section active est la derniere dont le titre est deja passe
            // sous la barre de navigation.
            let vu = this.cibles[0];
            for (const c of this.cibles) {
                if (c.getBoundingClientRect().top <= 120) vu = c; else break;
            }
            this.actif = vu ? vu.id : '';
        },
     }"
     x-on:scroll.window.passive="suivre()">

    {{-- ===================== SOMMAIRE ===================== --}}
    <aside class="lg-hide hidden w-64 shrink-0 lg:block">
        <nav class="sticky top-24 max-h-[calc(100vh-8rem)] space-y-5 overflow-y-auto pb-6 text-sm">
            @foreach ($chapitres as [$titre, $entrees])
                <div>
                    <p class="mb-1.5 px-3 text-[10px] uppercase tracking-[0.16em] text-ink/35">{{ $titre }}</p>
                    @foreach ($entrees as [$id, $libelle])
                        <a href="#{{ $id }}"
                           x-bind:class="actif === '{{ $id }}' ? 'bg-ink text-brand-50' : 'text-ink/60 hover:bg-white hover:text-ink'"
                           class="block rounded-xl px-3 py-1.5 transition-colors">{{ $libelle }}</a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <article class="lg-txt min-w-0 max-w-3xl flex-1">

        {{-- Sommaire replié sur téléphone : le pavé fait peur sans lui. --}}
        <details class="lg-hide mb-10 rounded-[1.5rem] border border-ink/10 bg-white p-5 lg:hidden">
            <summary class="cursor-pointer list-none text-sm">
                <span class="flex items-center justify-between gap-3">
                    Sommaire — {{ collect($chapitres)->sum(fn ($c) => count($c[1])) }} sections
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-ink/35"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </summary>
            <div class="mt-4 space-y-4">
                @foreach ($chapitres as [$titre, $entrees])
                    <div>
                        <p class="mb-1 text-[10px] uppercase tracking-[0.16em] text-ink/35">{{ $titre }}</p>
                        @foreach ($entrees as [$id, $libelle])
                            <a href="#{{ $id }}" class="block py-1 text-sm text-ink/65">{{ $libelle }}</a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </details>

        {{-- ============================================ QUI NOUS SOMMES --}}

        <h2 id="editeur"><span class="lg-num">Section {{ ++$numero }}</span>Éditeur du service</h2>
        <p>
            Le site <a class="in" href="{{ $site }}">{{ $site }}</a> et le service <strong>Tchin</strong> sont
            édités et exploités par l’entité identifiée ci-dessous. Tchin est une plateforme d’agrégation de
            paiements par Mobile Money destinée aux commerçants, entreprises, associations, indépendants et
            développeurs d’Afrique francophone.
        </p>
        <p>
            Les informations complètes relatives à l’identité de l’éditeur, à sa forme juridique et à son
            immatriculation peuvent être obtenues sur simple demande, via notre canal de contact officiel
            (voir <a class="in" href="#contact">Nous écrire</a>). L’hébergement technique est assuré par un
            prestataire d’infrastructure professionnel.
        </p>

        <h2 id="statut"><span class="lg-num">Section {{ ++$numero }}</span>Notre statut réglementaire</h2>
        <p>
            Ce point est important et nous préférons l’écrire clairement plutôt que de le laisser dans le flou.
        </p>
        <p>
            <strong>Tchin n’est pas une banque et n’est pas un établissement de monnaie électronique.</strong>
            Nous ne recevons pas de dépôts du public, nous n’émettons pas de monnaie électronique et nous ne
            détenons pas de licence bancaire.
        </p>
        <p>
            Tchin est un <strong>intermédiaire technique</strong>. Nous fournissons une interface, une API et des
            outils de gestion qui s’appuient sur des <strong>partenaires de paiement agréés</strong> et sur les
            opérateurs de Mobile Money. Les fonds transitent par les comptes de ces partenaires, sous leur propre
            cadre réglementaire. Ce que nous facturons est un service technique et un service d’intermédiation.
        </p>
        <div class="lg-note att">
            <p><strong>Ce que cela implique pour vous.</strong> Les sommes visibles dans votre tableau de bord
            représentent une créance sur les fonds détenus chez nos partenaires de paiement, et non un dépôt
            bancaire. Elles ne bénéficient d’aucun mécanisme de garantie des dépôts.</p>
        </div>
        <p>
            Toute évolution de ce statut sera subordonnée à l’obtention des autorisations requises et fera
            l’objet d’une mise à jour des présentes conditions. Le coffre est présenté à la section
            <a class="in" href="#avenir">Le coffre</a>.
        </p>

        <h2 id="definitions"><span class="lg-num">Section {{ ++$numero }}</span>Définitions</h2>
        <p>Dans les présentes conditions :</p>
        <ul>
            <li><strong>Tchin</strong>, « nous » : l’éditeur du service décrit à la section 1.</li>
            <li><strong>Service</strong> : le site, l’espace marchand, l’API, la documentation et l’ensemble des fonctionnalités mises à disposition.</li>
            <li><strong>Marchand</strong>, « vous » : toute personne physique ou morale disposant d’un compte Tchin.</li>
            <li><strong>Visiteur</strong> : toute personne utilisant une fonctionnalité publique sans compte, notamment l’envoi d’argent.</li>
            <li><strong>Payeur</strong> : la personne qui règle un montant à un marchand via Tchin.</li>
            <li><strong>Encaissement</strong> : opération par laquelle un payeur transfère des fonds vers un marchand.</li>
            <li><strong>Décaissement</strong> ou <strong>retrait</strong> : opération par laquelle des fonds quittent la plateforme vers un compte Mobile Money.</li>
            <li><strong>Solde</strong> : le montant disponible sur votre compte, ventilé par pays.</li>
            <li><strong>Environnement de test</strong> ou « sandbox » : environnement de simulation où aucun mouvement d’argent réel n’a lieu.</li>
            <li><strong>Partenaire de paiement</strong> : l’établissement agréé qui exécute effectivement les mouvements de fonds.</li>
        </ul>

        <h2 id="acceptation"><span class="lg-num">Section {{ ++$numero }}</span>Objet et acceptation</h2>
        <p>
            Les présentes conditions définissent les règles d’accès et d’utilisation du service. Elles s’imposent
            à toute personne qui crée un compte, utilise l’API, ou emploie une fonctionnalité publique du site.
        </p>
        <p>
            En créant un compte ou en utilisant le service, vous déclarez : avoir la capacité juridique de vous
            engager ; agir pour un usage licite ; et, si vous agissez au nom d’une personne morale, disposer du
            pouvoir de l’engager. L’utilisation du service vaut acceptation pleine et entière des présentes
            conditions.
        </p>

        {{-- ============================================ LE SERVICE --}}

        <h2 id="service"><span class="lg-num">Section {{ ++$numero }}</span>Le service en général</h2>
        <p>Tchin réunit, derrière une intégration unique, plusieurs moyens d’encaisser et de reverser de l’argent :</p>
        <ul>
            <li>l’encaissement par Mobile Money dans sept pays d’Afrique francophone ;</li>
            <li>les liens et pages de paiement hébergés ;</li>
            <li>les abonnements et prélèvements récurrents ;</li>
            <li>une API et des webhooks pour les intégrations sur mesure ;</li>
            <li>le décaissement vers un numéro Mobile Money ;</li>
            <li>l’envoi d’argent public, sans compte, d’un réseau vers un autre ;</li>
            <li>un programme de parrainage.</li>
        </ul>
        <p>
            La disponibilité d’un moyen de paiement dépend de l’opérateur concerné et peut varier dans le temps,
            sans que cela constitue un manquement de notre part.
        </p>

        <h2 id="encaissement"><span class="lg-num">Section {{ ++$numero }}</span>Encaissement et liens de paiement</h2>
        <p>
            Un encaissement est initié par le payeur et validé sur son téléphone auprès de son opérateur. Un
            paiement n’est réputé acquis qu’une fois confirmé par le partenaire de paiement : ni l’affichage
            d’une page de confirmation, ni un message reçu par le payeur ne valent preuve d’encaissement tant
            que cette confirmation n’a pas eu lieu.
        </p>
        <p>
            Vous êtes seul responsable du contenu de vos liens et pages de paiement : intitulé, description,
            montant, images. Ce contenu vous engage vis-à-vis de vos clients, et il doit décrire fidèlement ce
            qui est vendu.
        </p>
        <p>
            L’environnement de test permet de simuler des paiements sans mouvement réel. Les données de test
            n’ont aucune valeur comptable et peuvent être supprimées à tout moment.
        </p>

        <h2 id="abonnements"><span class="lg-num">Section {{ ++$numero }}</span>Abonnements récurrents</h2>
        <p>
            Les abonnements permettent de prélever un client à intervalle régulier. Leur mise en place suppose
            le <strong>consentement préalable et explicite du client</strong> quant au montant, à la périodicité
            et à la nature de ce qui est facturé. Ce consentement, vous devez pouvoir en apporter la preuve.
        </p>
        <p>
            Un premier prélèvement peut inclure une somme symbolique destinée à vérifier que le numéro et
            l’opérateur répondent réellement. Cette somme n’est pas remboursée.
        </p>
        <p>
            Un prélèvement peut échouer pour des raisons indépendantes de nous : solde insuffisant, ligne
            suspendue, indisponibilité de l’opérateur. Nous ne garantissons aucun taux de réussite.
        </p>

        <h2 id="api"><span class="lg-num">Section {{ ++$numero }}</span>API, clés et webhooks</h2>
        <p>
            L’API est documentée sur <a class="in" href="{{ $doc }}" target="_blank" rel="noopener">{{ str_replace('https://', '', $doc) }}</a>.
            Son utilisation implique le respect des règles suivantes :
        </p>
        <ul>
            <li>votre <strong>clé secrète ne doit jamais</strong> être exposée côté navigateur, dans une application mobile, ni dans un dépôt de code public ;</li>
            <li>vous devez vérifier la signature des webhooks avant d’en tenir compte ;</li>
            <li>vous devez traiter les webhooks de façon idempotente : une même notification peut vous parvenir plusieurs fois ;</li>
            <li>vous ne devez pas soumettre le service à une charge anormale ; nous pouvons limiter le débit ou suspendre une clé abusive.</li>
        </ul>
        <p>
            Toute opération effectuée avec vos clés est réputée effectuée par vous. Une clé compromise doit être
            révoquée immédiatement depuis votre espace ; les conséquences d’une divulgation vous incombent.
        </p>
        <p>
            Nous pouvons faire évoluer l’API. Les changements de rupture sont annoncés dans la documentation avec
            un délai raisonnable, sauf lorsqu’une correction de sécurité impose d’agir sans délai.
        </p>

        <h2 id="transfert"><span class="lg-num">Section {{ ++$numero }}</span>Envoi d’argent entre réseaux</h2>
        <p>
            Le service d’envoi d’argent, accessible publiquement à l’adresse <a class="in" href="{{ $site }}/envoi">{{ str_replace('https://', '', $site) }}/envoi</a>,
            permet d’envoyer une somme d’un compte Mobile Money vers un autre, sans créer de compte Tchin.
            L’opération se déroule en deux temps : nous encaissons chez l’expéditeur, puis nous versons au
            destinataire dès l’encaissement confirmé.
        </p>
        <table class="lg-tbl">
            <tr><th style="width:38%">Frais</th><td>{{ $tauxEnv }} % du montant envoyé, annoncés avant validation</td></tr>
            <tr><th>Montant minimum</th><td>{{ $minEnv }} FCFA</td></tr>
            <tr><th>Montant maximum</th><td>{{ $maxEnv }} FCFA par envoi</td></tr>
            <tr><th>Fréquence</th><td>{{ $jourEnv }} envois par jour et par numéro expéditeur</td></tr>
            <tr><th>Zones</th><td>Les envois entre le Cameroun (XAF) et les autres pays (XOF) ne sont pas possibles</td></tr>
        </table>
        <div class="lg-note att">
            <p><strong>Un envoi ne peut pas être annulé.</strong> Une fois le versement exécuté, les fonds sont
            chez le destinataire et nous n’avons aucun moyen de les reprendre.</p>
            <p><strong>Le numéro du destinataire relève de votre seule responsabilité.</strong> Vérifiez-le avant
            de valider : un envoi vers un numéro erroné mais valide sera exécuté normalement et ne donnera lieu
            à aucun remboursement.</p>
        </div>
        <p>
            Les plafonds ci-dessus sont des mesures de prévention de la fraude. Nous pouvons les ajuster, refuser
            une opération, ou demander des justificatifs, sans avoir à motiver notre décision lorsque la
            réglementation applicable nous l’impose.
        </p>
        <p>
            Si l’encaissement aboutit mais que le versement échoue, la somme reçue vous est restituée. Le
            délai dépend de nos partenaires et des opérateurs concernés. Conservez la référence de l’opération :
            elle est indispensable à tout traitement.
        </p>

        <h2 id="parrainage"><span class="lg-num">Section {{ ++$numero }}</span>Parrainage</h2>
        <p>
            Le programme de parrainage rémunère l’apport de nouveaux marchands actifs. La commission se calcule
            sur la marge réellement encaissée par Tchin sur les opérations du filleul, selon les modalités
            publiées sur la page dédiée.
        </p>
        <p>
            Sont exclus, sans que la liste soit limitative : les comptes créés par le parrain lui-même ou par un
            proche agissant pour son compte, les comptes multiples d’une même personne, les opérations circulaires
            sans objet commercial réel, et toute manœuvre visant à générer des commissions artificielles. Le cas
            échéant, les commissions concernées sont annulées, y compris après versement.
        </p>

        <h2 id="avenir"><span class="lg-num">Section {{ ++$numero }}</span>Le coffre</h2>
        <p>
            Le coffre permet de mettre de l’argent de côté par des dépôts Mobile Money réguliers, bloqués jusqu’à
            une date choisie. Il est régi par le <strong>contrat du coffre</strong>, signé dans l’application avant
            le premier coffre, qui en fixe les conditions : dépôts, blocage, ouverture et frais.
        </p>
        <div class="lg-note att">
            <p>Les sommes placées au coffre ne produisent <strong>aucun intérêt</strong>. Comme les soldes, elles
            représentent une créance sur les fonds détenus chez nos partenaires de paiement, et non un dépôt bancaire.
            Elles sont <strong>indisponibles jusqu’à la date d’ouverture</strong> choisie.</p>
        </div>

        {{-- ============================================ VOTRE COMPTE --}}

        <h2 id="compte"><span class="lg-num">Section {{ ++$numero }}</span>Inscription et compte</h2>
        <p>
            L’ouverture d’un compte suppose des informations exactes, complètes et tenues à jour. Un compte est
            personnel : il ne peut être ni partagé, ni cédé, ni mis à disposition d’un tiers. Une même personne
            ne peut détenir plusieurs comptes sans notre accord écrit.
        </p>
        <p>
            Nous pouvons refuser une inscription, sans avoir à la motiver, notamment lorsque les informations
            fournies sont incohérentes ou que l’activité déclarée relève des usages interdits.
        </p>

        <h2 id="kyc"><span class="lg-num">Section {{ ++$numero }}</span>Vérification d’identité</h2>
        <p>
            Encaisser réellement suppose une vérification d’identité aboutie. Cette exigence n’est pas un choix
            commercial : elle découle des obligations de connaissance du client applicables aux services de
            paiement.
        </p>
        <p>Nous pouvons demander, selon les cas :</p>
        <ul>
            <li>une pièce d’identité officielle en cours de validité ;</li>
            <li>un justificatif d’activité ou d’immatriculation ;</li>
            <li>un justificatif de domicile ou de siège ;</li>
            <li>l’identité des bénéficiaires effectifs, pour une personne morale ;</li>
            <li>tout élément permettant de comprendre l’origine des fonds ou la nature de l’activité.</li>
        </ul>
        <p>
            Une vérification peut être refusée ou révisée à tout moment. Un dossier incomplet, expiré ou
            contradictoire entraîne la suspension des encaissements jusqu’à régularisation.
        </p>

        <h2 id="obligations"><span class="lg-num">Section {{ ++$numero }}</span>Vos obligations</h2>
        <ul>
            <li>Exercer une activité licite et conforme au droit applicable dans votre pays.</li>
            <li>Décrire fidèlement à vos clients ce que vous vendez, à quel prix, et dans quels délais.</li>
            <li>Assurer vous-même le service après-vente : nous ne sommes ni vendeur, ni garant de vos ventes.</li>
            <li>Ne pas utiliser le service pour encaisser au bénéfice d’un tiers non déclaré.</li>
            <li>Répondre à nos demandes de justification dans un délai raisonnable.</li>
            <li>Respecter la réglementation applicable aux données de vos propres clients.</li>
            <li>Nous informer sans délai de tout changement significatif de votre activité.</li>
        </ul>

        <h2 id="securite"><span class="lg-num">Section {{ ++$numero }}</span>Sécurité de votre compte</h2>
        <p>
            L’accès à votre compte est protégé par un code à usage unique envoyé à votre adresse email. Vous êtes
            responsable de la sécurité de cette adresse : quiconque y accède peut accéder à votre compte.
        </p>
        <p>
            Ne communiquez jamais un code de connexion, y compris à une personne se présentant comme un membre de
            notre équipe. <strong>Nous ne demandons jamais votre code.</strong> Signalez-nous immédiatement toute
            activité suspecte.
        </p>
        <p>
            De notre côté, les échanges sont chiffrés en transit, les secrets sont stockés chiffrés, et les accès
            aux données de production sont restreints et journalisés. Aucun système n’étant infaillible, nous ne
            garantissons pas une sécurité absolue.
        </p>

        {{-- ============================================ L'ARGENT --}}

        <h2 id="tarifs"><span class="lg-num">Section {{ ++$numero }}</span>Tarifs et commissions</h2>
        <p>
            Les tarifs en vigueur sont publiés sur la <a class="in" href="{{ route('tarifs') }}">page Tarifs</a> et
            font partie intégrante des présentes conditions. Ils varient selon le pays, le moyen de paiement et le
            volume mensuel.
        </p>
        <p>
            Les commissions sont prélevées au moment de l’opération. Sauf mention contraire, elles sont dues même
            lorsque l’opération est ultérieurement contestée par le payeur. Nous pouvons modifier les tarifs ;
            toute hausse est annoncée avant son entrée en vigueur et ne s’applique jamais rétroactivement.
        </p>

        <h2 id="soldes"><span class="lg-num">Section {{ ++$numero }}</span>Soldes et règlements</h2>
        <p>
            Votre solde est tenu <strong>par pays</strong>, car les fonds sont détenus chez nos partenaires dans
            chacun des pays concernés. Un transfert entre soldes de pays différents est possible, dans les
            limites décrites sur votre espace, et peut donner lieu à des frais.
        </p>
        <p>
            Les montants affichés sont indicatifs jusqu’à leur rapprochement définitif avec nos partenaires. En
            cas d’écart, ce rapprochement fait foi. Nous pouvons procéder à des ajustements pour corriger une
            erreur technique, un double crédit ou une opération contestée, et vous en informons.
        </p>

        <h2 id="retraits"><span class="lg-num">Section {{ ++$numero }}</span>Retraits</h2>
        <p>
            Un retrait transfère tout ou partie de votre solde vers un numéro Mobile Money. Il suppose une
            vérification d’identité aboutie et un solde suffisant sur le pays concerné, frais compris.
        </p>
        <p>
            Le numéro de destination est saisi par vous et sous votre responsabilité. Les délais dépendent des
            opérateurs. Un retrait peut être différé le temps d’un contrôle, notamment lorsque son montant ou sa
            fréquence s’écarte de votre activité habituelle.
        </p>

        <h2 id="remboursements"><span class="lg-num">Section {{ ++$numero }}</span>Remboursements et litiges</h2>
        <p>
            Le remboursement d’un client relève de votre relation commerciale avec lui : c’est à vous de le
            traiter, selon vos propres conditions de vente. Tchin n’est pas partie au contrat qui vous lie à vos
            clients et n’arbitre pas vos litiges commerciaux.
        </p>
        <p>
            En cas de contestation d’un paiement, nous pouvons geler la somme correspondante le temps de
            l’instruction et vous demander tout élément utile : preuve de livraison, échanges avec le client,
            conditions de vente acceptées.
        </p>
        <h3>Nous adresser une réclamation</h3>
        <p>
            Toute réclamation s’adresse à notre canal de contact officiel, accompagnée de la référence de
            l’opération. Nous accusons réception et traitons les réclamations dans un délai raisonnable au regard
            de leur complexité. À défaut d’accord amiable, la section <a class="in" href="#droit">Droit applicable</a> s’applique.
        </p>

        <h2 id="lbc"><span class="lg-num">Section {{ ++$numero }}</span>Lutte contre le blanchiment</h2>
        <p>
            Nous sommes tenus, directement ou par l’intermédiaire de nos partenaires agréés, à des obligations de
            vigilance en matière de lutte contre le blanchiment de capitaux et le financement du terrorisme.
        </p>
        <p>À ce titre, nous pouvons :</p>
        <ul>
            <li>demander des justificatifs sur l’origine ou la destination des fonds ;</li>
            <li>plafonner, différer ou refuser une opération ;</li>
            <li>geler un solde le temps d’une vérification ;</li>
            <li>clôturer un compte ;</li>
            <li>signaler une opération aux autorités compétentes.</li>
        </ul>
        <div class="lg-note att">
            <p>Lorsque la loi l’impose, nous ne pouvons pas vous informer d’un signalement ni de ses motifs. Ce
            silence n’est pas un manque de considération : il nous est imposé.</p>
        </div>

        {{-- ============================================ VOS DONNÉES --}}

        <h2 id="donnees"><span class="lg-num">Section {{ ++$numero }}</span>Données que nous traitons</h2>
        <p>Nous traitons les données strictement nécessaires au fonctionnement du service :</p>
        <table class="lg-tbl">
            <thead><tr><th style="width:34%">Catégorie</th><th>Pourquoi</th></tr></thead>
            <tbody>
                <tr><td>Identité et coordonnées</td><td>Créer et tenir votre compte, vous contacter</td></tr>
                <tr><td>Pièces de vérification</td><td>Satisfaire nos obligations de connaissance du client</td></tr>
                <tr><td>Données d’opération</td><td>Exécuter les paiements, tenir les soldes, produire vos relevés</td></tr>
                <tr><td>Coordonnées des payeurs</td><td>Exécuter le paiement et permettre son suivi</td></tr>
                <tr><td>Données techniques</td><td>Sécurité, prévention de la fraude, diagnostic d’incident</td></tr>
            </tbody>
        </table>
        <p>
            Ces traitements reposent selon les cas sur l’exécution du contrat qui nous lie, sur nos obligations
            légales, ou sur notre intérêt légitime à sécuriser le service. Nous ne vendons aucune donnée.
        </p>

        <h2 id="partage"><span class="lg-num">Section {{ ++$numero }}</span>Avec qui nous les partageons</h2>
        <p>Vos données ne sont communiquées qu’à ceux qui en ont besoin pour que le service fonctionne :</p>
        <ul>
            <li>nos <strong>partenaires de paiement agréés</strong>, qui exécutent les mouvements de fonds ;</li>
            <li>les <strong>opérateurs de Mobile Money</strong> concernés par une opération ;</li>
            <li>nos prestataires techniques (hébergement, envoi d’emails), tenus à la confidentialité ;</li>
            <li>les <strong>autorités compétentes</strong>, sur réquisition ou en exécution d’une obligation légale.</li>
        </ul>
        <p>
            Certains de ces prestataires peuvent être établis hors de votre pays. Nous veillons à ce que les
            transferts s’accompagnent de garanties appropriées.
        </p>

        <h2 id="conservation"><span class="lg-num">Section {{ ++$numero }}</span>Combien de temps</h2>
        <p>
            Les données de compte sont conservées pendant toute la durée de la relation, puis archivées le temps
            nécessaire à nos obligations légales — notamment les durées de conservation applicables aux données
            de vérification d’identité et aux pièces comptables, qui peuvent atteindre plusieurs années après la
            clôture.
        </p>
        <p>
            Les données techniques et journaux de sécurité sont conservés sur une durée courte, suffisante pour
            détecter et instruire un incident.
        </p>

        <h2 id="droits"><span class="lg-num">Section {{ ++$numero }}</span>Vos droits</h2>
        <p>
            Vous disposez d’un droit d’accès, de rectification, d’effacement, de limitation et d’opposition sur
            vos données, ainsi que du droit d’en demander une copie. Ces droits s’exercent auprès de notre canal
            de contact officiel.
        </p>
        <p>
            Certaines demandes ne peuvent aboutir : nous ne pouvons pas effacer des données que la loi nous
            oblige à conserver, notamment les pièces de vérification d’identité et l’historique des opérations.
            Nous vous expliquons alors précisément ce qui est possible et ce qui ne l’est pas.
        </p>

        <h2 id="cookies"><span class="lg-num">Section {{ ++$numero }}</span>Cookies</h2>
        <p>
            Nous utilisons le strict nécessaire : un cookie de session pour vous maintenir connecté et un jeton
            de sécurité qui protège les formulaires contre les soumissions frauduleuses. Ces cookies sont
            indispensables au fonctionnement du site et ne servent à aucun profilage.
        </p>
        <p>
            Nous n’utilisons pas de cookie publicitaire, ni de traceur tiers à des fins de ciblage. Le blocage
            des cookies essentiels empêche la connexion au service.
        </p>

        {{-- ============================================ LE CADRE --}}

        <h2 id="responsabilite"><span class="lg-num">Section {{ ++$numero }}</span>Responsabilité</h2>
        <p>
            Nous fournissons un service technique avec le soin qu’on est en droit d’attendre d’un professionnel.
            Notre responsabilité s’apprécie au regard d’une obligation de moyens.
        </p>
        <p>Nous ne répondons pas :</p>
        <ul>
            <li>des défaillances des opérateurs de Mobile Money ou des réseaux de télécommunication ;</li>
            <li>d’une erreur de saisie de votre part, notamment un numéro de destinataire erroné ;</li>
            <li>des conséquences d’une clé API divulguée par vous ;</li>
            <li>de vos litiges commerciaux avec vos clients ;</li>
            <li>des pertes indirectes : manque à gagner, perte de clientèle, atteinte à l’image.</li>
        </ul>
        <p>
            En tout état de cause et dans la limite permise par la loi, notre responsabilité est plafonnée au
            montant des commissions que vous nous avez versées au cours des trois mois précédant le fait
            générateur.
        </p>
        <h3>Force majeure</h3>
        <p>
            Aucune des parties ne répond d’un manquement causé par un événement échappant à son contrôle
            raisonnable : catastrophe, coupure prolongée d’électricité ou de réseau, décision d’autorité,
            défaillance majeure d’un opérateur ou d’un partenaire.
        </p>

        <h2 id="disponibilite"><span class="lg-num">Section {{ ++$numero }}</span>Disponibilité du service</h2>
        <p>
            Nous visons une disponibilité continue sans nous y engager contractuellement. Le service peut être
            interrompu pour maintenance, mise à jour, ou en raison d’un incident chez un tiers dont nous dépendons.
        </p>
        <p>
            Nous nous efforçons d’annoncer les interruptions programmées et de rétablir le service au plus vite en
            cas d’incident. Une interruption n’ouvre droit à aucune indemnité, sauf disposition légale contraire.
        </p>

        <h2 id="interdits"><span class="lg-num">Section {{ ++$numero }}</span>Usages interdits</h2>
        <p>Il est interdit d’utiliser Tchin, directement ou indirectement, pour :</p>
        <ul>
            <li>toute activité illicite au regard du droit applicable ;</li>
            <li>le blanchiment de capitaux ou le financement du terrorisme ;</li>
            <li>l’escroquerie, l’hameçonnage, la vente de biens ou services inexistants ;</li>
            <li>les systèmes pyramidaux, ventes à la boule de neige et promesses de rendement garanti ;</li>
            <li>la vente de stupéfiants, d’armes, de biens contrefaits ou volés ;</li>
            <li>la traite des êtres humains et toute forme d’exploitation ;</li>
            <li>la pédopornographie et tout contenu sexuel impliquant des mineurs ;</li>
            <li>les jeux d’argent non autorisés dans le pays concerné ;</li>
            <li>l’encaissement pour le compte d’un tiers non déclaré ;</li>
            <li>le contournement délibéré des plafonds ou des contrôles de la plateforme.</li>
        </ul>
        <p>Cette liste n’est pas exhaustive.</p>
        <div class="lg-note att">
            <p><strong>Conséquences.</strong> Un tel usage entraîne le blocage immédiat du compte et le gel des
            sommes concernées le temps de l’instruction. Selon les cas, les fonds peuvent être restitués à leurs
            légitimes propriétaires, remis aux autorités compétentes, ou conservés dans l’attente d’une décision
            de celles-ci. Les commissions déjà perçues restent acquises.</p>
        </div>

        <h2 id="suspension"><span class="lg-num">Section {{ ++$numero }}</span>Suspension et résiliation</h2>
        <p>Nous pouvons suspendre ou clôturer un compte, notamment en cas de :</p>
        <ul>
            <li>manquement aux présentes conditions ;</li>
            <li>vérification d’identité non aboutie ou devenue caduque ;</li>
            <li>soupçon sérieux de fraude ou d’activité interdite ;</li>
            <li>demande d’une autorité compétente ou d’un partenaire de paiement ;</li>
            <li>taux anormal de contestations ou de réclamations.</li>
        </ul>
        <p>
            Sauf lorsque la loi ou l’urgence l’interdit, nous vous informons et vous laissons la possibilité de
            régulariser. Vous pouvez de votre côté clôturer votre compte à tout moment, sous réserve d’un solde
            nul et de l’absence d’opération en cours.
        </p>
        <p>
            La clôture n’efface ni les obligations nées avant elle, ni les données que nous devons conserver.
        </p>

        <h2 id="propriete"><span class="lg-num">Section {{ ++$numero }}</span>Propriété intellectuelle</h2>
        <p>
            La marque Tchin, le logo, l’interface, la documentation, le code et l’ensemble des éléments du service
            sont protégés et demeurent notre propriété exclusive. Votre compte vous confère un droit d’usage
            personnel, non exclusif et non cessible, limité à la durée de la relation.
        </p>
        <p>
            Sont notamment interdits la copie, la décompilation, la revente, la mise à disposition de
            l’infrastructure à un tiers sous une autre marque, ainsi que l’extraction systématique des contenus.
            Les marques des opérateurs et partenaires citées appartiennent à leurs titulaires respectifs.
        </p>

        <h2 id="modifications"><span class="lg-num">Section {{ ++$numero }}</span>Modifications</h2>
        <p>
            Nous pouvons modifier les présentes conditions pour refléter une évolution légale, technique ou
            commerciale. La version en vigueur est celle publiée sur cette page, avec sa date de mise à jour et
            son numéro de version.
        </p>
        <p>
            Les modifications substantielles vous sont signalées par un moyen raisonnable. La poursuite de
            l’utilisation du service après leur publication vaut acceptation. Si elles ne vous conviennent pas,
            il vous appartient de cesser d’utiliser le service et de clôturer votre compte.
        </p>

        <h2 id="droit"><span class="lg-num">Section {{ ++$numero }}</span>Droit applicable</h2>
        <p>
            Les présentes conditions sont régies par le droit applicable au lieu d’établissement de l’éditeur,
            complété le cas échéant par les textes communautaires en vigueur dans les espaces UEMOA, CEMAC et
            OHADA.
        </p>
        <p>
            Les parties s’efforceront de résoudre amiablement tout différend. À défaut d’accord dans un délai
            raisonnable, le litige sera porté devant les juridictions compétentes du lieu d’établissement de
            l’éditeur. Si une clause des présentes était jugée non valable, les autres resteraient applicables.
        </p>

        <h2 id="contact"><span class="lg-num">Section {{ ++$numero }}</span>Nous écrire</h2>
        <p>
            Pour une question sur ces conditions, sur votre compte, sur une opération, ou pour exercer vos droits,
            écrivez-nous. Indiquez la référence de l’opération concernée lorsqu’il y en a une : c’est ce qui
            permet de vous répondre vite.
        </p>
        <p>
            <a class="inline-flex items-center gap-2 rounded-full bg-[#25D366] px-5 py-2.5 text-sm text-white no-underline" href="{{ $waUrl }}" target="_blank" rel="noopener">
                <x-public.icone-reseau class="h-4 w-4" />
                WhatsApp {{ $waDisp }}
            </a>
        </p>

        <div class="lg-note inf" style="margin-top:2.5rem">
            <p>En utilisant Tchin, vous reconnaissez avoir lu, compris et accepté l’ensemble des présentes
            conditions. Version {{ $version }} — mise à jour en {{ $maj }}.</p>
        </div>
    </article>
</div>

</x-layouts.public>
