<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class BankContract extends Model
{
    protected $fillable = [
        'user_id', 'reference', 'version', 'fields',
        'signature_path', 'pdf_path', 'signed_at', 'signed_ip', 'signed_agent',
    ];

    protected $casts = [
        'fields'    => 'array',
        'signed_at' => 'datetime',
    ];

    /**
     * Les informations que le titulaire renseigne dans le texte.
     * Le « type » commande le clavier ou le sélecteur proposé : on ne saisit pas
     * une date de naissance comme un nom.
     */
    public const CHAMPS = [
        'nom' => [
            'label' => 'Nom et prénoms', 'type' => 'texte',
            'aide' => 'Exactement comme sur votre pièce d’identité.',
            'exemple' => 'Awa Diop',
        ],
        'naissance' => [
            'label' => 'Date de naissance', 'type' => 'date',
            'aide' => 'Faites défiler pour choisir.',
            'exemple' => '12 mars 1994',
        ],
        'lieu_naissance' => [
            'label' => 'Lieu de naissance', 'type' => 'texte',
            'aide' => 'La ville suffit.',
            'exemple' => 'Lomé',
        ],
        'piece' => [
            'label' => 'Pièce d’identité', 'type' => 'piece',
            'aide' => 'Choisissez le type, puis saisissez le numéro.',
            'exemple' => 'CNI n° 1234567890',
            'options' => ['Carte nationale d’identité', 'Passeport', 'Carte consulaire', 'Permis de conduire'],
        ],
        'adresse' => [
            'label' => 'Adresse', 'type' => 'texte',
            'aide' => 'Ville et quartier suffisent.',
            'exemple' => 'Lomé, Bè-Kpota',
        ],
        'profession' => [
            'label' => 'Activité', 'type' => 'choix',
            'aide' => 'Ce que vous faites au quotidien.',
            'exemple' => 'Commerçante',
            'options' => ['Commerce', 'Artisanat', 'Agriculture', 'Transport', 'Restauration', 'Services', 'Salarié(e)', 'Étudiant(e)', 'Autre'],
        ],
        'telephone' => [
            'label' => 'Téléphone', 'type' => 'tel',
            'aide' => 'Le numéro rattaché à votre compte.',
            'exemple' => '90 12 34 56',
        ],
        'email' => [
            'label' => 'Adresse email', 'type' => 'email',
            'aide' => 'Celle où vous recevez vos justificatifs.',
            'exemple' => 'awa@example.com',
        ],
        'fait_a' => [
            'label' => 'Fait à', 'type' => 'texte',
            'aide' => 'La ville où vous signez.',
            'exemple' => 'Lomé',
        ],
    ];

    public function user() { return $this->belongsTo(User::class); }

    /** Le contrat du coffre (20 oct. 2026) : épargne et prêt retirés, le coffre seul. */
    public const VERSION = '2.0';

    /** Les informations reprises de la vérification d'identité (et du compte) : elles ne se modifient pas dans le contrat. */
    public const DU_KYC = ['nom', 'naissance', 'piece', 'telephone', 'email'];

    /**
     * Le contrat en cours du titulaire : la version 2.0, créée au besoin et préremplie avec sa
     * vérification d'identité (nom, naissance, pièce), son téléphone et son e-mail ; ce qu'il avait
     * déjà écrit dans une version précédente (lieu de naissance, adresse, activité, ville) est repris.
     * Les contrats 1.0 déjà signés restent tels quels (historique).
     */
    public static function courant(User $u): self
    {
        $c = self::where('user_id', $u->id)->where('version', self::VERSION)->latest('id')->first();
        if ($c) {
            // Pas encore signé : on garde les informations d'identité alignées sur le KYC.
            if (! $c->estSigne()) {
                $f = array_merge($c->fields ?? [], self::duKyc($u));
                if ($f !== ($c->fields ?? [])) {
                    $c->update(['fields' => $f]);
                }
            }

            return $c;
        }
        $ancien = self::where('user_id', $u->id)->latest('id')->first();
        $fields = array_merge(array_intersect_key($ancien?->fields ?? [], self::CHAMPS), self::duKyc($u));

        return self::create([
            'user_id' => $u->id, 'reference' => 'ctr_'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(18)),
            'version' => self::VERSION, 'fields' => $fields,
        ]);
    }

    /** Ce que la vérification d'identité approuvée et le compte disent du titulaire, au format des champs. */
    public static function duKyc(User $u): array
    {
        $f = [];
        $k = KycSubmission::where('user_id', $u->id)->where('status', 'approved')->latest('id')->first();
        if ($k) {
            $nom = trim(mb_convert_case(mb_strtolower((string) $k->prenom), MB_CASE_TITLE).' '.mb_strtoupper((string) $k->nom));
            if ($nom !== '') {
                $f['nom'] = $nom;
            }
            if ($k->date_naissance) {
                $d = \Illuminate\Support\Carbon::parse($k->date_naissance);
                $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
                $f['naissance'] = $d->day.' '.$mois[$d->month - 1].' '.$d->year;
            }
            if ($k->doc_numero) {
                $types = ['cni' => 'Carte nationale d’identité', 'passeport' => 'Passeport', 'permis' => 'Permis de conduire',
                    'carte_etudiant' => 'Carte d’étudiant', 'carte_electeur' => 'Carte d’électeur'];
                $f['piece'] = ($types[$k->doc_type] ?? 'Pièce d’identité').' n° '.$k->doc_numero;
            }
        }
        if (trim((string) $u->phone) !== '') {
            $f['telephone'] = trim((string) $u->phone);
        }
        if (trim((string) $u->email) !== '') {
            $f['email'] = trim((string) $u->email);
        }

        return $f;
    }

    /** Les champs verrouillés de ce contrat : ceux que le KYC et le compte ont remplis. */
    public static function verrouilles(self $c): array
    {
        $u = $c->user;

        return $u ? array_values(array_keys(array_intersect_key(self::duKyc($u), array_flip(self::DU_KYC)))) : [];
    }

    public function estSigne(): bool
    {
        return $this->signed_at !== null && $this->signature_path !== null;
    }

    /** Toutes les informations sont-elles renseignées ? */
    public function estComplet(): bool
    {
        $f = $this->fields ?? [];
        foreach (array_keys(self::CHAMPS) as $cle) {
            if (trim((string) ($f[$cle] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    public function champsRestants(): int
    {
        $f = $this->fields ?? [];
        $n = 0;
        foreach (array_keys(self::CHAMPS) as $cle) {
            if (trim((string) ($f[$cle] ?? '')) === '') { $n++; }
        }

        return $n;
    }

    public function signatureUrl(): ?string
    {
        return $this->signature_path ? Storage::disk('public')->url($this->signature_path) : null;
    }
}
