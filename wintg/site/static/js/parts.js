/*
 * Actionnaires - l'illustration du bandeau : un disque épais coupé en parts, comme le capital d'une entreprise.
 * Une part orange se soulève, flotte un moment au-dessus des autres, puis reprend sa place, et ainsi de suite.
 * Le disque tourne lentement ; la souris l'incline. Même matière et même lumière que les autres illustrations.
 */
import * as THREE from 'three';

export function demarrerParts(canvas) {
  const reduit = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 50);
  camera.position.set(0, 0, 13);
  scene.add(new THREE.HemisphereLight('#FFF8EF', '#A84A08', 1.4));
  const cle = new THREE.DirectionalLight('#FFFFFF', 2.2); cle.position.set(-4, 6, 6); scene.add(cle);
  const chaude = new THREE.DirectionalLight('#FFB46B', 1.4); chaude.position.set(5, -1, 3); scene.add(chaude);
  const lisere = new THREE.DirectionalLight('#A84A08', 2.0); lisere.position.set(2, 3, -6); scene.add(lisere);
  const matiere = (couleur, reflet) => new THREE.MeshPhysicalMaterial({
    color: couleur, roughness: 0.38, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(reflet),
  });
  const creme = matiere('#FFF3E4', '#FFD2A8');
  const orange = matiere('#E67A1E', '#FFB46B');

  // Le disque : sept parts séparées par un fin interstice ; une part (la nôtre à prendre) est orange.
  const PARTS = 7, RAYON = 2.3, EPAISSEUR = 0.75, JEU = 0.035;
  const disque = new THREE.Group();
  const parts = [];
  for (let i = 0; i < PARTS; i++) {
    const angle = (Math.PI * 2) / PARTS;
    const debut = i * angle + JEU, longueur = angle - JEU * 2;
    // Une part : un secteur de cylindre fermé (dessus, dessous, flancs).
    const forme = new THREE.Shape();
    forme.moveTo(0, 0);
    forme.absarc(0, 0, RAYON, debut, debut + longueur, false);
    forme.lineTo(0, 0);
    const geo = new THREE.ExtrudeGeometry(forme, { depth: EPAISSEUR, bevelEnabled: true, bevelThickness: 0.06, bevelSize: 0.06, bevelSegments: 4, curveSegments: 48 });
    geo.translate(0, 0, -EPAISSEUR / 2);
    geo.rotateX(-Math.PI / 2);
    const m = new THREE.Mesh(geo, i === 0 ? orange : creme);
    const milieu = debut + longueur / 2;
    parts.push({ m, dir: new THREE.Vector3(Math.cos(milieu), 0, -Math.sin(milieu)) });
    disque.add(m);
  }
  const pivot = new THREE.Group();
  pivot.rotation.set(0.62, 0, -0.12);
  pivot.add(disque);
  scene.add(pivot);

  // La part orange : elle sort, monte, flotte, puis revient (cycle de 7 s).
  const CYCLE = 7;
  const doux = (x) => { x = THREE.MathUtils.clamp(x, 0, 1); return x * x * (3 - 2 * x); };
  function animer(t) {
    const c = reduit ? 3 : t % CYCLE;
    const sortie = doux((c - 0.6) / 1.2) * (1 - doux((c - 5.2) / 1.2));
    const { m, dir } = parts[0];
    m.position.copy(dir).multiplyScalar(sortie * 0.9);
    m.position.y = sortie * 0.9 + Math.sin(t * 1.6) * 0.05 * sortie;
    m.rotation.z = sortie * 0.12;
    // Les autres parts se resserrent à peine quand la part orange s'en va.
    for (let i = 1; i < PARTS; i++) parts[i].m.position.copy(parts[i].dir).multiplyScalar(0.04 * (1 - sortie));
  }

  function taille() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.position.z = w / h < 1 ? 16 : 13;
    camera.updateProjectionMatrix();
  }
  new ResizeObserver(taille).observe(canvas);
  taille();

  const souris = { x: 0, y: 0 };
  addEventListener('pointermove', (e) => { souris.x = (e.clientX / innerWidth) * 2 - 1; souris.y = (e.clientY / innerHeight) * 2 - 1; }, { passive: true });
  let visible = true, raf = 0;
  const t0 = performance.now() - 2600;          // à l'arrivée, la part orange est déjà sortie
  const boucle = () => {
    raf = 0;
    if (!visible || document.hidden) return;
    const t = (performance.now() - t0) / 1000;
    animer(t);
    disque.rotation.y = t * 0.18;
    pivot.position.y = -0.45 + Math.sin(t * 0.8) * 0.06;
    pivot.rotation.x += ((0.62 - souris.y * 0.12) - pivot.rotation.x) * 0.05;
    pivot.rotation.z += ((-0.12 - souris.x * 0.1) - pivot.rotation.z) * 0.05;
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
