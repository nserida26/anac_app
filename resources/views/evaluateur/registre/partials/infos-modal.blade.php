{{-- Fiche d'un titulaire du registre : identité, licences détenues et visite retenue.
     Rendue une fois par ligne, après le tableau ; les données viennent de la requête paginée. --}}
@php
    $statutVisite = $registre->statut($ligne->echeance);
    $dateOuTiret = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('d/m/Y') : '—';
    $valeurOuTiret = fn ($valeur) => filled($valeur) ? $valeur : '—';

    // La photo n'est affichée que si le fichier existe réellement, sinon les initiales.
    $photo = filled($ligne->photo) ? ltrim($ligne->photo, '/') : null;
    $photoDisponible = $photo !== null && file_exists(public_path('uploads/' . $photo));
    $initiales = collect(preg_split('/\s+/', trim((string) $ligne->np)))
        ->filter()
        ->take(2)
        ->map(fn ($mot) => mb_strtoupper(mb_substr($mot, 0, 1)))
        ->implode('');
@endphp

<div class="modal fade infos-titulaire" id="titulaireInfos-{{ $ligne->demandeur_id }}" tabindex="-1" role="dialog"
    aria-labelledby="titulaireInfosLabel-{{ $ligne->demandeur_id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered infos-titulaire__dialog" role="document">
        <div class="modal-content anac-modal infos-titulaire__content">
            <div class="modal-header infos-titulaire__header">
                <div class="infos-titulaire__identity">
                    @if ($photoDisponible)
                        <img src="{{ asset('uploads/' . $photo) }}" alt="" class="infos-titulaire__avatar">
                    @else
                        <span class="infos-titulaire__avatar infos-titulaire__avatar--initiales"
                            aria-hidden="true">{{ $initiales ?: '?' }}</span>
                    @endif

                    <div class="infos-titulaire__identity-text">
                        <h5 class="infos-titulaire__name" id="titulaireInfosLabel-{{ $ligne->demandeur_id }}">
                            {{ $ligne->np }}
                        </h5>
                        <div class="infos-titulaire__chips">
                            <span class="infos-titulaire__chip">
                                <i class="fas fa-folder" aria-hidden="true"></i>
                                @lang('trans.dossier') {{ $valeurOuTiret($ligne->dossier) }}
                            </span>

                            @if ($ligne->compagnie)
                                <span class="infos-titulaire__chip">
                                    <i class="fas fa-plane" aria-hidden="true"></i> {{ $ligne->compagnie }}
                                </span>
                            @endif

                            @if ($ligne->is_instructeur)
                                <span class="infos-titulaire__chip infos-titulaire__chip--accent">
                                    <i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>
                                    @lang('trans.instructeur')
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <button type="button" class="close infos-titulaire__close" data-dismiss="modal"
                    aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="row">
                    {{-- Identité --}}
                    <div class="col-lg-4 mb-3 mb-lg-0">
                        <div class="infos-titulaire__card">
                            <h6 class="infos-titulaire__card-title">
                                <i class="fas fa-id-card" aria-hidden="true"></i> @lang('trans.identite')
                            </h6>
                            <div class="anac-detail-list">
                                <div class="anac-detail-row">
                                    <span class="anac-detail-label">@lang('trans.date_naissance')</span>
                                    <span class="anac-detail-value">{{ $dateOuTiret($ligne->date_naissance) }}</span>
                                </div>
                                <div class="anac-detail-row">
                                    <span class="anac-detail-label">@lang('trans.lieu_naissance')</span>
                                    <span class="anac-detail-value">{{ $valeurOuTiret($ligne->lieu_naissance) }}</span>
                                </div>
                                <div class="anac-detail-row">
                                    <span class="anac-detail-label">@lang('trans.nationalite')</span>
                                    <span class="anac-detail-value">{{ $valeurOuTiret($ligne->nationalite) }}</span>
                                </div>
                                <div class="anac-detail-row">
                                    <span class="anac-detail-label">@lang('trans.adresse')</span>
                                    <span class="anac-detail-value">{{ $valeurOuTiret($ligne->adresse) }}</span>
                                </div>
                                <div class="anac-detail-row">
                                    <span class="anac-detail-label">@lang('trans.adresse_employeur')</span>
                                    <span class="anac-detail-value">{{ $valeurOuTiret($ligne->adresse_employeur) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Visite retenue : échéance mise en avant, puis détail en tuiles. --}}
                    <div class="col-lg-8">
                        <div class="infos-titulaire__card">
                            <h6 class="infos-titulaire__card-title">
                                <i class="fas fa-file-medical" aria-hidden="true"></i> @lang('trans.visite_retrouvee')
                            </h6>

                            <div class="infos-titulaire__echeance">
                                <div>
                                    <span class="infos-titulaire__echeance-label">@lang('trans.echeance')</span>
                                    <span class="infos-titulaire__echeance-date">{{ $dateOuTiret($ligne->echeance) }}</span>
                                </div>
                                <span class="badge badge--{{ $statutVisite }} infos-titulaire__badge">
                                    @lang('trans.validite_' . $statutVisite)
                                </span>
                            </div>

                            <div class="infos-titulaire__tiles">
                                <div class="infos-titulaire__tile">
                                    <span class="infos-titulaire__tile-label">@lang('trans.derniere_visite')</span>
                                    <span class="infos-titulaire__tile-value">{{ $dateOuTiret($ligne->date_examen) }}</span>
                                </div>
                                <div class="infos-titulaire__tile">
                                    <span class="infos-titulaire__tile-label">@lang('trans.validity')</span>
                                    <span class="infos-titulaire__tile-value">{{ $ligne->validite }} @lang('trans.mois')</span>
                                </div>
                                <div class="infos-titulaire__tile infos-titulaire__tile--wide">
                                    <span class="infos-titulaire__tile-label">@lang('trans.centre_ou_examinateur')</span>
                                    <span class="infos-titulaire__tile-value">
                                        <span class="badge badge--neutral">@lang('trans.nature_' . $ligne->nature)</span>
                                        {{ $valeurOuTiret($ligne->lieu) }}
                                    </span>
                                </div>
                                <div class="infos-titulaire__tile">
                                    <span class="infos-titulaire__tile-label">@lang('trans.source')</span>
                                    <span class="infos-titulaire__tile-value">
                                        {{ $ligne->source === 'rapport' ? __('trans.source_rapport') : __('trans.source_demande') }}
                                    </span>
                                </div>
                                <div class="infos-titulaire__tile">
                                    <span class="infos-titulaire__tile-label">@lang('trans.evaluateur_ayant_valide')</span>
                                    <span class="infos-titulaire__tile-value">{{ $ligne->evaluateur ?? __('trans.non_validee') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Licences détenues --}}
                <div class="infos-titulaire__card mt-3">
                    <h6 class="infos-titulaire__card-title">
                        <i class="fas fa-id-badge" aria-hidden="true"></i> @lang('trans.licences_detenu')
                        <span class="infos-titulaire__count">{{ $licences->count() }}</span>
                    </h6>

                    @if ($licences->isEmpty())
                        <p class="text-muted mb-0">@lang('trans.aucune_licence')</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm mb-0 infos-titulaire__table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.licence')</th>
                                        <th scope="col">@lang('trans.numero_licence')</th>
                                        <th scope="col">@lang('trans.date_deliverance')</th>
                                        <th scope="col">@lang('trans.expiration_date')</th>
                                        <th scope="col" class="text-right">@lang('trans.status')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($licences as $licence)
                                        @php
                                            $expiree = $licence->date_expiration
                                                && \Carbon\Carbon::parse($licence->date_expiration)->lt(today());
                                        @endphp
                                        <tr>
                                            <td class="font-weight-bold">{{ $valeurOuTiret($licence->type_licence) }}</td>
                                            <td>{{ $valeurOuTiret($licence->numero_licence) }}</td>
                                            <td>{{ $dateOuTiret($licence->date_deliverance) }}</td>
                                            <td>{{ $dateOuTiret($licence->date_expiration) }}</td>
                                            <td class="text-right">
                                                @if ($licence->licence_bloque)
                                                    <span class="badge badge--danger">@lang('trans.licence_bloquee')</span>
                                                @elseif ($expiree)
                                                    <span class="badge badge--danger">@lang('trans.validite_expiree')</span>
                                                @elseif ($licence->licence_valide)
                                                    <span class="badge badge--success">@lang('trans.validite_valide')</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer infos-titulaire__footer">
                <span class="text-muted small">@lang('trans.registre_titulaires')</span>
                <button type="button" class="btn btn-primary" data-dismiss="modal">
                    <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.close')
                </button>
            </div>
        </div>
    </div>
</div>
