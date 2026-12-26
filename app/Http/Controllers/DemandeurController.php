<?php

namespace App\Http\Controllers;

use App\Helpers\PhoneNumberHelper;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\Compagnie;
use App\Models\CompagnieLoginRequest;
use App\Notifications\LoginRequestApprovedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DemandeurController extends Controller
{
    /**
     * Affiche le profil du demandeur connecté.
     *
     * Les comptes « autorisation » disposent d'une page dédiée alignée sur le
     * design de l'espace demandeur ; les comptes « licence » conservent la vue
     * historique, inchangée.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $user = Auth::user();
        $demandeur = $user->demandeur;
        $isAutorisation = $user->user_type === 'autorisation';

        $view = $isAutorisation ? 'user.profile-autorisation' : 'user.profile';

        // La vue « autorisation » n'affiche pas la liste des sociétés : ne la
        // charger que pour la vue historique « licence ».
        $compagnies = $isAutorisation ? collect() : Compagnie::all();

        return view($view, compact('compagnies', 'demandeur'));
    }

    /**
     * Crée le profil du demandeur connecté (compte encore sans demandeur).
     *
     * Les comptes « autorisation » ne saisissent pas d'état civil : la date et
     * le lieu de naissance ne sont enregistrés que s'ils sont fournis, ce qui
     * correspond au formulaire des comptes « licence ».
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        // Évite un doublon en cas de double soumission du formulaire.
        if ($user->demandeur) {
            return redirect()->route('user.profile');
        }

        $rules = [
            'np' => 'required|string|max:255',
            'adresse' => 'required|string|max:255',
            'nationalite' => 'required|string|max:255',
            'compagnie_id' => 'nullable|exists:compagnies,id',
            'date_naissance' => 'nullable|date',
            'lieu_naissance' => 'nullable|string|max:255',
        ];

        // La photo n'est gérée que pour les comptes « autorisation ».
        if ($user->user_type === 'autorisation') {
            $rules['photo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'];
        }

        $validated = $request->validate($rules);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('photos', 'public')
            : null;

        $payload = [
            'np' => $validated['np'],
            'adresse' => $validated['adresse'],
            'nationalite' => $validated['nationalite'],
            'photo' => $photoPath,
            'user_id' => $user->id,
        ];

        if (!empty($validated['compagnie_id'])) {
            $payload['compagnie_id'] = $validated['compagnie_id'];
        }

        // L'état civil n'est renseigné que par les comptes « licence ».
        if ($request->filled('date_naissance')) {
            $payload['date_naissance'] = $validated['date_naissance'];
        }

        if ($request->filled('lieu_naissance')) {
            $payload['lieu_naissance'] = $validated['lieu_naissance'];
        }

        try {
            DB::transaction(function () use ($payload) {
                Demandeur::create($payload);
            });
        } catch (\Throwable $exception) {
            // Ne pas laisser de photo orpheline si l'insertion échoue.
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }

        return redirect()->route('user.profile')->with('success', 'Profil créé avec succès.');
    }
    /**
     * Met à jour le profil du demandeur connecté et les préférences du compte.
     *
     * Les comptes « autorisation » bénéficient d'une validation de la photo et
     * d'un traitement spécifique : leur formulaire ne contient ni date ni lieu de
     * naissance, et la société déjà rattachée ne doit pas être écrasée. Les
     * comptes « licence » conservent le comportement historique.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function update(Request $request)
    {
        $user = auth()->user();
        $isAutorisation = $user->user_type === 'autorisation';

        $rules = [
            'np' => 'required|string|max:255',
            'adresse' => 'required|string|max:255',
            'nationalite' => 'required|string|max:255',
            'compagnie_id' => 'nullable|exists:compagnies,id',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            // Un indicatif international (ex. +222) doit être accepté, mais le
            // numéro doit rester composé de chiffres.
            'whatsapp' => [
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) {
                    if (!PhoneNumberHelper::isValid($value)) {
                        $fail(__('trans.invalid_phone_format'));
                    }
                },
            ],
            'notify_whatsapp' => 'sometimes|boolean',
            'notify_email' => 'sometimes|boolean',
        ];

        // Validation de la photo réservée aux comptes « autorisation » : le
        // comportement d'upload des comptes « licence » reste inchangé.
        if ($isAutorisation) {
            $rules['photo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'];
        }

        $request->validate($rules);

        // Trouver le demandeur associé à l'utilisateur connecté
        $demandeur = Demandeur::where('user_id', $user->id)->firstOrFail();

        // La nouvelle photo est stockée avant la transaction ; elle est
        // supprimée si une écriture échoue (pas de fichier orphelin).
        $newPhotoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('photos', 'public')
            : null;

        $oldPhotoPath = $demandeur->photo;

        try {
            DB::transaction(function () use ($request, $user, $demandeur, $isAutorisation, $newPhotoPath) {
                $user->update([
                    'email' => $request->email,
                    'whatsapp' => PhoneNumberHelper::normalize($request->whatsapp),
                    'notify_whatsapp' => $request->boolean('notify_whatsapp'),
                    'notify_email' => $request->boolean('notify_email'),
                ]);

                $payload = [
                    'np' => $request->np,
                    'adresse' => $request->adresse,
                    'nationalite' => $request->nationalite,
                    'photo' => $newPhotoPath ?: $demandeur->photo,
                ];

                if ($isAutorisation) {
                    // Un compte « autorisation » ne saisit pas son état civil et
                    // ne doit pas perdre la société à laquelle il est rattaché.
                    if ($request->filled('compagnie_id')) {
                        $payload['compagnie_id'] = $request->compagnie_id;
                    }
                } else {
                    // Les champs d'état civil peuvent être absents du formulaire :
                    // ne jamais écraser les valeurs existantes par NULL.
                    $payload['date_naissance'] = $request->filled('date_naissance')
                        ? $request->date_naissance
                        : $demandeur->date_naissance;
                    $payload['lieu_naissance'] = $request->filled('lieu_naissance')
                        ? $request->lieu_naissance
                        : $demandeur->lieu_naissance;
                    $payload['compagnie_id'] = $request->compagnie_id;
                }

                // La validation ne vaut que pour la compagnie qui l'a donnée.
                if (array_key_exists('compagnie_id', $payload)
                    && (int) $payload['compagnie_id'] !== (int) $demandeur->compagnie_id) {
                    $payload['valider_compagnie'] = false;
                }

                $demandeur->update($payload);

                if ($newPhotoPath && $demandeur->licence) {
                    $demandeur->licence->update(['photo' => $newPhotoPath]);
                }
            });
        } catch (\Throwable $exception) {
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        $user->exigerNouvelleVerification();

        // L'ancienne photo n'est supprimée qu'après le commit : un rollback ne
        // doit pas laisser le profil sans image.
        if ($newPhotoPath && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath
            && Storage::disk('public')->exists($oldPhotoPath)) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()->route('user.profile')->with('success', 'Profil mis à jour avec succès.');
    }
    public function loginRequests()
    {
        $requests = CompagnieLoginRequest::with('compagnieUser.compagnie')
            ->where('target_user_id', Auth::id())
            ->where('expires_at', '>', now())
            ->where('accepted', false)
            ->get();

        return view('user.licences.login-requests', compact('requests'));
    }

    public function approveLogin(CompagnieLoginRequest $request)
    {
        if ($request->target_user_id !== Auth::id()) {
            abort(403);
        }

        if ($request->expires_at < now()) {
            return back()->with('error', 'This request has expired');
        }

        $request->update(['accepted' => true]);

        // Generate a one-time login link
        $loginToken = Str::random(60);
        Cache::put('compagnie_login_token_' . $loginToken, [
            'compagnie_user_id' => $request->compagnie_user_id,
            'target_user_id' => $request->target_user_id
        ], now()->addMinutes(15));

        // Notify compagnie user
        $request->compagnieUser->notify(new LoginRequestApprovedNotification(
            route('compagnie.finalize.login', $loginToken)
        ));

        return back()->with('success', 'Login request approved');
    }
}
