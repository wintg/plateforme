<?php

namespace App\Services;

use App\Models\LetouAction;
use App\Models\LetouDiscussion;
use App\Models\LetouMessage;
use App\Models\LetouPiece;
use App\Models\TelegramCompte;
use App\Models\User;
use App\Support\CompteActif;
use App\Support\TchinPin;
use App\Support\TchinPinRefuse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * La mini app Telegram de Letou (4 nov. 2026, refaite à sa demande) : SEULEMENT l'assistant, dans Telegram, aucune
 * autre page du site. L'identité vient des initData signées par Telegram (TelegramAppController), jamais d'une
 * session. Les mêmes règles que la discussion Telegram (TelegramAssistant) et que Letou sur tchin.tech :
 * - sans compte, ou compte non vérifié : l'assistance publique (TelegramAssistant::reponsePublique) ;
 * - suspendu : comprendre et demander le déblocage (LetouAgent::$suspendu) ;
 * - vérifié : Letou complet ; une action se confirme par un bouton, l'argent qui sort par le Tchin PIN (clavier de
 *   la mini app : les chiffres vont au serveur, jamais au modèle ni en base).
 * La discussion est la même que celle de la conversation Telegram (TelegramCompte::discussion_id).
 */
class TelegramMiniApp
{
    // ------------------------------------------------------------------ l'état

    public static function etat(TelegramCompte $c, array $tg): array
    {
        $u = self::utilisateur($c);
        $letou = $u && ($u->blocked || CompteActif::pourIA($u));
        $messages = [];
        if ($letou && $c->discussion_id && ($d = LetouDiscussion::where('user_id', $u->id)->find($c->discussion_id))) {
            $messages = LetouMessage::where('discussion_id', $d->id)->where('live', false)->orderByDesc('id')->take(40)->get()->reverse()
                ->map(fn ($m) => self::message($m))->filter()->values()->all();
        }

        return [
            'ok' => true,
            'prenom' => self::prenom((string) ($tg['first_name'] ?? '')),
            'compte' => $u ? [
                'tchin_id' => (string) ($u->tchinId() ?: ''), 'entreprise' => (string) ($u->business_name ?: ''), 'email' => TelegramAssistant::masquer((string) $u->email),
                'identite' => (string) ($u->kyc_status ?? 'none'), 'suspendu' => (bool) $u->blocked,
            ] : null,
            'mode' => $letou ? 'letou' : 'public',
            'messages' => $messages,
            'idees' => self::idees($u, $letou),
        ];
    }

    /** Le compte relié, s'il l'est encore (fermé ou 30 jours sans activité : délié, comme la discussion). */
    public static function utilisateur(TelegramCompte $c): ?User
    {
        if (! $c->user_id) {
            return null;
        }
        $u = User::find($c->user_id);
        if (! $u || $u->closed_at || ($c->vu_le && $c->vu_le->lt(now()->subDays(TelegramAssistant::SANS_ACTIVITE_JOURS)))) {
            $c->delier();

            return null;
        }

        return $u;
    }

    private static function prenom(string $p): string
    {
        $p = trim(Str::before($p, ' '));

        return $p !== '' && mb_strtoupper($p) === $p ? mb_convert_case($p, MB_CASE_TITLE) : $p;
    }

    /** Quelques idées pour commencer, selon le compte. */
    private static function idees(?User $u, bool $letou): array
    {
        if ($letou && $u->blocked) {
            return ['Pourquoi mon compte est suspendu ?', 'Demander le déblocage'];
        }
        if ($letou) {
            return ['Mes soldes', 'Mes ventes de la semaine', 'Créer un lien de paiement', 'Faire un retrait'];
        }
        if ($u) {
            return ['Comment vérifier mon identité ?', 'Quels sont les frais ?', 'Comment retirer mon argent ?'];
        }

        return ['Quels sont les frais ?', 'Mon paiement n’est pas arrivé', 'Comment retirer mon argent ?', 'Comment créer un compte ?'];
    }

    // ------------------------------------------------------------------ un message

    /** Le message écrit (et ses pièces jointes) : la réponse de Letou, ou de l'assistance publique. */
    public static function envoyer(TelegramCompte $c, string $texte, array $fichiers): array
    {
        $u = self::utilisateur($c);
        self::limite($c, $u);
        $c->forceFill(['vu_le' => now(), 'messages' => $c->messages + 1])->save();
        $letou = $u && ($u->blocked || CompteActif::pourIA($u));
        if (! LetouAgent::pret()) {
            throw new \DomainException('Letou se repose pour le moment. Réessayez dans un instant.');
        }

        // Sans compte, ou non vérifié : l'assistance publique (une photo au plus, pas de document).
        if (! $letou) {
            $image = collect($fichiers)->first(fn (UploadedFile $f) => str_starts_with((string) $f->getMimeType(), 'image/'));
            if ($texte === '' && ! $image) {
                throw new \DomainException('Pour que je lise un document, connectez votre compte Tchin vérifié.');
            }
            $md = TelegramAssistant::reponsePublique($c, $u, $texte, $image);
            if ($md === null) {
                throw new \DomainException('Je ne peux pas répondre pour le moment. Réessayez dans un instant.');
            }

            return ['messages' => [['role' => 'letou', 'html' => implode("\n\n", TelegramAssistant::morceaux($md))]]];
        }

        // Letou : la même discussion que la conversation Telegram.
        $d = $c->discussion_id ? LetouDiscussion::where('user_id', $u->id)->find($c->discussion_id) : null;
        if ($d) {
            $q = LetouAction::where('discussion_id', $d->id)->where('statut', 'attente')->whereIn('outil', LetouAgent::INTERACTIONS)->latest('id')->first();
            if ($q && $texte !== '' && ! $fichiers) {
                return self::repondre($c, $q->id, Str::limit($texte, 500, ''));
            }
            TelegramAssistant::abandonnerTout($c);
        } else {
            $d = LetouDiscussion::create(['user_id' => $u->id]);
            $c->forceFill(['discussion_id' => $d->id])->save();
        }
        $pieces = collect();
        foreach ($fichiers as $f) {
            $pieces->push(LetouAgent::garder($u, $f)); // \DomainException si le fichier n'est pas accepté
        }
        $nouvelle = ! LetouMessage::where('discussion_id', $d->id)->exists();
        $moi = LetouMessage::create(['discussion_id' => $d->id, 'role' => 'moi', 'texte' => $texte]);
        if ($pieces->isNotEmpty()) {
            LetouPiece::whereIn('id', $pieces->pluck('id'))->update(['message_id' => $moi->id]);
        }
        $moi->load('pieces');
        LetouAgent::$canal = 'telegram';
        try {
            $rep = LetouAgent::repondre($d, $moi);
        } catch (\RuntimeException|\DomainException $e) {
            throw new \DomainException($e->getMessage());
        }
        if ($nouvelle || ! $d->fresh()->titre) {
            try {
                LetouAgent::titrer($d, $texte !== '' ? $texte : 'Pièces jointes', (string) $rep->texte);
            } catch (\Throwable $e) {
            }
        }

        return ['messages' => self::sortie($c, $rep)];
    }

    /** Les limites de la discussion Telegram (mêmes compteurs). */
    private static function limite(TelegramCompte $c, ?User $u): void
    {
        $cle = 'tg-limite:'.$c->chat_id;
        if (RateLimiter::tooManyAttempts($cle, TelegramAssistant::PAR_HEURE)) {
            throw new \DomainException('Beaucoup de messages en peu de temps : je reprends dans '.max(1, (int) ceil(RateLimiter::availableIn($cle) / 60)).' min.');
        }
        RateLimiter::hit($cle, 3600);
        if (! $u) {
            $jour = 'tg-public:'.now()->format('Ymd');
            \Illuminate\Support\Facades\Cache::add($jour, 0, now()->endOfDay());
            if ((int) \Illuminate\Support\Facades\Cache::increment($jour) > TelegramAssistant::PUBLIC_PAR_JOUR) {
                throw new \DomainException('Beaucoup de monde m’écrit aujourd’hui. Réessayez un peu plus tard.');
            }
        }
    }

    // ------------------------------------------------------------------ une action, une question

    /** Oui ou Non sur une action ; le Tchin PIN quand de l'argent sort. */
    public static function action(TelegramCompte $c, int $id, bool $oui, string $pin = ''): array
    {
        [$u, $a] = self::enAttente($c, $id);
        if (in_array($a->outil, LetouAgent::INTERACTIONS, true)) {
            if ($oui) {
                throw new \DomainException('Répondez à la question.');
            }
            $a->forceFill(['statut' => 'annule'])->save();

            return self::apres($c, $a, 'Il a passé la question sans répondre : continue sans cette information, ou propose autre chose.');
        }
        if (! $oui) {
            $a->forceFill(['statut' => 'annule'])->save();

            return self::apres($c, $a, 'Il a annulé : rien n’a été fait. Dis-le en une phrase courte et demande ce qu’il veut à la place.');
        }
        if (in_array($a->outil, TelegramAssistant::PAS_SUR_TELEGRAM, true)) {
            $a->forceFill(['statut' => 'annule'])->save();

            return self::apres($c, $a, 'Pas possible dans Telegram : dis-lui de le faire sur https://tchin.tech (Paramètres ou Letou).');
        }
        if (LetouAgent::avecPin($a)) {
            if (! TchinPin::defini($u)) {
                $a->forceFill(['statut' => 'annule'])->save();

                return self::apres($c, $a, 'Pas fait : il n’a pas encore de Tchin PIN. Dis-lui de le créer sur https://tchin.tech/parametres (Sécurité), puis de revenir.');
            }
            if (! preg_match('/^\d{'.TchinPin::CHIFFRES.'}$/', $pin)) {
                return ['pin' => true];
            }
            try {
                TchinPin::verifier($u, $pin);
            } catch (TchinPinRefuse $e) {
                if (str_contains($e->getMessage(), 'bloqué')) {
                    $a->forceFill(['statut' => 'annule'])->save();

                    return self::apres($c, $a, 'Pas fait : '.$e->getMessage()) + ['alerte' => $e->getMessage()];
                }

                return ['pin' => true, 'message' => $e->getMessage()];
            }
        }
        try {
            $res = LetouAgent::executer($u, $a, $pin);
            unset($res['_secret']); // la clé secrète ne passe jamais par Telegram
            $a->forceFill(['statut' => 'fait', 'resultat' => ['autres' => (($a->resultat ?? [])['autres'] ?? []), 'action' => $res]])->save();
            $sortie = json_encode(['fait' => true] + $res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (! empty($res['_compte_supprime'])) {
                $c->delier();

                return ['deconnecte' => true, 'carte' => self::carte(LetouAgent::carte($a->fresh()))];
            }
        } catch (TchinPinRefuse $e) {
            return ['pin' => true, 'message' => $e->getMessage()];
        } catch (\DomainException $e) {
            $a->forceFill(['statut' => 'echoue', 'resultat' => ['autres' => (($a->resultat ?? [])['autres'] ?? []), 'erreur' => $e->getMessage()]])->save();
            $sortie = json_encode(['fait' => false, 'erreur' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        Log::info('letou.action', ['user' => $u->id, 'action' => $a->id, 'outil' => $a->outil, 'statut' => $a->statut, 'canal' => 'telegram-app']);

        return self::apres($c, $a, $sortie);
    }

    /** La réponse à une question (un choix touché, ou écrite) ou à une demande de code. */
    public static function repondre(TelegramCompte $c, int $id, string $reponse): array
    {
        [, $a] = self::enAttente($c, $id);
        if (! in_array($a->outil, LetouAgent::INTERACTIONS, true)) {
            throw new \DomainException('Cette demande n’attend pas de réponse écrite.');
        }
        $reponse = trim(Str::limit($reponse, 500, ''));
        if ($reponse === '') {
            throw new \DomainException('Écrivez votre réponse.');
        }
        $a->forceFill(['statut' => 'fait', 'resultat' => ['autres' => (($a->resultat ?? [])['autres'] ?? []), 'reponse' => $reponse]])->save();
        $code = $a->outil === 'demander_code';
        LetouMessage::create(['discussion_id' => $a->discussion_id, 'role' => 'moi', 'texte' => $code ? str_repeat('•', min(8, mb_strlen($reponse))) : $reponse]);

        return self::apres($c, $a, 'Réponse du marchand : '.$reponse) + ['moi' => $code ? str_repeat('•', min(8, mb_strlen($reponse))) : $reponse];
    }

    /** L'action ou la question en attente, à ce compte et dans cette discussion. */
    private static function enAttente(TelegramCompte $c, int $id): array
    {
        $u = self::utilisateur($c);
        $a = $u ? LetouAction::where('user_id', $u->id)->find($id) : null;
        if (! $a || $a->statut !== 'attente' || (int) $a->discussion_id !== (int) $c->discussion_id || ! ($u->blocked || CompteActif::pourIA($u))) {
            throw new \DomainException('Cette demande n’attend plus de réponse.');
        }
        $c->forceFill(['vu_le' => now()])->save();

        return [$u, $a];
    }

    /** Letou reprend après la réponse : la carte mise à jour et sa suite. */
    private static function apres(TelegramCompte $c, LetouAction $a, string $sortie): array
    {
        LetouAgent::$canal = 'telegram';
        try {
            $rep = LetouAgent::continuer($a, $sortie);
        } catch (\Throwable $e) {
            Log::warning('telegram.app', ['action' => $a->id, 'erreur' => Str::limit($e->getMessage(), 300)]);
            $rep = LetouMessage::create(['discussion_id' => $a->discussion_id, 'role' => 'letou', 'texte' => $a->statut === 'fait' ? 'C’est fait.' : 'C’est noté.']);
        }

        return ['carte' => self::carte(LetouAgent::carte($a->fresh())), 'messages' => self::sortie($c, $rep)];
    }

    // ------------------------------------------------------------------ le compte

    public static function nouveau(TelegramCompte $c): void
    {
        TelegramAssistant::abandonnerTout($c);
        $c->forceFill(['discussion_id' => null, 'reponse_id' => null])->save();
    }

    public static function deconnecter(TelegramCompte $c): void
    {
        TelegramAssistant::abandonnerTout($c);
        $c->delier();
    }

    // ------------------------------------------------------------------ ce que la page reçoit

    /** La réponse de Letou pour la page ; un fichier préparé (PDF, Excel) part dans la discussion Telegram. */
    private static function sortie(TelegramCompte $c, LetouMessage $m): array
    {
        $l = [];
        if ($x = self::message($m)) {
            $l[] = $x;
        }
        foreach ((array) ($m->visuels ?? []) as $v) {
            if (($v['type'] ?? '') === 'fichier' && ! empty($v['piece']) && ($p = LetouPiece::find($v['piece'])) && is_file($chemin = Storage::disk('local')->path($p->chemin))) {
                $r = TelegramAssistant::api('sendDocument', ['chat_id' => $c->chat_id, 'caption' => Str::limit((string) ($v['titre'] ?? $p->nom), 200)], ['document', $chemin, $p->nom]);
                $l[] = ['role' => 'note', 'html' => ($r['ok'] ?? false) ? '📎 Je vous ai envoyé « '.e($p->nom).' » dans la discussion Telegram.' : 'Le fichier « '.e($p->nom).' » n’a pas pu partir. Réessayez.'];
            }
        }

        return $l;
    }

    private static function message(LetouMessage $m): ?array
    {
        $t = trim((string) $m->texte);
        $carte = null;
        if (! empty($m->carte['action']) && ($a = LetouAction::find($m->carte['action']))) {
            $carte = self::carte(LetouAgent::carte($a));
        }
        if ($t === '' && ! $carte) {
            return null;
        }

        return ['id' => $m->id, 'role' => $m->role === 'moi' ? 'moi' : 'letou',
            'html' => $t === '' ? '' : ($m->role === 'moi' ? e($t) : implode("\n\n", TelegramAssistant::morceaux($t))), 'carte' => $carte];
    }

    /** La carte d'une action ou d'une question, ce que la page en montre. */
    private static function carte(array $k): array
    {
        return array_intersect_key($k, array_flip(['action', 'outil', 'statut', 'type', 'titre', 'lignes', 'pin', 'question', 'options', 'autre', 'exemple', 'resultat']));
    }
}
