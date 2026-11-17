{{-- Détails complets d'une licence (même design que la modale de détails des demandes de licence). --}}
@php
    $expiryStatus = $licence->expiry_status;
    $badgeClass = in_array($expiryStatus['key'], ['expired', 'expiring_soon', 'valid', 'blocked'], true)
        ? 'badge-' . $expiryStatus['key']
        : 'badge--neutral';
    $demande = $licence->demande;
    $typeEtCategorie = collect([$licence->type_licence, $licence->categorie_licence])
        ->filter()
        ->implode(' — ');
@endphp

<div class="modal fade" id="licenceDetailsModal{{ $licence->id }}" tabindex="-1" role="dialog"
    aria-labelledby="licenceDetailsModalLabel{{ $licence->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="licenceDetailsModalLabel{{ $licence->id }}">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    @lang('trans.details') : <span class="anac-modal__code">{{ $licence->numero_licence ?? 'N/A' }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-hashtag"></i> @lang('trans.license_number')</span>
                        <span class="anac-detail-value">
                            <span class="anac-code">{{ $licence->numero_licence ?? 'N/A' }}</span>
                        </span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-user"></i> @lang('trans.titulaire')</span>
                        <span class="anac-detail-value">{{ $licence->np ?? 'N/A' }}</span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-id-card"></i> @lang('trans.license_type')</span>
                        <span class="anac-detail-value">{{ $typeEtCategorie ?: 'N/A' }}</span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-plane"></i> @lang('trans.machine')</span>
                        <span class="anac-detail-value">{{ $licence->machine_licence ?: 'N/A' }}</span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-birthday-cake"></i> @lang('trans.dob')</span>
                        <span class="anac-detail-value">
                            {{ $licence->date_naissance ? $licence->date_naissance->format('d/m/Y') : 'N/A' }}
                        </span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-globe"></i> @lang('trans.nationality')</span>
                        <span class="anac-detail-value">
                            {{ $licence->nationalite ? strtoupper($licence->nationalite) : 'N/A' }}
                        </span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-map-marker-alt"></i> @lang('trans.address')</span>
                        <span class="anac-detail-value">{{ $licence->adresse ?: 'N/A' }}</span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-plus"></i> @lang('trans.issue_date')</span>
                        <span class="anac-detail-value">
                            {{ $licence->date_deliverance ? $licence->date_deliverance->format('d/m/Y') : 'N/A' }}
                        </span>
                    </div>

                    @if ($licence->date_mise_a_jour)
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-sync-alt"></i> @lang('trans.update_date')</span>
                            <span class="anac-detail-value">{{ $licence->date_mise_a_jour->format('d/m/Y') }}</span>
                        </div>
                    @endif

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-check"></i> @lang('trans.expiry_date')</span>
                        <span class="anac-detail-value">
                            {{ $licence->date_expiration ? $licence->date_expiration->format('d/m/Y') : 'N/A' }}
                        </span>
                    </div>

                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-info-circle"></i> @lang('trans.status')</span>
                        <span class="anac-detail-value">
                            <span class="badge {{ $badgeClass }}">
                                @lang('trans.license_status.' . $expiryStatus['key'], $expiryStatus)
                            </span>
                        </span>
                    </div>

                    @if ($demande)
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-file-alt"></i> @lang('trans.licence_request')</span>
                            <span class="anac-detail-value">
                                <span class="anac-code">#{{ $demande->code ?? 'N/A' }}</span>
                                @if ($demande->typeDemande)
                                    — {{ LaravelLocalization::getCurrentLocale() === 'fr'
                                        ? $demande->typeDemande->nom_fr
                                        : $demande->typeDemande->nom_en }}
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer">
                <a href="{{ route('licences.show', $licence) }}" class="anac-btn anac-btn--ghost">
                    <i class="fas fa-eye"></i> @lang('trans.view')
                </a>
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    @lang('trans.close')
                </button>
            </div>
        </div>
    </div>
</div>
