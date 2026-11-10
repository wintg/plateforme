{{-- Le journal des connexions ($connexions). --}}
<div class="liste">
    <div class="ligne ligne-connexion ligne-entete">
        <span>Date</span><span>Identifiant</span><span class="col-ip">Adresse IP</span><span class="col-appareil">Appareil</span><span>Résultat</span>
    </div>
    @forelse ($connexions as $c)
        <div class="ligne ligne-connexion">
            <span class="col-date">@include('partials.date', ['d' => $c->created_at])</span>
            <span class="qui"><strong>{{ $c->username_tape }}</strong></span>
            <span class="col-ip mono gris">{{ $c->ip }}</span>
            <span class="col-appareil gris">{{ $c->appareil() }}</span>
            <span>
                @if ($c->reussie)
                    <span class="badge ok"><span class="point vert"></span>Connecté</span>
                @else
                    <span class="badge ko"><span class="point rouge"></span>{{ $c->motifLisible() }}</span>
                @endif
            </span>
        </div>
    @empty
        <p class="vide">Aucune connexion pour l'instant.</p>
    @endforelse
</div>
