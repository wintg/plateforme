<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IdentityController extends Controller
{
    public function edit()
    {
        return view('admin.identity', [
            'logo'     => Setting::get('logo'),
            'favicon'  => Setting::get('favicon'),
            'whatsapp' => Setting::get('whatsapp_url', config('tchin.whatsapp_url')),
            'signature'      => Setting::get('contract_signature'),
            'signataire'     => Setting::get('contract_signatory', ''),
            'signataireRole' => Setting::get('contract_signatory_role', ''),
        ]);
    }

    public function update(Request $request)
    {
        // Pas de SVG : un SVG peut contenir du JS et serait servi en same-origin (stored-XSS).
        $request->validate([
            'logo'         => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:5120',
            'favicon'      => 'nullable|file|mimes:png,ico,jpg,jpeg,webp|max:1024',
            'whatsapp_url' => 'nullable|url|max:255',
            'signature'    => 'nullable|string|max:400000', // image PNG en base64
            'contract_signatory'      => 'nullable|string|max:120',
            'contract_signatory_role' => 'nullable|string|max:120',
        ], [
            'logo.mimes'      => 'Le logo doit être un PNG, JPG, WEBP ou GIF.',
            'favicon.mimes'   => 'Le favicon doit être un PNG, ICO, JPG ou WEBP.',
            'whatsapp_url.url'=> 'Le lien WhatsApp doit être une URL valide.',
        ]);

        if ($request->hasFile('logo')) {
            $this->deleteOld(Setting::get('logo'));
            $path = $request->file('logo')->store('branding', 'public');
            Setting::put('logo', Storage::disk('public')->url($path));
        }

        if ($request->hasFile('favicon')) {
            $this->deleteOld(Setting::get('favicon'));
            $path = $request->file('favicon')->store('branding', 'public');
            Setting::put('favicon', Storage::disk('public')->url($path));
        }

        // Champ soumis (même vide) : permet de vider le lien WhatsApp.
        if ($request->has('whatsapp_url')) {
            Setting::put('whatsapp_url', trim((string) $request->input('whatsapp_url')));
        }


        // Signature apposée sur les contrats. Elle est dessinée dans l'admin :
        // elle appartient donc réellement à la personne qui signe.
        $sig = (string) $request->input('signature', '');
        if ($sig !== '') {
            if (! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $sig, $m)) {
                return back()->withErrors(['signature' => 'Signature illisible, recommencez.']);
            }
            $binaire = base64_decode($m[1], true);
            // On vérifie que c'est bien un PNG, pas un fichier déguisé.
            if ($binaire === false || strncmp($binaire, "\x89PNG\r\n\x1a\n", 8) !== 0 || strlen($binaire) > 300000) {
                return back()->withErrors(['signature' => 'Signature invalide.']);
            }

            $this->deleteOld(Setting::get('contract_signature'));
            $chemin = 'branding/signature-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(16)).'.png';
            Storage::disk('public')->put($chemin, $binaire);
            Setting::put('contract_signature', Storage::disk('public')->url($chemin));
        }

        foreach (['contract_signatory', 'contract_signatory_role'] as $cle) {
            if ($request->has($cle)) {
                Setting::put($cle, trim((string) $request->input($cle)));
            }
        }
        return redirect()->route('admin.identity')->with('ok', 'Identité mise à jour.');
    }

    /** Supprime l'ancien fichier de branding du disque public lors d'un remplacement. */
    protected function deleteOld(?string $url): void
    {
        if (! $url) {
            return;
        }
        $prefix = Storage::disk('public')->url('');
        if (str_starts_with($url, $prefix)) {
            Storage::disk('public')->delete(ltrim(substr($url, strlen($prefix)), '/'));
        }
    }
}
