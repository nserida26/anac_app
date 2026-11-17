{{-- resources/views/user/licences/partials/details-modal.blade.php --}}
{{-- Détails d'une demande de licence (design identique au modal de détails des autorisations). --}}
@php
    $etatDemande = $demande->etat_workflow;
    $annotation = $demande->estVisiteMedicale() ? $demande->imputationActive : null;
    $etatsConnus = ['draft', 'submitted', 'under_review', 'service_approved', 'paid', 'payment_confirmed', 'printed', 'rejected'];
    $badgeClass = in_array($etatDemande, $etatsConnus, true) ? 'badge-' . $etatDemande : 'badge-secondary';
    $dateDemande = $demande->date ? \Carbon\Carbon::parse($demande->date)->format('d/m/Y') : 'N/A';
@endphp

<div class="modal fade" id="detailsModal-{{ $demande->id }}" tabindex="-1" role="dialog"
    aria-labelledby="detailsModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="detailsModalLabel-{{ $demande->id }}">
                    <i class="fas fa-info-circle"></i>
                    @lang('trans.details') : <span class="anac-modal__code">{{ $demande->code }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-hashtag"></i> @lang('trans.code')</span>
                        <span class="anac-detail-value">{{ $demande->code ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-user"></i> @lang('trans.applicant')</span>
                        <span class="anac-detail-value">{{ optional($demande->demandeur)->np ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-file-alt"></i> @lang('trans.type_application')</span>
                        <span class="anac-detail-value">
                            {{ LaravelLocalization::getCurrentLocale() === 'fr' ? optional($demande->typeDemande)->nom_fr : optional($demande->typeDemande)->nom_en }}
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-id-card"></i> @lang('trans.type_license')</span>
                        <span class="anac-detail-value">{{ optional($demande->typeLicence)->nom ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-check"></i> @lang('trans.request_date')</span>
                        <span class="anac-detail-value">{{ $dateDemande }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-plus"></i> @lang('trans.creation_date')</span>
                        <span class="anac-detail-value">
                            {{ $demande->created_at ? $demande->created_at->format('d/m/Y') : 'N/A' }}
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-info-circle"></i> @lang('trans.status')</span>
                        <span class="anac-detail-value">
                            <span class="badge {{ $badgeClass }}">
                                @lang('trans.workflow_status_' . $etatDemande)
                            </span>
                        </span>
                    </div>

                    @if ($annotation)
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-pen"></i> @lang('trans.annotee_a')</span>
                            <span class="anac-detail-value">
                                {{ app(\App\Services\ImputationDemandeService::class)->libelleDestinataire($annotation) }}
                                — {{ $annotation->created_at->format('d/m/Y H:i') }}
                            </span>
                        </div>
                    @endif

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-credit-card"></i> @lang('trans.paiements')</span>
                        <span class="anac-detail-value">
                            @if (!empty(optional($demande->ordre)->statut))
                                <span class="badge badge--neutral">{{ $demande->ordre->statut }}</span>
                            @else
                                <span class="text-muted">&mdash;</span>
                            @endif
                        </span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-signature"></i> @lang('trans.signed')</span>
                        <span class="anac-detail-value">
                            @if (empty(optional($demande->demandeur)->signature))
                                <span class="badge badge-danger">@lang('trans.no')</span>
                            @else
                                <span class="badge badge-success">@lang('trans.yes')</span>
                            @endif
                        </span>
                    </div>

                    @if ($demande->paiement)
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-credit-card"></i> @lang('trans.payment')</span>
                            <span class="anac-detail-value">
                                {{ strtoupper($demande->paiement->reference ?? '') }}
                                @if (!empty($demande->paiement->montant))
                                    — {{ $demande->paiement->montant }} MRU
                                @endif
                                @if (!empty($demande->paiement->statut))
                                    — {{ $demande->paiement->statut }}
                                @endif
                            </span>
                        </div>
                    @endif

                    @if ($demande->facture)
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-file-invoice"></i> @lang('trans.invoice')</span>
                            <span class="anac-detail-value">
                                {{ $demande->facture->reference ?? 'N/A' }}
                                @if (!empty($demande->facture->montant))
                                    — {{ $demande->facture->montant }} MRU
                                @endif
                            </span>
                        </div>
                    @endif

                    @if ($demande->licence)
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-id-badge"></i> @lang('trans.license_number')</span>
                            <span class="anac-detail-value">{{ $demande->licence->numero_licence ?? 'N/A' }}</span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-calendar-times"></i> @lang('trans.expiration_date')</span>
                            <span class="anac-detail-value">
                                {{ $demande->licence->date_expiration ? $demande->licence->date_expiration->format('d/m/Y') : 'N/A' }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.close')</button>
            </div>
        </div>
    </div>
</div>
