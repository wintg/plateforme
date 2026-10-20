/*
 * La carte de l'accueil : l'Afrique dessinée en points, et en orange les six
 * pays de Wintg (Togo, Bénin, Burkina Faso, Mali, Sénégal, Côte d'Ivoire).
 * Les points s'allument depuis Lomé, les six pays respirent doucement.
 * Toile 2D, aucune bibliothèque ; immobile si l'on préfère moins d'animations.
 */

// Contour simplifié du continent et de Madagascar (longitude, latitude).
export const AFRIQUE = [
  [-5.9, 35.8], [-2, 35.1], [1, 36.5], [3, 36.9], [8.6, 36.9], [10.3, 37.3], [11.1, 36.9], [10.1, 33.8], [11.5, 33.1],
  [15.2, 32.3], [19, 30.3], [20.1, 32], [23, 32.6], [25.1, 31.6], [29.9, 31.2], [32.3, 31.3], [32.5, 29.9], [34, 26.5],
  [35.5, 23.9], [37.2, 21], [37.4, 18.8], [38.6, 17.9], [39.3, 15.6], [41.7, 13.3], [43.2, 11.6], [44.2, 10.4], [47.5, 11.2],
  [51.2, 11.8], [51, 10.4], [49.8, 7], [48, 4.5], [46, 2.2], [42.5, -0.4], [41, -2], [39.7, -4], [39.3, -6.8], [40.5, -10.5],
  [40.6, -14.5], [39.3, -16.8], [37, -18.5], [34.8, -19.8], [35.5, -22], [35.5, -24], [32.9, -25.9], [32.6, -28.5],
  [31, -29.9], [28, -32.7], [25.6, -34], [22, -34.2], [20, -34.8], [18.4, -34.2], [18, -32.5], [16.5, -28.6], [15.2, -26.6],
  [14.5, -22.9], [13.4, -20.5], [11.8, -17.2], [12.2, -14], [13.6, -12], [13.2, -8.8], [12.3, -6], [11.8, -4.8], [9.3, -1.5],
  [9, -0.5], [9.5, 2.5], [9.7, 4], [8.5, 4.5], [6, 4.3], [4, 6.4], [1.2, 6.1], [-2, 4.8], [-4, 5.2], [-7.5, 4.4], [-9.5, 5.5],
  [-11.4, 6.9], [-13.2, 8.5], [-15, 11], [-16.8, 13.4], [-17.5, 14.7], [-16.5, 16.5], [-16, 18], [-17, 21], [-14.9, 23.7],
  [-13, 27.5], [-12, 28], [-9.8, 29.5], [-9.6, 30.4], [-9.8, 32], [-8.5, 33.3], [-7.6, 33.6], [-6.8, 34], [-5.9, 35.8],
];
export const MADAGASCAR = [
  [49.3, -12], [50.5, -15.5], [49.4, -18], [48.5, -20.5], [47.1, -24.9], [45.2, -25.5], [43.7, -23.6], [43.3, -21.5],
  [44.4, -19.8], [44, -17], [46.3, -15.7], [48, -13.5], [49.3, -12],
];

// Les six pays de Wintg (contours simplifiés).
export const PAYS = [
  [[1.19, 6.1], [1.63, 6.23], [1.57, 7.0], [1.63, 8.0], [1.62, 9.0], [1.4, 9.6], [1.35, 10.0], [0.92, 11.0], [-0.06, 11.1],
    [-0.1, 10.6], [0.2, 9.5], [0.4, 8.8], [0.6, 8.3], [0.5, 7.5], [0.6, 6.9]], // Togo
  [[1.63, 6.23], [2.72, 6.37], [2.7, 7.0], [2.75, 8.0], [2.7, 9.0], [3.1, 9.6], [3.6, 10.4], [3.6, 11.7], [3.4, 11.9],
    [2.84, 12.4], [2.39, 11.9], [2.0, 11.4], [1.4, 11.4], [0.92, 11.0], [1.35, 10.0], [1.4, 9.6], [1.62, 9.0], [1.63, 8.0],
    [1.57, 7.0]], // Bénin
  [[-5.5, 10.4], [-4.7, 9.7], [-4.3, 9.6], [-3.3, 9.9], [-2.69, 9.48], [-2.8, 11.0], [-0.1, 11.1], [0.92, 11.0], [1.4, 11.4],
    [2.0, 11.4], [2.39, 11.9], [1.6, 12.6], [1.0, 12.85], [0.98, 13.0], [0.4, 14.0], [0.24, 14.92], [-0.4, 15.08], [-1.0, 14.97],
    [-2.0, 14.2], [-3.0, 13.6], [-4.3, 13.0], [-4.4, 12.3], [-5.2, 11.4]], // Burkina Faso
  [[-4.8, 25.0], [1.15, 21.1], [1.8, 20.6], [3.2, 19.8], [3.3, 19.05], [4.25, 19.15], [4.27, 16.85], [3.5, 15.35], [1.3, 15.3],
    [0.24, 14.92], [-0.4, 15.08], [-1.0, 14.97], [-2.0, 14.2], [-3.0, 13.6], [-4.3, 13.0], [-4.4, 12.3], [-5.2, 11.4],
    [-5.5, 10.4], [-6.2, 10.2], [-7.0, 10.1], [-7.7, 10.4], [-8.2, 10.1], [-8.4, 10.6], [-8.7, 11.0], [-9.1, 12.0],
    [-10.0, 11.9], [-10.7, 11.9], [-11.4, 12.4], [-11.6, 13.4], [-11.9, 14.4], [-12.2, 14.75], [-11.6, 15.4], [-10.7, 15.1],
    [-9.6, 15.5], [-5.5, 15.5], [-5.35, 16.3], [-6.0, 21.3], [-6.66, 25.0]], // Mali
  [[-17.5, 14.75], [-17.1, 15.0], [-16.5, 16.05], [-16.3, 16.5], [-15.6, 16.5], [-14.9, 16.65], [-14.3, 16.6], [-13.4, 16.1],
    [-12.8, 15.3], [-12.2, 14.75], [-11.9, 14.4], [-11.6, 13.4], [-11.4, 12.4], [-12.4, 12.35], [-13.7, 12.67], [-15.2, 12.68],
    [-16.15, 12.55], [-16.75, 12.35], [-16.75, 13.06], [-16.8, 13.6], [-16.9, 14.1], [-17.2, 14.6]], // Sénégal
  [[-7.53, 4.35], [-6.1, 4.95], [-5.0, 5.1], [-4.0, 5.25], [-3.1, 5.1], [-2.95, 5.7], [-3.25, 6.6], [-2.95, 7.3], [-2.6, 8.0],
    [-2.7, 9.0], [-2.69, 9.48], [-3.3, 9.9], [-4.3, 9.6], [-4.7, 9.7], [-5.5, 10.4], [-6.2, 10.2], [-7.0, 10.1], [-7.7, 10.4],
    [-8.2, 10.1], [-8.0, 8.6], [-8.25, 7.7], [-8.47, 7.56], [-8.3, 6.5], [-7.6, 5.9]], // Côte d'Ivoire
];
const LOME = [1.22, 6.13];

export function dedans(x, y, poly) {
  let oui = false;
  for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
    const [xi, yi] = poly[i], [xj, yj] = poly[j];
    if ((yi > y) !== (yj > y) && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi) oui = !oui;
  }
  return oui;
}

export function demarrerCarte(toile) {
  const ctx = toile.getContext('2d');
  if (!ctx) return false;
  const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const style = getComputedStyle(toile);
  const couleurPoint = style.getPropertyValue('--point').trim() || '#B5A08C';
  const couleurVive = style.getPropertyValue('--vif').trim() || '#E67A1E';
  const couleurClaire = style.getPropertyValue('--lome').trim() || '#FFF8EF';

  // Les points : une grille fine (décalée une ligne sur deux), gardée si elle tombe sur la terre.
  const PAS = 0.95;
  const points = [];
  for (let lat = 37.5; lat >= -35.5; lat -= PAS) {
    const decale = (Math.round((37.5 - lat) / PAS) % 2) * PAS / 2;
    for (let lon = -18.5; lon <= 52; lon += PAS) {
      const x = lon + decale;
      const nous = PAYS.some((p) => dedans(x, lat, p));
      if (!nous && !dedans(x, lat, AFRIQUE) && !dedans(x, lat, MADAGASCAR)) continue;
      points.push({ lon: x, lat, nous, d: Math.hypot(x - LOME[0], lat - LOME[1]), hasard: Math.abs(Math.sin(x * 12.9898 + lat * 78.233) * 43758.5453) % 1 });
    }
  }
  const dMax = Math.max(...points.map((p) => p.d));

  let w = 0, h = 0, echelle = 1, ox = 0, oy = 0, dpr = 1;
  const proj = (lon, lat) => [ox + lon * echelle, oy - lat * echelle];
  function taille() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = toile.clientWidth; h = toile.clientHeight;
    if (!w || !h) return;
    toile.width = Math.round(w * dpr); toile.height = Math.round(h * dpr);
    // Le continent occupe ~71° de large (‑18 à 52) et ~73° de haut (‑35 à 38).
    echelle = Math.min(w / 72, h / 75);
    ox = w / 2 - 16.8 * echelle;
    oy = h / 2 + 1.2 * echelle;
    if (calme) dessiner(1e6);
  }

  // Inclinaison douce selon la souris.
  const souris = { x: 0, y: 0, cx: 0, cy: 0 };
  addEventListener('pointermove', (e) => { souris.x = e.clientX / innerWidth - 0.5; souris.y = e.clientY / innerHeight - 0.5; }, { passive: true });

  function dessiner(ms) {
    const t = ms / 1000;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, w, h);
    souris.cx += (souris.x - souris.cx) * 0.05; souris.cy += (souris.y - souris.cy) * 0.05;
    ctx.translate(souris.cx * 14, souris.cy * 10);

    const r = Math.max(1, echelle * 0.3);
    for (const p of points) {
      const arrivee = (p.d / dMax) * 1.8;
      const a = calme ? 1 : Math.min(1, Math.max(0, (t - arrivee) / 0.5));
      if (a <= 0) continue;
      const souffle = calme ? 1 : 0.55 + 0.45 * Math.sin(t * 1.3 + p.hasard * 6.28);
      const [x, y] = proj(p.lon, p.lat);
      if (p.nous) {
        ctx.globalAlpha = a * (0.75 + 0.25 * souffle);
        ctx.fillStyle = couleurVive;
        ctx.beginPath(); ctx.arc(x, y, r * 1.15, 0, 6.2832); ctx.fill();
      } else {
        ctx.globalAlpha = a * (0.22 + 0.25 * souffle);
        ctx.fillStyle = couleurPoint;
        ctx.beginPath(); ctx.arc(x, y, r, 0, 6.2832); ctx.fill();
      }
    }
    ctx.globalAlpha = 1;

    // Lomé : un point clair, et une onde qui s'élargit.
    const [lx, ly] = proj(...LOME);
    if (!calme) {
      const onde = (t % 2.4) / 2.4;
      ctx.strokeStyle = couleurClaire; ctx.lineWidth = 1.5; ctx.globalAlpha = 0.8 * (1 - onde);
      ctx.beginPath(); ctx.arc(lx, ly, r * 2 + onde * echelle * 2.6, 0, 6.2832); ctx.stroke();
      ctx.globalAlpha = 1;
    }
    ctx.fillStyle = couleurClaire;
    ctx.beginPath(); ctx.arc(lx, ly, r * 1.9, 0, 6.2832); ctx.fill();
  }

  new ResizeObserver(taille).observe(toile);
  taille();
  if (calme) return true;

  const t0 = performance.now();
  let visible = true, raf = 0;
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) raf = requestAnimationFrame(boucle); }).observe(toile);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) raf = requestAnimationFrame(boucle); });
  function boucle(ms) {
    raf = 0;
    if (!visible || document.hidden) return;
    dessiner(ms - t0);
    raf = requestAnimationFrame(boucle);
  }
  raf = requestAnimationFrame(boucle);
  return true;
}
