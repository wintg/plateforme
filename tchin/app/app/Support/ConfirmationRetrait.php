<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Le Tchin PIN — ou la biométrie — avant chaque retrait (30 sept. 2026, demandé),
 * Mobile Money comme crypto ; depuis le 2 oct. 2026 aussi avant un déplacement entre
 * ses soldes (« deplacer ») et un multi-envoi (« multi »). La même règle que le scanner (ScannerController) :
 * les 6 chiffres vérifiés ici (5 erreurs = 15 minutes de blocage, App\Support\TchinPin),
 * ou la signature biométrique de l'appareil sur l'empreinte de CE retrait
 * (App\Support\Biometrie) : elle ne peut confirmer rien d'autre.
 */
class ConfirmationRetrait
{
    /** Les champs de la confirmation, à ajouter à ceux du retrait. */
    public static function regles(): array
    {
        return [
            'pin'                   => 'required|string|max:12',
            'bio'                   => 'nullable|array',
            'bio.id'                => 'nullable|string|max:1400',
            'bio.clientDataJSON'    => 'nullable|string|max:8000',
            'bio.authenticatorData' => 'nullable|string|max:4000',
            'bio.signature'         => 'nullable|string|max:2000',
        ];
    }

    /** Les messages de ces champs. */
    public static function messages(): array
    {
        return ['pin.required' => 'Confirmez avec votre Tchin PIN.'];
    }

    /** L'empreinte d'un retrait : les mêmes champs pour le défi biométrique et pour le retrait. */
    public static function objet(string $sorte, array $d): string
    {
        return (string) json_encode(match ($sorte) {
            'argent' => ['retrait-argent', strtoupper((string) ($d['source'] ?? '')), strtoupper((string) ($d['reception'] ?? '')), (string) ($d['methode'] ?? ''),
                (string) preg_replace('/\D+/', '', (string) ($d['telephone'] ?? '')), (string) (int) ($d['montant'] ?? 0), (string) ($d['cle'] ?? '')],
            'deplacer' => ['deplacer', strtoupper((string) ($d['from'] ?? '')), strtoupper((string) ($d['to'] ?? '')), (string) (int) ($d['amount'] ?? 0), (string) ($d['cle'] ?? '')],
            // Un multi-envoi : toutes ses lignes (la signature ne vaut que pour CETTE liste).
            'multi' => ['multi', (string) ($d['genre'] ?? ''), strtoupper((string) ($d['devise'] ?? 'TRX')), (string) ($d['cle'] ?? ''),
                hash('sha256', (string) json_encode(array_map(fn ($l) => ($d['genre'] ?? '') === 'crypto'
                    ? [trim((string) ($l['adresse'] ?? '')), number_format((float) ($l['montant'] ?? 0), 6, '.', '')]
                    : [strtoupper((string) ($l['pays'] ?? '')), (string) ($l['methode'] ?? ''), (string) preg_replace('/\D+/', '', (string) ($l['telephone'] ?? '')), (string) (int) ($l['montant'] ?? 0)],
                    array_values((array) ($d['lignes'] ?? [])))))],
            default => ['retrait-crypto', strtoupper((string) ($d['devise'] ?? 'TRX')), number_format((float) ($d['montant'] ?? 0), 6, '.', ''),
                trim((string) ($d['adresse'] ?? '')), (string) ($d['cle'] ?? '')],
        });
    }

    /** Le défi biométrique de ce retrait ; null si l'appareil n'a pas la biométrie. */
    public static function defi(User $u, string $sorte, array $d): ?array
    {
        return Biometrie::optionsConfirmation($u, self::objet($sorte, $d));
    }

    /**
     * Vérifie la confirmation AVANT le retrait. Null si c'est bon ; sinon la réponse
     * à renvoyer (« pin » : la fenêtre garde le clavier et affiche le message).
     */
    public static function refus(User $u, string $sorte, array $d): ?JsonResponse
    {
        try {
            if ((string) ($d['pin'] ?? '') === TchinPin::BIOMETRIE) {
                Biometrie::verifier($u, (array) ($d['bio'] ?? []), self::objet($sorte, $d));
                TchinPin::accorderBiometrie($u);
            }
            TchinPin::verifier($u, (string) ($d['pin'] ?? ''));
        } catch (\DomainException $e) { // TchinPinRefuse compris
            return response()->json(['ok' => false, 'pin' => true, 'message' => $e->getMessage()], 422);
        }

        return null;
    }
}
