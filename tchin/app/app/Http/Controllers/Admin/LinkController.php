<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\PaymentLink;
use Illuminate\Http\Request;

class LinkController extends Controller
{
    public function index(Request $request)
    {
        $q      = trim((string) $request->input('q', ''));
        $env    = $request->input('env');
        $active = $request->input('active');

        $links = PaymentLink::with('user:id,business_name,email', 'apiApp:id,name')
            ->withCount('transactions')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                    ->orWhere('token', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('business_name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
            }))
            ->when(in_array($env, ['live', 'sandbox'], true), fn ($query) => $query->where('env', $env))
            ->when($active === '1', fn ($query) => $query->where('active', true))
            ->when($active === '0', fn ($query) => $query->where('active', false))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.links', compact('links', 'q', 'env', 'active'));
    }

    /** Active/désactive un lien de paiement (ex. lien frauduleux). */
    public function toggle(PaymentLink $link)
    {
        $link->active = ! $link->active;
        $link->save();
        AdminAuditLog::record($link->active ? 'link.enable' : 'link.disable', $link, ['token' => $link->token, 'title' => $link->title]);

        return back()->with('ok', 'Lien « '.$link->title.' » '.($link->active ? 'réactivé' : 'désactivé').'.');
    }
}
