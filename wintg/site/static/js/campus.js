/*
 * Programme Étudiants - l'illustration du bandeau : un ordinateur portable ouvert (l'écran orange affiche « </> »),
 * et au-dessus une toque d'étudiant qui flotte en tournant doucement, son gland orange qui se balance.
 * Des étudiants qui construisent. La souris incline l'ensemble.
 */
import * as THREE from 'three';
import { RoundedBoxGeometry } from '/static/vendor/three/addons/geometries/RoundedBoxGeometry.js';

export function demarrerCampus(canvas) {
  const reduit = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 50);
  camera.position.set(0, 0, 14);
  scene.add(new THREE.HemisphereLight('#FFF8EF', '#A84A08', 1.4));
  const cle = new THREE.DirectionalLight('#FFFFFF', 2.2); cle.position.set(-4, 6, 6); scene.add(cle);
  const chaude = new THREE.DirectionalLight('#FFB46B', 1.4); chaude.position.set(5, -1, 3); scene.add(chaude);
  const lisere = new THREE.DirectionalLight('#A84A08', 2.0); lisere.position.set(2, 3, -6); scene.add(lisere);
  const matiere = (couleur, reflet, rugosite = 0.38) => new THREE.MeshPhysicalMaterial({
    color: couleur, roughness: rugosite, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(reflet),
  });
  const creme = matiere('#FFF3E4', '#FFD2A8');
  const argile = matiere('#E9D9C6', '#FFD2A8');
  const orange = matiere('#E67A1E', '#FFB46B');
  const nuit = matiere('#2A211B', '#A84A08', 0.5);

  const groupe = new THREE.Group();

  // L'ordinateur : la base (clavier), l'écran ouvert, et sur l'écran un « </> » en relief orange.
  const portable = new THREE.Group();
  const base = new THREE.Mesh(new RoundedBoxGeometry(4.2, 0.22, 2.8, 6, 0.1), creme);
  portable.add(base);
  const pave = new THREE.Mesh(new RoundedBoxGeometry(3.5, 0.04, 1.4, 4, 0.02), argile);
  pave.position.set(0, 0.12, -0.35);
  portable.add(pave);
  const charniere = new THREE.Group();
  charniere.position.set(0, 0.1, -1.35);
  charniere.rotation.x = -0.32;
  const ecran = new THREE.Mesh(new RoundedBoxGeometry(4.2, 2.7, 0.16, 6, 0.1), creme);
  ecran.position.y = 1.35;
  charniere.add(ecran);
  const vitre = new THREE.Mesh(new RoundedBoxGeometry(3.8, 2.3, 0.04, 4, 0.06), nuit);
  vitre.position.set(0, 1.38, 0.08);
  charniere.add(vitre);
  // « </> » : trois traits en tubes.
  const trait = (points) => new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(points.map(([x, y]) => new THREE.Vector3(x, y, 0)), false, 'catmullrom', 0), 24, 0.06, 10), orange);
  const code = new THREE.Group();
  code.add(trait([[-0.45, 0.35], [-0.85, 0], [-0.45, -0.35]]));
  code.add(trait([[0.45, 0.35], [0.85, 0], [0.45, -0.35]]));
  code.add(trait([[0.18, 0.45], [-0.18, -0.45]]));
  code.position.set(0, 1.38, 0.14);
  charniere.add(code);
  portable.add(charniere);
  portable.position.y = -1.6;
  groupe.add(portable);

  // La toque : une plaque carrée sur une calotte, un bouton, un cordon et un gland orange.
  const toque = new THREE.Group();
  const plaque = new THREE.Mesh(new RoundedBoxGeometry(2.4, 0.1, 2.4, 4, 0.04), nuit);
  toque.add(plaque);
  const calotte = new THREE.Mesh(new THREE.CylinderGeometry(0.85, 0.95, 0.6, 48), nuit);
  calotte.position.y = -0.34;
  toque.add(calotte);
  const bouton = new THREE.Mesh(new THREE.SphereGeometry(0.1, 24, 16), orange);
  bouton.position.y = 0.08;
  toque.add(bouton);
  const pendule = new THREE.Group();
  pendule.position.set(0, 0.08, 0);
  const cordon = new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3([
    new THREE.Vector3(0, 0, 0), new THREE.Vector3(0.6, 0.02, 0.6), new THREE.Vector3(1.15, -0.05, 1.15), new THREE.Vector3(1.2, -0.7, 1.2),
  ]), 40, 0.03, 8), orange);
  pendule.add(cordon);
  const gland = new THREE.Mesh(new THREE.ConeGeometry(0.13, 0.42, 20), orange);
  gland.position.set(1.2, -0.85, 1.2);
  pendule.add(gland);
  toque.add(pendule);
  toque.position.set(0, 1.85, -0.2);
  toque.rotation.x = 0.18;
  groupe.add(toque);

  const pivot = new THREE.Group();
  pivot.rotation.set(0.32, -0.5, 0);
  pivot.add(groupe);
  scene.add(pivot);

  function taille() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.position.z = w / h < 1 ? 17 : 14;
    camera.updateProjectionMatrix();
  }
  new ResizeObserver(taille).observe(canvas);
  taille();

  const souris = { x: 0, y: 0 };
  addEventListener('pointermove', (e) => { souris.x = (e.clientX / innerWidth) * 2 - 1; souris.y = (e.clientY / innerHeight) * 2 - 1; }, { passive: true });
  let visible = true, raf = 0;
  const t0 = performance.now();
  const boucle = () => {
    raf = 0;
    if (!visible || document.hidden) return;
    const t = reduit ? 1 : (performance.now() - t0) / 1000;
    toque.position.y = 1.85 + Math.sin(t * 1.1) * 0.15;
    toque.rotation.y = t * 0.45;
    toque.rotation.z = Math.sin(t * 0.9) * 0.06;
    pendule.rotation.y = Math.sin(t * 1.6) * 0.25;
    code.scale.setScalar(1 + Math.sin(t * 2) * 0.03);
    groupe.rotation.y = Math.sin(t * 0.25) * 0.2;
    pivot.rotation.x += ((0.32 - souris.y * 0.1) - pivot.rotation.x) * 0.05;
    pivot.rotation.y += ((-0.5 + souris.x * 0.2) - pivot.rotation.y) * 0.05;
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
