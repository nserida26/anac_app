<x-app-user-layout :title="__('trans.license_applications')" page-icon="fas fa-id-card">

    @push('css')
        <link rel="stylesheet" href="{{ asset('assets/admin/plugins/toastr/toastr.min.css') }}">

        {{-- Thème des modales de l'espace DTA (/dir) : en-tête dégradé, filet or,
             coquille arrondie et champs stylés. Le layout ne le charge que pour
             /dir et /admin ; on l'ajoute ici pour que les modales de la liste des
             licences aient exactement le même rendu. --}}
        @include('dir.partials.modals-theme')
        <style>
            /* Couleurs des badges de statut : définies dans public/css/custom-design.css */
            @media (max-width: 768px) {
                td {
                    white-space: normal !important;
                }
            }
        </style>
    @endpush

    @if (Auth::user()->user_type === 'licence')
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        @unless (Auth::user()->demandeur)
                            @include('user.partials.profile-required-notice')
                        @endunless

                        {{-- Filtres appliqués en base : seules les lignes de la page courante sont chargées.
                             Le bouton d'ajout ouvre la modale de création (#applicationModal). --}}
                        @include('user.autorisations.partials.filters-toolbar', [
                            'route' => 'user.licences.index',
                            'showCreate' => true,
                        ])

                        <div class="table-responsive">
                            <table class="table" id="license_applications">
                                <thead>
                                    <tr>
                                        <th>@lang('trans.code')</th>
                                        <th>@lang('trans.applicant')</th>
                                        <th>@lang('trans.type_application')</th>
                                        <th>@lang('trans.type_license')</th>
                                        <th>@lang('trans.status')</th>
                                        <th>@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($demandes as $demande)
                                        @php
                                            $etatDemande = $demande->etat_workflow;
                                            $etat = $demande->etatDemande;
                                            $badgeClass = match ($etatDemande) {
                                                'draft' => 'badge-draft',
                                                'submitted' => 'badge-submitted',
                                                'under_review' => 'badge-under_review',
                                                'service_approved' => 'badge-service_approved',
                                                'paid' => 'badge-paid',
                                                'payment_confirmed' => 'badge-payment_confirmed',
                                                'printed' => 'badge-printed',
                                                'rejected' => 'badge-rejected',
                                                default => 'badge-secondary',
                                            };
                                            // Une demande non encore déposée reste modifiable par son demandeur.
                                            $modifiable = !optional($etat)->demandeur_cree_demande;
                                            $nonPaye = !optional($etat)->demandeur_payer
                                                && !optional($etat)->compagnie_payer;
                                            $problemesVisibles = $demande->has_issues
                                                && optional($etat)->demandeur_cree_demande
                                                && !optional($etat)->pel_valider;
                                        @endphp
                                        <tr>
                                            <td>{{ $demande->code ?? 'N/A' }}</td>
                                            <td>{{ optional($demande->demandeur)->np ?? 'N/A' }}</td>
                                            <td>{{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeDemande)->nom_fr : optional($demande->typeDemande)->nom_en }}</td>
                                            <td>{{ optional($demande->typeLicence)->nom ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge {{ $badgeClass }}">
                                                    @lang('trans.workflow_status_' . $etatDemande)
                                                </span>
                                            </td>
                                            <td>
                                                {{-- Actions libellées : icône + libellé explicite, infobulle en complément. --}}
                                                <div class="anac-actions">
                                                    {{-- Détails de la demande --}}
                                                    <button type="button" class="btn btn-sm anac-action anac-action--blue anac-action--hint"
                                                            data-toggle="modal" data-target="#detailsModal-{{ $demande->id }}" aria-label="@lang('trans.action_details_title')">
                                                        <i class="fas fa-info-circle"></i> <span>@lang('trans.label_details')</span>
                                                    </button>

                                                    @if ($modifiable)
                                                        {{-- Modification du type de demande / de licence depuis la liste. --}}
                                                        <button type="button" class="btn btn-sm anac-action anac-action--yellow anac-action--hint"
                                                                data-toggle="modal" data-target="#licenceTypeModal"
                                                                data-id="{{ $demande->id }}"
                                                                data-type-demande="{{ $demande->type_demande_id }}"
                                                                data-type-licence="{{ $demande->type_licence_id }}"
                                                                aria-label="@lang('trans.edit_application')">
                                                            <i class="fas fa-exchange-alt"></i> <span>@lang('trans.label_change_type')</span>
                                                        </button>

                                                        <a href="{{ route('user.licences.edit', $demande->id) }}"
                                                           class="btn btn-sm anac-action anac-action--grey anac-action--hint" aria-label="@lang('trans.edit')">
                                                            <i class="fas fa-pencil-alt"></i> <span>@lang('trans.edit')</span>
                                                        </a>

                                                        {{-- Envoi du dossier : même vocabulaire que la carte d'envoi de la fiche. --}}
                                                        <form action="{{ route('update-state-licence', $demande->id) }}"
                                                              method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="action" value="demandeur_cree_demande">
                                                            <input type="hidden" name="is_approved" value="1">
                                                            <button type="submit" class="btn btn-sm anac-action anac-action--green anac-action--hint" aria-label="@lang('trans.action_send_title')"
                                                                    onclick="return confirm('@lang('trans.confirm_submission')')">
                                                                <i class="fas fa-paper-plane"></i> <span>@lang('trans.send')</span>
                                                            </button>
                                                        </form>

                                                        <button type="button" class="btn btn-sm anac-action anac-action--red anac-action--hint"
                                                                data-toggle="modal" data-target="#deleteModal-{{ $demande->id }}" aria-label="@lang('trans.action_delete_title')">
                                                            <i class="fas fa-trash"></i> <span>@lang('trans.destroy')</span>
                                                        </button>
                                                    @endif

                                                    @if ($demande->paiement && $nonPaye)
                                                        <a href="{{ route('user.licences.pay', $demande->paiement->id) }}"
                                                           class="btn btn-sm anac-action anac-action--blue anac-action--hint" aria-label="@lang('trans.pay')">
                                                            <i class="fas fa-credit-card"></i> <span>@lang('trans.pay')</span>
                                                        </a>
                                                    @endif

                                                    @if ($demande->facture && $nonPaye)
                                                        <button type="button" class="btn btn-sm anac-action anac-action--yellow anac-action--hint" aria-label="@lang('trans.invoice')"
                                                                onclick="openPdfModal('{{ asset('/uploads/' . $demande->facture->facture) }}')">
                                                            <i class="fas fa-file-invoice-dollar"></i> <span>@lang('trans.invoice')</span>
                                                        </button>
                                                    @endif

                                                    @if ($demande->authentificationDisponible())
                                                        <a href="{{ route('user.imprimer', $demande->id) }}"
                                                           class="btn btn-sm anac-action anac-action--yellow anac-action--hint"
                                                           target="_blank" rel="noopener" aria-label="@lang('trans.print_authentication')">
                                                            <i class="fas fa-id-card"></i> <span>@lang('trans.label_authentication')</span>
                                                        </a>
                                                    @endif

                                                    @if (in_array(optional($demande->typeDemande)->id, [7]) && !empty($demande->validation))
                                                        <a href="{{ route('user.validation', $demande->validation) }}"
                                                           class="btn btn-sm anac-action anac-action--yellow anac-action--hint"
                                                           target="_blank" rel="noopener" aria-label="@lang('trans.print_validation')">
                                                            <i class="fas fa-print"></i> <span>@lang('trans.label_validation')</span>
                                                        </a>
                                                    @endif

                                                    @if ($problemesVisibles)
                                                        <button type="button" class="btn btn-sm anac-action anac-action--pink anac-action--hint"
                                                                data-toggle="modal" data-target="#issuesModal-{{ $demande->id }}" aria-label="@lang('trans.view_issues')">
                                                            <i class="fas fa-exclamation-circle"></i> <span>@lang('trans.label_issues')</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">
                                                {{-- Message distinct quand le filtre de recherche ne renvoie rien --}}
                                                @lang(request()->filled('q') || $activeFilterCount > 0 ? 'trans.no_results' : 'trans.no_data')
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Modales des problèmes détectés, hors du tableau pour rester un HTML valide.
                             Même partial que les autorisations ; la liste des licences n'offre pas
                             d'action de correction, d'où editUrl = false. --}}
                        @foreach ($demandes as $demande)
                            @if ($demande->has_issues && optional($demande->etatDemande)->demandeur_cree_demande && !optional($demande->etatDemande)->pel_valider)
                                @include('dir.demandeAutorisations.modals.issues', [
                                    'demande' => $demande,
                                    'editUrl' => false,
                                ])
                            @endif
                        @endforeach

                        {{-- Modale de détails de chaque demande. --}}
                        @foreach ($demandes as $demande)
                            @include('user.licences.partials.details-modal', ['demande' => $demande])
                        @endforeach

                        {{-- Modales de confirmation de suppression (une par demande encore modifiable). --}}
                        @foreach ($demandes as $demande)
                            @if (!optional($demande->etatDemande)->demandeur_cree_demande)
                                @include('user.licences.partials.delete-modal', ['demande' => $demande])
                            @endif
                        @endforeach
                    </div>
                    @if ($demandes->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $demandes->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Modal des filtres avancés et son initialisation Select2 (partials partagés). --}}
    @include('user.licences.partials.filters-modal', ['route' => 'user.licences.index'])

    @include('user.autorisations.partials.filters-scripts')

    @include('user.licences.partials.create-modal')

    {{-- Modification du type (demande / licence) directement depuis la liste. --}}
    @include('user.licences.partials.type-modal')

    @push('script')
        <script src="{{ asset('assets/admin/plugins/toastr/toastr.min.js') }}"></script>

        <script>
            // Pré-remplit la modale de changement de type avec la ligne cliquée.
            $(document).on('show.bs.modal', '#licenceTypeModal', function(event) {
                const $declencheur = $(event.relatedTarget);

                if (!$declencheur || !$declencheur.length) {
                    return;
                }

                const id = $declencheur.data('id');
                const $formDemande = $('#licenceTypeFormDemande');
                const $formLicence = $('#licenceTypeFormLicence');

                $formDemande.attr('action', String($formDemande.data('base-action')).replace(/\/$/, '') + '/' + id);
                $formLicence.attr('action', String($formLicence.data('base-action')).replace(/\/$/, '') + '/' + id);
                $('#licence_type_demande').val(String($declencheur.data('type-demande')));
                $('#licence_type_licence').val(String($declencheur.data('type-licence')));
            });
        </script>
    @endpush

</x-app-user-layout>
