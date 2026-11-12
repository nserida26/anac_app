{{--
    Adaptateur de l'espace /admin.
    L'entête (topbar, navigation, titre de page, menu utilisateur, assets,
    footer) est fourni par le composant unique de la charte ANAC, partagé avec
    l'espace demandeur et l'espace /dir. Les vues /admin continuent d'utiliser
    @extends('layouts.admin') et leurs sections habituelles (title,
    contentheader, content), sans aucune modification.
--}}
<x-app-user-layout space="admin">
    @yield('content')
</x-app-user-layout>
