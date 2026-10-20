/*
 * Investisseurs - l'illustration du bandeau : cinq colonnes arrondies sur un socle, qui montent l'une après
 * l'autre comme une courbe de croissance ; la dernière, la plus haute, est orange. Elles restent un moment,
 * redescendent un peu, puis remontent. L'ensemble tourne doucement ; la souris l'incline.
 */
import * as THREE from 'three';
import { RoundedBoxGeometry } from '/static/vendor/three/addons/geometries/RoundedBoxGeometry.js';

export function demarrerCroissance(canvas) {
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
  const matiere = (couleur, reflet) => new THREE.MeshPhysicalMaterial({
    color: couleur, roughness: 0.38, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(reflet),
  });
  const creme = matiere('#FFF3E4', '#FFD2A8');
  const orange = matiere('#E67A1E', '#FFB46B');
  const argile = matiere('#E9D9C6', '#FFD2A8');

  const groupe = new THREE.Group();
  const socle = new THREE.Mesh(new RoundedBoxGeometry(6.4, 0.32, 2.2, 6, 0.14), argile);
  socle.position.y = -2.1;
  groupe.add(socle);
  const HAUTEURS = [1.2, 1.9, 2.6, 3.4, 4.3];
  const colonnes = HAUTEURS.map((h, i) => {
    // Une colonne de hauteur 1, posée par sa base : on l'étire en hauteur pour la faire monter.
    const geo = new RoundedBoxGeometry(0.82, 1, 0.82, 6, 0.16);
    geo.translate(0, 0.5, 0);
    const m = new THREE.Mesh(geo, i === HAUTEURS.length - 1 ? orange : creme);
    m.position.set((i - 2) * 1.2, -1.94, 0);
    groupe.add(m);
    return m;
  });
  const pivot = new THREE.Group();
  pivot.rotation.set(0.28, -0.55, 0);
  pivot.add(groupe);
  scene.add(pivot);

  const CYCLE = 8;
  const rebond = (x) => { x = THREE.MathUtils.clamp(x, 0, 1); const c = 1.4; return 1 + (c + 1) * Math.pow(x - 1, 3) + c * Math.pow(x - 1, 2); };
  const doux = (x) => { x = THREE.MathUtils.clamp(x, 0, 1); return x * x * (3 - 2 * x); };
  function animer(t) {
    const c = reduit ? 4 : t % CYCLE;
    const baisse = doux((c - 6.4) / 1.2);                         // à la fin du cycle, les colonnes redescendent un peu
    colonnes.forEach((m, i) => {
      const monte = rebond((c - i * 0.28) / 0.9);
      m.scale.y = Math.max(0.05, HAUTEURS[i] * (0.15 + 0.85 * monte) * (1 - 0.8 * baisse));
    });
  }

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
  const t0 = performance.now() - 3000;          // à l'arrivée, les colonnes sont déjà montées
  const boucle = () => {
    raf = 0;
    if (!visible || document.hidden) return;
    const t = (performance.now() - t0) / 1000;
    animer(t);
    groupe.rotation.y = Math.sin(t * 0.25) * 0.25;
    pivot.position.y = Math.sin(t * 0.8) * 0.06;
    pivot.rotation.x += ((0.28 - souris.y * 0.1) - pivot.rotation.x) * 0.05;
    pivot.rotation.y += ((-0.55 + souris.x * 0.2) - pivot.rotation.y) * 0.05;
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
