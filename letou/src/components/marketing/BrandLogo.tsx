import Image from "next/image";
import Link from "next/link";

/** Logo officiel Lètou (version orange sur fond transparent) */
export function BrandLogo({ height = 34, href = "/" }: { height?: number; href?: string }) {
  const width = Math.round((height * 634) / 239);
  return (
    <Link href={href} aria-label="Lètou, accueil" className="inline-flex shrink-0 items-center">
      <Image src="/brand/letou-logo.png" alt="Lètou" width={width} height={height} priority />
    </Link>
  );
}
