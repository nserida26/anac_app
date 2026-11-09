@extends('dir.layouts.app')

@section('title')
    @lang('trans.applications')
@endsection

@section('contentheader')
    @lang('trans.applications') ({{ $demandeAutorisations->total() }})
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.18/summernote-bs4.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        /* Les listes Select2 des modales doivent passer au-dessus de la modale. */
        .select2-container--open {
            z-index: 9999 !important;
        }

        /* Select2 en mode tags (destinataires des notifications). */
        .modal[id^="sendNotificationModal"] .select2-container--bootstrap4 .select2-selection--multiple {
            min-height: 100px !important;
        }

        .modal[id^="sendNotificationModal"] .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice {
            background-color: var(--anac-primary);
            color: var(--anac-white);
            border-color: var(--anac-primary);
        }

        .modal[id^="sendNotificationModal"] .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice__remove {
            color: var(--anac-white);
            margin-right: 5px;
        }

        .modal[id^="sendNotificationModal"] .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: var(--anac-accent);
            background: transparent;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Recherche libre et filtres avancés : appliqués en base, ils
                         restent actifs à travers la pagination. --}}
                    @include('user.autorisations.partials.filters-toolbar', [
                        'route' => 'dir.demandeAutorisations',
                        'showCreate' => false,
                    ])

                    <div class="table-responsive">
                        <table class="table anac-table anac-table--dir" id="applicationsTable">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('trans.code')</th>
                                    <th scope="col">@lang('trans.applicant')</th>
                                    <th scope="col" class="col-secondary">@lang('trans.type_application')</th>
                                    <th scope="col" class="col-secondary">@lang('trans.type_flight')</th>
                                    <th scope="col">@lang('trans.periode')</th>
                                    <th scope="col">@lang('trans.status')</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($demandeAutorisations as $demande)
                                    @php
                                        $etatDemande = $demande->etatDemande;
                                        $hasIssues = $demande->has_issues ?? false;
                                        $isIssued = (bool) $demande->autorisationDelivree;

                                        // Types de vol de la demande : pour un type 3 (multi-vol), le
                                        // premier n'est qu'un aperçu. La liste est résolue depuis le
                                        // référentiel déjà chargé, donc sans requête supplémentaire.
                                        $flightTypeIds = $demande->type_demande_autorisation_id == 3 && $demande->type_vol_ids
                                            ? (array) (is_array($demande->type_vol_ids) ? $demande->type_vol_ids : json_decode($demande->type_vol_ids, true))
                                            : array_filter([$demande->type_vol_id]);

                                        $flightTypeNames = collect($flightTypeIds)
                                            ->map(fn ($id) => optional(($type_vols ?? collect())->firstWhere('id', (int) $id))->nom)
                                            ->filter()
                                            ->values();

                                        // Itinéraires des vols : aéroport de départ → destination,
                                        // en code ICAO (repli sur le nom de piste saisi).
                                        $routes = $demande->vols
                                            ->map(function ($vol) {
                                                $depart = optional($vol->aeroportDepart)->codeICAO ?? ($vol->nom_piste_depart ?: null);
                                                $arrivee = optional($vol->aeroportArrivee)->codeICAO ?? ($vol->nom_piste_arrivee ?: null);

                                                return $depart && $arrivee ? $depart . ' → ' . $arrivee : null;
                                            })
                                            ->filter()
                                            ->unique()
                                            ->values();

                                        $workflowState = $isIssued ? 'issued' : ($demande->etat_workflow ?? 'draft');

                                        $statusBadgeClass = match ($workflowState) {
                                            'draft' => 'badge-draft',
                                            'submitted' => 'badge-submitted',
                                            'under_review' => 'badge-under_review',
                                            'service_approved' => 'badge-service_approved',
                                            'paid' => 'badge-paid',
                                            'payment_confirmed' => 'badge-payment_confirmed',
                                            'issued' => 'badge-issued',
                                            'rejected' => 'badge-rejected',
                                            default => 'badge--neutral',
                                        };

                                        $statusLabel = match ($workflowState) {
                                            'draft' => __('trans.workflow_status_draft'),
                                            'submitted' => __('trans.workflow_status_submitted'),
                                            'under_review' => __('trans.workflow_status_under_review'),
                                            'service_approved' => __('trans.workflow_status_service_approved'),
                                            'paid' => __('trans.workflow_status_paid'),
                                            'payment_confirmed' => __('trans.workflow_status_payment_confirmed'),
                                            'issued' => __('trans.workflow_status_issued'),
                                            'rejected' => __('trans.workflow_status_rejected'),
                                            default => $workflowState,
                                        };

                                        $dateFin = $demande->date_fin
                                            ? \Carbon\Carbon::parse($demande->date_fin)
                                            : null;
                                    @endphp

                                    <tr>
                                        <td data-label="@lang('trans.code')">
                                            <span class="anac-code">{{ $demande->code ?? 'N/A' }}</span>
                                        </td>

                                        <td data-label="@lang('trans.applicant')">
                                            <i class="fas fa-user anac-cell-icon anac-cell-icon--applicant" aria-hidden="true"></i>
                                            {{ strtoupper(optional(optional($demande->user)->demandeur)->np ?? 'N/A') }}
                                        </td>

                                        <td class="col-secondary" data-label="@lang('trans.type_application')">
                                            <i class="fas fa-file-signature anac-cell-icon anac-cell-icon--type" aria-hidden="true"></i>
                                            {{ optional($demande->type)->libelle ?? 'N/A' }}
                                        </td>

                                        <td class="col-secondary" data-label="@lang('trans.type_flight')">
                                            @if ($flightTypeNames->isEmpty())
                                                <span class="text-muted">N/A</span>
                                            @else
                                                <span class="anac-flight-types">{{ $flightTypeNames->take(3)->implode(', ') }}</span>
                                                @if ($flightTypeNames->count() > 3)
                                                    <button type="button"
                                                            class="btn anac-more-btn"
                                                            data-toggle="modal"
                                                            data-target="#flightTypesModal-{{ $demande->id }}"
                                                            title="@lang('trans.type_flight') (@lang('trans.all'))"
                                                            aria-label="@lang('trans.type_flight') (@lang('trans.all'))">
                                                        <span aria-hidden="true">&hellip;</span>
                                                        <span class="anac-more-btn__count">+{{ $flightTypeNames->count() - 3 }}</span>
                                                    </button>
                                                @endif
                                            @endif
                                            @if ($demande->avions->isNotEmpty())
                                                <div class="anac-planes">
                                                    @foreach ($demande->avions->take(3) as $avion)
                                                        <span class="badge badge--neutral"><i class="fas fa-plane" aria-hidden="true"></i> {{ $avion->immatriculation }}</span>
                                                    @endforeach

                                                    @if ($demande->avions->count() > 3)
                                                        <button type="button"
                                                                class="btn anac-more-btn"
                                                                data-toggle="modal"
                                                                data-target="#planesModal-{{ $demande->id }}"
                                                                title="@lang('trans.plane') (@lang('trans.all'))"
                                                                aria-label="@lang('trans.plane') (@lang('trans.all'))">
                                                            <span aria-hidden="true">&hellip;</span>
                                                            <span class="anac-more-btn__count">+{{ $demande->avions->count() - 3 }}</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif

                                            @if ($routes->isNotEmpty())
                                                <div class="anac-planes">
                                                    @foreach ($routes->take(2) as $route)
                                                        <span class="badge badge--neutral"><i class="fas fa-route" aria-hidden="true"></i> {{ $route }}</span>
                                                    @endforeach

                                                    @if ($routes->count() > 2)
                                                        <button type="button"
                                                                class="btn anac-more-btn"
                                                                data-toggle="modal"
                                                                data-target="#routesModal-{{ $demande->id }}"
                                                                title="@lang('trans.itinerary') (@lang('trans.all'))"
                                                                aria-label="@lang('trans.itinerary') (@lang('trans.all'))">
                                                            <span aria-hidden="true">&hellip;</span>
                                                            <span class="anac-more-btn__count">+{{ $routes->count() - 2 }}</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>

                                        <td data-label="@lang('trans.periode')">
                                            <span class="anac-dates">
                                                <span class="anac-date-chip anac-date-chip--start">
                                                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                                    {{ $demande->date_debut ? \Carbon\Carbon::parse($demande->date_debut)->format('d/m/Y') : 'N/A' }}
                                                </span>
                                                <span class="anac-date-chip anac-date-chip--end {{ $dateFin && $dateFin->isPast() ? 'is-danger' : '' }}">
                                                    <i class="fas fa-calendar-check" aria-hidden="true"></i>
                                                    {{ $dateFin ? $dateFin->format('d/m/Y') : 'N/A' }}
                                                </span>
                                            </span>
                                        </td>

                                        <td data-label="@lang('trans.status')">
                                            <button type="button" class="anac-status-btn badge {{ $statusBadgeClass }}"
                                                    data-toggle="modal" data-target="#statusModal-{{ $demande->id }}"
                                                    title="@lang('trans.statut_circuit')"
                                                    aria-label="@lang('trans.statut_circuit')">
                                                {{ $statusLabel }}
                                            </button>
                                        </td>

                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                {{-- Synthèse de la demande --}}
                                                <button type="button" class="btn anac-action anac-action--blue"
                                                        data-toggle="modal" data-target="#detailsModal-{{ $demande->id }}"
                                                        title="@lang('trans.details_hint')" aria-label="@lang('trans.details_hint')">
                                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                </button>

                                                <a href="{{ route('dg.demandes.show', $demande->id) }}"
                                                   class="btn anac-action anac-action--grey"
                                                   title="@lang('trans.view_demande_hint')" aria-label="@lang('trans.view_demande_hint')">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </a>

                                                @if (!empty($demande->paiement))
                                                    <a href="{{ route('daf.invoiceAutorisation', $demande->paiement->id) }}"
                                                       class="btn anac-action anac-action--yellow" target="_blank" rel="noopener"
                                                       title="@lang('trans.tariffy_hint')" aria-label="@lang('trans.tariffy_hint')">
                                                        <i class="fas fa-file-invoice" aria-hidden="true"></i>
                                                    </a>
                                                @endif

                                                {{-- Actions métier propres au rôle connecté. --}}
                                                @include('dir.demandeAutorisations.partials.role-actions', ['demande' => $demande])

                                                @if ($hasIssues)
                                                    <button type="button" class="btn anac-action anac-action--pink"
                                                            data-toggle="modal" data-target="#issuesModal-{{ $demande->id }}"
                                                            title="@lang('trans.issues_hint')" aria-label="@lang('trans.issues_hint')">
                                                        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                                                    </button>
                                                @endif

                                            </div>
                                        </td>
                                    </tr>

                                    @if ($hasIssues)
                                        @include('dir.demandeAutorisations.modals.issues', ['demande' => $demande])
                                    @endif

                                    {{-- Parcours de la demande (ouvert depuis le badge de statut). --}}
                                    @include('user.partials.autorisation-status-timeline', ['demande' => $demande])

                                    @if ($flightTypeNames->count() > 3)
                                        @include('dir.demandeAutorisations.partials.flight-types-modal', ['demande' => $demande])
                                    @endif

                                    @if ($demande->avions->count() > 3)
                                        @include('dir.demandeAutorisations.partials.planes-modal', ['demande' => $demande])
                                    @endif

                                    @if ($routes->count() > 2)
                                        @include('dir.demandeAutorisations.partials.routes-modal', ['demande' => $demande])
                                    @endif

                                    {{-- Synthèse de la demande (ouverte depuis le bouton info). --}}
                                    @include('dir.demandeAutorisations.partials.details-modal', ['demande' => $demande])

                                    {{-- Notification email / WhatsApp de la demande. --}}
                                    @include('dir.demandeAutorisations.modals.notifications-modal', ['demande' => $demande])
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="anac-empty">
                                                <i class="far fa-folder-open" aria-hidden="true"></i>
                                                <p class="mb-1">
                                                    @lang(request()->filled('q') || $activeFilterCount > 0
                                                        ? 'trans.no_results'
                                                        : 'trans.no_applications_found')
                                                </p>
                                                <p class="mb-0 text-muted">@lang('trans.no_applications_available')</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($demandeAutorisations->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $demandeAutorisations->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modale des filtres avancés et son initialisation Select2 (partials partagés). --}}
    @include('user.autorisations.partials.filters-modal', ['route' => 'dir.demandeAutorisations'])
    @include('user.autorisations.partials.filters-scripts')

    {{-- Modales métier globales : transfert, rejet, achievement, annotation DG, retrait. --}}
    @include('dir.demandeAutorisations.modals.annotation')
    @include('dir.demandeAutorisations.modals.rejection')
    @include('dir.demandeAutorisations.modals.achievement')
    @include('dir.demandeAutorisations.modals.dg-annotation')
    @include('dir.demandeAutorisations.modals.retrait-directions')
@endsection

@push('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs4.min.js"></script>
@endpush

@push('custom')
<script>
$(document).ready(function() {
    // Empêche la double-soumission d'une action de workflow (ex: double-clic sur
    // "Valider") : un double-clic proche dans le temps peut générer deux demandes de
    // génération d'autorisation avant que la première n'ait committé, provoquant un
    // doublon de code_autorisation. On désactive le bouton dès l'envoi réel du formulaire
    // (après confirm(), pas au clic — sinon un clic annulé bloquerait le bouton).
    $(document).on('submit', 'form', function() {
        $(this).find('button[type="submit"]').prop('disabled', true);
    });

    // Initialiser les Select2 pour tous les modals de notification
    $('.email-recipients').each(function() {
        const modalId = $(this).attr('id');
        const demandeId = modalId.split('-').pop();

        $(this).select2({
            theme: 'bootstrap4',
            placeholder: "Tapez un email et appuyez sur Entrée",
            tags: true,
            tokenSeparators: [',', ' ', '\n'],
            allowClear: true,
            width: '100%',
            dropdownParent: $(`#sendNotificationModal-${demandeId}`),
            createTag: function(params) {
                var term = $.trim(params.term);
                if (term === '') {
                    return null;
                }

                var emailRegex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
                if (!emailRegex.test(term)) {
                    return null;
                }

                return {
                    id: term,
                    text: term,
                    newTag: true
                };
            },
            insertTag: function(data, tag) {
                data.push(tag);
            },
            language: {
                noResults: function() {
                    return "Aucun résultat";
                },
                searching: function() {
                    return "Recherche...";
                }
            }
        }).on('change', function() {
            updateRecipientsPreview(demandeId);
        });
    });

    $('.whatsapp-recipients').each(function() {
        const modalId = $(this).attr('id');
        const demandeId = modalId.split('-').pop();

        $(this).select2({
            theme: 'bootstrap4',
            placeholder: "Tapez un numéro et appuyez sur Entrée (format: +1234567890)",
            tags: true,
            tokenSeparators: [',', ' ', '\n'],
            allowClear: true,
            width: '100%',
            dropdownParent: $(`#sendNotificationModal-${demandeId}`),
            createTag: function(params) {
                var term = $.trim(params.term);
                if (term === '') {
                    return null;
                }

                var phoneRegex = /^\+[0-9]{8,15}$/;
                if (!phoneRegex.test(term)) {
                    return null;
                }

                return {
                    id: term,
                    text: term,
                    newTag: true
                };
            },
            insertTag: function(data, tag) {
                data.push(tag);
            },
            language: {
                noResults: function() {
                    return "Aucun résultat";
                },
                searching: function() {
                    return "Recherche...";
                }
            }
        }).on('change', function() {
            updateRecipientsPreview(demandeId);
        });
    });

    // Fonction pour mettre à jour l'aperçu des destinataires
    function updateRecipientsPreview(demandeId) {
        const emails = $(`#email_recipients-${demandeId}`).val() || [];
        const whatsapps = $(`#whatsapp_recipients-${demandeId}`).val() || [];

        $(`#emailCount-${demandeId}`).text(emails.length);
        $(`#whatsappCount-${demandeId}`).text(whatsapps.length);

        let emailPreview = '';
        emails.forEach(function(email) {
            emailPreview += '<span class="badge badge--info mr-1 mb-1">' + email + '</span>';
        });
        $(`#emailPreviewList-${demandeId}`).html(emailPreview || 'Aucun');

        let whatsappPreview = '';
        whatsapps.forEach(function(phone) {
            whatsappPreview += '<span class="badge badge--success mr-1 mb-1">' + phone + '</span>';
        });
        $(`#whatsappPreviewList-${demandeId}`).html(whatsappPreview || 'Aucun');

        if (emails.length > 0 || whatsapps.length > 0) {
            $(`#recipientsPreview-${demandeId}`).fadeIn(300);
        } else {
            $(`#recipientsPreview-${demandeId}`).fadeOut(300);
        }
    }

    // Gestionnaire de soumission pour chaque formulaire
    $('[id^="notificationForm-"]').submit(function(e) {
        e.preventDefault();

        const formId = $(this).attr('id');
        const demandeId = formId.split('-').pop();

        const emails = $(`#email_recipients-${demandeId}`).val() || [];
        const whatsapps = $(`#whatsapp_recipients-${demandeId}`).val() || [];

        if (emails.length === 0 && whatsapps.length === 0) {
            toastr.error('Veuillez sélectionner au moins un destinataire');
            return false;
        }

        const submitBtn = $(`#sendNotificationBtn-${demandeId}`);
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Envoi en cours...');

        const formData = new FormData(this);

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                toastr.success(response.message || 'Notifications envoyées avec succès');

                $(`#sendNotificationModal-${demandeId}`).modal('hide');
            },
            error: function(xhr) {
                let errorMsg = 'Une erreur est survenue';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                toastr.error(errorMsg);
            },
            complete: function() {
                submitBtn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Envoyer les notifications');
            }
        });
    });

    // Réinitialiser les formulaires à la fermeture
    $('[id^="sendNotificationModal-"]').on('hidden.bs.modal', function() {
        const modalId = $(this).attr('id');
        const demandeId = modalId.split('-').pop();

        $(`#notificationForm-${demandeId}`)[0].reset();
        $(`#email_recipients-${demandeId}`).val(null).trigger('change');
        $(`#whatsapp_recipients-${demandeId}`).val(null).trigger('change');
        $(`#recipientsPreview-${demandeId}`).hide();
    });
});
</script>
@include('dir.demandeAutorisations.partials.workflow-scripts')
@endpush
