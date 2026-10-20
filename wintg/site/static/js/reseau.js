/*
 * L'illustration de « Qui sommes-nous » : un réseau de points qui se relient, comme
 * des neurones. Les points dérivent lentement ; quand deux points se rapprochent, un
 * trait les relie. Quelques nœuds sont orange. Toile 2D, aucune bibliothèque.
 */
export function demarrerReseau(toile) {
  const ctx = toile.getContext('2d');
  if (!ctx) return false;
  const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasard = (i, s) => Math.abs(Math.sin(i * 12.9898 + s * 78.233) * 43758.5453) % 1;
  const N = 78, LIEN = 140;
  const noeuds = Array.from({ length: N }, (_, i) => ({
    x: hasard(i, 1), y: hasard(i, 2),
    vx: (hasard(i, 3) - 0.5) * 0.00035, vy: (hasard(i, 4) - 0.5) * 0.00035,
    orange: i % 7 === 0, r: i % 7 === 0 ? 4 : 1.6 + hasard(i, 5) * 1.4,
  }));
  const souris = { x: -1e4, y: -1e4 };
  addEventListener('pointermove', (e) => { const r = toile.getBoundingClientRect(); souris.x = e.clientX - r.left; souris.y = e.clientY - r.top; }, { passive: true });

  let w = 0, h = 0, dpr = 1;
  function taille() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = toile.clientWidth; h = toile.clientHeight;
    if (!w || !h) return;
    toile.width = Math.round(w * dpr); toile.height = Math.round(h * dpr);
    dessiner(false);
  }

  function dessiner(bouger) {
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, w, h);
    if (bouger) noeuds.forEach((n) => { n.x = (n.x + n.vx + 1) % 1; n.y = (n.y + n.vy + 1) % 1; });
    const pts = noeuds.map((n) => [n.x * w, n.y * h]);
    ctx.lineWidth = 1;
    for (let i = 0; i < N; i++) for (let j = i + 1; j < N; j++) {
      const d = Math.hypot(pts[i][0] - pts[j][0], pts[i][1] - pts[j][1]);
      if (d > LIEN) continue;
      const a = 1 - d / LIEN;
      ctx.strokeStyle = noeuds[i].orange || noeuds[j].orange ? `rgba(230, 122, 30, ${a * 0.75})` : `rgba(181, 160, 140, ${a * 0.32})`;
      ctx.beginPath(); ctx.moveTo(pts[i][0], pts[i][1]); ctx.lineTo(pts[j][0], pts[j][1]); ctx.stroke();
    }
    // Près de la souris, les nœuds se relient à elle.
    for (let i = 0; i < N; i++) {
      const d = Math.hypot(pts[i][0] - souris.x, pts[i][1] - souris.y);
      if (d > LIEN * 1.2) continue;
      ctx.strokeStyle = `rgba(230, 122, 30, ${(1 - d / (LIEN * 1.2)) * 0.6})`;
      ctx.beginPath(); ctx.moveTo(pts[i][0], pts[i][1]); ctx.lineTo(souris.x, souris.y); ctx.stroke();
    }
    noeuds.forEach((n, i) => {
      ctx.fillStyle = n.orange ? '#E67A1E' : '#B5A08C';
      ctx.beginPath(); ctx.arc(pts[i][0], pts[i][1], n.r, 0, Math.PI * 2); ctx.fill();
    });
  }

  new ResizeObserver(taille).observe(toile);
  taille();
  if (calme) return true;
  let visible = true, raf = 0;
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) raf = requestAnimationFrame(boucle); }).observe(toile);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) raf = requestAnimationFrame(boucle); });
  function boucle() {
    raf = 0;
    if (!visible || document.hidden) return;
    dessiner(true);
    raf = requestAnimationFrame(boucle);
  }
  raf = requestAnimationFrame(boucle);
  return true;
}
