# Pages à module du panneau Wintg (wintg.org) - guide pour construire une page

Le panneau gère le serveur **wintg** (Ubuntu 26.04, 2.24.63.55 et 2a02:4780:83:3c2b::1 ; sur Internet : **wintg.org**,
jamais un autre nom). Lire d'abord `panneau/CLAUDE.md` (règles, design, pièges) et `plateforme/CLAUDE.md` (règles de
l'utilisateur). **Modèle à copier : la page Infos système** (tous ses fichiers sont cités plus bas).

## 1. Comment une page marche

Le panneau (PHP, utilisateur `panneau`, open_basedir, `exec` interdit) **ne lance aucune commande**. Il dépose une
demande JSON `{"<cle>": {"action": "...", ...}}` dans `donnees/demandes/` ; le service root `wintg-reglages` la vérifie et
l'applique avec le **module** de la page, puis écrit l'état de la page dans `donnees/<cle>.json` (lisible par le panneau).

| Côté | Fichier (un par page, rien de partagé) |
|---|---|
| Module root (Python 3, stdlib seulement) | `serveur/modules/<cle>.py` (installé dans `/usr/local/lib/wintg-reglages/` par deploy.sh) |
| Routes | `routes/pages/<page>.php` (chargé tout seul, déjà dans le groupe `auth` + `session.limitee`) |
| Contrôleur | `app/Http/Controllers/Pages/<Nom>Controller.php` |
| Classe d'aide (si besoin) | `app/Support/Pages/<Nom>.php` |
| Vue(s) | `resources/views/pages/<page>/*.blade.php` |
| JavaScript (si besoin) | `resources/js/pages/<page>.js` (chargé tout seul ; `import Alpine from '@alpinejs/csp'; Alpine.data('nom', () => ({...}))`) |
| Test | `tests/Feature/Pages/<Nom>Test.php` |
| Base (si besoin) | `database/migrations/2026_11_12_xxxxxx_<quoi>.php` (nom unique) |
| Notes | `docs/pages/<groupe>.md` |

Le nom de la route est **déjà fixé** dans `config/pages.php` (ex. `processus`, `emails.repondeur`) : la page apparaît dans
la barre dès que sa route existe. Ne pas modifier `config/pages.php`.

**Fichiers communs : NE PAS LES MODIFIER** (sauf exception écrite dans ta mission) : `routes/web.php`, `config/pages.php`,
`resources/views/layouts/*`, `resources/js/app.js`, `resources/css/app.css`, `serveur/wintg-reglages`, `deploy.sh`,
`CLAUDE.md`, les pages déjà faites (httpd, php, dns, ns, multi, ip, ssl, réglages, admins, claude…).

## 2. Le module root (`serveur/modules/<cle>.py`)

```python
CLE = 'processus'        # = nom du fichier ; demande {"processus": {...}} ; état donnees/processus.json
AGE_MAX = 60             # état relu quand il a plus de N s (None = seulement quand la page le demande)
LONGUES = {'installer'}  # actions longues (apt…) : le panneau n'attend pas, la page suit la tâche

def etat() -> dict:            # ce que la page affiche : RAPIDE (< 2 s), lecture seule, JAMAIS de secret
def appliquer(d, par, recharger) -> (bool, [str]):   # d['action'] ; par = identifiant de l'administrateur
```
- `W` (injecté) donne les outils du script root : `W.lancer(cmd, quoi)` (lève `W.Erreur` si échec), `W.sortie(cmd)`
  (stdout, '' si échec), `W.lire`, `W.ecrire(chemin, texte, mode)`, `W.Copies()` (`.ecrire` puis `.remettre()` en cas
  d'échec), `W.poser_ligne`, `W.apt([...], quoi)`, `W.valider_caddy(site, contenu)`, `W.appliquer_httpd({'site','contenu','essai':False}, par)`
  (écrit un site Caddy : validé, rechargé, sites vérifiés, ancienne version remise sinon), `W.appliquer_caddyfile(texte, quoi)`,
  `W.sites_presents()`, `W.fichier_site(site)`, `W.domaines_de(contenu)`, `W.pointe_ici(nom)`, `W.certificats_caddy()`,
  `W.ecrire_json(chemin, donnees)` (root:panneau 640), `W.telegram(texte)`, `W.ICI` (nos 2 adresses), `W.DONNEES`, `W.SITES`.
- `recharger.append(('reload', 'php8.4-fpm'))` : rechargé APRÈS l'écriture du résultat (indispensable pour PHP-FPM et
  tout ce qui fait tourner le panneau).
- **Règles** : tout ce qui vient du panneau est vérifié (regex stricte, listes fermées, bornes) ; copie avant de modifier
  (`fichier.avant-AAAAMMJJ` ou `W.Copies`) ; valider (`caddy validate`, `php-fpm -t`, `postfix check`, `nginx -t`,
  `sshd -t`, `named-checkconf`…) ; recharger ; vérifier que ça répond ; sinon **remettre l'ancien** et renvoyer `False`.
  Jamais `shell=True`, jamais de chaîne de commande construite avec une valeur reçue. Messages en français simple.
- Un logiciel manquant : `etat()` dit `{'installe': False, ...}` et le module a une action longue `installer` (apt,
  configuration de départ sûre, service activé, pare-feu si besoin) ; la page montre un bouton « Installer ».
- Essai (lecture seule, sur le vrai serveur) : `bash serveur/essai.sh <ton-nom> --module serveur/modules/<cle>.py`.

## 3. La page (Laravel 13, PHP 8.4)

- Lire : `App\Support\Module::rafraichir('<cle>', $request->user(), <âge en s>)` (affiche sans attendre, relit après).
- Agir : `[$ok, $message] = Module::demander('<cle>', ['action' => ...], $request->user(), <attente>)` puis
  `back()->with('toast'|'toast_erreur', ...)` ou `withErrors([...], '<sac>')` pour un formulaire dans une fenêtre.
  Action longue : `Module::lancer(...)` puis redirection ; `@include('partials.module', [...])` affiche « en cours » et
  recharge la page à la fin.
- Vérifier AUSSI côté panneau (mêmes règles que le module) avant de déposer. Alerte Telegram pour chaque action :
  `App\Services\Alerte::envoyer('… <b>'.Alerte::e($request->user()->affiche()).'</b> …')`.
- En-tête commun : `@include('partials.module', ['cle' => ..., 'etat' => $etat, 'icone' => ..., 'titre' => ..., 'phrase' => ...])`.
- Affichage : `App\Support\Format::octets / duree / nombre / date / pourcent`.

### Design (l'utilisateur est très exigeant : « nickel »)
- Sombre monochrome, comme les pages existantes (regarder `resources/views/pages/infos-systeme/index.blade.php`,
  `php/index.blade.php`, `ssl/*.blade.php`). Cartes `.carte` ; sur une ligne, **même hauteur** ; mêmes espaces.
- Tailwind 4 en classes utilitaires dans la vue ; classes communes : `.carte .bouton .bouton-blanc .bouton-petit
  .bouton-danger .champ-boite .champ-zone .reglage-choix .fenetre .fenetre-large .liste-tete .liste-ligne .pastille
  .pastille-ok|alerte|erreur|neutre .animate-tourne`. Liste : `grid grid-cols-[minmax(0,1.5fr)_…] items-center gap-4 px-5` + `.liste-tete` / `.liste-ligne`.
- Tailles **en rem** (`text-[0.82rem]`, `size-[1.1rem]`), jamais de px. Icônes **Heroicons** seulement (`<x-heroicon-o-… />`).
- **Pas de `<select>`** (radios `.reglage-choix` ou liste faite main), **pas d'alert/confirm/prompt** : fenêtres
  `<dialog class="fenetre" x-data="fenetre">` ; confirmation : bouton `x-on:click="confirmer"` avec `data-action`,
  `data-methode`, `data-titre`, `data-texte`, `data-bouton`, `data-danger` dans un parent `x-data="actions"` ;
  ouvrir une fenêtre : `x-on:click="ouvrir" data-cible="id"`. Envoi : `x-data="envoi"` + `x-bind:disabled="envoi"`.
- Alpine en version **CSP** : attributs = noms de propriétés/méthodes seulement (pas d'expressions). Dans une méthode
  appelée par `x-on`, `this.$el` est l'élément cliqué : partir de `e.currentTarget.closest('[x-data="…"]')`.
- Aucun script ni style écrit dans la page (CSP stricte).
- Textes en **français simple, courts** (public qui lit peu), petit tiret « - » seulement (jamais « — » ni « – »),
  rien d'interne sur une page publique. Un seul nom de serveur : wintg / wintg.org. Pas de bouton pour une fonction qui
  n'existe pas. Dire clairement ce qui est automatique.

## 4. Les tests

- `tests/Feature/Pages/<Nom>Test.php` sur le modèle `tests/Feature/Pages/InfosSystemeTest.php` : faux dossier d'échange,
  faux état JSON, vérifier l'affichage, les refus, et le contenu exact des demandes déposées. `Http::preventStrayRequests()`
  est actif (fausses réponses avec `Http::fake`).
- Lancer : `bash serveur/essai.sh <ton-nom> <Filtre>` (copie à part sur le serveur, PHP 8.4). Tout doit passer.
- **Interdit** : `deploy.sh`, toucher au site en ligne, installer ou modifier quoi que ce soit sur le serveur. Permis :
  commandes de LECTURE en SSH pour voir comment le serveur est fait (`ssh -i ~/.ssh/wintg_ops -o IdentitiesOnly=yes -p 52022 root@2.24.63.55 '…' < /dev/null`),
  jamais afficher un secret (.env, clés, mots de passe).

## 5. Le modèle « site » (pour toutes les pages qui touchent aux sites)

- Un site = un domaine principal : fichier Caddy `/etc/caddy/sites/<domaine>.caddy`, dossier `/srv/sites/<domaine>/`
  (`public/` = racine web, `logs/`, `tmp/`), utilisateur Linux propre `s-<domaine avec . → ->` (32 caractères au plus,
  shell `/usr/sbin/nologin`, home = le dossier du site), Caddy lit par ACL (`setfacl -R -m u:caddy:rX`, + défaut).
- PHP : réserve PHP-FPM `/etc/php/<v>/fpm/pool.d/<domaine>.conf` (`[<domaine>]`, user/group du site, `listen =
  /run/php/<domaine>.sock`, owner caddy, `pm = ondemand`, `open_basedir = /srv/sites/<domaine>/:/tmp/`, mêmes fonctions
  interdites que la réserve du panneau). Bloc Caddy : `import commun`, `root * /srv/sites/<domaine>/public`,
  `php_fastcgi unix//run/php/<domaine>.sock`, `file_server`.
- Le panneau (wintg.org) et les sites « en préparation » créés par la page Certificats SSL existent déjà : ne pas les casser.

## 6. E-mail (architecture commune aux deux agents e-mail)

- Postfix (déjà là, aujourd'hui en sortie seulement) + **Dovecot** (IMAP 993, POP3 995, LMTP, Sieve/ManageSieve) +
  **Rspamd** (antispam, signature DKIM, milter `inet:127.0.0.1:11332`, Redis déjà là). Ports ouverts dans ufw : 25, 465,
  587, 993, 995 (ManageSieve 4190 seulement en local). Certificat : celui de **wintg.org** (Caddy) ; un nom par domaine
  plus tard si besoin (SNI). myhostname = wintg.org (déjà).
- Boîtes virtuelles : utilisateur `vmail` (uid/gid 5000), `/var/vmail/<domaine>/<utilisateur>/` (Maildir).
- Comptes : `/etc/dovecot/wintg-comptes` (passwd-file : `adresse:{ARGON2ID}…:5000:5000::/var/vmail/<dom>/<user>::userdb_quota_rule=*:storage=<n>M`),
  640 root:dovecot ; mot de passe haché avec `doveadm pw -s ARGON2ID` (passé par stdin, jamais en argument visible).
- Postfix : `/etc/postfix/wintg/` : `domaines` (virtual_mailbox_domains), `boites` (virtual_mailbox_maps),
  `alias` (virtual_alias_maps : redirections, attrape-tout `@domaine adresse`, listes), `postmap` après chaque écriture ;
  `virtual_transport = lmtp:unix:private/dovecot-lmtp` ; SASL par Dovecot pour 465/587.
- Sieve : script actif `/var/vmail/<dom>/<user>/sieve/wintg.sieve` qui inclut `wintg-filtres.sieve`,
  `wintg-absence.sieve`, `wintg-repondeur.sieve` (chacun écrit par sa page).
- DKIM : sélecteur `wintg`, clés `/var/lib/rspamd/dkim/<domaine>.wintg.key`. Les enregistrements DNS (MX, SPF, DKIM,
  DMARC) se posent chez Hostinger par l'API depuis le PANNEAU (`App\Support\Dns::ecrireGroupe`), jamais par le module.
- Les domaines qui ont déjà leurs e-mails ailleurs (MX chez un autre) ne sont jamais changés sans un clic explicite.

## 7. Fin de mission

- `docs/pages/<groupe>.md` : pour chaque page, ce qu'elle fait, ses fichiers, ses actions, **les règles et réglages de
  sécurité choisis** (ils iront dans le PDF des règles), ce qu'il faut installer, ce qui reste à faire.
- Commit dans ton worktree : `git -c user.name="Wintg" -c user.email="contact@wintg.group" commit` - **jamais de ligne
  « Co-Authored-By »**. Ne pas pousser.
