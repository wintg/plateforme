@props(['action' => 'effectuer cette opération', 'status' => 'none'])
{{-- Panneau uniforme affiché dans les bottomsheets quand le compte n'est pas encore approuvé.
     pending  : informations déjà reçues, on n'invite PAS à les re-fournir.
     none / rejected : renvoi vers le tunnel de vérification. --}}
@if ($status === 'pending')
    <div class="space-y-4 py-2 text-center">
        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-amber-100 text-amber-700">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-7 w-7">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7.5V12l3 2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
        <div>
            <h3 class="text-base">Compte en cours de vérification</h3>
            <p class="mt-1 text-sm text-ink/60">Vos informations ont bien été reçues, aucune action n'est requise. Vous pourrez {{ $action }} dès que votre compte sera approuvé.</p>
        </div>
    </div>
@else
    <div class="space-y-4 py-2 text-center">
        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-amber-100 text-amber-700">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-7 w-7">
                <path d="M12 3l7 4v5c0 4.4-3 7.6-7 9-4-1.4-7-4.6-7-9V7l7-4z" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M9.4 12l1.9 1.9L15 10.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
        <div>
            <h3 class="text-base">Compte non vérifié</h3>
            <p class="mt-1 text-sm text-ink/60">Vous devez vérifier votre identité pour {{ $action }}.</p>
        </div>
        <a href="{{ route('verification') }}" class="block rounded-full bg-ink px-4 py-3 text-sm text-brand-50 transition-colors hover:bg-coal">Vérifier mon compte</a>
    </div>
@endif
