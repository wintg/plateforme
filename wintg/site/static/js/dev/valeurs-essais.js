/*
 * Nos valeurs - essais d'illustration (A, B, C). Cinq éléments, un par valeur, même matière que le nœud.
 * Les noms des valeurs sont portés par des curseurs (le motif de la bannière X), qui suivent les objets.
 */
import * as THREE from 'three';

const VALEURS = ['Famille', 'Collaboration', 'Ambition', 'Le client d’abord', 'Frugalité'];

function atelier(canvas, recul) {
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(32, 1, 0.1, 80);
  camera.position.set(0, 0, recul);
  scene.add(new THREE.HemisphereLight('#FFF8EF', '#A84A08', 1.4));
  const cle = new THREE.DirectionalLight('#FFFFFF', 2.2); cle.position.set(-4, 5, 6); scene.add(cle);
  const chaude = new THREE.DirectionalLight('#FFB46B', 1.4); chaude.position.set(5, -1, 3); scene.add(chaude);
  const lisere = new THREE.DirectionalLight('#A84A08', 2.0); lisere.position.set(2, 3, -6); scene.add(lisere);
  const w = canvas.clientWidth, h = canvas.clientHeight;
  renderer.setSize(w, h, false);
  camera.aspect = w / h;
  camera.updateProjectionMatrix();
  return { renderer, scene, camera };
}
const matiere = (c, r) => new THREE.MeshPhysicalMaterial({ color: c, roughness: 0.38, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3, sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(r) });
const creme = () => matiere('#FFF3E4', '#FFD2A8');
const orange = () => matiere('#E67A1E', '#FFB46B');

/** Les curseurs qui portent les noms des valeurs, accrochés à des points 3D. */
function etiquettes(canvas, points) {
  const parent = canvas.parentElement;
  return points.map((p, i) => {
    const s = document.createElement('span');
    s.className = `curseur curseur--${i % 2 ? 'blanc' : 'cacao'} curseur--droite`;
    s.style.cssText = '--a:0deg;--d:0ms;animation:none';
    s.innerHTML = `<svg viewBox="0 0 24 24"><path d="M2.5 1.8 21 9.2l-7.6 2.6-3.3 7.8z"/></svg><span>${VALEURS[i]}</span>`;
    parent.append(s);
    return { s, p };
  });
}
function placerEtiquettes(liste, camera, objet) {
  liste.forEach(({ s, p }) => {
    const v = p.clone().applyMatrix4(objet.matrixWorld).project(camera);
    s.style.setProperty('--x', `${(v.x + 1) * 50}%`);
    s.style.setProperty('--y', `${(1 - v.y) * 50}%`);
  });
}

/* A - Les cinq piliers : cinq colonnes qui montent, la plus haute en orange (l'ambition), posées sur un socle. */
export function piliers(canvas) {
  const { renderer, scene, camera } = atelier(canvas, 21);
  const g = new THREE.Group();
  const hauteurs = [1.6, 2.3, 3.4, 2.7, 1.9];
  const pts = [];
  hauteurs.forEach((h, i) => {
    const geo = new THREE.CylinderGeometry(0.42, 0.42, h, 64);
    const m = new THREE.Mesh(geo, i === 2 ? orange() : creme());
    const x = (i - 2) * 1.25;
    m.position.set(x, h / 2 - 1.6, (i % 2) * -0.4);
    g.add(m);
    // Un chapiteau arrondi sur chaque pilier.
    const tete = new THREE.Mesh(new THREE.SphereGeometry(0.42, 48, 32, 0, Math.PI * 2, 0, Math.PI / 2), i === 2 ? orange() : creme());
    tete.position.set(x, h - 1.6, (i % 2) * -0.4);
    g.add(tete);
    pts.push(new THREE.Vector3(x + 0.1, h - 1.25, (i % 2) * -0.4));
  });
  const socle = new THREE.Mesh(new THREE.BoxGeometry(7.2, 0.35, 2.2, 1, 1, 1), creme());
  socle.position.y = -1.78;
  g.add(socle);
  g.rotation.set(0.22, -0.45, 0);
  scene.add(g);
  const et = etiquettes(canvas, pts);
  const t0 = performance.now();
  (function boucle() {
    const t = (performance.now() - t0) / 1000;
    g.rotation.y = -0.45 + Math.sin(t * 0.3) * 0.25;
    g.updateMatrixWorld();
    renderer.render(scene, camera);
    placerEtiquettes(et, camera, g);
    requestAnimationFrame(boucle);
  })();
}

/* B - Le cercle des cinq : un collier fermé de cinq maillons enlacés (aucune valeur ne tient seule). */
export function cercle(canvas) {
  const { renderer, scene, camera } = atelier(canvas, 19);
  const g = new THREE.Group();
  const R = 0.9, TUBE = 0.22, ETIRE = 1.35;
  const geo = new THREE.TorusGeometry(R, TUBE, 48, 140);
  geo.scale(ETIRE, 1, 1);
  const pas = 2 * (R * ETIRE - TUBE) - 0.08;
  const rayon = (pas * 5) / (2 * Math.PI);
  const X = new THREE.Vector3(1, 0, 0);
  const quart = new THREE.Quaternion().setFromAxisAngle(X, Math.PI / 2);
  const pts = [];
  for (let i = 0; i < 5; i++) {
    const a = (i / 5) * Math.PI * 2 + Math.PI / 2;
    const m = new THREE.Mesh(geo, i === 0 ? orange() : creme());
    m.position.set(Math.cos(a) * rayon, Math.sin(a) * rayon, 0);
    const q = new THREE.Quaternion().setFromUnitVectors(X, new THREE.Vector3(-Math.sin(a), Math.cos(a), 0));
    if (i % 2) q.multiply(quart);
    m.quaternion.copy(q);
    g.add(m);
    pts.push(new THREE.Vector3(Math.cos(a) * (rayon + 1.3), Math.sin(a) * (rayon + 1.3), 0));
  }
  g.rotation.set(0.55, -0.35, 0);
  scene.add(g);
  const et = etiquettes(canvas, pts);
  const t0 = performance.now();
  (function boucle() {
    const t = (performance.now() - t0) / 1000;
    g.rotation.z = t * 0.12;
    g.rotation.y = -0.35 + Math.sin(t * 0.4) * 0.15;
    g.updateMatrixWorld();
    renderer.render(scene, camera);
    placerEtiquettes(et, camera, g);
    requestAnimationFrame(boucle);
  })();
}

/* C - La fleur : cinq pétales autour d'un cœur orange, qui s'ouvrent et respirent doucement. */
export function fleur(canvas) {
  const { renderer, scene, camera } = atelier(canvas, 18);
  const g = new THREE.Group();
  const petale = new THREE.SphereGeometry(1, 64, 48);
  petale.scale(0.62, 1.3, 0.3);
  petale.translate(0, 1.35, 0);
  const pts = [], petales = [];
  for (let i = 0; i < 5; i++) {
    const pivot = new THREE.Group();
    pivot.rotation.z = (i / 5) * Math.PI * 2;
    const m = new THREE.Mesh(petale, creme());
    m.rotation.x = 0.5;
    pivot.add(m);
    g.add(pivot);
    petales.push(m);
    const a = (i / 5) * Math.PI * 2 + Math.PI / 2;
    pts.push(new THREE.Vector3(Math.cos(a) * 2.3, Math.sin(a) * 2.3, 0.6));
  }
  const coeur = new THREE.Mesh(new THREE.SphereGeometry(0.75, 64, 48), orange());
  coeur.position.z = 0.4;
  g.add(coeur);
  g.rotation.set(0.35, -0.35, 0);
  scene.add(g);
  const et = etiquettes(canvas, pts);
  const t0 = performance.now();
  (function boucle() {
    const t = (performance.now() - t0) / 1000;
    petales.forEach((m, i) => { m.rotation.x = 0.45 + Math.sin(t * 0.8 + i * 0.6) * 0.12; });
    g.rotation.z = t * 0.1;
    g.updateMatrixWorld();
    renderer.render(scene, camera);
    placerEtiquettes(et, camera, g);
    requestAnimationFrame(boucle);
  })();
}
