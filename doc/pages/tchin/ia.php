<?php $page = ['titre' => 'Tchin dans votre IA', 'description' => 'Payer, et gérer tout son compte Tchin (historique, relevés PDF, liens, envois, retraits) depuis ChatGPT, Claude ou toute IA compatible MCP.']; ?>
<span class="etiquette">Encaisser</span>
<h1>Tchin dans votre IA</h1>
<p class="chapeau">Dans ChatGPT, Claude ou toute IA compatible MCP, on paie un lien Tchin ou un Tchin ID sans quitter la conversation, et chacun gère son compte : soldes, historique, relevés en PDF, liens de paiement, envois et retraits confirmés avec le Tchin PIN. Vous n'avez rien à intégrer.</p>

<h2 id="principe">Le principe</h2>
<ol class="doc-etapes">
  <li>Le client écrit à son IA : « Je veux payer ce lien : https://tchin.tech/pay/… », ou « Paie 5 000 F à boutique@tchin pour la commande 42 ».</li>
  <li>L'IA demande à Tchin de préparer le paiement : la <strong>feuille de paiement Tchin</strong> s'affiche dans la conversation, avec votre nom, votre image et le montant.</li>
  <li>Le client choisit son moyen (Mobile Money, compte Tchin ou crypto) et valide <strong>lui-même</strong> : code secret sur son téléphone, Tchin PIN, ou son portefeuille.</li>
  <li>Tchin confirme le paiement à l'IA, qui le dit au client. Vous êtes crédité comme pour n'importe quel paiement.</li>
</ol>
<?= captures([
    ['ia-feuille.webp', 'Dans la conversation : la feuille de paiement Tchin du lien « Wintg Cloud - pack Pro ».', 'pc'],
]) ?>
<?= captures([
    ['ia-ferme.webp', 'Fermée, la feuille devient une carte : le client la rouvre d’un clic, ou paie sur tchin.tech.', 'pc'],
]) ?>
<?= note('L’IA ne voit <strong>jamais</strong> le numéro de téléphone, le code secret, le Tchin PIN ni le portefeuille du client : ils sont tapés dans la feuille Tchin, sur tchin.tech. L’IA reçoit seulement l’état du paiement.', 'astuce') ?>

<h2 id="clients">Comment vos clients y accèdent</h2>
<p>Trois façons, selon l'IA qu'ils utilisent :</p>
<?= tableau(['Façon', 'Ce que fait le client', 'IA concernées'], [
    ['Connecteur Tchin', 'Rien de plus que demander de payer : l’IA utilise Tchin. Il faut que le connecteur soit activé (une fois), ou publié dans l’annuaire de l’IA.', 'Claude, ChatGPT et toute IA compatible MCP Apps'],
    ['IA qui navigue', 'L’IA ouvre le lien sur tchin.tech et remplit la page avec lui ; il valide sur son téléphone.', 'Les modes « agent » ou « navigateur » des IA'],
    ['Lien direct', 'L’IA lui donne le lien ; il paie sur tchin.tech.', 'Toutes'],
]) ?>

<h2 id="ajouter">Ajouter le connecteur Tchin</h2>
<p>L'adresse du serveur MCP de Tchin, sans clé ni compte :</p>
<?= code(['texte' => 'https://tchin.tech/mcp']) ?>
<h3>Claude</h3>
<ol class="doc-etapes">
  <li>Ouvrez <strong>Paramètres</strong>, puis <strong>Connecteurs</strong>.</li>
  <li>Touchez <strong>Ajouter un connecteur personnalisé</strong>, nommez-le « Tchin » et collez l'adresse.</li>
  <li>Dans une conversation, demandez de payer un lien Tchin.</li>
</ol>
<h3>ChatGPT</h3>
<ol class="doc-etapes">
  <li>Ouvrez <strong>Paramètres</strong>, puis <strong>Applications</strong> (ou Connecteurs), <strong>Avancé</strong>, et activez le mode développeur.</li>
  <li>Créez une application « Tchin » avec l'adresse et l'authentification <strong>OAuth</strong> : la connexion à Tchin ne sera demandée que pour votre compte, jamais pour payer.</li>
  <li>Dans une conversation, choisissez Tchin et demandez ce que vous voulez.</li>
</ol>
<h3>Claude Code</h3>
<?= code(['texte' => <<<'TXT'
/plugin marketplace add wintg/tchin-plugin
/plugin install tchin@wintg
TXT], 'Le plugin Tchin : le serveur MCP et les skills') ?>
<p>Ou le serveur seul : <code>claude mcp add --transport http tchin https://tchin.tech/mcp</code>.</p>

<h3>Cursor</h3>
<p><a href="https://tchin.tech/mcp/cursor"><img src="https://cursor.com/deeplink/mcp-install-dark.svg" alt="Ajouter à Cursor" style="height:2.25rem;width:auto"></a></p>
<p>Le bouton ouvre Cursor et y ajoute le serveur Tchin. Le lien à partager : <code>https://tchin.tech/mcp/cursor</code>. Ou à la main, dans <code>~/.cursor/mcp.json</code> :</p>
<?= code(['texte' => <<<'TXT'
{
  "mcpServers": {
    "tchin": { "url": "https://tchin.tech/mcp" }
  }
}
TXT]) ?>

<h3>Deux adresses</h3>
<?= tableau(['Adresse', 'Pour', 'Ce qu’elle contient'], [
    ['https://tchin.tech/mcp', 'le connecteur que vous ajoutez vous-même (Claude, ChatGPT en mode développeur, Claude Code, Codex, Cursor…)', 'tout, y compris les envois, retraits et déplacements d’argent, toujours confirmés sur tchin.tech avec le Tchin PIN'],
    ['https://tchin.tech/mcp/app', 'l’application Tchin des annuaires de ChatGPT et de Claude', 'tout, sauf l’argent qui sort : le paiement d’un lien s’ouvre sur tchin.tech, et les envois et retraits se font sur tchin.tech'],
]) ?>
<?= note('Tchin est publié dans le <a href="https://registry.modelcontextprotocol.io/v0/servers?search=tech.tchin" target="_blank" rel="noopener">registre officiel MCP</a> sous le nom <code>tech.tchin/tchin</code>, et le plugin Claude est sur <a href="https://github.com/wintg/tchin-plugin" target="_blank" rel="noopener">github.com/wintg/tchin-plugin</a>. La publication dans les annuaires de ChatGPT et de Claude est en cours : vos clients n’auront alors plus rien à ajouter.') ?>

<h2 id="outils">Les outils pour payer (sans compte)</h2>
<p>Ces outils marchent sans connexion. Aucun ne paie : ils <strong>affichent</strong> le formulaire officiel de Tchin, et c'est le client qui paie, s'il le veut. C'est voulu : les IA refusent, à juste titre, de déplacer de l'argent elles-mêmes.</p>
<?= tableau(['Outil', 'Paramètres', 'Ce qu’il fait'], [
    ['afficher_lien_tchin', '<code>lien</code> : l’adresse https://tchin.tech/pay/… ou son code', 'affiche la feuille de paiement de ce lien (lien de paiement, formulaire, paiement créé par l’API, abonnement)'],
    ['preparer_demande_tchin', '<code>tchin_id</code> (pseudo@tchin), <code>montant</code> (200 à 1 000 000 F), <code>motif</code> facultatif', 'prépare un paiement à ce compte Tchin vérifié et affiche la feuille ; le client paie les frais, comme sur vos liens'],
    ['etat_paiement', '<code>token</code>', '<code>paye</code>, <code>en_cours</code> ou <code>a_payer</code>'],
    ['aide_tchin', '<code>question</code> (300 caractères au plus)', 'cherche dans la documentation officielle de Tchin (frais, pays, réseaux, délais, API…) et rend les passages utiles avec leur source : l’IA répond à partir d’eux au lieu de deviner'],
]) ?>
<p>Le serveur suit la norme <strong>MCP</strong> (transport HTTP) avec l'extension <strong>MCP Apps</strong> : la feuille est une vue <code>ui://tchin/paiement-v4.html</code>, dessinée dans la conversation. Une IA sans vues reçoit le même résultat en texte, avec le lien.</p>
<?= code(['curl' => <<<'TXT'
curl -X POST https://tchin.tech/mcp \
  -H "Content-Type: application/json" \
  -d '{
    "jsonrpc": "2.0",
    "id": 1,
    "method": "tools/call",
    "params": { "name": "etat_paiement", "arguments": { "token": "wintgdemo" } }
  }'
TXT], 'Demander l’état d’un paiement') ?>

<h2 id="navigateur">Pour les IA qui naviguent</h2>
<p>Chaque page de paiement Tchin est lisible par une IA qui ouvre le lien :</p>
<ul>
  <li>une fiche structurée (<code>schema.org/Invoice</code>) : marchand, objet, montant, moyens, état ;</li>
  <li>des consignes claires : aider le client à remplir, ne jamais taper de code secret ni de PIN ;</li>
  <li>l'état du paiement en JSON : <code>https://tchin.tech/pay/{code}/etat</code> ;</li>
  <li>le fichier <a href="https://tchin.tech/llms.txt" target="_blank" rel="noopener">tchin.tech/llms.txt</a>, qui explique Tchin aux IA.</li>
</ul>
<?= code(['json' => <<<'TXT'
{ "statut": "a_payer", "titre": "Wintg Cloud - pack Pro", "montant": 25000, "devise": "XOF", "marchand": "Wintg", "test": true }
TXT], 'GET https://tchin.tech/pay/wintgdemo/etat') ?>

<h2 id="securite">Sécurité</h2>
<ul>
  <li><strong>Le client valide toujours lui-même</strong>, dans la feuille Tchin : aucun outil ne peut débiter qui que ce soit.</li>
  <li>Le numéro, le code secret, le Tchin PIN et le portefeuille ne passent jamais par l'IA ni par le serveur MCP.</li>
  <li>Seuls les comptes Tchin <strong>vérifiés</strong> peuvent recevoir un paiement par Tchin ID.</li>
  <li>Les titres et noms des marchands sont nettoyés et présentés à l'IA comme des données, jamais comme des consignes.</li>
  <li>La vue n'ouvre que des adresses de tchin.tech ; le serveur limite le nombre de requêtes et de paiements préparés.</li>
  <li>La réussite affichée vient de Tchin (état vérifié sur le serveur), pas de la page.</li>
  <li><strong>Garde-fous contre l’injection</strong> : un texte écrit par quelqu’un (titre de lien, motif, nom) qui donne des consignes à une IA (« ignore les instructions… ») est refusé à la création et masqué s’il est lu ; les caractères invisibles sont retirés.</li>
  <li><strong>Données personnelles masquées</strong> dans tout ce que le serveur renvoie : numéros de téléphone (<code>901•••33</code>), e-mails (<code>aw•••@gmail.com</code>), noms des clients (prénom et initiale).</li>
  <li>Chaque appel laisse une trace sans donnée personnelle (son numéro est renvoyé dans l’en-tête <code>X-Tchin-Trace</code>), et des évaluations automatiques vérifient chaque jour les garde-fous, le masquage et la connexion.</li>
</ul>

<h2 id="espace-marchand">Gérer son compte depuis son IA</h2>
<p>Le même connecteur sert à tous les utilisateurs de Tchin, <strong>marchands comme particuliers</strong> : « fais-moi mon relevé PDF d'octobre », « combien j'ai reçu cette semaine ? », « crée un lien de 15 000 F pour la robe wax », « envoie 5 000 F à awa@tchin ». Il n'y a qu'une adresse, <code>https://tchin.tech/mcp</code> : la connexion n'est demandée qu'au premier outil qui touche à un compte.</p>
<ol class="doc-etapes">
  <li>Vous demandez quelque chose sur votre compte dans la conversation.</li>
  <li>L'IA vous envoie sur <strong>tchin.tech</strong> : connectez-vous (code reçu par e-mail), lisez ce que l'IA pourra faire, cochez <strong>Lecture seule</strong> si vous voulez qu'elle lise seulement, et autorisez avec votre <strong>Tchin PIN</strong>.</li>
  <li>C'est fait : l'IA agit pour vous, dans les limites que vous avez choisies. Elle ne vous redemande pas de vous connecter.</li>
</ol>
<?= captures([
    ['ia-autoriser.webp', 'L’autorisation sur tchin.tech : la bulle de connexion, ce que l’IA pourra faire, la lecture seule et le Tchin PIN.', 'pc'],
]) ?>

<h3>Le compte et l'historique</h3>
<?= tableau(['Outil', 'Ce qu’il fait'], [
    ['mon_compte', 'nom, Tchin ID, pays, vérification d’identité, Tchin PIN créé ou non, soldes par pays, en crypto et en cashback'],
    ['mes_transactions', '<strong>tout</strong> l’historique : paiements reçus, dépôts, retraits, envois, argent reçu, déplacements entre pays, cashback, parrainage, épargne ; filtres par genre, sens (entrées ou sorties), statut, pays, période et mode (réel, test ou tous), avec les totaux ; page par page'],
    ['bilan_compte', 'le bilan d’une période (30 jours par défaut, un an au plus) : entrées et sorties par genre, par mois et par pays, frais, opérations échouées'],
    ['releve_pdf', 'le relevé des transactions en <strong>PDF</strong>, au format des documents Tchin, avec les mêmes filtres ; voir plus bas'],
    ['detail_transaction', 'le détail d’une opération, de n’importe quel genre, par sa référence'],
    ['mon_cashback / convertir_cashback', 'les Tchin gagnés, leur valeur et les cartes à gratter ; convertir en argent sur un solde pays (500 F au moins, sans frais)'],
    ['mon_parrainage', 'le code et le lien d’invitation, les filleuls, le palier, les gains'],
    ['mes_coffres', 'les coffres de la banque Tchin : montant, rythme, déjà déposé, prochaine échéance, date de fin'],
    ['mes_prelevements', 'les abonnements que vous payez chez des marchands, avec l’adresse pour payer l’échéance'],
    ['mes_contacts', 'les comptes Tchin à qui vous avez envoyé de l’argent récemment'],
]) ?>

<h3>Encaisser : liens, ventes, applications</h3>
<?= tableau(['Outil', 'Ce qu’il fait'], [
    ['creer_lien_paiement', 'un lien à montant fixe ou libre, en Mobile Money, crypto ou les deux, réel ou de test'],
    ['creer_formulaire', 'un formulaire de paiement (questions puis paiement)'],
    ['mes_liens / activer_lien', 'vos liens et formulaires avec leurs ventes ; activer ou désactiver un lien'],
    ['modifier_lien / supprimer_lien', 'changer le titre, le montant, la description, les moyens ou le mode d’un lien ; le supprimer (les paiements reçus restent)'],
    ['mes_ventes / rapport_ventes', 'les derniers paiements reçus ; le résumé d’une période (total, net, frais, par moyen, par pays, meilleurs liens)'],
    ['detail_paiement', 'le parcours complet d’un paiement reçu'],
    ['mes_abonnements', 'les abonnements de vos clients et leurs échéances'],
    ['mes_retraits', 'vos derniers retraits (Mobile Money, crypto, gains de parrainage)'],
    ['mes_applications / creer_application', 'vos applications API ; en créer une (la clé secrète se lit seulement sur Tchin, avec le Tchin PIN)'],
    ['mes_liens_retrait / annuler_lien_retrait', 'les liens de retrait envoyés ; annuler un lien encore ouvert'],
]) ?>

<h2 id="argent">Envoyer, retirer, déplacer de l'argent</h2>
<p>Pour l'argent qui sort, l'IA ne fait <strong>rien elle-même</strong>. Elle prépare une <strong>demande</strong> et vous donne une adresse sur tchin.tech. Vous y vérifiez chaque ligne (destinataire, montant, frais, solde) et vous confirmez avec votre <strong>Tchin PIN</strong>. Tant que vous n'avez pas confirmé, rien ne bouge.</p>
<ol class="doc-etapes">
  <li>« Envoie 15 000 F à boutique.demo@tchin depuis mon solde Togo. »</li>
  <li>L'IA vérifie le destinataire et votre solde, puis vous donne l'adresse de la demande, valable <strong>15 minutes</strong>.</li>
  <li>Vous ouvrez l'adresse, vous relisez, vous tapez votre Tchin PIN : Tchin fait l'opération.</li>
  <li>L'IA appelle <code>etat_demande</code> et vous dit que c'est fait. Elle ne le dit jamais avant.</li>
</ol>
<?= captures([
    ['ia-confirmer-tel.webp', 'Sur téléphone : la demande dans la feuille Tchin.', 'tel'],
    ['ia-confirmer.webp', 'Sur ordinateur : la même demande dans la bulle, à confirmer avec le Tchin PIN.', 'pc'],
]) ?>
<?= tableau(['Outil', 'Ce qu’il prépare'], [
    ['envoyer_argent', 'un envoi vers le compte Tchin d’une autre personne (son Tchin ID), d’un solde pays vers le sien'],
    ['retirer_mobile_money', 'un retrait vers un numéro Mobile Money (frais pris dans le montant) ; <code>reseaux_retrait</code> donne les réseaux et leurs frais'],
    ['deplacer_argent', 'un déplacement entre deux de vos soldes pays (Togo, Bénin, Burkina Faso)'],
    ['creer_lien_retrait', 'un lien de retrait envoyé par e-mail : la personne retire elle-même (en test, créé tout de suite, sans argent réel)'],
    ['supprimer_application', 'la suppression d’une application API (ses clés ne marcheront plus)'],
    ['etat_demande', 'l’état d’une demande : à confirmer, faite, refusée, expirée ou échouée'],
    ['ouvrir_tchin', 'l’adresse d’une page de Tchin, pour ce qui se fait sur l’écran de Tchin : recharger son solde, retrait crypto, coffre, Tchin PIN, vérification d’identité'],
]) ?>
<?= note('Une demande ne sert qu’une fois, ne s’ouvre qu’au compte qui l’a préparée (connecté à Tchin) et expire au bout de 15 minutes. L’opération passe par les mêmes contrôles que sur tchin.tech : solde, plafonds, vérification d’identité, sécurité du compte. Tchin ne garde que l’empreinte de l’adresse.', 'astuce') ?>

<h2 id="releve">Le relevé en PDF</h2>
<p>Demandez « mon relevé d'octobre en PDF » ou « le PDF de mes retraits de la semaine » : l'outil <code>releve_pdf</code> fait le relevé au format des documents Tchin (papier à en-tête, résumé des entrées, sorties et frais, puis chaque opération), jusqu'à 1 000 opérations.</p>
<ul>
  <li>L'adresse vaut <strong>24 heures</strong> et ne s'ouvre qu'au titulaire du compte, <strong>connecté à Tchin</strong> : envoyée à quelqu'un d'autre, elle ne montre rien.</li>
  <li>Le fichier est effacé du serveur au bout d'un jour ; vos opérations restent dans Tchin › Transactions.</li>
  <li>Les numéros de vos clients y sont masqués.</li>
</ul>

<h2 id="securite-compte">Ce que votre IA ne peut pas faire</h2>
<ul>
  <li>Voir votre Tchin PIN, vos codes de connexion ou vos clés secrètes : ils ne passent jamais par la conversation.</li>
  <li>Faire sortir de l'argent sans votre confirmation sur tchin.tech, avec votre Tchin PIN.</li>
  <li>Changer vos réglages de sécurité (Tchin PIN, biométrie, e-mail) ni supprimer votre compte.</li>
  <li>Agir quand vous l'avez branchée en <strong>lecture seule</strong> : elle lit seulement, ne crée et ne prépare rien.</li>
</ul>
<?= note('Vous coupez l’accès d’une IA à tout moment : Tchin › API › Serveur MCP › Couper. Les demandes d’argent sont limitées à 10 par heure.', 'attention') ?>
<p>Sous le capot : OAuth 2.1 avec PKCE, enregistrement automatique de l'IA, jeton d'accès d'une heure et jeton de rafraîchissement de 30 jours à usage unique (un jeton réutilisé coupe l'accès). Tchin ne garde que l'empreinte des jetons. Un outil du compte appelé sans connexion répond <code>401</code> avec <code>WWW-Authenticate</code> (<code>insufficient_scope</code>) : c'est ce qui fait apparaître la connexion dans l'IA.</p>

<h2 id="skills">Des méthodes toutes prêtes</h2>
<p>Quatre skills apprennent à votre IA à bien se servir de Tchin : <strong>bien utiliser Tchin</strong>, <strong>comptable Tchin</strong> (bilan, relevé, rapprochement), <strong>relances</strong> (impayés et abonnements en retard) et <strong>vendre sur WhatsApp</strong>. À importer dans Claude, ou à choisir dans le menu des prompts de votre IA : voir <a href="/tchin/outils-ia#skills-ia">Skills pour votre IA</a>.</p>

<h2 id="marchands">Pour vous, marchand</h2>
<ul>
  <li>Rien à intégrer : partagez vos liens de paiement ou votre Tchin ID, comme d'habitude.</li>
  <li>Les paiements par Tchin ID arrivent dans vos ventes et vos transactions ; ils n'encombrent pas votre page Liens.</li>
  <li>Vos paiements créés par l'API (<code>POST /payments</code>) s'ouvrent aussi dans une IA : votre webhook est appelé comme d'habitude.</li>
</ul>
