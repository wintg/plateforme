import Link from "next/link";
import { ProductMock } from "@/components/marketing/ProductMock";
import { SiteFooter } from "@/components/marketing/SiteFooter";
import { SiteNav } from "@/components/marketing/SiteNav";
import { SpaceBackdrop } from "@/components/marketing/SpaceBackdrop";
import { getCurrentUser } from "@/lib/auth";
import { Flag } from "@/components/Flag";
import { COUNTRIES, COUNTRY_CODES } from "@/lib/countries";
import { CREDIT_PACKS } from "@/lib/credits";
import { env } from "@/lib/env";
import { formatCredits, formatXof } from "@/lib/format";

const STEPS = [
  {
    title: "Décris ton activité",
    text: "En français, avec tes mots : ton métier, ta ville, tes prix, ton numéro WhatsApp. Une phrase suffit pour commencer.",
  },
  {
    title: "Regarde ton site se construire",
    text: "L'IA écrit ton site en direct, sous tes yeux. En une à deux minutes, il est prêt, beau et adapté au téléphone.",
  },
  {
    title: "Ajuste, puis publie",
    text: "« Mets du vert », « ajoute mes horaires »... Tu discutes, le site s'adapte. Un clic et il est en ligne.",
  },
];

const EXAMPLES = [
  { title: "Restaurant & maquis", text: "Menu en FCFA, horaires, livraison et commande WhatsApp.", tone: "from-[#7a2e0e] to-[#e07920]" },
  { title: "Boutique de mode", text: "Galerie de pagnes et tenues, prix, commande en un message.", tone: "from-[#3b1d4a] to-[#c0508a]" },
  { title: "Salon de coiffure", text: "Prestations, tarifs, photos et prise de rendez-vous.", tone: "from-[#0f3b3a] to-[#2a9d8f]" },
  { title: "École & formation", text: "Programmes, inscriptions, actualités et contacts.", tone: "from-[#14284b] to-[#3a6fd8]" },
  { title: "Église & association", text: "Horaires des cultes, événements, dons et contacts.", tone: "from-[#3d2a10] to-[#c89b3c]" },
  { title: "Portfolio & CV", text: "Tes réalisations, ton parcours et un moyen de te contacter.", tone: "from-[#1f1f1f] to-[#6b6b6b]" },
];

const FEATURES = [
  { title: "Paiement en FCFA", text: "Flooz, T-Money, MTN MoMo, Orange Money, Wave ou carte. Sans abonnement." },
  { title: "Tout en français", text: "L'interface, les sites générés et le support. Pas besoin de parler anglais." },
  { title: "Pensé pour le mobile", text: "Des sites légers et rapides, même en 3G, parfaits sur smartphone." },
  { title: "WhatsApp intégré", text: "Tes clients te contactent ou commandent en un clic, là où ils sont déjà." },
  { title: "Les meilleures IA", text: "Claude, GPT et Gemini : choisis le modèle selon ton budget et ton besoin." },
  { title: "Publié en un clic", text: "Ton site reçoit son lien public immédiatement. Tu peux aussi télécharger le code." },
];

const FAQ = [
  {
    q: "Faut-il savoir coder ?",
    a: "Non. Tu décris ce que tu veux en français, comme si tu parlais à un graphiste. Lètou s'occupe de tout le reste.",
  },
  {
    q: "Comment je paie ?",
    a: "Tu achètes des crédits quand tu en as besoin, par mobile money ou carte bancaire, en FCFA. Pas d'abonnement, pas de mauvaise surprise.",
  },
  {
    q: "Combien coûte un site ?",
    a: `Une génération coûte entre quelques dizaines et quelques centaines de crédits selon le modèle d'IA choisi (1 crédit = 1 FCFA). Tu reçois ${formatCredits(env.signupBonusCredits)} crédits offerts à l'inscription pour essayer.`,
  },
  {
    q: "Le site m'appartient-il ?",
    a: "Oui. Tu peux télécharger le code de ton site à tout moment et l'héberger où tu veux.",
  },
  {
    q: "Dans quels pays Lètou est-il disponible ?",
    a: `Pour le lancement : ${Object.values(COUNTRIES)
      .map((c) => c.name)
      .join(", ")}. D'autres pays suivront.`,
  },
  {
    q: "Et si le résultat ne me plaît pas ?",
    a: "Demande simplement une modification dans la discussion, ou reviens à une version précédente en un clic. Chaque version est conservée.",
  },
];

function SectionTitle({ kicker, title, text }: { kicker: string; title: React.ReactNode; text?: string }) {
  return (
    <div className="mx-auto max-w-2xl text-center">
      <p className="text-sm font-semibold uppercase tracking-[0.2em] text-brand-400">{kicker}</p>
      <h2 className="mt-3 font-display text-4xl leading-tight text-white sm:text-5xl">{title}</h2>
      {text && <p className="mt-4 text-lg text-white/60">{text}</p>}
    </div>
  );
}

export default async function Home() {
  const user = await getCurrentUser();
  const startHref = user ? "/tableau-de-bord" : "/inscription";

  return (
    <div className="bg-night text-white">
      {/* ---------- Hero ---------- */}
      <section className="relative isolate flex min-h-[100svh] flex-col overflow-hidden">
        <SpaceBackdrop />
        <SiteNav loggedIn={Boolean(user)} />

        <div className="relative z-10 mx-auto flex w-full max-w-5xl flex-1 flex-col items-center justify-center px-4 pb-24 pt-32 text-center sm:px-6">
          <p className="animate-rise inline-flex items-center gap-3 rounded-full border border-white/15 bg-white/[0.06] py-1.5 pl-1.5 pr-4 text-sm text-white/85 backdrop-blur-md">
            <span className="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-night">Nouveau</span>
            <span className="sm:hidden">Lancement dans 5 pays</span>
            <span className="hidden sm:inline">Lancement au Togo, Bénin, Burkina, Sénégal et Côte d&apos;Ivoire</span>
          </p>

          <h1 className="animate-rise mt-8 font-display text-[3.2rem] leading-[0.95] tracking-tight [animation-delay:120ms] sm:text-7xl lg:text-[6.5rem]">
            Une simple phrase.
            <br />
            <span className="italic text-brand-300">Ton site en ligne.</span>
          </h1>

          <p className="animate-rise mx-auto mt-7 max-w-2xl text-lg leading-relaxed text-white/70 [animation-delay:240ms] sm:text-xl">
            Décris ton activité. Regarde ton site se construire en direct. Publie-le quand il te plaît, sans écrire une
            seule ligne de code.
          </p>

          <div className="animate-rise mt-10 flex flex-col items-center gap-4 [animation-delay:360ms] sm:flex-row sm:gap-8">
            <Link
              href={startHref}
              className="group inline-flex items-center gap-3 rounded-full border border-white/15 bg-white/10 px-7 py-3.5 text-base font-semibold backdrop-blur-md transition hover:border-brand-400/60 hover:bg-brand-500"
            >
              Créer mon site
              <svg viewBox="0 0 24 24" className="h-5 w-5 transition group-hover:translate-x-0.5" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
            </Link>
            <Link href="/#comment" className="group inline-flex items-center gap-2.5 text-base font-semibold text-white/85 hover:text-white">
              Voir comment ça marche
              <svg viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M8 5l11 7-11 7V5z" strokeLinejoin="round" />
              </svg>
            </Link>
          </div>

          <p className="animate-rise mt-6 text-sm text-white/45 [animation-delay:480ms]">
            {formatCredits(env.signupBonusCredits)} crédits offerts à l&apos;inscription · Sans carte bancaire
          </p>
        </div>

        {/* Bandeau des pays */}
        <div className="relative z-10 pb-8">
          <ul className="mx-auto flex max-w-4xl flex-wrap items-center justify-center gap-x-6 gap-y-3 px-4 text-sm text-white/55">
            {COUNTRY_CODES.map((code) => (
              <li key={code} className="inline-flex items-center gap-2">
                <Flag country={code} className="h-4 w-6" />
                {COUNTRIES[code].name}
              </li>
            ))}
          </ul>
        </div>
      </section>

      {/* ---------- Produit ---------- */}
      <section id="produit" className="relative scroll-mt-10 px-4 py-24 sm:px-6">
        <SectionTitle
          kicker="Le produit"
          title={
            <>
              Tu discutes, <span className="italic text-brand-300">ton site se construit</span>
            </>
          }
          text="À gauche, tu expliques ce que tu veux. À droite, ton site apparaît et s'améliore à chaque message."
        />
        <div className="mx-auto mt-14 max-w-6xl">
          <ProductMock />
        </div>
      </section>

      {/* ---------- Comment ça marche ---------- */}
      <section id="comment" className="scroll-mt-10 border-y border-white/10 bg-white/[0.02] px-4 py-24 sm:px-6">
        <SectionTitle kicker="Comment ça marche" title="Trois étapes, quelques minutes" />
        <ol className="mx-auto mt-14 grid max-w-6xl gap-5 md:grid-cols-3">
          {STEPS.map((step, i) => (
            <li key={step.title} className="relative rounded-3xl border border-white/10 bg-night p-7">
              <span className="font-display text-6xl leading-none text-brand-400/80">{i + 1}</span>
              <h3 className="mt-5 text-xl font-semibold">{step.title}</h3>
              <p className="mt-3 leading-relaxed text-white/60">{step.text}</p>
            </li>
          ))}
        </ol>
      </section>

      {/* ---------- Exemples ---------- */}
      <section id="exemples" className="scroll-mt-10 px-4 py-24 sm:px-6">
        <SectionTitle
          kicker="Exemples"
          title="Pour toutes les activités"
          text="Commerçants, artisans, écoles, églises, freelances : Lètou s'adapte à ton métier et à ta ville."
        />
        <div className="mx-auto mt-14 grid max-w-6xl gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {EXAMPLES.map((ex) => (
            <Link
              key={ex.title}
              href={startHref}
              className="group overflow-hidden rounded-3xl border border-white/10 bg-white/[0.03] transition hover:-translate-y-1 hover:border-brand-400/40"
            >
              <div className={`relative h-40 bg-gradient-to-br ${ex.tone}`}>
                <div className="absolute inset-x-5 bottom-0 h-24 rounded-t-xl bg-white/90 p-3 shadow-lg transition group-hover:h-28">
                  <div className="h-2 w-16 rounded-full bg-stone-300" />
                  <div className="mt-3 h-3 w-3/4 rounded-full bg-stone-800/80" />
                  <div className="mt-2 h-2 w-1/2 rounded-full bg-stone-300" />
                  <div className="mt-3 h-5 w-24 rounded-full bg-[#25D366]" />
                </div>
              </div>
              <div className="p-6">
                <h3 className="text-lg font-semibold">{ex.title}</h3>
                <p className="mt-2 text-sm leading-relaxed text-white/60">{ex.text}</p>
              </div>
            </Link>
          ))}
        </div>
      </section>

      {/* ---------- Pourquoi Lètou ---------- */}
      <section className="border-y border-white/10 bg-white/[0.02] px-4 py-24 sm:px-6">
        <SectionTitle
          kicker="Pourquoi Lètou"
          title={
            <>
              Fait pour <span className="italic text-brand-300">chez nous</span>
            </>
          }
          text="Les outils étrangers sont en anglais, en dollars et pensés pour ailleurs. Lètou est né ici."
        />
        <div className="mx-auto mt-14 grid max-w-6xl gap-px overflow-hidden rounded-3xl border border-white/10 bg-white/10 sm:grid-cols-2 lg:grid-cols-3">
          {FEATURES.map((f) => (
            <div key={f.title} className="bg-night p-7">
              <span className="block h-2 w-8 rounded-full bg-brand-500" />
              <h3 className="mt-5 text-lg font-semibold">{f.title}</h3>
              <p className="mt-2 leading-relaxed text-white/60">{f.text}</p>
            </div>
          ))}
        </div>
      </section>

      {/* ---------- Tarifs ---------- */}
      <section id="tarifs" className="scroll-mt-10 px-4 py-24 sm:px-6">
        <SectionTitle
          kicker="Tarifs"
          title="Des prix en FCFA, sans abonnement"
          text="Tu recharges tes crédits quand tu veux, comme ton téléphone. 1 crédit = 1 FCFA."
        />
        <div className="mx-auto mt-14 grid max-w-6xl gap-5 sm:grid-cols-2 lg:grid-cols-4">
          {CREDIT_PACKS.map((pack) => (
            <div
              key={pack.id}
              className={`relative flex flex-col rounded-3xl border p-7 ${
                pack.highlight ? "border-brand-400/60 bg-brand-500/10" : "border-white/10 bg-white/[0.03]"
              }`}
            >
              {pack.highlight && (
                <span className="absolute -top-3 left-7 rounded-full bg-brand-500 px-3 py-1 text-xs font-semibold">Le plus choisi</span>
              )}
              <h3 className="text-lg font-semibold">{pack.name}</h3>
              <p className="mt-4 font-display text-5xl">{formatXof(pack.priceXof)}</p>
              <p className="mt-2 text-white/60">{formatCredits(pack.credits)} crédits</p>
              <p className="mt-1 min-h-6 text-sm font-semibold text-emerald-400">
                {pack.credits > pack.priceXof
                  ? `+${Math.round(((pack.credits - pack.priceXof) / pack.priceXof) * 100)} % offerts`
                  : ""}
              </p>
              <Link
                href={startHref}
                className={`mt-8 rounded-full px-5 py-3 text-center text-sm font-semibold transition ${
                  pack.highlight ? "bg-brand-500 hover:bg-brand-400" : "bg-white/10 hover:bg-white/20"
                }`}
              >
                Commencer
              </Link>
            </div>
          ))}
        </div>
        <p className="mx-auto mt-6 max-w-6xl text-center text-sm text-white/45">
          Paiement sécurisé : Flooz, T-Money, MTN MoMo, Orange Money, Moov Money, Wave, Visa et Mastercard.
        </p>
      </section>

      {/* ---------- FAQ ---------- */}
      <section id="faq" className="scroll-mt-10 border-t border-white/10 px-4 py-24 sm:px-6">
        <SectionTitle kicker="Questions fréquentes" title="Tu te demandes peut-être..." />
        <div className="mx-auto mt-12 max-w-3xl divide-y divide-white/10 rounded-3xl border border-white/10 bg-white/[0.02]">
          {FAQ.map((item) => (
            <details key={item.q} className="group px-6 py-5">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-left font-semibold [&::-webkit-details-marker]:hidden">
                {item.q}
                <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full border border-white/15 text-brand-300 transition group-open:rotate-45">
                  +
                </span>
              </summary>
              <p className="mt-3 leading-relaxed text-white/60">{item.a}</p>
            </details>
          ))}
        </div>
      </section>

      {/* ---------- Appel final ---------- */}
      <section className="px-4 pb-24 sm:px-6">
        <div className="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] border border-brand-400/30 bg-gradient-to-br from-brand-700 via-brand-500 to-brand-300 px-6 py-16 text-center sm:py-20">
          <div aria-hidden className="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-white/15 blur-3xl" />
          <h2 className="relative font-display text-4xl leading-tight sm:text-6xl">
            Ton activité mérite
            <br />
            <span className="italic">d&apos;être vue.</span>
          </h2>
          <p className="relative mx-auto mt-5 max-w-xl text-lg text-white/85">
            Ton premier site est à une phrase de toi. Essaie gratuitement, sans carte bancaire.
          </p>
          <Link
            href={startHref}
            className="relative mt-9 inline-flex items-center gap-3 rounded-full bg-night px-8 py-4 text-base font-semibold transition hover:bg-black"
          >
            Créer mon site gratuitement
          </Link>
        </div>
      </section>

      <SiteFooter />
    </div>
  );
}
