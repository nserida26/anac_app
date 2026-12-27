<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CompteService;
use App\Services\DonneesLieesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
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
            'password' => $this->reglesMotDePasse(),
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', __('trans.password_updated'));
    }
 
    /**
     * Crée un compte et envoie à son titulaire le lien de confirmation : son
     * espace reste fermé tant que l'adresse n'est pas confirmée.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            
            'email' => 'required|email|unique:users',
            'password' => $this->reglesMotDePasse(),
        ] + $this->reglesRoles(false), $this->messagesRoles());

        $user = User::create([
            
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        if ($request->roles) {
            $user->assignRole($request->roles);
        }

        return $user->envoyerLienVerification()
            ? redirect()->route('users.index')->with('success', __('trans.user_created'))
            : redirect()->route('users.index')->with('warning', __('trans.user_verification_failed'));
    }

    /**
     * Met à jour l'adresse et les rôles d'un compte. Seul un changement
     * d'adresse exige une nouvelle confirmation.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            
            'email' => "required|email|unique:users,email,{$user->id}",
        ] + $this->reglesRoles(), $this->messagesRoles());
        if ($this->perdRoleAdmin($request, $user)) {
            return redirect()->route('users.index')->with('error', __('trans.user_self_admin'));
        }

        $user->update([
            
            'email' => $request->email,
        ]);
        $lienEnvoye = $user->exigerNouvelleVerification();

        $user->syncRoles($request->roles);

        return $lienEnvoye
            ? redirect()->route('users.index')->with('success', __('trans.user_updated'))
            : redirect()->route('users.index')->with('warning', __('trans.user_verification_failed'));
    }

    /**
     * Renvoie le lien de confirmation au titulaire d'un compte non confirmé,
     * au plus une fois par minute pour un même compte.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\RedirectResponse
     */
    public function resendVerification(User $user)
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('warning', __('trans.user_already_verified'));
        }
        if ($user->estDesactive()) {
            return back()->with('warning', __('trans.user_disabled_no_mail'));
        }

        $cle = 'renvoi-verification:' . $user->id;
        if (RateLimiter::tooManyAttempts($cle, 1)) {
            return back()->with('warning', __('trans.user_verification_too_soon', ['email' => $user->email]));
        }

        if (! $user->envoyerLienVerification()) {
            return back()->with('error', __('auth.verification_send_failed'));
        }
        RateLimiter::hit($cle);

        return back()->with('success', __('trans.user_verification_resent', ['email' => $user->email]));
    }

    /**
     * Règles des rôles envoyés, contrôlées avant tout enregistrement.
     *
     * @param  bool  $obligatoires  Vrai quand l'enregistrement remplace les rôles du compte :
     *                              une liste absente les retirerait tous
     * @return array
     */
    private function reglesRoles(bool $obligatoires = true): array
    {
        return [
            'roles' => [$obligatoires ? 'required' : 'nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];
    }

    private function messagesRoles(): array
    {
        return [
            'roles.required' => __('trans.user_role_required'),
            'roles.*.exists' => __('trans.user_role_unknown'),
        ];
    }

    /** Un administrateur ne peut pas se retirer son propre rôle : l'ANAC perdrait l'accès. */
    private function perdRoleAdmin(Request $request, User $user): bool
    {
        return $user->is($request->user()) && ! in_array('admin', $request->input('roles'), true);
    }

    /** Mot de passe choisi par l'administrateur, à la création comme à la réinitialisation. */
    private function reglesMotDePasse(): array
    {
        return ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()];
    }

    /**
     * Supprime un compte sans aucune donnée. Les autres se désactivent : leur
     * suppression effacerait des dossiers en cascade.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Services\DonneesLieesService  $donneesLiees
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(User $user, DonneesLieesService $donneesLiees)
    {
        if ($user->is(auth()->user())) {
            return redirect()->route('users.index')->with('error', __('trans.user_self_blocked'));
        }
        if ($donneesLiees->existent($user)) {
            return redirect()->route('users.index')->with('error', __('trans.user_has_data', ['email' => $user->email]));
        }
        $user->delete();

        return redirect()->route('users.index')->with('success', __('trans.user_deleted'));
    }

    /**
     * Bloque la connexion d'un compte en conservant ses dossiers.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Services\CompteService  $comptes
     * @return \Illuminate\Http\RedirectResponse
     */
    public function desactiver(User $user, CompteService $comptes)
    {
        // L'auteur restant actif, il reste toujours au moins un administrateur.
        if ($user->is(auth()->user())) {
            return back()->with('error', __('trans.user_self_blocked'));
        }
        $comptes->desactiver($user);

        return back()->with('success', __('trans.user_disabled', ['email' => $user->email]));
    }

    /**
     * Rétablit la connexion d'un compte désactivé.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Services\CompteService  $comptes
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reactiver(User $user, CompteService $comptes)
    {
        $comptes->reactiver($user);

        return back()->with('success', __('trans.user_enabled', ['email' => $user->email]));
    }

    // Assign roles to a user
    public function assignRoles(Request $request, User $user)
    {
        $request->validate($this->reglesRoles(), $this->messagesRoles());
        if ($this->perdRoleAdmin($request, $user)) {
            return back()->with('error', __('trans.user_self_admin'));
        }
        $user->syncRoles($request->roles);

        return redirect()->back()->with('success', 'Roles assigned successfully');
    }
}
