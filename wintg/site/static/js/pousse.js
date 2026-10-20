/*
 * Subventions - l'illustration du bandeau : une jeune pousse qui sort d'une pile de pièces. Le financement (les
 * pièces) fait grandir le projet (la pousse) ; une feuille orange, la part de Wintg. La tige monte, les feuilles
 * s'ouvrent l'une après l'autre, puis la pousse se balance doucement. La souris incline l'ensemble.
 */
import * as THREE from 'three';

export function demarrerPousse(canvas) {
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
  const argile = matiere('#E9D9C6', '#FFD2A8');

  const groupe = new THREE.Group();
  // La pile de pièces : des disques épais, un peu décalés, avec un liseré.
  const piece = new THREE.CylinderGeometry(1.25, 1.25, 0.32, 72);
  const bord = new THREE.TorusGeometry(1.25, 0.05, 12, 72);
  for (let i = 0; i < 5; i++) {
    const p = new THREE.Group();
    p.add(new THREE.Mesh(piece, i % 2 ? argile : creme));
    const b = new THREE.Mesh(bord, i % 2 ? creme : argile);
    b.rotation.x = Math.PI / 2;
    p.add(b);
    p.position.set(Math.sin(i * 1.7) * 0.08, -2.4 + i * 0.34, Math.cos(i * 1.3) * 0.08);
    groupe.add(p);
  }
  const sommet = -2.4 + 4 * 0.34 + 0.16;

  // La tige : un tube le long d'une courbe douce, qui pousse (on dessine une part croissante de sa longueur).
  const trace = new THREE.CatmullRomCurve3([
    new THREE.Vector3(0, 0, 0), new THREE.Vector3(0.12, 0.9, 0.05), new THREE.Vector3(-0.1, 1.8, 0), new THREE.Vector3(0.05, 2.6, -0.05),
  ]);
  const tige = new THREE.Mesh(new THREE.TubeGeometry(trace, 120, 0.11, 16), creme);
  const pousse = new THREE.Group();
  pousse.position.y = sommet;
  pousse.add(tige);
  groupe.add(pousse);

  // Les feuilles : une forme de goutte aplatie, attachée à la tige par sa pointe.
  const forme = new THREE.Shape();
  forme.moveTo(0, 0);
  forme.bezierCurveTo(0.55, 0.15, 0.95, 0.65, 0.95, 1.05);
  forme.bezierCurveTo(0.45, 1.05, 0.05, 0.6, 0, 0);
  const geoFeuille = new THREE.ExtrudeGeometry(forme, { depth: 0.06, bevelEnabled: true, bevelThickness: 0.03, bevelSize: 0.04, bevelSegments: 3, curveSegments: 24 });
  geoFeuille.translate(0, 0, -0.03);
  const feuilles = [
    { u: 0.42, cote: 1, mat: creme, taille: 0.9 },
    { u: 0.62, cote: -1, mat: creme, taille: 1.0 },
    { u: 0.98, cote: 1, mat: orange, taille: 1.25 },
  ].map(({ u, cote, mat, taille }) => {
    const f = new THREE.Mesh(geoFeuille, mat);
    const attache = new THREE.Group();
    attache.position.copy(trace.getPointAt(u));
    attache.rotation.y = cote > 0 ? 0.3 : Math.PI - 0.3;
    attache.add(f);
    pousse.add(attache);
    return { attache, f, taille, u };
  });

  const pivot = new THREE.Group();
  pivot.rotation.set(0.18, -0.4, 0);
  pivot.position.y = 0.2;
  pivot.add(groupe);
  scene.add(pivot);

  const CYCLE = 9;
  const doux = (x) => { x = THREE.MathUtils.clamp(x, 0, 1); return x * x * (3 - 2 * x); };
  const rebond = (x) => { x = THREE.MathUtils.clamp(x, 0, 1); const c = 1.6; return 1 + (c + 1) * Math.pow(x - 1, 3) + c * Math.pow(x - 1, 2); };
  function animer(t) {
    const c = reduit ? 5 : t % CYCLE;
    const fin = doux((c - 8.2) / 0.8);                          // la pousse se replie juste avant de recommencer
    const monte = doux((c - 0.2) / 1.6) * (1 - fin);
    tige.scale.set(1, Math.max(0.001, monte), 1);
    feuilles.forEach(({ attache, f, taille, u }, i) => {
      attache.position.copy(trace.getPointAt(u)).multiply(new THREE.Vector3(1, Math.max(0.001, monte), 1));
      const ouvre = rebond((c - 1.2 - i * 0.45) / 0.7) * (1 - fin);
      f.scale.setScalar(Math.max(0.001, ouvre * taille));
      f.rotation.z = -0.35 + Math.sin(t * 1.3 + i) * 0.06;
    });
    pousse.rotation.z = Math.sin(t * 0.9) * 0.05;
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
  const t0 = performance.now() - 4000;          // à l'arrivée, la pousse est déjà ouverte
  const boucle = () => {
    raf = 0;
    if (!visible || document.hidden) return;
    const t = (performance.now() - t0) / 1000;
    animer(t);
    groupe.rotation.y = Math.sin(t * 0.25) * 0.35;
    pivot.rotation.x += ((0.18 - souris.y * 0.1) - pivot.rotation.x) * 0.05;
    pivot.rotation.y += ((-0.4 + souris.x * 0.2) - pivot.rotation.y) * 0.05;
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
