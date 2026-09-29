import Link from "next/link";

export default function NotFound() {
  return (
    <div className="grid min-h-screen place-items-center px-4 text-center">
      <div>
        <p className="text-6xl font-extrabold text-brand-600">404</p>
        <h1 className="mt-2 text-2xl font-bold">Page introuvable</h1>
        <p className="mt-2 text-stone-600">Cette page n&apos;existe pas ou a été déplacée.</p>
        <Link href="/" className="btn btn-primary mt-6">
          Retour à l&apos;accueil
        </Link>
      </div>
    </div>
  );
}
