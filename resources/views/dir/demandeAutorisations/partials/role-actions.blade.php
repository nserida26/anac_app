{{-- resources/views/dir/demandeAutorisations/partials/role-actions.blade.php --}}
{{--
    Actions du workflow par rôle, harmonisées :

      Couleurs   bleu   = annotation / transmission du dossier
                 vert   = validation / achèvement
                 ambre  = impression / notification
                 gris   = retour (récupération, revérification, réinitialisation)
                 rouge  = rejet (toujours en dernière position)

      Ordre      annoter → transférer/récupérer → valider → imprimer/notifier
                 → réinitialiser → rejeter
--}}
@php
    $etat = optional($demande->etatDemande);
    $user = auth()->user();
    $role = $user->getRoleNames()->first();
    // Transport de dépouille mortelle (type 4) : pas d'avion attendu dans le dossier
    $avionOk = $demande->avions->isNotEmpty() || (int) optional($demande->type)->id === 4;
    $hasAutorisation = !empty($demande->autorisationDelivree);
@endphp

@if($role == 'dg')
    {{-- Actions DG : annoter, valider, puis rejeter en dernier. --}}
    @if($etat->compagnie_cree_demande && !$etat->dg_annoter && !$etat->dg_annoter_admin && !$etat->dta_dg_annoter  && !$etat->dg_rejeter && !$etat->dg_valider && !$etat->dta_dg_valider)
        <button type="button" class="btn anac-action anac-action--blue mb-1"
                data-toggle="modal"
                data-target="#annotationModal"
                data-demande-id="{{ $demande->id }}"
                data-demande-code="{{ $demande->code }}"
                title="@lang('trans.dir_transfer_dg_hint')" aria-label="@lang('trans.dir_transfer_dg_hint')">
            <i class="fas fa-paper-plane" aria-hidden="true"></i>
        </button>

        @if($demande->vols->isNotEmpty() && $avionOk)
            <button type="button" class="btn anac-action anac-action--green mb-1"
                    data-toggle="modal"
                    data-target="#dgValidateModal-{{ $demande->id }}"
                    title="@lang('trans.dir_validate_dg_hint')" aria-label="@lang('trans.dir_validate_dg_hint')">
                <i class="fas fa-check" aria-hidden="true"></i>
            </button>
        @endif

        <button type="button" class="btn anac-action anac-action--red mb-1"
                onclick="openRejectionModal('demande_autorisations','{{ $demande->id }}','{{ $demande->code }}')"
                title="@lang('trans.dir_reject_hint')" aria-label="@lang('trans.dir_reject_hint')">
            <i class="fas fa-ban" aria-hidden="true"></i>
        </button>
    @endif

    @if($etat->dta_valider && !$etat->dg_valider && !$etat->dta_dg_valider)
        @if($demande->vols->isNotEmpty() && $avionOk)
            <button type="button" class="btn anac-action anac-action--green mb-1"
                    data-toggle="modal"
                    data-target="#dgValidateModal-{{ $demande->id }}"
                    title="@lang('trans.dir_validate_dg_hint')" aria-label="@lang('trans.dir_validate_dg_hint')">
                <i class="fas fa-check" aria-hidden="true"></i>
            </button>
        @endif
    @endif

    {{-- Cas où le DG a envoyé directement à la SRTA (sans passer par la DTA) :
         une fois la SRTA validée, la demande revient au DG pour validation finale,
         sans intervention de la DTA. --}}
    @if($etat->dg_annoter_admin && $etat->srta_valider && !$etat->dg_valider && !$etat->dta_dg_valider)
        @if($demande->vols->isNotEmpty() && $avionOk)
            <button type="button" class="btn anac-action anac-action--green mb-1"
                    data-toggle="modal"
                    data-target="#dgValidateModal-{{ $demande->id }}"
                    title="@lang('trans.dir_validate_dg_hint')" aria-label="@lang('trans.dir_validate_dg_hint')">
                <i class="fas fa-check" aria-hidden="true"></i>
            </button>
        @endif
    @endif

    {{-- Confirmation descriptive avant la validation au nom du DG. --}}
    <div class="modal fade" id="dgValidateModal-{{ $demande->id }}" tabindex="-1" role="dialog"
         aria-labelledby="dgValidateModalLabel-{{ $demande->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="dgValidateModalLabel-{{ $demande->id }}">
                        <i class="fas fa-check" aria-hidden="true"></i>
                        @lang('trans.dir_validate_dg')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <p class="mb-2">
                        {{ __('trans.dir_validate_dg_confirm', ['code' => $demande->code]) }}
                    </p>
                    <p class="mb-0 text-muted small">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                        @lang('trans.dir_validate_dg_warning')
                    </p>
                </div>

                <form action="{{ route('update-state', $demande->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="dg_valider">
                    <input type="hidden" name="is_approved" value="1">
                    <input type="hidden" name="type_autorisation" value="{{ $demande->type->libelle }}">
                    <input type="hidden" name="type_autorisation_id" value="{{ $demande->type->id }}">
                    <input type="hidden" name="type_vol_id" value="{{ $demande->typeVol?->id }}">

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn anac-action anac-action--green">
                            <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.confirm')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if($hasAutorisation)
        <a target="_blank" rel="noopener" href="{{ route('autorisations.print', $demande->autorisationDelivree) }}"
           class="btn anac-action anac-action--amber mb-1"
           title="@lang('trans.dir_print_hint')" aria-label="@lang('trans.dir_print_hint')">
            <i class="fas fa-print" aria-hidden="true"></i>
        </a>
    @endif

@elseif($role == 'dta')
    {{-- 1. Annotation : la DTA peut engager le dossier à la place du DG. --}}
    @if($etat->compagnie_cree_demande && !$etat->dg_annoter && !$etat->dta_dg_annoter && !$etat->dg_annoter_admin && !$etat->dg_rejeter && !$etat->dg_valider && !$etat->dta_dg_valider)
        <button type="button" class="btn anac-action anac-action--blue mb-1"
                data-toggle="modal"
                data-target="#dtaAnnotateDgModal-{{ $demande->id }}"
                title="@lang('trans.dir_annotate_for_dg_hint')"
                aria-label="@lang('trans.dir_annotate_for_dg_hint')">
            <i class="fas fa-user-edit" aria-hidden="true"></i>
        </button>

        {{-- Confirmation explicite avant d'engager l'annotation au nom du DG. --}}
        <div class="modal fade" id="dtaAnnotateDgModal-{{ $demande->id }}" tabindex="-1" role="dialog"
             aria-labelledby="dtaAnnotateDgModalLabel-{{ $demande->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content anac-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="dtaAnnotateDgModalLabel-{{ $demande->id }}">
                            <i class="fas fa-user-edit" aria-hidden="true"></i>
                            @lang('trans.dir_annotate_for_dg')
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-0">@lang('trans.confirm_annotate_instead_of_dg')</p>
                    </div>

                    <form action="{{ route('update-state', $demande->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="dta_dg_annoter">
                        <input type="hidden" name="is_approved" value="1">

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                @lang('trans.close')
                            </button>
                            <button type="submit" class="btn anac-action anac-action--green">
                                <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.confirm')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- 2. Transmission : transférer le dossier ou le récupérer. --}}
    @include('dir.demandeAutorisations.partials.annotation-button', ['demande' => $demande])

    {{-- 3. Validations, dans l'ordre du circuit. --}}
    @if($etat->compagnie_cree_demande && ($etat->dg_annoter || $etat->dta_dg_annoter || $etat->dg_annoter_admin) && $etat->dta_annoter && !$etat->service_valider && !$etat->dta_valider)
        <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline">
            @csrf
            <input type="hidden" name="action" value="service_valider">
            <input type="hidden" name="is_approved" value="1">
            {{-- Libelle descriptif en infobulle : le bouton reste compact dans la barre d'actions. --}}
            <button type="submit" class="btn anac-action anac-action--green mb-1"
                    title="@lang('trans.dir_validate_service_hint')"
                    aria-label="@lang('trans.dir_validate_service_hint')"
                    onclick="return confirm('@lang("trans.confirm_service_validation")')">
                <i class="fas fa-check-double" aria-hidden="true"></i>
            </button>
        </form>
    @endif

    @if($etat->compagnie_cree_demande && ($etat->dg_annoter || $etat->dta_dg_annoter || $etat->dg_annoter_admin) && !$etat->dta_annoter && !$etat->service_tout_valider)
        <button type="button" class="btn anac-action anac-action--green mb-1"
                data-toggle="modal"
                data-target="#validateDemandeModal-{{ $demande->id }}"
                title="@lang('trans.dir_validate_all_hint')" aria-label="@lang('trans.dir_validate_all_hint')">
            <i class="fas fa-clipboard-check" aria-hidden="true"></i>
        </button>

        {{-- Confirmation explicite : cette validation court-circuite celle des services. --}}
        <div class="modal fade" id="validateDemandeModal-{{ $demande->id }}" tabindex="-1" role="dialog"
             aria-labelledby="validateDemandeModalLabel-{{ $demande->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content anac-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="validateDemandeModalLabel-{{ $demande->id }}">
                            <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                            @lang('trans.dir_validate_all')
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-2">@lang('trans.confirm_validate_application')</p>
                        <p class="mb-0 text-muted small">
                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                            @lang('trans.validate_application_warning')
                        </p>
                    </div>

                    <form action="{{ route('update-state', $demande->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="service_tout_valider">
                        <input type="hidden" name="is_approved" value="1">

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                @lang('trans.cancel')
                            </button>
                            <button type="submit" class="btn anac-action anac-action--green">
                                <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.confirm')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if($etat->compagnie_cree_demande && ($etat->dg_annoter || $etat->dta_dg_annoter || $etat->dg_annoter_admin) && ($etat->srta_valider || $etat->service_valider) && $demande->isValidatedByAll() && $demande->isFullyValidated() && !$etat->dta_valider)
        <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline" id="dtaValiderForm-{{ $demande->id }}">
            @csrf
            <input type="hidden" name="action" value="dta_valider">
            <input type="hidden" name="is_approved" value="1">
            <input type="hidden" name="autorisation_annulee" id="dtaAutorisationAnnulee-{{ $demande->id }}">
            <button type="button" class="btn anac-action anac-action--green anac-action--labelled mb-1"
                    title="@lang('trans.dir_validate_dta_hint')" aria-label="@lang('trans.dir_validate_dta_hint')"
                    onclick="promptAutorisationAnnulee('dtaValiderForm-{{ $demande->id }}', 'dtaAutorisationAnnulee-{{ $demande->id }}')">
                <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.dir_validate_dta')
            </button>
        </form>

        {{-- La DTA peut renvoyer le dossier à la SRTA pour une revérification --}}
        <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline" id="reverifForm-{{ $demande->id }}">
            @csrf
            <input type="hidden" name="action" value="dta_demande_reverif">
            <input type="hidden" name="motif" id="reverifMotif-{{ $demande->id }}">
            <button type="button" class="btn anac-action anac-action--grey mb-1"
                    title="@lang('trans.dir_request_reverif_hint')" aria-label="@lang('trans.dir_request_reverif_hint')"
                    onclick="promptResetStage('reverifForm-{{ $demande->id }}', 'reverifMotif-{{ $demande->id }}', '@lang('trans.confirm_dta_reverif')')">
                <i class="fas fa-sync-alt" aria-hidden="true"></i>
            </button>
        </form>
    @endif

    {{-- Rappel visuel : une revérification est en cours côté SRTA --}}
    @if($etat->dta_demande_reverif && !$etat->dta_valider)
        <div class="alert alert-warning py-1 px-2 mb-1 small d-inline-block">
            <i class="fas fa-hourglass-half" aria-hidden="true"></i> @lang('trans.reverif_pending_srta')
            @if(!empty($demande->reverif_motif))
                <br><em>{{ $demande->reverif_motif }}</em>
            @endif
        </div>
    @endif

    @if(!$hasAutorisation && !$etat->dg_valider && !$etat->dta_dg_valider && $etat->dta_valider)
        @if($demande->vols->isNotEmpty() && $avionOk)
            <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline">
                @csrf
                <input type="hidden" name="action" value="dta_dg_valider">
                <input type="hidden" name="is_approved" value="1">
                <input type="hidden" name="type_autorisation" value="{{ $demande->type->libelle }}">
                <input type="hidden" name="type_autorisation_id" value="{{ $demande->type->id }}">
                <input type="hidden" name="type_vol_id" value="{{ $demande->typeVol?->id }}">

                {{-- Libelle en infobulle : le bouton reste compact dans la barre d'actions. --}}
                <button type="submit" class="btn anac-action anac-action--green mb-1"
                        title="@lang('trans.dir_validate_final_dg_hint')" aria-label="@lang('trans.dir_validate_final_dg_hint')"
                        onclick="return confirm('@lang("trans.confirm_dg_validation")')">
                    <i class="fas fa-user-check" aria-hidden="true"></i>
                </button>
            </form>
        @endif
    @endif

    {{-- 4. Documents et notifications (consultation). --}}
    @if($hasAutorisation)
        <a target="_blank" rel="noopener" href="{{ route('autorisations.print', $demande->autorisationDelivree) }}"
           class="btn anac-action anac-action--amber mb-1"
           title="@lang('trans.dir_print_hint')" aria-label="@lang('trans.dir_print_hint')">
            <i class="fas fa-print" aria-hidden="true"></i>
        </a>
        <button type="button" class="btn anac-action anac-action--amber mb-1"
                data-toggle="modal"
                data-target="#sendNotificationModal-{{ $demande->id }}"
                title="@lang('trans.dir_send_notification_hint')" aria-label="@lang('trans.dir_send_notification_hint')">
            <i class="fas fa-bell" aria-hidden="true"></i>
        </button>
    @endif

    @if(!$etat->dta_valider && ($demande?->hasRejectionReasons() ?? false))
        <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline">
            @csrf
            <input type="hidden" name="action" value="dta_notifier">
            <input type="hidden" name="is_approved" value="1">
            <button type="submit" class="btn anac-action anac-action--amber mb-1"
                    title="@lang('trans.dir_notify_applicant_hint')" aria-label="@lang('trans.dir_notify_applicant_hint')"
                    onclick="return confirm('@lang("trans.confirm_notification")')">
                <i class="fas fa-bell" aria-hidden="true"></i>
            </button>
        </form>
    @endif

    {{-- 5. Retour : réinitialisation du processus de vérification, proposée
         uniquement tant que la demande est à l'étude (under_review). --}}
    @if ($demande->etat_workflow === 'under_review')
    <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline" id="resetDtaForm-{{ $demande->id }}">
        @csrf
        <input type="hidden" name="action" value="reset_to_dta_stage">
        <input type="hidden" name="motif" id="resetDtaMotif-{{ $demande->id }}">
        <button type="button" class="btn anac-action anac-action--grey mb-1"
                title="@lang('trans.dir_reset_process_hint')" aria-label="@lang('trans.dir_reset_process_hint')"
                onclick="openResetStageModal('resetDtaForm-{{ $demande->id }}', 'resetDtaMotif-{{ $demande->id }}', '@lang('trans.confirm_reset_to_dta_stage')', { code: '{{ $demande->code }}' })">
            <i class="fas fa-history" aria-hidden="true"></i>
        </button>
    </form>
    @endif

    {{-- 6. Rejet : action destructive, toujours en dernier. --}}
    @if($etat->compagnie_cree_demande && ($etat->dg_annoter || $etat->dta_dg_annoter) && !$etat->dta_annoter && !$etat->dg_rejeter && !$etat->dta_valider)
        <button type="button" class="btn anac-action anac-action--red mb-1"
                onclick="openRejectionModal('demande_autorisations','{{ $demande->id }}','{{ $demande->code }}')"
                title="@lang('trans.dir_reject_hint')" aria-label="@lang('trans.dir_reject_hint')">
            <i class="fas fa-ban" aria-hidden="true"></i>
        </button>
    @endif

@elseif(in_array($role, ['dsv', 'dsna', 'dsad', 'dsf', 'dsv_verificateur']))
    {{-- Actions pour les directions. Le profil "dsv_verificateur" pré-vérifie les
         dossiers annotés 'dsv' avant que la DSV elle-même ne les voie : il utilise
         donc la même annotation ('dsv') mais sa propre validation
         (dsv_verificateur_valider), et la DSV n'a son bouton qu'une fois cette
         pré-vérification faite. --}}
    @php
        $validationAction = $role . '_valider';
        $annotationKey = $role === 'dsv_verificateur' ? 'dsv' : $role;
    @endphp

    @if($etat->compagnie_cree_demande &&
        ($etat->dg_annoter || $etat->dta_dg_annoter || $etat->dg_annoter_admin) &&
        $etat->service_annoter &&
        !$etat->{$validationAction} &&
        $demande->isAnnotedTo($annotationKey) &&
        ($role !== 'dsv' || $etat->dsv_verificateur_valider))

        <form action="{{ route('update-state', $demande->id) }}" method="POST" class="d-inline">
            @csrf
            <input type="hidden" name="action" value="{{ $validationAction }}">
            <input type="hidden" name="is_approved" value="1">
            <button type="submit" class="btn anac-action anac-action--green anac-action--labelled mb-1"
                    title="@lang('trans.dir_validate_direction_hint')" aria-label="@lang('trans.dir_validate_direction_hint')"
                    onclick="return confirm('@lang("trans.confirm_validation")')">
                <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.dir_validate_direction')
            </button>
        </form>

        <button type="button" class="btn anac-action anac-action--green anac-action--labelled mb-1"
                title="@lang('trans.dir_achieve_hint')" aria-label="@lang('trans.dir_achieve_hint')"
                onclick="openAchievementModal('demande_autorisations','{{ $demande->id }}')">
            <i class="fas fa-flag-checkered" aria-hidden="true"></i> @lang('trans.dir_achieve')
        </button>
    @endif
@endif
