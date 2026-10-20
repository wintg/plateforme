/*
 * Le compte Wintg - l'illustration du bandeau : une carte de profil qui se crée sous nos yeux.
 * La carte apparaît, puis la photo, puis les lignes d'informations une à une, et enfin le sceau orange
 * « vérifié » qui se pose dans le coin. Elle reste un moment, puis tout recommence. La carte flotte,
 * et la souris l'incline. Même matière et même lumière que les autres illustrations du site.
 */
import * as THREE from 'three';
import { RoundedBoxGeometry } from '/static/vendor/three/addons/geometries/RoundedBoxGeometry.js';

export function demarrerProfil(canvas) {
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
  const cle = new THREE.DirectionalLight('#FFFFFF', 2.2); cle.position.set(-4, 5, 6); scene.add(cle);
  const chaude = new THREE.DirectionalLight('#FFB46B', 1.4); chaude.position.set(5, -1, 3); scene.add(chaude);
  const lisere = new THREE.DirectionalLight('#A84A08', 2.0); lisere.position.set(2, 3, -6); scene.add(lisere);

  const matiere = (couleur, reflet, rugosite = 0.38) => new THREE.MeshPhysicalMaterial({
    color: couleur, roughness: rugosite, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(reflet),
  });
  const creme = matiere('#FFF3E4', '#FFD2A8');
  const orange = matiere('#E67A1E', '#FFB46B');
  const cacao = matiere('#3A1C0A', '#A84A08', 0.5);
  const argile = matiere('#E9D9C6', '#FFD2A8');

  const carte = new THREE.Group();
  const pivot = new THREE.Group();
  pivot.rotation.set(0.12, -0.38, 0.04);
  pivot.add(carte);
  scene.add(pivot);

  // La carte : une plaque arrondie, crème.
  const plaque = new THREE.Mesh(new RoundedBoxGeometry(5.2, 3.3, 0.28, 6, 0.32), creme);
  carte.add(plaque);

  // La photo : un disque orange avec la silhouette (tête et épaules) en cacao.
  const photo = new THREE.Group();
  photo.position.set(-1.55, 0.35, 0.16);
  const disque = new THREE.Mesh(new THREE.CylinderGeometry(0.82, 0.82, 0.16, 64), orange);
  disque.rotation.x = Math.PI / 2;
  photo.add(disque);
  const tete = new THREE.Mesh(new THREE.SphereGeometry(0.27, 40, 24), cacao);
  tete.position.set(0, 0.2, 0.12);
  tete.scale.z = 0.5;
  photo.add(tete);
  const epaules = new THREE.Mesh(new THREE.SphereGeometry(0.46, 40, 24, 0, Math.PI * 2, 0, Math.PI / 2), cacao);
  epaules.position.set(0, -0.48, 0.1);
  epaules.scale.set(1, 0.7, 0.35);
  photo.add(epaules);
  carte.add(photo);

  // Les lignes d'informations : des barres arrondies (nom, adresse, type de compte).
  const ligne = (longueur, epaisseur, mat) => {
    const m = new THREE.Mesh(new THREE.CapsuleGeometry(epaisseur, longueur, 8, 24), mat);
    m.rotation.z = Math.PI / 2;
    return m;
  };
  const lignes = [
    [ligne(1.9, 0.13, cacao), -0.05, 0.75],
    [ligne(1.4, 0.09, argile), -0.3, 0.3],
    [ligne(1.7, 0.09, argile), -0.15, -0.05],
  ].map(([m, x, y]) => {
    const g = new THREE.Group();
    g.position.set(0.85 + x, y, 0.18);
    g.add(m);
    carte.add(g);
    return g;
  });
  // La pastille du type de compte, en bas.
  const pastille = new THREE.Group();
  pastille.position.set(0.55, -0.8, 0.18);
  pastille.add(ligne(0.75, 0.17, orange));
  carte.add(pastille);

  // Le sceau « vérifié » : un disque orange avec une coche crème, posé en relief dans le coin.
  const sceau = new THREE.Group();
  sceau.position.set(2.2, 1.25, 0.38);
  const rond = new THREE.Mesh(new THREE.CylinderGeometry(0.58, 0.58, 0.2, 64), orange);
  rond.rotation.x = Math.PI / 2;
  sceau.add(rond);
  const coche = new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3([
    new THREE.Vector3(-0.26, 0.0, 0), new THREE.Vector3(-0.08, -0.18, 0), new THREE.Vector3(0.28, 0.2, 0),
  ], false, 'catmullrom', 0.05), 40, 0.075, 16), creme);
  coche.position.z = 0.12;
  sceau.add(coche);
  carte.add(sceau);

  // La chorégraphie (en secondes) : chaque élément arrive à son tour, puis tout repart.
  const CYCLE = 9;
  const doux = (x) => { x = THREE.MathUtils.clamp(x, 0, 1); return 1 - Math.pow(1 - x, 3); };
  const rebond = (x) => { x = THREE.MathUtils.clamp(x, 0, 1); const c = 1.7; return 1 + (c + 1) * Math.pow(x - 1, 3) + c * Math.pow(x - 1, 2); };
  function animer(t) {
    const c = reduit ? 6 : t % CYCLE;
    const sortie = c > CYCLE - 0.8 ? doux((c - (CYCLE - 0.8)) / 0.8) : 0;      // tout s'efface à la fin du cycle
    const plaqueE = doux(c / 0.7) * (1 - sortie);
    plaque.scale.setScalar(0.85 + 0.15 * plaqueE);
    plaque.material.opacity = plaqueE; plaque.material.transparent = plaqueE < 1;
    const p = rebond((c - 0.6) / 0.6) * (1 - sortie);
    photo.scale.setScalar(Math.max(0.0001, p));
    lignes.forEach((g, i) => { const e = doux((c - 1.3 - i * 0.35) / 0.5) * (1 - sortie); g.scale.set(Math.max(0.0001, e), Math.max(0.0001, e), 1); });
    const pe = rebond((c - 2.5) / 0.5) * (1 - sortie);
    pastille.scale.setScalar(Math.max(0.0001, pe));
    const s = rebond((c - 3.2) / 0.55) * (1 - sortie);
    sceau.scale.setScalar(Math.max(0.0001, s));
    sceau.rotation.z = (1 - doux((c - 3.2) / 0.8)) * -1.2;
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
  // On commence au milieu du cycle : la carte est déjà là à l'arrivée, puis elle se recrée sous les yeux.
  const t0 = performance.now() - 5000;
  const boucle = () => {
    raf = 0;
    if (!visible || document.hidden) return;
    const t = (performance.now() - t0) / 1000;
    animer(t);
    carte.position.y = Math.sin(t * 0.8) * 0.08;
    carte.rotation.y = Math.sin(t * 0.35) * 0.12;
    pivot.rotation.x += ((0.12 - souris.y * 0.12) - pivot.rotation.x) * 0.05;
    pivot.rotation.y += ((-0.38 + souris.x * 0.2) - pivot.rotation.y) * 0.05;
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
