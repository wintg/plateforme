<x-layouts.public :title="$title">
    <section class="mx-auto flex min-h-[68vh] max-w-3xl flex-col items-center justify-center px-4 py-20 text-center lg:px-6">
        <div class="rounded-4xl border border-ink/10 bg-white p-8 shadow-card sm:p-12">
            <div class="flex items-center justify-center gap-2">
                <span class="h-4 w-4 rounded-full bg-brand-300"></span>
                <span class="h-4 w-4 rounded-full bg-ink"></span>
                <span class="h-4 w-4 rounded-full border-2 border-ink/20"></span>
            </div>
            <span class="mt-5 inline-block rounded-full bg-brand-50 px-4 py-1.5 text-xs text-ink/60">Bientôt disponible</span>
            <h1 class="mt-4 text-balance text-3xl tracking-tight sm:text-4xl">{{ $title }}</h1>
            <p class="mt-3 text-sm leading-relaxed text-ink/65">{{ $subtitle ?? 'Cette page arrive très bientôt.' }}</p>
            <a href="{{ route('home') }}" class="mt-7 inline-flex items-center gap-2.5 rounded-full bg-ink py-1.5 pl-5 pr-1.5 text-sm text-brand-50 transition-colors hover:bg-brand-500">
                Retour à l’accueil
                <span class="grid h-8 w-8 place-items-center rounded-full bg-brand-300 text-ink"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M7 17 17 7M9 7h8v8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            </a>
        </div>
    </section>
</x-layouts.public>
