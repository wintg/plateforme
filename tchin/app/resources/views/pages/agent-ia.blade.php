@php
    /*
     * La page « Agent IA » de Letou, le paiement agentique de Tchin. Gabarit vitrine, sa propre page.
     * La tête (26 oct. 2026) : une image sombre sans fond (bustes/sombre.html, têtes rondes sans visage, fond transparent
     * pour garder le motif), un arc avec les logos officiels de WhatsApp, ChatGPT, Claude, Excel et Telegram. Aucune animation.
     * 27 oct. 2026 : seule la tête est gardée ; les sections qui suivent sont refaites une à une, selon ses consignes.
     * 28 oct. 2026 : le Samsung sur le fond crème (ChatGPT + carte WhatsApp, Claude + carte Telegram, puis l'appel WhatsApp
     * de Wintg) ; il tourne au défilement (un tour complet à chaque écran, l'écran change quand on voit le dos), chaque écran écrit son titre en haut à gauche et sa description en bas à droite.
     * 28 oct. 2026 : le carrousel horizontal (9 cartes) qui avance au défilement.
     * Le <style> est en BAS : la tête doit rester le premier enfant de <main> (coins collés à l'en-tête).
     */
    // La tête : trois bustes sans visage et, sur l'arc, les endroits où l'on parle à Letou.
    // [nom, couleur, x %, y %, taille %, tracé du logo officiel (Simple Icons, 24 × 24)]
    $logos = [
        ['WhatsApp', '#25D366', 10, 70.4, 12, 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z'],
        ['ChatGPT', '#0D0D0D', 30, 77.6, 14, 'M22.2819 9.8211a5.9847 5.9847 0 0 0-.5157-4.9108 6.0462 6.0462 0 0 0-6.5098-2.9A6.0651 6.0651 0 0 0 4.9807 4.1818a5.9847 5.9847 0 0 0-3.9977 2.9 6.0462 6.0462 0 0 0 .7427 7.0966 5.98 5.98 0 0 0 .511 4.9107 6.051 6.051 0 0 0 6.5146 2.9001A5.9847 5.9847 0 0 0 13.2599 24a6.0557 6.0557 0 0 0 5.7718-4.2058 5.9894 5.9894 0 0 0 3.9977-2.9001 6.0557 6.0557 0 0 0-.7475-7.0729zm-9.022 12.6081a4.4755 4.4755 0 0 1-2.8764-1.0408l.1419-.0804 4.7783-2.7582a.7948.7948 0 0 0 .3927-.6813v-6.7369l2.02 1.1686a.071.071 0 0 1 .038.052v5.5826a4.504 4.504 0 0 1-4.4945 4.4944zm-9.6607-4.1254a4.4708 4.4708 0 0 1-.5346-3.0137l.142.0852 4.783 2.7582a.7712.7712 0 0 0 .7806 0l5.8428-3.3685v2.3324a.0804.0804 0 0 1-.0332.0615L9.74 19.9502a4.4992 4.4992 0 0 1-6.1408-1.6464zM2.3408 7.8956a4.485 4.485 0 0 1 2.3655-1.9728V11.6a.7664.7664 0 0 0 .3879.6765l5.8144 3.3543-2.0201 1.1685a.0757.0757 0 0 1-.071 0l-4.8303-2.7865A4.504 4.504 0 0 1 2.3408 7.872zm16.5963 3.8558L13.1038 8.364 15.1192 7.2a.0757.0757 0 0 1 .071 0l4.8303 2.7913a4.4944 4.4944 0 0 1-.6765 8.1042v-5.6772a.79.79 0 0 0-.407-.667zm2.0107-3.0231l-.142-.0852-4.7735-2.7818a.7759.7759 0 0 0-.7854 0L9.409 9.2297V6.8974a.0662.0662 0 0 1 .0284-.0615l4.8303-2.7866a4.4992 4.4992 0 0 1 6.6802 4.66zM8.3065 12.863l-2.02-1.1638a.0804.0804 0 0 1-.038-.0567V6.0742a4.4992 4.4992 0 0 1 7.3757-3.4537l-.142.0805L8.704 5.459a.7948.7948 0 0 0-.3927.6813zm1.0976-2.3654l2.602-1.4998 2.6069 1.4998v2.9994l-2.5974 1.4997-2.6067-1.4997Z'],
        ['Claude', '#D97757', 50, 80, 16, 'm4.7144 15.9555 4.7174-2.6471.079-.2307-.079-.1275h-.2307l-.7893-.0486-2.6956-.0729-2.3375-.0971-2.2646-.1214-.5707-.1215-.5343-.7042.0546-.3522.4797-.3218.686.0608 1.5179.1032 2.2767.1578 1.6514.0972 2.4468.255h.3886l.0546-.1579-.1336-.0971-.1032-.0972L6.973 9.8356l-2.55-1.6879-1.3356-.9714-.7225-.4918-.3643-.4614-.1578-1.0078.6557-.7225.8803.0607.2246.0607.8925.686 1.9064 1.4754 2.4893 1.8336.3643.3035.1457-.1032.0182-.0728-.164-.2733-1.3539-2.4467-1.445-2.4893-.6435-1.032-.17-.6194c-.0607-.255-.1032-.4674-.1032-.7285L6.287.1335 6.6997 0l.9957.1336.419.3642.6192 1.4147 1.0018 2.2282 1.5543 3.0296.4553.8985.2429.8318.091.255h.1579v-.1457l.1275-1.706.2368-2.0947.2307-2.6957.0789-.7589.3764-.9107.7468-.4918.5828.2793.4797.686-.0668.4433-.2853 1.8517-.5586 2.9021-.3643 1.9429h.2125l.2429-.2429.9835-1.3053 1.6514-2.0643.7286-.8196.85-.9046.5464-.4311h1.0321l.759 1.1293-.34 1.1657-1.0625 1.3478-.8804 1.1414-1.2628 1.7-.7893 1.36.0729.1093.1882-.0183 2.8535-.607 1.5421-.2794 1.8396-.3157.8318.3886.091.3946-.3278.8075-1.967.4857-2.3072.4614-3.4364.8136-.0425.0304.0486.0607 1.5482.1457.6618.0364h1.621l3.0175.2247.7892.522.4736.6376-.079.4857-1.2142.6193-1.6393-.3886-3.825-.9107-1.3113-.3279h-.1822v.1093l1.0929 1.0686 2.0035 1.8092 2.5075 2.3314.1275.5768-.3218.4554-.34-.0486-2.2039-1.6575-.85-.7468-1.9246-1.621h-.1275v.17l.4432.6496 2.3436 3.5214.1214 1.0807-.17.3521-.6071.2125-.6679-.1214-1.3721-1.9246L14.38 17.959l-1.1414-1.9428-.1397.079-.674 7.2552-.3156.3703-.7286.2793-.6071-.4614-.3218-.7468.3218-1.4753.3886-1.9246.3157-1.53.2853-1.9004.17-.6314-.0121-.0425-.1397.0182-1.4328 1.9672-2.1796 2.9446-1.7243 1.8456-.4128.164-.7164-.3704.0667-.6618.4008-.5889 2.386-3.0357 1.4389-1.882.929-1.0868-.0062-.1579h-.0546l-6.3385 4.1164-1.1293.1457-.4857-.4554.0608-.7467.2307-.2429 1.9064-1.3114Z'],
        ['Excel', '#217346', 70, 77.6, 14, 'M23 1.5q.41 0 .7.3.3.29.3.7v19q0 .41-.3.7-.29.3-.7.3H7q-.41 0-.7-.3-.3-.29-.3-.7V18H1q-.41 0-.7-.3-.3-.29-.3-.7V7q0-.41.3-.7Q.58 6 1 6h5V2.5q0-.41.3-.7.29-.3.7-.3zM6 13.28l1.42 2.66h2.14l-2.38-3.87 2.34-3.8H7.46l-1.3 2.4-.05.08-.04.09-.64-1.28-.66-1.29H2.59l2.27 3.82-2.48 3.85h2.16zM14.25 21v-3H7.5v3zm0-4.5v-3.75H12v3.75zm0-5.25V7.5H12v3.75zm0-5.25V3H7.5v3zm8.25 15v-3h-6.75v3zm0-4.5v-3.75h-6.75v3.75zm0-5.25V7.5h-6.75v3.75zm0-5.25V3h-6.75v3Z'],
        ['Telegram', '#26A5E4', 90, 70.4, 12, 'M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z'],
    ];
    $ouvrir = auth()->check() ? route('letou') : '#';
    $profil = auth()->check() ? route('profil') : '#';
    $clicOuvrir = auth()->check() ? '' : "event.preventDefault();window.dispatchEvent(new Event('open-auth'))";
    $f = fn ($n) => number_format((float) $n, 0, ',', "\u{202F}")."\u{00A0}F";
    $tel = 'M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z';
    $micro = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><path d="M12 19v3"/></svg>';
@endphp

<x-layouts.vitrine title="Letou, le paiement agentique de Tchin"
    description="Letou, l’agent de paiement de Tchin : vos clients paient sans quitter leur conversation, dans ChatGPT, Claude, WhatsApp ou Telegram, et vous encaissez, envoyez et suivez votre argent en une phrase. Rien ne part sans votre accord.">

    {{-- ===== La tête : le texte à gauche, une vraie discussion qui se joue à droite ===== --}}
    <section class="panneau panneau--nuit panneau--motif lt-tete" aria-labelledby="titre-letou">
        <div class="lt-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Paiement agentique · Letou</p>
            <h1 id="titre-letou" class="entree" style="--i: 1">Le paiement,<br><em>dans la conversation.</em></h1>
            <p class="lt-tete__chapeau entree" style="--i: 2">Letou est l’agent de paiement de Tchin. Dans ChatGPT, Claude, WhatsApp ou Telegram, vos clients paient sans quitter la discussion. Vous, vous encaissez, envoyez et suivez votre argent en une phrase. Rien ne part sans votre accord.</p>
            <p class="actions lt-tete__actions entree" style="--i: 3">
                <a class="bouton bouton--principal" href="{{ $ouvrir }}" @if ($clicOuvrir) onclick="{{ $clicOuvrir }}" @endif>Parler à Letou <span class="fleche" aria-hidden="true">→</span></a>
                <a class="bouton bouton--contour-clair" href="#histoire">Ce qu’il sait faire</a>
            </p>
        </div>

        <div class="lt-scene" aria-hidden="true">
            <img class="lt-scene__image" src="/images/letou/bustes/sombre.webp?v=1793036294" alt="" width="1600" height="1200">
            <svg class="lt-scene__arc" viewBox="0 0 1000 1000" preserveAspectRatio="none">
                <defs><linearGradient id="lt-arc" x1="0" x2="1" y1="0" y2="0"><stop offset="0" stop-color="#E67A1E" stop-opacity="0"/><stop offset=".18" stop-color="#E67A1E"/><stop offset=".82" stop-color="#E67A1E"/><stop offset="1" stop-color="#E67A1E" stop-opacity="0"/></linearGradient></defs>
                <path id="lt-arc-chemin" d="M 0 650 Q 500 950 1000 650" fill="none" stroke="url(#lt-arc)" stroke-width="2.5"/>
            </svg>
            @foreach ($logos as $k => [$nom, $couleur, $x, $y, $taille, $trace])
                <span class="lt-scene__logo" style="--x: {{ $x }}%; --y: {{ $y }}%; --t: {{ $taille }}%; --k: {{ $k }}" title="{{ $nom }}"><svg viewBox="0 0 24 24" fill="{{ $couleur }}"><path d="{{ $trace }}"/></svg></span>
            @endforeach
        </div>
    </section>

    {{-- ===== Le Samsung : on fait défiler, le téléphone reste à sa place, seul l'écran change.
         1. ChatGPT (le client paie dans la discussion) + notification WhatsApp de Wintg ;
         2. Claude + la même notification, de Telegram ; 3. Wintg appelle le marchand sur WhatsApp.
         [data-de] = écran parcouru à partir duquel l'élément se montre, [data-a] = jusqu'où. ===== --}}
    @php
        $sb = fn (bool $blanc = false) => '<div class="sg-sb'.($blanc ? ' sg-sb--blanc' : '').'"><span>14:32</span><span class="sg-sb__ico">'
            .'<svg viewBox="0 0 16 12"><path d="M8 11.6 5.7 9.2a3.3 3.3 0 0 1 4.6 0L8 11.6zM3.6 7.1a6.3 6.3 0 0 1 8.8 0l-1.3 1.3a4.5 4.5 0 0 0-6.2 0L3.6 7.1zM1.3 4.8a9.5 9.5 0 0 1 13.4 0l-1.3 1.3a7.7 7.7 0 0 0-10.8 0L1.3 4.8z"/></svg>'
            .'<svg viewBox="0 0 14 14"><path d="M13 1v12H1z"/></svg>'
            .'<b>87%</b><svg class="sg-sb__pile" viewBox="0 0 12 22"><rect x="3.5" y="0" width="5" height="2" rx=".6"/><rect x="1" y="1.6" width="10" height="20" rx="2.2" fill="none" stroke="currentColor" stroke-width="1.4"/><rect x="2.6" y="5" width="6.8" height="15" rx="1"/></svg>'
            .'</span></div>';
        $geste = fn (bool $blanc = false) => '<i class="sg-geste'.($blanc ? ' sg-geste--blanc' : '').'"></i>';
        // La notification de One UI : l'icône et le nom de l'application, puis Wintg et son message (le logo à droite)
        // La carte qui flotte devant le téléphone, à moitié dehors (pas une notification) : l'application, puis Wintg et son message
        $carte = fn (string $app, string $cle, string $trace, string $de, string $a) => '<div class="sg-carte sg-carte--'.$cle.'" data-de="'.$de.'" data-a="'.$a.'">'
            .'<p class="sg-carte__app"><span class="sg-carte__ico"><svg viewBox="0 0 24 24"><path d="'.$trace.'"/></svg></span>'.$app.'</p>'
            .'<div class="sg-carte__msg"><img src="/images/letou/wintg.svg" alt="" width="40" height="40"><div><b>Wintg</b><span>Voici votre lien de paiement que je viens de créer.</span></div></div></div>';
        // Chaque écran : [titre (écrit lettre à lettre, en haut à gauche), description (en bas à droite)]
        $etapes = [
            ['Le paiement, dans ChatGPT.', 'Vos clients choisissent et paient sans quitter la discussion. Sur WhatsApp, Wintg vous envoie le lien de paiement qu’il vient de créer.'],
            ['Dans Claude aussi.', 'La vraie page de paiement Tchin s’ouvre dans la conversation. Sur Telegram, vos liens arrivent de la même façon.'],
            ['Wintg vous appelle sur WhatsApp.', 'Une vente, un paiement qui échoue : quand quelque chose demande votre attention, Wintg vous appelle, avec sa voix.'],
        ];
        $gptHaut = '<div class="lt-gpt-haut"><svg viewBox="0 0 24 24"><path d="M4 8h16M4 15h10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><strong>ChatGPT <small>›</small></strong><svg viewBox="0 0 24 24"><path d="M12 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M17.5 3.5a2 2 0 0 1 3 3L12 15l-4 1 1-4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></div>';
        $gptBas = '<div class="lt-gpt-bas"><span><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>Demander à ChatGPT</span>'.$micro.'<i><svg viewBox="0 0 24 24"><path d="M6 10v4M10 7v10M14 9v6M18 11v2" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/></svg></i></div>';
        $claudeHaut = '<div class="lt-cl-haut"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><strong>Claude</strong><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M12 8v8M8 12h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></div>';
        $claudeBas = '<div class="lt-cl-bas"><span>Répondre à Claude…</span><div><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><i><svg viewBox="0 0 24 24"><path d="M12 19V6M6 11l6-6 6 6" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></i></div></div>';
        $wax = 'style="--w1: #E67A1E; --w2: #3A1C0A; --wf: #F7D9B5"';
    @endphp
    <section class="lt-sam" id="histoire" aria-label="Letou dans ChatGPT, Claude, WhatsApp et Telegram" data-lt-sam>
        <div class="lt-sam__cadre" data-etapes="{{ json_encode($etapes, JSON_UNESCAPED_UNICODE) }}">
            <h2 class="lt-sam__titre" data-lt-titre>{{ $etapes[0][0] }}</h2>
            <p class="lt-sam__texte" data-lt-texte>{{ $etapes[0][1] }}</p>
            <div class="sg-scene" aria-hidden="true">
                <i class="sg-ombre"></i>
                <div class="sg" data-sg>
                    @for ($k = 20; $k >= 1; $k--)
                        <i @class(['sg__tranche', 'sg__tranche--boutons' => $k >= 6 && $k <= 15, 'sg__tranche--dos' => $k === 20]) style="--k: {{ $k }}">@if ($k === 20)<span class="sg__objectifs"><b></b><b></b><b></b><b class="petit"></b><u></u></span><em class="sg__marque">SAMSUNG</em>@endif</i>
                    @endfor
                    <div class="sg__face">
                        <div class="sg__ecran">

                            {{-- 1. ChatGPT : le client paie dans la discussion --}}
                            <div class="lt-app lt-app--gpt" data-de="-9" data-a="1.2">
                                {!! $sb() !!}{!! $gptHaut !!}
                                <div class="lt-gpt-fil">
                                    <p class="lt-gpt-moi" data-de="-.6">Je veux le pagne wax royal d’Awa Couture, livré à Lomé.</p>
                                    <p class="lt-gpt-rep" data-de="-.3">Voici votre commande chez <b>Awa Couture</b>. Vous pouvez la payer ici, avec votre Mobile Money&nbsp;:</p>
                                    <div class="lt-tc sg-x" data-de="0" data-a=".7">
                                        <p class="lt-tc__marchand"><span>AC</span>Awa Couture <small>· via Tchin</small></p>
                                        <div class="lt-tc__article"><i class="lt-wax" {!! $wax !!}></i><span><b>Pagne wax royal</b><small>6 yards · Coton</small></span><em>− 1 +</em></div>
                                        <p class="lt-tc__ligne"><img src="/images/operators/yas.jpg" alt="" width="48" height="48"><span>Yas Mobile Money<small>•• •• 34 56</small></span><b>›</b></p>
                                        <p class="lt-tc__ligne"><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="9.5" r="2.4" fill="none" stroke="currentColor" stroke-width="1.7"/></svg><span>Livraison à Lomé, Bè<small>Demain</small></span><b>›</b></p>
                                        <p class="lt-tc__total"><span>Total</span><strong>{{ $f(15000) }}</strong></p>
                                        <p class="lt-tc__btn sg-x" data-de="-9" data-a=".45">Payer avec Tchin</p>
                                        <p class="lt-tc__btn lt-tc__btn--attente sg-x" data-de=".45" data-a=".7">Validez sur votre téléphone…</p>
                                    </div>
                                    <div class="lt-tc lt-tc--fait sg-x" data-de=".7">
                                        <p class="lt-tc__ok"><i>✓</i>Achat effectué</p>
                                        <div class="lt-tc__article"><i class="lt-wax" {!! $wax !!}></i><span><b>Pagne wax royal</b><small>Awa Couture · Yas</small></span><strong>{{ $f(15000) }}</strong></div>
                                    </div>
                                    <p class="lt-gpt-rep" data-de=".82">C’est payé. Awa Couture prépare votre pagne, livré demain à Lomé.</p>
                                </div>
                                {!! $gptBas !!}{!! $geste() !!}
                            </div>

                            {{-- 2. Claude : la vraie page de paiement Tchin dans la discussion --}}
                            <div class="lt-app lt-app--claude" data-de="1.2" data-a="2.3">
                                {!! $sb() !!}{!! $claudeHaut !!}
                                <div class="lt-cl-fil">
                                    <p class="lt-cl-moi">Paie le t-shirt Tchin de la boutique démo.</p>
                                    <p class="lt-cl-rep" data-de="1.42">Voici la page de paiement sécurisée de Tchin. Choisissez votre pays et votre numéro&nbsp;:</p>
                                    <div class="lt-cl-app" data-de="1.5">
                                        <p class="lt-cl-app__haut"><img src="/images/tchin.png" alt="" width="32" height="32">Tchin <small>· application</small></p>
                                        <div class="lt-cl-app__vue">
                                            <img class="sg-x" data-de="-9" data-a="1.68" src="/images/letou/paie/paie-1.webp" alt="" width="780" height="1560">
                                            <img class="sg-x sg-bas" data-de="1.68" data-a="1.85" src="/images/letou/paie/paie-2.webp" alt="" width="780" height="1560">
                                            <img class="sg-x sg-bas" data-de="1.85" src="/images/letou/paie/paie-3.webp" alt="" width="780" height="1560">
                                        </div>
                                    </div>
                                    <div class="lt-cl-reussi" data-de="1.96"><i>✓</i><div><b>Paiement réussi</b><small>{{ $f(5209) }} · Boutique démo · Yas</small></div></div>
                                    <p class="lt-cl-rep" data-de="2.03">C’est payé. Le reçu est parti par e-mail, et la boutique est prévenue.</p>
                                </div>
                                {!! $claudeBas !!}{!! $geste() !!}
                            </div>

                            {{-- 3. Wintg appelle le marchand sur WhatsApp : l'appel arrive, puis la conversation --}}
                            <div class="lt-app lt-app--appel" data-de="2.3">
                                {!! $sb(true) !!}
                                <p class="sg-ap-chiffre"><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2" fill="currentColor"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>Chiffré de bout en bout</p>
                                <strong class="sg-ap-nom">Wintg</strong>
                                <small class="sg-ap-etat sg-x" data-de="-9" data-a="2.85">Appel vocal WhatsApp</small>
                                <small class="sg-ap-etat sg-x" data-de="2.85" data-chrono>00:00</small>
                                <span class="sg-ap-av"><i data-de="2.85"></i><i data-de="2.85"></i><img src="/images/letou/wintg.svg" alt="" width="200" height="200"></span>
                                <p class="sg-ap-dit" data-de="2.95">« Bonjour Awa, ici Wintg. Vous venez de recevoir 15&#8239;000&nbsp;F pour le pagne wax royal, payé avec Yas. »</p>
                                <div class="sg-ap-entrant sg-x" data-de="-9" data-a="2.85">
                                    <span><i class="rouge"><svg viewBox="0 0 24 24"><path d="{{ $tel }}" fill="currentColor" transform="rotate(135 12 12)"/></svg></i>Refuser</span>
                                    <span><i class="gris"><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-5.1A8 8 0 1 1 21 12z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></i>Message</span>
                                    <span><i class="vert"><svg viewBox="0 0 24 24"><path d="{{ $tel }}" fill="currentColor"/></svg></i>Accepter</span>
                                </div>
                                <div class="lt-ap-barre sg-x" data-de="2.85">
                                    <i><svg viewBox="0 0 24 24"><circle cx="6" cy="12" r="1.6" fill="currentColor"/><circle cx="12" cy="12" r="1.6" fill="currentColor"/><circle cx="18" cy="12" r="1.6" fill="currentColor"/></svg></i>
                                    <i><svg viewBox="0 0 24 24"><rect x="2" y="6" width="13" height="12" rx="3" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M15 10.5 21 7v10l-6-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></i>
                                    <i class="actif"><svg viewBox="0 0 24 24"><path d="M11 5 6 9H2v6h4l5 4V5z" fill="currentColor"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></i>
                                    <i>{!! $micro !!}</i>
                                    <i class="rouge"><svg viewBox="0 0 24 24"><path d="{{ $tel }}" fill="currentColor" transform="rotate(135 12 12)"/></svg></i>
                                </div>
                                {!! $geste(true) !!}
                            </div>
                        </div>
                        <i class="sg__camera"></i>
                    </div>
                    {{-- Hors de l'écran : la carte WhatsApp, puis la carte Telegram --}}
                    {!! $carte('WhatsApp', 'wa', $logos[0][5], '.12', '1') !!}
                    {!! $carte('Telegram', 'tg', $logos[4][5], '1.45', '2.1') !!}
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Le carrousel (28 oct. 2026, dicté) : toutes les cartes sur une ligne, sur le fond crème ; on fait défiler
         vers le bas et la ligne avance vers la gauche (le cadre reste collé à l'écran). La carte du milieu est nette,
         les autres pâlissent. Chaque illustration est posée sur le fond de la tête (nuit + motif), au design de la page Letou. ===== --}}
    @php
        $v = fn (string $etat) => '/images/letou/'.$etat.'.webp';
        $ok = '<svg viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $logo = fn (int $k, string $taille = '1.4em') => '<svg viewBox="0 0 24 24" style="width: '.$taille.'; height: '.$taille.'" fill="'.$logos[$k][1].'"><path d="'.$logos[$k][5].'"/></svg>';
        $points = '<i class="lc-points lc-points--a"></i><i class="lc-points lc-points--b"></i>';
        // [titre, description] : l'illustration de chaque carte suit, dans le même ordre
        $cartes = [
            ['Votre app IA, paiement inclus.', 'Créez l’assistant de votre boutique. Il conseille, il vend, et le paiement Tchin est déjà dedans.'],
            ['Vendez depuis ChatGPT et Claude.', 'Vos clients achètent dans ChatGPT, Claude et les autres IA, sans quitter la conversation.'],
            ['Il relance vos clients.', 'Un paiement oublié ? Letou envoie au client un e-mail de rappel, avec le lien pour payer.'],
            ['Discutez avec Letou dans Tchin.', 'Vos ventes, vos liens, vos retraits : demandez en une phrase. Il prépare, vous confirmez.'],
            ['Une seule mémoire pour tous.', 'Le client qui ne décroche jamais, le réseau qui refuse, l’adresse qui revient : Letou s’en souvient et apprend chaque jour.'],
            ['Exactement ce que vous approuvez.', 'Vous fixez les règles une fois. Letou les suit, sans improviser.'],
            ['Dites-le, c’est prêt.', 'Parlez à Letou de vive voix. Il comprend, répond et prépare l’action.'],
            ['Branchez vos outils.', 'WhatsApp, Telegram, Excel, ChatGPT, Claude : Letou travaille avec ce que vous utilisez déjà.'],
            ['Tout est dans la chronologie.', 'Chaque action est notée, avec l’heure. Vous voyez ce qui a été fait, et quand.'],
        ];
        $insecableC = fn (string $t) => str_replace([' ?', ' :', ' »', '« '], ["\u{00A0}?", "\u{00A0}:", "\u{00A0}»", "«\u{00A0}"], $t);
        $cartes = array_map(fn ($c) => array_map($insecableC, $c), $cartes);
    @endphp
    <section class="lt-car" aria-label="Ce que fait Letou" data-lt-car style="--n: {{ count($cartes) }}">
        <div class="lt-car__cadre">
            <div class="lt-car__piste" data-piste>

                {{-- 1. Votre app IA : l'assistant de la boutique, le paiement dedans ; le paiement arrive --}}
                <article @class(['lc-carte', 'actif']) data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico lc-tag__ico--lettre">A</span>Boutique Ama · Assistant</p>
                        <div class="lc-fen lc-fil lc-fen--etroite">
                            <p class="lc-moi">Une robe wax pour un mariage&nbsp;?</p>
                            <div class="lc-rep"><span class="lc-av lc-av--lettre">A</span><div><p>J’ai ce qu’il vous faut&nbsp;:</p>
                                <p class="lc-produit"><i></i><span><b>Robe wax</b><small>Taille M</small></span><strong>{{ $f(15000) }}</strong></p>
                                <p class="lc-payer"><span>Payer {{ $f(15000) }}</span><small>Paiement Tchin · Mobile Money</small></p>
                            </div></div>
                        </div>
                        <p class="lc-flotte" style="right: -11%; top: 44%; --d: .55s"><b class="lc-vert">{!! $ok !!}</b><span><b>Paiement reçu</b><small>{{ $f(15000) }} · Yas</small></span></p>
                    </div></div>
                    <h3>{{ $cartes[0][0] }}</h3>
                    <p>{{ $cartes[0][1] }}</p>
                </article>

                {{-- 2. Vendre depuis les IA : ChatGPT derrière, Claude devant, les autres IA par le connecteur --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico">{!! $logo(1, '1.1em') !!}</span>Ventes dans les IA</p>
                        <div class="lc-ia">
                            <div class="lc-fen lc-ia__gpt">
                                <p class="lc-ia__haut">{!! $logo(1, '1.2em') !!}ChatGPT</p>
                                <div class="lc-ia__tc"><p><span><b>Pagne wax royal</b><small>Awa Couture · via Tchin</small></span><strong>{{ $f(15000) }}</strong></p><em>Payer avec Tchin</em></div>
                            </div>
                            <div class="lc-fen lc-ia__claude">
                                <p class="lc-ia__haut">{!! $logo(2, '1.2em') !!}Claude</p>
                                <p class="lc-ia__ok"><b class="lc-vert">{!! $ok !!}</b><span><b>Paiement réussi</b><small>{{ $f(5209) }} · Boutique démo</small></span></p>
                            </div>
                        </div>
                        <p class="lc-flotte lc-flotte--sombre" style="right: -9%; top: 1.2em; --d: .5s"><span class="lc-mcp">MCP</span><span><b>Et les autres IA</b><small>avec le connecteur Tchin</small></span></p>
                    </div></div>
                    <h3>{{ $cartes[1][0] }}</h3>
                    <p>{{ $cartes[1][1] }}</p>
                </article>

                {{-- 3. La relance par e-mail : l'e-mail part, le client paie --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico"><svg viewBox="0 0 24 24" fill="none" stroke="#3A1C0A" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/></svg></span>Rappel de paiement</p>
                        <div class="lc-fen lc-mail lc-fen--etroite">
                            <p class="lc-mail__de"><img src="{{ $v('salut') }}" alt="" width="64" height="64"><span><b>Letou · Tchin</b><small>À : kofi.mensah@…</small></span><em>09:00</em></p>
                            <p class="lc-mail__objet">Votre commande vous attend</p>
                            <p class="lc-mail__texte">Bonjour Kofi, votre paiement de {{ $f(15000) }} pour Boutique Ama n’est pas encore fait.</p>
                            <p class="lc-mail__btn">Payer maintenant</p>
                        </div>
                        <p class="lc-flotte lc-flotte--orange" style="right: -9%; top: 1.2em; --d: .35s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/></svg>Envoyé à 09:00</p>
                        <p class="lc-flotte" style="right: -11%; top: 46%; --d: .8s"><b class="lc-vert">{!! $ok !!}</b><span><b>Kofi a payé</b><small>{{ $f(15000) }} · 09:14</small></span></p>
                    </div></div>
                    <h3>{{ $cartes[2][0] }}</h3>
                    <p>{{ $cartes[2][1] }}</p>
                </article>

                {{-- 4. Discuter avec Letou dans Tchin : il prépare, la carte « À confirmer » arrive --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico lc-tag__ico--visage"><img src="{{ $v('salut') }}" alt="" width="64" height="64"></span>Letou dans Tchin</p>
                        <div class="lc-fen lc-fil lc-fen--etroite">
                            <p class="lc-moi">Crée un lien de 15&#8239;000&nbsp;F pour la robe d’Ama.</p>
                            <div class="lc-rep"><img src="{{ $v('content') }}" alt="" width="64" height="64"><div><p>C’est prêt. Je le crée dès que vous confirmez.</p></div></div>
                            <p class="lc-saisie"><span>Demandez à Letou…</span><i><svg viewBox="0 0 24 24"><path d="M12 19V6M6 11l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></i></p>
                        </div>
                        <div class="lc-flotte lc-confirmer" style="right: -11%; top: 30%; --d: .5s">
                            <small>À confirmer</small><b>Lien de paiement</b>
                            <p><span>Robe wax · Ama</span><strong>{{ $f(15000) }}</strong></p>
                            <p class="lc-confirmer__btns"><i>Annuler</i><i class="oui">Confirmer</i></p>
                        </div>
                    </div></div>
                    <h3>{{ $cartes[3][0] }}</h3>
                    <p>{{ $cartes[3][1] }}</p>
                </article>

                {{-- 5. Une seule mémoire : la fiche du client et Letou qui apprend --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico lc-tag__ico--visage"><img src="{{ $v('reflexion') }}" alt="" width="64" height="64"></span>Mémoire de Letou</p>
                        <div class="lc-fen lc-memoire">
                            <p class="lc-memoire__qui"><span class="lc-memoire__av">KM</span><span><b>Kofi Mensah</b><small>Lomé · client depuis mars</small></span></p>
                            <p class="lc-memoire__note"><i></i>Ne décroche jamais. <b>Indisponible</b></p>
                            <p class="lc-memoire__note"><i></i>Moov refusé deux fois. <b>Préfère Yas</b></p>
                            <p class="lc-memoire__note"><i></i>Adresse fausse. <b>Retour ×2</b></p>
                        </div>
                        <div class="lc-apprend">
                            <p class="lc-apprend__etat"><i></i>Apprentissage en cours</p>
                            <div class="lc-apprend__visages">
                                @foreach (['content', 'ecoute', 'recherche', 'reflexion', 'sourire'] as $k => $etat)
                                    <img src="{{ $v($etat) }}" alt="" width="64" height="64" style="--k: {{ $k }}">
                                @endforeach
                                <span></span>
                            </div>
                        </div>
                    </div></div>
                    <h3>{{ $cartes[4][0] }}</h3>
                    <p>{{ $cartes[4][1] }}</p>
                </article>

                {{-- 6. Les approbations : les interrupteurs s'allument, l'argent qui sort attend le Tchin PIN --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico"><svg viewBox="0 0 24 24" fill="none" stroke="#3A1C0A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5.5c0 4.2 2.9 7.7 7 9.5 4.1-1.8 7-5.3 7-9.5V6z"/><path d="m9 12 2.2 2.2L15.5 10"/></svg></span>Approbations</p>
                        <div class="lc-fen lc-regles">
                            @foreach (['Créer des liens de paiement', 'Relancer par e-mail', 'Rapport du soir', 'Appels WhatsApp', 'Retraits'] as $k => $regle)
                                <p style="--k: {{ $k }}">{{ $regle }}<i></i></p>
                            @endforeach
                        </div>
                        <div class="lc-flotte lc-pin" style="right: -11%; top: 40%; --d: 1.2s">
                            <small>Retrait · Tchin PIN</small>
                            <p>@for ($i = 0; $i < 6; $i++)<i style="--k: {{ $i }}"></i>@endfor</p>
                        </div>
                    </div></div>
                    <h3>{{ $cartes[5][0] }}</h3>
                    <p>{{ $cartes[5][1] }}</p>
                </article>

                {{-- 7. La voix : Letou écoute, puis le lien est créé --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui lc-ui--centre">
                        <p class="lc-tag"><span class="lc-tag__ico">{!! $micro !!}</span>Discussion vocale</p>
                        <div class="lc-voix">
                            <div class="lc-voix__onde">
                                @for ($i = 0; $i < 10; $i++)<i style="--k: {{ $i }}"></i>@endfor
                                <span class="lc-voix__orbe"><b></b><b></b><img src="{{ $v('parle') }}" alt="" width="160" height="160"></span>
                                @for ($i = 0; $i < 10; $i++)<i style="--k: {{ 9 - $i }}"></i>@endfor
                            </div>
                            <p class="lc-voix__dit">« Crée un lien de 15&#8239;000&nbsp;F pour Ama. »</p>
                        </div>
                        <p class="lc-flotte" style="right: -7%; top: 1.4em; --d: .9s"><b class="lc-vert">{!! $ok !!}</b><span><b>Lien créé</b><small>tchin.tech/pay/… · {{ $f(15000) }}</small></span></p>
                    </div></div>
                    <h3>{{ $cartes[6][0] }}</h3>
                    <p>{{ $cartes[6][1] }}</p>
                </article>

                {{-- 8. Les outils : Letou au centre, relié à chaque outil --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui lc-ui--centre">
                        <p class="lc-tag"><span class="lc-tag__ico"><svg viewBox="0 0 24 24" fill="none" stroke="#3A1C0A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 7V3M15 7V3M7 7h10v4a5 5 0 0 1-10 0z"/><path d="M12 16v5"/></svg></span>Outils connectés</p>
                        <div class="lc-hub">
                            @php $places = [[50, 9], [86, 30], [86, 72], [50, 92], [14, 72], [14, 30]]; @endphp
                            <svg class="lc-hub__fils" viewBox="0 0 100 100" preserveAspectRatio="none">
                                @foreach ($places as [$x, $y])<path d="M50 51 L{{ $x }} {{ $y }}" pathLength="100"/>@endforeach
                            </svg>
                            <span class="lc-hub__centre"><img src="{{ $v('sourire') }}" alt="" width="96" height="96"></span>
                            @foreach ([[0, 'WhatsApp'], [4, 'Telegram'], [3, 'Excel'], [-1, 'API Tchin'], [2, 'Claude'], [1, 'ChatGPT']] as $k => [$l, $nom])
                                <span class="lc-hub__outil" style="left: {{ $places[$k][0] }}%; top: {{ $places[$k][1] }}%; --k: {{ $k }}">
                                    @if ($l >= 0){!! $logo($l, '1.5em') !!}@else<em>API</em>@endif<small>{{ $nom }}</small><i></i>
                                </span>
                            @endforeach
                        </div>
                    </div></div>
                    <h3>{{ $cartes[7][0] }}</h3>
                    <p>{{ $cartes[7][1] }}</p>
                </article>

                {{-- 9. La chronologie : la journée de Letou, l'action en cours en orange --}}
                <article class="lc-carte" data-carte>
                    <div class="lc-scene" aria-hidden="true">{!! $points !!}<div class="lc-ui">
                        <p class="lc-tag"><span class="lc-tag__ico"><svg viewBox="0 0 24 24" fill="none" stroke="#3A1C0A" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>Chronologie</p>
                        <div class="lc-fen lc-chrono">
                            @foreach ([['08:00', 'Rapport du matin envoyé', ''], ['10:12', 'Lien créé', $f(15000)], ['10:40', 'Paiement reçu', 'Yas'], ['14:32', 'Appel WhatsApp à Ama', 'en cours'], ['20:00', 'Fichier Excel du jour', 'prévu']] as $k => [$heure, $quoi, $plus])
                                <p @class(['maintenant' => $k === 3, 'plus-tard' => $k === 4]) style="--k: {{ $k }}"><em>{{ $heure }}</em><i></i><span>{{ $quoi }}@if ($plus)<small>{{ $plus }}</small>@endif</span></p>
                            @endforeach
                        </div>
                        <p class="lc-flotte lc-flotte--sombre" style="right: -10%; top: 1.1em; --d: .5s"><span class="lc-compte">5</span><span><b>Actions aujourd’hui</b><small>toutes notées</small></span></p>
                    </div></div>
                    <h3>{{ $cartes[8][0] }}</h3>
                    <p>{{ $cartes[8][1] }}</p>
                </article>
            </div>

            <div class="lt-car__nav">
                <button type="button" class="lt-car__fleche" data-car-avant aria-label="Carte précédente"><svg viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                <span class="lt-car__barre" aria-hidden="true"><i data-car-barre></i></span>
                <button type="button" class="lt-car__fleche" data-car-apres aria-label="Carte suivante"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
            </div>
        </div>
    </section>

    <style>
        .vt .lt-tete { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: clamp(2rem, 5vw, 5rem); align-items: center; }
        .vt .lt-tete__texte { padding: clamp(2.5rem, 6vw, 6rem) 0 clamp(2rem, 4vw, 4rem); }
        .vt .lt-tete h1 { font-size: clamp(2.6rem, 4.6vw, 5.75rem); line-height: 1.04; letter-spacing: -.01em; }
        .vt .lt-tete h1 em { font-style: normal; color: var(--orange); }
        .vt .lt-tete__chapeau { margin-top: 1.75rem; font-size: clamp(1.0625rem, 1.4vw, 1.375rem); line-height: 1.5; color: var(--argile); max-width: 44ch; }
        .vt .lt-tete__actions { margin-top: 2rem; }

        /* La scène de la tête : trois bustes, l'arc et ses logos */
        .vt .lt-scene { position: relative; width: min(100%, 38rem); aspect-ratio: 1; justify-self: center; }
        .vt .lt-scene__image { position: absolute; top: 0; left: -16.67%; width: 133.33%; max-width: none; height: 100%; }
        .vt .lt-scene__arc { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 3; overflow: visible; }
        .vt .lt-scene__logo { position: absolute; left: var(--x); top: var(--y); z-index: 4; display: grid; place-items: center; width: var(--t); aspect-ratio: 1; border-radius: 50%; background: var(--blanc-pur); transform: translate(-50%, -50%); }
        .vt .lt-scene__logo svg { width: 50%; height: 50%; }

        @media (max-width: 900px) {
            .vt .lt-tete { grid-template-columns: minmax(0, 1fr); }
            .vt .lt-tete__texte { padding-bottom: 0; }
            .vt .lt-scene { margin-bottom: 1.5rem; }
        }
        .vt .lt-wax { display: block; background: radial-gradient(circle at 50% 50%, var(--w1) 0 22%, transparent 23% 31%, var(--w2) 32% 38%, transparent 39%) 0 0 / 50% 50%, radial-gradient(circle at 50% 50%, var(--w2) 0 10%, transparent 11%) 25% 25% / 50% 50%, var(--wf); }
        .vt .lt-ap-barre { display: flex; justify-content: space-between; gap: .35em; width: 88%; margin: auto 0 3.2em; padding: .7em .8em; border-radius: 1.6em; background: rgba(255, 255, 255, .12); }
        .vt .lt-ap-barre i { display: grid; place-items: center; width: 2.75em; height: 2.75em; border-radius: 50%; background: rgba(255, 255, 255, .14); color: #FFFFFF; }
        .vt .lt-ap-barre i.actif { background: #FFFFFF; color: #111111; }
        .vt .lt-ap-barre i.rouge { background: #EA3B2E; }
        .vt .lt-ap-barre svg { width: 50%; height: 50%; }
        .vt .lt-app--gpt { background: #FFFFFF; }
        .vt .lt-gpt-haut { display: flex; align-items: center; gap: .7em; flex: none; padding: .35em 1em .7em; }
        .vt .lt-gpt-haut svg { width: 1.45em; height: 1.45em; flex: none; color: #0D0D0D; }
        .vt .lt-gpt-haut strong { flex: 1; font-weight: 600; font-size: 1.12em; }
        .vt .lt-gpt-haut strong small { font-weight: 400; color: #8F8F8F; }
        .vt .lt-gpt-fil { flex: 1; display: flex; flex-direction: column; gap: .8em; padding: .4em 1em; overflow: hidden; }
        .vt .lt-gpt-moi { align-self: flex-end; max-width: 80%; margin: 0; padding: .6em .9em; border-radius: 1.3em; background: #F4F4F4; font-size: .95em; }
        .vt .lt-gpt-rep { margin: 0; font-size: .95em; line-height: 1.45; color: #0D0D0D; }
        .vt .lt-gpt-rep b { font-weight: 600; }
        @keyframes lt-reflet { to { background-position: -150% 0; } }
        .vt .lt-gpt-produits { display: flex; gap: .55em; margin-right: -1em; overflow: hidden; }
        .vt .lt-gpt-produits span { flex: none; width: 43%; font-size: .78em; }
        .vt .lt-gpt-produits i { aspect-ratio: 1; margin-bottom: .4em; border-radius: .8em; }
        .vt .lt-gpt-produits b { display: block; font-weight: 600; font-size: 1.05em; }
        .vt .lt-gpt-produits small { color: #8F8F8F; }
        .vt .lt-tc { display: flex; flex-direction: column; gap: .55em; padding: .9em; border-radius: 1.2em; border: .06em solid #E5E5E5; box-shadow: 0 .4em 1.4em -.6em rgba(0, 0, 0, .18); font-size: .88em; }
        .vt .lt-tc__marchand { display: flex; align-items: center; justify-content: center; gap: .4em; margin: 0 0 .2em; font-weight: 600; }
        .vt .lt-tc__marchand span { display: grid; place-items: center; width: 1.8em; height: 1.8em; border-radius: 50%; background: var(--orange); color: var(--cacao); font-size: .75em; }
        .vt .lt-tc__marchand small { font-weight: 400; color: #8F8F8F; }
        .vt .lt-tc__article { display: grid; grid-template-columns: 3.2em minmax(0, 1fr) auto; gap: .6em; align-items: center; }
        .vt .lt-tc__article i { aspect-ratio: 1; border-radius: .6em; }
        .vt .lt-tc__article b { display: block; font-weight: 600; }
        .vt .lt-tc__article small { color: #8F8F8F; font-size: .9em; }
        .vt .lt-tc__article em { padding: .2em .55em; border-radius: 99em; border: .06em solid #E5E5E5; font-style: normal; color: #5D5D5D; }
        .vt .lt-tc__ligne { display: grid; grid-template-columns: 1.6em minmax(0, 1fr) auto; gap: .6em; align-items: center; margin: 0; padding-top: .55em; border-top: .06em solid #F0F0F0; }
        .vt .lt-tc__ligne img, .vt .lt-tc__ligne svg { width: 1.6em; height: 1.6em; border-radius: 50%; object-fit: cover; color: #5D5D5D; }
        .vt .lt-tc__ligne small { display: block; color: #8F8F8F; font-size: .9em; }
        .vt .lt-tc__ligne b { color: #B4B4B4; font-weight: 400; }
        .vt .lt-tc__total { display: flex; justify-content: space-between; margin: 0; padding-top: .55em; border-top: .06em solid #F0F0F0; font-weight: 600; }
        .vt .lt-tc__btn { margin: .1em 0 0; padding: .75em; border-radius: 99em; background: #0D0D0D; color: #FFFFFF; text-align: center; font-weight: 600; }
        .vt .lt-tc__btn--attente { background: #5D5D5D; }
        .vt .lt-tc__ok { display: flex; align-items: center; gap: .45em; margin: 0; font-weight: 600; }
        .vt .lt-tc__ok i { display: grid; place-items: center; width: 1.4em; height: 1.4em; border-radius: 50%; background: #10A37F; color: #FFFFFF; font-style: normal; font-size: .85em; }
        .vt .lt-gpt-bas { display: flex; align-items: center; gap: .6em; flex: none; margin: 0 .8em 2.4em; padding: .5em .5em .5em .8em; border-radius: 1.6em; border: .06em solid #E5E5E5; box-shadow: 0 .2em .8em -.4em rgba(0, 0, 0, .15); color: #5D5D5D; }
        .vt .lt-gpt-bas span { flex: 1; display: flex; align-items: center; gap: .55em; color: #8F8F8F; font-size: .95em; }
        .vt .lt-gpt-bas span svg, .vt .lt-gpt-bas > svg { width: 1.35em; height: 1.35em; flex: none; color: #0D0D0D; }
        .vt .lt-gpt-bas i { display: grid; place-items: center; width: 2.1em; height: 2.1em; border-radius: 50%; background: #0D0D0D; }
        .vt .lt-gpt-bas i svg { width: 60%; height: 60%; }

        /* Claude */
        .vt .lt-app--claude { background: #FAF9F5; }
        .vt .lt-cl-haut { display: flex; align-items: center; gap: .7em; flex: none; padding: .35em 1em .7em; color: #3D3929; }
        .vt .lt-cl-haut svg { width: 1.4em; height: 1.4em; flex: none; }
        .vt .lt-cl-haut strong { flex: 1; text-align: center; font-weight: 600; font-size: 1.05em; color: #1F1E1D; }
        .vt .lt-cl-fil { flex: 1; display: flex; flex-direction: column; gap: .75em; padding: .4em 1em; overflow: hidden; }
        .vt .lt-cl-moi { align-self: flex-end; max-width: 80%; margin: 0; padding: .6em .85em; border-radius: 1.1em; background: #F0EEE6; font-size: .93em; color: #1F1E1D; }
        .vt .lt-cl-rep { margin: 0; font: 400 1em/1.45 Georgia, "Times New Roman", serif; color: #1F1E1D; }
        .vt .lt-cl-app { flex: 1; min-height: 0; display: flex; flex-direction: column; overflow: hidden; border-radius: 1em; border: .06em solid #E5E1D6; background: #FFFFFF; }
        .vt .lt-cl-app__haut { display: flex; align-items: center; gap: .4em; flex: none; margin: 0; padding: .45em .7em; border-bottom: .06em solid #EFEBE2; font-size: .78em; font-weight: 600; color: #3D3929; }
        .vt .lt-cl-app__haut img { width: 1.3em; height: 1.3em; border-radius: .3em; }
        .vt .lt-cl-app__haut small { font-weight: 400; color: #8A8778; }
        .vt .lt-cl-app__vue { position: relative; flex: 1; min-height: 0; overflow: hidden; background: #FFF8EF; }
        .vt .lt-cl-app__vue img { display: block; width: 100%; height: auto; }
        .vt .lt-cl-reussi { display: flex; align-items: center; gap: .6em; padding: .7em .8em; border-radius: 1em; background: #FFFFFF; border: .06em solid #E5E1D6; font-size: .88em; }
        .vt .lt-cl-reussi i { display: grid; place-items: center; flex: none; width: 1.9em; height: 1.9em; border-radius: 50%; background: #2E7D4C; color: #FFFFFF; font-style: normal; }
        .vt .lt-cl-reussi b { display: block; font-weight: 600; }
        .vt .lt-cl-reussi small { color: #6E6A5E; }
        .vt .lt-cl-bas { flex: none; margin: 0 .8em 2.4em; padding: .7em .8em .55em; border-radius: 1.3em; background: #FFFFFF; border: .06em solid #E5E1D6; box-shadow: 0 .2em .8em -.4em rgba(60, 50, 20, .2); }
        .vt .lt-cl-bas span { display: block; font-size: .92em; color: #9A968A; }
        .vt .lt-cl-bas div { display: flex; justify-content: space-between; align-items: center; margin-top: .6em; color: #6E6A5E; }
        .vt .lt-cl-bas div > svg { width: 1.3em; height: 1.3em; }
        .vt .lt-cl-bas i { display: grid; place-items: center; width: 1.9em; height: 1.9em; border-radius: .55em; background: #C96442; }
        .vt .lt-cl-bas i svg { width: 60%; height: 60%; }

        /* Le Samsung : la section est haute, le cadre reste collé à l'écran ; seul l'écran du téléphone change */
        .vt .lt-sam { --ecrans: 3.4; position: relative; height: calc(var(--ecrans) * 100vh + 100vh); }
        .vt .lt-sam__cadre { position: sticky; top: 0; display: grid; place-items: center; height: 100vh; height: 100svh; overflow: hidden; }
        .vt .lt-sam__titre { position: absolute; top: clamp(1.5rem, 7svh, 5rem); left: var(--dedans); z-index: 2; max-width: 13ch; margin: 0; font: 400 clamp(2rem, 4vw, 4.25rem)/1.04 var(--titre); letter-spacing: -.01em; color: var(--cacao); }
        .vt .lt-sam__titre.frappe::after { content: ""; display: inline-block; width: .06em; height: .85em; margin-left: .06em; vertical-align: -.06em; background: var(--orange); }
        .vt .lt-sam__texte { position: absolute; right: var(--dedans); bottom: clamp(1.5rem, 8svh, 5.5rem); z-index: 2; max-width: 30ch; margin: 0; font-size: clamp(1rem, 1.25vw, 1.25rem); line-height: 1.5; color: var(--taupe); }
        .js .vt .lt-sam__texte { opacity: 0; translate: 0 .75rem; transition: opacity .5s var(--mouvement), translate .6s var(--mouvement); }
        .js .vt .lt-sam__texte.vu { opacity: 1; translate: 0 0; }
        .vt .lt-sam [data-de] { opacity: 0; translate: 0 .6em; transition: opacity .4s var(--mouvement), translate .5s var(--mouvement); }
        .vt .lt-sam [data-de].vu { opacity: 1; translate: 0 0; }
        .vt .lt-sam .sg-x:not(.vu) { display: none; }

        /* Galaxy S25 Ultra, titane gris : 77,6 × 162,8 × 8,2 mm, la tranche est faite de couches empilées en profondeur */
        .vt .sg-scene { position: relative; z-index: 1; perspective: 140rem; }
        .vt .sg-ombre { position: absolute; left: 50%; bottom: -5%; width: 82%; height: 9%; border-radius: 50%; translate: -50% 0; background: radial-gradient(closest-side, rgba(58, 28, 10, .3), rgba(58, 28, 10, 0)); filter: blur(.7rem); }
        .vt .sg { --l: min(40svh, 78vw, 25rem); position: relative; width: var(--l); aspect-ratio: 77.6 / 162.8; transform-style: preserve-3d; transform: rotateX(8deg) rotateY(-22deg) rotateZ(4deg); }
        .vt .sg__tranche { position: absolute; inset: 0; border-radius: 10.4% / 4.95%; background: linear-gradient(180deg, #8C8F93 0%, #CDCFD2 14%, #7B7E82 38%, #B5B7BB 62%, #84878B 84%, #C6C8CB 100%); transform: translateZ(calc(var(--l) * -.0053 * var(--k))); }
        .vt .sg__tranche--dos { background: linear-gradient(160deg, #6A6E74 0%, #4E5258 45%, #3E4146 100%); }
        /* Le dos (vu de dos, tout est en miroir) : la colonne de trois objectifs, le périscope, le flash ; SAMSUNG en bas */
        .vt .sg__objectifs { position: absolute; top: 4.5%; right: 9%; width: 42%; height: 30%; }
        .vt .sg__objectifs b { position: absolute; right: 0; width: 46%; aspect-ratio: 1; border-radius: 50%; background: radial-gradient(circle at 42% 40%, #3A4766 0 10%, #10131A 26%, #050608 46%, #2A2C30 47% 58%, #9A9DA2 60% 66%, #55585D 68% 100%); box-shadow: 0 0 0 calc(var(--l) * .006) #7E8186; }
        .vt .sg__objectifs b:nth-child(1) { top: 0; }
        .vt .sg__objectifs b:nth-child(2) { top: 34%; }
        .vt .sg__objectifs b:nth-child(3) { top: 68%; }
        .vt .sg__objectifs b.petit { top: 2%; right: 54%; width: 34%; }
        .vt .sg__objectifs u { position: absolute; top: 40%; right: 60%; width: 16%; aspect-ratio: 1; border-radius: 50%; background: radial-gradient(circle, #F4EEDC 0 35%, #B9AE90 60%, #6F6A5C 100%); }
        .vt .sg__marque { position: absolute; left: 0; right: 0; bottom: 9%; text-align: center; font: 600 calc(var(--l) * .05)/1 Roboto, "Segoe UI", Helvetica, Arial, sans-serif; font-style: normal; letter-spacing: .32em; color: rgba(225, 228, 232, .55); transform: scaleX(-1); }
        .vt .sg__tranche--boutons::before, .vt .sg__tranche--boutons::after { content: ""; position: absolute; right: calc(var(--l) * -.012); width: calc(var(--l) * .016); border-radius: calc(var(--l) * .01); background: linear-gradient(180deg, #A9ACB0, #7E8185 50%, #B3B5B9); }
        .vt .sg__tranche--boutons::before { top: 21%; height: 11%; }
        .vt .sg__tranche--boutons::after { top: 35.5%; height: 6.5%; }
        .vt .sg__face { position: absolute; inset: 0; container-type: inline-size; border-radius: 10.4% / 4.95%; background: #050506; box-shadow: inset 0 0 0 calc(var(--l) * .009) #9FA2A6, inset 0 0 0 calc(var(--l) * .012) #2B2C2F; }
        .vt .sg__face::after { content: ""; position: absolute; inset: 0; z-index: 8; border-radius: inherit; background: linear-gradient(118deg, rgba(255, 255, 255, .09) 0%, rgba(255, 255, 255, 0) 32%); pointer-events: none; }
        .vt .sg__ecran { position: absolute; inset: calc(var(--l) * .027); overflow: hidden; border-radius: 8.4% / 4%; background: #FFFFFF; color: #111111; font: 400 4.2cqw/1.38 Roboto, "Segoe UI", -apple-system, Helvetica, Arial, sans-serif; }
        .vt .sg__camera { position: absolute; top: calc(var(--l) * .052); left: 50%; z-index: 9; width: calc(var(--l) * .036); aspect-ratio: 1; border-radius: 50%; translate: -50% 0; background: radial-gradient(circle at 36% 34%, #33415E 0 14%, #0B0D12 42%, #000000 70%); box-shadow: 0 0 0 calc(var(--l) * .004) #121316; }

        /* Les écrans : une application à la fois */
        .vt .lt-app { position: absolute; inset: 0; display: flex; flex-direction: column; overflow: hidden; background: #FFFFFF; }
        .vt .lt-sam .lt-app { translate: 0 0; scale: .97; transition: opacity .45s var(--mouvement), scale .55s var(--mouvement); }
        .vt .lt-sam .lt-app.vu { scale: 1; }
        .vt .lt-sam .lt-app:not(.vu) { visibility: hidden; transition: opacity .45s var(--mouvement), scale .55s var(--mouvement), visibility 0s .45s; }

        /* Les discussions se lisent par le bas, comme une conversation déjà commencée ; le pagne en tissu rayé */
        .vt .lt-sam .lt-gpt-fil, .vt .lt-sam .lt-cl-fil { justify-content: flex-end; padding-bottom: .9em; }
        /* Dans Claude, la page de paiement défile : d'abord le haut, puis le numéro et le bouton Payer */
        .vt .lt-sam .lt-cl-app__vue img.sg-bas { margin-top: -72%; }
        .vt .lt-app--appel .sg-sb { align-self: stretch; }
        .vt .lt-sam .lt-wax { background: repeating-linear-gradient(135deg, #E67A1E 0 .3em, #F7D9B5 .3em .46em, #3A1C0A .46em .58em, #F7D9B5 .58em .74em); }

        /* La barre d'état (One UI) et la barre de gestes */
        .vt .sg-sb { display: flex; justify-content: space-between; align-items: center; flex: none; height: 2.75em; padding: .55em 1.55em 0; font-size: .8em; font-weight: 500; color: #111111; }
        .vt .sg-sb--blanc { color: #FFFFFF; }
        .vt .sg-sb__ico { display: flex; align-items: center; gap: .32em; }
        .vt .sg-sb__ico svg { width: auto; height: .82em; fill: currentColor; }
        .vt .sg-sb__ico b { margin-left: .15em; font-weight: 500; }
        .vt .sg-sb__ico .sg-sb__pile { height: 1.05em; }
        .vt .sg-geste { position: absolute; left: 50%; bottom: 1.1%; width: 30%; height: .3em; border-radius: 9em; translate: -50% 0; background: rgba(0, 0, 0, .38); }
        .vt .sg-geste--blanc { background: rgba(255, 255, 255, .7); }

        /* Les cartes WhatsApp et Telegram : elles flottent devant le téléphone, à moitié dehors, et tournent avec lui */
        .vt .sg-carte { position: absolute; z-index: 10; width: calc(var(--l) * .82); padding: 1em 1.1em 1.1em; border-radius: 1.4em; background: #FFFFFF; box-shadow: 0 1.4em 3em -1em rgba(58, 28, 10, .32), 0 0 0 .06em rgba(58, 28, 10, .06); color: #111111; font: 400 calc(var(--l) * .043)/1.38 Roboto, "Segoe UI", -apple-system, Helvetica, Arial, sans-serif; transform: translateZ(calc(var(--l) * .16)); }
        .vt .lt-sam .sg-carte { translate: 0 1.5em; transition: opacity .45s var(--mouvement), translate .6s var(--mouvement); }
        .vt .sg-carte--wa { top: 12%; right: -46%; }
        .vt .sg-carte--tg { top: 40%; left: -46%; }
        .vt .sg-carte__app { display: flex; align-items: center; gap: .5em; margin: 0; font-weight: 600; font-size: .92em; }
        .vt .sg-carte--wa .sg-carte__app { color: #1DAA61; }
        .vt .sg-carte--tg .sg-carte__app { color: #229ED9; }
        .vt .sg-carte__ico { display: grid; place-items: center; flex: none; width: 1.75em; height: 1.75em; border-radius: 50%; }
        .vt .sg-carte--wa .sg-carte__ico { background: #25D366; }
        .vt .sg-carte--wa .sg-carte__ico svg { width: 62%; height: 62%; fill: #FFFFFF; }
        .vt .sg-carte--tg .sg-carte__ico svg { width: 100%; height: 100%; fill: #26A5E4; }
        .vt .sg-carte__msg { display: flex; align-items: flex-start; gap: .7em; margin-top: .75em; padding-top: .75em; border-top: .06em solid #EDEDED; }
        .vt .sg-carte__msg img { flex: none; width: 2.4em; height: 2.4em; border-radius: 50%; }
        .vt .sg-carte__msg b { display: block; font-weight: 600; }
        .vt .sg-carte__msg span { display: block; margin-top: .15em; color: #4A4A4E; }

        /* L'appel WhatsApp (Android, thème sombre) */
        .vt .lt-app--appel { align-items: center; background: radial-gradient(130% 80% at 50% 26%, #233540 0%, #111B21 56%, #0B141A 100%); color: #E9EDEF; text-align: center; }
        .vt .sg-ap-chiffre { display: flex; align-items: center; gap: .3em; margin: 1.5em 0 0; font-size: .7em; color: rgba(233, 237, 239, .7); }
        .vt .sg-ap-chiffre svg { width: 1em; height: 1em; }
        .vt .sg-ap-nom { margin-top: .45em; font-weight: 500; font-size: 1.6em; }
        .vt .sg-ap-etat { margin-top: .2em; font-size: .85em; color: rgba(233, 237, 239, .75); font-variant-numeric: tabular-nums; }
        .vt .sg-ap-av { position: relative; display: block; width: 7.4em; height: 7.4em; margin-top: 2.4em; }
        .vt .lt-sam .sg-ap-av[data-de] { opacity: 1; translate: 0 0; }
        .vt .sg-ap-av img { position: relative; z-index: 1; display: block; width: 100%; height: 100%; border-radius: 50%; }
        .vt .sg-ap-av i { position: absolute; inset: 0; border: .12em solid rgba(233, 237, 239, .4); border-radius: 50%; }
        .vt .lt-sam .sg-ap-av i.vu { animation: sg-onde 2.2s ease-out infinite; }
        .vt .lt-sam .sg-ap-av i.vu + i.vu { animation-delay: 1.1s; }
        @keyframes sg-onde { from { transform: scale(1); opacity: .9; } to { transform: scale(1.45); opacity: 0; } }
        .vt .sg-ap-dit { margin: 1.5em 1.1em 0; padding: .7em .85em; border-radius: 1em; background: rgba(255, 255, 255, .1); font-size: .86em; line-height: 1.4; }
        .vt .sg-ap-entrant { display: flex; justify-content: space-between; width: 84%; margin: auto 0 3.4em; }
        .vt .sg-ap-entrant span { display: flex; flex-direction: column; align-items: center; gap: .55em; font-size: .74em; color: rgba(233, 237, 239, .85); }
        .vt .sg-ap-entrant i { display: grid; place-items: center; width: 4.2em; height: 4.2em; border-radius: 50%; color: #FFFFFF; }
        .vt .sg-ap-entrant i.rouge { background: #EA0038; }
        .vt .sg-ap-entrant i.vert { background: #25D366; }
        .vt .sg-ap-entrant i.gris { background: rgba(255, 255, 255, .14); }
        .vt .sg-ap-entrant svg { width: 44%; height: 44%; }

        @media (max-width: 900px) {
            /* Sur téléphone : le titre en haut, le Samsung au milieu (à la taille de la place qui reste), la description en bas ;
               rangés l'un sous l'autre, ils ne se chevauchent jamais */
            .vt .lt-sam__cadre { display: flex; flex-direction: column; justify-content: space-between; align-items: stretch; padding: 4svh var(--dedans) 3.5svh; }
            .vt .lt-sam__titre, .vt .lt-sam__texte { position: static; }
            .vt .lt-sam__titre { min-height: 2.1em; max-width: 16ch; font-size: clamp(1.75rem, 7.5vw, 2.5rem); }
            .vt .lt-sam__texte { order: 2; min-height: 6em; max-width: 28ch; margin-left: auto; font-size: .9375rem; }
            .vt .sg-scene { flex: 1; display: grid; place-items: center; min-height: 0; }
            .vt .sg { --l: min(60vw, 28svh, 25rem); }
            .vt .sg-ombre { bottom: auto; top: calc(50% + min(60vw, 28svh, 25rem) * 1.03); }
            .vt .sg-carte--wa { right: -18%; }
            .vt .sg-carte--tg { left: -18%; }
        }

        /* Le carrousel : la section est haute, le cadre reste collé à l'écran ; la ligne de cartes avance vers la gauche */
        .vt .lt-car { --pas: .5; position: relative; height: calc((var(--n) - 1) * var(--pas) * 100vh + 170vh); }
        .vt .lt-car__cadre { position: sticky; top: 0; display: flex; flex-direction: column; justify-content: center; height: 100vh; height: 100svh; overflow: hidden; }
        .vt .lt-car__piste { display: flex; gap: 2.4vw; width: max-content; will-change: transform; }
        .vt .lc-carte { flex: none; width: min(31vw, 30rem); text-align: center; opacity: .3; transition: opacity .45s var(--mouvement); }
        .vt .lc-carte.actif { opacity: 1; }
        .vt .lc-carte h3 { margin: .4rem 0 0; font: 400 clamp(1.4rem, 1.9vw, 2rem)/1.15 var(--titre); color: var(--cacao); }
        .vt .lc-carte > p { max-width: 34ch; margin: .7rem auto 0; color: var(--taupe); font-size: clamp(.95rem, 1.1vw, 1.125rem); line-height: 1.5; }

        /* L'illustration : le fond de la tête (nuit + motif), un repère en haut à gauche, une fenêtre au design de la page Letou */
        /* Le bas de l'illustration se brouille puis se fond dans la page (masque + flou), sans bord net */
        .vt .lc-scene { position: relative; aspect-ratio: 4 / 3.45; overflow: hidden; border-radius: 1.5rem 1.5rem 0 0; background: var(--nuit); container-type: inline-size; isolation: isolate; -webkit-mask-image: linear-gradient(to bottom, #000 48%, rgba(0, 0, 0, .55) 74%, transparent 100%); mask-image: linear-gradient(to bottom, #000 48%, rgba(0, 0, 0, .55) 74%, transparent 100%); }
        .vt .lc-scene::before { content: ""; position: absolute; inset: 0; background: url("/images/marque/tchin_motif_trait_blanc.svg") 0 0 / 35rem; opacity: .03; }
        .vt .lc-scene::after { content: ""; position: absolute; left: 0; right: 0; bottom: 0; z-index: 3; height: 55%; -webkit-backdrop-filter: blur(.45rem); backdrop-filter: blur(.45rem); -webkit-mask-image: linear-gradient(to bottom, transparent, #000 75%); mask-image: linear-gradient(to bottom, transparent, #000 75%); }
        .vt .lc-ui { position: absolute; inset: 8% 11% 0; z-index: 2; display: flex; flex-direction: column; gap: .75em; font: 400 3.35cqw/1.4 var(--petit); text-align: left; }
        .vt .lc-ui :where(p) { margin: 0; }
        .vt .lc-tag { display: inline-flex; align-self: flex-start; align-items: center; gap: .55em; color: var(--blanc); }
        .vt .lc-tag__ico { display: grid; place-items: center; flex: none; width: 1.9em; height: 1.9em; overflow: hidden; border-radius: .55em; background: #FFFFFF; color: var(--cacao); }
        .vt .lc-tag__ico svg { width: 1.15em; height: 1.15em; }
        .vt .lc-tag__ico--lettre { background: var(--orange); font-weight: 600; }
        .vt .lc-tag__ico--visage { background: var(--orange-pale); }
        .vt .lc-tag__ico--visage img { width: 100%; height: 100%; }
        .vt .lc-fen { padding: 1em 1.1em; border: .06em solid rgba(22, 22, 22, .1); border-radius: 1.2em; background: #FFFFFF; color: #161616; font-size: .95em; box-shadow: 0 1em 2.4em -1em rgba(0, 0, 0, .5); }

        /* Le verre : un cadre clair posé sur le fond, des grilles de points, puis les fenêtres et les cartes qui flottent */
        .vt .lc-ui { inset: 9% 12% 0; padding: 1em 1em 0; border: .06em solid rgba(255, 248, 239, .14); border-bottom: 0; border-radius: 1.3em 1.3em 0 0; background: linear-gradient(to bottom, rgba(255, 248, 239, .08), rgba(255, 248, 239, .02) 70%); font-size: 3.2cqw; }
        .vt .lc-ui--centre { align-items: center; }
        .vt .lc-ui--centre .lc-tag { align-self: flex-start; }
        .vt .lc-points { position: absolute; z-index: 1; width: 17%; height: 20%; background: radial-gradient(circle, rgba(255, 248, 239, .38) 0 .055rem, transparent .075rem) 0 0 / .62rem .62rem; -webkit-mask-image: radial-gradient(closest-side, #000 40%, transparent); mask-image: radial-gradient(closest-side, #000 40%, transparent); }
        .vt .lc-points--a { top: 2%; left: 4%; }
        .vt .lc-points--b { top: 24%; right: 2%; }
        .vt .lc-scene::after { height: 42%; }

        /* Une fenêtre plus étroite laisse la place à la carte qui flotte à droite */
        .vt .lc-fen--etroite { width: 76%; }

        /* Les cartes qui flottent : elles arrivent quand la carte passe au milieu */
        .vt .lc-flotte { position: absolute; z-index: 4; display: flex; align-items: center; gap: .6em; padding: .6em .9em .6em .6em; border-radius: 1em; background: #FFFFFF; color: #161616; font-size: .84em; line-height: 1.3; white-space: nowrap; box-shadow: 0 1.2em 2.4em -.8em rgba(0, 0, 0, .6); }
        .vt .lc-flotte b { display: block; font-weight: 600; }
        .vt .lc-flotte small { display: block; font-size: .88em; color: rgba(22, 22, 22, .55); }
        .vt .lc-flotte > svg { width: 1.2em; height: 1.2em; }
        .vt .lc-flotte--orange { padding: .5em .9em; background: var(--orange); color: var(--cacao); font-weight: 600; }
        .vt .lc-flotte--sombre { background: #3B2F26; color: var(--blanc); box-shadow: 0 1.2em 2.4em -.8em rgba(0, 0, 0, .7); }
        .vt .lc-flotte--sombre small { color: rgba(255, 248, 239, .6); }
        .js .vt .lc-flotte { opacity: 0; translate: 0 .9em; transition: opacity .45s var(--mouvement), translate .6s var(--mouvement); }
        .js .vt .lc-carte.actif .lc-flotte { opacity: 1; translate: 0 0; transition-delay: var(--d, .5s); }

        /* Les discussions (bulle noire pour vous, visage de Letou pour lui) */
        .vt .lc-fil { display: flex; flex-direction: column; gap: .75em; }
        .vt .lc-moi { align-self: flex-end; max-width: 86%; padding: .55em .85em; border-radius: 1.2em 1.2em .3em 1.2em; background: #161616; color: #FDF6EC; font-size: .92em; line-height: 1.4; }
        .vt .lc-rep { display: flex; gap: .6em; }
        .vt .lc-rep > img, .vt .lc-av { flex: none; width: 1.9em; height: 1.9em; border-radius: 50%; }
        .vt .lc-av--lettre { display: grid; place-items: center; background: var(--orange); color: var(--cacao); font-size: .9em; font-weight: 600; }
        .vt .lc-rep > div { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: .55em; font-size: .92em; line-height: 1.45; }
        .vt .lc-rep b { font-weight: 600; }
        .vt .lc-produit { display: grid; grid-template-columns: 2.2em minmax(0, 1fr) auto; gap: .5em; font-size: .92em; align-items: center; padding: .5em; border: .06em solid rgba(22, 22, 22, .1); border-radius: .9em; }
        .vt .lc-produit i { aspect-ratio: 1; border-radius: .6em; background: repeating-linear-gradient(135deg, #E67A1E 0 .3em, #F7D9B5 .3em .46em, #3A1C0A .46em .58em, #F7D9B5 .58em .74em); }
        .vt .lc-produit b { display: block; font-weight: 600; }
        .vt .lc-produit small, .vt .lc-mail small, .vt .lc-memoire small, .vt .lc-ia small, .vt .lc-chrono small { display: block; font-size: .85em; color: rgba(22, 22, 22, .55); }
        .vt .lc-produit strong { font-weight: 600; white-space: nowrap; }
        .vt .lc-payer { display: flex; flex-direction: column; align-items: center; gap: .35em; }
        .vt .lc-payer span { width: 100%; padding: .6em; border-radius: 999em; background: #161616; color: #FDF6EC; text-align: center; font-weight: 600; }
        .vt .lc-payer small { font-size: .8em; color: rgba(22, 22, 22, .5); }
        .vt .lc-saisie { display: flex; align-items: center; gap: .5em; padding: .3em .3em .3em .95em; border: .06em solid rgba(22, 22, 22, .1); border-radius: 999em; color: rgba(22, 22, 22, .45); }
        .vt .lc-saisie span { flex: 1; }
        .vt .lc-saisie i { display: grid; place-items: center; width: 2em; height: 2em; border-radius: 50%; background: #161616; color: #FDF6EC; }
        .vt .lc-saisie svg { width: 55%; height: 55%; }
        .vt .lc-vert { display: grid; place-items: center; flex: none; width: 1.7em; height: 1.7em; border-radius: 50%; background: #E7F6EC; color: #1F7A45; }
        .vt .lc-vert svg { width: 70%; height: 70%; }

        /* Les ventes dans les IA : ChatGPT derrière, Claude devant */
        .vt .lc-ia { position: relative; height: 14em; }
        .vt .lc-ia .lc-fen { position: absolute; display: flex; flex-direction: column; gap: .6em; }
        .vt .lc-ia__gpt { top: 0; left: 0; width: 78%; }
        .vt .lc-ia__claude { top: 7.9em; right: -6%; width: 60%; background: #FAF9F5; border-color: #E5E1D6; }
        .vt .lc-ia__haut { display: flex; align-items: center; gap: .45em; font-weight: 600; font-size: .9em; }
        .vt .lc-ia__claude .lc-ia__haut { font-family: Georgia, "Times New Roman", serif; font-weight: 400; color: #3D3929; }
        .vt .lc-ia .lc-moi { font-size: .85em; background: #F4F4F4; color: #0D0D0D; border-radius: 1.2em; }
        .vt .lc-ia__tc { display: flex; flex-direction: column; gap: .5em; padding: .6em .7em .7em; border: .06em solid #E5E5E5; border-radius: .9em; font-size: .85em; }
        .vt .lc-ia__tc p { display: flex; align-items: center; justify-content: space-between; gap: .6em; }
        .vt .lc-ia__tc b, .vt .lc-ia__tc strong { display: block; font-weight: 600; white-space: nowrap; }
        .vt .lc-ia__tc em { padding: .5em; border-radius: 999em; background: #0D0D0D; color: #FFFFFF; font-style: normal; font-weight: 600; text-align: center; }
        .vt .lc-ia__ok { display: flex; align-items: center; gap: .6em; font-size: .9em; }
        .vt .lc-ia__ok b { font-weight: 600; }
        .vt .lc-mcp { display: grid; place-items: center; flex: none; width: 2.3em; height: 2.3em; border-radius: .7em; background: #FFFFFF; color: #161616; font-size: .78em; font-weight: 700; }

        /* L'e-mail de rappel */
        .vt .lc-mail { display: flex; flex-direction: column; }
        .vt .lc-mail__de { display: flex; align-items: center; gap: .6em; padding-bottom: .7em; border-bottom: .06em solid rgba(22, 22, 22, .08); }
        .vt .lc-mail__de img { width: 2em; height: 2em; border-radius: 50%; }
        .vt .lc-mail__de span { flex: 1; min-width: 0; }
        .vt .lc-mail__de b { display: block; font-weight: 600; }
        .vt .lc-mail__de em { font-style: normal; font-size: .85em; color: rgba(22, 22, 22, .45); }
        .vt .lc-mail__objet { margin-top: .7em; font-weight: 600; font-size: 1.05em; }
        .vt .lc-mail__texte { margin-top: .35em; color: rgba(22, 22, 22, .7); line-height: 1.45; }
        .vt .lc-mail__btn { align-self: flex-start; margin-top: .85em; padding: .6em 1.1em; border-radius: 999em; background: var(--orange); color: var(--cacao); font-weight: 600; }

        /* La carte « À confirmer » (comme dans la page Letou) */
        .vt .lc-confirmer { display: block; width: 11.5em; padding: .85em .95em; white-space: normal; }
        .vt .lc-confirmer > small { font-size: .78em; letter-spacing: .12em; text-transform: uppercase; color: var(--orange-profond); }
        .vt .lc-confirmer > b { margin-top: .3em; font-size: 1.05em; font-weight: 400; }
        .vt .lc-confirmer > p { display: flex; justify-content: space-between; gap: .8em; margin-top: .55em; padding-top: .55em; border-top: .06em solid rgba(22, 22, 22, .1); color: rgba(22, 22, 22, .6); }
        .vt .lc-confirmer strong { color: #161616; font-weight: 600; }
        .vt .lc-confirmer .lc-confirmer__btns { gap: .45em; border-top: 0; padding-top: 0; }
        .vt .lc-confirmer__btns i { flex: 1; padding: .5em; border: .06em solid rgba(22, 22, 22, .12); border-radius: 999em; font-style: normal; text-align: center; color: rgba(22, 22, 22, .6); }
        .vt .lc-confirmer__btns i.oui { border-color: #161616; background: #161616; color: #FDF6EC; }

        /* La mémoire : la fiche du client et, à côté, Letou qui apprend */
        .vt .lc-memoire { width: 72%; }
        .vt .lc-memoire__qui { display: flex; align-items: center; gap: .7em; margin-bottom: .3em; padding-bottom: .7em; border-bottom: .06em solid rgba(22, 22, 22, .08); }
        .vt .lc-memoire__qui b { display: block; font-weight: 600; }
        .vt .lc-memoire__av { display: grid; place-items: center; flex: none; width: 2.3em; height: 2.3em; border-radius: 50%; background: var(--orange-pale); color: var(--orange-profond); font-weight: 600; font-size: .9em; }
        .vt .lc-memoire__note { display: flex; align-items: center; gap: .55em; padding: .42em 0; font-size: .86em; color: rgba(22, 22, 22, .55); white-space: nowrap; }
        .vt .lc-memoire__note i { flex: none; width: .55em; height: .55em; border-radius: 50%; background: var(--orange); }
        .vt .lc-memoire__note b { font-weight: 600; color: #161616; }
        .vt .lc-apprend { position: absolute; top: 22%; right: -7%; z-index: 3; display: flex; flex-direction: column; align-items: flex-end; gap: .55em; width: 40%; }
        .vt .lc-apprend__etat { display: inline-flex; align-items: center; gap: .45em; padding: .4em .7em; border-radius: .6em; background: #3B2F26; color: var(--blanc); font-size: .74em; white-space: nowrap; }
        .vt .lc-apprend__etat i { width: .9em; height: .9em; border: .15em solid rgba(255, 248, 239, .3); border-top-color: var(--orange); border-radius: 50%; animation: lc-tourne 1s linear infinite; }
        @keyframes lc-tourne { to { transform: rotate(1turn); } }
        .vt .lc-apprend__visages { position: relative; width: 100%; aspect-ratio: 1; border-radius: 1em; background: #FFFFFF; box-shadow: 0 1em 2.4em -1em rgba(0, 0, 0, .55); }
        .vt .lc-apprend__visages span { position: absolute; left: 50%; top: 50%; width: 22%; height: 22%; translate: -50% -50%; border-radius: 50%; background: radial-gradient(circle, rgba(230, 122, 30, .35), rgba(230, 122, 30, 0) 70%); }
        .vt .lc-apprend__visages img { position: absolute; width: 27%; height: 27%; border-radius: 50%; }
        .vt .lc-apprend__visages img:nth-child(1) { left: 36.5%; top: 7%; }
        .vt .lc-apprend__visages img:nth-child(2) { left: 66%; top: 29%; }
        .vt .lc-apprend__visages img:nth-child(3) { left: 55%; top: 64%; }
        .vt .lc-apprend__visages img:nth-child(4) { left: 18%; top: 64%; }
        .vt .lc-apprend__visages img:nth-child(5) { left: 7%; top: 29%; }
        .vt .lc-carte.actif .lc-apprend__visages img { animation: lc-pouls 2.6s var(--mouvement) infinite; animation-delay: calc(var(--k) * .35s); }
        @keyframes lc-pouls { 0%, 60%, 100% { transform: scale(1); } 30% { transform: scale(1.15); } }

        /* Les approbations : les interrupteurs s'allument un à un, puis le Tchin PIN se tape */
        .vt .lc-regles { width: 76%; }
        .vt .lc-regles p { display: flex; align-items: center; justify-content: space-between; gap: 1em; padding: .55em 0; }
        .vt .lc-regles p + p { border-top: .06em solid rgba(22, 22, 22, .08); }
        .vt .lc-regles i { position: relative; flex: none; width: 2.4em; height: 1.35em; border-radius: 999em; background: #D9D3CB; transition: background .3s; transition-delay: calc(.2s + var(--k) * .16s); }
        .vt .lc-regles i::after { content: ""; position: absolute; top: .15em; left: .15em; width: 1.05em; height: 1.05em; border-radius: 50%; background: #FFFFFF; transition: translate .35s var(--mouvement); transition-delay: inherit; }
        .vt .lc-carte.actif .lc-regles i { background: var(--orange); }
        .vt .lc-carte.actif .lc-regles i::after { translate: 1.05em 0; }
        .vt .lc-pin { display: block; padding: .8em .95em; }
        .vt .lc-pin small { font-size: .82em; }
        .vt .lc-pin p { display: flex; gap: .45em; margin-top: .55em; }
        .vt .lc-pin p i { width: .8em; height: .8em; border: .12em solid #D9D3CB; border-radius: 50%; transition: background .2s, border-color .2s; transition-delay: calc(1.5s + var(--k) * .14s); }
        .vt .lc-carte.actif .lc-pin p i { border-color: var(--orange); background: var(--orange); }

        /* La voix : l'orbe de Letou qui parle, entre deux ondes */
        .vt .lc-voix { display: flex; flex-direction: column; align-items: center; gap: 1.1em; margin-top: 1.4em; }
        .vt .lc-voix__onde { display: flex; align-items: center; gap: .32em; height: 7em; }
        .vt .lc-voix__onde > i { width: .3em; height: calc(.5em + var(--k) * .42em); border-radius: 999em; background: linear-gradient(var(--orange), #F2B27A); opacity: calc(.35 + var(--k) * .07); }
        .vt .lc-carte.actif .lc-voix__onde > i { animation: lc-onde 1.1s ease-in-out infinite; animation-delay: calc(var(--k) * -.12s); }
        @keyframes lc-onde { 0%, 100% { transform: scaleY(.4); } 50% { transform: scaleY(1); } }
        .vt .lc-voix__orbe { position: relative; display: grid; place-items: center; width: 6.6em; height: 6.6em; margin: 0 .7em; }
        .vt .lc-voix__orbe img { position: relative; z-index: 1; width: 100%; height: 100%; border-radius: 50%; }
        .vt .lc-voix__orbe b { position: absolute; inset: 0; border: .1em solid rgba(230, 122, 30, .55); border-radius: 50%; }
        .vt .lc-carte.actif .lc-voix__orbe b { animation: lc-anneau 2.4s ease-out infinite; }
        .vt .lc-carte.actif .lc-voix__orbe b + b { animation-delay: 1.2s; }
        @keyframes lc-anneau { from { transform: scale(1); opacity: 1; } to { transform: scale(1.6); opacity: 0; } }
        .vt .lc-voix__dit { padding: .55em 1em; border-radius: 1.2em 1.2em .3em 1.2em; background: #161616; color: #FDF6EC; font-size: .92em; }

        /* Les outils : Letou au centre, un fil vers chaque outil */
        .vt .lc-hub { position: relative; width: 100%; height: 14em; margin-top: .4em; }
        .vt .lc-hub__fils { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
        .vt .lc-hub__fils path { fill: none; stroke: rgba(255, 248, 239, .3); stroke-width: .5; stroke-dasharray: 2 2.4; }
        .vt .lc-carte.actif .lc-hub__fils path { stroke: rgba(230, 122, 30, .8); animation: lc-fil 1.2s linear infinite; }
        @keyframes lc-fil { to { stroke-dashoffset: -8.8; } }
        .vt .lc-hub__centre { position: absolute; left: 50%; top: 51%; z-index: 1; width: 4.6em; height: 4.6em; translate: -50% -50%; border-radius: 50%; box-shadow: 0 0 0 .5em rgba(230, 122, 30, .16); }
        .vt .lc-hub__centre img { width: 100%; height: 100%; border-radius: 50%; }
        .vt .lc-hub__outil { position: absolute; z-index: 1; display: flex; flex-direction: column; align-items: center; gap: .25em; width: 4.4em; padding: .55em .3em .45em; translate: -50% -50%; border-radius: .9em; background: #FFFFFF; box-shadow: 0 .8em 1.6em -.8em rgba(0, 0, 0, .6); }
        .vt .lc-hub__outil small { font-size: .62em; color: rgba(22, 22, 22, .65); white-space: nowrap; }
        .vt .lc-hub__outil em { display: grid; place-items: center; height: 1.5em; padding: 0 .35em; border-radius: .35em; background: #161616; color: #FDF6EC; font-size: .7em; font-style: normal; font-weight: 700; }
        .vt .lc-hub__outil i { position: absolute; top: .4em; right: .4em; width: .45em; height: .45em; border-radius: 50%; background: #2BB673; transform: scale(0); transition: transform .35s var(--mouvement); transition-delay: calc(.3s + var(--k) * .12s); }
        .vt .lc-carte.actif .lc-hub__outil i { transform: scale(1); }

        /* La chronologie : l'action en cours en orange, la suivante plus pâle */
        .vt .lc-chrono { position: relative; width: 80%; }
        .vt .lc-chrono::before { content: ""; position: absolute; top: 1.5em; bottom: 1.5em; left: calc(1.1em + 3.2em + .55em); width: .1em; background: #FDE8D4; }
        .vt .lc-chrono p { position: relative; display: grid; grid-template-columns: 3.2em 1.2em minmax(0, 1fr); align-items: center; gap: 0 .35em; padding: .42em 0; font-size: .92em; }
        .vt .lc-chrono em { font-style: normal; font-variant-numeric: tabular-nums; color: rgba(22, 22, 22, .45); }
        .vt .lc-chrono i { justify-self: center; width: .65em; height: .65em; border-radius: 50%; background: #E7C9AC; }
        .vt .lc-chrono span { display: flex; justify-content: space-between; gap: .6em; }
        .vt .lc-chrono small { font-size: .85em; }
        .vt .lc-chrono .maintenant { margin: .15em -.5em; padding: .5em; border-radius: .7em; background: #FDF0E3; }
        .vt .lc-chrono .maintenant i { background: var(--orange); box-shadow: 0 0 0 .22em rgba(230, 122, 30, .25); }
        .vt .lc-chrono .maintenant small { color: var(--orange-profond); }
        .vt .lc-chrono .plus-tard { opacity: .45; }
        .vt .lc-carte.actif .lc-chrono .maintenant i { animation: lc-point 1.6s ease-in-out infinite; }
        @keyframes lc-point { 50% { box-shadow: 0 0 0 .45em rgba(230, 122, 30, 0); } }
        .vt .lc-compte { display: grid; place-items: center; flex: none; width: 1.9em; height: 1.9em; border-radius: 50%; background: var(--orange); color: var(--cacao); font-weight: 700; }

        /* Les flèches et la barre d'avancée */
        .vt .lt-car__nav { display: flex; align-items: center; justify-content: center; gap: .75rem; margin-top: clamp(1.5rem, 5svh, 3.25rem); }
        .vt .lt-car__fleche { display: grid; place-items: center; width: 3rem; height: 3rem; border: 0; border-radius: .75rem; background: var(--nuit); color: var(--blanc); cursor: pointer; transition: opacity .25s; }
        .vt .lt-car__fleche:disabled { opacity: .3; cursor: default; }
        .vt .lt-car__fleche svg { width: 1.3rem; height: 1.3rem; }
        .vt .lt-car__barre { position: relative; display: block; width: 10.5rem; height: 3rem; border: var(--trait) solid var(--filet); border-radius: .75rem; background: #FFFFFF; }
        .vt .lt-car__barre::before { content: ""; position: absolute; top: 50%; left: 1.5rem; right: 1.5rem; height: .3rem; margin-top: -.15rem; border-radius: 999rem; background: var(--filet); }
        .vt .lt-car__barre i { position: absolute; top: 50%; left: 1.5rem; width: calc((100% - 3rem) / var(--n)); height: .3rem; margin-top: -.15rem; border-radius: 999rem; background: var(--nuit); }

        @media (max-width: 900px) {
            .vt .lt-car__piste { gap: 4vw; }
            .vt .lc-carte { width: 80vw; }
            .vt .lt-car__barre { width: 8rem; }
        }
    </style>

    <script>
        (function () {
            // Le Samsung : tout suit le nombre d'écrans parcourus dans la section (e).
            // [data-de] / [data-a] montrent et cachent ; le téléphone change de pose ; chaque écran écrit son titre puis sa description.
            var sam = document.querySelector('[data-lt-sam]');
            if (!sam) return;
            var calme = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var marques = sam.querySelectorAll('[data-de]'), chrono = sam.querySelector('[data-chrono]'), tel = sam.querySelector('[data-sg]');
            var cadre = sam.querySelector('[data-etapes]'), titre = sam.querySelector('[data-lt-titre]'), texte = sam.querySelector('[data-lt-texte]');
            var etapes = JSON.parse(cadre.dataset.etapes), attente = false, minuteur = null, secondes = 0, etape = -1, frappe = null;

            // Le mouvement du téléphone : une piste par réglage, [e, valeur] ; entre deux repères, une courbe douce.
            // Un tour complet de 1 à 1,4 puis un tour à l'envers de 2,1 à 2,5 : l'écran change quand on voit le dos (1,2 et 2,3).
            var pistes = {
                ry: [[-1, -70], [.15, -24], [1, -6], [1.4, 378], [2.1, 366], [2.5, -14], [3.4, -28]],
                rx: [[-1, 28], [.15, 8], [1, 6], [1.2, 16], [1.4, 7], [2.1, 5], [2.3, 16], [2.5, 10], [3.4, 7]],
                rz: [[-1, 12], [.15, 5], [1, 2], [1.4, -5], [2.1, -3], [2.5, 4], [3.4, 5]],
                x: [[-1, 45], [.15, 24], [1, 10], [1.4, -24], [2.1, -12], [2.5, 20], [3.4, 6]],
                y: [[-1, 38], [.15, 0], [1, 0], [1.2, 5], [1.4, 0], [2.1, 0], [2.3, 5], [2.5, 0], [3.4, -2]],
                s: [[-1, .8], [.15, 1], [1, 1], [1.2, .88], [1.4, 1], [2.1, 1], [2.3, .88], [2.5, 1], [3.4, 1.05]]
            };
            var doux = function (t) { return t * t * (3 - 2 * t); };
            var valeur = function (p, e) {
                if (e <= p[0][0]) return p[0][1];
                for (var k = 0; k < p.length - 1; k++) {
                    if (e <= p[k + 1][0]) return p[k][1] + (p[k + 1][1] - p[k][1]) * doux((e - p[k][0]) / (p[k + 1][0] - p[k][0]));
                }
                return p[p.length - 1][1];
            };
            var poser = function (e) {
                // Sur un écran étroit, le téléphone glisse moins sur les côtés (les cartes restent dans l'écran)
                var v = function (n) { return (valeur(pistes[n], e) * (n === 'x' && window.innerWidth < 900 ? .3 : 1)).toFixed(3); };
                tel.style.transform = 'translate(' + v('x') + '%, ' + v('y') + '%) scale(' + v('s') + ') rotateX(' + v('rx') + 'deg) rotateY(' + v('ry') + 'deg) rotateZ(' + v('rz') + 'deg)';
            };

            // Le titre s'écrit lettre à lettre, puis la description arrive
            var ecrire = function (k) {
                clearInterval(frappe);
                texte.classList.remove('vu');
                if (k < 0) { titre.textContent = ''; titre.classList.remove('frappe'); return; }
                var mots = etapes[k][0], n = 0;
                var fini = function () { titre.classList.remove('frappe'); texte.textContent = etapes[k][1]; texte.classList.add('vu'); };
                if (calme) { titre.textContent = mots; fini(); return; }
                titre.classList.add('frappe');
                titre.textContent = '';
                frappe = setInterval(function () {
                    titre.textContent = mots.slice(0, ++n);
                    if (n >= mots.length) { clearInterval(frappe); fini(); }
                }, 38);
            };

            var montrerChrono = function () { chrono.textContent = '00:' + (secondes < 10 ? '0' : '') + secondes; };
            var lire = function () {
                attente = false;
                var e = -sam.getBoundingClientRect().top / window.innerHeight;
                marques.forEach(function (el) {
                    var de = +el.dataset.de, jusqua = el.dataset.a ? +el.dataset.a : 1e9;
                    el.classList.toggle('vu', e >= de && e < jusqua);
                });
                if (!calme) poser(e);
                // Le titre s'écrit quand on arrive sur un nouvel écran (et seulement quand la section est en vue)
                var k = e < -.6 ? -1 : e < 1.2 ? 0 : e < 2.3 ? 1 : 2;
                if (k !== etape) { etape = k; ecrire(k); }
                // La durée de l'appel compte tant que la conversation est à l'écran
                var enCours = chrono.classList.contains('vu');
                if (enCours && !minuteur) { secondes = 0; montrerChrono(); minuteur = setInterval(function () { secondes = Math.min(59, secondes + 1); montrerChrono(); }, 1000); }
                if (!enCours && minuteur) { clearInterval(minuteur); minuteur = null; }
            };
            window.addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(lire); } }, { passive: true });
            window.addEventListener('resize', lire);
            lire();
        })();
    </script>
    <script>
        (function () {
            // Le carrousel : la ligne de cartes avance quand on fait défiler vers le bas (le cadre reste collé à l'écran).
            // Chaque carte se tient un moment au milieu, puis la suivante arrive ; les flèches font défiler jusqu'à la carte voisine.
            var car = document.querySelector('[data-lt-car]');
            if (!car) return;
            var piste = car.querySelector('[data-piste]'), cartes = car.querySelectorAll('[data-carte]'), barre = car.querySelector('[data-car-barre]');
            var avant = car.querySelector('[data-car-avant]'), apres = car.querySelector('[data-car-apres]');
            // DEBUT : la première carte se tient un moment avant que la ligne parte ; la dernière aussi, à la fin (hauteur + 70vh)
            var n = cartes.length, PAS = .5, DEBUT = .3, attente = false, actif = 0;
            var doux = function (t) { return t * t * (3 - 2 * t); };
            var lire = function () {
                attente = false;
                var e = -car.getBoundingClientRect().top / window.innerHeight;
                var r = Math.min(n - 1, Math.max(0, (e - DEBUT) / PAS)), i = Math.min(n - 2, Math.floor(r));
                var f = r >= n - 1 ? n - 1 : i + doux(Math.min(1, Math.max(0, (r - i - .2) / .6)));
                var largeur = piste.parentNode.clientWidth, l0 = cartes[0].offsetLeft, pas = cartes[1].offsetLeft - l0;
                var x = largeur / 2 - (l0 + cartes[0].offsetWidth / 2) - f * pas;
                piste.style.transform = 'translateX(' + (x / piste.offsetWidth * 100).toFixed(4) + '%)';
                barre.style.transform = 'translateX(' + (f * 100).toFixed(2) + '%)';
                var a = Math.round(f);
                if (a !== actif) { cartes[actif].classList.remove('actif'); cartes[a].classList.add('actif'); actif = a; }
                avant.disabled = a === 0;
                apres.disabled = a === n - 1;
            };
            var aller = function (a) {
                a = Math.max(0, Math.min(n - 1, a));
                window.scrollTo({ top: car.getBoundingClientRect().top + window.scrollY + (DEBUT + a * PAS) * window.innerHeight, behavior: 'smooth' });
            };
            avant.addEventListener('click', function () { aller(actif - 1); });
            apres.addEventListener('click', function () { aller(actif + 1); });
            window.addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(lire); } }, { passive: true });
            window.addEventListener('resize', lire);
            lire();
        })();
    </script>
</x-layouts.vitrine>
