<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->session()->get('admin_id')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $admin = Admin::where('username', $data['username'])->first();

        // Vérification à temps constant : on hash toujours (contre un condensat factice si le
        // compte n'existe pas) pour ne pas révéler l'existence d'un identifiant par le timing.
        $hash = $admin?->password ?: '$2y$12$'.str_repeat('.', 53);
        if (! Hash::check($data['password'], $hash) || ! $admin) {
            return back()->withErrors(['username' => 'Identifiants incorrects.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->put('admin_id', $admin->id);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('admin_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
