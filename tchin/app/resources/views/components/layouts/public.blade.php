@props([
    'title' => null,
    'description' => null,
    // Certaines pages se suffisent a elles-memes (l'envoi d'argent, par
    // exemple) : le pied de page n'y ajoute que du bruit.
    'footer' => true,
])
{{-- Layout public : shell en colonne flex pour un footer COLLANT (reste en bas même
     sur les pages courtes), comme compte.wintg.group. --}}
<x-layouts.base :title="$title" :description="$description">
    <div class="flex min-h-[100dvh] flex-col">
        <x-public.header />

        <main class="relative flex-1">
            {{ $slot }}
        </main>

        @if ($footer)
            <x-public.footer />
        @endif
    </div>
</x-layouts.base>
