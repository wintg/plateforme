/*
 * Partenaires - la chaîne du bandeau : des maillons enlacés qui traversent tout le cadre, d'un bord à l'autre,
 * et avancent lentement le long de leur courbe, comme une chaîne qu'on tire. Les maillons sont crème, un sur cinq
 * est orange. Sous le texte, la chaîne passe derrière un voile flou (CSS : .bandeau--chaine .bandeau__texte::before).
 * Même matière et même lumière que le nœud de « Nos valeurs » (sculpture.js).
 */
import * as THREE from 'three';

export function demarrerChaine(canvas) {
  const reduit = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 80);
  camera.position.set(0, 0, 22);
  scene.add(new THREE.HemisphereLight('#FFF8EF', '#A84A08', 1.4));
  const cle = new THREE.DirectionalLight('#FFFFFF', 2.2); cle.position.set(-4, 5, 6); scene.add(cle);
  const chaude = new THREE.DirectionalLight('#FFB46B', 1.4); chaude.position.set(5, -1, 3); scene.add(chaude);
  const lisere = new THREE.DirectionalLight('#A84A08', 2.0); lisere.position.set(2, 3, -6); scene.add(lisere);

  const matiere = (couleur, reflet) => new THREE.MeshPhysicalMaterial({
    color: couleur, roughness: 0.38, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(reflet),
  });
  const creme = matiere('#FFF3E4', '#FFD2A8');
  const orange = matiere('#E67A1E', '#FFB46B');

  // Un maillon : un anneau étiré en ovale. Le pas est réglé pour que chaque maillon passe dans le trou du voisin.
  const R = 0.44, TUBE = 0.125, ETIRE = 1.5;
  const PAS = 2 * (R * ETIRE - TUBE) - 0.06;
  const geo = new THREE.TorusGeometry(R, TUBE, 40, 120);
  geo.scale(ETIRE, 1, 1);

  const chaine = new THREE.Group();
  scene.add(chaine);
  let maillons = [];
  let largeur = 20, hauteur = 10;

  // Le tracé, en unités de la scène, d'un bord à l'autre du cadre (il déborde des deux côtés), avec une seule
  // grande boucle, comme un nœud lâche. « sous » : la chaîne entre sous le texte et remonte vers le coin haut droit.
  // « autour » : elle descend du haut vers le coin bas droit et fait sa boucle à droite, sans jamais croiser le texte.
  const trace = canvas.dataset.trace === 'autour' ? 'autour' : 'sous';
  const ligne = () => trace === 'autour'
    ? { de: [0.02, 0.72], a: [0.72, -0.78], f: 0.5 }
    : { de: [-0.85, -0.36], a: [0.85, 0.06], f: 0.72 };
  // La boucle : une cycloïde allongée qui ne fait qu'un tour (son ampleur s'éteint loin du centre).
  // En profondeur, la chaîne monte d'un côté de la boucle et descend de l'autre : au croisement, elle passe dessus.
  const courbe = (t) => {
    const { de, a, f } = ligne();
    const p0 = new THREE.Vector2(de[0] * largeur, de[1] * hauteur);
    const p1 = new THREE.Vector2(a[0] * largeur, a[1] * hauteur);
    const longueur = p0.distanceTo(p1);
    const dir = p1.clone().sub(p0).normalize();
    const nor = new THREE.Vector2(-dir.y, dir.x);
    const centre = p0.clone().lerp(p1, f);
    const S = hauteur * 0.16;
    const t0 = -(f * longueur) / S, t1 = ((1 - f) * longueur) / S;
    const pts = [];
    for (let i = 0; i <= 320; i++) {
      const tau = t0 + (t1 - t0) * (i / 320);
      const B = 2.6 * Math.exp(-((tau / 2.6) ** 2));
      const long = S * (tau - B * Math.sin(tau));
      const trav = S * B * Math.cos(tau) + Math.sin(t * 0.5 + tau * 0.6) * hauteur * 0.015;
      const z = 0.95 * tau * Math.exp(-((tau / 3) ** 2)) + Math.sin(tau * 0.4 + t * 0.2) * 0.5;
      pts.push(new THREE.Vector3(centre.x + dir.x * long + nor.x * trav, centre.y + dir.y * long + nor.y * trav, z));
    }
    return new THREE.CatmullRomCurve3(pts);
  };

  function construire() {
    maillons.forEach((m) => chaine.remove(m));
    const longueur = courbe(0).getLength();
    let n = Math.ceil(longueur / PAS);
    if (n % 2) n++;          // un nombre pair : l'alternance des maillons reste juste quand la chaîne boucle
    maillons = Array.from({ length: n }, (_, i) => {
      const m = new THREE.Mesh(geo, i % 5 === 2 ? orange : creme);
      chaine.add(m);
      return m;
    });
  }

  function taille() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    hauteur = 2 * camera.position.z * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));
    largeur = hauteur * camera.aspect;
    construire();
  }
  new ResizeObserver(taille).observe(canvas);
  taille();

  const souris = { x: 0, y: 0 };
  addEventListener('pointermove', (e) => { souris.x = (e.clientX / innerWidth) * 2 - 1; souris.y = (e.clientY / innerHeight) * 2 - 1; }, { passive: true });

  const X = new THREE.Vector3(1, 0, 0);
  const quart = new THREE.Quaternion().setFromAxisAngle(X, Math.PI / 2);
  const q = new THREE.Quaternion();

  function placer(t) {
    const c = courbe(t);
    const longueur = c.getLength();
    const total = maillons.length * PAS;
    const avance = (t * 0.55) % total;           // la chaîne avance lentement le long de sa courbe
    maillons.forEach((m, i) => {
      const s = ((i * PAS + avance) % total) / longueur;
      const u = Math.min(Math.max(s, 0), 1);
      m.visible = s <= 1;
      if (!m.visible) return;
      m.position.copy(c.getPointAt(u));
      q.setFromUnitVectors(X, c.getTangentAt(u).normalize());
      if (i % 2) q.multiply(quart);              // un maillon sur deux tourné d'un quart de tour : ils s'enlacent
      m.quaternion.copy(q);
    });
    chaine.rotation.x = -souris.y * 0.06;
    chaine.rotation.y = souris.x * 0.08;
  }

  let visible = true, raf = 0;
  const t0 = performance.now();
  const boucle = () => {
    raf = 0;
    if (!visible || document.hidden) return;
    placer(reduit ? 0 : (performance.now() - t0) / 1000);
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
