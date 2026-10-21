import type { Country } from "@prisma/client";

// Drapeaux en SVG : les emojis drapeaux ne s'affichent pas sur Windows.
const STAR = "M5 0l1.18 3.62H10L6.91 5.86 8.09 9.5 5 7.26 1.91 9.5 3.09 5.86 0 3.62h3.82z";

function Star({ x, y, size, fill }: { x: number; y: number; size: number; fill: string }) {
  const s = size / 10;
  return <path d={STAR} fill={fill} transform={`translate(${x - size / 2} ${y - size / 2}) scale(${s})`} />;
}

const FLAGS: Record<Country, React.ReactNode> = {
  TG: (
    <>
      {[0, 1, 2, 3, 4].map((i) => (
        <rect key={i} y={i * 4} width="30" height="4" fill={i % 2 === 0 ? "#006A4E" : "#FFCE00"} />
      ))}
      <rect width="12" height="12" fill="#D21034" />
      <Star x={6} y={6} size={7} fill="#fff" />
    </>
  ),
  BJ: (
    <>
      <rect width="12" height="20" fill="#008751" />
      <rect x="12" width="18" height="10" fill="#FCD116" />
      <rect x="12" y="10" width="18" height="10" fill="#E8112D" />
    </>
  ),
  BF: (
    <>
      <rect width="30" height="10" fill="#EF2B2D" />
      <rect y="10" width="30" height="10" fill="#009E49" />
      <Star x={15} y={10} size={7} fill="#FCD116" />
    </>
  ),
  SN: (
    <>
      <rect width="10" height="20" fill="#00853F" />
      <rect x="10" width="10" height="20" fill="#FDEF42" />
      <rect x="20" width="10" height="20" fill="#E31B23" />
      <Star x={15} y={10} size={6.5} fill="#00853F" />
    </>
  ),
  CI: (
    <>
      <rect width="10" height="20" fill="#F77F00" />
      <rect x="10" width="10" height="20" fill="#fff" />
      <rect x="20" width="10" height="20" fill="#009E60" />
    </>
  ),
};

export function Flag({ country, className = "h-3.5 w-5" }: { country: Country; className?: string }) {
  return (
    <svg viewBox="0 0 30 20" className={`inline-block shrink-0 overflow-hidden rounded-[0.1875rem] ${className}`} aria-hidden>
      {FLAGS[country]}
    </svg>
  );
}

/** Drapeau dans une pastille ronde (centré, recadré pour remplir le cercle) */
export function RoundFlag({ country, className = "h-7 w-7" }: { country: Country; className?: string }) {
  return (
    <svg
      viewBox="0 0 30 20"
      preserveAspectRatio="xMidYMid slice"
      className={`inline-block shrink-0 rounded-full ${className}`}
      aria-hidden
    >
      {FLAGS[country]}
    </svg>
  );
}
