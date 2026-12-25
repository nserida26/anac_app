<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\UserWorkspace;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\VerifiesEmails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    use VerifiesEmails;

    public function __construct()
    {
        // Le lien doit s'ouvrir sans connexion, par exemple sur un autre appareil.
        $this->middleware('auth:web')->except('verify');
        $this->middleware('throttle:6,1')->only('verify', 'resend');
    }

    /**
     * Espace de l'utilisateur, une fois l'adresse confirmée.
     */
    protected function redirectTo(): string
    {
        return UserWorkspace::pathFor(auth()->user());
    }

    /**
     * Confirme l'adresse e-mail à partir du lien signé reçu par e-mail.
     *
     * Ne connecte jamais l'utilisateur : le lien prouve l'accès à la boîte de
     * réception, pas la connaissance du mot de passe.
     *
     * @param  Request  $request
     * @param  int|string  $id
     * @param  string  $hash  Empreinte de l'adresse à laquelle le lien a été envoyé
     * @return RedirectResponse
     */
    public function verify(Request $request, $id, $hash): RedirectResponse
    {
        $user = $request->hasValidSignature() ? User::find($id) : null;

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            return redirect()
                ->route(auth()->check() ? 'verification.notice' : 'login')
                ->with('error', __('auth.verification_link_invalid'));
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return auth()->id() === $user->id
            ? redirect($this->redirectPath())->with('success', __('Email verified'))
            : redirect()->route('login')->with('verified', true);
    }

    /**
     * Renvoie le lien de confirmation à l'utilisateur connecté.
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($this->redirectPath());
        }

        return $request->user()->envoyerLienVerification()
            ? back()->with('verification-link-sent', true)
            : back()->with('error', __('auth.verification_send_failed'));
    }
}
