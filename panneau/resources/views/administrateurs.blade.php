@extends('layouts.panneau')

@section('titre', 'Administrateurs - Wintg')
@section('titre-court', 'Administrateurs')

@section('contenu')
@php($moi = auth()->user())
<div class="titre-page">
    <div>
        <h1>Administrateurs <span class="badge">{{ $admins->count() }}</span></h1>
        <p class="gris">Chacun a son propre compte.</p>
    </div>
    <button type="button" class="bouton bouton-blanc" data-ouvrir="ajout">@include('partials.icone', ['n' => 'plus']) Ajouter un administrateur</button>
</div>

<section class="carte">
    <div class="liste">
        <div class="ligne ligne-admin ligne-entete">
            <span></span><span>Compte</span><span>Statut</span><span class="col-derniere">Dernière connexion</span><span></span>
        </div>
        @foreach ($admins as $a)
            <div class="ligne ligne-admin">
                <span class="avatar">{{ $a->initiales() }}</span>
                <span class="qui">
                    <strong>{{ $a->affiche() }}</strong>
                    <span class="mono">{{ $a->username }}</span>
                </span>
                <span>
                    @if ($a->is($moi))
                        <span class="badge blanc">Vous</span>
                    @elseif ($a->actif)
                        <span class="badge ok"><span class="point vert"></span>Actif</span>
                    @else
                        <span class="badge ko"><span class="point rouge"></span>Désactivé</span>
                    @endif
                </span>
                <span class="qui col-derniere">
                    <strong>@include('partials.date', ['d' => $a->derniere_connexion_at])</strong>
                    <span class="mono">{{ $a->derniere_connexion_ip ?? 'Jamais connecté' }}</span>
                </span>
                <span class="actions-ligne">
                    @unless ($a->is($moi))
                        <button type="button" class="bouton bouton-petit" data-confirmer
                                data-action="{{ route('admins.basculer', $a) }}" data-methode="POST"
                                data-titre="{{ $a->actif ? 'Désactiver' : 'Réactiver' }} « {{ $a->username }} » ?"
                                data-texte="{{ $a->actif ? 'Ce compte ne pourra plus se connecter et ses sessions ouvertes sont fermées tout de suite.' : 'Ce compte pourra de nouveau se connecter.' }}"
                                data-bouton="{{ $a->actif ? 'Désactiver' : 'Réactiver' }}">
                            {{ $a->actif ? 'Désactiver' : 'Réactiver' }}
                        </button>
                        <button type="button" class="bouton bouton-petit bouton-danger" data-confirmer data-danger
                                data-action="{{ route('admins.supprimer', $a) }}" data-methode="DELETE"
                                data-titre="Supprimer « {{ $a->username }} » ?"
                                data-texte="Le compte est effacé pour de bon. Ses connexions restent dans le journal."
                                data-bouton="Supprimer">
                            Supprimer
                        </button>
                    @endunless
                </span>
            </div>
        @endforeach
    </div>
</section>

<section class="carte" id="journal">
    <div class="carte-tete">
        <h2>Journal des connexions</h2>
        <span class="gris mono masque-tel">30 derniers essais</span>
    </div>
    @include('partials.connexions', ['connexions' => $connexions])
</section>

<dialog class="fenetre" id="ajout" @if ($errors->ajout->any()) data-ouvrir-auto @endif>
    <h2>Nouvel administrateur</h2>
    <p class="gris">Il se connectera sur wintg.org avec cet identifiant.</p>
    <form method="post" action="{{ route('admins.ajouter') }}" data-attente="Création…" novalidate>
        @csrf
        <label class="champ">
            <span>Identifiant</span>
            <span class="champ-boite @error('username', 'ajout') faux @enderror">
                @include('partials.icone', ['n' => 'utilisateur'])
                <input type="text" name="username" value="{{ old('username') }}" maxlength="40" autocomplete="off" autocapitalize="none" spellcheck="false" required>
            </span>
        </label>
        <label class="champ">
            <span>Nom affiché (facultatif)</span>
            <span class="champ-boite">
                @include('partials.icone', ['n' => 'utilisateurs'])
                <input type="text" name="name" value="{{ old('name') }}" maxlength="60" autocomplete="off">
            </span>
        </label>
        <label class="champ">
            <span>Mot de passe</span>
            <span class="champ-boite @error('mot_de_passe', 'ajout') faux @enderror">
                @include('partials.icone', ['n' => 'cadenas'])
                <input type="password" name="mot_de_passe" autocomplete="new-password" maxlength="200" required>
                <button type="button" class="oeil" data-oeil aria-label="Afficher le mot de passe">
                    <span class="ouvert">@include('partials.icone', ['n' => 'oeil'])</span>
                    <span class="ferme">@include('partials.icone', ['n' => 'oeil-barre'])</span>
                </button>
            </span>
            <span class="aide">8 caractères au moins, avec lettres et chiffres.</span>
        </label>
        <label class="champ">
            <span>Mot de passe, encore une fois</span>
            <span class="champ-boite">
                @include('partials.icone', ['n' => 'cadenas'])
                <input type="password" name="mot_de_passe_confirmation" autocomplete="new-password" maxlength="200" required>
            </span>
        </label>
        @if ($errors->ajout->any())
            <p class="erreur">@include('partials.icone', ['n' => 'alerte']) {{ $errors->ajout->first() }}</p>
        @endif
        <div class="fenetre-actions">
            <button type="button" class="bouton" data-fermer>Annuler</button>
            <button type="submit" class="bouton bouton-blanc">Créer le compte</button>
        </div>
    </form>
</dialog>
@endsection
