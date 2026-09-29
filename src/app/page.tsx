import Link from "next/link";
import { RoundFlag } from "@/components/Flag";
import { CountryCard } from "@/components/marketing/CountryCard";
import { Marquee } from "@/components/marketing/Marquee";
import { ProductMock } from "@/components/marketing/ProductMock";
import { SiteFooter, WhatsAppIcon } from "@/components/marketing/SiteFooter";
import { SiteHeader } from "@/components/marketing/SiteHeader";
import { MODELS } from "@/lib/ai/models";
import { getCurrentUser } from "@/lib/auth";
import { COUNTRIES, COUNTRY_CODES } from "@/lib/countries";
import { CREDIT_PACKS } from "@/lib/credits";
import { db } from "@/lib/db";
import { env } from "@/lib/env";
import { formatCredits } from "@/lib/format";

// Les statistiques réelles s'affichent dès qu'elles deviennent parlantes
const STATS_THRESHOLD = 50;

const TRADES = [
  "Restaurants",
  "Boutiques",
  "Salons de coiffure",
  "Écoles",
  "Églises",
  "Hôtels",
  "Cliniques",
  "Couturiers",
  "Photographes",
  "Associations",
  "Freelances",
  "Maquis",
];

const STEPS = [
  {
    title: "Décrivez votre activité",
    text: "En français, avec vos mots : votre métier, votre ville, vos prix, votre numéro WhatsApp.",
  },
  {
    title: "L'IA construit votre site",
    text: "Vous le voyez s'écrire en direct. En une à deux minutes, il est prêt et adapté au téléphone.",
  },
  {
    title: "Ajustez, puis publiez",
    text: "« Mettez du vert », « ajoutez mes horaires »… Le site s'adapte. Un clic, et il est en ligne.",
  },
];

const EXAMPLES = [
  { title: "Restaurant & maquis", text: "Menu en FCFA, horaires, livraison et commande WhatsApp." },
  { title: "Boutique de mode", text: "Galerie de pagnes et de tenues, prix, commande en un message." },
  { title: "Salon de coiffure", text: "Prestations, tarifs, photos et prise de rendez-vous." },
  { title: "École & formation", text: "Programmes, inscriptions, actualités et contacts." },
  { title: "Église & association", text: "Horaires des cultes, événements, dons et contacts." },
  { title: "Portfolio & CV", text: "Vos réalisations, votre parcours, un moyen de vous joindre." },
];

const FAQ = [
  {
    q: "Faut-il savoir coder ?",
    a: "Non. Vous décrivez ce que vous voulez en français, comme à un graphiste. Lètou s'occupe du reste.",
  },
  {
    q: "Comment payer ?",
    a: "Vous rechargez des crédits quand vous en avez besoin, par Mobile Money ou carte bancaire, en F CFA. Aucun abonnement.",
  },
  {
    q: "Combien coûte un site ?",
    a: `Une génération coûte de quelques dizaines à quelques centaines de crédits selon le modèle d'IA choisi (1 crédit = 1 F CFA). ${formatCredits(env.signupBonusCredits)} crédits vous sont offerts à l'inscription.`,
  },
  {
    q: "Le site m'appartient-il ?",
    a: "Oui. Vous pouvez télécharger le code de votre site à tout moment et l'héberger où vous voulez.",
  },
  {
    q: "Dans quels pays Lètou est-il disponible ?",
    a: `${Object.values(COUNTRIES)
      .map((c) => c.name)
      .join(", ")}. D'autres pays suivront.`,
  },
  {
    q: "Et si le résultat ne me plaît pas ?",
    a: "Demandez une modification dans la discussion, ou revenez à une version précédente en un clic. Chaque version est conservée.",
  },
];

function ArrowButton({ href, children, light = false }: { href: string; children: React.ReactNode; light?: boolean }) {
  return (
    <Link
      href={href}
      className={`group inline-flex h-12 items-center gap-3 rounded-full pl-5 pr-1.5 text-[15px] transition-colors ${
        light ? "bg-white text-ink hover:bg-brand-100" : "bg-ink text-brand-50 hover:bg-brand-500"
      }`}
    >
      {children}
      <span
        className={`grid h-9 w-9 place-items-center rounded-full transition-colors ${
          light ? "bg-ink text-brand-50" : "bg-brand-300 text-ink group-hover:bg-brand-50"
        }`}
      >
        <svg viewBox="0 0 24 24" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="2">
          <path d="M7 17L17 7M9 7h8v8" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
      </span>
    </Link>
  );
}

async function getStats() {
  try {
    const [sites, published] = await Promise.all([
      db.project.count({ where: { versions: { some: {} } } }),
      db.project.count({ where: { published: true } }),
    ]);
    return { sites, published };
  } catch {
    return null;
  }
}

export default async function Home() {
  const [user, stats] = await Promise.all([getCurrentUser(), getStats()]);
  const startHref = user ? "/tableau-de-bord" : "/inscription";
  const providers = new Set(MODELS.filter((m) => m.provider !== "mock").map((m) => m.provider)).size;
  const showRealStats = stats !== null && stats.sites >= STATS_THRESHOLD;

  return (
    <div className="motif min-h-[100dvh] text-ink antialiased">
      <SiteHeader loggedIn={Boolean(user)} />

      <main>
        {/* ---------- Hero ---------- */}
        <section className="mx-auto max-w-3xl px-5 pb-4 pt-8 text-center sm:pt-12 lg:pt-14">
          <p className="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-brand-50/70 py-1 pl-1 pr-3 sm:gap-3 sm:py-1.5 sm:pl-1.5 sm:pr-4">
            <span className="flex -space-x-2">
              {COUNTRY_CODES.map((code) => (
                <RoundFlag key={code} country={code} className="h-7 w-7 ring-2 ring-brand-50" />
              ))}
            </span>
            <span className="text-[13px] text-ink/60 sm:text-sm">
              {COUNTRY_CODES.length} pays · {providers} IA de pointe
            </span>
          </p>

          <h1 className="text-balance mt-6 text-[2.6rem] leading-[1.08] tracking-tight sm:text-6xl">
            Décrivez votre idée,
            <br />
            <span className="grad-warm">on crée votre site.</span>
          </h1>

          <p className="text-balance mx-auto mt-5 max-w-xl text-[15px] leading-relaxed text-ink/60 sm:text-base">
            Un seul message suffit pour mettre votre activité en ligne au Togo, au Bénin, au Burkina Faso, au Sénégal et en
            Côte d&apos;Ivoire. Vous décrivez, l&apos;IA construit, vous publiez.
          </p>

          <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
            <ArrowButton href={startHref}>Créer mon site</ArrowButton>
            {env.whatsappUrl ? (
              <a
                href={env.whatsappUrl}
                target="_blank"
                rel="noopener"
                className="inline-flex h-12 items-center gap-2.5 rounded-full bg-[#25D366] px-5 text-[15px] text-white transition-opacity hover:opacity-90"
              >
                <WhatsAppIcon className="h-5 w-5" />
                Canal WhatsApp
              </a>
            ) : (
              <Link
                href="/#exemples"
                className="inline-flex h-12 items-center rounded-full border border-ink/15 px-5 text-[15px] text-ink transition-colors hover:bg-ink hover:text-brand-50"
              >
                Voir les exemples
              </Link>
            )}
          </div>
        </section>

        {/* ---------- Bandeau des métiers ---------- */}
        <section className="pb-10 pt-8 lg:pb-14 lg:pt-10" aria-label="Pour tous les métiers">
          <Marquee items={TRADES} />
        </section>

        {/* ---------- Pensé pour l'Afrique de l'Ouest ---------- */}
        <section className="mx-auto w-[92%] py-6 lg:py-10">
          <div className="overflow-hidden rounded-[2rem] bg-ink p-6 text-brand-50 sm:p-10">
            <div className="grid items-start gap-10 lg:grid-cols-[1fr_minmax(0,420px)]">
              <div>
                <h2 className="text-balance text-3xl leading-tight sm:text-[2.5rem]">
                  Des sites pensés
                  <br />
                  pour l&apos;Afrique de l&apos;Ouest
                </h2>
                <p className="mt-4 max-w-md text-[15px] leading-relaxed text-brand-50/60">
                  Prix en F CFA, numéros locaux, boutons WhatsApp, moyens de paiement du pays : Lètou connaît votre marché
                  et l&apos;intègre à votre site sans que vous ayez à le demander.
                </p>
                <div className="mt-10 grid max-w-md grid-cols-2 gap-6">
                  <div>
                    <p className="text-4xl text-brand-300">{String(COUNTRY_CODES.length).padStart(2, "0")}</p>
                    <p className="mt-1 text-[15px] text-brand-50/85">pays couverts</p>
                    <p className="mt-1 text-[12px] text-brand-50/45">Togo, Bénin, Burkina, Sénégal, Côte d&apos;Ivoire</p>
                  </div>
                  <div>
                    <p className="text-4xl text-brand-300">{String(providers).padStart(2, "0")}</p>
                    <p className="mt-1 text-[15px] text-brand-50/85">IA de pointe</p>
                    <p className="mt-1 text-[12px] text-brand-50/45">Claude, GPT, Gemini</p>
                  </div>
                </div>
              </div>
              <CountryCard />
            </div>
          </div>
        </section>

        {/* ---------- Chiffres ---------- */}
        <section className="mx-auto flex w-[92%] flex-col gap-8 py-14 lg:flex-row lg:items-end lg:justify-between lg:py-20">
          <h2 className="text-balance max-w-xl text-3xl leading-tight sm:text-[2.5rem]">
            {showRealStats ? (
              <>
                Déjà <span className="grad-warm">{formatCredits(stats.sites)} sites</span> créés avec Lètou.
              </>
            ) : (
              <>
                Votre site en ligne en <span className="grad-warm">quelques minutes</span>.
              </>
            )}
          </h2>
          <div className="grid grid-cols-2 gap-8 sm:gap-16">
            {(showRealStats
              ? [
                  { pre: "plus de", value: formatCredits(stats.sites), label: "sites générés", note: "depuis le lancement" },
                  { pre: "plus de", value: formatCredits(stats.published), label: "sites en ligne", note: "publiés par nos utilisateurs" },
                ]
              : [
                  { pre: "environ", value: "2 min", label: "pour un site complet", note: "selon le modèle d'IA" },
                  { pre: "offerts", value: formatCredits(env.signupBonusCredits), label: "crédits à l'inscription", note: "1 crédit = 1 F CFA" },
                ]
            ).map((s) => (
              <div key={s.label}>
                <p className="text-[12px] text-ink/45">{s.pre}</p>
                <p className="text-4xl text-brand-500">{s.value}</p>
                <p className="mt-1 text-[15px]">{s.label}</p>
                <p className="text-[12px] text-ink/45">{s.note}</p>
              </div>
            ))}
          </div>
        </section>

        {/* ---------- Le produit ---------- */}
        <section id="comment" className="mx-auto w-[92%] scroll-mt-20 py-6 lg:py-10">
          <div className="rounded-[2rem] bg-ink p-6 text-brand-50 sm:p-10">
            <div className="grid items-center gap-10 lg:grid-cols-[minmax(0,380px)_1fr]">
              <div>
                <h2 className="text-balance text-3xl leading-tight sm:text-[2.5rem]">
                  Lètou a été conçu
                  <br />
                  pour ceux qui ne codent pas
                </h2>
                <ol className="mt-8 space-y-6">
                  {STEPS.map((step, i) => (
                    <li key={step.title} className="flex gap-4">
                      <span className="text-2xl leading-none text-brand-300">{String(i + 1).padStart(2, "0")}</span>
                      <div>
                        <p className="text-lg">{step.title}</p>
                        <p className="mt-1 text-[14px] leading-relaxed text-brand-50/55">{step.text}</p>
                      </div>
                    </li>
                  ))}
                </ol>
                <div className="mt-8 flex flex-wrap gap-3">
                  <ArrowButton href={startHref} light>
                    Essayer gratuitement
                  </ArrowButton>
                  <Link
                    href="/#tarifs"
                    className="inline-flex h-12 items-center rounded-full border border-white/20 px-5 text-[15px] transition-colors hover:bg-white/10"
                  >
                    Voir les tarifs
                  </Link>
                </div>
              </div>
              <ProductMock />
            </div>
          </div>
        </section>

        {/* ---------- Exemples ---------- */}
        <section id="exemples" className="mx-auto w-[92%] scroll-mt-20 py-14 lg:py-20">
          <h2 className="text-balance text-3xl leading-tight sm:text-[2.5rem]">
            Un site pour <span className="grad-warm">chaque métier</span>.
          </h2>
          <p className="mt-3 max-w-xl text-[15px] text-ink/60">
            Commerçants, artisans, écoles, églises, indépendants : décrivez votre activité, Lètou s&apos;adapte.
          </p>
          <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {EXAMPLES.map((ex, i) => (
              <Link
                key={ex.title}
                href={startHref}
                className="group rounded-3xl bg-white p-6 shadow-warm ring-1 ring-ink/[.06] transition hover:-translate-y-0.5"
              >
                <span className="text-sm text-brand-500">{String(i + 1).padStart(2, "0")}</span>
                <h3 className="mt-3 text-xl">{ex.title}</h3>
                <p className="mt-2 text-[14px] leading-relaxed text-ink/55">{ex.text}</p>
                <span className="mt-5 inline-flex items-center gap-1.5 text-[14px] text-ink/70 transition-colors group-hover:text-brand-500">
                  Créer ce site
                  <svg viewBox="0 0 24 24" className="h-3.5 w-3.5" fill="none" stroke="currentColor" strokeWidth="2">
                    <path d="M7 17L17 7M9 7h8v8" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </Link>
            ))}
          </div>
        </section>

        {/* ---------- Tarifs ---------- */}
        <section id="tarifs" className="mx-auto w-[92%] scroll-mt-20 py-6 lg:py-10">
          <div className="rounded-[2rem] bg-ink p-6 text-brand-50 sm:p-10">
            <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
              <h2 className="text-balance text-3xl leading-tight sm:text-[2.5rem]">
                Des prix en F CFA,
                <br />
                sans abonnement
              </h2>
              <p className="max-w-sm text-[15px] text-brand-50/60">
                Rechargez vos crédits quand vous voulez, comme votre téléphone. 1 crédit = 1 F CFA.
              </p>
            </div>
            <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {CREDIT_PACKS.map((pack) => (
                <div
                  key={pack.id}
                  className={`flex flex-col rounded-3xl p-6 ${pack.highlight ? "bg-white text-ink" : "bg-white/[.06]"}`}
                >
                  <div className="flex items-center justify-between">
                    <h3 className="text-lg">{pack.name}</h3>
                    {pack.highlight && (
                      <span className="rounded-full bg-brand-100 px-2.5 py-0.5 text-[12px] text-brand-700">Le plus choisi</span>
                    )}
                  </div>
                  <p className={`mt-5 text-4xl ${pack.highlight ? "text-brand-500" : "text-brand-300"}`}>
                    {new Intl.NumberFormat("fr-FR").format(pack.priceXof)}
                    <span className="ml-1.5 text-base">F CFA</span>
                  </p>
                  <p className={`mt-2 text-[14px] ${pack.highlight ? "text-ink/60" : "text-brand-50/60"}`}>
                    {formatCredits(pack.credits)} crédits
                    {pack.credits > pack.priceXof && (
                      <span className={pack.highlight ? "text-emerald-600" : "text-emerald-400"}>
                        {" "}
                        · +{Math.round(((pack.credits - pack.priceXof) / pack.priceXof) * 100)} % offerts
                      </span>
                    )}
                  </p>
                  <Link
                    href={startHref}
                    className={`mt-8 inline-flex h-11 items-center justify-center rounded-full text-[15px] transition-colors ${
                      pack.highlight ? "bg-ink text-brand-50 hover:bg-brand-500" : "border border-white/20 hover:bg-white/10"
                    }`}
                  >
                    Choisir
                  </Link>
                </div>
              ))}
            </div>
            <p className="mt-6 text-[13px] text-brand-50/45">
              Paiement par Yas, Moov Money, MTN MoMo, Celtiis, Orange Money, Wave, Free Money, Visa et Mastercard.
            </p>
          </div>
        </section>

        {/* ---------- FAQ ---------- */}
        <section id="faq" className="mx-auto grid w-[92%] scroll-mt-20 gap-8 py-14 lg:grid-cols-[minmax(0,360px)_1fr] lg:py-20">
          <h2 className="text-balance text-3xl leading-tight sm:text-[2.5rem]">
            Vos <span className="grad-warm">questions</span>, nos réponses.
          </h2>
          <div className="overflow-hidden rounded-3xl bg-white shadow-warm ring-1 ring-ink/[.06]">
            {FAQ.map((item, i) => (
              <details key={item.q} className={`group px-6 py-5 ${i > 0 ? "border-t border-ink/[.07]" : ""}`}>
                <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-lg [&::-webkit-details-marker]:hidden">
                  {item.q}
                  <span className="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-ink/[.05] text-brand-500 transition group-open:rotate-45">
                    +
                  </span>
                </summary>
                <p className="mt-3 text-[15px] leading-relaxed text-ink/60">{item.a}</p>
              </details>
            ))}
          </div>
        </section>

        {/* ---------- Appel final ---------- */}
        <section className="mx-auto max-w-3xl px-5 pb-16 pt-4 text-center lg:pb-24">
          <h2 className="text-balance text-3xl leading-tight sm:text-5xl">
            Votre activité mérite
            <br />
            <span className="grad-warm">d&apos;être vue.</span>
          </h2>
          <p className="mt-4 text-[15px] text-ink/60">
            Essayez gratuitement : {formatCredits(env.signupBonusCredits)} crédits offerts, sans carte bancaire.
          </p>
          <div className="mt-7 flex justify-center">
            <ArrowButton href={startHref}>Créer mon site</ArrowButton>
          </div>
        </section>
      </main>

      <SiteFooter whatsappUrl={env.whatsappUrl} />
    </div>
  );
}
