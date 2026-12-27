<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\PhoneNumberHelper;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WhatsAppManager;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    use RegistersUsers;

    /**
     * After registration, redirect to login with a success message.
     */
    public function redirectPath(): string
    {
        return route('login');
    }

    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     */
    protected function validator(array $data): \Illuminate\Contracts\Validation\Validator
    {
        return Validator::make($data, [
            // Un indicatif international (ex. +222) doit être accepté, mais le
            // numéro doit rester composé de chiffres.
            'whatsapp'    => [
                'required',
                'string',
                'max:20',
                function ($attribute, $value, $fail) {
                    if (!PhoneNumberHelper::isValid($value)) {
                        $fail(__('trans.invalid_phone_format'));
                    }
                },
            ],
            'country_code' => ['required', 'digits_between:1,4'],
            'email'       => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'    => ['required', 'string', 'confirmed', Password::defaults()],
            'user_type'   => ['required', 'in:autorisation,licence'],
        ], __('auth.register'));
    }

    /**
     * Create a new user instance after a valid registration.
     */
    protected function create(array $data): User
    {
        // Numéro normalisé : on conserve l'indicatif déjà saisi, sinon on
        // préfixe avec le pays sélectionné.
        $whatsapp = PhoneNumberHelper::normalize((string) $data['whatsapp']);
        if (substr($whatsapp, 0, 1) !== '+') {
            $whatsapp = '+' . $data['country_code'] . $whatsapp;
        }

        $user = User::create([
            'email'     => $data['email'],
            'whatsapp'  => $whatsapp,
            'photo'     => 'default.png',
            'password'  => Hash::make($data['password']),
            'user_type' => $data['user_type'],
        ]);

        $user->assignRole('user');

        return $user;
    }

    /**
     * Après l'inscription : invite à consulter ses e-mails, puis renvoie à la connexion.
     */
    protected function registered(Request $request, $user)
    {
        $this->inviterAConsulterEmail($user);

        Auth::logout();

        return redirect()->route('login')
            ->with('success', __('register.verify_email_message'));
    }

    /**
     * Prévient par WhatsApp qu'un lien de confirmation a été envoyé par e-mail.
     *
     * Le lien n'y figure volontairement pas : il doit prouver l'accès à la boîte
     * de réception. Un échec est journalisé sans interrompre l'inscription.
     *
     * @param  User  $user
     * @return void
     */
    protected function inviterAConsulterEmail(User $user): void
    {
        if (empty($user->whatsapp)) {
            return;
        }

        try {
            app(WhatsAppManager::class)
                ->forUserType($user->user_type)
                ->sendMessage($user->whatsapp, __('register.check_email_whatsapp_message'));
        } catch (\Throwable $e) {
            Log::error("WhatsApp registration notice failed (user {$user->id}): " . $e->getMessage());
        }
    }
}
