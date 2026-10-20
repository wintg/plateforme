<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminUserController extends Controller
{
    public function index()
    {
        $admins = Admin::orderBy('username')->get();

        return view('admin.admins', ['admins' => $admins, 'currentId' => session('admin_id')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:40|unique:admins,username',
            'password' => 'required|string|min:6|max:100',
        ]);

        $admin = Admin::create([
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
        ]);
        AdminAuditLog::record('admin.create', null, ['username' => $admin->username]);

        return back()->with('ok', 'Administrateur « '.$admin->username.' » créé.');
    }

    public function password(Request $request, Admin $admin)
    {
        $data = $request->validate(['password' => 'required|string|min:6|max:100']);

        $admin->password = Hash::make($data['password']);
        $admin->save();
        AdminAuditLog::record('admin.password', null, ['username' => $admin->username]);

        return back()->with('ok', 'Mot de passe de « '.$admin->username.' » mis à jour.');
    }

    public function destroy(Admin $admin)
    {
        if ($admin->id === session('admin_id')) {
            return back()->withErrors(['admin' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }
        if (Admin::count() <= 1) {
            return back()->withErrors(['admin' => 'Impossible de supprimer le dernier administrateur.']);
        }

        $u = $admin->username;
        $admin->delete();
        AdminAuditLog::record('admin.delete', null, ['username' => $u]);

        return back()->with('ok', 'Administrateur « '.$u.' » supprimé.');
    }
}
