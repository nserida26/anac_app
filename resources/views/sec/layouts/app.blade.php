{{--
    Adaptateur de l'espace SMA / SLA.
    L'entête est fourni par le composant unique de la charte ANAC (comme /dir et
    /admin). Les vues sec continuent d'utiliser @extends('sec.layouts.app') et
    leurs sections habituelles ; AdminLTE reste chargé par le composant pour
    leurs widgets historiques.
--}}
<x-app-user-layout space="sec">
    @yield('content')
</x-app-user-layout>
