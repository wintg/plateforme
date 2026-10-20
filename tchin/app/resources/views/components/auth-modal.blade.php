{{-- Modale d'authentification : bulbe (desktop) / bottom-sheet flottante (mobile), en étapes --}}
<div x-data="tchinAuth" x-on:open-auth.window="open()" x-on:keydown.escape.window="close()">
    <div x-show="show" x-cloak class="fixed inset-0 z-[100]">
        {{-- fond --}}
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-sm" x-on:click="close()"></div>

        {{-- conteneur : bas d'écran flottant (mobile) / centré (desktop) --}}
        <div class="absolute inset-x-0 bottom-0 p-3 sm:inset-0 sm:flex sm:items-center sm:justify-center sm:p-4" x-on:click="close()">
            <div class="relative mx-auto w-full max-w-md rounded-4xl border border-ink/10 bg-brand-50 p-6 shadow-warm sm:p-8" x-on:click.stop>

                <button type="button" x-on:click="close()" aria-label="Fermer" class="absolute right-4 top-4 grid h-9 w-9 place-items-center rounded-full text-ink/60 transition-colors hover:bg-ink/5">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
                </button>

                <div class="flex justify-center"><x-brand.logo /></div>

                {{-- ÉTAPE 1 : email --}}
                <div x-show="step === 1" class="mt-6 text-center">
                    <h2 class="text-xl">Connexion / Inscription</h2>
                    <p class="mt-1.5 text-sm text-ink/65">Entrez votre email, on vous envoie un code à 6 chiffres.</p>
                    <input type="email" x-model="email" x-on:keydown.enter="requestCode()" placeholder="vous@email.com"
                           class="mt-5 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-center text-sm outline-none focus:border-brand-500">
                    <p x-show="error" x-text="error" class="mt-2 text-xs text-red-600"></p>
                    <button type="button" x-on:click="requestCode()" class="mt-4 w-full rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Envoyer le code</button>
                </div>

                {{-- ÉTAPE 2 : code OTP --}}
                <div x-show="step === 2" x-cloak class="mt-6 text-center">
                    <h2 class="text-xl">Entrez le code</h2>
                    <p class="mt-1.5 text-sm text-ink/65">Code à 6 chiffres envoyé à <span class="text-ink" x-text="email"></span>.</p>
                    <input inputmode="numeric" maxlength="6" x-model="code" x-on:keydown.enter="verify()" placeholder="••••••"
                           class="mt-5 w-full rounded-2xl border border-ink/15 bg-white px-4 py-3 text-center text-2xl tracking-[0.5em] outline-none focus:border-brand-500">
                    <p x-show="error" x-text="error" class="mt-2 text-xs text-red-600"></p>
                    <button type="button" x-on:click="verify()" class="mt-4 w-full rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Se connecter</button>
                    <div class="mt-3 flex justify-center gap-4 text-xs text-ink/55">
                        <button type="button" x-on:click="step = 1; error = ''" class="transition-colors hover:text-ink">Modifier l'email</button>
                        <button type="button" x-on:click="requestCode()" class="transition-colors hover:text-ink">Renvoyer le code</button>
                    </div>
                </div>

                {{-- ÉTAPE 3 : placeholder (backend à venir) --}}
                <div x-show="step === 3" x-cloak class="mt-6 text-center">
                    <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-brand-300 text-xl">🎉</div>
                    <h2 class="mt-4 text-xl">Presque !</h2>
                    <p class="mt-1.5 text-sm text-ink/65">L'authentification réelle (envoi du code par email + connexion) arrive très bientôt.</p>
                    <button type="button" x-on:click="close()" class="mt-4 w-full rounded-full bg-ink px-6 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('tchinAuth', () => ({
                show: false, step: 1, email: '', code: '', error: '',
                open() { this.show = true; this.step = 1; this.email = ''; this.code = ''; this.error = ''; document.body.style.overflow = 'hidden'; },
                close() { this.show = false; document.body.style.overflow = ''; },
                requestCode() {
                    if (!/^\S+@\S+\.\S+$/.test(this.email)) { this.error = 'Entrez un email valide.'; return; }
                    this.error = ''; this.code = ''; this.step = 2;
                    // TODO backend : POST /auth/otp/request → envoi du code via email@tchin.tech
                },
                verify() {
                    if (!/^\d{6}$/.test(this.code)) { this.error = 'Le code doit faire 6 chiffres.'; return; }
                    this.error = ''; this.step = 3;
                    // TODO backend : POST /auth/otp/verify → connexion / création de compte
                },
            }))
        })
    </script>
</div>
