import { Icone, type NomIcone } from "@/components/site/Icone";

/**
 * Le décor du haut de la page Communauté (21 oct. 2026), façon GitHub Discussions : un seul cercle complet autour du
 * texte, les autres plus grands et coupés par le cadre, et de chaque côté un fil courbe qui relie des bulles
 * (initiales, icônes, le « o » de letou), avec de petits compteurs. Deux scènes : ordinateur (large) et téléphone
 * (en hauteur, les bulles au-dessus et au-dessous du texte). Les coordonnées sont celles du viewBox.
 */

type P = [number, number];
type Noeud = {
  x: number;
  y: number;
  r: number;
  genre: "initiales" | "icone" | "vif" | "o" | "etincelle";
  texte?: string;
  icone?: NomIcone;
  /** Petit compteur à côté de la bulle : icône, nombre, décalage. */
  compte?: { icone: NomIcone; n: number; dx: number; dy: number };
};
type Scene = { l: number; h: number; cercles: number[]; complet: number; fils: P[][]; noeuds: Noeud[]; etiquette?: { x: number; y: number; fil: P[] } };

/** Une courbe douce qui passe par tous les points (Catmull-Rom vers Bézier). */
function courbe(p: P[]) {
  const f = (n: number) => Math.round(n * 10) / 10;
  let d = `M${f(p[0][0])},${f(p[0][1])}`;
  for (let i = 0; i < p.length - 1; i++) {
    const p0 = p[i - 1] ?? p[i];
    const [p1, p2] = [p[i], p[i + 1]];
    const p3 = p[i + 2] ?? p2;
    const c1: P = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
    const c2: P = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
    d += ` C${f(c1[0])},${f(c1[1])} ${f(c2[0])},${f(c2[1])} ${f(p2[0])},${f(p2[1])}`;
  }
  return d;
}

const ORDI: Scene = {
  l: 1600,
  h: 900,
  cercles: [345, 590, 860],
  complet: 345,
  fils: [
    // à gauche : un fil qui descend de bulle en bulle, et ses deux branches
    [[390, -30], [370, 105], [235, 235], [140, 395], [235, 575], [150, 735], [215, 930]],
    [[235, 235], [300, 320], [292, 412]],
    [[235, 575], [350, 650], [372, 812]],
    // à droite
    [[1235, -30], [1250, 110], [1340, 315], [1385, 555], [1300, 710], [1265, 930]],
    [[1250, 110], [1365, 150], [1430, 205]],
    [[1340, 315], [1440, 360], [1480, 430]],
    [[1300, 710], [1395, 760], [1455, 790]],
  ],
  noeuds: [
    { x: 370, y: 105, r: 25, genre: "initiales", texte: "AK" },
    { x: 235, y: 235, r: 31, genre: "icone", icone: "ecole", compte: { icone: "fleche", n: 4, dx: -58, dy: 18 } },
    { x: 140, y: 395, r: 23, genre: "initiales", texte: "SA" },
    { x: 235, y: 575, r: 52, genre: "o" },
    { x: 150, y: 735, r: 30, genre: "icone", icone: "message", compte: { icone: "message", n: 12, dx: 40, dy: 8 } },
    { x: 372, y: 812, r: 22, genre: "initiales", texte: "KM" },
    { x: 1250, y: 110, r: 25, genre: "initiales", texte: "YD" },
    { x: 1430, y: 205, r: 30, genre: "icone", icone: "message", compte: { icone: "coeur", n: 10, dx: -10, dy: 52 } },
    { x: 1340, y: 315, r: 31, genre: "icone", icone: "ampoule", compte: { icone: "fleche", n: 8, dx: -74, dy: 6 } },
    { x: 1480, y: 430, r: 23, genre: "initiales", texte: "EF" },
    { x: 1385, y: 555, r: 25, genre: "initiales", texte: "AD" },
    { x: 1300, y: 710, r: 29, genre: "vif", icone: "coche", compte: { icone: "groupe", n: 17, dx: -78, dy: 4 } },
    { x: 1455, y: 790, r: 22, genre: "etincelle", icone: "etincelle" },
  ],
  etiquette: { x: 300, y: 430, fil: [] },
};

const TEL: Scene = {
  l: 400,
  h: 760,
  cercles: [205, 330, 470],
  complet: 0,
  fils: [
    // en haut, un fil de gauche à droite au-dessus du texte
    [[-30, 70], [62, 58], [150, 104], [255, 62], [340, 96], [430, 70]],
    // en bas, un fil au-dessous des boutons
    [[-30, 690], [70, 668], [160, 712], [262, 676], [345, 716], [430, 690]],
  ],
  noeuds: [
    { x: 62, y: 58, r: 19, genre: "initiales", texte: "AK" },
    { x: 150, y: 104, r: 22, genre: "icone", icone: "message", compte: { icone: "message", n: 12, dx: 30, dy: 6 } },
    { x: 255, y: 62, r: 30, genre: "o" },
    { x: 340, y: 96, r: 18, genre: "initiales", texte: "SA" },
    { x: 70, y: 668, r: 21, genre: "icone", icone: "ampoule" },
    { x: 160, y: 712, r: 18, genre: "initiales", texte: "KM" },
    { x: 262, y: 676, r: 21, genre: "vif", icone: "coche" },
    { x: 345, y: 716, r: 16, genre: "etincelle", icone: "etincelle" },
  ],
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
  const [cx, cy] = [s.l / 2, s.h / 2];
  const ombre = `cm-ombre-${id}`;
  return (
    <svg className={className} viewBox={`0 0 ${s.l} ${s.h}`} preserveAspectRatio="xMidYMid meet" aria-hidden="true">
      <defs>
        <filter id={ombre} x="-50%" y="-50%" width="200%" height="200%">
          <feDropShadow dx="0" dy="6" stdDeviation="7" floodColor="#000" floodOpacity="0.22" />
        </filter>
      </defs>
      {s.cercles.map((r) => (
        <circle key={r} cx={cx} cy={cy} r={r} className={r === s.complet ? "cm-cercle cm-cercle-plein" : "cm-cercle"} />
      ))}
      {s.fils.map((f, i) => (
        <path key={i} d={courbe(f)} className="cm-fil" />
      ))}
      {s.noeuds.map((n, i) => (
        <Bulle key={i} n={n} i={i} ombre={ombre} />
      ))}
      {s.etiquette && (
        <g className="cm-n-flotte">
          <rect x={s.etiquette.x - 10} y={s.etiquette.y - 17} width={168} height={34} rx={17} className="cm-n-fond" />
          <svg x={s.etiquette.x + 2} y={s.etiquette.y - 8} width={16} height={16} viewBox="0 0 24 24" className="cm-n-ok">
            <Icone nom="coche" />
          </svg>
          <text x={s.etiquette.x + 24} y={s.etiquette.y} className="cm-n-etiquette">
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
