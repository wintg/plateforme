@php
    $titres = [404 => 'Page introuvable', 410 => 'Lien expiré', 403 => 'Accès refusé', 419 => 'Page expirée', 429 => 'Trop de demandes', 500 => 'Erreur du serveur', 503 => 'Maintenance'];
    $textes = [
        404 => 'Ce lien n’existe pas ou n’est plus actif. Demandez un nouveau lien à la personne qui vous l’a envoyé.',
        410 => 'Ce lien a expiré. Demandez-en un nouveau.',
        403 => 'Vous n’avez pas accès à cette page.',
        419 => 'La page a expiré. Rechargez-la et recommencez.',
        429 => 'Trop de demandes en peu de temps. Patientez une minute.',
        500 => 'Un problème est survenu chez nous. Réessayez dans un instant.',
        503 => 'Tchin est en maintenance. Revenez dans quelques minutes.',
    ];
    $c = $code ?? 404;
@endphp
<x-layouts.base :title="$titres[$c] ?? 'Erreur'" :description="'Tchin : encaissez par Mobile Money, crypto et compte Tchin au Togo, au Bénin et au Burkina Faso.'">
    <div style="min-height:100dvh;display:grid;place-items:center;padding:1.2rem;background:#FFF8EF">
        <div style="width:100%;max-width:24rem;text-align:center;padding:1.8rem 1.4rem;border-radius:1.6rem;background:#fff;border:1px solid #EADFD0">
            <img src="{{ asset('images/marque/tchin_logo_orange.svg') }}" alt="Tchin" style="height:1.7rem;width:auto;margin:0 auto">
            <p style="margin:1.2rem 0 0;font-size:1.35rem;color:#3A1C0A">{{ $titres[$c] ?? 'Erreur' }}</p>
            <p style="margin:.6rem 0 0;font-size:.95rem;line-height:1.5;color:#6E5846">{{ $textes[$c] ?? 'Une erreur est survenue.' }}</p>
            <a href="{{ url('/') }}" style="display:inline-block;margin-top:1.3rem;padding:.75rem 1.4rem;border-radius:999px;background:#E67A1E;color:#3A1C0A;text-decoration:none;white-space:nowrap">Aller sur tchin.tech</a>
        </div>
    </div>
</x-layouts.base>
