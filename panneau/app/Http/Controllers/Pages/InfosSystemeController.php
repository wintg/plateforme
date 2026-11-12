<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use App\Support\Module;
use Illuminate\Http\Request;

/** Infos système : la machine et les versions des logiciels (module serveur/modules/infos_systeme.py, lecture seule). */
class InfosSystemeController extends Controller
{
    public function index(Request $request)
    {
        return view('pages.infos-systeme.index', ['etat' => Module::rafraichir('infos_systeme', $request->user(), 300)]);
    }
}
