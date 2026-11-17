{{--
    Refonte du document d'authentification (A4 monochrome, logo ANAC en couleur).

    DÉSACTIVÉE pour le moment : la route d'impression admin utilise encore
    `resources/views/admin/licences/auth.blade.php`.

    Pour l'activer : remplacer, dans AdminController::imprimerAuth(),
        view('admin.licences.auth', ...)
    par
        view('admin.licences.auth-v2', ...)
--}}
@include('licences.partials.authentification-document')
