import Link from "next/link";
import { Logo } from "@/components/Logo";
import { getCurrentUser } from "@/lib/auth";
import { COUNTRIES } from "@/lib/countries";
import { CREDIT_PACKS } from "@/lib/credits";
import { env } from "@/lib/env";
import { formatCredits, formatXof } from "@/lib/format";

const EXAMPLES = [
  "Un site pour mon maquis à Lomé avec le menu, les prix en FCFA et un bouton WhatsApp",
  "Une boutique de pagnes wax à Cotonou avec galerie photos et commande par WhatsApp",
  "Le site de mon salon de coiffure à Abidjan avec les tarifs et la prise de rendez-vous",
  "Une page pour mon école privée à Ouagadougou : inscriptions, programmes, contacts",
  "Le portfolio de mon studio photo à Dakar avec mes prestations de mariage",
];

const STEPS = [
  {
    title: "Décris ton activité",
    text: "En français, avec tes mots : ton métier, ta ville, ce que tu veux montrer à tes clients.",
  },
  {
    title: "L'IA crée ton site",
    text: "En moins de deux minutes, Lètou génère un site moderne, adapté au mobile, prêt à partager.",
  },
  {
    title: "Ajuste et publie",
    text: "Demande des modifications (« mets du vert », « ajoute mes horaires »), puis publie en un clic.",
  },
];

export default async function Home() {
  const user = await getCurrentUser();

  return (
    <div className="overflow-x-hidden">
      <header className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
        <Logo />
        <nav className="flex items-center gap-2">
          {user ? (
            <Link href="/tableau-de-bord" className="btn btn-primary">
              Mes sites
            </Link>
          ) : (
            <>
              <Link href="/connexion" className="btn btn-ghost hidden sm:inline-flex">
                Connexion
              </Link>
              <Link href="/inscription" className="btn btn-primary">
                Commencer
              </Link>
            </>
          )}
        </nav>
      </header>

      <main>
        {/* Hero */}
        <section className="relative mx-auto max-w-6xl px-4 pb-16 pt-12 text-center sm:pt-20">
          <div className="pointer-events-none absolute inset-x-0 -top-20 -z-10 mx-auto h-80 max-w-3xl rounded-full bg-brand-200/50 blur-3xl" />
          <p className="mx-auto mb-5 inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-semibold text-stone-600 ring-1 ring-stone-200">
            {Object.values(COUNTRIES).map((c) => (
              <span key={c.name} title={c.name}>
                {c.flag}
              </span>
            ))}
            <span>Fait pour l&apos;Afrique de l&apos;Ouest</span>
          </p>
          <h1 className="mx-auto max-w-3xl text-4xl font-extrabold leading-tight tracking-tight sm:text-6xl">
            Ton site web, créé par l&apos;IA <span className="text-brand-600">en quelques minutes</span>
          </h1>
          <p className="mx-auto mt-5 max-w-2xl text-lg text-stone-600">
            Décris ton activité, Lètou s&apos;occupe du reste. Pas besoin de savoir coder, pas besoin de
            développeur. Tu paies en FCFA, par mobile money.
          </p>
          <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <Link href={user ? "/tableau-de-bord" : "/inscription"} className="btn btn-primary px-6 py-3 text-base">
              Créer mon site gratuitement
            </Link>
            <span className="text-sm text-stone-500">
              {formatCredits(env.signupBonusCredits)} crédits offerts à l&apos;inscription
            </span>
          </div>

          <div className="mx-auto mt-12 max-w-3xl text-left">
            <p className="mb-3 text-center text-sm font-semibold text-stone-500">Exemples de demandes</p>
            <ul className="grid gap-2 sm:grid-cols-2">
              {EXAMPLES.map((ex) => (
                <li key={ex} className="card px-4 py-3 text-sm text-stone-700">
                  « {ex} »
                </li>
              ))}
            </ul>
          </div>
        </section>

        {/* Étapes */}
        <section className="border-y border-stone-200 bg-white py-16">
          <div className="mx-auto max-w-6xl px-4">
            <h2 className="text-center text-3xl font-extrabold tracking-tight">Comment ça marche ?</h2>
            <div className="mt-10 grid gap-6 md:grid-cols-3">
              {STEPS.map((step, i) => (
                <div key={step.title} className="rounded-2xl bg-brand-50 p-6">
                  <span className="grid h-10 w-10 place-items-center rounded-xl bg-brand-600 text-lg font-bold text-white">
                    {i + 1}
                  </span>
                  <h3 className="mt-4 text-lg font-bold">{step.title}</h3>
                  <p className="mt-2 text-stone-600">{step.text}</p>
                </div>
              ))}
            </div>
          </div>
        </section>

        {/* Tarifs */}
        <section className="mx-auto max-w-6xl px-4 py-16" id="tarifs">
          <h2 className="text-center text-3xl font-extrabold tracking-tight">Des prix en FCFA, sans abonnement</h2>
          <p className="mx-auto mt-3 max-w-2xl text-center text-stone-600">
            Tu achètes des crédits quand tu en as besoin, par Flooz, T-Money, MTN MoMo, Orange Money, Wave
            ou carte bancaire. Une génération coûte entre ~30 et ~400 crédits selon le modèle d&apos;IA choisi.
          </p>
          <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {CREDIT_PACKS.map((pack) => (
              <div
                key={pack.id}
                className={`card flex flex-col p-6 ${pack.highlight ? "ring-2 ring-brand-500" : ""}`}
              >
                {pack.highlight && (
                  <span className="mb-2 self-start rounded-full bg-brand-600 px-2.5 py-0.5 text-xs font-bold text-white">
                    Populaire
                  </span>
                )}
                <h3 className="text-lg font-bold">{pack.name}</h3>
                <p className="mt-2 text-3xl font-extrabold">{formatXof(pack.priceXof)}</p>
                <p className="mt-1 text-sm text-stone-600">{formatCredits(pack.credits)} crédits</p>
                {pack.credits > pack.priceXof && (
                  <p className="mt-1 text-sm font-semibold text-emerald-600">
                    +{Math.round(((pack.credits - pack.priceXof) / pack.priceXof) * 100)}% offerts
                  </p>
                )}
              </div>
            ))}
          </div>
        </section>

        {/* CTA */}
        <section className="px-4 pb-20">
          <div className="mx-auto max-w-4xl rounded-3xl bg-ink px-6 py-12 text-center text-white">
            <h2 className="text-3xl font-extrabold">Prêt à mettre ton activité en ligne ?</h2>
            <p className="mt-3 text-stone-300">Ton premier site est à une phrase de toi.</p>
            <Link href={user ? "/tableau-de-bord" : "/inscription"} className="btn btn-primary mt-6 px-6 py-3 text-base">
              Je me lance
            </Link>
          </div>
        </section>
      </main>

      <footer className="border-t border-stone-200 py-8 text-center text-sm text-stone-500">
        <p>
          © {new Date().getFullYear()} Lètou · Disponible au{" "}
          {Object.values(COUNTRIES)
            .map((c) => c.name)
            .join(", ")}
        </p>
      </footer>
    </div>
  );
}
