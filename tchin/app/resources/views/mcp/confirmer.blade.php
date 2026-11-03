{{-- Confirmer une demande préparée par une IA (serveur MCP, McpDemandes), 1er nov. 2026 : envoyer, retirer, déplacer de
     l'argent… La demande ne s'ouvre qu'au compte qui l'a préparée, connecté à Tchin (sinon la connexion, dans la bulle ou
     la feuille). Chaque ligne est montrée telle que Tchin l'exécutera ; rien n'est fait sans le Tchin PIN. --}}
@extends('mcp.cadre')

@php
    $titre = $d?->a['titre'] ?? 'Demande';
    $lignes = $d?->a['lignes'] ?? [];
    $ia = $client ?: 'Votre IA';
    $ia = preg_match('/chat\s*gpt|openai|claude|anthropic|tchin|letou|wintg/i', $ia) && ! ($clientVerifie ?? true) ? 'Une application non vérifiée' : $ia;
    $expire = $d ? \Illuminate\Support\Carbon::parse($d->expire_at)->fuseau()->format('H:i') : null;
    [$haut, $phrase] = match ($etat) {
        'connexion' => ['Une demande vous attend.', 'Connectez-vous à Tchin pour la voir : elle ne s’ouvre qu’au compte qui l’a préparée avec son IA.'],
        'introuvable' => ['Demande introuvable.', 'Elle n’existe pas, ou elle a été préparée pour un autre compte Tchin.'],
        'attente' => [$titre.'.', $ia.' a préparé cette opération. Rien n’est fait tant que vous ne confirmez pas avec votre Tchin PIN. Elle expire à '.$expire.'.'],
        'en_cours' => ['En cours.', 'Tchin fait l’opération. Rechargez la page dans un instant.'],
        'fait' => ['C’est fait.', 'Vous pouvez revenir à la conversation : votre IA voit que l’opération est faite.'],
        'refuse' => ['Demande refusée.', 'Rien n’a été fait.'],
        'expiree' => ['Demande expirée.', 'Rien n’a été fait. Demandez à votre IA d’en préparer une nouvelle.'],
        default => ['Pas pu se faire.', 'L’opération n’a pas pu se faire.'],
    };
@endphp

@section('titre', $etat === 'attente' ? $titre : 'Demande de votre IA')
@section('bouton', $etat === 'connexion' ? 'Connexion' : 'Confirmer')

@section('tete')
    <p class="ia-etiquette">Demande de votre IA</p>
    <h1 class="ia-titre">{{ $haut }}</h1>
    <p class="ia-chapeau">{{ $phrase }}</p>
@endsection

@section('corps')
    @if ($etat === 'connexion')
        @include('mcp.connexion', ['texteConnexion' => 'Connectez-vous à Tchin pour voir la demande préparée par votre IA.'])
    @elseif ($etat === 'introuvable')
        <div class="cx">
            <span class="ia-sceau ia-sceau--non"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v5M12 16.5v.5"/><circle cx="12" cy="12" r="9"/></svg></span>
            <h2 class="cx-titre" id="ia-titre">Introuvable.</h2>
            <p class="cx-texte">Vérifiez que vous êtes connecté au bon compte : {{ \Illuminate\Support\Str::mask((string) $user->email, '*', 3, max(0, strpos((string) $user->email, '@') - 3)) }}.</p>
        </div>
    @elseif ($etat === 'attente')
        <div class="cx">
            <p class="cx-etiquette">À confirmer</p>
            <h2 class="cx-titre" id="ia-titre">{{ $titre }}.</h2>
            <p class="cx-texte">Vérifiez chaque ligne avant de confirmer.</p>
            <dl class="ia-lignes">
                @foreach ($lignes as [$nom, $valeur])
                    <div><dt>{{ $nom }}</dt><dd>{{ $valeur }}</dd></div>
                @endforeach
            </dl>
            <label class="ia-sous" for="ia-pin">Votre Tchin PIN</label>
            <div class="cx-ligne" style="margin-top: .5rem">
                <input class="cx-champ cx-champ--pin" id="ia-pin" type="password" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="••••••" data-pin>
            </div>
            <p class="cx-erreur" hidden data-erreur-decision></p>
            <div class="ia-actions">
                <button type="button" class="ia-bouton-clair" data-decision="refuser">Refuser</button>
                <button type="button" class="cx-bouton" data-decision="confirmer" data-valider disabled>Confirmer</button>
            </div>
            <p class="cx-legal">Tchin ne vous demande jamais votre Tchin PIN dans une conversation : seulement ici, sur tchin.tech.</p>
        </div>
    @else
        <div class="cx">
            <span @class(['ia-sceau', 'ia-sceau--non' => $etat !== 'fait'])>
                @if ($etat === 'fait')
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                @else
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 7 7 17"/></svg>
                @endif
            </span>
            <h2 class="cx-titre" id="ia-titre">{{ $haut }}</h2>
            @if (in_array($etat, ['fait', 'echec'], true) && $d->message)
                <p class="cx-texte">{{ $d->message }}</p>
            @endif
            <p class="cx-texte">{{ $etat === 'echec' ? 'Rien n’a été confirmé. Vérifiez votre solde dans Transactions avant de réessayer.' : $phrase }}</p>
            @if ($lignes)
                <dl class="ia-lignes">
                    @foreach ($lignes as [$nom, $valeur])
                        <div><dt>{{ $nom }}</dt><dd>{{ $valeur }}</dd></div>
                    @endforeach
                </dl>
            @endif
            <div class="ia-actions"><a class="cx-bouton" href="{{ route('transactions') }}">Voir mes transactions <span aria-hidden="true">→</span></a></div>
        </div>
    @endif
@endsection

@section('script')
    @if ($etat === 'attente')
        <script>
        (function () {
          'use strict';
          var pin = document.querySelector('[data-pin]'), err = document.querySelector('[data-erreur-decision]');
          document.querySelectorAll('[data-decision]').forEach(function (b) {
            b.addEventListener('click', function () {
              document.querySelectorAll('[data-decision]').forEach(function (x) { x.disabled = true });
              iaMontrer(err, '');
              iaPoster(location.pathname, { decision: b.dataset.decision, pin: pin.value }).then(function (r) {
                if (r.ok || r.d.fini) { location.reload(); return }
                iaMontrer(err, r.d.message || 'Refusé.');
                pin.value = ''; pin.focus();
                document.querySelector('[data-decision="refuser"]').disabled = false;
              }).catch(function () {
                iaMontrer(err, 'Connexion impossible. Réessayez.');
                document.querySelector('[data-decision="refuser"]').disabled = false;
              });
            });
          });
        })();
        </script>
    @endif
@endsection
