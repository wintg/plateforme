<?php $page = ['titre' => 'Outils pour développeurs et IA', 'description' => 'Agent Skills pour les assistants de code, skills pour ChatGPT et Claude, Agent Toolkit pour vos agents, et la ligne de commande tchin.']; ?>
<span class="etiquette">Outils</span>
<h1>Outils pour développeurs et IA</h1>
<p class="chapeau">Pour aller plus vite : la connaissance de Tchin dans votre assistant de code, des méthodes toutes prêtes pour ChatGPT et Claude, les fonctions de Tchin pour vos agents d'IA, et Tchin dans votre terminal.</p>

<?= tableau(['Outil', 'Pour qui', 'Ce qu’il fait'], [
    ['Agent Skills', 'Développeurs avec Claude Code, Cursor, Codex, Copilot, Gemini…', 'l’assistant connaît Tchin et écrit une intégration correcte'],
    ['Skills pour votre IA', 'Marchands et particuliers dans Claude, ChatGPT…', 'des méthodes toutes prêtes avec le serveur MCP : comptabilité, relances, vente sur WhatsApp, bon usage'],
    ['Agent Toolkit', 'Vous construisez votre propre agent (WhatsApp, site, support)', 'les fonctions de l’API Tchin, prêtes pour OpenAI, Vercel AI SDK, LangChain'],
    ['CLI tchin', 'Développeurs, équipes techniques, scripts', 'créer et suivre paiements, abonnements, versements, vérifications depuis le terminal'],
    ['Serveur MCP', 'Clients, marchands et particuliers dans ChatGPT, Claude…', 'payer dans la conversation ; gérer tout son compte : historique, relevé PDF, liens, envois et retraits confirmés avec le Tchin PIN (voir <a href="/tchin/ia">Tchin dans votre IA</a>)'],
]) ?>

<h2 id="skills">Agent Skills</h2>
<p>Des fiches de connaissance installées dans votre projet : une fiche d'entrée dit à l'assistant laquelle lire selon la demande (paiements, abonnements, versements, identité, webhooks, MCP…), et chaque fiche a sa référence complète (champs, code dans chaque langage, réponses). L'assistant lit d'abord la fiche courte, la référence seulement si besoin.</p>
<?= code(['texte' => <<<'TXT'
curl -fsSL https://tchin.tech/outils/tchin-skills.js -o tchin-skills.js
node tchin-skills.js add                                   # détecte vos assistants
node tchin-skills.js add --frameworks claude-code,cursor   # ou choisissez
node tchin-skills.js remove                                # tout retirer
TXT], 'Dans le dossier de votre projet (Node 18+)') ?>
<?= tableau(['Assistant', 'Fiches', 'Consigne'], [
    ['claude-code', '<code>.claude/skills/tchin/</code>', '<code>CLAUDE.md</code>'],
    ['cursor', '<code>.cursor/tchin-skills/</code>', '<code>.cursor/rules/tchin.mdc</code>'],
    ['codex, opencode, antigravity', '<code>.agents/skills/tchin/</code> (ou équivalent)', '<code>AGENTS.md</code>'],
    ['vscode-copilot, copilot-cli', '<code>.github/skills/tchin/</code>', '<code>.github/copilot-instructions.md</code>'],
    ['gemini-cli', '<code>.gemini/skills/tchin/</code>', '<code>GEMINI.md</code>'],
]) ?>
<p>Ensuite, redémarrez l'assistant et demandez par exemple : « Intègre le paiement Tchin dans ce projet ». La consigne est ajoutée entre deux marqueurs : vos propres consignes ne sont pas touchées.</p>
<h3>Les fiches du paquet</h3>
<?= tableau(['Fiche', 'Ce qu’elle apprend à l’assistant'], [
    ['tchin', 'la fiche d’entrée : laquelle lire selon la demande, et les règles de sécurité'],
    ['tchin-demarrer', 'intégrer Tchin de zéro en 5 minutes'],
    ['tchin-cles', 'les clés, le mode test ou réel, les erreurs et les limites'],
    ['tchin-paiements / tchin-moyens', 'encaisser un paiement, ouvrir la feuille, suivre l’état ; les réseaux, les pays et les frais'],
    ['tchin-abonnements', 'les paiements récurrents'],
    ['tchin-recevoir / tchin-versements-directs', 'envoyer de l’argent à un client ; verser à un numéro ou une adresse connue'],
    ['tchin-kyc / tchin-webhooks', 'la vérification d’identité ; les webhooks et leur signature'],
    ['tchin-ia-mcp / tchin-outils-ia', 'le serveur MCP ; ces outils'],
    ['tchin-kits / tchin-reference-api / tchin-faq', 'les kits, tous les points d’entrée et les méthodes retirées, les questions fréquentes'],
    ['tchin-tester', '<strong>tester sans argent réel</strong> : mode test, comptes test Mobile Money, paiement crypto simulé, webhooks sur votre machine, les cas à essayer'],
    ['tchin-avant-reel', '<strong>la liste à vérifier avant de passer en réel</strong> : compte, clés, <code>env</code>, webhook signé et idempotent, statuts, anciens appels, premier paiement réel'],
]) ?>
<p>Demandez par exemple : « Teste mon intégration Tchin sans argent réel » ou « Vérifie que mon intégration est prête pour le réel » : l'assistant suit la fiche et vous dit ce qui manque.</p>

<h2 id="skills-ia">Skills pour votre IA</h2>
<p>Des méthodes toutes prêtes pour les utilisateurs de Tchin dans <strong>Claude</strong>, <strong>ChatGPT</strong> ou toute IA reliée au <a href="/tchin/ia">serveur MCP Tchin</a>. Chaque skill dit à l'IA quels outils Tchin appeler, dans quel ordre, et ce qu'elle ne doit jamais faire. Elles ne contiennent aucune clé et ne donnent aucun accès : l'accès au compte passe toujours par la connexion à Tchin.</p>
<?= tableau(['Skill', 'Ce qu’elle fait', 'Télécharger'], [
    ['tchin-bien-utiliser', 'quel outil Tchin pour quelle demande, la connexion, et la règle d’or : l’argent qui sort se confirme sur tchin.tech avec le Tchin PIN, jamais dans la conversation', '<a href="https://tchin.tech/outils/skills/tchin-bien-utiliser.zip">zip</a>'],
    ['tchin-comptable', 'le bilan d’une période (entrées, sorties, frais, par pays et par moyen), le relevé PDF, le rapprochement avec vos propres chiffres', '<a href="https://tchin.tech/outils/skills/tchin-comptable.zip">zip</a>'],
    ['tchin-relances', 'trouver les abonnements en retard et les paiements échoués, puis rédiger des relances polies (WhatsApp, SMS, e-mail) avec le lien Tchin', '<a href="https://tchin.tech/outils/skills/tchin-relances.zip">zip</a>'],
    ['tchin-vendre-whatsapp', 'créer le lien de paiement d’un produit, écrire le statut et le message WhatsApp, voir qui a payé, arrêter le lien quand le stock est fini', '<a href="https://tchin.tech/outils/skills/tchin-vendre-whatsapp.zip">zip</a>'],
]) ?>
<p>Les quatre ensemble : <a href="https://tchin.tech/outils/skills/tchin-skills-ia.zip">tchin-skills-ia.zip</a>.</p>
<h3>Les installer</h3>
<?= tableau(['IA', 'Comment'], [
    ['Claude', 'Paramètres › Capacités › Skills › <strong>Importer une skill</strong>, puis choisissez le zip d’une skill. Ajoutez aussi le connecteur Tchin (voir <a href="/tchin/ia#ajouter">Ajouter le connecteur</a>).'],
    ['Claude Code', 'Le plugin Tchin installe le serveur et les quatre skills : <code>/plugin marketplace add wintg/tchin-plugin</code> puis <code>/plugin install tchin@wintg</code> (<a href="https://github.com/wintg/tchin-plugin" target="_blank" rel="noopener">github.com/wintg/tchin-plugin</a>). Ou décompressez le zip dans <code>~/.claude/skills/</code> et ajoutez le serveur : <code>claude mcp add --transport http tchin https://tchin.tech/mcp</code>.'],
    ['ChatGPT', 'Elles seront incluses dans l’application Tchin de l’annuaire de ChatGPT ; en attendant, demandez simplement « bilan d’octobre » ou « relance mes impayés » : les outils Tchin suffisent.'],
    ['Toute IA compatible MCP', 'Le serveur les sert aussi comme <strong>prompts</strong> : <code>tchin-bien-utiliser</code>, <code>tchin-comptable</code>, <code>tchin-relances</code>, <code>tchin-vendre-whatsapp</code> (avec un argument <code>demande</code> facultatif), dans le menu des prompts de votre IA.'],
]) ?>
<?= code(['curl' => <<<'TXT'
curl -X POST https://tchin.tech/mcp \
  -H "Content-Type: application/json" \
  -d '{ "jsonrpc": "2.0", "id": 1, "method": "prompts/get",
        "params": { "name": "tchin-comptable", "arguments": { "demande": "le bilan d’octobre" } } }'
TXT], 'Lire une skill comme prompt MCP') ?>

<h2 id="toolkit">Agent Toolkit</h2>
<p>Les fonctions de l'API Tchin pour votre agent, par appel de fonctions : créer un paiement, un abonnement, un versement, une vérification d'identité, lire leur état et votre solde. Node 18+, sans dépendance, <strong>côté serveur seulement</strong>.</p>
<?= code(['js' => <<<'TXT'
const { TchinAgentToolkit } = require('./tchin-agent-toolkit');
const tchin = new TchinAgentToolkit(process.env.TCHIN_PUBLIC_KEY, process.env.TCHIN_PRIVATE_KEY, {
  env: 'test',          // 'live' pour de vrai
  sansVersement: true,  // pas d'argent sortant (conseillé pour un agent public)
});

// OpenAI Chat Completions
const r = await openai.chat.completions.create({ model: 'gpt-5', messages, tools: tchin.getTools() });
for (const appel of r.choices[0].message.tool_calls || []) {
  const resultat = await tchin.executer(appel.function.name, appel.function.arguments);
  messages.push({ role: 'tool', tool_call_id: appel.id, content: JSON.stringify(resultat) });
}

// OpenAI Agents SDK
const { Agent, tool } = require('@openai/agents');
const agent = new Agent({ name: 'Caisse', instructions: 'Tu aides les clients à payer.', tools: tchin.getAgentTools(tool) });

// Vercel AI SDK
const { tool: outil, jsonSchema } = require('ai');
const tools = tchin.getVercelTools(outil, jsonSchema);

// LangChain
const { tool: lcTool } = require('@langchain/core/tools');
const lcTools = tchin.getLangChainTools(lcTool);
TXT]) ?>
<?= tableau(['Outil', 'Ce qu’il fait'], [
    ['tchin_creer_paiement', 'un paiement : rend <code>token</code> et <code>payment_url</code> (le client paie lui-même)'],
    ['tchin_etat_paiement', 'pending, completed, failed ou cancelled'],
    ['tchin_creer_abonnement', 'un abonnement (monthly, quarterly, biannual, yearly)'],
    ['tchin_abonnement / tchin_resilier_abonnement', 'lire / résilier un abonnement'],
    ['tchin_creer_versement', 'envoyer de l’argent à un client ; il choisit où le recevoir (argent sortant : retiré avec <code>sansVersement</code>)'],
    ['tchin_versement / tchin_annuler_versement', 'l’état d’un versement / l’annuler'],
    ['tchin_creer_verification / tchin_verification', 'une vérification d’identité (75 F) et son résultat'],
    ['tchin_solde', 'vos soldes par pays et en crypto'],
]) ?>
<?= note('Options de sécurité : <code>lectureSeule</code> (l’agent ne fait que lire), <code>sansVersement</code> (pas d’argent sortant), <code>outils</code> (une liste précise). Le toolkit refuse de démarrer dans un navigateur. Les erreurs sont rendues au modèle sous forme de message, jamais vos clés.', 'attention') ?>
<p><a href="/telechargements/tchin-agent-toolkit.zip" download>Télécharger le toolkit</a> · aussi sur <code>https://tchin.tech/outils/tchin-agent-toolkit.zip</code>.</p>

<h2 id="cli">CLI tchin</h2>
<?= code(['texte' => <<<'TXT'
curl -fsSL https://tchin.tech/outils/install.sh | sh        # macOS, Linux
irm https://tchin.tech/outils/install.ps1 | iex             # Windows (PowerShell)
TXT], 'Installer (Node 18+)') ?>
<?= code(['texte' => <<<'TXT'
tchin configurer --publique tchin_pk_... --secrete tchin_sk_... --test
tchin solde
tchin paiement creer --montant 5000 --description "Commande 42"
tchin paiement etat y20vcyegjk85bs
tchin abonnement creer --montant 10000 --offre "Pro" --intervalle monthly
tchin abonnement liste --statut active
tchin abonnement resilier sub_xxx --oui
tchin versement creer --montant 2000 --email client@exemple.com --oui
tchin kyc creer --reference client-42
tchin webhook verifier --fichier data.json
tchin mcp
TXT], 'Les commandes') ?>
<ul>
  <li>Les clés sont gardées dans <code>~/.tchin/config.json</code>, lisible par vous seul, ou lues dans <code>TCHIN_PUBLIC_KEY</code>, <code>TCHIN_PRIVATE_KEY</code> et <code>TCHIN_ENV</code>. <code>tchin config</code> les montre masquées.</li>
  <li>Mode par défaut : <code>test</code>. Ajoutez <code>--live</code> pour de vrai.</li>
  <li>Un versement (argent qui sort) et une résiliation demandent <code>--oui</code>.</li>
  <li><code>--json</code> donne la réponse brute (pour vos scripts).</li>
</ul>
<p>Les empreintes SHA-256 de tous les fichiers (CLI, toolkit, skills) : <a href="https://tchin.tech/outils/SHA256SUMS.txt" target="_blank" rel="noopener">tchin.tech/outils/SHA256SUMS.txt</a>.</p>
