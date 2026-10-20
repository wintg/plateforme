/*
 * Confidentialité - l'illustration du bandeau : un cadenas fermé (vos données, gardées), qui tourne lentement sur
 * lui-même et flotte doucement. Rien d'autre. La souris l'incline un peu.
 */
import * as THREE from 'three';
import { RoundedBoxGeometry } from '/static/vendor/three/addons/geometries/RoundedBoxGeometry.js';

export function demarrerCadenas(canvas) {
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
  const matiere = (couleur, reflet, rugosite = 0.38) => new THREE.MeshPhysicalMaterial({
    color: couleur, roughness: rugosite, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(reflet),
  });
  const creme = matiere('#FFF3E4', '#FFD2A8');
  const anseMat = matiere('#E4D2BC', '#FFD2A8', 0.3);
  const orange = matiere('#E67A1E', '#FFB46B');
  const nuit = matiere('#2A211B', '#A84A08', 0.5);

  const cadenas = new THREE.Group();

  // Le corps : un bloc arrondi ; sur sa face, une pastille orange et le trou de serrure.
  const LARGEUR = 3.0, HAUTEUR = 2.5, EPAISSEUR = 1.15, HAUT_CORPS = 0.35;
  const corps = new THREE.Mesh(new RoundedBoxGeometry(LARGEUR, HAUTEUR, EPAISSEUR, 8, 0.38), creme);
  corps.position.y = HAUT_CORPS - HAUTEUR / 2;
  cadenas.add(corps);
  const face = EPAISSEUR / 2;
  const pastille = new THREE.Mesh(new THREE.CylinderGeometry(0.58, 0.58, 0.1, 48), orange);
  pastille.rotation.x = Math.PI / 2;
  pastille.position.set(0, corps.position.y, face + 0.03);
  cadenas.add(pastille);
  const trou = new THREE.Group();
  const rond = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.16, 0.06, 32), nuit);
  rond.rotation.x = Math.PI / 2;
  rond.position.y = 0.07;
  trou.add(rond);
  const fente = new THREE.Mesh(new RoundedBoxGeometry(0.14, 0.38, 0.06, 2, 0.05), nuit);
  fente.position.y = -0.13;
  trou.add(fente);
  trou.position.set(0, corps.position.y, face + 0.09);
  cadenas.add(trou);

  // L'anse : un seul tube en U (jambe gauche, arc, jambe droite) ; les jambes descendent dans le corps.
  const R = 0.85, BAS = -0.25, HAUT_JAMBES = 1.0;
  const trace = new THREE.CurvePath();
  trace.add(new THREE.LineCurve3(new THREE.Vector3(-R, BAS, 0), new THREE.Vector3(-R, HAUT_JAMBES, 0)));
  const arc = new THREE.EllipseCurve(0, HAUT_JAMBES, R, R, Math.PI, 0, true);
  trace.add(new THREE.CatmullRomCurve3(arc.getPoints(40).map((p) => new THREE.Vector3(p.x, p.y, 0))));
  trace.add(new THREE.LineCurve3(new THREE.Vector3(R, HAUT_JAMBES, 0), new THREE.Vector3(R, BAS, 0)));
  const anseGeo = new THREE.TubeGeometry(trace, 160, 0.21, 24, false);
  anseGeo.translate(R, 0, 0);            // la jambe gauche passe par l'origine : c'est la charnière
  const anse = new THREE.Mesh(anseGeo, anseMat);
  const charniere = new THREE.Group();
  charniere.position.set(-R, 0, 0);
  charniere.add(anse);
  cadenas.add(charniere);

  const pivot = new THREE.Group();
  pivot.rotation.set(0.12, 0, 0);
  pivot.add(cadenas);
  scene.add(pivot);

  function taille() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.position.z = w / h < 1 ? 14.5 : 11.5;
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
    const t = (performance.now() - t0) / 1000;
    cadenas.rotation.y = reduit ? 0.5 : t * 0.6;     // un tour complet toutes les dix secondes
    cadenas.position.y = Math.sin(t * 0.8) * 0.07;
    pivot.rotation.x += ((0.1 - souris.y * 0.1) - pivot.rotation.x) * 0.05;
    pivot.rotation.z += ((-souris.x * 0.08) - pivot.rotation.z) * 0.05;
    renderer.render(scene, camera);
    if (!reduit) raf = requestAnimationFrame(boucle);
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });
  boucle();
  return true;
}
