// Bandeau défilant (s'arrête si l'utilisateur a désactivé les animations)
export function Marquee({ items }: { items: string[] }) {
  const row = [...items, ...items];
  return (
    <div className="relative overflow-hidden [mask-image:linear-gradient(90deg,transparent,#000_12%,#000_88%,transparent)]">
      <ul className="flex w-max animate-marquee items-center gap-12 motion-reduce:animate-none">
        {row.map((item, i) => (
          <li key={i} aria-hidden={i >= items.length} className="whitespace-nowrap text-2xl text-brand-500/80 sm:text-3xl">
            {item}
          </li>
        ))}
      </ul>
    </div>
  );
}
