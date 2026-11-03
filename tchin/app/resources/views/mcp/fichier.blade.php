{{-- Un relevé PDF préparé par une IA (ReleveTransactions) : il ne s'ouvre qu'au titulaire, connecté à Tchin. Cette page
     montre la connexion (bulle ou feuille), ou dit que le lien ne vaut plus ; connecté et chez lui, le PDF s'affiche. --}}
@extends('mcp.cadre')

@section('titre', 'Votre relevé')
@section('bouton', $etat === 'connexion' ? 'Connexion' : 'Relevé')

@section('tete')
    <p class="ia-etiquette">Relevé de vos transactions</p>
    @if ($etat === 'connexion')
        <h1 class="ia-titre">Votre relevé est prêt.</h1>
        <p class="ia-chapeau">Il ne s’ouvre qu’au titulaire du compte : connectez-vous à Tchin pour le voir.</p>
    @else
        <h1 class="ia-titre">Relevé introuvable.</h1>
        <p class="ia-chapeau">Le lien vaut 24 heures, pour le compte qui l’a demandé. Demandez un nouveau relevé à votre IA.</p>
    @endif
@endsection

@section('corps')
    @if ($etat === 'connexion')
        @include('mcp.connexion', ['texteConnexion' => 'Connectez-vous à Tchin pour ouvrir votre relevé.'])
    @else
        <div class="cx">
            <span class="ia-sceau ia-sceau--non"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v5M12 16.5v.5"/><circle cx="12" cy="12" r="9"/></svg></span>
            <h2 class="cx-titre" id="ia-titre">Lien expiré.</h2>
            <p class="cx-texte">Ou il appartient à un autre compte Tchin. Vos opérations restent dans Transactions.</p>
            <div class="ia-actions"><a class="cx-bouton" href="{{ route('transactions') }}">Voir mes transactions <span aria-hidden="true">→</span></a></div>
        </div>
    @endif
@endsection
