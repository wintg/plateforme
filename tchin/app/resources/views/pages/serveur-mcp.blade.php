@php
    /*
     * La page « Serveur MCP » (1er nov. 2026), dictée. Gabarit vitrine.
     * La tête : notre cadre (panneau nuit, motif, entrées), mais TOUT AU CENTRE, sans texte à gauche ni illustration à droite.
     * Des onglets : ChatGPT, Claude, Claude Code, Telegram, CLI, Autres ; sous les onglets, une phrase selon l'onglet, avec le
     * logo de Tchin devant « Tchin » et celui de l'outil devant son nom (Claude Code : sa mascotte en pixels, icône « claudecode » de LobeHub Icons, licence MIT ; pour la CLI :
     * un curseur moderne et une seule étincelle posée en partie dessus, devant « agent »). Pas d'étiquette au-dessus des onglets.
     * « Autres » : rien pour l'instant (à sa demande). Les phrases sont empilées dans la même case : la hauteur ne saute pas.
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    // Les logos, en tuile (officiels : OpenAI, Claude, Telegram ; Tchin = son favicon)
    $logos = [
        'tchin' => '<span class="mcp-logo mcp-logo--tchin"><img src="/images/marque/favicon.svg" alt="" width="64" height="64"></span>',
        'chatgpt' => '<span class="mcp-logo mcp-logo--chatgpt"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#0D0D0D" d="M22.2819 9.8211a5.9847 5.9847 0 0 0-.5157-4.9108 6.0462 6.0462 0 0 0-6.5098-2.9A6.0651 6.0651 0 0 0 4.9807 4.1818a5.9847 5.9847 0 0 0-3.9977 2.9 6.0462 6.0462 0 0 0 .7427 7.0966 5.98 5.98 0 0 0 .511 4.9107 6.051 6.051 0 0 0 6.5146 2.9001A5.9847 5.9847 0 0 0 13.2599 24a6.0557 6.0557 0 0 0 5.7718-4.2058 5.9894 5.9894 0 0 0 3.9977-2.9001 6.0557 6.0557 0 0 0-.7475-7.0729zm-9.022 12.6081a4.4755 4.4755 0 0 1-2.8764-1.0408l.1419-.0804 4.7783-2.7582a.7948.7948 0 0 0 .3927-.6813v-6.7369l2.02 1.1686a.071.071 0 0 1 .038.052v5.5826a4.504 4.504 0 0 1-4.4945 4.4944zm-9.6607-4.1254a4.4708 4.4708 0 0 1-.5346-3.0137l.142.0852 4.783 2.7582a.7712.7712 0 0 0 .7806 0l5.8428-3.3685v2.3324a.0804.0804 0 0 1-.0332.0615L9.74 19.9502a4.4992 4.4992 0 0 1-6.1408-1.6464zM2.3408 7.8956a4.485 4.485 0 0 1 2.3655-1.9728V11.6a.7664.7664 0 0 0 .3879.6765l5.8144 3.3543-2.0201 1.1685a.0757.0757 0 0 1-.071 0l-4.8303-2.7865A4.504 4.504 0 0 1 2.3408 7.872zm16.5963 3.8558L13.1038 8.364 15.1192 7.2a.0757.0757 0 0 1 .071 0l4.8303 2.7913a4.4944 4.4944 0 0 1-.6765 8.1042v-5.6772a.79.79 0 0 0-.407-.667zm2.0107-3.0231l-.142-.0852-4.7735-2.7818a.7759.7759 0 0 0-.7854 0L9.409 9.2297V6.8974a.0662.0662 0 0 1 .0284-.0615l4.8303-2.7866a4.4992 4.4992 0 0 1 6.6802 4.66zM8.3065 12.863l-2.02-1.1638a.0804.0804 0 0 1-.038-.0567V6.0742a4.4992 4.4992 0 0 1 7.3757-3.4537l-.142.0805L8.704 5.459a.7948.7948 0 0 0-.3927.6813zm1.0976-2.3654l2.602-1.4998 2.6069 1.4998v2.9994l-2.5974 1.4997-2.6067-1.4997Z"/></svg></span>',
        'claude' => '<span class="mcp-logo mcp-logo--claude"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#D97757" d="m4.7144 15.9555 4.7174-2.6471.079-.2307-.079-.1275h-.2307l-.7893-.0486-2.6956-.0729-2.3375-.0971-2.2646-.1214-.5707-.1215-.5343-.7042.0546-.3522.4797-.3218.686.0608 1.5179.1032 2.2767.1578 1.6514.0972 2.4468.255h.3886l.0546-.1579-.1336-.0971-.1032-.0972L6.973 9.8356l-2.55-1.6879-1.3356-.9714-.7225-.4918-.3643-.4614-.1578-1.0078.6557-.7225.8803.0607.2246.0607.8925.686 1.9064 1.4754 2.4893 1.8336.3643.3035.1457-.1032.0182-.0728-.164-.2733-1.3539-2.4467-1.445-2.4893-.6435-1.032-.17-.6194c-.0607-.255-.1032-.4674-.1032-.7285L6.287.1335 6.6997 0l.9957.1336.419.3642.6192 1.4147 1.0018 2.2282 1.5543 3.0296.4553.8985.2429.8318.091.255h.1579v-.1457l.1275-1.706.2368-2.0947.2307-2.6957.0789-.7589.3764-.9107.7468-.4918.5828.2793.4797.686-.0668.4433-.2853 1.8517-.5586 2.9021-.3643 1.9429h.2125l.2429-.2429.9835-1.3053 1.6514-2.0643.7286-.8196.85-.9046.5464-.4311h1.0321l.759 1.1293-.34 1.1657-1.0625 1.3478-.8804 1.1414-1.2628 1.7-.7893 1.36.0729.1093.1882-.0183 2.8535-.607 1.5421-.2794 1.8396-.3157.8318.3886.091.3946-.3278.8075-1.967.4857-2.3072.4614-3.4364.8136-.0425.0304.0486.0607 1.5482.1457.6618.0364h1.621l3.0175.2247.7892.522.4736.6376-.079.4857-1.2142.6193-1.6393-.3886-3.825-.9107-1.3113-.3279h-.1822v.1093l1.0929 1.0686 2.0035 1.8092 2.5075 2.3314.1275.5768-.3218.4554-.34-.0486-2.2039-1.6575-.85-.7468-1.9246-1.621h-.1275v.17l.4432.6496 2.3436 3.5214.1214 1.0807-.17.3521-.6071.2125-.6679-.1214-1.3721-1.9246L14.38 17.959l-1.1414-1.9428-.1397.079-.674 7.2552-.3156.3703-.7286.2793-.6071-.4614-.3218-.7468.3218-1.4753.3886-1.9246.3157-1.53.2853-1.9004.17-.6314-.0121-.0425-.1397.0182-1.4328 1.9672-2.1796 2.9446-1.7243 1.8456-.4128.164-.7164-.3704.0667-.6618.4008-.5889 2.386-3.0357 1.4389-1.882.929-1.0868-.0062-.1579h-.0546l-6.3385 4.1164-1.1293.1457-.4857-.4554.0608-.7467.2307-.2429 1.9064-1.3114Z"/></svg></span>',
        'claude-code' => '<span class="mcp-logo mcp-logo--claude mcp-logo--clawd"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#D97757" fill-rule="evenodd" clip-rule="evenodd" d="M20.998 10.949H24v3.102h-3v3.028h-1.487V20H18v-2.921h-1.487V20H15v-2.921H9V20H7.488v-2.921H6V20H4.487v-2.921H3V14.05H0V10.95h3V5h17.998v5.949zM6 10.949h1.488V8.102H6v2.847zm10.51 0H18V8.102h-1.49v2.847z"/></svg></span>',
        'telegram' => '<span class="mcp-logo mcp-logo--telegram"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#26A5E4" d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg></span>',
        'agent' => '<span class="mcp-logo mcp-logo--agent"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#3A1C0A" d="M3.1 5.6a.6.6 0 0 1 .8-.8l15.6 6.3a.6.6 0 0 1-.08 1.14l-6 1.55a2 2 0 0 0-1.44 1.43l-1.55 6.02a.6.6 0 0 1-1.14.08z"/><path fill="#E67A1E" stroke="#FFF8EF" stroke-width="1.3" stroke-linejoin="round" paint-order="stroke" d="M16.4 1.8c.38 3.4 1.08 4.1 4.48 4.48-3.4.38-4.1 1.08-4.48 4.48-.38-3.4-1.08-4.1-4.48-4.48 3.4-.38 4.1-1.08 4.48-4.48z"/></svg></span>',
    ];
    // le logo et son nom ne se séparent jamais en fin de ligne
    $nom = fn (string $logo, string $texte) => '<span class="mcp-nom">'.$logo.$texte.'</span>';
    $tchin = $nom($logos['tchin'], 'Tchin');
    // Les onglets : [clé, nom, phrase] ; la phrase est du HTML (logos)
    $onglets = [
        ['chatgpt', 'ChatGPT', 'Connectez-vous avec votre compte '.$tchin.' et gérez-le depuis '.$nom($logos['chatgpt'], '<em>ChatGPT</em>.')],
        ['claude', 'Claude', 'Connectez-vous avec votre compte '.$tchin.' et gérez-le depuis '.$nom($logos['claude'], '<em>Claude</em>.')],
        ['claude-code', 'Claude Code', 'Connectez-vous avec votre compte '.$tchin.' et gérez-le avec '.$nom($logos['claude-code'], '<em>Claude Code</em>').' et la CLI.'],
        ['telegram', 'Telegram', 'Connectez-vous avec votre compte '.$tchin.' et gérez-le avec un bot '.$nom($logos['telegram'], '<em>Telegram</em>.')],
        ['cli', 'CLI', 'Connectez-vous avec votre compte '.$tchin.' et gérez-le avec votre '.$nom($logos['agent'], '<em>agent</em>').' et la CLI.'],
        ['autres', 'Autres', ''],  // pas de phrase (à sa demande) : la phrase est cachée et le cadre des outils monte
    ];
    // Les boutons de chaque onglet : [« Ajouter » (rien pour l'instant : on attend les annuaires), fenêtre d'aide ou null]
    $boutons = [
        'chatgpt' => ['Ajouter Tchin à ChatGPT', 'chatgpt'],
        'claude' => ['Ajouter Tchin à Claude', 'claude'],
        'telegram' => ['Ajouter Tchin à Telegram', null],
    ];
    // La fiche de Tchin dans l'annuaire de l'outil, une fois publiée (ChatGPT : 3 nov. 2026 ; Telegram : le bot @tchin_ia_bot,
    // 4 nov.). Sans fiche (Claude : en cours d'examen chez Anthropic), le bouton est grisé et ne se clique pas.
    $fiches = [
        'chatgpt' => 'https://chatgpt.com/plugins/plugin_asdk_app_6ae79de462448191ae1cc7d6041b2bd9',
        'telegram' => 'https://t.me/tchin_ia_bot',
    ];
    // Claude Code et CLI : le prompt à copier dans l'assistant (le cadre n'en montre que le début, Copier copie tout)
    $prompts = [
        'claude-code' => ['Prompt pour Claude Code', <<<'TXT'
Installe Tchin pour moi, pour que je puisse gérer mon compte Tchin (paiements, liens, abonnements, versements) depuis ici.

1. Installe la CLI Tchin (Node 18 ou plus) : `curl -fsSL https://tchin.tech/outils/install.sh | sh` (sous Windows : `irm https://tchin.tech/outils/install.ps1 | iex`).
2. Connecte mon compte : demande-moi de lancer moi-même `tchin configurer --publique <ma clé publique> --secrete <ma clé secrète> --test` dans mon terminal. Mes clés sont sur tchin.tech, page API. Ne me demande jamais de coller ma clé secrète dans la conversation.
3. Ajoute le serveur MCP de Tchin : `claude mcp add --transport http tchin https://tchin.tech/mcp`, puis dis-moi de lancer `/mcp` pour me connecter à mon compte Tchin.
4. Installe les skills Tchin dans ce projet : `curl -fsSL https://tchin.tech/outils/tchin-skills.js -o tchin-skills.js`, puis `node tchin-skills.js add --frameworks claude-code`.

Vérifie avec `tchin solde`, puis dis-moi quand tout est prêt.
TXT],
        'cli' => ['Prompt pour votre agent', <<<'TXT'
Installe Tchin pour moi, pour que tu puisses gérer mon compte Tchin (paiements, liens, abonnements, versements) depuis ce terminal.

1. Installe la CLI Tchin (Node 18 ou plus) : `curl -fsSL https://tchin.tech/outils/install.sh | sh` (sous Windows : `irm https://tchin.tech/outils/install.ps1 | iex`).
2. Connecte mon compte : demande-moi de lancer moi-même `tchin configurer --publique <ma clé publique> --secrete <ma clé secrète> --test` dans mon terminal. Mes clés sont sur tchin.tech, page API. Ne me demande jamais de coller ma clé secrète dans la conversation.
3. Installe les skills Tchin pour ton assistant : `curl -fsSL https://tchin.tech/outils/tchin-skills.js -o tchin-skills.js`, puis `node tchin-skills.js add` (il détecte ton assistant).
4. Lis `tchin aide` pour connaître les commandes. Ajoute `--json` quand tu as besoin de lire une réponse, et `--live` seulement si je te le demande.

Vérifie avec `tchin solde`, puis dis-moi quand tout est prêt.
TXT],
    ];
    // L'onglet « Autres » : ses outils (icônes LobeHub Icons, licence MIT, dans /images/ia)
    $outils = [['gemini', 'Gemini'], ['cursor', 'Cursor'], ['codex', 'Codex'], ['openclaw', 'OpenClaw'], ['hermes', 'Hermes']];
    $mcp = 'https://tchin.tech/mcp';
    // Cursor : notre lien https (route mcp.cursor) vers la page officielle de Cursor, qui ouvre Cursor ou propose de l'installer
    // (un lien cursor:// direct ne fait rien quand Cursor n'est pas installé).
    $cursor = route('mcp.cursor');
    $cli = <<<'TXT'
Installe la CLI Tchin (Node 18 ou plus) : `curl -fsSL https://tchin.tech/outils/install.sh | sh` (sous Windows : `irm https://tchin.tech/outils/install.ps1 | iex`).
TXT;
    $cles = <<<'TXT'
Connecte la CLI à mon compte : demande-moi de lancer moi-même `tchin configurer --publique <ma clé publique> --secrete <ma clé secrète> --test` dans mon terminal. Mes clés sont sur tchin.tech, page API. Ne me demande jamais de coller ma clé secrète dans la conversation.
TXT;
    $promptsAutres = [
        'codex' => ['Prompt pour Codex', "Installe Tchin pour moi, pour que je puisse gérer mon compte Tchin (paiements, liens, abonnements, versements) depuis Codex.\n\n"
            ."1. Ajoute le serveur MCP de Tchin : `codex mcp add tchin --url https://tchin.tech/mcp`, puis `codex mcp login tchin` pour me connecter à mon compte Tchin.\n"
            ."2. ".$cli."\n3. ".$cles."\n"
            ."4. Installe les skills Tchin dans ce projet : `curl -fsSL https://tchin.tech/outils/tchin-skills.js -o tchin-skills.js`, puis `node tchin-skills.js add --frameworks codex`.\n\n"
            ."Vérifie avec `tchin solde`, puis dis-moi quand tout est prêt."],
        'openclaw' => ['Prompt pour OpenClaw', "Installe Tchin pour toi, pour que tu puisses gérer mon compte Tchin (paiements, liens, abonnements, versements) quand je te le demande.\n\n"
            ."1. Ajoute le serveur MCP de Tchin à ta configuration : l’adresse https://tchin.tech/mcp, en HTTP, avec une connexion OAuth (par exemple avec `openclaw mcp add`). Puis connecte-moi à mon compte Tchin.\n"
            ."2. ".$cli."\n3. ".$cles." Ni sur une messagerie.\n"
            ."4. Lis `tchin aide` pour connaître les commandes. N’utilise `--live` et n’envoie de l’argent que si je te le demande.\n\n"
            ."Vérifie avec `tchin solde`, puis dis-moi quand tout est prêt."],
        'hermes' => ['Prompt pour Hermes', "Installe Tchin pour toi, pour que tu puisses gérer mon compte Tchin (paiements, liens, abonnements, versements) quand je te le demande.\n\n"
            ."1. Ajoute le serveur MCP de Tchin dans `~/.hermes/config.yaml`, sous `mcp_servers` : un serveur `tchin` avec `url: https://tchin.tech/mcp`. Recharge tes outils, puis connecte-moi à mon compte Tchin.\n"
            ."2. ".$cli."\n3. ".$cles." Ni sur une messagerie.\n"
            ."4. Lis `tchin aide` pour connaître les commandes. N’utilise `--live` et n’envoie de l’argent que si je te le demande.\n\n"
            ."Vérifie avec `tchin solde`, puis dis-moi quand tout est prêt."],
    ];
    // Les fenêtres « Comment l'ajouter » : [logo, titre, étapes [titre, précision]]
    $aides = [
        'chatgpt' => [$logos['chatgpt'], 'Ajouter Tchin à ChatGPT', [
            ['Allez dans les plugins de ChatGPT', ''],
            ['Installez Tchin et connectez-vous', 'avec votre compte Tchin, dans ChatGPT.'],
            ['Mentionnez <code>@Tchin</code>', 'dans n’importe quelle conversation.'],
        ]],
        'claude' => [$logos['claude'], 'Ajouter Tchin à Claude', [
            ['Allez dans les connecteurs de Claude', ''],
            ['Ajoutez Tchin et connectez-vous', 'avec votre compte Tchin, dans Claude.'],
            ['Mentionnez <code>@Tchin</code>', 'dans n’importe quelle conversation.'],
        ]],
    ];
@endphp

<x-layouts.vitrine title="Serveur MCP"
    description="Le serveur MCP de Tchin : connectez votre compte Tchin et gérez-le depuis ChatGPT, Claude, Claude Code, un bot Telegram ou votre agent avec la CLI.">

    {{-- ===== La tête : tout au centre ; les onglets, puis la phrase de l'onglet choisi ===== --}}
    <section class="panneau panneau--nuit panneau--motif mcp-tete" aria-labelledby="titre-mcp" x-data="{ onglet: 'chatgpt', aide: null }">
        <div class="mcp-onglets entree" style="--i: 0" role="tablist" aria-label="Où utiliser Tchin">
            @foreach ($onglets as [$cle, $nom])
                <button type="button" role="tab" id="mcp-onglet-{{ $cle }}" aria-controls="titre-mcp" x-on:click="onglet = '{{ $cle }}'; $el.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' })"
                        x-bind:aria-selected="onglet === '{{ $cle }}' ? 'true' : 'false'" x-bind:class="{ 'mcp-onglet--actif': onglet === '{{ $cle }}' }"
                        @class(['mcp-onglet', 'mcp-onglet--actif' => $loop->first])>{{ $nom }}</button>
            @endforeach
        </div>
        <h1 id="titre-mcp" class="mcp-phrases entree" style="--i: 1" aria-live="polite" x-show="onglet !== 'autres'">
            @foreach ($onglets as [$cle, $nom, $phrase])
                <span x-bind:class="{ 'mcp-phrase--visible': onglet === '{{ $cle }}' }" @class(['mcp-phrase', 'mcp-phrase--visible' => $loop->first])>{!! $phrase !!}</span>
            @endforeach
        </h1>

        {{-- Les boutons de l'onglet (ChatGPT, Claude, Telegram ; les autres onglets en auront plus tard). « Ajouter » ouvrira Tchin
             directement une fois l'application publiée dans l'annuaire de l'outil (pas encore) ; Telegram n'a pas de fenêtre d'aide. --}}
        <div class="mcp-actions entree" style="--i: 2">
            @foreach ($boutons as $cle => [$ajouter, $aide])
                <div class="mcp-action" x-show="onglet === '{{ $cle }}'" @if (! $loop->first) x-cloak @endif>
                    @if (isset($fiches[$cle]))
                        <a class="bouton bouton--principal" href="{{ $fiches[$cle] }}" target="_blank" rel="noopener">{{ $ajouter }} <span class="fleche" aria-hidden="true">→</span></a>
                    @else
                        <span class="bouton bouton--principal mcp-attente" aria-disabled="true">{{ $ajouter }} <span class="fleche" aria-hidden="true">→</span></span>
                    @endif
                    @if ($aide)
                        <button type="button" class="bouton bouton--contour-clair" x-on:click="aide = '{{ $aide }}'">Comment l’ajouter à {{ $cle === 'chatgpt' ? 'ChatGPT' : 'Claude' }}</button>
                    @endif
                </div>
            @endforeach
            {{-- Claude Code et CLI : le début du prompt dans un cadre, et Copier (qui copie TOUT le prompt) --}}
            @foreach ($prompts as $cle => [$titre, $texte])
                <div class="mcp-action" x-show="onglet === '{{ $cle }}'" x-cloak>
                    @include('pages.serveur-mcp-copier', ['titre' => $titre, 'texte' => $texte])
                </div>
            @endforeach
            {{-- Autres : un cadre avec ses propres onglets, chaque outil avec son icône --}}
            <div class="mcp-action" x-show="onglet === 'autres'" x-cloak>
                <div class="mcp-autres" x-data="{ outil: 'gemini' }">
                    <div class="mcp-autres__onglets" role="tablist" aria-label="Autres outils">
                        @foreach ($outils as [$cle, $nom])
                            <button type="button" role="tab" x-on:click="outil = '{{ $cle }}'; $el.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' })"
                                    x-bind:aria-selected="outil === '{{ $cle }}' ? 'true' : 'false'" x-bind:class="{ 'mcp-autres__onglet--actif': outil === '{{ $cle }}' }"
                                    @class(['mcp-autres__onglet', 'mcp-autres__onglet--actif' => $loop->first])><span class="mcp-autres__icone"><img src="/images/ia/{{ $cle }}.svg" alt="" width="24" height="24"></span>{{ $nom }}</button>
                        @endforeach
                    </div>
                    <div class="mcp-autres__corps">
                        {{-- Gemini : ouvrir ses connecteurs, puis coller l'adresse du serveur MCP --}}
                        <div class="mcp-autres__panneau" x-show="outil === 'gemini'">
                            <ol class="mcp-autres__etapes">
                                <li><span class="mcp-etapes__n">1</span><span>Ouvrez les connecteurs de Gemini.</span></li>
                            </ol>
                            <a class="bouton bouton--principal mcp-autres__bouton" href="https://gemini.google.com/customize/connectors" target="_blank" rel="noopener">Ouvrir les connecteurs de Gemini <span class="fleche" aria-hidden="true">↗</span></a>
                            <ol class="mcp-autres__etapes" start="2">
                                <li><span class="mcp-etapes__n">2</span><span>Copiez l’adresse du serveur MCP de Tchin et ajoutez-la.</span></li>
                            </ol>
                            @include('pages.serveur-mcp-copier', ['titre' => 'Serveur MCP de Tchin', 'texte' => $mcp, 'ligne' => true])
                        </div>
                        {{-- Cursor : un clic, et Cursor propose d'installer le serveur MCP de Tchin --}}
                        <div class="mcp-autres__panneau" x-show="outil === 'cursor'" x-cloak>
                            <p class="mcp-autres__texte">Ajoutez Tchin à Cursor : Cursor s’ouvre et vous propose d’installer le serveur MCP de Tchin.</p>
                            <a class="bouton bouton--principal mcp-autres__bouton" href="{{ $cursor }}" target="_blank" rel="noopener">Ajouter Tchin à Cursor <span class="fleche" aria-hidden="true">→</span></a>
                            <p class="mcp-autres__texte mcp-autres__note">Il faut Cursor installé sur votre ordinateur. Pas encore ? <a href="https://cursor.com/download" target="_blank" rel="noopener">Téléchargez Cursor</a>, puis revenez ici.</p>
                        </div>
                        {{-- Codex, OpenClaw, Hermes : le prompt à copier, seulement --}}
                        @foreach ($promptsAutres as $cle => [$titre, $texte])
                            <div class="mcp-autres__panneau" x-show="outil === '{{ $cle }}'" x-cloak>
                                @include('pages.serveur-mcp-copier', ['titre' => $titre, 'texte' => $texte])
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Comment ajouter Tchin : une fenêtre au centre sur ordinateur, notre feuille (décollée des bords) sur téléphone.
             Le logo et le titre à gauche, le texte aligné à gauche, un seul bouton Fermer (ni trait ni croix). --}}
        @foreach ($aides as $cle => [$logo, $titre, $etapes])
            <div class="mcp-fenetre" x-show="aide === '{{ $cle }}'" x-cloak role="dialog" aria-modal="true" aria-labelledby="mcp-aide-{{ $cle }}"
                 x-on:keydown.escape.window="aide = null"
                 x-transition:enter="mcp-anim" x-transition:enter-start="mcp-anim--debut" x-transition:enter-end="mcp-anim--fin"
                 x-transition:leave="mcp-anim" x-transition:leave-start="mcp-anim--fin" x-transition:leave-end="mcp-anim--debut">
                <div class="mcp-fenetre__fond" x-on:click="aide = null"></div>
                <div class="mcp-fenetre__panneau">
                    <div class="mcp-fenetre__tete">{!! $logo !!}<h2 id="mcp-aide-{{ $cle }}">{{ $titre }}</h2></div>
                    <ol class="mcp-etapes">
                        @foreach ($etapes as $k => [$etape, $precision])
                            <li><span class="mcp-etapes__n">{{ $k + 1 }}</span><span><b>{!! $etape !!}</b>{{ $precision }}</span></li>
                        @endforeach
                    </ol>
                    <button type="button" class="bouton bouton--cacao mcp-fenetre__fermer" x-on:click="aide = null">Fermer</button>
                </div>
            </div>
        @endforeach
    </section>

    <style>
        /* La tête : tout au centre */
        .vt .mcp-tete { display: grid; grid-template-columns: minmax(0, 1fr); justify-items: center; align-content: center; gap: clamp(1.75rem, 3vw, 2.75rem); padding-top: clamp(3rem, 7vw, 6.5rem); padding-bottom: clamp(3rem, 7vw, 6.5rem); text-align: center; }

        /* Les onglets : une pastille de verre, l'onglet choisi en crème */
        .vt .mcp-onglets { display: flex; max-width: 100%; gap: .25rem; padding: .375rem; overflow-x: auto; border: var(--trait) solid rgba(255, 248, 239, .14); border-radius: 999rem; background: rgba(255, 248, 239, .06); scrollbar-width: none; }
        .vt .mcp-onglets::-webkit-scrollbar { display: none; }
        .vt .mcp-onglet { flex: none; padding: .875rem 1.5rem; border: 0; border-radius: 999rem; background: transparent; color: var(--argile); font: 400 1.0625rem/1 var(--petit); white-space: nowrap; cursor: pointer; transition: background-color .25s var(--mouvement), color .25s var(--mouvement); }
        .vt .mcp-onglet:hover { color: var(--blanc); }
        .vt .mcp-onglet--actif, .vt .mcp-onglet--actif:hover { background: var(--blanc); color: var(--cacao); }

        /* Les phrases : toutes dans la même case, une seule visible (la hauteur ne saute pas) */
        .vt .mcp-phrases { display: grid; max-width: 25ch; margin: 0; font-size: clamp(2.2rem, 4.4vw, 5.25rem); line-height: 1.2; letter-spacing: -.01em; font-weight: 400; }
        .vt .mcp-phrase { grid-area: 1 / 1; visibility: hidden; opacity: 0; filter: blur(.5rem); transform: translateY(.5rem); transition: opacity .45s var(--mouvement), filter .45s var(--mouvement), transform .45s var(--mouvement), visibility 0s .45s; }
        .vt .mcp-phrase--visible { visibility: visible; opacity: 1; filter: blur(0); transform: none; transition: opacity .45s var(--mouvement), filter .45s var(--mouvement), transform .45s var(--mouvement), visibility 0s; }
        .vt .mcp-phrase em { font-style: normal; color: var(--orange); }
        .vt .mcp-nom { white-space: nowrap; }

        /* Les logos dans la phrase : une tuile pleine, comme un favicon */
        .vt .mcp-logo { display: inline-grid; place-items: center; width: 1.05em; height: 1.05em; margin: 0 .14em 0 .04em; border-radius: .26em; vertical-align: -.18em; background: var(--blanc); }
        .vt .mcp-logo img, .vt .mcp-logo svg { display: block; width: 66%; height: 66%; }
        .vt .mcp-logo--tchin img { width: 78%; height: 78%; }
        .vt .mcp-logo--chatgpt { background: #FFFFFF; }
        .vt .mcp-logo--claude { background: #F6F1E9; }
        /* Pas encore accepté dans l'annuaire de l'outil : le bouton reste visible, grisé, sans clic. */
        .vt .mcp-attente { opacity: .45; cursor: not-allowed; pointer-events: none; }
        .vt .mcp-logo--telegram { background: #FFFFFF; }
        .vt .mcp-logo--telegram svg { width: 80%; height: 80%; }
        .vt .mcp-logo--image { background: none; }
        .vt .mcp-logo--image img { width: 100%; height: 100%; }
        .vt .mcp-logo--agent svg { width: 74%; height: 74%; }
        .vt .mcp-logo--clawd svg { width: 86%; height: 86%; }

        /* Les boutons de l'onglet : empilés dans la même case, comme les phrases */
        .vt .mcp-actions { width: 100%; min-width: 0; }
        .vt .mcp-action { display: flex; flex-wrap: wrap; justify-content: center; gap: .75rem; animation: mcp-apparait .4s var(--mouvement); }
        @keyframes mcp-apparait { from { opacity: 0; transform: translateY(.5rem); } }

        /* Le cadre du prompt : le début seulement (fondu en bas), Copier copie tout */
        .vt .mcp-prompt { position: relative; width: min(100%, 44rem); overflow: hidden; border: var(--trait) solid rgba(255, 248, 239, .16); border-radius: 1.25rem; background: rgba(255, 248, 239, .06); text-align: left; }
        .vt .mcp-prompt__tete { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .75rem .75rem .75rem 1.25rem; border-bottom: var(--trait) solid rgba(255, 248, 239, .1); font: 400 .875rem/1.2 var(--petit); color: var(--argile); }
        .vt .mcp-prompt__copier { display: inline-flex; align-items: center; gap: .5rem; padding: .55rem 1rem; border: 0; border-radius: 999rem; background: var(--blanc); color: var(--cacao); font: 400 .9375rem/1 var(--petit); cursor: pointer; transition: background-color .25s var(--mouvement); }
        .vt .mcp-prompt__copier svg { width: 1rem; height: 1rem; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .vt .mcp-prompt__copier--fait { background: var(--orange); }
        .vt .mcp-prompt__texte { max-height: 8.5rem; margin: 0; padding: 1rem 1.25rem 1.25rem; overflow: hidden; white-space: pre-wrap; overflow-wrap: anywhere; font: 400 .9375rem/1.6 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; color: #E9DCCB;
            -webkit-mask-image: linear-gradient(180deg, #000 45%, transparent); mask-image: linear-gradient(180deg, #000 45%, transparent); }
        .vt .mcp-prompt__tout { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
        .vt .mcp-prompt--ligne .mcp-prompt__texte { max-height: none; padding: .9rem 1.25rem; -webkit-mask-image: none; mask-image: none; color: var(--blanc); }

        /* L'onglet « Autres » : un cadre de verre, ses onglets (icône + nom) en haut, le contenu de l'outil dessous */
        .vt .mcp-autres { width: min(100%, 46rem); margin: 0 auto; overflow: hidden; border: var(--trait) solid rgba(255, 248, 239, .16); border-radius: 1.5rem; background: rgba(255, 248, 239, .05); text-align: left; }
        .vt .mcp-autres__onglets { display: flex; gap: .25rem; padding: .5rem; overflow-x: auto; border-bottom: var(--trait) solid rgba(255, 248, 239, .1); scrollbar-width: none; }
        .vt .mcp-autres__onglets::-webkit-scrollbar { display: none; }
        .vt .mcp-autres__note { margin-top: 1rem; font-size: .9375rem; opacity: .8; }
        .vt .mcp-autres__note a { color: inherit; text-decoration: underline; text-underline-offset: .2em; }
        .vt .mcp-autres__onglet { display: inline-flex; flex: none; align-items: center; gap: .55rem; padding: .5rem .9rem .5rem .5rem; border: 0; border-radius: 999rem; background: transparent; color: var(--argile); font: 400 .9375rem/1 var(--petit); cursor: pointer; transition: background-color .25s var(--mouvement), color .25s var(--mouvement); }
        .vt .mcp-autres__onglet:hover { color: var(--blanc); }
        .vt .mcp-autres__onglet--actif, .vt .mcp-autres__onglet--actif:hover { background: rgba(255, 248, 239, .12); color: var(--blanc); }
        .vt .mcp-autres__icone { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: .5rem; background: var(--blanc-pur); }
        .vt .mcp-autres__icone img { width: 72%; height: 72%; }
        .vt .mcp-autres__corps { min-width: 0; padding: 1.25rem; }
        .vt .mcp-autres__panneau { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; animation: mcp-apparait .35s var(--mouvement); }
        .vt .mcp-autres__panneau .mcp-prompt { width: 100%; }
        .vt .mcp-autres__etapes { display: grid; margin: 0; padding: 0; list-style: none; }
        .vt .mcp-autres__etapes li { display: flex; align-items: center; gap: .875rem; font: 400 1.0625rem/1.4 var(--petit); color: var(--blanc); }
        .vt .mcp-autres__texte { margin: 0; font: 400 1.0625rem/1.5 var(--petit); color: var(--blanc); }
        .vt .mcp-autres__bouton { justify-self: start; max-width: 100%; white-space: normal; text-align: left; }

        /* La fenêtre « Comment l'ajouter » : au centre sur ordinateur, feuille du bas sur téléphone */
        .vt .mcp-tete [x-cloak] { display: none !important; }
        .vt .mcp-tete .mcp-fenetre { position: fixed; inset: 0; z-index: 200; display: grid; place-items: center; padding: 1.5rem; }
        .vt .mcp-tete .mcp-fenetre.mcp-anim { transition: opacity .35s var(--mouvement); }
        .vt .mcp-fenetre__fond { position: absolute; inset: 0; background: rgba(17, 13, 10, .62); backdrop-filter: blur(.375rem); }
        .vt .mcp-fenetre__panneau { position: relative; width: min(100%, 34rem); max-height: 90svh; overflow: auto; padding: 2rem; border-radius: var(--rayon); background: var(--blanc-pur); color: var(--cacao); text-align: left; box-shadow: 0 2rem 5rem -1rem rgba(0, 0, 0, .6); }
        .vt .mcp-anim .mcp-fenetre__fond, .vt .mcp-anim .mcp-fenetre__panneau { transition: opacity .3s var(--mouvement), transform .35s var(--mouvement); }
        .vt .mcp-anim--debut .mcp-fenetre__fond { opacity: 0; }
        .vt .mcp-anim--debut .mcp-fenetre__panneau { opacity: 0; transform: translateY(1rem) scale(.98); }
        .vt .mcp-fenetre__tete { display: flex; align-items: center; gap: 1rem; }
        .vt .mcp-fenetre__tete .mcp-logo { flex: none; margin: 0; font-size: 2.75rem; background: #F4EEE6; vertical-align: middle; }
        .vt .mcp-fenetre__tete h2 { margin: 0; font-size: 1.625rem; line-height: 1.2; }
        .vt .mcp-etapes { display: grid; gap: 1.125rem; margin: 1.75rem 0; padding: 0; list-style: none; }
        .vt .mcp-etapes li { display: flex; align-items: flex-start; gap: 1rem; font: 400 1.0625rem/1.45 var(--petit); color: var(--taupe); }
        .vt .mcp-etapes b { display: block; margin-bottom: .2rem; font: 400 1.25rem/1.3 var(--titre); color: var(--cacao); }
        .vt .mcp-etapes__n { flex: none; display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: 50%; background: var(--orange); color: var(--cacao); font: 400 1rem/1 var(--petit); }
        .vt .mcp-etapes code { padding: .05em .4em; border-radius: .4em; background: var(--orange-pale); color: var(--orange-profond); font: inherit; }
        .vt .mcp-fenetre__fermer { width: 100%; justify-content: center; }

        @media (max-width: 56.25em) {
            .vt .mcp-autres__corps { padding: 1rem; }
            /* la feuille du téléphone, comme les autres feuilles du site : décollée des bords, les quatre coins arrondis */
            .vt .mcp-tete .mcp-fenetre { place-items: end stretch; padding: .75rem .75rem max(.75rem, env(safe-area-inset-bottom)); }
            .vt .mcp-fenetre__panneau { width: 100%; max-height: 80svh; padding: 1.25rem 1.25rem 1rem; border-radius: 1.5rem; background: #FFF8EF; }
            .vt .mcp-fenetre__tete .mcp-logo { font-size: 2.5rem; background: #FFFFFF; }
            .vt .mcp-fenetre__tete h2 { font-size: 1.375rem; }
            .vt .mcp-etapes { gap: .875rem; margin: 1.25rem 0; }
            .vt .mcp-anim--debut .mcp-fenetre__panneau { opacity: 1; transform: translateY(115%); }
            .vt .mcp-onglets { justify-content: flex-start; }
            .vt .mcp-onglet { padding: .7rem 1rem; font-size: .9375rem; }
        }
    </style>
</x-layouts.vitrine>
