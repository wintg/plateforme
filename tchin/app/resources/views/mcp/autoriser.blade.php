{{-- Autoriser une IA à gérer son compte Tchin (OAuth du serveur MCP). Refaite le 1er nov. 2026 comme la connexion de
     tchin.tech (mcp/cadre) : la bulle sur ordinateur, la feuille sur téléphone. Connexion par code e-mail si besoin, puis
     l'utilisateur (marchand ou particulier) autorise avec son Tchin PIN, en lecture seule s'il le veut. --}}
@extends('mcp.cadre')

@php
    // Une demande non valable ne reçoit que $erreur.
    $user ??= null;
    $client ??= null;
    $relecture ??= false;
    $verifie ??= true;
    // Demandé par l'édition annuaire (/mcp/app) : pas d'envoi ni de retrait d'argent.
    $annuaire = str_ends_with(rtrim((string) (($q ?? [])['resource'] ?? ''), '/'), '/mcp/app');
@endphp

@section('titre', $erreur ? 'Demande non valable' : 'Autoriser '.$client->nom)
@section('bouton', $user && ! $erreur ? 'Autoriser' : 'Connexion')

@section('tete')
    @if ($erreur)
        <p class="ia-etiquette">Connexion d’une IA</p>
        <h1 class="ia-titre">Demande non valable.</h1>
        <p class="ia-chapeau">{{ $erreur }}</p>
    @else
        <div class="ia-paire" aria-hidden="true">
            @include('mcp.logo-client', ['nom' => $client->nom])
            <span class="ia-paire__fil"></span>
            <span class="ia-tuile ia-tuile--tchin"><img src="/favicon.svg" alt=""></span>
        </div>
        <p class="ia-etiquette">Connexion d’une IA</p>
        <h1 class="ia-titre">{{ $client->nom }} veut accéder à votre compte Tchin.</h1>
        <p class="ia-chapeau">Pour gérer votre compte depuis la conversation : soldes, historique, relevés, liens de paiement. Quand de l’argent sort, c’est vous qui confirmez sur Tchin, avec votre Tchin PIN.</p>
    @endif
@endsection

@section('corps')
    @if ($erreur)
        <div class="cx">
            <p class="cx-etiquette">Accès</p>
            <h2 class="cx-titre" id="ia-titre">Rien à autoriser.</h2>
            <p class="cx-texte">Cette demande ne vient pas d’une application connue, ou elle a changé en route. Recommencez depuis votre IA.</p>
        </div>
    @elseif (! $user)
        @include('mcp.connexion', ['texteConnexion' => 'Connectez-vous à Tchin pour autoriser '.$client->nom.'. Votre adresse suffit.'])
    @else
        <div class="cx">
            <p class="cx-etiquette">Autoriser l’accès</p>
            <h2 class="cx-titre" id="ia-titre">{{ $client->nom }}.</h2>
            <p class="cx-texte cx-texte--adresse"><span>Retour vers</span> <span class="cx-adresse">{{ $hote }}</span></p>
            @unless ($verifie)
                <p class="cx-erreur"><b>Application non vérifiée.</b> Elle renverra l’accès vers {{ $hote }}, qui n’est pas une IA connue. N’autorisez que si vous l’avez ajoutée vous-même : elle n’aura que la lecture seule.</p>
            @endunless

            <div class="ia-compte">
                <span class="ia-compte__photo">@if ($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="">@else{{ mb_strtoupper(mb_substr($user->business_name ?: ($user->name ?: $user->email), 0, 1)) }}@endif</span>
                <span><b>{{ $user->business_name ?: ($user->name ?: 'Votre compte') }}</b><small>{{ $user->tchinId() ?: $user->email }}</small></span>
            </div>

            <span class="ia-sous">Ce qu’il pourra faire</span>
            <ul class="ia-droits">
                <li>Lire votre compte : soldes, historique, relevés en PDF</li>
                <li>Créer et gérer vos liens de paiement et formulaires</li>
                @if ($annuaire)
                    <li class="non">Jamais : envoyer, retirer ou déplacer votre argent (vous le faites vous-même sur Tchin)</li>
                @else
                    <li>Préparer des envois et des retraits : vous confirmez ici, avec votre Tchin PIN</li>
                @endif
                <li class="non">Jamais : voir votre Tchin PIN, vos codes ou vos clés secrètes</li>
            </ul>
            @if ($relecture)
                <p class="cx-texte">Compte de démonstration des annuaires : tout est en mode test, aucun argent réel.</p>
            @endif

            @if (! $kyc && ! $relecture)
                {{-- Un compte non vérifié ne se connecte pas à une IA : rien à lire, rien à faire, tant que le KYC n'est pas fait. --}}
                <p class="cx-erreur">Votre compte n’est pas encore vérifié. Faites la vérification d’identité sur tchin.tech, depuis votre téléphone, puis revenez : tant qu’elle n’est pas faite, une IA ne peut pas utiliser votre compte.</p>
                <div class="ia-actions">
                    <button type="button" class="ia-bouton-clair" data-decision="refuser">Refuser</button>
                    <a class="cx-bouton" href="{{ route('verification') }}" target="_blank" rel="noopener">Vérifier mon identité</a>
                </div>
            @elseif (! $pin)
                <p class="cx-erreur">Créez d’abord votre Tchin PIN dans Paramètres › Sécurité, puis revenez sur cette page.</p>
                <div class="ia-actions">
                    <button type="button" class="ia-bouton-clair" data-decision="refuser">Refuser</button>
                    <a class="cx-bouton" href="{{ route('parametres') }}" target="_blank" rel="noopener">Créer mon Tchin PIN</a>
                </div>
            @else
                <label class="ia-interrupteur">
                    <input type="checkbox" data-lecture @checked(! $verifie) @disabled(! $verifie)>
                    <span class="ia-interrupteur__piste" aria-hidden="true"></span>
                    <span><b>Lecture seule</b><small>L’IA lit votre compte, mais ne crée et ne prépare rien.</small></span>
                </label>
                @unless ($relecture)
                    <label class="ia-sous" for="ia-pin">Votre Tchin PIN</label>
                    <div class="cx-ligne" style="margin-top: .5rem">
                        <input class="cx-champ cx-champ--pin" id="ia-pin" type="password" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="••••••" data-pin>
                    </div>
                @endunless
                <p class="cx-erreur" hidden data-erreur-decision></p>
                <div class="ia-actions">
                    <button type="button" class="ia-bouton-clair" data-decision="refuser">Refuser</button>
                    <button type="button" class="cx-bouton" data-decision="autoriser" data-valider @disabled(! $relecture)>Autoriser</button>
                </div>
            @endif
            <p class="cx-legal">Retirez cet accès quand vous voulez : Tchin › API › Serveur MCP.</p>
        </div>
    @endif
@endsection

@section('script')
    @if (! $erreur && $user)
        <script>
        (function () {
          'use strict';
          var q = @json($q);
          var pin = document.querySelector('[data-pin]'), lecture = document.querySelector('[data-lecture]'), err = document.querySelector('[data-erreur-decision]');
          document.querySelectorAll('[data-decision]').forEach(function (b) {
            b.addEventListener('click', function () {
              b.disabled = true; iaMontrer(err, '');
              iaPoster('/oauth/autoriser', Object.assign({}, q, { decision: b.dataset.decision, pin: pin ? pin.value : '', lecture: !!(lecture && lecture.checked) })).then(function (r) {
                if (r.ok && r.d.redirect) { location.href = r.d.redirect; return }
                b.disabled = b.dataset.decision === 'autoriser' && (!pin || pin.value.length !== 6);
                iaMontrer(err, r.d.message || 'Refusé.');
              }).catch(function () { b.disabled = false; iaMontrer(err, 'Connexion impossible. Réessayez.') });
            });
          });
        })();
        </script>
    @endif
@endsection
