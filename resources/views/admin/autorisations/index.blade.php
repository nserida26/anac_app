@extends('layouts.admin')

@section('title')
    @lang('trans.autorisations')
@endsection

@section('contentheader')
    @lang('trans.autorisations')
@endsection

@section('contentheaderlink')
    <a href="{{ route('autorisations') }}"> @lang('trans.autorisations') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.autorisations')
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        /* Destinataires des notifications : saisie libre et puces lisibles. */
        .anac-admin .select2-container--bootstrap4 .select2-selection--multiple {
            min-height: 100px !important;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtre à gauche. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('autorisations') }}" class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2"
                                placeholder="@lang('trans.autorisation_numero')..." aria-label="@lang('trans.search')">

                            @if (request()->filled('statut'))
                                <input type="hidden" name="statut" value="{{ request('statut') }}">
                            @endif

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#autorisationFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (request()->filled('statut'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('statut'))
                                <a href="{{ route('autorisations') }}" class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        <span class="text-muted small mb-2">{{ $autorisations->total() }} @lang('trans.autorisations')</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('trans.code')</th>
                                    <th scope="col">@lang('trans.operator')</th>
                                    <th scope="col">@lang('trans.fl_name')</th>
                                    <th scope="col">@lang('trans.start_date')</th>
                                    <th scope="col">@lang('trans.end_date')</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($autorisations as $autorisation)
                                    <tr>
                                        <td><span class="anac-code">{{ $autorisation->code_autorisation }}</span></td>
                                        <td>{{ $autorisation->operateur_nom ?? '—' }}</td>
                                        <td>{{ $autorisation->demandeur_np ?? '—' }}</td>
                                        <td>{{ $autorisation->date_delivrance ?? '—' }}</td>
                                        <td>
                                            @if (!empty($autorisation->date_expiration) &&
                                                    \Carbon\Carbon::parse($autorisation->date_expiration)->isPast())
                                                <span class="badge badge--danger">{{ $autorisation->date_expiration }}</span>
                                            @else
                                                {{ $autorisation->date_expiration ?? '—' }}
                                            @endif
                                        </td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <a href="{{ route('autorisations.show', $autorisation) }}"
                                                    class="btn anac-action anac-action--grey" data-toggle="tooltip"
                                                    title="@lang('trans.view')" aria-label="@lang('trans.view')">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </a>

                                                <a target="_blank" href="{{ route('autorisations.print', $autorisation) }}"
                                                    class="btn anac-action anac-action--grey" data-toggle="tooltip"
                                                    title="@lang('trans.print')" aria-label="@lang('trans.print')">
                                                    <i class="fas fa-print" aria-hidden="true"></i>
                                                </a>

                                                <button type="button" class="btn anac-action anac-action--blue"
                                                    data-toggle="modal"
                                                    data-target="#sendNotificationModal-{{ $autorisation->id }}"
                                                    data-autorisation-id="{{ $autorisation->id }}"
                                                    data-autorisation-code="{{ $autorisation->code_autorisation }}"
                                                    data-demande-id="{{ $autorisation->demande->id ?? '' }}"
                                                    data-demande-type="{{ $autorisation->demande->type->libelle ?? '' }}"
                                                    data-demande-date-debut="{{ $autorisation->demande->date_debut ?? '' }}"
                                                    data-demande-date-fin="{{ $autorisation->demande->date_fin ?? '' }}"
                                                    title="@lang('trans.send_notifications')"
                                                    aria-label="@lang('trans.send_notifications')">
                                                    <i class="fas fa-bell" aria-hidden="true"></i>
                                                </button>

                                                @include('admin.autorisations.partials.edit-numero', [
                                                    'autorisation' => $autorisation,
                                                    'part' => 'button',
                                                ])
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <div class="anac-empty">
                                                <i class="far fa-folder-open" aria-hidden="true"></i>
                                                <p class="mb-0">@lang('trans.no_results')</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($autorisations->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $autorisations->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modales hors du tableau : le conteneur scrollable rognerait les fenêtres. --}}
    @foreach ($autorisations as $autorisation)
        @include('admin.autorisations.notification-modal', ['autorisation' => $autorisation])
        @include('admin.autorisations.partials.edit-numero', [
            'autorisation' => $autorisation,
            'part' => 'modal',
        ])
    @endforeach

    {{-- Filtres : validité de l'autorisation. --}}
    <div class="modal fade" id="autorisationFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="autorisationFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="autorisationFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('autorisations') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_statut">@lang('trans.status')</label>
                            <select name="statut" id="filter_statut" class="form-control">
                                <option value="">@lang('trans.all')</option>
                                <option value="valid" {{ request('statut') === 'valid' ? 'selected' : '' }}>
                                    @lang('trans.valid')
                                </option>
                                <option value="expired" {{ request('statut') === 'expired' ? 'selected' : '' }}>
                                    @lang('trans.expired')
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('autorisations') }}" class="btn btn-outline-secondary mr-auto">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                        </a>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            @lang('trans.close')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.apply')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
@endpush

@push('custom')
    <script>
        $(document).ready(function() {
            // Initialiser les Select2 pour tous les modals de notification
            $('[id^="sendNotificationModal-"]').each(function() {
                const modalId = $(this).attr('id');
                const autorisationId = modalId.split('-').pop();

                // Destinataires e-mail
                $(`#email_recipients-${autorisationId}`).select2({
                    theme: 'bootstrap4',
                    tags: true,
                    tokenSeparators: [',', ' ', '\n'],
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $(`#${modalId}`),
                    createTag: function(params) {
                        var term = $.trim(params.term);
                        if (term === '') return null;
                        var emailRegex = /^[^\s@]+@([^\s@]+\.)+[^\s@]+$/;
                        if (!emailRegex.test(term)) return null;
                        return {
                            id: term,
                            text: term,
                            newTag: true
                        };
                    }
                }).on('change', function() {
                    updateRecipientsPreview(autorisationId);
                });

                // Destinataires WhatsApp
                $(`#whatsapp_recipients-${autorisationId}`).select2({
                    theme: 'bootstrap4',
                    tags: true,
                    tokenSeparators: [',', ' ', '\n'],
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $(`#${modalId}`),
                    createTag: function(params) {
                        var term = $.trim(params.term);
                        if (term === '') return null;
                        var phoneRegex = /^\+[0-9]{8,15}$/;
                        if (!phoneRegex.test(term)) return null;
                        return {
                            id: term,
                            text: term,
                            newTag: true
                        };
                    }
                }).on('change', function() {
                    updateRecipientsPreview(autorisationId);
                });

                // Sujet pré-rempli avec le numéro d'autorisation
                const autorisationCode = $(`#sendNotificationModal-${autorisationId}`).data('autorisation-code');

                if (autorisationCode) {
                    $(`#notification_subject-${autorisationId}`).val(`Notification - Autorisation ${autorisationCode}`);
                }
            });

            // Aperçu des destinataires sélectionnés
            function updateRecipientsPreview(autorisationId) {
                const emails = $(`#email_recipients-${autorisationId}`).val() || [];
                const whatsapps = $(`#whatsapp_recipients-${autorisationId}`).val() || [];

                $(`#emailCount-${autorisationId}`).text(emails.length);
                $(`#whatsappCount-${autorisationId}`).text(whatsapps.length);

                let emailPreview = '';
                emails.forEach(function(email) {
                    emailPreview += '<span class="badge badge-info mr-1 mb-1">' + email + '</span>';
                });
                $(`#emailPreviewList-${autorisationId}`).html(emailPreview || 'Aucun');

                let whatsappPreview = '';
                whatsapps.forEach(function(phone) {
                    whatsappPreview += '<span class="badge badge-success mr-1 mb-1">' + phone + '</span>';
                });
                $(`#whatsappPreviewList-${autorisationId}`).html(whatsappPreview || 'Aucun');

                if (emails.length > 0 || whatsapps.length > 0) {
                    $(`#recipientsPreview-${autorisationId}`).fadeIn(300);
                } else {
                    $(`#recipientsPreview-${autorisationId}`).fadeOut(300);
                }
            }

            // Envoi des notifications
            $(document).on('submit', '[id^="notificationForm-"]', function(e) {
                e.preventDefault();

                const form = $(this);
                const formId = form.attr('id');
                const autorisationId = formId.split('-').pop();

                const emails = $(`#email_recipients-${autorisationId}`).val() || [];
                const whatsapps = $(`#whatsapp_recipients-${autorisationId}`).val() || [];

                if (emails.length === 0 && whatsapps.length === 0) {
                    toastr.error('Veuillez sélectionner au moins un destinataire');
                    return false;
                }

                const submitBtn = $(`#sendNotificationBtn-${autorisationId}`);
                submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Envoi en cours...');

                const formData = new FormData(this);

                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        toastr.success(response.message || 'Notifications envoyées avec succès');
                        $(`#sendNotificationModal-${autorisationId}`).modal('hide');
                    },
                    error: function(xhr) {
                        let errorMsg = 'Une erreur est survenue';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        toastr.error(errorMsg);
                    },
                    complete: function() {
                        submitBtn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Envoyer');
                    }
                });
            });

            // Réinitialiser le formulaire à la fermeture
            $(document).on('hidden.bs.modal', '[id^="sendNotificationModal-"]', function() {
                const modalId = $(this).attr('id');
                const autorisationId = modalId.split('-').pop();

                $(`#notificationForm-${autorisationId}`)[0].reset();
                $(`#email_recipients-${autorisationId}`).val(null).trigger('change');
                $(`#whatsapp_recipients-${autorisationId}`).val(null).trigger('change');
                $(`#recipientsPreview-${autorisationId}`).hide();
            });

            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });
        });
    </script>
@endpush
