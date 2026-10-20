@php
    use App\Support\Locaux;
    use App\Support\Reseaux;

    // Les contacts de Tchin (17 oct. 2026) : WhatsApp et e-mail de Wintg.
    $whatsapp = '22873384990';
    $whatsappAffiche = '+228 73 38 49 90';
    $whatsappLien = 'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Bonjour, j’ai une question sur Tchin.');
    $email = 'contact@wintg.group';

    $reseaux = Reseaux::actifs();
    // [couleur, nom affiché, action] : la couleur fait reconnaître le réseau d'un coup d'œil.
    $habillage = [
        'whatsapp_url'     => ['#25D366', 'Chaîne WhatsApp', 'Rejoindre la chaîne'],
        'social_telegram'  => ['#229ED9', 'Telegram', 'Rejoindre le canal'],
        'social_instagram' => ['#E4405F', 'Instagram', 'Nous suivre'],
        'social_facebook'  => ['#1877F2', 'Facebook', 'Suivre la page'],
        'social_youtube'   => ['#FF0000', 'YouTube', 'S’abonner à la chaîne'],
    ];
    $habit = fn ($r) => $habillage[$r['cle']] ?? ['#3A1C0A', $r['nom'], 'Nous suivre'];
    $iconeWhatsapp = collect($reseaux)->firstWhere('cle', 'whatsapp_url')['path'] ?? null;

    // Les locaux ne paraissent que publiés depuis l'administration, et jamais sans adresse.
    $locaux = Locaux::actif() && Locaux::adresse() !== '';
@endphp

<x-layouts.vitrine title="Contact" :description="'Contactez Tchin sur WhatsApp au '.$whatsappAffiche.' ou par e-mail à '.$email.', et retrouvez-nous sur nos réseaux.'">

    {{-- ===== La tête : la phrase, les deux actions, et une conversation pour donner le ton ===== --}}
    <section class="panneau panneau--nuit panneau--motif contact-tete" aria-labelledby="titre-contact">
        <div class="contact-tete__texte">
            <p class="etiquette etiquette--sombre entree" style="--i: 0">Contact</p>
            <h1 id="titre-contact" class="entree" style="--i: 1">Une question&nbsp;? <span class="surligne">Écrivez-nous.</span></h1>
            <p class="contact-tete__chapeau entree" style="--i: 2">Notre équipe vous répond sur WhatsApp et par e-mail, que vous soyez marchand, développeur ou client.</p>
            <p class="actions entree" style="--i: 3">
                <a class="bouton bouton--principal" href="{{ $whatsappLien }}" target="_blank" rel="noopener">
                    @if ($iconeWhatsapp)<svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $iconeWhatsapp }}"/></svg>@endif
                    Écrire sur WhatsApp <span class="fleche" aria-hidden="true">→</span>
                </a>
                <a class="bouton bouton--contour-clair" href="mailto:{{ $email }}">Envoyer un e-mail</a>
            </p>
        </div>

        <div class="contact-tete__conversation entree" style="--i: 3" aria-hidden="true">
            <div class="conversation">
                <div class="conversation__haut">
                    <img src="{{ asset('images/marque/apple-touch-icon.png') }}" alt="">
                    <div><strong>Tchin</strong><span>en ligne</span></div>
                </div>
                <div class="conversation__fil">
                    <p class="bulle bulle--client">Bonjour, je voudrais encaisser sur mon site.</p>
                    <p class="bulle bulle--tchin">Bonjour&nbsp;! Avec plaisir. Créez votre compte, puis une application dans l’onglet API&nbsp;: nous vous guidons pas à pas.</p>
                    <p class="bulle bulle--client">Parfait, merci&nbsp;!</p>
                    <p class="bulle bulle--tchin bulle--saisie"><i></i><i></i><i></i></p>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Les deux moyens de nous écrire ===== --}}
    <section class="section contact-moyens" aria-label="Nous écrire">
        <div class="contact-moyens__grille">
            <a class="contact-carte contact-carte--whatsapp apparait" href="{{ $whatsappLien }}" target="_blank" rel="noopener">
                <span class="contact-carte__icone">@if ($iconeWhatsapp)<svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $iconeWhatsapp }}"/></svg>@endif</span>
                <span class="contact-carte__etiquette">WhatsApp</span>
                <span class="contact-carte__valeur">{{ $whatsappAffiche }}</span>
                <span class="contact-carte__texte">Le plus rapide : écrivez-nous, notre équipe vous répond directement.</span>
                <span class="contact-carte__action">Ouvrir la conversation <span class="fleche" aria-hidden="true">→</span></span>
            </a>
            <div class="contact-carte contact-carte--email apparait" x-data="{ copie: false }">
                <span class="contact-carte__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v12H3zM3 7l9 6 9-6"/></svg></span>
                <span class="contact-carte__etiquette">E-mail</span>
                <a class="contact-carte__valeur" href="mailto:{{ $email }}">{{ $email }}</a>
                <span class="contact-carte__texte">Pour un partenariat, une facture, un dossier ou une question détaillée.</span>
                <span class="contact-carte__actions">
                    <a class="contact-carte__action" href="mailto:{{ $email }}">Écrire un e-mail <span class="fleche" aria-hidden="true">→</span></a>
                    <button type="button" class="contact-carte__copier"
                            x-on:click="navigator.clipboard && navigator.clipboard.writeText('{{ $email }}').then(() => { copie = true; setTimeout(() => copie = false, 2000) })"
                            x-text="copie ? 'Adresse copiée ✓' : 'Copier l’adresse'">Copier l’adresse</button>
                </span>
            </div>
        </div>
    </section>

    {{-- ===== Nos réseaux ===== --}}
    @if ($reseaux->isNotEmpty())
        <section class="panneau panneau--blanc contact-reseaux" aria-labelledby="titre-reseaux">
            <div class="contact-reseaux__entete apparait">
                <div>
                    <p class="etiquette">Nos réseaux</p>
                    <h2 id="titre-reseaux" class="titre-section">Suivez Tchin partout.</h2>
                </div>
                <p class="chapeau">Les nouveautés, les conseils pour mieux encaisser et les annonces, là où vous êtes déjà.</p>
            </div>
            <ul class="contact-reseaux__liste">
                @foreach ($reseaux as $n => $r)
                    @php [$couleur, $nom, $action] = $habit($r); @endphp
                    <li class="apparait" style="--i: {{ $n }}">
                        <a class="reseau-tuile" href="{{ $r['url'] }}" target="_blank" rel="noopener" style="--c: {{ $couleur }}">
                            <span class="reseau-tuile__icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $r['path'] }}"/></svg></span>
                            <span class="reseau-tuile__nom">{{ $nom }}</span>
                            <span class="reseau-tuile__action">{{ $action }}</span>
                            <span class="reseau-tuile__fleche" aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ===== Nos locaux (absents tant que l'administration ne les a pas publiés) ===== --}}
    @if ($locaux)
        @php
            $carte      = Locaux::carte();
            $itineraire = Locaux::itineraire();
            $jour       = Locaux::aujourdhui();
        @endphp
        <section class="panneau panneau--blanc contact-locaux" aria-labelledby="titre-locaux">
            <div @class(['contact-locaux__grille', 'contact-locaux__grille--carte' => $carte])>
                <div>
                    <p class="etiquette">Nos locaux</p>
                    <h2 id="titre-locaux" class="titre-section">Passez nous voir.</h2>
                    <p class="contact-locaux__adresse">{{ Locaux::adresse() }}</p>
                    <p class="contact-locaux__jour"><i @class(['ouvert' => $jour['ouvert']])></i> Aujourd’hui&nbsp;: {{ $jour['heures'] ?? 'fermé' }}</p>
                    <dl class="contact-locaux__heures">
                        @foreach (Locaux::plages() as $plage)
                            <div><dt>{{ $plage['jours'] }}</dt><dd>{{ $plage['heures'] ?? 'Fermé' }}</dd></div>
                        @endforeach
                    </dl>
                    @if ($itineraire)
                        <a class="bouton bouton--cacao" href="{{ $itineraire }}" target="_blank" rel="noopener">Itinéraire <span class="fleche" aria-hidden="true">→</span></a>
                    @endif
                </div>
                @if ($carte)
                    <div class="contact-locaux__carte"><iframe src="{{ $carte }}" title="Carte : emplacement de nos locaux" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
                @endif
            </div>
        </section>
    @endif

</x-layouts.vitrine>
