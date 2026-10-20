# La visite de la Tour Wintg, vécue comme une vraie visite

Ce document décrit le plan pour que la visite 3D de wintg.group ressemble à celle d'un vrai visiteur qui se rend au siège d'une entreprise à Lomé. Il fusionne les observations de deux relectures (qui comparaient notre visite à une vraie visite d'entreprise) et les vérifications faites dans le code le 8 octobre 2026.

- **Partie 1** : le récit de la visite idéale, étape par étape.
- **Partie 2** : les décisions prises quand les propositions se contredisaient.
- **Partie 3** : les améliorations à faire, groupées par fichier. Une personne seule doit pouvoir traiter chaque groupe en quelques heures.
- **Partie 4** : l'ordre de travail conseillé.

Les règles ne changent pas :

- Aucun texte ne surgit à l'écran : tout est écrit dans le décor.
- Wintg crée ses propres solutions. Elle ne fait pas de développement sur commande, et aucun produit n'est nommé.
- On ne montre jamais un faux portrait des fondateurs.
- L'hôtesse ne nomme jamais la technologie qui la fait parler.
- On suit la charte v1.5 : Slabo seule, Orange #E67A1E, Blanc Wintg #FFF8EF, Cacao #3A1C0A, logo toujours accompagné de son slogan, vouvoiement, phrases courtes.

---

## Ce qui sépare aujourd'hui notre visite d'une vraie (en bref)

1. **On n'entend rien.** C'est la plus grande rupture. Le bouton Son ne règle que la voix de Yawa. Un humain sait d'abord où il se trouve par l'oreille : nuit tropicale, climatisation, écho du hall, « ding » de l'ascenseur, vent sur le toit.
2. **Le corps est une caméra sur rail.** On avance à vitesse constante, sans pas ni balancement, et le regard tourne trop vite : le dernier rapport de `tools/collisions.sh` compte encore 80 alertes « regard », jusqu'à 572° cumulés sur le trajet `cto → toit`.
3. **La sécurité est dans le mauvais ordre.** On franchit des portiques à badge (z = -7) avant d'avoir vu l'accueil, sans badge.
4. **Personne ne s'occupe du visiteur.** La portière s'ouvre seule. Le garde fixe le visiteur partout. Yawa fait un grand signe de la main (`f_wave_01`), dit « Bonjour » alors qu'il fait nuit, et se tait net dès qu'on s'éloigne (`voix.quitter()`). Personne ne vient chercher le visiteur pour le mener au 42e étage.
5. **Le bâtiment paraît fermé.** Il y a peu de personnes, elles ne réagissent jamais, aucun objet personnel ne traîne et le chauffeur porte une veste en jean.
6. **On traverse encore des murs.** Dernier rapport (13 h 34) :
   - 2 collisions en sortant de la cabine au 42e (`cabine-haut → valeurs-1` à 9–12 %, œil à 1 cm d'un élément de façade `tour:#1f1a16 Box ×100` sur l'axe z = -28,5) ;
   - 2 collisions en arrivant sur le toit (`cto → toit` à 91–98 % : l'œil passe à travers le plancher du toit, un plan blanc texturé vers y = 182, puis à travers un vitrage à z = -34).

---

## Partie 1 : la visite idéale

L'heure est **19 h**. À Lomé, le soleil se couche vers 18 h 15 toute l'année : à 19 h il fait nuit, mais un rendez-vous de direction à cette heure reste crédible dans une entreprise de technologie. On dit « Bonsoir ». Il fait 28 °C dehors et l'air est humide.

### 1. Le trajet (boulevard de Lomé, à l'arrière de la berline Wintg)

**Ce qu'on voit**
- Le chauffeur porte un costume sombre et une chemise blanche.
- Par le pare-brise, l'écran de navigation affiche une ligne orange jusqu'à la tour. Le décompte passe de « Arrivée dans 2 min » à « 1 min », puis à « Arrivée ».
- Dehors, Lomé de nuit :
  - des immeubles bas (R+1 à R+4) et quelques tours seulement ;
  - des **zémidjans** (motos-taxis, phare jaune, passager à l'arrière) qui doublent la voiture ;
  - des étals au bord de la route éclairés par une lampe, un maquis avec ses guirlandes ;
  - les deux panneaux publicitaires qui portent nos premiers textes.
- Par le toit vitré, la tour grandit et le logo apparaît sur sa couronne.

**Ce qu'on entend** (bas, feutré)
- Le souffle de la climatisation et le moteur.
- Le chuintement des pneus.
- Le klaxon d'une moto qui passe.

**Ce qui se passe**
- Au milieu du trajet, le chauffeur lève les yeux vers le rétroviseur (la tête tourne de quelques degrés) et dit : **« Nous arrivons dans deux minutes. »**
- À l'approche de la tour, le clignotant cliquette (tic-tac à 1,5 Hz), puis la voiture entre sous l'auvent de dépose.

### 2. La dépose devant la tour

**Ce qu'on voit et ce qui se passe**
- La voiture s'arrête et les feux de détresse clignotent sur le sol mouillé de lumière.
- Un agent en uniforme (le collègue de Kossi) attend près de la portière arrière droite. Il fait un léger signe de tête et ouvre la portière : on le voit debout contre la portière ouverte.
- Il dit : **« Bonsoir, bienvenue chez Wintg. »**
- Le chauffeur tourne la tête vers l'arrière : **« Je vous attends ici. »**
- On se glisse dehors tête baissée, on se redresse et on lève les yeux vers les 42 niveaux et le logo de la couronne. Ce moment est déjà réussi et on le garde.

**Ce qu'on entend**
- Le déverrouillage de la portière.
- Sa fermeture : un claquement sourd derrière nous, environ 1 s après la sortie.
- Dehors : les grillons et insectes de la nuit, la circulation au loin, le ressac très bas derrière la tour.

### 3. Le parvis

**Ce qu'on voit**
- On marche 30 à 40 m : on sent les pas. La tête monte et descend de 2 à 3 cm et se balance un peu de côté. On ralentit avant les portes.
- Les palmiers, les bassins, et à travers la façade vitrée du hall, quelques silhouettes (l'hôtesse, le garde, une personne au salon).

**Ce qu'on entend**
- Les pas sur la pierre.
- La nuit qui continue autour.

### 4. L'entrée

**Ce qui se passe**
- Les portes coulissantes s'ouvrent dans un souffle. Au-dessus d'elles, un **rideau d'air** (caisson métallique long de 4,4 m) souffle de haut en bas, comme dans tous les immeubles climatisés des tropiques.
- On marche sur le paillasson encastré.

**Ce qu'on entend**
- En deux mètres, la rue disparaît : le son se ferme (filtre passe-bas sur l'ambiance extérieure).
- Puis la rumeur du hall prend le relais : climatisation, écho sous 9 m de plafond, musique d'ambiance très basse.

### 5. La sécurité : Kossi

**Ce qu'on voit**
- À 5 m des portes, un **portique détecteur de métaux** (cadre gris de 2,1 m) et, à sa gauche, une petite table avec un bac.
- Kossi porte l'uniforme : chemise claire, épaulettes, pantalon sombre. Il se tient à côté du portique, tourné vers l'entrée.

**Ce qui se passe**
- Quand on approche (moins de 8 m), il nous regarde, hoche la tête et dit : **« Bonsoir. Passez sous le portique, s'il vous plaît. »**
- On passe. Le voyant du portique reste vert et un bref bip grave se fait entendre.
- Kossi montre le comptoir d'un petit geste et dit : **« Merci. L'accueil est juste devant vous. »**
- Puis il détourne le regard vers les écrans de son poste. Il ne fixe plus le visiteur.

**Il n'y a plus de tourniquets ici** : ils sont devant l'ascenseur (étape 8).

### 6. L'accueil : Yawa

**Ce qu'on voit**
- Le comptoir en arc, l'anneau lumineux, et derrière, le mur du logo avec son slogan.
- À 4 ou 5 m, Yawa lève les yeux, sourit franchement et incline la tête. Elle ne fait pas de grand signe de la main.

**Ce qu'elle dit**
- Avec la conversation en direct : **« Bonsoir, woezɔ, et bienvenue chez Wintg. Je suis Yawa. Vous venez rencontrer la direction ? »**
- Si le visiteur répond (au micro ou par écrit), elle demande seulement **le prénom** : **« À quel prénom, s'il vous plaît ? »**
- Elle regarde son écran pendant 2 s. On entend le petit clavier, puis la petite imprimante à badge (1,5 s).
- Un **badge VISITEUR** apparaît sur la tablette du comptoir, tourné vers nous :
  - VISITEUR
  - le prénom (« Invité » si on ne l'a pas donné)
  - la date du jour
  - « Hôte : la direction »
  - le symbole Wintg
- Elle explique : **« Voici votre badge. Afi, de la direction, descend vous chercher. Installez-vous un instant, si vous le souhaitez. »**
- Elle peut proposer : **« Un verre d'eau, ou un café ? »**
- Elle « prévient l'étage » : elle porte le combiné à l'oreille. Concrètement, elle regarde le téléphone du comptoir pendant 2 s et sa bouche bouge à bas niveau.

**Si le visiteur ne parle pas** (cas le plus courant : il fait défiler)
- Elle dit la version enregistrée, avec la même voix : **« Bonsoir, et bienvenue chez Wintg. Je suis Yawa. Voici votre badge : Afi, de la direction, descend vous chercher. »**
- Le badge porte « Invité ».

**Si le visiteur s'éloigne pendant qu'elle parle**
- Elle termine en une phrase : **« Bonne visite, à tout à l'heure. »**
- Sa voix s'éteint en douceur (fondu de 300 ms), jamais d'un coup.

### 7. L'attente : la mission, les partenaires

**Ce qui se passe**
- Afi met une minute à descendre. C'est ce temps d'attente qui justifie que le visiteur fasse le tour du hall.
- Il lit la mission en grand sur le mur gauche, puis le mur des partenaires à droite.

**Le hall vit**
- Un homme attend au salon (déjà en place, assis).
- Un coursier attend au bout du comptoir avec un paquet.
- Deux employés discutent près du palier en attendant l'ascenseur : l'un parle, l'autre écoute.
- Une horloge murale analogique, sans chiffres, au-dessus du palier, marque 19 h.

**Ce qu'on entend**
- La rumeur du hall.
- Quelques mots étouffés de la conversation des deux employés.
- Nos pas sur la pierre polie, avec de l'écho.

### 8. La prise en charge : Afi

**Ce qu'on voit**
- Devant le palier de l'ascenseur, une rangée de **trois tourniquets à battants de verre**, voyants rouges au repos.
- Afi, l'assistante de direction (tailleur sombre, badge à la ceinture), attend devant le battant du milieu. Elle nous voit arriver, sourit et hoche la tête.

**Ce qui se passe**
- Elle dit : **« Bonsoir, je suis Afi, de la direction. Suivez-moi, je vous en prie. »**
- Elle passe son badge : bip aigu, le voyant passe au vert et les battants s'ouvrent. On franchit le tourniquet.
- Elle appuie sur le bouton d'appel : la flèche s'allume en orange.
- Un « ding » retentit et les portes palières s'ouvrent.

### 9. L'ascenseur panoramique

**Ce qui se passe**
- On entre. Afi est déjà dans la cabine, à notre droite, de profil, face aux portes.
- Sur le tableau de commande intérieur, à côté des portes, le bouton **42** s'allume en orange.
- Les portes se ferment. La cabine accélère doucement : l'œil s'abaisse d'un centimètre, puis remonte.
- L'afficheur compte les étages et Lomé s'étend sous le verre.
- Afi dit, à mi-montée : **« D'ici, on voit tout Lomé, jusqu'au port. »**
- La cabine ralentit, un « ding », puis une voix douce : **« Niveau quarante-deux. La direction. »**

**Ce qu'on entend**
- Le ronronnement du moteur, dont le volume suit la vitesse.
- Un léger sifflement d'air.

### 10. L'arrivée au 42e étage

**Ce qu'on voit**
- Les portes s'ouvrent sur un vrai **palier d'étage**.
- En face de nous, un panneau de bois porte le logo Wintg (toujours avec son slogan) et « 42 · La direction », éclairé par un projecteur.
- Une petite console avec une plante, et un écran d'accueil : **« Bienvenue, {prénom} »** (ou « Bienvenue » sans prénom).
- Entre le palier et l'open space, une porte vitrée à badge. Afi badge (bip), la porte s'ouvre et elle nous laisse passer.
- Afi dit : **« Nous y sommes. Je vous laisse découvrir l'étage. »**

### 11. L'open space, les valeurs, les domaines

**Ce qu'on voit**
- On longe le mur des cinq valeurs, puis les quatre domaines sur verre dépoli.
- L'open space est habité : sept ou huit personnes travaillent.
  - Les écrans de la moitié des postes sont allumés (code, tableaux de bord sobres).
  - Il y a des tasses, des sacs au pied des chaises, des vestes sur les dossiers et des post-it sur un tableau blanc.
  - Un coin café montre une machine et deux tasses.
- Quand on passe à moins de 3 m, une personne lève la tête, nous regarde un instant et dit **« Bonsoir »**, puis se remet au travail.

**Ce qu'on entend**
- Des claviers.
- Un murmure.
- Une sonnerie de téléphone discrète toutes les 40 à 60 s.
- La machine à café.

### 12. La direction (sans faux portrait)

**Chez le CTO, Samuel**
- La lampe du bureau est allumée et une veste est posée sur le fauteuil.
- Une tasse fume.
- Sur les écrans, des lignes de code défilent. Le tableau est couvert de schémas d'architecture.

**Chez le CEO, Awaki**
- Le salon est **dressé pour l'invité** : deux verres d'eau, une carafe, deux carnets.
- Un petit carton porte « Bienvenue, {prénom} » et la date.

**En salle de réunion**
- L'écran affiche **« Réunion · 19 h 00 »**.

**Ce qu'on entend**
- Derrière une vitre, une conversation étouffée, sans mots distincts.

**Ce que dit Afi**
- Elle nous attend au pied de l'escalier : **« La terrasse est juste au-dessus. Après vous. »**

### 13. Le toit-terrasse

**Ce qui se passe**
- On monte marche à marche : on sent chaque marche.
- En haut de l'escalier, on pousse une **porte vitrée** dans l'édicule. Le vent entre et on entend la mer.

**Ce qu'on voit**
- La mer au sud, la ville, les lumières du port.
- Une table haute avec deux verres attend, sous des lanternes.
- La plaque « Parlons-en » porte nos coordonnées (cliquables). À côté, un petit présentoir de cartes de visite.

**Ce qu'on entend**
- Le vent, par rafales douces.
- Le ressac.
- Une moto très loin en bas.

---

## Partie 2 : les décisions (doublons fusionnés, contradictions tranchées)

| Sujet | Propositions | Décision |
|---|---|---|
| L'heure | Garder la nuit / passer à 18 h 30 avec un reste de crépuscule | **19 h, nuit tombée.** L'éclairage du hall est calculé une fois (cuisson) et la nuit est la direction artistique : on la garde. On dit « Bonsoir » partout. La lueur orange à l'ouest devient une option de priorité basse (`ciel.js`). |
| Qui ouvre les tourniquets | Le badge du visiteur / l'accompagnatrice | **Afi badge pour le visiteur**, comme pour tout invité de direction. Le badge visiteur sert à l'identifier et à l'accueillir au 42e (« Bienvenue, {prénom} »). |
| Les animations des figurants | Partager les clips à l'exécution / les cuire dans les GLB | **Les cuire dans `convertir.py`.** Tous les modèles Rocketbox ont le même squelette Bip01, on ajoute simplement les clips à la liste de chaque modèle. On n'écrit aucun code de reciblage. |
| Les sons | Fichiers / bruit synthétisé | **Les deux.** Ambiances, pas et voix en fichiers courts. Bips, « ding », clignotant et rideau d'air synthétisés en Web Audio. |
| Le sas d'entrée | Construire un sas à deux portes / rien | **Pas de sas construit** : il faudrait refaire la façade et l'éclairage. On pose un rideau d'air au-dessus des portes et on marque la transition sonore. |
| La voix de secours (sans clé) | Synthèse du navigateur | **Des phrases préenregistrées** avec la voix de Yawa, générées une fois hors ligne. La synthèse du navigateur sonne robotique et change selon l'appareil. |
| Les fondateurs | Les montrer / ne rien montrer | **Jamais de visage.** On montre leur présence par des traces (tasse, veste, table dressée, voix étouffée). |
| La fin de la visite | Revenir au hall / s'arrêter au toit | **On s'arrête au toit**, avec une invitation (table, verres) et une carte à emporter (vCard). Pas de trajet retour. |

---

## Partie 3 : les améliorations, par fichier

Notation : **P** = priorité (haute / moyenne / basse). **E** = effort (S ≤ 2 h, M ≈ 3–5 h, L ≈ 1 jour).
Les positions sont en mètres, dans le repère de `layout.js`, et sont à ajuster sur photo (`tools/photo.sh`) et avec `tools/collisions.sh`.

### A. `site/static/js/main.js` : le corps du visiteur (P haute, E M)

**A1. Les pas et le balancement**
- Quand `pose.mode === 'libre'`, cumuler la distance horizontale `d` parcourue par `pose.oeil` d'une image à l'autre.
- Appliquer un décalage à `camera.position` (pas à `pose`), avec un pas de 0,72 m :
  - vertical : `+0.022 * (Math.abs(Math.sin(Math.PI * d / 0.72)) - 0.64)` ;
  - latéral : `0.010 * Math.sin(Math.PI * d / 0.72)`, le long de l'axe droit de la caméra.
- Multiplier les deux par une enveloppe `k` lissée (constante de temps 0,3 s) : `k` vaut 1 en marche et 0 à l'arrêt.
- Si la cadence dépasse 2,5 pas/s (défilement rapide), réduire l'amplitude à 0,6 × pour ne pas donner l'impression de courir.
- Dans l'escalier (`pose.oeil.y` entre `DIRECTION.y` et `TOIT.y + 1.65`), un pas = une marche : remplacer le pas de 0,72 m par 0,29 m (profondeur de marche).
- Supprimer la « respiration » `Math.sin(temps * 0.8) * 0.01` à pied. La garder dans la voiture et la cabine.
- *Pourquoi* : sans pas, on glisse comme sur un rail. C'est le premier signe qu'on n'est pas un humain.

**A2. Un regard qui tourne à vitesse humaine**
- Garder une direction lissée `regard` (Vector3 unitaire) et la faire tendre vers `pose.vise − pose.oeil` à **100°/s au plus** (rotation de l'angle `min(angle, 100° × dt)` autour de l'axe `regard × cible`).
- Si `visite.s` saute de plus de 0,5 écran en une image (menu, ancre) ou en mode essai (`window.__essai`), copier directement la cible, sans lissage.
- Le regard à la souris s'ajoute après le lissage, comme aujourd'hui. Ne pas modifier `camera.js`.
- *Pourquoi* : le rapport compte 80 alertes « regard » (de 104° à 572° cumulés sur un segment). Aucun humain ne tourne la tête aussi vite.

**A3. La pesée de l'ascenseur**
- En mode `'cabine'`, abaisser l'œil de `0.012 * accélération normalisée` : dérivée seconde de `cabine` lissée, bornée à 1. L'œil descend de 1 cm au départ et remonte de 1 cm au freinage.
- E : S.

**A4. Les moments** (fonction `moments(u)`)
- **Garde** : il regarde le visiteur seulement s'il est à moins de 8 m de lui, pendant 3 s au plus. Ensuite `garde.regarder(new Vector3(-8.1, 1.2, -6.2))` (son poste).
- **Yawa** :
  - remplacer `hotesse.jouer('f_wave_01')` par `hotesse.sourire(0.5)` et `hotesse.acquiescer()` ;
  - après la salutation, appeler `hall.badge(prenom ?? null)` 4 s plus tard (version enregistrée) ;
  - avec la conversation en direct, appeler le badge quand Yawa le demande (fonction `badge`, voir C).
- **Le départ de Yawa** : quand on s'éloigne (`|u − idx.accueil| > 0.6`), ne pas couper la voix :
  - si la conversation est ouverte, envoyer `(Le visiteur s'éloigne vers la mission et les partenaires.)` et appeler `voix.quitter({ apres: 4000 })` ;
  - sinon, faire un fondu.
  - Garder la coupure immédiate seulement au-delà de 2 points de vue.
- **Les relais d'Afi** (voir G) : `hall.afi(etat)`, `ascenseur.afi(etat)`, `direction.afi(etat)` reçoivent `u` et la position de la caméra.
- **Les répliques** : appeler `son.dire(id)` au premier passage, une seule fois par visite (garder un `Set` des répliques dites ; le vider si l'on revient au départ). Voir la liste en B4.
- *Pourquoi* : aujourd'hui on coupe la parole de Yawa et le garde fixe le visiteur. Ce sont les deux attitudes les plus « robotiques » de la visite.

**A5. Brancher le son** (voir B)
- `const son = creerSon({ actif: choix?.son !== false })`.
- Dans `image()` : `son.maj({ pose, dedans: dedans(camera.position), signaux: etat.signaux, pas: compteurDePas, dt })`.
- `creerVoix({ contexte: son.contexte, sortie: son.bus('voix') })`.
- `ui.surSon((on) => { son.actif(on); voix.son(on); })`.

### B. `site/static/js/son.js` (nouveau) et `site/static/sons/` (nouveau) (P haute, E L : deux sessions)

**B1. Le moteur**
- Un seul `AudioContext`, créé au clic « Entrer avec le son » de l'intro (geste utilisateur), sinon au premier clic sur Son.
- Quatre bus de gain vers un gain maître : `ambiance`, `effets`, `pas`, `voix`.
- Le bus `voix` passe par l'analyseur de lèvres de `hotesse.js`. Il faut ouvrir `creerVoix` pour qu'elle accepte `contexte` et `sortie` au lieu de créer les siens.
- Boucles : `AudioBufferSourceNode` avec `loop = true`, `loopStart` à 0,05 s et `loopEnd` à la durée moins 0,05 s (supprime le silence de début des MP3).
- Fondus entre ambiances : `gain.setTargetAtTime(cible, now, 0.6)`.
- Aucun son en mode essai (`?point=`, `?s=`).

**B2. Les ambiances** (boucles mono de 20 à 30 s, MP3 96 kb/s, environ 250 Ko chacune)

| Fichier | Quand | Volume |
|---|---|---|
| `habitacle.mp3` (clim + moteur au ralenti + roulement) | `pose.mode === 'voiture'` ; hauteur du moteur `playbackRate = 0.9 + 0.2 × vitesse/12` | 0,35 |
| `nuit.mp3` (insectes, circulation lointaine, ressac) | dehors (`dedans = 0`) et y < 40 | 0,5 |
| `hall.mp3` (clim, rumeur, réverbération) | dedans et y < 9 | 0,4 |
| `bureau.mp3` (claviers, murmure, clim) | dedans et y entre 177 et 181,2 | 0,35 |
| `toit.mp3` (vent par rafales, ressac net) | y > 181 et dehors | 0,55 |
| (cabine) bruit rose filtré à 180 Hz, synthétisé | mode `'cabine'` et ascenseur entre 0,01 et 0,99 ; gain = vitesse de la cabine | 0,25 |

Passage dehors → dedans : en plus du fondu, un filtre passe-bas sur `nuit.mp3` qui descend de 20 kHz à 600 Hz pendant que `porteHall` revient à 0.

**B3. Les sons brefs** (déclenchés sur les fronts montants des signaux)

| Événement | Son | Source |
|---|---|---|
| `porteVoiture` > 0,05 | déverrouillage (clac sec 80 ms) | fichier `portiere-ouvre.mp3` |
| `porteVoiture` redescend sous 0,5 | claquement sourd | fichier `portiere-ferme.mp3` |
| Voiture à moins de 60 m de `DEPOSE.arret` | clignotant, tic-tac 1,5 Hz jusqu'à l'arrêt | synthèse (clic de bruit 8 ms, filtré à 2 kHz) |
| `porteHall` > 0,05 | glissement + souffle du rideau d'air (1,5 s) | `porte-hall.mp3` |
| Passage sous le portique détecteur | bip grave 440 Hz, 120 ms | synthèse |
| Signal `tourniquet` | bip aigu 1 800 Hz, 90 ms, puis battants (`tourniquet.mp3`) | synthèse + fichier |
| `porteAscenseur` / `porteDirection` > 0,05 | « ding » (deux sinus 1 320 Hz et 1 760 Hz, déclin 1,2 s) + glissement | synthèse + `porte-asc.mp3` |
| Badge imprimé | imprimante thermique 1,5 s | `imprimante.mp3` |
| Open space | sonnerie de téléphone, toutes les 40 à 60 s au hasard, volume 0,08 | `sonnerie.mp3` |
| Porte de l'édicule du toit | porte + bouffée de vent | `porte-toit.mp3` |

**B4. Les pas**
- Un son par pas (compteur de A1), choisi au hasard parmi 4 variantes par sol, avec un `playbackRate` de 0,95 à 1,05. Au plus 1 pas tous les 0,25 s.
- Sols : `pas-pierre-*.mp3` (parvis, hall, palier), `pas-parquet-*.mp3` (42e), `pas-marche-*.mp3` (escalier), `pas-deck-*.mp3` (toit).
- On choisit le sol d'après la position : y < 9 → pierre ; 177 < y < 181,2 → parquet, sauf palier (x > 12) → pierre ; escalier → marche ; y > 181,8 → deck.

**B5. Les voix enregistrées** (`site/static/sons/voix/*.mp3`, mono 48 kb/s)
- Générées une fois, hors ligne, avec la voix de Yawa pour Yawa et Afi, et deux voix d'homme différentes pour le chauffeur et pour Kossi et son collègue.
- Les noms de fichiers ne mentionnent aucune technologie.
- Pour la génération, écrire « woézo » à la place de « woezɔ » si la voix prononce mal le ɔ.

| id | Qui | Texte exact | Déclenchement |
|---|---|---|---|
| `chauffeur-1` | chauffeur | « Nous arrivons dans deux minutes. » | point `panneau-2` |
| `chauffeur-2` | chauffeur | « Je vous attends ici. » | `porteVoiture` > 0,5 |
| `agent-depose` | agent | « Bonsoir, bienvenue chez Wintg. » | `porteVoiture` > 0,3 |
| `kossi-1` | Kossi | « Bonsoir. Passez sous le portique, s'il vous plaît. » | à 6 m du portique |
| `kossi-2` | Kossi | « Merci. L'accueil est juste devant vous. » | après le portique |
| `yawa-accueil` | Yawa (secours) | « Bonsoir, et bienvenue chez Wintg. Je suis Yawa. Voici votre badge : Afi, de la direction, descend vous chercher. » | comme `voix.saluer()` quand la conversation est indisponible |
| `yawa-aurevoir` | Yawa | « Bonne visite, à tout à l'heure. » | départ, sans conversation en direct |
| `afi-1` | Afi | « Bonsoir, je suis Afi, de la direction. Suivez-moi, je vous en prie. » | relais 1 |
| `afi-2` | Afi | « D'ici, on voit tout Lomé, jusqu'au port. » | ascenseur à 0,4 |
| `annonce-42` | voix de cabine | « Niveau quarante-deux. La direction. » | ascenseur à 0,999 |
| `afi-3` | Afi | « Nous y sommes. Je vous laisse découvrir l'étage. » | point `valeurs-1` |
| `afi-4` | Afi | « La terrasse est juste au-dessus. Après vous. » | trajet `cto → toit` à 55 % |
| `bonsoir-1`, `bonsoir-2` | employés | « Bonsoir. » | open space, passage à moins de 3 m |

- Les voix des personnages passent par un `PannerNode` placé à leur position (modèle `HRTF`, `refDistance` 2) : on les entend du bon côté.
- Elles déclenchent `perso.parler(niveau)` avec un analyseur, comme pour Yawa.

**B6. La provenance des fichiers**
- Sons sous licence CC0 (Freesound, filtre « Creative Commons 0 ») ou enregistrés par l'équipe.
- Noter chaque source dans `site/static/sons/SOURCES.txt`.
- Budget total : 2,5 Mo au plus. Les ambiances se chargent après la 3D, en arrière-plan.
- *Pourquoi tout le bloc B* : c'est l'écart le plus grand avec une vraie visite, et il touche les 13 étapes.

### C. `site/api/hotesse.php` : la conduite de Yawa (P haute, E S)

**C1. Changements dans les consignes**
- Remplacer « Un visiteur vient d'entrer… » par : « Il est 19 h, il fait nuit : dis "Bonsoir", jamais "Bonjour". Tu peux dire "woezɔ" (bienvenue, en éwé) une seule fois, au début. Le visiteur a rendez-vous avec la direction, au 42e étage. »
- Remplacer la dernière phrase par : « Quand la conversation commence, dis en une phrase : "Bonsoir, woezɔ, et bienvenue chez Wintg. Je suis Yawa. Vous venez rencontrer la direction ?" »
- Ajouter :
  - « Demande seulement son prénom, jamais son nom de famille ni rien d'autre. Dès que tu le connais, appelle la fonction badge avec ce prénom, puis dis : "Voici votre badge. Afi, de la direction, descend vous chercher." et appelle la fonction prevenir. »
  - « Tu peux proposer un verre d'eau ou un café. »
  - « Si on te signale que le visiteur s'éloigne, dis seulement au revoir en une phrase courte ("Bonne visite, à tout à l'heure.") et rien d'autre. »
  - « Kossi est l'agent de sécurité ; Afi est l'assistante de direction ; les tourniquets sont devant l'ascenseur. »

**C2. Les fonctions**
- Déclarer deux fonctions de plus :
  - `badge` (`prenom: STRING`, obligatoire, 30 caractères au plus) ;
  - `prevenir` (sans paramètre).
- Garder `accompagner` telle quelle.

*Pourquoi* : une vraie hôtesse enregistre le visiteur, lui remet un badge et prévient l'étage. Ce sont les gestes qui rendent l'échange concret. Le prénom ne sort pas de la page (voir D).

### D. `site/static/js/hotesse.js` (P haute, E S)

- Dans `ws.onmessage` → `toolCall` : transmettre `badge` et `prevenir` à `surAction(nom, args)`. Côté `main.js`, `badge` appelle `hall.badge(args.prenom)` et `prevenir` appelle `hall.hotesseTelephone()`.
- Le prénom est nettoyé (lettres, espaces, traits d'union, 30 caractères), affiché seulement dans le décor, ni stocké ni envoyé ailleurs.
- `quitter({ apres = 0 } = {})` : si `apres` est donné, attendre la fin de la voix (`sources.size === 0`) ou `apres` ms, puis fermer.
- `couperVoix(fondu = 0.3)` : `sortie.gain.setTargetAtTime(0, now, fondu / 3)`, puis `stop()` après `fondu` s, puis remettre le gain.
- Les interruptions (`sc.interrupted`) gardent un fondu court de 0,08 s.
- `salutationLocale()` : jouer `sons/voix/yawa-accueil.mp3` sur le bus `voix` (lèvres comprises) au lieu de `speechSynthesis`. Garder `speechSynthesis` seulement si le fichier ne se charge pas, avec le texte en « Bonsoir ».
- Accepter `contexte` et `sortie` à la création (voir B1).

### E. `site/static/js/scene/personnages.js` (P haute, E S)

- `acquiescer(force = 1)` : une impulsion ajoutée au tangage de la tête, `0.15 * force * sin(π t / 0.4)` pendant 0,4 s, puis une seconde à 60 % (un double hochement poli).
- `regarderBrievement(point, duree = 3)` : regarde, puis revient à `etat.regardRepos` (nouvelle option `regardRepos` à la création, par exemple l'écran du poste). Utilisé par le garde et les employés.
- `relais` : une option `visible: false` et une méthode `montrer(oui)` qui fait un fondu en 0,25 s via l'opacité des matériaux.
- Montrer un relais seulement s'il est **hors du champ** de la caméra : test `Frustum.containsPoint` sur la tête. On ne doit jamais voir quelqu'un apparaître.

### F. `tools/personnages/convertir.py` + `personnages/source/` (P moyenne, E M, avec Blender)

**F1. Changer les tenues**

| Rôle | Aujourd'hui | Demain | Animations à cuire |
|---|---|---|---|
| garde (Kossi) + agent de dépose | Business_Male_05 (costume) | **Security_Male_01** (uniforme, déjà dans `personnages/source`) | m_idle_neutral_04, m_idle_waiting_01 |
| chauffeur | Male_Adult_12 (veste en jean) | **Business_Male_05** (costume sombre, chemise blanche) | m_sit_chair_idle_neutral_01 |
| visiteur du salon, coursier | (chauffeur) | **Male_Adult_12** (tenue de ville, juste pour un visiteur) | m_sit_chair_idle_neutral_01, m_idle_waiting_01 |
| employé (open space) | Male_Adult_18 | inchangé | m_work_table, m_sit_table_idle_neutral_01, **m_idle_neutral_04** |
| employée (open space, discussions) | Female_Adult_11 | inchangée | f_work_table, **f_gestic_talk_neutral_01, f_gestic_listen_neutral_01, f_idle_neutral_01** |
| **Afi** (nouveau `afi.glb`) | — | un modèle Business_Female_0x du dépôt Microsoft-Rocketbox (`Assets/Avatars/Adults/`), autre que Business_Female_01 (déjà Yawa) ; à défaut, Female_Adult_11 | f_idle_neutral_01, f_gestic_talk_neutral_01, f_gestic_listen_neutral_01 |

- Les textures de Security_Male_01 sont à préparer avec `tools/personnages/textures.py`, comme pour les autres modèles.
- Mettre à jour la liste des GLB dans ARCHITECTURE.md.

**F2. Plus tard (E L)**
- Récupérer dans le dépôt Rocketbox (`Assets/Animations`) une marche féminine et une marche masculine, un téléphone debout et un « parler » masculin. Relever les noms exacts dans le dépôt.
- Afi pourra alors marcher un pas devant au lieu de passer d'un relais à l'autre.

### G. `site/static/js/scene/rooms/hall.js` (+ `hall/elements.js`, `layout.js`, `camera.js`, `parcours.js`) : la sécurité et la vie du hall (P haute, E L : deux sessions)

**G1. Retirer la ligne de sécurité de z = -7**
- Retirer les 8 portiques à vantaux (`E.portiques`), les trois `garde_corps` et leurs ombres.
- Retirer le code d'ouverture des vantaux dans `update`.
- Dans `layout.js`, remplacer `HALL.portiques` par `HALL.detecteur` et `HALL.tourniquets` (G2 et G3).

**G2. Le portique détecteur de métaux**
- `HALL.detecteur = { x: -0.55, z: -5.6, l: 0.76, h: 2.1 }` : deux montants de 0,12 × 0,45 m gris clair, une traverse, un petit voyant vert en haut.
- À sa gauche, une table de 0,8 × 0,5 m (h 0,8) en x -1.55, z -5.3, avec un bac gris.
- Déplacer le garde (`HALL.garde.position`) en **[-1.75, 0, -6.4]**, cap **0.35** (vers l'entrée et le portique). Le point `securite` vise sa nouvelle position sans autre changement.
- Le poste de sécurité (x -8.1) reste, avec sa chaise vide.
- Dans `camera.js`, ajouter à `PORTES` : `{ nom: 'detecteur', signaux: ['detecteur'], traverse: plan('z', -5.6, { x: [-0.93, -0.17], y: [0, 2.1] }) }`. Son et voyant suivent le signal.
- Vérifier que les points `via` de `accueil` ([-0.55, E, -5.7], …) passent au centre.

**G3. Les tourniquets devant le palier**
- `HALL.tourniquets = { x: 12.0, couloirs: [-25.6, -26.6, -27.6], l: 0.9 }`.
- Trois tourniquets à battants de verre : caissons inox de 1,0 m de haut, battants de verre de 0,9 m, voyants rouges au repos.
- Fermer le reste de la ligne x = 12 par des garde-corps vitrés (z -24.15 → -25.1 et -28.1 → -33).
- Dans `camera.js` : `{ nom: 'tourniquet', signaux: ['tourniquet'], traverse: plan('x', 12.0, { z: [-26.05, -25.15], y: [0, 2] }) }`.
- Les battants du couloir -25.6 s'ouvrent (rotation de ±90° autour de leur caisson) et le voyant passe au vert.
- Dans `parcours.js`, segment `cabine` : remplacer `[11.6, E, -25.1]` par `[10.9, E, -25.6], [13.0, E, -25.6]`. Vérifier les distances avec `collisions.sh` (15 cm au moins des caissons).

**G4. Le rideau d'air et la sortie de Yawa**
- Un caisson de 4,4 × 0,25 × 0,3 m, métal sombre, fente noire, en [0, 3.5, -0.3], au-dessus des portes. Purement décoratif : le son est en B3.

**G5. Le badge**
- Exposer `badge(prenom)` dans l'objet retourné.
- Une `plaque()` de 0,086 × 0,054 m (format carte) posée à plat sur la tablette, en [0, 1.087, surArc(0, 0.12)], légèrement tournée vers le visiteur. Contenu :
  - fond Blanc Wintg ;
  - bandeau Orange en haut avec « VISITEUR » en Cacao ;
  - le prénom ou « Invité » en Slabo, Cacao ;
  - la date du jour (`toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })`) ;
  - « Hôte : la direction » ;
  - le symbole en bas à droite.
- Invisible jusqu'à l'appel de `badge()`.
- Avant l'apparition : `hotesse.regarder(écran de l'hôtesse [0.85, 1.0, surArc(0.85, 0.62)])` pendant 2 s, son du clavier, son de l'imprimante, puis le badge apparaît et elle regarde à nouveau le visiteur.
- Le badge reste visible tant qu'on est dans le hall.
- *Pourquoi* : c'est le geste le plus typique d'un vrai accueil de siège.

**G6. `hotesseTelephone()`**
- Yawa regarde le téléphone du comptoir ([-0.8, 0.8, …]) pendant 2,5 s, avec `parler(0.2)` intermittent. Pas d'animation de bras (il n'en existe pas).

**G7. Les figurants**
- **Coursier** : Male_Adult_12, `m_idle_waiting_01`, en [-3.4, 0, -14.6], cap 0.9, un paquet (boîte de 0,3 × 0,2 × 0,25 m, carton) à ses pieds.
- **Deux employés devant le palier**, qui discutent :
  - employée en `f_gestic_talk_neutral_01`, en [9.6, 0, -23.2], cap -2.2 ;
  - employé en `m_idle_neutral_04`, en [10.4, 0, -22.4], cap 2.4.
- Les deux employés regardent brièvement le visiteur quand il passe à moins de 4 m.

**G8. L'horloge**
- Une horloge murale analogique, sans chiffres (cadran Nuit, aiguilles Blanc Wintg, trotteuse orange qui tourne vraiment), au-dessus de la baie du palier, en [17.5, 4.6, -28.5], tournée vers -X.
- Les aiguilles indiquent 19 h + le temps passé depuis le début de la visite.

**G9. Afi, relais 1**
- Afi en [10.6, 0, -26.6], cap -0.41 (face au visiteur qui arrive des partenaires).
- Visible quand `u ≥ idx.partenaires − 0.3`, posée tant qu'on ne la voit pas.
- Elle `acquiescer()` à 6 m, puis parle (réplique `afi-1`) en `f_gestic_talk_neutral_01`.
- Elle disparaît (hors champ) quand l'œil entre dans la cabine.

**G10. Le bouton d'appel**
- Le bouton d'appel du palier : plaque inox avec une flèche, à côté de la baie, en [17.55, 1.1, -26.9]. La flèche s'allume en orange à `u ≥ idx.partenaires + 0.6` et s'éteint à l'ouverture des portes.

### H. `site/static/js/scene/rooms/ascenseur.js` (P moyenne, E M)

- **Tableau de commande intérieur** : une `plaque()` inox de 0,25 × 0,6 m sur la paroi côté portes, à droite en entrant (près de x 18.4, z -27.2, y 1.0–1.6). Trois boutons ronds avec leurs repères gravés : « 0 », « 42 », « Toit ». Le bouton 42 s'allume en orange quand `porteAscenseur` redescend (on part) et s'éteint à l'arrivée.
- **Afi, relais 2** : une copie d'Afi, **enfant du groupe `cabine`** (elle monte avec), en [20.6, 0, -27.6], cap -π/2 (face aux portes). Visible seulement entre la fermeture des portes du bas et l'ouverture de celles du haut.
- Main courante en inox sur les trois parois vitrées (h 0,95 m), si elle n'existe pas.
- Exposer `afi(etat)` pour `main.js`.

### I. `site/static/js/scene/rooms/tour.js` : les collisions de façade (P haute, E S)

- Le rapport du 8 octobre (13 h 34) montre l'œil à **1 cm** d'un élément `#1f1a16 Box ×100` en x 17.96–18.29, y 178.65, z -28.5, à la sortie de la cabine du 42e. C'est sans doute un meneau ou un montant de façade sur l'axe des portes, qui n'est pas retiré dans la baie du 42e.
- Le supprimer, ou l'écarter, dans la baie palière du 42e (z de -27.3 à -29.7, y de 177 à 180), comme c'est fait au rez-de-chaussée.
- Relancer `tools/collisions.sh`.

### J. `site/static/js/scene/rooms/direction.js` (+ `direction/mobilier.js`, `direction/ecrans.js`) : un étage habité (P moyenne, E L : deux sessions)

**J1. Le palier d'étage**
- Sur la paroi ouest du palier, face à la sortie de la cabine (plan x ≈ 12.1, z -25 → -32, tourné vers +X), poser un panneau de noyer de 4 × 2,6 m. Dessus :
  - le logo Wintg avec son slogan (rapport 2,016 respecté), sans lueur ;
  - « 42 · La direction » en Slabo ;
  - éclairés par une `ctx.lumiere` douce.
- Une console basse avec une plante (`plantePot`).
- Un écran d'accueil (`ecran()`) qui affiche « Bienvenue, {prénom} » (ou « Bienvenue ») : il lit le prénom donné par `hall.badge()`, transmis par `main.js`.
- Déplacer ou dupliquer `accueil42` (la plaque « 42 La direction » du mur sud) ici.

**J2. La porte vitrée à badge**
- Une porte vitrée à badge entre le palier et l'allée des valeurs (lecteur à voyant à 1,1 m).
- Elle s'ouvre avec un nouveau signal `porteEtage` (à ajouter à `PORTES` dans `camera.js`, sur le plan franchi par le segment `valeurs-1`, vers x 12.6–13.0).
- Bip au passage.

**J3. Afi, relais 3 et 4**
- Relais 3 : sur le palier en [15.2, 0, -26.2], cap π/2. Réplique `afi-3`, puis disparition hors champ.
- Relais 4 : au pied de l'escalier en [-5.2, 0, -26.3], cap π/2, `f_gestic_talk_neutral_01`. Réplique `afi-4`.

**J4. L'open space vivant**
- Passer de 3 à **7 personnes** : 2 employées et 2 employés de plus aux postes libres, avec `f_work_table`, `m_work_table` ou `m_sit_table_idle_neutral_01`, plus le garde de costume Business_Male_05 devenu employé.
- Chacune : `regarderBrievement(caméra, 1.5)` quand le visiteur passe à moins de 3 m, et pour 2 d'entre elles la réplique « Bonsoir ».
- Allumer les écrans de **tous les postes occupés et d'un poste vide sur deux** avec les dessins de `creerEcrans` (code, tableaux de bord sobres, sans nom de produit).
- Objets avec les fonctions existantes (`tasse`, `carnet`, `portable`) :
  - une tasse et un carnet sur chaque poste occupé ;
  - un sac (boîte arrondie de cuir) au pied de 4 chaises ;
  - 3 vestes sur des dossiers (une plaque courbe en tissu sombre) ;
  - 12 post-it (carrés jaunes, orange et blancs de 7,6 cm) sur un tableau blanc.
- Dans l'espace café (derrière le mur des valeurs) : une machine à espresso (boîtes inox) et deux tasses.

**J5. Les traces de la direction (sans faux portrait)**
- **CTO** :
  - une veste sur le dossier du fauteuil ;
  - une tasse avec une vapeur faite de 6 sprites, opacité 0,15, qui montent de 12 cm en 2 s et se répètent ;
  - le code qui défile à l'écran (`needsUpdate` toutes les 1,5 s, une ligne de plus) ;
  - la lampe de bureau allumée.
- **CEO** : la table du salon dressée, avec deux verres d'eau, une carafe, deux carnets et un carton plié « Bienvenue, {prénom} » avec la date du jour.
- **Salle de réunion** : l'écran du mur sud affiche « Réunion · 19 h 00 » sur fond Nuit, avec le symbole.
- *Pourquoi* : aujourd'hui l'étage ressemble à un plateau témoin. Ces traces disent que la direction est là sans montrer de visage.

### K. `site/static/js/scene/rooms/toit.js` : l'arrivée sur le toit (P haute pour les collisions, moyenne pour le reste ; E M)

**K1. Les collisions** (rapport `cto → toit` 91–98 %)
- L'œil traverse le plancher du toit (plan blanc texturé vers y = 182, x -7, z -31) : percer la trémie du deck au-dessus de l'escalier (x -9.5 → -4.5, z -27 → -34), comme le plafond du 42e est déjà percé dans `direction.js`.
- L'œil traverse aussi un vitrage à z = -34 (y 183.7) : faire de cette paroi de l'édicule une **porte vitrée** qui s'ouvre. Ajouter le signal `porteToit` à `PORTES` (`camera.js`), sur le plan z = -34, x -8 → -6, y 182 → 185.
- Son de porte et bouffée de vent en B3.
- Relancer `collisions.sh` jusqu'à 0 collision hors portes.

**K2. L'invitation**
- Une table haute ronde en [1.6, 0, -27.6] avec deux verres et une carafe.
- 4 lanternes basses (une `ctx.lumiere` chaude, 2 700 K, faible) le long du garde-corps.

**K3. La carte de visite** (P basse, E S)
- Un petit présentoir de cartes à côté de la plaque « Parlons-en ».
- Ajouter à `LIENS_CONTACT` une ligne « Enregistrer notre carte » → `/wintg.vcf`. Le fichier vCard contient : Wintg, contact@wintg.group, +228 71 23 07 58, wintg.group, X et LinkedIn.
- Le visiteur repart avec une carte, comme dans la réalité.

### L. `site/static/js/scene/rooms/voiture.js` : le trajet (P moyenne, E M)

- **Le chauffeur** :
  - au point `panneau-2`, il regarde vers le rétroviseur (`chauffeur.regarder(point du rétroviseur)`) pendant 2,5 s, avec la réplique `chauffeur-1` ;
  - à l'arrêt, il tourne la tête vers l'arrière (`regarder(caméra)`, lacet limité à 1,1 rad par `personnages.js`), avec la réplique `chauffeur-2` ;
  - son modèle passe au costume (voir F).
- **La navigation** : redessiner l'écran quand la distance à `DEPOSE.arret` franchit 900 m, 450 m et 60 m. Il affiche « Arrivée dans 2 min », « 1 min », puis « Arrivée », avec la ligne orange qui raccourcit.
- **Le clignotant** : voyant vert au tableau de bord, synchronisé avec le son (B3), à moins de 60 m de l'arrêt.
- **Les feux de détresse** : à l'arrêt, les deux clignotants arrière (et leur reflet `ctx.lumiere` orange au sol) clignotent à 1,5 Hz.
- **L'agent de dépose** : Security_Male_01 en [4.75, 0, 40.4], cap -π/2 + 0.3 (face à la portière), `m_idle_waiting_01`. Visible quand la voiture est arrêtée. Il `acquiescer()` à l'ouverture de la portière, avec la réplique `agent-depose`. Il se tient contre la portière ouverte : c'est lui qui l'ouvre.

### M. `site/static/js/scene/rooms/ville.js` : Lomé plutôt qu'une ville générique (P moyenne, E M)

- **Les hauteurs** : remplacer `h = 9 + Math.floor(r() * 12) * 3.2` par des immeubles bas en majorité :
  - `h = 3.2 * (1 + Math.floor(r() ** 2 * 5))`, soit 3 à 16 m ;
  - et un immeuble sur 12 de 20 à 35 m.
  - À Lomé, la plus haute tour fait environ 100 m : notre tour de 196 m reste une fiction assumée, mais la ville autour doit être basse.
- **Les zémidjans** : 12 à 20 motos instanciées (corps 1,8 × 0,7 × 1,1 m, pilote et passager en silhouettes sombres, phare jaune en émissif, feu arrière rouge) qui roulent sur la voie lente et les contre-allées, plus vite que la voiture pour certaines. Animation par `chaqueImage`, sans physique.
- **Le bord de route** : 8 étals (table, bâche, une lampe = `ctx.lumiere` 2 200 K, faible), 2 maquis (auvent, guirlande de petites ampoules en émissif, chaises en plastique), et quelques silhouettes debout, sans animation et à contre-jour, posées à plus de 15 m de la voiture.
- *Pourquoi* : sans motos ni vie au bord des routes, la ville ne ressemble pas à Lomé.

### N. `site/static/js/ui/interface.js` (P haute, E S)

- Le bouton Son règle **tout le son** (gain maître de `son.js`), pas seulement la voix.
- Le libellé ne change pas (Son / Muet).
- Le choix « Entrer avec le son » de l'intro démarre le contexte audio (geste utilisateur exigé par les navigateurs).
- Aucune autre modification de l'interface : rien ne surgit.

### O. `site/static/js/scene/rooms/ciel.js` (P basse, E S)

- Option : une lueur très faible, orange profond (#A84A08 à 4 % d'intensité), au ras de l'horizon ouest (-X). Elle n'est visible que depuis le toit et dit « le soleil vient de se coucher ».
- À essayer sur photo et à abandonner si elle fait « coucher de soleil » au lieu de « début de nuit ».

### P. `ARCHITECTURE.md` (P moyenne, E S, à faire à la fin de chaque groupe)

- Ajouter :
  - `son.js`, `sons/` et `sons/voix/` ;
  - les nouveaux signaux (`detecteur`, `tourniquet`, `porteEtage`, `porteToit`) ;
  - les nouveaux GLB (`afi`, garde en uniforme) et leurs animations ;
  - les personnages relais et la règle « on ne montre un relais que hors du champ » ;
  - les fonctions `badge` et `prevenir` de l'hôtesse.

---

## Partie 4 : l'ordre de travail conseillé

| Lot | Fichiers | Contenu | P | E |
|---|---|---|---|---|
| 1 | `tour.js`, `toit.js` (K1), `parcours.js` | Zéro collision hors portes | haute | S–M |
| 2 | `main.js` (A1–A3) | Pas, balancement, regard à 100°/s, pesée | haute | M |
| 3 | `son.js`, `sons/`, `interface.js`, `main.js` (A5) | Ambiances, portes, pas | haute | L |
| 4 | `hotesse.php`, `hotesse.js`, `personnages.js`, `main.js` (A4), `hall.js` (G5–G6) | Yawa : « Bonsoir », hochement, badge, au revoir sans coupure | haute | M |
| 5 | `hall.js` (G1–G4, G8, G10), `layout.js`, `camera.js`, `parcours.js` | Détecteur à l'entrée, tourniquets au palier, rideau d'air, horloge, bouton d'appel | haute | L |
| 6 | `convertir.py` + voix enregistrées (B5) | Uniforme, costume du chauffeur, Afi, animations cuites, 13 répliques | moyenne | M |
| 7 | `hall.js` (G7, G9), `ascenseur.js`, `direction.js` (J3) | Afi en 4 relais, figurants du hall, tableau de commande | haute | M |
| 8 | `direction.js` (J1, J2, J4, J5) | Palier d'étage, open space habité, traces de la direction | moyenne | L |
| 9 | `voiture.js`, `ville.js` | Chauffeur, navigation, clignotant, agent de dépose, zémidjans, ville basse | moyenne | L |
| 10 | `toit.js` (K2–K3), `ciel.js` | Invitation, carte vCard, lueur ouest | basse | S |

**Après chaque lot**
- `node --check` sur les fichiers touchés.
- `tools/collisions.sh` (0 collision hors portes ; alertes « regard » en baisse).
- Photos aux points `arret`, `securite`, `accueil`, `cabine`, `valeurs-1`, `cto`, `toit` et `contact` : `tools/photo.sh "@/?point=<id>&f=0.5" tools/photos/exp-<nom>.png 1280x720 40000`.
- Une visite complète avec le son, au casque.

**Ce qu'on ne fait pas**
- Pas de visage pour Awaki ni pour Samuel.
- Pas de nom de produit.
- Pas de texte en surimpression.
- Pas de mention de la technologie de l'hôtesse, ni dans ses paroles, ni dans les noms de fichiers.
- Le prénom du visiteur ne quitte pas la page.
