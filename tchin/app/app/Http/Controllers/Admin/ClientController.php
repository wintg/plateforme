<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ClientController extends Controller
{
    /** Clients = payeurs ayant RÉELLEMENT payé (live + complété), pas les tentatives échouées. */
    protected function paidBase()
    {
        return Transaction::whereNotNull('customer_email')->where('env', 'live')->where('status', 'completed');
    }

    public function index()
    {
        $clients = $this->paidBase()
            ->selectRaw('customer_email, MAX(customer_name) as customer_name, MAX(customer_phone) as customer_phone, COUNT(*) as tx, COALESCE(SUM(amount),0) as volume, MAX(created_at) as last_at')
            ->groupBy('customer_email')
            ->orderByDesc('last_at')
            ->paginate(30);

        $total = (clone $this->paidBase())->distinct('customer_email')->count('customer_email');

        return view('admin.clients', compact('clients', 'total'));
    }

    /** Envoi d'un email (HTML libre) à tous les clients. */
    public function email(Request $request)
    {
        $data = $request->validate([
            'subject' => 'required|string|max:150',
            'html'    => 'required|string',
        ]);

        $emails = $this->paidBase()
            ->pluck('customer_email')
            ->map(fn ($e) => strtolower(trim($e)))
            ->filter()
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            return back()->withErrors(['html' => 'Aucun client à contacter.']);
        }

        // Adresse d'expédition sûre (le To sert d'enveloppe ; les clients sont en BCC).
        $from = config('mail.from.address') ?: 'email@tchin.tech';

        try {
            foreach ($emails->chunk(40) as $chunk) {
                Mail::html($data['html'], function ($m) use ($chunk, $data, $from) {
                    $m->to($from)
                        ->bcc($chunk->all())
                        ->subject($data['subject']);
                });
            }
        } catch (\Throwable $e) {
            return back()->withErrors(['html' => 'Envoi échoué : '.$e->getMessage()]);
        }

        return back()->with('ok', 'Email envoyé à '.$emails->count().' client(s).');
    }
}
