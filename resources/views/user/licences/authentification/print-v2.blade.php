{{--
    Document d'authentification (A4 monochrome, logo ANAC en couleur).

    VUE ACTIVE : DemandeController::imprimer() rend cette vue.
    L'ancienne version reste disponible dans `user/licences/authentification/print.blade.php`
    pour revenir en arrière si nécessaire :
        view('user.licences.authentification.print-v2', ...)  →  view('user.licences.authentification.print', ...)
--}}
@include('licences.partials.authentification-document')
