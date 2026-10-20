<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Services\OperatorStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class OperatorController extends Controller
{
    public function index()
    {
        $countries = [];
        foreach (config('operators.countries') as $c) {
            $methods = [];
            foreach (config('operators.methods.'.$c['code'], []) as $m) {
                $methods[] = [
                    'code'         => $m['code'],
                    'name'         => $m['name'],
                    'img'          => asset('images/operators/'.$m['img']),
                    'configActive' => (bool) ($m['active'] ?? false),
                    // Encaisser et verser sont deux canaux distincts chez le
                    // fournisseur : l'un peut tomber sans l'autre.
                    'down'         => OperatorStatus::isDown($m['code']),
                    'fails'        => (int) Cache::get('op_fail:'.$m['code'], 0),
                    'outDown'      => OperatorStatus::isPayoutDown($m['code']),
                    'outFails'     => (int) Cache::get('op_out_fail:'.$m['code'], 0),
                    // Ce réseau sait-il seulement verser ? Certains n'ont aucun
                    // mode de retrait chez le fournisseur : ce n'est pas une panne.
                    'outSupported' => ($m['payout'] ?? true) !== false,
                    'sonde'        => OperatorStatus::dernierSondage($m['code']),
                ];
            }
            $countries[] = ['code' => $c['code'], 'name' => $c['name'], 'methods' => $methods];
        }

        return view('admin.operators', compact('countries'));
    }

    /** Coupe-circuit manuel : coupe (down=1) ou rétablit (down=0) un moyen de paiement. */
    public function toggle(Request $request)
    {
        $codes = collect(config('operators.methods'))->flatten(1)->pluck('code')->all();
        $data = $request->validate([
            'code'  => ['required', 'string', Rule::in($codes)],
            'down'  => 'required|boolean',
            'canal' => ['nullable', Rule::in(['in', 'out'])],
        ]);

        $canal = $data['canal'] ?? 'in';
        $down  = (bool) $data['down'];

        if ($canal === 'out') {
            OperatorStatus::forcePayoutDown($data['code'], $down);
        } else {
            OperatorStatus::forceDown($data['code'], $down);
        }

        AdminAuditLog::record('operator.'.$canal.'.'.($down ? 'down' : 'up'), null, ['code' => $data['code']]);

        return back()->with('ok', ($canal === 'out' ? 'Versements ' : 'Encaissements ')
            .($down ? 'coupés' : 'rétablis').' : '.$data['code']
            .($down ? ' — les marchands vérifiés sont prévenus par mail.' : ''));
    }
}
