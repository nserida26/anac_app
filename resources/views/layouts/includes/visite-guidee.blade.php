{{-- Visite guidée de l'espace demandeur : bulles à la première visite, puis à la demande
     depuis le menu du compte ([data-visite-revoir]). À inclure dans la pile de scripts. --}}
@php
    $ciblesVisite = [
        'profil' => '.profile-required',
        'ajouter' => '[data-target="#applicationModal"]',
        'statut' => '[data-visite="statut"]',
        'actions' => '.anac-actions, [data-visite="actions"]',
        'menu' => '#userDropdown',
    ];
    $etapesVisite = [];
    foreach ($ciblesVisite as $etape => $cible) {
        $etapesVisite[] = [
            'cible' => $cible,
            'titre' => __("aide.visite.steps.$etape.title"),
            'texte' => __("aide.visite.steps.$etape.text"),
        ];
    }
@endphp
{{-- Styles placés ici, et non dans custom-design.css, que les navigateurs gardent en cache sans version. --}}
<style>
    .visite { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 1060; overflow: hidden; }
    .visite[hidden], .visite [hidden] { display: none; }
    .visite__repere { position: fixed; border: 2px solid #c8a951; border-radius: 10px; box-shadow: 0 0 0 9999px rgba(13, 33, 55, .6); }
    .visite__bulle { position: fixed; width: 320px; max-width: calc(100vw - 24px); padding: 1.1rem; border-radius: 12px; background: #fff; box-shadow: 0 8px 40px rgba(0, 0, 0, .3); }
    .visite__progression { margin: 0 0 .25rem; color: #6c757d; font-size: .8rem; }
    .visite__titre { margin: 0 0 .4rem; color: #0d2137; font-size: 1.05rem; font-weight: 600; }
    .visite__texte { margin: 0 0 1rem; }
    .visite__boutons { display: flex; gap: .5rem; }
    .visite__boutons [data-visite-passer] { margin-right: auto; }
    .visite__boutons [data-visite-suivant] { margin-left: auto; }
    .visite__boutons [data-visite-passer]:not([hidden]) ~ [data-visite-suivant] { margin-left: 0; }
    @media print { .visite { display: none; } }
</style>
<div id="visiteGuidee" class="visite" role="dialog" aria-modal="true" aria-labelledby="visiteTitre" aria-describedby="visiteTexte" hidden
     data-etapes="{{ json_encode($etapesVisite) }}"
     data-cle="anac.visite.v1.{{ auth()->id() }}"
     data-progression="{{ __('aide.visite.progress') }}"
     data-suivant="{{ __('aide.visite.next') }}"
     data-terminer="{{ __('aide.visite.finish') }}">
    <div class="visite__repere"></div>
    <div class="visite__bulle">
        <p class="visite__progression"></p>
        <h2 id="visiteTitre" class="visite__titre"></h2>
        <p id="visiteTexte" class="visite__texte"></p>
        <div class="visite__boutons">
            <button type="button" class="btn btn-sm btn-link" data-visite-passer>{{ __('aide.visite.skip') }}</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-visite-precedent>{{ __('aide.visite.previous') }}</button>
            <button type="button" class="btn btn-sm btn-primary" data-visite-suivant></button>
        </div>
    </div>
</div>
<script src="{{ asset('js/visite-guidee.js') }}?v={{ @filemtime(public_path('js/visite-guidee.js')) ?: 1 }}"></script>
