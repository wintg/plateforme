import { Icone, type NomIcone } from "@/components/site/Icone";

/**
 * Le décor du haut de la page Communauté, comme GitHub Discussions : des cercles autour du texte (un seul complet, les
 * autres coupés par le cadre). Les bulles sont posées SUR un cercle, et le fil qui les relie suit ce cercle (un arc) ;
 * de petites branches s'en détachent à angle droit arrondi, comme un historique git, puis y reviennent. De petits
 * compteurs sont posés sur les cercles clairs. Deux scènes : ordinateur (large) et téléphone (en hauteur, les arcs
 * au-dessus et au-dessous du texte). Tout est en coordonnées du viewBox, les angles en degrés (0 = à droite, 90 = en bas).
 */

type P = [number, number];
type Genre = "initiales" | "icone" | "vif" | "o" | "etincelle";
type Compte = { icone: NomIcone; n: number; dx: number; dy: number };
type Noeud = { x: number; y: number; r: number; genre: Genre; texte?: string; icone?: NomIcone; compte?: Compte };
/** Une bulle posée sur un cercle : angle sur le cercle de rayon R. */
type Pose = { a: number; R: number; r: number; genre: Genre; texte?: string; icone?: NomIcone; compte?: Compte };
/** Un compteur seul, posé sur un cercle clair. */
type Marque = { a: number; R: number; icone: NomIcone; n: number };
type Scene = {
  l: number;
  h: number;
  c: P;
  cercles: number[];
  complet?: number;
  arcs: { R: number; de: number; a: number }[];
  branches: P[][];
  poses: Pose[];
  libres: Noeud[];
  marques: Marque[];
  etiquette?: P;
};

const rad = (d: number) => (d * Math.PI) / 180;
const f = (n: number) => Math.round(n * 10) / 10;
const sur = (c: P, R: number, a: number): P => [c[0] + R * Math.cos(rad(a)), c[1] + R * Math.sin(rad(a))];

/** Un arc du cercle de rayon R, de l'angle « de » à l'angle « a » (sens des aiguilles d'une montre si a > de). */
function arc(c: P, R: number, de: number, a: number) {
  const [x1, y1] = sur(c, R, de);
  const [x2, y2] = sur(c, R, a);
  const grand = Math.abs(a - de) > 180 ? 1 : 0;
  const sens = a > de ? 1 : 0;
  return `M${f(x1)},${f(y1)} A${R},${R} 0 ${grand} ${sens} ${f(x2)},${f(y2)}`;
}

/** Une branche faite de segments droits (horizontaux ou verticaux) dont les coins sont arrondis. */
function branche(p: P[], rayon = 22) {
  let d = `M${f(p[0][0])},${f(p[0][1])}`;
  for (let i = 1; i < p.length - 1; i++) {
    const [a, b, c] = [p[i - 1], p[i], p[i + 1]];
    const l1 = Math.hypot(b[0] - a[0], b[1] - a[1]);
    const l2 = Math.hypot(c[0] - b[0], c[1] - b[1]);
    const r = Math.min(rayon, l1 / 2, l2 / 2);
    const avant: P = [b[0] + ((a[0] - b[0]) / l1) * r, b[1] + ((a[1] - b[1]) / l1) * r];
    const apres: P = [b[0] + ((c[0] - b[0]) / l2) * r, b[1] + ((c[1] - b[1]) / l2) * r];
    d += ` L${f(avant[0])},${f(avant[1])} Q${f(b[0])},${f(b[1])} ${f(apres[0])},${f(apres[1])}`;
  }
  const z = p[p.length - 1];
  return `${d} L${f(z[0])},${f(z[1])}`;
}

// Ordinateur : centre du texte au milieu ; le fil de gauche et celui de droite suivent le 2e cercle (R = 560).
const CO: P = [800, 470];
const R2 = 560;
const ORDI: Scene = {
  l: 1600,
  h: 940,
  c: CO,
  cercles: [345, R2, 800],
  complet: 345,
  arcs: [
    { R: R2, de: 236, a: 124 },
    { R: R2, de: -64, a: 58 },
  ],
  branches: [
    // à gauche : une branche sort du fil vers « Réponse trouvée »
    [sur(CO, R2, 190), [300, sur(CO, R2, 190)[1]], [300, 423]],
    // à droite : de l'ampoule, une branche descend par EF et AD puis revient sur le fil
    [sur(CO, R2, -12), [1445, sur(CO, R2, -12)[1]], [1445, sur(CO, R2, 24)[1]], sur(CO, R2, 24)],
  ],
  poses: [
    { a: 230, R: R2, r: 25, genre: "initiales", texte: "AK" },
    { a: 212, R: R2, r: 31, genre: "icone", icone: "ecole", compte: { icone: "envoyer", n: 4, dx: -78, dy: 4 } },
    { a: 199, R: R2, r: 23, genre: "initiales", texte: "SA" },
    { a: 163, R: R2, r: 50, genre: "o" },
    { a: 146, R: R2, r: 29, genre: "icone", icone: "message", compte: { icone: "message", n: 12, dx: -82, dy: 4 } },
    { a: 132, R: R2, r: 22, genre: "initiales", texte: "KM" },
    { a: -50, R: R2, r: 25, genre: "initiales", texte: "YD" },
    { a: -30, R: R2, r: 29, genre: "icone", icone: "message", compte: { icone: "coeur", n: 10, dx: 40, dy: 4 } },
    { a: -12, R: R2, r: 31, genre: "icone", icone: "ampoule" },
    { a: 24, R: R2, r: 28, genre: "vif", icone: "coche", compte: { icone: "groupe", n: 17, dx: -86, dy: 4 } },
    { a: 40, R: R2, r: 22, genre: "initiales", texte: "OB" },
  ],
  libres: [
    { x: 1445, y: 440, r: 23, genre: "initiales", texte: "EF" },
    { x: 1445, y: 560, r: 25, genre: "initiales", texte: "AD" },
    { x: 1500, y: 800, r: 22, genre: "etincelle", icone: "etincelle" },
  ],
  marques: [
    { a: -62, R: 345, icone: "message", n: 32 },
    { a: 118, R: 345, icone: "main", n: 35 },
    { a: 205, R: 800, icone: "envoyer", n: 68 },
    { a: 56, R: 345, icone: "envoyer", n: 17 },
  ],
  etiquette: [292, 440],
};

// Téléphone : le texte occupe le milieu ; un arc du cercle R = 340 au-dessus et un au-dessous.
const CT: P = [200, 430];
const RT = 340;
const TEL: Scene = {
  l: 400,
  h: 840,
  c: CT,
  cercles: [RT, 480, 640],
  arcs: [
    { R: RT, de: -146, a: -34 },
    { R: RT, de: 146, a: 34 },
  ],
  branches: [
    // en haut : une petite branche part du « o » et rejoint SA
    [sur(CT, RT, -80), [sur(CT, RT, -80)[0], 40], [352, 40], [352, sur(CT, RT, -62)[1]]],
  ],
  poses: [
    { a: -120, R: RT, r: 19, genre: "initiales", texte: "AK" },
    { a: -100, R: RT, r: 22, genre: "icone", icone: "message", compte: { icone: "message", n: 12, dx: -20, dy: 40 } },
    { a: -80, R: RT, r: 29, genre: "o" },
    { a: -62, R: RT, r: 18, genre: "initiales", texte: "SA" },
    { a: 120, R: RT, r: 21, genre: "icone", icone: "ampoule" },
    { a: 101, R: RT, r: 18, genre: "initiales", texte: "KM" },
    { a: 80, R: RT, r: 21, genre: "vif", icone: "coche" },
    { a: 62, R: RT, r: 18, genre: "initiales", texte: "AD" },
  ],
  libres: [{ x: 352, y: 40, r: 15, genre: "etincelle", icone: "etincelle" }],
  marques: [],
};

function Bulle({ n, i, ombre }: { n: Noeud; i: number; ombre: string }) {
  const style = { animationDelay: `${(i % 5) * -1.2}s` } as React.CSSProperties;
  if (n.genre === "etincelle") {
    return (
      <g className="cm-n-flotte" style={style}>
        <svg x={n.x - n.r} y={n.y - n.r} width={n.r * 2} height={n.r * 2} viewBox="0 0 24 24" className="cm-n-etincelle">
          <path d="M12 3l1.9 5.8L20 10l-6.1 1.2L12 17l-1.9-5.8L4 10l6.1-1.2z" />
        </svg>
      </g>
    );
  }
  if (n.genre === "o") {
    return (
      <g className="cm-n-flotte" style={style}>
        <circle cx={n.x} cy={n.y} r={n.r} className="cm-n-fond" filter={`url(#${ombre})`} />
        <image href="/kit/letou_symbole.svg" x={n.x - n.r * 0.78} y={n.y - n.r * 0.86} width={n.r * 1.56} height={n.r * 1.68} />
      </g>
    );
  }
  const t = n.r * 0.95;
  return (
    <g className="cm-n-flotte" style={style}>
      <circle cx={n.x} cy={n.y} r={n.r} className={n.genre === "vif" ? "cm-n-vif" : "cm-n-fond"} filter={`url(#${ombre})`} />
      {n.genre === "initiales" ? (
        <text x={n.x} y={n.y} className="cm-n-texte" style={{ fontSize: n.r * 0.62 }}>
          {n.texte}
        </text>
      ) : (
        <svg x={n.x - t / 2} y={n.y - t / 2} width={t} height={t} viewBox="0 0 24 24" className={n.genre === "vif" ? "cm-n-icone-vif" : "cm-n-icone"}>
          <Icone nom={n.icone!} />
        </svg>
      )}
      {n.compte && (
        <g className="cm-n-compte">
          <svg x={n.x + n.compte.dx} y={n.y + n.compte.dy - 7} width={14} height={14} viewBox="0 0 24 24">
            <Icone nom={n.compte.icone} />
          </svg>
          <text x={n.x + n.compte.dx + 18} y={n.y + n.compte.dy}>
            {n.compte.n}
          </text>
        </g>
      )}
    </g>
  );
}

function Dessin({ s, className, id }: { s: Scene; className: string; id: string }) {
  const ombre = `cm-ombre-${id}`;
  const noeuds: Noeud[] = [
    ...s.poses.map(({ a, R, ...n }) => {
      const [x, y] = sur(s.c, R, a);
      return { ...n, x, y };
    }),
    ...s.libres,
  ];
  return (
    <svg className={className} viewBox={`0 0 ${s.l} ${s.h}`} preserveAspectRatio="xMidYMid meet" aria-hidden="true">
      <defs>
        <filter id={ombre} x="-50%" y="-50%" width="200%" height="200%">
          <feDropShadow dx="0" dy="6" stdDeviation="7" floodColor="#000" floodOpacity="0.22" />
        </filter>
      </defs>
      {s.cercles.map((r) => (
        <circle key={r} cx={s.c[0]} cy={s.c[1]} r={r} className={r === s.complet ? "cm-cercle cm-cercle-plein" : "cm-cercle"} />
      ))}
      {s.arcs.map((a, i) => (
        <path key={`a${i}`} d={arc(s.c, a.R, a.de, a.a)} className="cm-fil" />
      ))}
      {s.branches.map((b, i) => (
        <path key={`b${i}`} d={branche(b)} className="cm-fil" />
      ))}
      {s.marques.map((m, i) => {
        const [x, y] = sur(s.c, m.R, m.a);
        return (
          <g key={`m${i}`} className="cm-n-compte">
            <svg x={x - 7} y={y - 7} width={14} height={14} viewBox="0 0 24 24">
              <Icone nom={m.icone} />
            </svg>
            <text x={x + 12} y={y}>
              {m.n}
            </text>
          </g>
        );
      })}
      {noeuds.map((n, i) => (
        <Bulle key={i} n={n} i={i} ombre={ombre} />
      ))}
      {s.etiquette && (
        <g className="cm-n-flotte">
          <rect x={s.etiquette[0]} y={s.etiquette[1] - 17} width={168} height={34} rx={17} className="cm-n-fond" />
          <svg x={s.etiquette[0] + 12} y={s.etiquette[1] - 8} width={16} height={16} viewBox="0 0 24 24" className="cm-n-ok">
            <Icone nom="coche" />
          </svg>
          <text x={s.etiquette[0] + 34} y={s.etiquette[1]} className="cm-n-etiquette">
            Réponse trouvée
          </text>
        </g>
      )}
    </svg>
  );
}

export function Orbites() {
  return (
    <>
      <Dessin s={ORDI} id="ordi" className="cm-scene cm-scene-ordi" />
      <Dessin s={TEL} id="tel" className="cm-scene cm-scene-tel" />
    </>
  );
}
