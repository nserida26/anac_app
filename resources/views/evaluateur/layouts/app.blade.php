{{--
    Adaptateur de l'espace évaluateur médical.
    L'entête (topbar, titre de page, menu utilisateur, footer) est fourni par le
    composant unique de la charte ANAC, partagé avec les espaces demandeur, /dir
    et /admin. Les vues evaluateur continuent d'utiliser
    @extends('evaluateur.layouts.app') et leurs sections habituelles.
--}}
<x-app-user-layout space="evaluateur">
    @yield('content')
</x-app-user-layout>
