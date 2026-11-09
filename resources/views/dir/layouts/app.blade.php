{{--
    Adaptateur de l'espace /dir.
    L'entête (topbar, titre de page, menu utilisateur, footer) est fourni par le
    composant unique de la charte ANAC, partagé avec l'espace demandeur. Les vues
    /dir continuent d'utiliser @extends('dir.layouts.app') et leurs sections
    habituelles (title, contentheader, content), sans aucune modification.
--}}
<x-app-user-layout space="dir">
    @yield('content')
</x-app-user-layout>
