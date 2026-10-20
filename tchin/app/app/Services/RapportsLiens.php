<?php

namespace App\Services;

use App\Models\PaymentLink;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Le rapport du soir des liens de paiement (18 oct. 2026) : pour chaque marchand qui a eu de
 * l'activité réelle sur ses liens dans la journée, les chiffres par lien (visites, paiements
 * réussis, échoués, encaissé, réseaux), les conseils de Letou (modèle « rapport » de l'admin),
 * en PDF, avec le CSV des transactions du jour, par e-mail.
 */
class RapportsLiens
{
    /** Une visite de plus sur la page d'un lien (compteur du jour). */
    public static function visite(PaymentLink $l): void
    {
        try {
            DB::statement('INSERT INTO liens_visites (payment_link_id, jour, vues) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE vues = vues + 1', [$l->id, now()->fuseau()->toDateString()]);
        } catch (\Throwable) {
        }
    }

    /** Les chiffres du jour d'un marchand, lien par lien. */
    public static function donnees(User $u, Carbon $jour): array
    {
        [$debut, $fin] = [$jour->copy()->startOfDay()->utc(), $jour->copy()->endOfDay()->utc()];
        $txs = Transaction::where('user_id', $u->id)->where('env', 'live')->whereNotNull('payment_link_id')
            ->whereIn('type', ['payment', 'payin'])->whereBetween('created_at', [$debut, $fin])->orderBy('created_at')->get();
        $liens = PaymentLink::whereIn('id', $txs->pluck('payment_link_id')->unique())->get()->keyBy('id');
        $visites = DB::table('liens_visites')->whereIn('payment_link_id', $liens->keys())->where('jour', $jour->toDateString())->pluck('vues', 'payment_link_id');

        $parLien = [];
        foreach ($txs->groupBy('payment_link_id') as $id => $lot) {
            $ok = $lot->where('status', 'completed');
            $parLien[] = [
                'titre' => $liens[$id]->title ?? 'Lien',
                'visites' => (int) ($visites[$id] ?? 0),
                'essais' => $lot->count(),
                'reussis' => $ok->count(),
                'echoues' => $lot->whereIn('status', ['failed', 'cancelled'])->count(),
                'encaisse' => (int) $ok->sum('amount'),
                'net' => (int) $ok->sum('net'),
                'reseaux' => $lot->groupBy('method')->map(fn ($g, $m) => Payments::methodName((string) $m).' '.$g->where('status', 'completed')->count().'/'.$g->count())->values()->all(),
            ];
        }

        return ['jour' => $jour, 'liens' => $parLien, 'transactions' => $txs,
            'total' => ['essais' => $txs->count(), 'reussis' => $txs->where('status', 'completed')->count(), 'encaisse' => (int) $txs->where('status', 'completed')->sum('amount'), 'net' => (int) $txs->where('status', 'completed')->sum('net')]];
    }

    /** Les conseils de Letou sur la journée (ou rien sans clé). */
    public static function conseils(User $u, array $d): ?string
    {
        $resume = collect($d['liens'])->map(fn ($l) => '- '.$l['titre'].' : '.$l['visites'].' visites, '.$l['essais'].' paiements tentés, '.$l['reussis'].' réussis, '.$l['echoues'].' échoués, '
            .number_format($l['encaisse'], 0, ',', ' ').' F encaissés ; réseaux (réussis/essais) : '.implode(', ', $l['reseaux']))->implode("\n");

        return Letou::demander(
            "Tu es Letou, l'assistant de Tchin. Tu écris le rapport du soir d'un marchand sur ses liens de paiement. En français simple, "
            ."en 3 à 5 conseils concrets et numérotés (1 à 2 phrases chacun), à partir des chiffres : taux de conversion visites → paiements, échecs par réseau, "
            ."prix, description, partage du lien, relances. Pas de tiret long (—), seulement « - ». Pas de chiffres inventés. Commence par une phrase de bilan.",
            "Marchand : ".($u->business_name ?: 'marchand')."\nJour : ".$d['jour']->translatedFormat('l j F Y')."\n".$resume."\n\nExpérience des autres marchands :\n".Letou::experience(),
            Letou::modeleRapport(),
            900
        );
    }

    /** Le CSV des transactions du jour. */
    public static function csv(array $d): string
    {
        $f = fopen('php://temp', 'w+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Heure', 'Lien', 'Statut', 'Montant', 'Frais', 'Net', 'Moyen', 'Pays', 'Téléphone', 'E-mail', 'Référence'], ';');
        $titres = PaymentLink::whereIn('id', $d['transactions']->pluck('payment_link_id')->unique())->pluck('title', 'id');
        foreach ($d['transactions'] as $t) {
            fputcsv($f, [
                $t->created_at->fuseau()->format('H:i'), $titres[$t->payment_link_id] ?? '', ['completed' => 'Réussi', 'pending' => 'En attente', 'failed' => 'Échoué', 'cancelled' => 'Annulé'][$t->status] ?? $t->status,
                $t->amount, $t->fee, $t->net, $t->method_name, $t->country, $t->customer_phone, str_ends_with((string) $t->customer_email, '@pay.tchin.tech') ? '' : $t->customer_email, $t->provider_token,
            ], ';');
        }
        rewind($f);

        return (string) stream_get_contents($f);
    }

    /** Le PDF du rapport. */
    public static function pdf(User $u, array $d, ?string $conseils): string
    {
        // Au format du kit (documents/tchin_document_gabarit.html) : papier à en-tête, Slabo (resources/kit).
        $html = view('pdf.rapport-liens', ['u' => $u, 'd' => $d, 'conseils' => $conseils])->render();
        $polices = storage_path('fonts');
        if (! is_dir($polices)) {
            @mkdir($polices, 0775, true);
        }
        $o = new \Dompdf\Options();
        $o->setChroot([base_path()]);
        $o->setFontDir($polices);
        $o->setFontCache($polices);
        $o->setIsRemoteEnabled(false);
        $o->setDefaultFont('Slabo 27px');
        $dompdf = new \Dompdf\Dompdf($o);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        // Le numéro de page, en bas à droite dans le cadre, comme le gabarit (« 1 / 2 »).
        $police = $dompdf->getFontMetrics()->getFont('Slabo 13px') ?: $dompdf->getFontMetrics()->getFont('serif');
        $dompdf->getCanvas()->page_text(494, 760, '{PAGE_NUM} / {PAGE_COUNT}', $police, 8.6, [0.431, 0.345, 0.275]);

        return (string) $dompdf->output();
    }

    /** Le passage du soir : un rapport par marchand actif aujourd'hui. */
    public static function envoyer(?Carbon $jour = null, ?int $seulement = null): int
    {
        $jour ??= now()->fuseau();
        [$debut, $fin] = [$jour->copy()->startOfDay()->utc(), $jour->copy()->endOfDay()->utc()];
        $ids = Transaction::where('env', 'live')->whereNotNull('payment_link_id')->whereIn('type', ['payment', 'payin'])
            ->whereBetween('created_at', [$debut, $fin])->when($seulement, fn ($q) => $q->where('user_id', $seulement))->distinct()->pluck('user_id');
        $n = 0;
        foreach (User::whereIn('id', $ids)->get() as $u) {
            if (! filter_var((string) $u->email, FILTER_VALIDATE_EMAIL) || ! ($u->notif_actives ?? true) || ! \Illuminate\Support\Facades\Cache::add('rapport_liens_'.$u->id.'_'.$jour->toDateString(), 1, now()->addDays(2))) {
                continue;
            }
            try {
                $d = self::donnees($u, $jour);
                $conseils = self::conseils($u, $d);
                Mail::to($u->email)->send(new \App\Mail\RapportLiens($u, $d, $conseils, self::pdf($u, $d, $conseils), self::csv($d)));
                $n++;
            } catch (\Throwable $e) {
                Log::warning('Rapport liens #'.$u->id.' : '.$e->getMessage());
            }
        }

        return $n;
    }
}
