/*
 * La sculpture du bandeau : un nœud en Blanc Wintg, qui tourne lentement sur
 * l'orange. Il évoque le W du logo, « qui s'écrit d'un seul geste et se noue
 * en son centre » (charte) - sans retoucher le logo lui-même.
 */
import * as THREE from 'three';

export function demarrerSculpture(canvas) {
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(32, 1, 0.1, 50);
  camera.position.set(0, 0, 9);

  // Le nœud : un ruban épais, mat et doux (pas de plastique brillant).
  const geo = new THREE.TorusKnotGeometry(1.35, 0.42, 360, 64, 2, 3);
  const mat = new THREE.MeshPhysicalMaterial({
    color: '#FFF3E4', roughness: 0.38, metalness: 0, clearcoat: 0.6, clearcoatRoughness: 0.3,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color('#FFD2A8'),
  });
  const noeud = new THREE.Mesh(geo, mat);
  const pivot = new THREE.Group();
  pivot.rotation.set(0.35, -0.4, 0.15);
  pivot.add(noeud);
  scene.add(pivot);

  // Lumière d'atelier : une douce venue de haut à gauche, une chaude de côté, un liseré orange profond.
  scene.add(new THREE.HemisphereLight('#FFF8EF', '#A84A08', 1.4));
  const cle = new THREE.DirectionalLight('#FFFFFF', 2.2); cle.position.set(-4, 5, 6); scene.add(cle);
  const chaude = new THREE.DirectionalLight('#FFB46B', 1.4); chaude.position.set(5, -1, 3); scene.add(chaude);
  const lisere = new THREE.DirectionalLight('#A84A08', 2.0); lisere.position.set(2, 3, -6); scene.add(lisere);

  function taille() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    // Le nœud garde sa taille apparente, quel que soit le cadre.
    camera.position.z = w / h < 1 ? 15 : 12.5;
    camera.updateProjectionMatrix();
  }
  new ResizeObserver(taille).observe(canvas);
  taille();

  // La souris incline légèrement le nœud.
  const souris = { x: 0, y: 0 };
  addEventListener('pointermove', (e) => {
    souris.x = (e.clientX / innerWidth) * 2 - 1;
    souris.y = (e.clientY / innerHeight) * 2 - 1;
  }, { passive: true });

  // On ne dessine que si le bandeau est visible et l'onglet ouvert.
  let visible = true, raf = 0, t0 = performance.now();
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible && !raf) boucle(); }).observe(canvas);
  document.addEventListener('visibilitychange', () => { if (!document.hidden && visible && !raf) boucle(); });

  function boucle() {
    raf = 0;
    if (!visible || document.hidden) return;
    const t = (performance.now() - t0) / 1000;
    noeud.rotation.y = t * 0.22;
    noeud.rotation.x = Math.sin(t * 0.3) * 0.12;
    pivot.position.y = Math.sin(t * 0.8) * 0.06;
    pivot.rotation.x += ((0.35 - souris.y * 0.12) - pivot.rotation.x) * 0.04;
    pivot.rotation.y += ((-0.4 + souris.x * 0.18) - pivot.rotation.y) * 0.04;
    renderer.render(scene, camera);
    raf = requestAnimationFrame(boucle);
  }
  boucle();
  return true;
}
