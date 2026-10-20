{{-- Signature Tchin : rassure le client, et ramène chez nous. --}}
@php $sigLogo = $sigLogo ?? \App\Models\Setting::get('logo', config('tchin.logo')); @endphp
<a href="{{ config('tchin.url', 'https://tchin.tech') }}" target="_blank" rel="noopener"
   class="mt-6 flex flex-col items-center gap-1.5 text-center transition-opacity hover:opacity-100 sm:opacity-90">
    <span class="text-[0.68rem] uppercase tracking-[0.16em] text-ink/45">Paiement sécurisé par</span>
    @if ($sigLogo)
        <img src="{{ $sigLogo }}" alt="Tchin" width="112" height="28" class="h-7 w-auto object-contain">
    @else
        <span class="text-lg tracking-tight text-ink">Tchin</span>
    @endif
</a>
