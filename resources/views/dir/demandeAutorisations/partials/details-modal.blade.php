{{-- Modale de synthèse d'une demande (liste /dir/demandeAutorisations). --}}
<div class="modal fade" id="detailsModal-{{ $demande->id }}" tabindex="-1" role="dialog"
     aria-labelledby="detailsModalLabel-{{ $demande->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="detailsModalLabel-{{ $demande->id }}">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    @lang('trans.details') : <span class="anac-modal__code">{{ $demande->code }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-hashtag" aria-hidden="true"></i> @lang('trans.code')</span>
                        <span class="anac-detail-value">{{ $demande->code ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-user" aria-hidden="true"></i> @lang('trans.applicant')</span>
                        <span class="anac-detail-value">
                            {{ strtoupper(optional(optional($demande->user)->demandeur)->np ?? 'N/A') }}
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-building" aria-hidden="true"></i> @lang('trans.operator')</span>
                        <span class="anac-detail-value">{{ optional($demande->compagnie)->nom_entreprise ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-file-signature" aria-hidden="true"></i> @lang('trans.type_application')</span>
                        <span class="anac-detail-value">{{ optional($demande->type)->libelle ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-plane" aria-hidden="true"></i> @lang('trans.type_flight')</span>
                        <span class="anac-detail-value">
                            {{ ($flightTypeNames ?? collect())->isNotEmpty() ? $flightTypeNames->implode(', ') : 'N/A' }}
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-route" aria-hidden="true"></i> @lang('trans.itinerary')</span>
                        <span class="anac-detail-value">
                            @if (($routes ?? collect())->isNotEmpty())
                                <span class="anac-planes">
                                    @foreach ($routes as $route)
                                        <span class="badge badge--neutral"><i class="fas fa-route" aria-hidden="true"></i> {{ $route }}</span>
                                    @endforeach
                                </span>
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-alt" aria-hidden="true"></i> @lang('trans.periode')</span>
                        <span class="anac-detail-value">
                            {{ $demande->date_debut ? \Carbon\Carbon::parse($demande->date_debut)->format('d/m/Y') : 'N/A' }}
                            &rarr;
                            {{ $demande->date_fin ? \Carbon\Carbon::parse($demande->date_fin)->format('d/m/Y') : 'N/A' }}
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-plane-departure" aria-hidden="true"></i> @lang('trans.plane')</span>
                        <span class="anac-detail-value">
                            @if ($demande->avions->isNotEmpty())
                                {{-- Mêmes pastilles que dans le tableau et la modale des immatriculations. --}}
                                <span class="anac-planes">
                                    @foreach ($demande->avions as $avion)
                                        <span class="badge badge--neutral"><i class="fas fa-plane" aria-hidden="true"></i> {{ $avion->immatriculation }}</span>
                                    @endforeach
                                </span>
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="far fa-calendar-plus" aria-hidden="true"></i> @lang('trans.creation_date')</span>
                        <span class="anac-detail-value">{{ $demande->created_at_formatted ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-paper-plane" aria-hidden="true"></i> @lang('trans.submission_date')</span>
                        <span class="anac-detail-value">{{ $demande->date_soumission_formatted ?? 'N/A' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-circle-notch" aria-hidden="true"></i> @lang('trans.status')</span>
                        <span class="anac-detail-value">
                            {{ __('trans.workflow_status_' . ($demande->autorisationDelivree ? 'issued' : ($demande->etat_workflow ?? 'draft'))) }}
                        </span>
                    </div>

                    @php
                        // Destinataires du dossier : directions annotées par la DTA, sinon la
                        // SRTA (transmission pour vérification).
                        $directionsAnnotees = $demande->directions_annotees;
                        $destinataires = is_array($directionsAnnotees)
                            ? $directionsAnnotees
                            : (json_decode((string) $directionsAnnotees, true) ?? []);
                        $destinataires = array_values(array_filter($destinataires, function ($direction) {
                            return is_string($direction) && $direction !== '';
                        }));

                        if (empty($destinataires) && !empty(optional($demande->etatDemande)->dta_annoter)) {
                            $destinataires = ['srta'];
                        }
                    @endphp

                    @if (!empty($destinataires))
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-user-friends" aria-hidden="true"></i> @lang('trans.transferred_to')</span>
                            <span class="anac-detail-value">
                                <span class="anac-planes">
                                    @foreach ($destinataires as $destinataire)
                                        <span class="badge badge--neutral">
                                            <i class="fas fa-sitemap" aria-hidden="true"></i> {{ strtoupper($destinataire) }}
                                        </span>
                                    @endforeach
                                </span>
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer">
                <a href="{{ route('dg.demandes.show', $demande->id) }}" class="btn btn-primary">
                    <i class="fas fa-folder-open" aria-hidden="true"></i> @lang('trans.view')
                </a>

                @php $autorisation = $demande->autorisationDelivree; @endphp

                @if (!empty($autorisation))
                    <a target="_blank" rel="noopener"
                       href="{{ route('autorisations.print', $autorisation) }}"
                       class="btn anac-action anac-action--yellow">
                        <i class="fas fa-print" aria-hidden="true"></i> @lang('trans.print')
                    </a>
                @endif

                <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.close')</button>
            </div>
        </div>
    </div>
</div>
