<?php
/*
 * wintg.group - Mentions légales (droit togolais).
 * Éditeur, publication, hébergement, conditions d'utilisation, propriété intellectuelle, données personnelles,
 * responsabilité, portée des informations (carrières, investisseurs, programmes), signalement, crédits, droit applicable.
 * Les données personnelles sont détaillées dans la politique de confidentialité (/confidentialite).
 * En tête : une balance (balance.js).
 */
require __DIR__ . '/../vitrine/gabarit.php';

$rubriques = [
    'editeur' => 'Éditeur du site',
    'publication' => 'Direction de la publication',
    'hebergement' => 'Hébergement',
    'utilisation' => 'Conditions d’utilisation',
    'propriete' => 'Propriété intellectuelle',
    'donnees' => 'Données personnelles et cookies',
    'portee' => 'Portée des informations publiées',
    'responsabilite' => 'Responsabilité et liens',
    'signalement' => 'Signaler un contenu',
    'credits' => 'Crédits',
    'droit' => 'Droit applicable et litiges',
];

page_debut([
    'titre' => 'Mentions légales',
    'chemin' => '/mentions-legales',
    'balance' => true,
    'description' => 'Mentions légales du site wintg.group : éditeur, hébergement, conditions d’utilisation, propriété intellectuelle, données personnelles, responsabilité et droit applicable.',
]);
bandeau_page('Informations légales', 'Mentions légales.', 'Qui édite ce site, qui l’héberge, les règles de son utilisation et le droit qui s’y applique.', '', 'balance');
?>
  <!-- L'essentiel, en trois points -->
  <section class="section essentiel" aria-label="L’essentiel">
    <ul>
      <li class="apparait"><strong>Aucun cookie</strong><span>Ni mesure d’audience, ni publicité, ni suivi.</span></li>
      <li class="apparait" style="--i: 1"><strong>Aucun paiement</strong><span>Aucun compte à créer, aucun mot de passe, rien à payer.</span></li>
      <li class="apparait" style="--i: 2"><strong>Droit togolais</strong><span>Un site édité à Lomé, régi par le droit du Togo.</span></li>
    </ul>
  </section>

  <section class="section legal-page">
    <nav class="legal-page__sommaire" aria-label="Sommaire">
      <p class="etiquette">Sommaire</p>
      <ol>
        <?php $k = 0; foreach ($rubriques as $id => $titre): ?>
        <li><a href="#<?= $id ?>"><span><?= sprintf('%02d', ++$k) ?></span><?= h($titre) ?></a></li>
        <?php endforeach; ?>
      </ol>
      <p class="legal-page__maj">Dernière mise à jour&nbsp;: 16 octobre 2026</p>
    </nav>

    <div class="legal">
      <section id="editeur">
        <h2><span>01</span> Éditeur du site</h2>
        <p>Le site wintg.group est édité par&nbsp;:</p>
        <dl>
          <dt>Nom</dt><dd>Wintg</dd>
          <dt>Forme</dt><dd>Entreprise individuelle de droit togolais</dd>
          <dt>Siège</dt><dd>Légbassito (Mandjikpeto), Lomé, Togo</dd>
          <dt>Courriel</dt><dd><a href="mailto:contact@wintg.group">contact@wintg.group</a></dd>
          <dt>WhatsApp</dt><dd><a href="<?= WINTG_WHATSAPP ?>" rel="noopener" target="_blank"><?= WINTG_WHATSAPP_NUMERO ?></a></dd>
          <dt>Site</dt><dd>wintg.group</dd>
        </dl>
        <p>Les numéros d’immatriculation de l’entreprise (registre du commerce et du crédit mobilier, identifiant fiscal) sont communiqués sur simple demande à l’adresse ci-dessus.</p>
      </section>

      <section id="publication">
        <h2><span>02</span> Direction de la publication</h2>
        <dl>
          <dt>Directeur</dt><dd>KEZIE AGBA Awaki, CEO et cofondateur</dd>
          <dt>Technique</dt><dd>TCHONA Ayéssan Samuel, CTO et cofondateur</dd>
        </dl>
        <p>Le directeur de la publication est responsable des contenus publiés sur wintg.group.</p>
      </section>

      <section id="hebergement">
        <h2><span>03</span> Hébergement</h2>
        <dl>
          <dt>Hébergeur</dt><dd>Hostinger International Ltd.</dd>
          <dt>Adresse</dt><dd>61 Lordou Vironos Street, 6023 Larnaca, Chypre</dd>
          <dt>Site</dt><dd><a href="https://www.hostinger.com" rel="noopener" target="_blank">hostinger.com</a></dd>
        </dl>
      </section>

      <section id="utilisation">
        <h2><span>04</span> Conditions d’utilisation</h2>
        <p>En consultant wintg.group, vous acceptez les présentes mentions. Le site est accessible gratuitement, à toute personne disposant d’un accès à internet&nbsp;; les frais de connexion restent à votre charge.</p>
        <ul>
          <li>Vous vous engagez à utiliser le site de façon loyale&nbsp;: ne pas tenter d’en perturber le fonctionnement, d’accéder à ses parties non publiques, ni d’y envoyer des contenus illicites, trompeurs ou malveillants.</li>
          <li>Les informations que vous envoyez par nos formulaires doivent être exactes et vous concerner, ou concerner une personne pour laquelle vous êtes autorisé à agir.</li>
          <li>Nous pouvons faire évoluer, suspendre ou interrompre tout ou partie du site, notamment pour sa maintenance, sans préavis.</li>
        </ul>
        <p>Toute tentative d’intrusion ou d’atteinte au site peut faire l’objet de poursuites, conformément à la loi togolaise sur la cybersécurité et la lutte contre la cybercriminalité.</p>
      </section>

      <section id="propriete">
        <h2><span>05</span> Propriété intellectuelle</h2>
        <p>Le nom Wintg, son logo, son symbole, son motif, ses slogans, ainsi que la structure, les textes, les illustrations, les animations et le code de ce site sont la propriété exclusive de Wintg. Les noms et logos de nos solutions (Tchin, Letou, Event, Wintg Chain) le sont également.</p>
        <p>Toute reproduction, représentation, adaptation ou diffusion, totale ou partielle, sans l’autorisation écrite préalable de Wintg est interdite et constitue une contrefaçon. Vous pouvez néanmoins citer de courts extraits en mentionnant la source et en renvoyant vers wintg.group.</p>
        <p>Les logos de nos partenaires restent la propriété de leurs titulaires et sont affichés avec leur accord&nbsp;; ils ne peuvent être réutilisés sans le leur.</p>
      </section>

      <section id="donnees">
        <h2><span>06</span> Données personnelles et cookies</h2>
        <p>Ce site ne dépose aucun cookie et n’utilise aucun outil de suivi. Il recueille des données personnelles seulement quand vous remplissez un formulaire&nbsp;: lettre d’information WhatsApp, candidature, demande de subvention, programme Étudiants ou exercice de vos droits. Le serveur tient aussi des journaux techniques (adresse IP, date, page consultée) pour sa sécurité, conservés 12 mois.</p>
        <p>Tout est expliqué dans notre <a href="/confidentialite">politique de confidentialité</a>&nbsp;: ce que nous recueillons, pourquoi, combien de temps, et comment exercer vos droits (accès, rectification, effacement, opposition), conformément à la loi togolaise n° 2019-014 du 29 octobre 2019 relative à la protection des données à caractère personnel. Vous pouvez aussi saisir l’Instance de protection des données à caractère personnel (IPDCP).</p>
      </section>

      <section id="portee">
        <h2><span>07</span> Portée des informations publiées</h2>
        <ul>
          <li><strong>Carrières.</strong> Les postes publiés décrivent nos besoins de recrutement&nbsp;; ils ne constituent pas une promesse d’embauche. Wintg ne demande jamais d’argent à un candidat.</li>
          <li><strong>Investisseurs et actionnaires.</strong> Les informations de ces pages sont données à titre indicatif&nbsp;; elles ne constituent ni une offre au public de titres, ni un conseil en investissement. Wintg n’est pas cotée et ne passe par aucun intermédiaire pour ouvrir son capital.</li>
          <li><strong>Programmes.</strong> Les programmes Étudiants et Subventions commencent en 2032. Présenter une demande ne garantit ni une participation, ni une allocation, ni une subvention&nbsp;; les conditions définitives sont fixées par écrit avec les personnes retenues.</li>
          <li><strong>Tarifs et services.</strong> Les conditions et les tarifs de nos solutions (Tchin, Letou, Event…) sont ceux publiés sur leurs propres sites.</li>
        </ul>
      </section>

      <section id="responsabilite">
        <h2><span>08</span> Responsabilité et liens</h2>
        <p>Nous veillons à l’exactitude et à la mise à jour des informations publiées, sans pouvoir garantir l’absence d’erreur ou d’omission. Wintg ne saurait être tenue responsable d’un dommage indirect lié à l’utilisation du site, ni de son indisponibilité temporaire.</p>
        <p>Les sites vers lesquels nous renvoyons (nos solutions Tchin, Letou, Event et Wintg Chain, les réseaux sociaux, WhatsApp, GitHub) ont leurs propres conditions et mentions légales&nbsp;; nous ne sommes pas responsables de leur contenu. Les liens vers wintg.group sont les bienvenus, à condition de ne pas laisser croire à un partenariat qui n’existe pas et de ne pas afficher nos pages à l’intérieur d’un autre site.</p>
      </section>

      <section id="signalement">
        <h2><span>09</span> Signaler un contenu</h2>
        <p>Si un contenu du site vous paraît inexact, illicite ou porte atteinte à vos droits, écrivez-nous à <a href="mailto:contact@wintg.group?subject=Signalement">contact@wintg.group</a> en précisant l’adresse de la page et la raison de votre signalement. Nous l’examinons rapidement et, s’il est fondé, nous corrigeons ou retirons le contenu.</p>
      </section>

      <section id="credits">
        <h2><span>10</span> Crédits</h2>
        <p>Conception, textes, illustrations et développement&nbsp;: Wintg. La police Slabo est distribuée sous licence SIL Open Font License 1.1&nbsp;; la bibliothèque Three.js, qui anime les illustrations en relief, sous licence MIT.</p>
      </section>

      <section id="droit">
        <h2><span>11</span> Droit applicable et litiges</h2>
        <p>Le site et les présentes mentions sont régis par le droit togolais, notamment la loi n° 2019-014 du 29 octobre 2019 relative à la protection des données à caractère personnel et les textes relatifs aux transactions électroniques et à la cybersécurité.</p>
        <p>En cas de différend, nous vous invitons à nous écrire d’abord&nbsp;: nous cherchons toujours une solution amiable. À défaut, les juridictions compétentes de Lomé (Togo) seront seules compétentes, sous réserve des règles impératives qui vous seraient applicables.</p>
      </section>
    </div>
  </section>
<?php page_fin();
