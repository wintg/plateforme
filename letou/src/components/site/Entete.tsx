"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import { BoutonConnexion } from "./Connexion";
import { Icone } from "./Icone";
import { type EntreeMenu, megas, RESSOURCES, SOLUTIONS, type Une } from "./menus";

type Menu = "solutions" | "ressources";

export function Logo({ sombre = false }: { sombre?: boolean }) {
  return (
    <Link href="/" className="lt-logo" aria-label="letou, accueil">
      {sombre ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src="/kit/letou_logo_sombre.svg"
          alt="letou"
          width={124}
          height={32}
        />
      ) : (
        <>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            className="lt-logo-clair"
            src="/kit/letou_logo_clair.svg"
            alt="letou"
            width={124}
            height={32}
          />
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            className="lt-logo-sombre"
            src="/kit/letou_logo_sombre.svg"
            alt=""
            width={124}
            height={32}
          />
        </>
      )}
    </Link>
  );
}

function LienMenu({ e, onClick }: { e: EntreeMenu; onClick?: () => void }) {
  const contenu = (
    <>
      <span className="lt-mega-icone">
        <Icone nom={e.icone} />
      </span>
      <span>
        <span className="lt-mega-nom">
          {e.nom}
          {e.bientot && <span className="lt-pastille">Bientôt</span>}
          {e.externe && <Icone nom="externe" className="lt-externe" />}
        </span>
        <span className="lt-mega-desc">{e.desc}</span>
      </span>
    </>
  );
  if (!e.href) {
    return (
      <span className="lt-mega-lien" aria-disabled="true">
        {contenu}
      </span>
    );
  }
  if (e.externe) {
    return (
      <a
        className="lt-mega-lien"
        href={e.href}
        target="_blank"
        rel="noopener"
        onClick={onClick}
      >
        {contenu}
      </a>
    );
  }
  return (
    <Link className="lt-mega-lien" href={e.href} onClick={onClick}>
      {contenu}
    </Link>
  );
}

/** Un lien du méga-menu : icône, nom, une ligne de description. */
function LienMega({ e, onClick }: { e: EntreeMenu; onClick: () => void }) {
  const contenu = (
    <>
      <span className="lt-mega-ic">
        <Icone nom={e.icone} />
      </span>
      <span>
        <span className="lt-mega-nom2">
          {e.nom}
          {e.bientot && <span className="lt-pastille">Bientôt</span>}
          {e.externe && <Icone nom="externe" className="lt-externe" />}
        </span>
        <span className="lt-mega-desc2">{e.desc}</span>
      </span>
    </>
  );
  if (!e.href)
    return (
      <span className="lt-mega-lien2" aria-disabled="true">
        {contenu}
      </span>
    );
  return e.externe ? (
    <a className="lt-mega-lien2" href={e.href} target="_blank" rel="noopener" onClick={onClick}>
      {contenu}
    </a>
  ) : (
    <Link className="lt-mega-lien2" href={e.href} onClick={onClick}>
      {contenu}
    </Link>
  );
}

function UneMega({ u, onClick }: { u: Une; onClick: () => void }) {
  const bouton = (
    <>
      {u.bouton}
      <Icone nom="fleche" />
    </>
  );
  return (
    <div className="lt-mega-une2">
      <p className="lt-mega-une-label">{u.label}</p>
      <p className="lt-mega-une-titre">{u.titre}</p>
      <p className="lt-mega-une-texte">{u.texte}</p>
      {u.externe ? (
        <a className="lt-mega-une-bouton" href={u.href} target="_blank" rel="noopener" onClick={onClick}>
          {bouton}
        </a>
      ) : (
        <Link className="lt-mega-une-bouton" href={u.href} onClick={onClick}>
          {bouton}
        </Link>
      )}
    </div>
  );
}

/** L'en-tête : logo, Solutions et Ressources (méga-menus), Communauté, Tarifs, Connexion / Inscription. */
export function Entete({
  connecte,
  communaute,
  sombreSur,
}: {
  connecte: boolean;
  communaute: string;
  /** Identifiant d'un bloc sombre en haut de page : tant qu'on est dessus, l'en-tête passe en sombre. */
  sombreSur?: string;
}) {
  const [menu, setMenu] = useState<Menu | null>(null);
  const [menuTel, setMenuTel] = useState(false);
  const [rubrique, setRubrique] = useState<Menu | null>(null);
  const [defile, setDefile] = useState(false);
  const [basEntete, setBasEntete] = useState<number | null>(null);
  const [nuit, setNuit] = useState(Boolean(sombreSur));
  const entete = useRef<HTMLElement>(null);
  const minuterie = useRef<ReturnType<typeof setTimeout> | null>(null);

  useEffect(() => {
    const surDefilement = () => {
      setDefile(window.scrollY > 8);
      const bloc = sombreSur ? document.getElementById(sombreSur) : null;
      setNuit(Boolean(bloc && bloc.getBoundingClientRect().bottom > (entete.current?.offsetHeight ?? 68)));
    };
    surDefilement();
    window.addEventListener("scroll", surDefilement, { passive: true });
    return () => window.removeEventListener("scroll", surDefilement);
  }, [sombreSur]);

  // Échap et clic ailleurs referment le méga-menu.
  useEffect(() => {
    if (!menu) return;
    const clavier = (e: KeyboardEvent) => e.key === "Escape" && setMenu(null);
    const clic = (e: MouseEvent) =>
      !entete.current?.contains(e.target as Node) && setMenu(null);
    window.addEventListener("keydown", clavier);
    document.addEventListener("mousedown", clic);
    return () => {
      window.removeEventListener("keydown", clavier);
      document.removeEventListener("mousedown", clic);
    };
  }, [menu]);

  useEffect(() => {
    document.body.style.overflow = menuTel ? "hidden" : "";
    return () => {
      document.body.style.overflow = "";
    };
  }, [menuTel]);

  // Au survol, un court délai évite d'ouvrir ou de fermer en passant.
  function survol(m: Menu | null) {
    if (minuterie.current) clearTimeout(minuterie.current);
    minuterie.current = setTimeout(() => setMenu(m), m ? 120 : 220);
  }

  const fermerTout = () => {
    setMenu(null);
    setMenuTel(false);
  };

  const panneaux: Record<
    Menu,
    { titre: string; entrees: EntreeMenu[]; une: React.ReactNode }
  > = {
    solutions: {
      titre: "Ce que letou crée pour toi",
      entrees: SOLUTIONS,
      une: (
        <>
          <div>
            <p className="lt-label">Nouveau</p>
            <p className="lt-titre lt-titre-3" style={{ marginTop: "0.6rem" }}>
              Ton site encaisse dès le premier jour
            </p>
            <p style={{ marginTop: "0.5rem" }}>
              letou crée tes liens de paiement Tchin et les place sur ton site.
            </p>
          </div>
          <Link
            href="/#paiements"
            className="lt-bouton lt-bouton-principal"
            onClick={fermerTout}
          >
            Voir comment
            <Icone nom="fleche" />
          </Link>
        </>
      ),
    },
    ressources: {
      titre: "Pour bien démarrer",
      entrees: RESSOURCES,
      une: (
        <>
          <div>
            <p className="lt-label">Communauté</p>
            <p className="lt-titre lt-titre-3" style={{ marginTop: "0.6rem" }}>
              Pose tes questions aux autres créateurs
            </p>
            <p style={{ marginTop: "0.5rem" }}>
              Astuces, exemples de sites et nouveautés de letou, chaque semaine.
            </p>
          </div>
          <a
            href={communaute}
            className="lt-bouton lt-bouton-principal"
            onClick={fermerTout}
          >
            Rejoindre
            <Icone nom="fleche" />
          </a>
        </>
      ),
    },
  };

  return (
    <>
      <header
        ref={entete}
        className="lt-entete"
        data-defile={defile ? "oui" : "non"}
        data-nuit={nuit && !menuTel && !menu ? "oui" : "non"}
        data-menu={menu || menuTel ? "oui" : "non"}
        onMouseLeave={() => menu && survol(null)}
      >
        <div className="lt-conteneur lt-entete-ligne">
          <Logo />

          <nav className="lt-nav" aria-label="Navigation principale">
            {(["solutions", "ressources"] as Menu[]).map((m) => (
              <button
                key={m}
                type="button"
                className="lt-nav-item"
                aria-expanded={menu === m}
                aria-controls={`mega-${m}`}
                onClick={() => setMenu(menu === m ? null : m)}
                onMouseEnter={() => survol(m)}
              >
                {m === "solutions" ? "Solutions" : "Ressources"}
                <Icone nom="chevron" />
              </button>
            ))}
            <a
              href={communaute}
              className="lt-nav-item"
              onMouseEnter={() => survol(null)}
            >
              Communauté
            </a>
            <Link
              href="/#tarifs"
              className="lt-nav-item"
              onMouseEnter={() => survol(null)}
            >
              Tarifs
            </Link>
          </nav>

          <div className="lt-entete-actions">
            {connecte ? (
              <Link
                href="/tableau-de-bord"
                className="lt-bouton lt-bouton-principal"
              >
                Mes sites
              </Link>
            ) : (
              <BoutonConnexion className="lt-bouton lt-bouton-principal">
                <span className="lt-seulement-ordi">
                  Connexion / Inscription
                </span>
                <span className="lt-seulement-tel">Connexion</span>
              </BoutonConnexion>
            )}
            <button
              type="button"
              className="lt-burger"
              aria-label={menuTel ? "Fermer le menu" : "Ouvrir le menu"}
              aria-expanded={menuTel}
              onClick={() => {
                // Le menu commence sous l'en-tête, où qu'il soit (la bannière de test le pousse vers le bas).
                setBasEntete(entete.current?.getBoundingClientRect().bottom ?? null);
                setMenuTel((o) => !o);
              }}
            >
              <Icone nom="menu" />
            </button>
          </div>
        </div>

        {/* Ordinateur : les méga-menus */}
        {(["solutions", "ressources"] as Menu[]).map((m) => (
          <div
            key={m}
            id={`mega-${m}`}
            className="lt-mega"
            data-ouvert={menu === m ? "oui" : "non"}
            onMouseEnter={() => survol(m)}
            inert={menu !== m}
          >
            <div className="lt-mega-panneau">
              {megas(communaute)[m].groupes.map((g) => (
                <div key={g.titre} className="lt-mega-groupe-bloc">
                  <p className="lt-mega-groupe">{g.titre}</p>
                  <ul>
                    {g.liens.map((e) => (
                      <li key={e.nom}>
                        <LienMega e={e} onClick={fermerTout} />
                      </li>
                    ))}
                  </ul>
                </div>
              ))}
              <UneMega u={megas(communaute)[m].une} onClick={fermerTout} />
              <div className="lt-mega-pied">
                <span>{m === "solutions" ? "letou crée aujourd'hui des sites web ; le reste arrive." : "Une question ? contact@wintg.group"}</span>
                <Link href={megas(communaute)[m].tout.href} onClick={fermerTout}>
                  {megas(communaute)[m].tout.label}
                  <Icone nom="fleche" />
                </Link>
              </div>
            </div>
          </div>
        ))}
      </header>

      {/* Téléphone : le menu, rubriques dépliables. Hors de <header> : son flou (backdrop-filter)
          ferait de lui le cadre des éléments « fixed », et le menu ne couvrirait que l'en-tête. */}
      <div
        className="lt-menu-tel"
        style={basEntete !== null ? { top: basEntete } : undefined}
        data-ouvert={menuTel ? "oui" : "non"}
        inert={!menuTel}
      >
        {(["solutions", "ressources"] as Menu[]).map((m) => (
          <div key={m} className="lt-menu-rubrique">
            <button
              type="button"
              className="lt-menu-entree"
              aria-expanded={rubrique === m}
              onClick={() => setRubrique(rubrique === m ? null : m)}
            >
              {m === "solutions" ? "Solutions" : "Ressources"}
              <Icone nom="chevron" />
            </button>
            <div
              className="lt-menu-sous"
              data-ouvert={rubrique === m ? "oui" : "non"}
            >
              <div>
                {panneaux[m].entrees.map((e) => (
                  <LienMenu key={e.nom} e={e} onClick={fermerTout} />
                ))}
              </div>
            </div>
          </div>
        ))}
        <div className="lt-menu-rubrique">
          <a href={communaute} className="lt-menu-entree" onClick={fermerTout}>
            Communauté
          </a>
        </div>
        <div className="lt-menu-rubrique">
          <Link href="/#tarifs" className="lt-menu-entree" onClick={fermerTout}>
            Tarifs
          </Link>
        </div>
        <div className="lt-menu-pied">
          {connecte ? (
            <Link
              href="/tableau-de-bord"
              className="lt-bouton lt-bouton-principal lt-bouton-grand"
              onClick={fermerTout}
            >
              Mes sites
            </Link>
          ) : (
            <span onClick={() => setMenuTel(false)}>
              <BoutonConnexion className="lt-bouton lt-bouton-principal lt-bouton-grand">
                Connexion / Inscription
              </BoutonConnexion>
            </span>
          )}
        </div>
      </div>
    </>
  );
}
