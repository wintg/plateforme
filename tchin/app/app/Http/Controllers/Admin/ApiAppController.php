<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\ApiApp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiAppController extends Controller
{
    /** Liste de toutes les applications API créées par les marchands (vue admin). */
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));

        $apps = ApiApp::query()
            ->with('user:id,business_name,email,blocked')
            ->withCount(['paymentLinks', 'transactions'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('public_key', 'like', "%{$q}%")
                        ->orWhereHas('user', function ($u) use ($q) {
                            $u->where('business_name', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.apps', ['apps' => $apps, 'q' => $q]);
    }

    /** Régénère la clé secrète (révoque l'ancienne). */
    public function revoke(ApiApp $app)
    {
        $new = 'tchin_sk_'.Str::random(40);
        $app->secret_key = $new;
        $app->save();
        AdminAuditLog::record('apiapp.revoke', $app, ['name' => $app->name, 'user_id' => $app->user_id]);

        // Révélation UNIQUE : la nouvelle clé n'est affichée qu'ici (flash), à transmettre au marchand.
        return back()
            ->with('ok', 'Clé secrète régénérée pour « '.$app->name.' ». L’ancienne ne fonctionne plus.')
            ->with('new_secret_id', $app->id)
            ->with('new_secret_key', $new);
    }
}
