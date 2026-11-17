{{--
    Document d'authentification (A4 monochrome, logo ANAC en couleur).

    VUE ACTIVE : AdminController::imprimerAuth() rend cette vue.
    L'ancienne version reste disponible dans `admin/licences/auth.blade.php`
    pour revenir en arrière si nécessaire :
        view('admin.licences.auth-v2', ...)  →  view('admin.licences.auth', ...)
--}}
@include('licences.partials.authentification-document')
