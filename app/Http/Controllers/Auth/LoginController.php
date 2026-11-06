<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\UserWorkspace;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * La correspondance rôle → espace vit dans UserWorkspace, partagée avec
     * la page d'accueil.
     */
    protected function redirectTo(): string
    {
        return UserWorkspace::pathFor(Auth::user());
    }

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }
}
