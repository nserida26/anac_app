<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Liste des comptes, avec recherche libre et filtre par rôle.
     *
     * Les filtres sont appliqués en base (et non côté client) afin de rester
     * cohérents avec la liste des demandes d'autorisation et de tenir la charge
     * si le nombre de comptes augmente. La pagination conserve les filtres via
     * withQueryString().
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $selectedRoles = array_values(array_filter((array) $request->input('roles', [])));

        // Nombre d'éléments par page : liste fermée, valeur par défaut sûre.
        $perPageOptions = [10, 15, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, $perPageOptions, true)) {
            $perPage = 15;
        }

        $users = User::with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('email', 'like', '%' . $search . '%');
            })
            ->when(!empty($selectedRoles), function ($query) use ($selectedRoles) {
                $query->whereHas('roles', function ($roleQuery) use ($selectedRoles) {
                    $roleQuery->whereIn('name', $selectedRoles);
                });
            })
            ->orderBy('email')
            ->paginate($perPage)
            ->withQueryString();

        $roles = Role::orderBy('name')->get();
        $activeFilterCount = count($selectedRoles);

        return view('admin.users.index', compact('users', 'roles', 'activeFilterCount', 'perPageOptions', 'perPage'));
    }

    /**
     * Réinitialise le mot de passe d'un compte.
     *
     * Action réservée à l'administrateur (cf. middleware de la route) : elle ne
     * demande pas le mot de passe actuel, contrairement à la mise à jour par le
     * titulaire du compte.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', __('trans.password_updated'));
    }
 
    // Store a new user
    public function store(Request $request)
    {
        $request->validate([
            
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
            'roles' => 'array',
        ]);

        $user = User::create([
            
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        if ($request->roles) {
            $user->assignRole($request->roles);
        }
        $user->markEmailAsVerified();

        return redirect()->route('users.index')->with('success', 'User created successfully');
    }

    // Update a user
    public function update(Request $request, User $user)
    {
        $request->validate([
            
            'email' => "required|email|unique:users,email,{$user->id}",
            'roles' => 'array',
        ]);

        $user->update([
            
            'email' => $request->email,
        ]);

        $user->syncRoles($request->roles);
        $user->markEmailAsVerified();

        return redirect()->route('users.index')->with('success', 'User updated successfully');
    }

    // Delete a user
    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('users.index')->with('success', 'User deleted successfully');
    }

    // Assign roles to a user
    public function assignRoles(Request $request, User $user)
    {
        $request->validate(['roles' => 'array']);
        $user->syncRoles($request->roles);

        return redirect()->back()->with('success', 'Roles assigned successfully');
    }
}
