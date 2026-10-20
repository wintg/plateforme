/*
 * Mentions légales - l'illustration du bandeau : une balance (le droit, l'équilibre). Un pied, un fléau qui oscille
 * doucement, deux plateaux suspendus qui restent à l'horizontale ; sur l'un, un petit bloc orange (le symbole de
 * Wintg), sur l'autre une feuille pliée (la règle). La souris incline l'ensemble.
 */
import * as THREE from 'three';
import { RoundedBoxGeometry } from '/static/vendor/three/addons/geometries/RoundedBoxGeometry.js';

export function demarrerBalance(canvas) {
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
  const argile = matiere('#E9D9C6', '#FFD2A8');
  const orange = matiere('#E67A1E', '#FFB46B');

  const balance = new THREE.Group();
  // Le pied et la colonne.
  const socle = new THREE.Mesh(new THREE.CylinderGeometry(1.3, 1.5, 0.3, 64), argile);
  socle.position.y = -2.6;
  balance.add(socle);
  const colonne = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.2, 4.2, 32), creme);
  colonne.position.y = -0.45;
  balance.add(colonne);
  const tete = new THREE.Mesh(new THREE.SphereGeometry(0.3, 32, 20), orange);
  tete.position.y = 1.75;
  balance.add(tete);

  // Le fléau qui oscille, et les deux plateaux suspendus (ils restent horizontaux).
  const fleau = new THREE.Group();
  fleau.position.y = 1.55;
  const barre = new THREE.Mesh(new RoundedBoxGeometry(5.2, 0.2, 0.24, 4, 0.1), creme);
  fleau.add(barre);
  balance.add(fleau);
  const plateaux = [-2.4, 2.4].map((x, i) => {
    const g = new THREE.Group();
    // Trois fils et le plateau.
    for (let k = 0; k < 3; k++) {
      const a = (k / 3) * Math.PI * 2;
      const fil = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 1.9, 8), argile);
      fil.position.set(Math.cos(a) * 0.45, -0.95, Math.sin(a) * 0.45);
      fil.rotation.z = Math.cos(a) * 0.23;
      fil.rotation.x = -Math.sin(a) * 0.23;
      g.add(fil);
    }
    const plat = new THREE.Mesh(new THREE.CylinderGeometry(1.0, 0.8, 0.16, 48), creme);
    plat.position.y = -1.9;
    g.add(plat);
    if (i === 0) {
      const bloc = new THREE.Mesh(new RoundedBoxGeometry(0.6, 0.6, 0.6, 4, 0.14), orange);
      bloc.position.y = -1.5;
      bloc.rotation.y = 0.5;
      g.add(bloc);
    } else {
      const feuille = new THREE.Mesh(new RoundedBoxGeometry(0.85, 0.1, 0.65, 2, 0.04), argile);
      feuille.position.y = -1.76;
      feuille.rotation.y = -0.3;
      g.add(feuille);
      const feuille2 = new THREE.Mesh(new RoundedBoxGeometry(0.85, 0.1, 0.65, 2, 0.04), creme);
      feuille2.position.y = -1.66;
      feuille2.rotation.y = 0.1;
      g.add(feuille2);
    }
    balance.add(g);
    return { g, x };
  });

  const pivot = new THREE.Group();
  pivot.rotation.set(0.12, -0.35, 0);
  pivot.position.y = -0.2;
  pivot.add(balance);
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
    const t = reduit ? 0 : (performance.now() - t0) / 1000;
    // Le fléau oscille et s'amortit vers l'équilibre, puis repart (cycle de 7 s).
    const c = t % 7;
    const angle = Math.sin(c * 2.2) * 0.16 * Math.exp(-c * 0.45);
    fleau.rotation.z = angle;
    plateaux.forEach(({ g, x }) => g.position.set(Math.cos(angle) * x, 1.55 + Math.sin(angle) * x, 0));
    balance.rotation.y = Math.sin(t * 0.25) * 0.25;
    pivot.rotation.x += ((0.12 - souris.y * 0.1) - pivot.rotation.x) * 0.05;
    pivot.rotation.y += ((-0.35 + souris.x * 0.2) - pivot.rotation.y) * 0.05;
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
