# wintg.group — v2 : la visite de la Tour Wintg (3D)

Site vitrine de **Wintg**, entreprise togolaise de technologie (Lomé, 2026). **Wintg crée ses propres solutions,
que chacun peut utiliser ; elle ne fait pas de développement sur commande pour des clients.** Aucun produit n'est
présenté par son nom. Direction : **KEZIE AGBA Awaki — CEO et cofondateur**, **TCHONA Ayéssan Samuel — CTO et cofondateur**.
Réseaux : **X @wintg_officiel et LinkedIn wintgofficiel seulement**.

## La visite (le défilement pilote tout)
1. Dans une voiture Wintg (berline sombre, chauffeur), on roule de nuit sur un boulevard de Lomé (deux panneaux publicitaires portent les premiers textes).
2. La voiture s'arrête devant la tour ; on descend (portière arrière droite), on lève les yeux : tour de 42 niveaux, logo sur la couronne.
3. Parvis, portes vitrées, **hall** : garde de sécurité aux portiques, hôtesse Yawa au comptoir (conversation vocale), mur du logo, mission écrite sur le mur gauche, **mur des partenaires** à droite (lames de bois + plaques d'acrylique sur entretoises).
4. **Ascenseur panoramique** de verre, à l'extérieur de la façade est, jusqu'au 42e niveau.
5. **42e niveau, la direction** : mur des cinq valeurs, open space (collaborateurs), quatre domaines sur verre dépoli, bureau du CTO (Samuel), bureau du CEO (Awaki), salle de réunion, escalier vers le toit.
6. **Toit-terrasse** : la mer, la ville, la plaque « Parlons-en » (coordonnées cliquables).
**Aucun panneau de texte ne surgit pendant le défilement : tout est écrit dans le décor.** L'interface : en-tête (symbole, Son, Menu), barre de progression, pastille de l'hôtesse (micro) seulement devant elle.

## Fichiers
```
site/index.php            page unique ; contenu HTML masqué en mode 3D (SEO, lecteurs d'écran, mode sans 3D) ; importmap versionné
site/static/js/main.js    chef d'orchestre : calendrier (écrans), u (indice de point de vue), caméra (voiture / à pied / cabine), signaux, hôtesse
site/static/js/hotesse.js voix de l'hôtesse (Gemini Live via jeton éphémère /api/hotesse.php ; ne jamais nommer la technologie)
site/static/js/ui/interface.js  intro (logo animé + « Entrer avec/sans le son »), menu, progression, pastille hôtesse, mode sans 3D
site/static/js/scene/layout.js    LE PLAN (coordonnées) — TOUR, PARVIS, DEPOSE, BOULEVARD, MER, HALL, ASCENSEUR, DIRECTION, TOIT
site/static/js/scene/parcours.js  les points de vue (mode 'voiture' | 'libre' | 'cabine'), VOITURE (siège), ENTREES (menu)
site/static/js/scene/world.js     rendu, lune, brume, poussières, bloom, lumières virtuelles (ctx.lumiere), dedans/dehors
site/static/js/scene/materials.js / textures.js / objets.js (Assembleur, plaque, ecrire, palmier, plantePot, bureau, chaiseBureau, canape, ecran, suspension)
site/static/js/scene/personnages.js   personnage(nom, {position, cap, anim}) → { group, maj(dt), jouer(anim, fondu), regarder(point), parler(niveau), sourire(v) }
site/static/js/scene/rooms/*.js   ciel, ville, tour, voiture, hall, ascenseur, direction, toit
site/static/personnages/*.glb     Rocketbox (MIT) : hotesse (f_idle_neutral_01, f_wave_01, f_gestic_talk_neutral_01, f_gestic_listen_neutral_01 ; visèmes AA_VI_*, AK_*),
                                  garde (m_idle_neutral_04, m_idle_waiting_01), chauffeur (m_sit_chair_idle_neutral_01),
                                  employe (m_work_table, m_sit_table_idle_neutral_01), employee (f_work_table). Le modèle regarde +Z ; cap = rotation Y.
```
Pièce : `export default function construire(ctx) { …; return { id, group, update(etat) } }` — ctx : THREE, mats, tex, qualite,
`plan` (= layout.js), couleurs, `lumiere(def)` (lumière ponctuelle virtuelle : jamais de PointLight/SpotLight créée à la main),
`chaqueImage(fn)`, `donnees.partenaires`, `ombre(obj)`, `lune`, `directionLune`.
etat : `{ temps, dt, progression, section, camera, dehors, signaux }`.
Signaux (main.js) : `voiture {x,z,cap,vitesse}`, `porteVoiture`, `porteHall`, `partenaires`, `ascenseur` (0 bas → 1 haut), `porteAscenseur`, `porteDirection`.

## Marque (charte v1.5 — charte.txt)
Slabo seule (400, ni gras ni italique) ; Orange #E67A1E, Blanc Wintg #FFF8EF, Cacao #3A1C0A ; sombre : Nuit #171310, Surface #221A14, Argile #B5A08C ;
bouton orange = texte Cacao ; logo jamais déformé (rapport 2,016), toujours avec son slogan ; symbole (1,382) dans les petits espaces ;
étincelle droite, sans lueur ; pas d'ombre portée ni de dégradé dans l'interface ; vouvoiement, phrases courtes, typographie française.
Les textes clairs posés dans la 3D ne doivent pas « baver » (bloom) : `plaque()` les multiplie déjà par #d8d2ca.

## Outils de contrôle
- Une pièce seule : `tools/photo.sh "pieces=ciel,hall&cam=x,y,z&vise=x,y,z&sig=porteHall:1&t=2" tools/photos/x.png 1280x720`
  (page `static/js/dev/piece.html`, voir l'en-tête de `dev/piece.js`).
- **La vraie visite à n'importe quel endroit** : `tools/photo.sh "@/?point=accueil&f=0.5" tools/photos/x.png 1280x720 40000`
  (`point` = id d'un point de vue de parcours.js, `f` = fraction de l'arrêt) ou `"@/?s=12.3"` (position en écrans de défilement).
  La page reste figée à cet endroit (pas d'écran d'entrée). Une photo prend 20 à 60 s (rendu logiciel). Ouvrez l'image avec Read.
- Serveur local : 127.0.0.1:8090 (démarré par photo.sh). `node --check` pour la syntaxe.
