import Link from "next/link";
import { RoundFlag } from "@/components/Flag";
import { BoutonConnexion, Connexion } from "@/components/site/Connexion";
import { Entete } from "@/components/site/Entete";
import { Icone, IconeWhatsApp, type NomIcone } from "@/components/site/Icone";
import { LetouO } from "@/components/site/LetouO";
import { PiedDePage } from "@/components/site/PiedDePage";
import { Toasts } from "@/components/site/Toasts";
import { getCurrentUser } from "@/lib/auth";
import { COUNTRIES, COUNTRY_CODES } from "@/lib/countries";
import { CREDIT_PACKS } from "@/lib/credits";
import { env } from "@/lib/env";
import { formatCredits } from "@/lib/format";

const METIERS = [
  "Restaurants", "Boutiques", "Salons de coiffure", "Écoles", "Églises", "Hôtels",
  "Cliniques", "Couturiers", "Photographes", "Associations", "Freelances", "Maquis",
];

const ETAPES = [
  { titre: "Décris ton activité", texte: "Avec tes mots, en français : ton métier, ta ville, tes prix, ton numéro WhatsApp." },
  { titre: "letou construit ton site", texte: "Tu le vois s'écrire en direct. En quelques minutes, il est prêt et adapté au téléphone." },
  { titre: "Ajuste, puis publie", texte: "« Mets du vert », « ajoute mes horaires » : le site suit. Un clic, et il est en ligne." },
];

const EXEMPLES: { titre: string; texte: string; icone: NomIcone }[] = [
  { titre: "Restaurant et maquis", texte: "Menu en F CFA, horaires, livraison et commande payée en Mobile Money.", icone: "restaurant" },
  { titre: "Boutique de mode", texte: "Galerie de pagnes et de tenues, prix, paiement en un clic.", icone: "boutique" },
  { titre: "Salon de coiffure", texte: "Prestations, tarifs, photos et prise de rendez-vous avec acompte.", icone: "ciseaux" },
  { titre: "École et formation", texte: "Programmes, inscriptions en ligne et frais payés par formulaire.", icone: "ecole" },
  { titre: "Église et association", texte: "Horaires, événements, dons et cotisations par Mobile Money.", icone: "coeur" },
  { titre: "Portfolio et CV", texte: "Tes réalisations, ton parcours, un moyen simple de te joindre.", icone: "mallette" },
];

const PAIEMENTS = [
  "Mobile Money au Togo, au Bénin et au Burkina Faso, et la crypto.",
  "letou crée tes liens de paiement et tes formulaires sur ton compte Tchin, et les place sur ton site.",
  "Tes ventes et ton rapport du mois, sans quitter letou.",
  "L'argent arrive sur ton solde Tchin. letou ne peut jamais retirer ni envoyer d'argent.",
];

function questions() {
  return [
    { q: "Faut-il savoir coder ?", r: "Non. Tu décris ce que tu veux, comme à un graphiste. letou s'occupe du reste." },
    {
      q: "Combien coûte un site ?",
      r: `Tu paies en crédits, seulement ce que tu utilises (1 crédit = 1 F CFA). Une création coûte de quelques dizaines à quelques centaines de crédits selon le modèle choisi. ${formatCredits(env.signupBonusCredits)} crédits sont offerts à l'inscription.`,
    },
    { q: "Comment je paie ?", r: "Tu recharges tes crédits quand tu veux, par Mobile Money ou carte bancaire, en F CFA. Aucun abonnement." },
    {
      q: "Mes clients peuvent payer sur mon site ?",
      r: "Oui. Ton compte letou est ton compte Tchin : letou crée tes liens de paiement et les place sur ton site. Pour encaisser de vrais paiements, ton identité doit être vérifiée sur Tchin.",
    },
    { q: "Le site m'appartient ?", r: "Oui. Tu télécharges son code quand tu veux et tu l'héberges où tu veux." },
    {
      q: "Dans quels pays ?",
      r: `${Object.values(COUNTRIES)
        .map((c) => c.name)
        .join(", ")}. D'autres pays suivront.`,
    },
    { q: "Et si le résultat ne me plaît pas ?", r: "Demande une modification dans la discussion, ou reviens à une version précédente en un clic." },
  ];
}

/** « Créer mon site » : la conversation de connexion, ou le tableau de bord si on est déjà connecté. */
function Commencer({ connecte, className, children }: { connecte: boolean; className: string; children: React.ReactNode }) {
  return connecte ? (
    <Link href="/tableau-de-bord" className={className}>
      {children}
    </Link>
  ) : (
    <BoutonConnexion className={className}>{children}</BoutonConnexion>
  );
}

export default async function Accueil({ searchParams }: PageProps<"/">) {
  const [user, params] = await Promise.all([getCurrentUser(), searchParams]);
  const connecte = Boolean(user);
  const communaute = env.whatsappUrl ?? "/#communaute";

  return (
    <div className="lt">
      <Toasts />
      <Entete connecte={connecte} communaute={communaute} />
      {!connecte && (
        <Connexion
          depart={params.connexion === "email" ? "email" : null}
          erreur={params.erreur === "compte" ? "Cette adresse est déjà reliée à un autre compte Tchin." : null}
        />
      )}

      <main>
        {/* ---------- Le début ---------- */}
        <section className="lt-hero">
          <div className="lt-conteneur lt-hero-grille">
            <div>
              <p className="lt-label">letou, une solution Wintg</p>
              <h1 className="lt-titre lt-titre-1">
                Décris ton activité. letou crée ton site
                <span className="lt-curseur" aria-hidden="true" />
              </h1>
              <p className="lt-chapo">
                Un site professionnel en moins d&apos;une heure, avec les paiements Mobile Money déjà branchés grâce à
                Tchin.
              </p>
              <div className="lt-hero-actions">
                <Commencer connecte={connecte} className="lt-bouton lt-bouton-principal lt-bouton-grand">
                  Créer mon site
                  <Icone nom="fleche" />
                </Commencer>
                <Link href="/#comment" className="lt-bouton lt-bouton-secondaire lt-bouton-grand">
                  Comment ça marche
                </Link>
              </div>
              <div className="lt-pays">
                <span className="lt-pays-drapeaux">
                  {COUNTRY_CODES.map((c) => (
                    <RoundFlag key={c} country={c} />
                  ))}
                </span>
                {COUNTRY_CODES.length} pays · {formatCredits(env.signupBonusCredits)} crédits offerts
              </div>
            </div>

            <div className="lt-demo" aria-label="Exemple de conversation avec letou">
              <div className="lt-demo-barre">
                <LetouO etat="ecrit" taille={1.9} />
                <strong>letou</strong>
                <span className="cv-statut" style={{ marginLeft: "auto" }}>
                  <i aria-hidden="true" />
                  en ligne
                </span>
              </div>
              <div className="lt-demo-corps">
                <p className="cv-moi">Un site pour mon salon de coiffure à Lomé, avec mes prix et la réservation.</p>
                <div className="cv-letou">
                  <span className="cv-avatar" aria-hidden="true">
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img src="/kit/letou_symbole.svg" alt="" width={22} height={22} style={{ width: "1.35rem", height: "auto" }} />
                  </span>
                  <p>Je crée ta page d&apos;accueil, tes prestations en F CFA et la réservation avec acompte par Tchin.</p>
                </div>
                <div className="lt-apercu" aria-hidden="true">
                  <div className="lt-apercu-nav">
                    <b>Salon Afi</b>
                    <span>
                      <i />
                      <i />
                      <i />
                    </span>
                  </div>
                  <div className="lt-apercu-heros">
                    <b>Tresses, tissages et soins</b>
                    <span>Bè Kpota, Lomé · ouvert du mardi au samedi</span>
                  </div>
                  <div className="lt-apercu-prix">
                    <div>
                      <b>3 500 F</b>Tresses
                    </div>
                    <div>
                      <b>8 000 F</b>Tissage
                    </div>
                    <div>
                      <b>2 000 F</b>Soin
                    </div>
                  </div>
                  <div className="lt-apercu-payer">
                    Réserver, acompte 1 000 F
                    <span>
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img src="/kit/tchin_symbole_orange.svg" alt="" />
                      Tchin
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        {/* ---------- Les métiers ---------- */}
        <div className="lt-metiers" aria-label="Pour tous les métiers">
          <ul>
            {[...METIERS, ...METIERS].map((m, i) => (
              <li key={i} aria-hidden={i >= METIERS.length}>
                {m}
              </li>
            ))}
          </ul>
        </div>

        {/* ---------- Comment ça marche ---------- */}
        <section id="comment" className="lt-section" style={{ scrollMarginTop: "var(--entete)" }}>
          <div className="lt-conteneur">
            <div className="lt-entete-section">
              <p className="lt-label">Comment ça marche</p>
              <h2 className="lt-titre lt-titre-2">Pas besoin de savoir coder. Il suffit de savoir ce que tu vends.</h2>
            </div>
            <div className="lt-etapes">
              {ETAPES.map((e, i) => (
                <div key={e.titre} className="lt-carte">
                  <p className="lt-carte-num">{String(i + 1).padStart(2, "0")}</p>
                  <h3 className="lt-titre lt-titre-3">{e.titre}</h3>
                  <p>{e.texte}</p>
                </div>
              ))}
            </div>
          </div>
        </section>

        {/* ---------- Les paiements Tchin ---------- */}
        <section id="paiements" style={{ scrollMarginTop: "var(--entete)" }}>
          <div className="lt-conteneur">
            <div className="lt-nuit lt-bloc-nuit">
              <span className="lt-bille-geante" aria-hidden="true" />
              <div className="lt-tchin-grille">
                <div>
                  <p className="lt-label">Paiements Tchin</p>
                  <h2 className="lt-titre lt-titre-2" style={{ marginTop: "0.9rem" }}>
                    Ton site encaisse dès le premier jour.
                  </h2>
                  <ul className="lt-liste">
                    {PAIEMENTS.map((p) => (
                      <li key={p}>
                        <Icone nom="coche" />
                        <span className="lt-texte">{p}</span>
                      </li>
                    ))}
                  </ul>
                </div>
                <div className="lt-tchin-carte" aria-hidden="true">
                  <div className="lt-tchin-ligne">
                    <span>
                      <b>Acompte tresses</b>
                      <br />
                      <small>tchin.tech/pay/k3x9…</small>
                    </span>
                    <span className="lt-statut-ok">Payé</span>
                  </div>
                  <div className="lt-tchin-ligne">
                    <span>
                      <b>Commande robe wax</b>
                      <br />
                      <small>Mobile Money · Lomé</small>
                    </span>
                    <b>15 000 F</b>
                  </div>
                  <div className="lt-tchin-ligne">
                    <span>
                      <b>Ventes de la semaine</b>
                      <br />
                      <small>12 paiements réussis</small>
                    </span>
                    <b>84 500 F</b>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        {/* ---------- Exemples ---------- */}
        <section id="exemples" className="lt-section" style={{ scrollMarginTop: "var(--entete)" }}>
          <div className="lt-conteneur">
            <div className="lt-entete-section">
              <p className="lt-label">Solutions</p>
              <h2 className="lt-titre lt-titre-2">Un site pour chaque métier.</h2>
              <p className="lt-chapo">Commerçants, artisans, écoles, églises, indépendants : letou s&apos;adapte à ton activité.</p>
            </div>
            <div className="lt-grille-3">
              {EXEMPLES.map((e) => (
                <Commencer key={e.titre} connecte={connecte} className="lt-exemple">
                  <span className="lt-mega-icone">
                    <Icone nom={e.icone} />
                  </span>
                  <span className="lt-titre lt-titre-3">{e.titre}</span>
                  <p>{e.texte}</p>
                  <span className="lt-lien">
                    Créer ce site
                    <Icone nom="fleche" />
                  </span>
                </Commencer>
              ))}
            </div>
          </div>
        </section>

        {/* ---------- Tarifs ---------- */}
        <section id="tarifs" className="lt-section" style={{ paddingTop: 0, scrollMarginTop: "var(--entete)" }}>
          <div className="lt-conteneur">
            <div className="lt-entete-section">
              <p className="lt-label">Tarifs</p>
              <h2 className="lt-titre lt-titre-2">Des prix en F CFA, sans abonnement.</h2>
              <p className="lt-chapo">
                Recharge tes crédits quand tu veux, comme ton téléphone. 1 crédit = 1 F CFA, et{" "}
                {formatCredits(env.signupBonusCredits)} crédits offerts pour commencer.
              </p>
            </div>
            <div className="lt-tarifs">
              {CREDIT_PACKS.map((pack) => (
                <div key={pack.id} className={`lt-tarif${pack.highlight ? " lt-tarif-une" : ""}`}>
                  <div className="lt-tarif-tete">
                    <h3 className="lt-titre lt-titre-3">{pack.name}</h3>
                    {pack.highlight && <span className="lt-pastille">Le plus choisi</span>}
                  </div>
                  <p className="lt-tarif-prix">
                    {new Intl.NumberFormat("fr-FR").format(pack.priceXof)}
                    <small>F CFA</small>
                  </p>
                  <p className="lt-tarif-note">
                    {formatCredits(pack.credits)} crédits
                    {pack.credits > pack.priceXof && (
                      <span className="lt-tarif-plus">
                        {" "}
                        · +{Math.round(((pack.credits - pack.priceXof) / pack.priceXof) * 100)} % offerts
                      </span>
                    )}
                  </p>
                  {connecte ? (
                    <Link href="/credits" className="lt-bouton lt-bouton-principal">
                      Choisir
                    </Link>
                  ) : (
                    <BoutonConnexion className="lt-bouton lt-bouton-principal">Choisir</BoutonConnexion>
                  )}
                </div>
              ))}
            </div>
            <p className="lt-moyens">
              Paiement par Yas, Moov Money, MTN MoMo, Celtiis, Orange Money, Wave, Free Money, Visa et Mastercard.
            </p>
          </div>
        </section>

        {/* ---------- Communauté ---------- */}
        <section id="communaute" style={{ scrollMarginTop: "var(--entete)" }}>
          <div className="lt-conteneur">
            <div className="lt-communaute">
              <div>
                <p className="lt-label">Communauté</p>
                <h2 className="lt-titre lt-titre-2" style={{ marginTop: "0.9rem" }}>
                  Tu n&apos;es pas seul à lancer ton site.
                </h2>
                <p className="lt-chapo" style={{ marginTop: "0.75rem" }}>
                  Astuces, exemples de sites et nouveautés de letou, avec les autres créateurs.
                </p>
              </div>
              <div className="lt-communaute-actions">
                {env.whatsappUrl ? (
                  <a href={env.whatsappUrl} target="_blank" rel="noopener" className="lt-bouton lt-whatsapp lt-bouton-grand">
                    <IconeWhatsApp />
                    Rejoindre sur WhatsApp
                  </a>
                ) : (
                  <a href="mailto:contact@wintg.group" className="lt-bouton lt-bouton-secondaire lt-bouton-grand">
                    <Icone nom="message" />
                    Nous écrire
                  </a>
                )}
              </div>
            </div>
          </div>
        </section>

        {/* ---------- Questions ---------- */}
        <section id="questions" className="lt-section" style={{ scrollMarginTop: "var(--entete)" }}>
          <div className="lt-conteneur lt-faq-grille">
            <div className="lt-entete-section" style={{ alignContent: "start" }}>
              <p className="lt-label">Questions</p>
              <h2 className="lt-titre lt-titre-2">Ce qu&apos;on nous demande le plus.</h2>
            </div>
            <div className="lt-faq">
              {questions().map((x) => (
                <details key={x.q}>
                  <summary>
                    {x.q}
                    <Icone nom="chevron" />
                  </summary>
                  <p>{x.r}</p>
                </details>
              ))}
            </div>
          </div>
        </section>

        {/* ---------- Pour finir ---------- */}
        <section className="lt-final">
          <div className="lt-conteneur">
            <div className="lt-nuit lt-bloc-nuit">
              <span className="lt-bille-geante" aria-hidden="true" />
              <LetouO etat="salut" taille={4} />
              <h2 className="lt-titre lt-titre-2">Ton activité mérite d&apos;être vue.</h2>
              <p className="lt-chapo">
                Essaie gratuitement : {formatCredits(env.signupBonusCredits)} crédits offerts, sans carte bancaire.
              </p>
              <div className="lt-final-actions">
                <Commencer connecte={connecte} className="lt-bouton lt-bouton-principal lt-bouton-grand">
                  Créer mon site
                  <Icone nom="fleche" />
                </Commencer>
              </div>
            </div>
          </div>
        </section>
      </main>

      <PiedDePage connecte={connecte} whatsappUrl={env.whatsappUrl} />
    </div>
  );
}
