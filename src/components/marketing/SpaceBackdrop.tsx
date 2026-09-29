// Fond "vue de l'espace" : étoiles + planète avec atmosphère orange et lumières des villes.
// 100 % CSS (aucune image à télécharger) pour rester léger en 3G.

function random(seed: number) {
  let s = seed;
  return () => {
    s = (s * 16807) % 2147483647;
    return (s - 1) / 2147483646;
  };
}

const rand = random(2024);

const STARS = Array.from({ length: 110 }, () => ({
  top: rand() * 70,
  left: rand() * 100,
  size: rand() < 0.85 ? 1 : 2,
  delay: rand() * 4,
  twinkle: rand() < 0.35,
}));

// Villes : amas de points lumineux près du bord supérieur de la planète
const CITIES = Array.from({ length: 16 }, () => ({ x: 22 + rand() * 56, y: 1.2 + rand() * 7 }));
const LIGHTS = CITIES.flatMap((c) =>
  Array.from({ length: 6 + Math.floor(rand() * 10) }, () => ({
    x: c.x + (rand() - 0.5) * 3.2,
    y: c.y + (rand() - 0.5) * 1.6,
    size: rand() < 0.8 ? 2 : 3,
    bright: rand(),
  })),
).filter((p) => (p.x - 50) ** 2 + (p.y - 50) ** 2 < 48 ** 2);

export function SpaceBackdrop() {
  return (
    <div aria-hidden className="pointer-events-none absolute inset-0 overflow-hidden bg-night">
      {STARS.map((s, i) => (
        <span
          key={i}
          className={`absolute rounded-full bg-white ${s.twinkle ? "animate-twinkle" : "opacity-60"}`}
          style={{ top: `${s.top}%`, left: `${s.left}%`, width: s.size, height: s.size, animationDelay: `${s.delay}s` }}
        />
      ))}

      {/* Planète */}
      <div
        className="absolute left-1/2 top-[72%] aspect-square w-[260vw] -translate-x-1/2 rounded-full sm:top-[66%] sm:w-[190vw] lg:w-[150vw]"
        style={{
          background: "radial-gradient(circle at 50% 0%, #2a1a12 0%, #120c10 18%, #09080c 45%, #07060a 70%)",
          boxShadow:
            "inset 0 3px 0 rgba(255, 196, 140, 0.55), inset 0 30px 80px rgba(224, 121, 32, 0.22), 0 -4px 30px rgba(224, 121, 32, 0.55), 0 -40px 160px rgba(224, 121, 32, 0.28)",
        }}
      >
        {LIGHTS.map((l, i) => (
          <span
            key={i}
            className="absolute rounded-full"
            style={{
              left: `${l.x}%`,
              top: `${l.y}%`,
              width: l.size,
              height: l.size,
              background: l.bright > 0.7 ? "#ffe2b8" : "#ffab5a",
              opacity: 0.45 + l.bright * 0.55,
              boxShadow: `0 0 ${4 + l.size * 3}px rgba(255, 160, 70, 0.9)`,
            }}
          />
        ))}
      </div>

      {/* Voile pour la lisibilité du texte */}
      <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_40%,transparent_0%,rgba(7,6,10,0.35)_60%,rgba(7,6,10,0.85)_100%)]" />
    </div>
  );
}
