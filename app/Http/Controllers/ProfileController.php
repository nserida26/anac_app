<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct()
    {
        // `auth` sans guard ne vérifie rien : le middleware Authenticate du projet
        // boucle sur les guards fournis et redirige vers le login s'il n'y en a
        // aucun. Il faut donc nommer explicitement le guard `web`.
        $this->middleware('auth:web');
    }

    /**
     * Profil de l'administrateur / de la SRTA.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        return view('admin.profile');
    }

    /**
     * Profil de la DTA, dans son propre espace : identité et mot de passe.
     *
     * @return \Illuminate\View\View
     */
    public function show()
    {
        return view('dir.profile');
    }

    /**
     * Met à jour le profil depuis l'espace admin.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws ValidationException
     */
    public function update(Request $request)
    {
        $this->saveProfile($request);

        return redirect()->route('profile')->withSuccess('Profile updated successfully.');
    }

    /**
     * Met à jour l'identité du compte connecté depuis l'espace /dir (DTA).
     *
     * Le mot de passe est géré séparément par {@see self::updatePassword()}.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws ValidationException
     */
    public function updateOwn(Request $request)
    {
        $user = User::findOrFail(Auth::user()->id);

        $request->validate($this->identityRules($user));

        $this->fillIdentity($user, $request);
        $user->save();

        return redirect()->route('dir.profile')->withSuccess(__('trans.profile_updated'));
    }

    /**
     * Change le mot de passe du compte connecté depuis l'espace /dir (DTA).
     *
     * Le mot de passe actuel est vérifié et le nouveau est haché. La session
     * est ensuite invalidée : l'utilisateur est renvoyé vers la page de
     * connexion avec un message de confirmation.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws ValidationException
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'max:12'],
            'password_confirmation' => ['required', 'string', 'min:8', 'max:12', 'same:new_password'],
        ]);

        $user = User::findOrFail(Auth::user()->id);

        if (! Hash::check($request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('trans.current_password_incorrect'),
            ]);
        }

        $user->password = Hash::make($request->input('new_password'));
        $user->save();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withSuccess(__('trans.password_updated'));
    }

    /**
     * Enregistre l'identité et, si demandé, le nouveau mot de passe de
     * l'utilisateur connecté (parcours administrateur).
     *
     * Le mot de passe n'est modifié que si le mot de passe actuel fourni est
     * correct.
     *
     * @param  Request  $request
     * @return void
     *
     * @throws ValidationException
     */
    private function saveProfile(Request $request): void
    {
        $user = User::findOrFail(Auth::user()->id);

        $request->validate(array_merge($this->identityRules($user), [
            'current_password' => ['nullable', 'required_with:new_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'max:12', 'required_with:current_password'],
            'password_confirmation' => ['nullable', 'string', 'min:8', 'max:12', 'required_with:new_password', 'same:new_password'],
        ]));

        $this->fillIdentity($user, $request);

        if (! is_null($request->input('current_password'))) {
            if (! Hash::check($request->input('current_password'), $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => __('trans.current_password_incorrect'),
                ]);
            }

            $user->password = Hash::make($request->input('new_password'));
        }

        $user->save();
    }

    /**
     * Règles de validation communes aux informations d'identité du compte.
     *
     * @param  User  $user
     * @return array<string, array<int, string>>
     */
    private function identityRules(User $user): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ];
    }

    /**
     * Affecte les informations d'identité validées à l'utilisateur.
     *
     * @param  User  $user
     * @param  Request  $request
     * @return void
     */
    private function fillIdentity(User $user, Request $request): void
    {
        $user->name = $request->input('name');
        $user->last_name = $request->input('last_name');
        $user->email = $request->input('email');
    }
}
