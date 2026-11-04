{{--
    La mini app Telegram de Letou (4 nov. 2026, refaite à sa demande) : SEULEMENT l'assistant, dans Telegram, aucune
    autre page du site. Chaque appel porte l'identité signée par Telegram (Telegram.WebApp.initData), jamais une
    session (App\Http\Controllers\TelegramAppController, App\Services\TelegramMiniApp). Menu : le compte, une nouvelle
    discussion, se connecter (e-mail + code) ou se déconnecter. Les actions se confirment dans leur carte ; l'argent
    qui sort, par le Tchin PIN tapé sur le clavier de la mini app. Feuilles décollées des bords, un seul « Fermer ».
--}}
<x-layouts.base title="Letou">
    <div class="tm" x-data="miniLetou()" x-init="demarrer()">
        {{-- Le chargement : les pièces Tchin du kit --}}
        <div class="tm-charge" x-show="!pret">
            <img class="tm-charge__pieces" src="{{ asset('images/chargement/tchin_orange_normal_x1.gif') }}" alt="" width="240" height="240">
            <p class="tm-charge__nom">Letou</p>
            <p class="tm-charge__texte" x-text="horsTelegram ? 'Ouvrez Letou depuis Telegram (@tchin_ia_bot).' : 'Un instant…'">Un instant…</p>
        </div>

        <template x-if="pret">
            <div class="tm-app">
                {{-- L'en-tête : Letou, le compte, le menu --}}
                <header class="tm-tete">
                    <img class="tm-tete__letou" x-bind:src="images[pense ? 'reflexion' : 'repos']" alt="" width="320" height="320">
                    <div class="tm-tete__noms">
                        <p class="tm-tete__nom">Letou</p>
                        <p class="tm-tete__statut" x-text="statut()"></p>
                    </div>
                    <button type="button" class="tm-tete__menu" aria-label="Menu" x-on:click="ouvrir('menu')">
                        <svg viewBox="0 0 24 24"><circle cx="5" cy="12" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="19" cy="12" r="1.7"/></svg>
                    </button>
                </header>

                {{-- La discussion --}}
                <main class="tm-fil" x-ref="fil">
                    <div class="tm-vide" x-show="!messages.length">
                        <img class="tm-vide__letou" x-bind:src="images.salut" alt="" width="320" height="320">
                        <p class="tm-vide__bonjour" x-text="(prenom ? 'Bonjour ' + prenom : 'Bonjour') + ' 👋'"></p>
                        <p class="tm-vide__texte" x-text="mode === 'letou' ? 'Que voulez-vous faire ? Je m’occupe de votre compte Tchin.' : 'Posez-moi votre question sur Tchin : un paiement, un retrait, les frais…'"></p>
                        <div class="tm-idees">
                            <template x-for="i in idees" :key="i">
                                <button type="button" class="tm-idee" x-text="i" x-on:click="texte = i; envoyer()"></button>
                            </template>
                        </div>
                        <button type="button" class="tm-vide__connexion" x-show="!compte" x-on:click="ouvrir('connexion')">Se connecter à mon compte Tchin</button>
                    </div>

                    <template x-for="(m, n) in messages" :key="m.cle">
                        <div x-bind:class="'tm-ligne tm-ligne--' + m.role">
                            <div class="tm-bulle" x-show="m.html" x-html="m.html"></div>

                            {{-- Une action à confirmer --}}
                            <template x-if="m.carte && m.carte.type === 'action'">
                                <div class="tm-carte">
                                    <p class="tm-carte__titre" x-text="m.carte.titre"></p>
                                    <template x-for="l in (m.carte.lignes || [])">
                                        <p class="tm-carte__ligne"><span x-text="l[0]"></span><b x-text="l[1]"></b></p>
                                    </template>
                                    <p class="tm-carte__pin" x-show="m.carte.pin && m.carte.statut === 'attente'">🔐 Confirmé avec votre Tchin PIN</p>
                                    <div class="tm-carte__choix" x-show="m.carte.statut === 'attente'">
                                        <button type="button" class="tm-bouton tm-bouton--plein" x-bind:disabled="occupe" x-on:click="confirmer(m.carte, true)">Oui, fais-le</button>
                                        <button type="button" class="tm-bouton" x-bind:disabled="occupe" x-on:click="confirmer(m.carte, false)">Non</button>
                                    </div>
                                    <p class="tm-carte__fin" x-show="m.carte.statut !== 'attente'" x-text="finCarte(m.carte)"></p>
                                    <a class="tm-carte__adresse" x-show="m.carte.statut === 'fait' && m.carte.resultat && m.carte.resultat.adresse"
                                       x-bind:href="m.carte.resultat && m.carte.resultat.adresse" x-text="m.carte.resultat && m.carte.resultat.adresse"></a>
                                </div>
                            </template>

                            {{-- Une question : des choix, ou une réponse écrite --}}
                            <template x-if="m.carte && (m.carte.type === 'question' || m.carte.type === 'code')">
                                <div class="tm-carte">
                                    <p class="tm-carte__titre" x-text="m.carte.question"></p>
                                    <div class="tm-idees" x-show="m.carte.statut === 'attente' && (m.carte.options || []).length">
                                        <template x-for="o in (m.carte.options || [])">
                                            <button type="button" class="tm-idee" x-text="o" x-bind:disabled="occupe" x-on:click="repondre(m.carte, o)"></button>
                                        </template>
                                    </div>
                                    <p class="tm-carte__aide" x-show="m.carte.statut === 'attente'"
                                       x-text="m.carte.type === 'code' ? 'Écrivez le code en bas.' : ((m.carte.options || []).length ? (m.carte.autre ? 'Ou écrivez votre réponse en bas.' : '') : 'Écrivez votre réponse en bas.')"></p>
                                    <button type="button" class="tm-lien" x-show="m.carte.statut === 'attente'" x-bind:disabled="occupe" x-on:click="confirmer(m.carte, false)">Passer</button>
                                    <p class="tm-carte__fin" x-show="m.carte.statut !== 'attente'" x-text="m.carte.statut === 'fait' ? '✔ Répondu' : 'Passée'"></p>
                                </div>
                            </template>
                        </div>
                    </template>

                    <div class="tm-ligne tm-ligne--letou" x-show="pense">
                        <div class="tm-bulle tm-bulle--pense">
                            <img src="{{ asset('images/chargement/tchin_orange_petit_x1.gif') }}" alt="" width="120" height="120">
                            <span>Letou réfléchit…</span>
                        </div>
                    </div>
                </main>

                {{-- La saisie --}}
                <footer class="tm-barre">
                    <div class="tm-pieces" x-show="pieces.length">
                        <template x-for="(p, i) in pieces">
                            <span class="tm-piece"><span x-text="p.name"></span><button type="button" aria-label="Retirer" x-on:click="pieces.splice(i, 1)">×</button></span>
                        </template>
                    </div>
                    <form class="tm-saisie" x-on:submit.prevent="envoyer()">
                        <button type="button" class="tm-saisie__plus" aria-label="Joindre" x-show="mode === 'letou' || !compte" x-on:click="$refs.fichier.click()">
                            <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        </button>
                        <input type="file" x-ref="fichier" class="tm-cache" multiple
                               x-bind:accept="mode === 'letou' ? 'image/*,application/pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.ppt,.pptx,.odt,.ods' : 'image/*'"
                               x-on:change="ajouter($event)">
                        <textarea x-ref="champ" rows="1" x-model="texte" x-bind:placeholder="placeholder()" x-bind:inputmode="attente && attente.type === 'code' ? 'numeric' : 'text'"
                                  x-on:input="grandir()" x-on:keydown.enter="if (!$event.shiftKey && !mobile) { $event.preventDefault(); envoyer() }"></textarea>
                        <button class="tm-saisie__envoi" aria-label="Envoyer" x-bind:disabled="occupe || (!texte.trim() && !pieces.length)">
                            <svg viewBox="0 0 24 24"><path d="M4 12l16-8-6 16-2.5-6.5z"/></svg>
                        </button>
                    </form>
                </footer>
            </div>
        </template>

        {{-- Les feuilles : le voile, puis la feuille ouverte --}}
        <div class="tm-voile" x-show="feuille" x-cloak x-transition.opacity x-on:click="fermer()"></div>

        {{-- Le menu : le compte, nouvelle discussion, se connecter / se déconnecter --}}
        <section class="tm-feuille" x-show="feuille === 'menu'" x-cloak x-transition>
            <template x-if="compte && !quitter">
                <div>
                    <p class="tm-feuille__titre">Votre compte</p>
                    <div class="tm-compte">
                        <p><span>Tchin ID</span><b x-text="compte.tchin_id || '-'"></b></p>
                        <p x-show="compte.entreprise"><span>Entreprise</span><b x-text="compte.entreprise"></b></p>
                        <p><span>E-mail</span><b x-text="compte.email"></b></p>
                        <p><span>Identité</span><b x-text="identite()"></b></p>
                        <p x-show="compte.suspendu"><span>Compte</span><b>Suspendu</b></p>
                    </div>
                    <button type="button" class="tm-bouton tm-bouton--plein" x-on:click="nouvelle()">Nouvelle discussion</button>
                    <button type="button" class="tm-bouton" x-on:click="quitter = true">Se déconnecter</button>
                </div>
            </template>
            <template x-if="compte && quitter">
                <div>
                    <p class="tm-feuille__titre">Se déconnecter ?</p>
                    <p class="tm-feuille__texte">Letou ne pourra plus agir sur le compte <b x-text="compte.tchin_id || compte.email"></b> depuis ce Telegram. Vous pourrez vous reconnecter quand vous voulez.</p>
                    <button type="button" class="tm-bouton tm-bouton--plein" x-bind:disabled="occupe" x-on:click="deconnecter()">Oui, me déconnecter</button>
                </div>
            </template>
            <template x-if="!compte">
                <div>
                    <p class="tm-feuille__titre">Sans compte</p>
                    <p class="tm-feuille__texte">Je réponds à vos questions sur Tchin. Connectez votre compte et je m’occupe aussi de vos liens de paiement, de vos ventes et de vos retraits.</p>
                    <button type="button" class="tm-bouton tm-bouton--plein" x-on:click="ouvrir('connexion')">Se connecter</button>
                    <button type="button" class="tm-bouton" x-on:click="nouvelle()">Nouvelle discussion</button>
                </div>
            </template>
            <button type="button" class="tm-bouton tm-bouton--fermer" x-on:click="fermer()">Fermer</button>
        </section>

        {{-- La connexion : l'e-mail, puis le code --}}
        <section class="tm-feuille" x-show="feuille === 'connexion'" x-cloak x-transition>
            <form x-show="!codeEnvoye" x-on:submit.prevent="demanderCode()">
                <p class="tm-feuille__titre">Se connecter</p>
                <p class="tm-feuille__texte">L’adresse e-mail de votre compte Tchin : je vous envoie un code.</p>
                <input type="email" x-model="email" x-ref="email" inputmode="email" autocomplete="email" placeholder="vous@exemple.com" required class="tm-champ">
                <p class="tm-erreur" x-show="erreur" x-text="erreur"></p>
                <button class="tm-bouton tm-bouton--plein" x-bind:disabled="occupe" x-text="occupe ? 'Envoi…' : 'Recevoir le code'"></button>
                <p class="tm-feuille__petit">Pas encore de compte ? Créez-le sur <a href="https://tchin.tech">tchin.tech</a>.</p>
            </form>
            <form x-show="codeEnvoye" x-on:submit.prevent="verifierCode()">
                <p class="tm-feuille__titre">Le code</p>
                <p class="tm-feuille__texte">Si un compte Tchin existe avec <b x-text="masque"></b>, un code à 6 chiffres vient d’y partir (regardez aussi les spams).</p>
                <input x-model="code" x-ref="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="123456" required class="tm-champ tm-champ--code">
                <p class="tm-erreur" x-show="erreur" x-text="erreur"></p>
                <button class="tm-bouton tm-bouton--plein" x-bind:disabled="occupe" x-text="occupe ? 'Vérification…' : 'Me connecter'"></button>
                <button type="button" class="tm-lien" x-on:click="codeEnvoye = false; erreur = ''; code = ''">Changer d’adresse</button>
            </form>
            <button type="button" class="tm-bouton tm-bouton--fermer" x-on:click="fermer()">Fermer</button>
        </section>

        {{-- Le Tchin PIN : 6 chiffres, tapés ici, envoyés au serveur seulement --}}
        <section class="tm-feuille" x-show="feuille === 'pin'" x-cloak x-transition>
            <p class="tm-feuille__titre">Tchin PIN</p>
            <p class="tm-feuille__texte" x-text="pinCarte ? pinCarte.titre : ''"></p>
            <div class="tm-points">
                <template x-for="i in 6"><span x-bind:class="i <= pin.length ? 'plein' : ''"></span></template>
            </div>
            <p class="tm-erreur tm-erreur--centre" x-show="erreur" x-text="erreur"></p>
            <div class="tm-clavier">
                <template x-for="t in ['1','2','3','4','5','6','7','8','9','','0','⌫']">
                    <button type="button" x-bind:class="t === '' ? 'vide' : ''" x-bind:disabled="t === '' || occupe" x-text="t" x-on:click="touche(t)"></button>
                </template>
            </div>
            <button type="button" class="tm-bouton tm-bouton--fermer" x-on:click="fermer()">Fermer</button>
        </section>
    </div>

    <style>
        [x-cloak] { display: none !important; }
        html, body { height: 100%; }
        body { overflow: hidden; }
        .tm { height: 100dvh; color: #161616; }
        .tm-cache { display: none; }
        .tm-charge { position: fixed; inset: 0; z-index: 30; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem; background: #FFF8EF; }
        .tm-charge__pieces { width: 7rem; height: 7rem; object-fit: contain; }
        .tm-charge__nom { margin: .5rem 0 0; font-size: 1.35rem; line-height: 1.1; }
        .tm-charge__texte { margin: 0; padding: 0 2rem; color: rgba(22, 22, 22, .55); font-size: .9rem; text-align: center; }

        .tm-app { display: flex; flex-direction: column; height: 100dvh; }
        .tm-tete { display: flex; align-items: center; gap: .65rem; padding: .7rem 1rem; background: rgba(255, 248, 239, .94); border-bottom: .0625rem solid rgba(22, 22, 22, .08); }
        .tm-tete__letou { width: 2.6rem; height: 2.6rem; object-fit: contain; }
        .tm-tete__noms { min-width: 0; flex: 1; }
        .tm-tete__nom { margin: 0; font-size: 1.05rem; line-height: 1.15; }
        .tm-tete__statut { margin: .1rem 0 0; overflow: hidden; color: rgba(22, 22, 22, .55); font-size: .75rem; white-space: nowrap; text-overflow: ellipsis; }
        .tm-tete__menu { display: grid; place-items: center; width: 2.4rem; height: 2.4rem; border: 0; border-radius: 999rem; background: rgba(22, 22, 22, .06); }
        .tm-tete__menu svg { width: 1.25rem; height: 1.25rem; fill: #161616; }

        .tm-fil { flex: 1; overflow-y: auto; padding: 1rem 1rem .5rem; -webkit-overflow-scrolling: touch; }
        .tm-vide { display: flex; flex-direction: column; align-items: center; padding-top: 1.5rem; text-align: center; }
        .tm-vide__letou { width: 7rem; height: 7rem; object-fit: contain; }
        .tm-vide__bonjour { margin: .5rem 0 0; font-size: 1.3rem; }
        .tm-vide__texte { margin: .35rem 0 0; color: rgba(22, 22, 22, .6); font-size: .92rem; line-height: 1.45; }
        .tm-vide__connexion { margin-top: 1rem; padding: .4rem; border: 0; background: transparent; color: #161616; font-size: .9rem; text-decoration: underline; }
        .tm-idees { display: flex; flex-wrap: wrap; justify-content: center; gap: .45rem; margin-top: 1rem; }
        .tm-idee { padding: .55rem .9rem; border: .0625rem solid rgba(22, 22, 22, .14); border-radius: 999rem; background: #fff; color: #161616; font-size: .85rem; white-space: nowrap; }

        .tm-ligne { display: flex; flex-direction: column; margin-bottom: .65rem; }
        .tm-ligne--moi { align-items: flex-end; }
        .tm-ligne--letou { align-items: flex-start; }
        .tm-ligne--note { align-items: center; }
        .tm-bulle { max-width: 85%; padding: .65rem .9rem; border-radius: 1.15rem; background: #fff; font-size: .95rem; line-height: 1.45; white-space: pre-wrap; overflow-wrap: anywhere; box-shadow: 0 .1rem .5rem rgba(22, 22, 22, .05); }
        .tm-ligne--moi .tm-bulle { border-bottom-right-radius: .35rem; background: #161616; color: #FDF6EC; }
        .tm-ligne--letou .tm-bulle { border-bottom-left-radius: .35rem; }
        .tm-ligne--note .tm-bulle { max-width: 92%; background: rgba(22, 22, 22, .05); box-shadow: none; color: rgba(22, 22, 22, .7); font-size: .82rem; text-align: center; }
        .tm-ligne--erreur .tm-bulle { background: #FCE8E6; color: #B3261E; box-shadow: none; font-size: .85rem; }
        .tm-bulle a { color: inherit; text-decoration: underline; }
        .tm-bulle code { padding: .05rem .3rem; border-radius: .35rem; background: rgba(22, 22, 22, .07); font-size: .85em; }
        .tm-bulle pre { margin: .35rem 0; padding: .65rem; overflow-x: auto; border-radius: .7rem; background: #161616; color: #FDF6EC; white-space: pre; font-size: .78rem; }
        .tm-bulle pre code { padding: 0; background: transparent; }
        .tm-bulle--pense { display: flex; align-items: center; gap: .5rem; color: rgba(22, 22, 22, .6); font-size: .88rem; }
        .tm-bulle--pense img { width: 1.6rem; height: 1.6rem; object-fit: contain; }

        .tm-carte { width: 85%; margin-top: .4rem; padding: .85rem .95rem; border: .0625rem solid rgba(22, 22, 22, .1); border-radius: 1.15rem; background: #fff; }
        .tm-carte__titre { margin: 0 0 .45rem; font-size: .98rem; }
        .tm-carte__ligne { display: flex; justify-content: space-between; gap: .75rem; margin: .2rem 0; font-size: .86rem; }
        .tm-carte__ligne span { color: rgba(22, 22, 22, .55); }
        .tm-carte__ligne b { font-weight: 400; text-align: right; overflow-wrap: anywhere; }
        .tm-carte__pin { margin: .6rem 0 0; color: rgba(22, 22, 22, .6); font-size: .8rem; }
        .tm-carte__choix { display: flex; gap: .5rem; margin-top: .75rem; }
        .tm-carte__choix .tm-bouton { flex: 1; margin: 0; }
        .tm-carte__fin { margin: .65rem 0 0; color: rgba(22, 22, 22, .6); font-size: .85rem; }
        .tm-carte__adresse { display: block; margin-top: .3rem; color: #161616; font-size: .85rem; overflow-wrap: anywhere; }
        .tm-carte__aide { margin: .6rem 0 0; color: rgba(22, 22, 22, .55); font-size: .8rem; }
        .tm-carte .tm-idees { justify-content: flex-start; margin-top: .3rem; }

        .tm-barre { padding: .5rem .75rem calc(.6rem + env(safe-area-inset-bottom)); background: rgba(255, 248, 239, .96); border-top: .0625rem solid rgba(22, 22, 22, .08); }
        .tm-pieces { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .4rem; }
        .tm-piece { display: inline-flex; align-items: center; gap: .3rem; max-width: 100%; padding: .3rem .6rem; border-radius: 999rem; background: #fff; font-size: .78rem; }
        .tm-piece span { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; max-width: 12rem; }
        .tm-piece button { border: 0; background: transparent; font-size: 1rem; line-height: 1; }
        .tm-saisie { display: flex; align-items: flex-end; gap: .45rem; }
        .tm-saisie textarea { flex: 1; min-width: 0; max-height: 8rem; padding: .65rem 1rem; border: .0625rem solid rgba(22, 22, 22, .14); border-radius: 1.4rem; background: #fff; color: #161616; font: inherit; font-size: 1rem; line-height: 1.35; resize: none; outline: none; }
        .tm-saisie textarea:focus { border-color: rgba(22, 22, 22, .4); }
        .tm-saisie__plus, .tm-saisie__envoi { display: grid; place-items: center; flex: none; width: 2.6rem; height: 2.6rem; border: 0; border-radius: 999rem; }
        .tm-saisie__plus { background: rgba(22, 22, 22, .07); }
        .tm-saisie__plus svg { width: 1.2rem; height: 1.2rem; fill: none; stroke: #161616; stroke-width: 2; stroke-linecap: round; }
        .tm-saisie__envoi { background: #E17A21; }
        .tm-saisie__envoi:disabled { opacity: .45; }
        .tm-saisie__envoi svg { width: 1.15rem; height: 1.15rem; fill: #fff; }

        .tm-voile { position: fixed; inset: 0; z-index: 40; background: rgba(22, 22, 22, .45); }
        .tm-feuille { position: fixed; left: .75rem; right: .75rem; bottom: calc(.75rem + env(safe-area-inset-bottom)); z-index: 41; max-height: 85dvh; overflow-y: auto; padding: 1.25rem 1.1rem 1rem; border-radius: 1.6rem; background: #FFF8EF; }
        .tm-feuille__titre { margin: 0; font-size: 1.15rem; }
        .tm-feuille__texte { margin: .4rem 0 .9rem; color: rgba(22, 22, 22, .65); font-size: .9rem; line-height: 1.45; }
        .tm-feuille__petit { margin: .8rem 0 0; color: rgba(22, 22, 22, .5); font-size: .8rem; text-align: center; }
        .tm-feuille__petit a { color: #161616; }
        .tm-compte { margin: .75rem 0 1rem; padding: .4rem .9rem; border-radius: 1.1rem; background: #fff; }
        .tm-compte p { display: flex; justify-content: space-between; gap: .75rem; margin: 0; padding: .5rem 0; border-bottom: .0625rem solid rgba(22, 22, 22, .06); font-size: .88rem; }
        .tm-compte p:last-child { border-bottom: 0; }
        .tm-compte span { color: rgba(22, 22, 22, .55); }
        .tm-compte b { font-weight: 400; text-align: right; overflow-wrap: anywhere; }
        .tm-champ { width: 100%; margin-bottom: .6rem; padding: .85rem 1.1rem; border: .0625rem solid rgba(22, 22, 22, .15); border-radius: 999rem; background: #fff; color: #161616; font-size: 1rem; text-align: center; outline: none; }
        .tm-champ--code { letter-spacing: .5em; font-size: 1.25rem; }
        .tm-bouton { display: block; width: 100%; margin-top: .5rem; padding: .85rem 1rem; border: .0625rem solid rgba(22, 22, 22, .15); border-radius: 999rem; background: #fff; color: #161616; font-size: .95rem; text-align: center; white-space: nowrap; }
        .tm-bouton--plein { border-color: #161616; background: #161616; color: #FDF6EC; }
        .tm-bouton--fermer { margin-top: .75rem; border-color: transparent; background: rgba(22, 22, 22, .06); }
        .tm-bouton:disabled { opacity: .55; }
        .tm-lien { margin-top: .5rem; padding: .3rem; border: 0; background: transparent; color: rgba(22, 22, 22, .6); font-size: .85rem; text-decoration: underline; }
        .tm-erreur { margin: 0 0 .4rem; color: #B3261E; font-size: .85rem; }
        .tm-erreur--centre { text-align: center; }
        .tm-points { display: flex; justify-content: center; gap: .8rem; margin: .25rem 0 1rem; }
        .tm-points span { width: .85rem; height: .85rem; border: .0625rem solid #161616; border-radius: 999rem; }
        .tm-points span.plein { background: #161616; }
        .tm-clavier { display: flex; flex-wrap: wrap; gap: .5rem; }
        .tm-clavier button { flex: 0 0 calc((100% - 1rem) / 3); height: 3.4rem; border: 0; border-radius: 1rem; background: #fff; color: #161616; font-size: 1.35rem; }
        .tm-clavier button.vide { visibility: hidden; }
        .tm-clavier button:active { background: rgba(22, 22, 22, .08); }
    </style>

    @push('scripts')
        <script src="https://telegram.org/js/telegram-web-app.js"></script>
        <script>
            function miniLetou() {
                const tg = window.Telegram && window.Telegram.WebApp;
                const base = @json(asset('images/letou'));
                const cle = () => Math.random().toString(36).slice(2);

                return {
                    pret: false, horsTelegram: false, init: '', prenom: '', compte: null, mode: 'public', idees: [], messages: [],
                    texte: '', pieces: [], occupe: false, pense: false, attente: null, mobile: /Android|iPhone|iPad/i.test(navigator.userAgent),
                    feuille: null, quitter: false, email: '', code: '', masque: '', codeEnvoye: false, erreur: '', pin: '', pinCarte: null,
                    images: { salut: base + '/salut.webp', repos: base + '/repos.webp', reflexion: base + '/reflexion.webp' },

                    demarrer() {
                        if (!tg || !tg.initData) { this.horsTelegram = true; return; }
                        tg.ready();
                        tg.expand();
                        try { tg.setHeaderColor('#FFF8EF'); tg.setBackgroundColor('#FFF8EF'); } catch (e) {}
                        try { tg.disableVerticalSwipes(); } catch (e) {}
                        try { tg.BackButton.onClick(() => this.fermer()); } catch (e) {}
                        this.init = tg.initData;
                        // Un lien dans une réponse s'ouvre hors de la mini app (Telegram, ou le navigateur).
                        document.addEventListener('click', (e) => {
                            const a = e.target.closest && e.target.closest('a[href]');
                            if (!a) { return; }
                            e.preventDefault();
                            const h = a.href;
                            if (/^https:\/\/t\.me\//.test(h)) { tg.openTelegramLink(h); } else { tg.openLink(h); }
                        });
                        this.charger();
                    },
                    async charger() {
                        const r = await this.appel('etat', {});
                        if (!r.ok) { this.pret = true; this.ajouterNote(r.message, true); return; }
                        this.appliquer(r);
                        this.pret = true;
                        this.$nextTick(() => this.basDuFil());
                    },
                    appliquer(r) {
                        this.prenom = r.prenom || '';
                        this.compte = r.compte || null;
                        this.mode = r.mode || 'public';
                        this.idees = r.idees || [];
                        if (this.mode === 'letou') {
                            this.messages = (r.messages || []).map((m) => Object.assign({ cle: cle() }, m));
                        } else {
                            this.messages = this.lireLocal();
                        }
                        this.majAttente();
                    },
                    async appel(quoi, corps, fichiers) {
                        try {
                            let options;
                            if (fichiers && fichiers.length) {
                                const f = new FormData();
                                f.append('init', this.init);
                                Object.keys(corps).forEach((k) => f.append(k, corps[k]));
                                fichiers.forEach((x) => f.append('fichiers[]', x));
                                options = { method: 'POST', headers: { 'Accept': 'application/json' }, body: f };
                            } else {
                                options = { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(Object.assign({ init: this.init }, corps)) };
                            }
                            const r = await fetch('/telegram/app/' + quoi, options);
                            let j = {};
                            try { j = await r.json(); } catch (e) {}
                            if (!r.ok && !j.message) { j.message = r.status === 401 ? 'Fermez puis rouvrez Letou depuis Telegram.' : 'Je n’ai pas pu répondre. Réessayez.'; }
                            return Object.assign({ ok: r.ok }, j);
                        } catch (e) {
                            return { ok: false, message: 'Pas de connexion. Réessayez dans un instant.' };
                        }
                    },

                    // ---------------------------------------------------------------- la discussion
                    statut() {
                        if (!this.compte) { return 'Sans compte · Assistance Tchin'; }
                        if (this.compte.suspendu) { return 'Compte suspendu'; }
                        if (this.mode !== 'letou') { return (this.compte.tchin_id || this.compte.email) + ' · identité à vérifier'; }
                        return this.compte.tchin_id || this.compte.email;
                    },
                    placeholder() {
                        if (this.attente && this.attente.type === 'code') { return 'Le code…'; }
                        if (this.attente && this.attente.type === 'question') { return 'Votre réponse…'; }
                        return 'Écrivez à Letou…';
                    },
                    grandir() { const t = this.$refs.champ; if (!t) { return; } t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight, 8 * parseFloat(getComputedStyle(document.documentElement).fontSize)) + 'px'; },
                    basDuFil() { const f = this.$refs.fil; if (f) { f.scrollTop = f.scrollHeight; } },
                    ajouterNote(m, erreur) { this.messages.push({ cle: cle(), role: erreur ? 'erreur' : 'note', html: this.echapper(m || '') }); this.$nextTick(() => this.basDuFil()); },
                    echapper(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; },
                    ajouter(e) {
                        const max = 20 * 1024 * 1024;
                        for (const f of Array.from(e.target.files || [])) {
                            if (f.size > max) { this.ajouterNote('« ' + f.name + ' » est trop lourd : 20 Mo au plus.', true); continue; }
                            if (this.pieces.length < 10) { this.pieces.push(f); }
                        }
                        e.target.value = '';
                    },
                    majAttente() {
                        this.attente = null;
                        for (let i = this.messages.length - 1; i >= 0; i--) {
                            const k = this.messages[i].carte;
                            if (k && k.statut === 'attente') { this.attente = k; break; }
                        }
                    },
                    recevoir(r) {
                        if (r.carte) { this.messages.forEach((m) => { if (m.carte && m.carte.action === r.carte.action) { m.carte = r.carte; } }); }
                        (r.messages || []).forEach((m) => this.messages.push(Object.assign({ cle: cle() }, m)));
                        if (r.alerte) { this.ajouterNote(r.alerte, true); }
                        this.majAttente();
                        this.garderLocal();
                        try { tg.HapticFeedback.impactOccurred('light'); } catch (e) {}
                        this.$nextTick(() => this.basDuFil());
                    },
                    async envoyer() {
                        const t = this.texte.trim();
                        if (this.occupe || (!t && !this.pieces.length)) { return; }
                        // Une question ou un code attend sa réponse : ce message y répond.
                        if (this.attente && (this.attente.type === 'question' || this.attente.type === 'code') && t && !this.pieces.length) {
                            return this.repondre(this.attente, t);
                        }
                        const fichiers = this.pieces.slice();
                        this.messages.push({ cle: cle(), role: 'moi', html: this.echapper(t) + (fichiers.length ? (t ? '\n' : '') + '📎 ' + this.echapper(fichiers.map((f) => f.name).join(', ')) : '') });
                        this.texte = '';
                        this.pieces = [];
                        this.$nextTick(() => { this.grandir(); this.basDuFil(); });
                        this.occupe = true;
                        this.pense = true;
                        const r = await this.appel('envoyer', { texte: t }, fichiers);
                        this.occupe = false;
                        this.pense = false;
                        if (!r.ok) { this.ajouterNote(r.message, true); return; }
                        this.recevoir(r);
                    },
                    async repondre(carte, reponse) {
                        if (this.occupe) { return; }
                        this.texte = '';
                        this.$nextTick(() => this.grandir());
                        this.messages.push({ cle: cle(), role: 'moi', html: this.echapper(carte.type === 'code' ? '•'.repeat(Math.min(8, reponse.length)) : reponse) });
                        this.occupe = true;
                        this.pense = true;
                        this.$nextTick(() => this.basDuFil());
                        const r = await this.appel('repondre', { action: carte.action, reponse: reponse });
                        this.occupe = false;
                        this.pense = false;
                        if (!r.ok) { this.ajouterNote(r.message, true); return; }
                        this.recevoir(r);
                    },
                    async confirmer(carte, oui, pin) {
                        if (this.occupe) { return; }
                        this.occupe = true;
                        if (!pin) { this.pense = true; }
                        const r = await this.appel('action', { action: carte.action, oui: oui ? 1 : 0, pin: pin || '' });
                        this.occupe = false;
                        this.pense = false;
                        if (r.pin) {
                            // Le Tchin PIN : la feuille s'ouvre (ou reste), le code est refait.
                            this.pinCarte = carte;
                            this.pin = '';
                            this.erreur = r.message || '';
                            if (r.message) { try { tg.HapticFeedback.notificationOccurred('error'); } catch (e) {} }
                            this.ouvrir('pin');
                            return;
                        }
                        if (this.feuille === 'pin') { this.fermer(); }
                        if (!r.ok) { this.ajouterNote(r.message, true); return; }
                        if (r.deconnecte) { this.compte = null; this.mode = 'public'; this.messages = []; this.ajouterNote('Votre compte est supprimé. Je reste là pour vos questions.'); return; }
                        try { tg.HapticFeedback.notificationOccurred(oui ? 'success' : 'warning'); } catch (e) {}
                        this.recevoir(r);
                    },
                    touche(t) {
                        if (t === '⌫') { this.pin = this.pin.slice(0, -1); return; }
                        if (this.pin.length >= 6) { return; }
                        this.pin += t;
                        this.erreur = '';
                        try { tg.HapticFeedback.selectionChanged(); } catch (e) {}
                        if (this.pin.length === 6) { const p = this.pin; this.confirmer(this.pinCarte, true, p); }
                    },
                    finCarte(k) {
                        return { fait: '✅ Fait', annule: 'Annulé : rien n’a été fait.', echoue: '⚠️ Pas fait.' }[k.statut] || '';
                    },

                    // ---------------------------------------------------------------- l'assistance sans compte : gardée sur ce téléphone
                    lireLocal() {
                        try { return JSON.parse(localStorage.getItem('tm-public') || '[]').slice(-40).map((m) => Object.assign(m, { cle: cle() })); } catch (e) { return []; }
                    },
                    garderLocal() {
                        if (this.mode === 'letou') { return; }
                        try { localStorage.setItem('tm-public', JSON.stringify(this.messages.filter((m) => m.role !== 'erreur').slice(-40).map((m) => ({ role: m.role, html: m.html })))); } catch (e) {}
                    },

                    // ---------------------------------------------------------------- les feuilles et le compte
                    ouvrir(f) {
                        this.feuille = f;
                        if (f !== 'pin') { this.erreur = ''; }
                        if (f === 'menu') { this.quitter = false; }
                        if (f === 'connexion') { this.codeEnvoye = false; this.code = ''; this.$nextTick(() => this.$refs.email && this.$refs.email.focus()); }
                        try { tg.BackButton.show(); } catch (e) {}
                    },
                    fermer() {
                        this.feuille = null;
                        this.pin = '';
                        this.erreur = '';
                        try { tg.BackButton.hide(); } catch (e) {}
                    },
                    identite() {
                        return { approved: 'vérifiée ✅', pending: 'en cours d’examen', rejected: 'refusée, à refaire' }[this.compte && this.compte.identite] || 'pas encore faite';
                    },
                    async nouvelle() {
                        const r = await this.appel('nouveau', {});
                        this.fermer();
                        if (!r.ok) { this.ajouterNote(r.message, true); return; }
                        try { localStorage.removeItem('tm-public'); } catch (e) {}
                        this.appliquer(r);
                        this.messages = [];
                    },
                    async deconnecter() {
                        this.occupe = true;
                        const r = await this.appel('deconnexion', {});
                        this.occupe = false;
                        this.fermer();
                        if (!r.ok) { this.ajouterNote(r.message, true); return; }
                        this.appliquer(r);
                        this.messages = [];
                        this.ajouterNote('Vous êtes déconnecté. Je reste là pour vos questions.');
                    },
                    async demanderCode() {
                        if (this.occupe) { return; }
                        this.occupe = true;
                        this.erreur = '';
                        const r = await this.appel('code', { email: this.email });
                        this.occupe = false;
                        if (!r.ok) { this.erreur = r.message; return; }
                        this.masque = r.email || this.email;
                        this.codeEnvoye = true;
                        this.$nextTick(() => this.$refs.code && this.$refs.code.focus());
                    },
                    async verifierCode() {
                        if (this.occupe) { return; }
                        this.occupe = true;
                        this.erreur = '';
                        const r = await this.appel('verifier', { code: (this.code || '').replace(/\D/g, '') });
                        this.occupe = false;
                        if (!r.ok) { this.erreur = r.message; try { tg.HapticFeedback.notificationOccurred('error'); } catch (e) {} return; }
                        try { tg.HapticFeedback.notificationOccurred('success'); } catch (e) {}
                        this.fermer();
                        try { localStorage.removeItem('tm-public'); } catch (e) {}
                        this.appliquer(r);
                        this.ajouterNote('✅ Connecté : ' + (this.compte ? (this.compte.tchin_id || this.compte.email) : '') + '.');
                    },
                };
            }
        </script>
    @endpush
</x-layouts.base>
