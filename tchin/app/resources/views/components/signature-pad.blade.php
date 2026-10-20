@props([
    'name'    => 'signature',   // nom du champ transmis au formulaire
    'height'  => 190,           // hauteur du cadre, en pixels CSS
    'label'   => 'Signez dans le cadre',
    'current' => null,          // signature déjà enregistrée, le cas échéant
])

{{-- Pavé de signature : on dessine au doigt ou à la souris, le trait part
     dans un champ caché au format PNG. Rien n'est envoyé tant que le
     formulaire n'est pas soumis. --}}
<div x-data="signaturePad({ current: @js($current) })" class="w-full">

    <div class="flex items-center justify-between gap-3 pb-2">
        <p class="text-xs text-ink/55">{{ $label }}</p>
        <div class="flex items-center gap-2">
            <button type="button" x-on:click="effacer()" x-show="!vide || !!apercu" x-cloak
                    class="rounded-full bg-ink/5 px-3 py-1 text-xs text-ink/60 transition-colors hover:bg-ink hover:text-brand-50">Effacer</button>
        </div>
    </div>

    {{-- Signature déjà enregistrée : on la montre jusqu'à ce qu'on en dessine une autre --}}
    <template x-if="apercu && vide">
        <div class="rounded-2xl border border-ink/10 bg-white p-3">
            <img :src="apercu" alt="Signature enregistrée" class="mx-auto max-h-28 w-auto">
            <p class="mt-2 text-center text-[11px] text-ink/40">Signature enregistrée — dessinez pour la remplacer.</p>
        </div>
    </template>

    <div class="relative mt-2 overflow-hidden rounded-2xl border border-ink/15 bg-white"
         :class="vide ? '' : 'border-brand-500'" style="height: {{ $height }}px">

        {{-- ligne de signature --}}
        <div class="pointer-events-none absolute inset-x-6 bottom-9 border-b border-dashed border-ink/15"></div>
        <span x-show="vide" x-cloak class="pointer-events-none absolute inset-x-0 bottom-3 text-center text-[11px] text-ink/30">
            Tracez votre signature ci-dessus
        </span>

        <canvas x-ref="toile"
                class="absolute inset-0 h-full w-full touch-none"
                x-on:pointerdown="debut($event)"
                x-on:pointermove="trace($event)"
                x-on:pointerup="fin()"
                x-on:pointerleave="fin()"
                x-on:pointercancel="fin()"></canvas>
    </div>

    <input type="hidden" name="{{ $name }}" x-ref="champ">
    <p x-show="!vide" x-cloak class="mt-2 text-[11px] text-brand-500">Signature saisie.</p>
</div>

@once
@push('scripts')
<script>
    function signaturePad(opts) {
        return {
            vide: true,
            apercu: (opts && opts.current) || null,
            ctx: null, dessine: false, dernier: null,

            init() {
                this.preparer();
                // Une feuille qui s'ouvre : la toile n'avait pas de taille tant
                // qu'elle était masquée, il faut la redimensionner à l'affichage.
                window.addEventListener('signature-pad:afficher', () => this.preparer());
            },

            preparer() {
                const c = this.$refs.toile;
                if (!c) return;
                const cadre = c.getBoundingClientRect();
                if (!cadre.width || !cadre.height) return;   // encore masquée
                // Écran haute densité : on dessine dans la résolution réelle,
                // sinon le trait est flou et le PNG exporté est illisible.
                const ratio = window.devicePixelRatio || 1;
                c.width = Math.round(cadre.width * ratio);
                c.height = Math.round(cadre.height * ratio);

                this.ctx = c.getContext('2d');
                this.ctx.setTransform(1, 0, 0, 1, 0, 0);
                this.ctx.scale(ratio, ratio);
                this.ctx.lineWidth = 2.4;
                this.ctx.lineCap = 'round';
                this.ctx.lineJoin = 'round';
                this.ctx.strokeStyle = '#161616';
            },

            point(e) {
                const r = this.$refs.toile.getBoundingClientRect();
                return { x: e.clientX - r.left, y: e.clientY - r.top };
            },

            debut(e) {
                if (!this.ctx) { this.preparer(); }
                if (!this.ctx) return;          // toile toujours sans dimension
                this.$refs.toile.setPointerCapture(e.pointerId);
                this.dessine = true;
                this.dernier = this.point(e);
                // Un simple point compte comme un trait.
                this.ctx.beginPath();
                this.ctx.arc(this.dernier.x, this.dernier.y, 1.2, 0, Math.PI * 2);
                this.ctx.fillStyle = '#161616';
                this.ctx.fill();
                this.marquer();
            },

            trace(e) {
                if (!this.dessine) return;
                const p = this.point(e);
                this.ctx.beginPath();
                this.ctx.moveTo(this.dernier.x, this.dernier.y);
                this.ctx.lineTo(p.x, p.y);
                this.ctx.stroke();
                this.dernier = p;
            },

            fin() {
                if (!this.dessine) return;
                this.dessine = false;
                this.exporter();
            },

            marquer() {
                if (this.vide) { this.vide = false; this.apercu = null; }
            },

            exporter() {
                const c = this.$refs.toile;
                // Une toile sans dimension exporte « data:, » : inutile de l'envoyer.
                if (!c.width || !c.height) { this.$refs.champ.value = ''; return; }
                this.$refs.champ.value = c.toDataURL('image/png');
            },

            effacer() {
                const c = this.$refs.toile;
                if (this.ctx) { this.ctx.clearRect(0, 0, c.width, c.height); }
                this.vide = true;
                this.apercu = (opts && opts.current) || null;
                this.$refs.champ.value = '';
            },
        }
    }
</script>
@endpush
@endonce
