<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Porte une notification jusqu'au serveur du marchand, quitte à insister.
 *
 * Un seul essai ne suffit pas : un redémarrage, une coupure d'une seconde, et
 * le marchand ne saura jamais qu'il a été payé. On réessaie donc cinq fois, de
 * plus en plus espacé, et on considère l'affaire close dès qu'il répond
 * correctement — n'importe quel code 2xx.
 *
 * L'échec définitif est journalisé et reste rattrapable : le marchand peut
 * toujours interroger l'API sur le statut de la transaction.
 */
class NotifierMarchand implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Cinq passages en tout, étalés sur une dizaine de minutes. */
    public $tries = 5;

    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function __construct(
        public string $url,
        public array $data,
        public array $entetes,
    ) {}

    public function handle(): void
    {
        $r = Http::timeout(15)->withHeaders($this->entetes)->asForm()
            ->post($this->url, ['data' => $this->data]);

        if ($r->successful()) {
            return;
        }

        // Un code d'erreur est une raison de réessayer : le serveur du marchand
        // est peut-être en train de redémarrer.
        Log::warning('Webhook marchand : '.$this->url.' a répondu '.$r->status()
            .' (essai '.$this->attempts().'/'.$this->tries.')');

        throw new \RuntimeException('Webhook marchand refusé : HTTP '.$r->status());
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Webhook marchand abandonné après '.$this->tries.' essais : '
            .$this->url.' — '.$e->getMessage()
            .' | jeton '.($this->data['token'] ?? '?'));
    }
}
