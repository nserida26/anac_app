{{--
    Refonte du document d'authentification (A4 monochrome, logo ANAC en couleur).

    DÉSACTIVÉE pour le moment : la route d'impression du titulaire utilise encore
    `resources/views/user/licences/authentification/print.blade.php`.

    Pour l'activer : remplacer, dans DemandeController::imprimer(),
        view('user.licences.authentification.print', ...)
    par
        view('user.licences.authentification.print-v2', ...)
--}}
@include('licences.partials.authentification-document')
