{{-- resources/views/dir/demandeAutorisations/partials/annotation-button.blade.php --}}
@php
    $etat = optional($demande->etatDemande);
    $showAnnotationButton = $etat->compagnie_cree_demande && 
                          ($etat->dg_annoter || $etat->dta_dg_annoter || $etat->dg_annoter_admin) && 
                          !$etat->dta_valider && 
                          !$etat->service_tout_valider &&
                          !$etat->dg_rejeter;
    
    // RÈcupÈrer les directions actuellement annotÈes
    $annotatedDirections = json_decode($demande->directions_annotees) ?? [];
@endphp

@if($showAnnotationButton)
    {{-- Un seul bouton : la SRTA est propos√©e dans la modale, aux c√¥t√©s des directions. --}}
    <button type="button" class="btn anac-action anac-action--blue mb-1 annotation-btn"
            data-toggle="modal"
            data-target="#annotationModal"
            data-demande-id="{{ $demande->id }}"
            data-demande-code="{{ $demande->code }}"
            title="@lang('trans.dir_transfer_hint')"
            aria-label="@lang('trans.dir_transfer_hint')">
        <i class="fas fa-paper-plane" aria-hidden="true"></i>
    </button>
@endif

@if(!$demande->isValidatedByAll() && $etat->service_annoter && !empty($annotatedDirections))
    <button type="button"
            class="btn anac-action anac-action--grey mb-1 btn-retrait"
            title="@lang('trans.dir_retrieve_hint')" aria-label="@lang('trans.dir_retrieve_hint')"
            onclick="openRetraitModalWithData({{ $demande->id }}, '{{ $demande->code }}', {{ json_encode($annotatedDirections) }})">
        <i class="fas fa-file-import" aria-hidden="true"></i>
    </button>
@endif

