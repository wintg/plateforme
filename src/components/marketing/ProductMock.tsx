// Illustration du produit : la discussion à gauche, le site généré à droite.
// Entièrement en HTML/CSS (pas de capture d'écran à charger).

export function ProductMock() {
  return (
    <div className="overflow-hidden rounded-3xl border border-white/10 bg-white/[0.03] shadow-[0_40px_120px_-40px_rgba(224,121,32,0.45)] backdrop-blur">
      {/* Barre de fenêtre */}
      <div className="flex items-center gap-2 border-b border-white/10 px-4 py-3">
        <span className="h-3 w-3 rounded-full bg-white/15" />
        <span className="h-3 w-3 rounded-full bg-white/15" />
        <span className="h-3 w-3 rounded-full bg-white/15" />
        <span className="ml-3 truncate rounded-full bg-white/5 px-3 py-1 text-xs text-white/50">letou.africa/p/chez-afi</span>
      </div>

      <div className="grid md:grid-cols-[320px_1fr]">
        {/* Discussion */}
        <div className="space-y-3 border-b border-white/10 p-4 text-sm md:border-b-0 md:border-r">
          <div className="ml-auto max-w-[90%] rounded-2xl rounded-br-sm bg-brand-500 px-3.5 py-2.5 text-white">
            Un site pour mon maquis « Chez Afi » à Lomé, quartier Bè. Menu avec les prix et un bouton WhatsApp.
          </div>
          <div className="max-w-[90%] rounded-2xl rounded-bl-sm bg-white/[0.06] px-3.5 py-2.5 text-white/80">
            Ton site est prêt ✓ J&apos;ai ajouté le menu, les horaires et un bouton de commande WhatsApp.
          </div>
          <div className="ml-auto max-w-[90%] rounded-2xl rounded-br-sm bg-brand-500 px-3.5 py-2.5 text-white">
            Ajoute une section avec nos plats du jour.
          </div>
          <div className="flex items-center gap-2 rounded-2xl rounded-bl-sm bg-white/[0.06] px-3.5 py-2.5 text-white/60">
            <span className="h-2 w-2 animate-pulse rounded-full bg-brand-400" />
            Lètou écrit ton site...
          </div>
          <div className="mt-6 rounded-xl border border-white/10 bg-white/[0.03] px-3 py-2.5 text-xs text-white/40">
            Décris une modification...
          </div>
        </div>

        {/* Aperçu du site généré */}
        <div className="bg-[#fff8f0] p-3 sm:p-5">
          <div className="overflow-hidden rounded-2xl bg-white text-stone-800 shadow-sm">
            <div className="flex items-center justify-between px-5 py-3">
              <span className="font-display text-xl text-stone-900">Chez Afi</span>
              <span className="hidden gap-4 text-xs text-stone-500 sm:flex">
                <span>Menu</span>
                <span>Horaires</span>
                <span>Contact</span>
              </span>
            </div>
            <div className="relative bg-gradient-to-br from-[#7a2e0e] via-[#b4531a] to-[#e07920] px-5 py-10 text-white">
              <p className="text-xs uppercase tracking-[0.2em] text-white/70">Cuisine togolaise · Lomé</p>
              <p className="mt-2 max-w-sm font-display text-3xl leading-tight sm:text-4xl">Le goût de la maison, tous les jours.</p>
              <span className="mt-5 inline-flex items-center gap-2 rounded-full bg-[#25D366] px-4 py-2 text-xs font-semibold text-white">
                Commander sur WhatsApp
              </span>
            </div>
            <div className="grid grid-cols-3 gap-3 p-5">
              {[
                ["Fufu sauce arachide", "2 500 FCFA"],
                ["Ayimolou", "1 500 FCFA"],
                ["Poulet braisé", "3 000 FCFA"],
              ].map(([dish, price]) => (
                <div key={dish} className="rounded-xl bg-stone-50 p-3">
                  <div className="mb-2 aspect-[4/3] rounded-lg bg-gradient-to-br from-brand-200 to-brand-400" />
                  <p className="text-[11px] font-semibold leading-tight sm:text-xs">{dish}</p>
                  <p className="mt-0.5 text-[11px] text-brand-700 sm:text-xs">{price}</p>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
