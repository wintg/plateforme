import type { Metadata } from "next";
import { Apparition } from "@/components/communaute/Apparition";
import { FormAmbassadeur } from "@/components/communaute/FormAmbassadeur";
import { Icone, IconeWhatsApp, type NomIcone } from "@/components/site/Icone";
import { LetouO } from "@/components/site/LetouO";
import { PageSimple } from "@/components/site/PageSimple";
import { SITE_EVENEMENTS } from "@/lib/communaute";
import { db } from "@/lib/db";
import { reseauxActifs } from "@/lib/reglages";

export const metadata: Metadata = {
  title: "Communauté",
  description: "Les créateurs letou d'Afrique de l'Ouest : événements, entraide en ligne et ambassadeurs dans ta ville.",
};

// Les cartes qui flottent autour du titre (pas de photos : des cartes au motif de letou).
const FLOTTANTES: { icone: NomIcone; titre: string; texte: string; place: string }[] = [
  { icone: "ecole", titre: "Ateliers", texte: "Ton site en une soirée", place: "a" },
  { icone: "eclair", titre: "Hackathons", texte: "48 h pour lancer un projet", place: "b" },
  { icone: "groupe", titre: "Entraide", texte: "Pose ta question, on répond", place: "c" },
  { icone: "globe", titre: "Lomé, Cotonou, Ouaga", texte: "Et bientôt ta ville", place: "d" },
  { icone: "coeur", titre: "Ambassadeurs", texte: "Ils font connaître letou", place: "e" },
];

const AVANTAGES: { icone: NomIcone; texte: string }[] = [
  { icone: "etincelle", texte: "Les nouveautés de letou en avant-première" },
  { icone: "groupe", texte: "Le soutien de Wintg pour organiser tes ateliers" },
  { icone: "message", texte: "Un lien direct avec l'équipe à Lomé" },
  { icone: "graphique", texte: "De la visibilité sur nos réseaux" },
];

const jour = new Intl.DateTimeFormat("fr-FR", { day: "2-digit", timeZone: "Africa/Lome" });
const mois = new Intl.DateTimeFormat("fr-FR", { month: "short", timeZone: "Africa/Lome" });
const quand = new Intl.DateTimeFormat("fr-FR", { weekday: "long", hour: "2-digit", minute: "2-digit", timeZone: "Africa/Lome" });

// Les événements à venir (depuis le début de la journée), créés dans l'admin. Une base en panne ne casse pas la page.
async function prochains() {
  const debut = new Date();
  debut.setHours(0, 0, 0, 0);
  return db.evenement.findMany({ where: { actif: true, date: { gte: debut } }, orderBy: { date: "asc" }, take: 6 }).catch(() => []);
}

/**
 * La communauté letou (21 oct. 2026), façon Lovable / Replit / Emergent mais au kit letou : un grand titre entouré de
 * cartes qui flottent, trois façons de nous rejoindre, les prochains événements (billetterie sur event.wintg.group)
 * et le formulaire pour devenir ambassadeur. Les réseaux sont ceux réglés dans l'admin (/wintg/pied).
 */
export default async function Communaute() {
  const evenements = await prochains();
  return (
    <PageSimple>
      {({ communaute, reglages }) => {
        const reseaux = reseauxActifs(reglages);
        const groupe = communaute.startsWith("http") ? communaute : null;
        return (
          <>
            {/* ---------- Le haut ---------- */}
            <section className="cm-hero">
              <div className="cm-decor" aria-hidden="true">
                <span className="cm-motif" />
                <span className="cm-lueur cm-lueur-1" />
                <span className="cm-lueur cm-lueur-2" />
              </div>
              <ul className="cm-flottantes" aria-hidden="true">
                {FLOTTANTES.map((f) => (
                  <li key={f.place} className={`cm-flotte cm-flotte-${f.place}`}>
                    <span className="cm-flotte-ic">
                      <Icone nom={f.icone} />
                    </span>
                    <b>{f.titre}</b>
                    <span>{f.texte}</span>
                  </li>
                ))}
                <li className="cm-flotte cm-flotte-o">
                  <LetouO etat="salut" taille={3.4} />
                </li>
              </ul>
              <div className="lt-conteneur cm-hero-texte">
                <p className="lt-label">Communauté</p>
                <h1 className="cm-titre">
                  Tu ne crées <span>pas seul.</span>
                </h1>
                <p className="cm-sous">
                  Étudiants, entrepreneurs, développeurs et créateurs d&apos;Afrique de l&apos;Ouest se retrouvent autour de letou. Que tu
                  débutes ou que tu lances ton projet, il y a une place pour toi.
                </p>
                <div className="cm-boutons">
                  <a className="lt-bouton lt-bouton-principal lt-bouton-grand" href={SITE_EVENEMENTS} target="_blank" rel="noopener">
                    Voir les événements <Icone nom="externe" />
                  </a>
                  <a className="lt-bouton lt-bouton-secondaire lt-bouton-grand" href="#ambassadeur">
                    Devenir ambassadeur
                  </a>
                </div>
              </div>
            </section>

            {/* ---------- Trois façons de nous rejoindre ---------- */}
            <section className="lt-section cm-section">
              <div className="lt-conteneur">
                <Apparition className="cm-entete">
                  <h2 className="cm-grand">
                    Retrouve des créateurs en ligne ou près de chez toi : pose tes questions, montre ce que tu construis,
                    <span> viens à un atelier ou organise le tien.</span>
                  </h2>
                </Apparition>
                <div className="cm-trois">
                  <Apparition className="cm-carte cm-carte-vive" ordre={0}>
                    <span className="cm-carte-ic">
                      <Icone nom="calendrier" />
                    </span>
                    <h3>En vrai</h3>
                    <p>Ateliers, hackathons et rencontres : on construit ensemble, dans la même salle.</p>
                    <a className="cm-lien" href={SITE_EVENEMENTS} target="_blank" rel="noopener">
                      Les événements <Icone nom="externe" />
                    </a>
                  </Apparition>
                  <Apparition className="cm-carte" ordre={1}>
                    <span className="cm-carte-ic">
                      <Icone nom="message" />
                    </span>
                    <h3>En ligne</h3>
                    <p>Échange avec les autres créateurs, partage ton site et suis les nouveautés de letou.</p>
                    {reseaux.length > 0 || groupe ? (
                      <ul className="cm-reseaux">
                        {groupe && (
                          <li>
                            <a href={groupe} target="_blank" rel="noopener" className="cm-reseau cm-reseau-groupe">
                              <IconeWhatsApp /> Le groupe
                            </a>
                          </li>
                        )}
                        {reseaux.map((r) => (
                          <li key={r.cle}>
                            <a href={r.url} target="_blank" rel="noopener" className="cm-reseau" aria-label={r.nom} title={r.nom}>
                              <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d={r.path} />
                              </svg>
                            </a>
                          </li>
                        ))}
                      </ul>
                    ) : (
                      <p className="cm-bientot">Nos réseaux arrivent bientôt.</p>
                    )}
                  </Apparition>
                  <Apparition className="cm-carte" ordre={2}>
                    <span className="cm-carte-ic">
                      <Icone nom="coeur" />
                    </span>
                    <h3>Ambassadeur</h3>
                    <p>Fais connaître letou dans ton école, ton quartier, ta ville, avec le soutien de Wintg.</p>
                    <a className="cm-lien" href="#ambassadeur">
                      Je candidate <Icone nom="fleche" />
                    </a>
                  </Apparition>
                </div>
              </div>
            </section>

            {/* ---------- Les prochains événements ---------- */}
            <section className="lt-section cm-section cm-section-evenements">
              <div className="lt-conteneur">
                <Apparition className="cm-entete cm-entete-ligne">
                  <div>
                    <p className="lt-label">Événements</p>
                    <h2 className="lt-titre lt-titre-2">Les prochains rendez-vous</h2>
                  </div>
                  <a className="lt-lien cm-tous" href={SITE_EVENEMENTS} target="_blank" rel="noopener">
                    Tout voir sur event.wintg.group <Icone nom="externe" />
                  </a>
                </Apparition>
                {evenements.length === 0 ? (
                  <Apparition className="cm-vide">
                    <LetouO etat="attente" taille={2.6} />
                    <div>
                      <p className="cm-vide-titre">Pas encore de rendez-vous annoncé.</p>
                      <p>Les prochains ateliers et hackathons sont publiés sur event.wintg.group.</p>
                    </div>
                    <a className="lt-bouton lt-bouton-secondaire" href={SITE_EVENEMENTS} target="_blank" rel="noopener">
                      Ouvrir <Icone nom="externe" />
                    </a>
                  </Apparition>
                ) : (
                  <ul className="cm-evenements">
                    {evenements.map((e, i) => (
                      <Apparition as="li" key={e.id} ordre={i} className="cm-evenement">
                        <span className="cm-date">
                          <b>{jour.format(e.date)}</b>
                          {mois.format(e.date).replace(".", "")}
                        </span>
                        <div className="cm-evenement-texte">
                          <h3>{e.titre}</h3>
                          <p className="cm-evenement-quand">
                            {quand.format(e.date)} · {e.enLigne ? "En ligne" : e.lieu || "Lieu bientôt annoncé"}
                          </p>
                          {e.description && <p className="cm-evenement-desc">{e.description}</p>}
                        </div>
                        <a className="lt-bouton lt-bouton-principal cm-inscrire" href={e.lien || SITE_EVENEMENTS} target="_blank" rel="noopener">
                          Je m&apos;inscris <Icone nom="externe" />
                        </a>
                      </Apparition>
                    ))}
                  </ul>
                )}
              </div>
            </section>

            {/* ---------- Devenir ambassadeur ---------- */}
            <section id="ambassadeur" className="lt-section cm-section cm-ambassadeur">
              <div className="lt-conteneur cm-amb-grille">
                <Apparition className="cm-amb-texte">
                  <p className="lt-label">Ambassadeurs letou</p>
                  <h2 className="lt-titre lt-titre-2">Porte letou dans ta ville.</h2>
                  <p className="lt-texte">
                    Tu aimes aider les autres à se lancer ? Organise des ateliers, montre letou dans ton école ou ton quartier, et
                    construis la communauté avec nous.
                  </p>
                  <ul className="cm-avantages">
                    {AVANTAGES.map((a, i) => (
                      <Apparition as="li" key={a.texte} ordre={i}>
                        <span>
                          <Icone nom={a.icone} />
                        </span>
                        {a.texte}
                      </Apparition>
                    ))}
                  </ul>
                </Apparition>
                <Apparition className="cm-amb-carte" ordre={1}>
                  <p className="cm-amb-titre">Ta candidature</p>
                  <FormAmbassadeur />
                </Apparition>
              </div>
            </section>
          </>
        );
      }}
    </PageSimple>
  );
}
