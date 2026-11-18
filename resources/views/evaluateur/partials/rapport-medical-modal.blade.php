{{--
    Modale « Infos » d'un rapport médical (liste évaluateur/rapports-medicaux).
    Regroupe les données sorties du tableau : contacts, employeur, documents,
    observations, avis et circuit de validation.
    Les fichiers passent par la route sécurisée examens-medicaux.document.
--}}
@php
    $lienDocument = fn (string $document) => route('examens-medicaux.document', ['examen' => $examen, 'document' => $document]);
    $libellesAvis = ['valide' => 'trans.avis_valide', 'reserve' => 'trans.avis_reserve', 'suggestion' => 'trans.avis_suggestion'];
    $couleursAvis = ['valide' => 'success', 'reserve' => 'warning', 'suggestion' => 'info'];
    $compte = optional($examen->demandeur)->user;
@endphp

<div class="modal fade" id="rapportInfosModal-{{ $examen->id }}" tabindex="-1" role="dialog"
     aria-labelledby="rapportInfosModalLabel-{{ $examen->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="rapportInfosModalLabel-{{ $examen->id }}">
                    <i class="fas fa-notes-medical" aria-hidden="true"></i>
                    @lang('trans.rapport_medical') :
                    <span class="anac-modal__code">{{ optional($examen->demandeur)->np ?? '—' }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-user" aria-hidden="true"></i> @lang('trans.fl_name')</span>
                        <span class="anac-detail-value">{{ optional($examen->demandeur)->np ?? '—' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-day" aria-hidden="true"></i> @lang('trans.dob')</span>
                        <span class="anac-detail-value">{{ optional($examen->demandeur)->date_naissance ?? '—' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> @lang('trans.lieu_naissance')</span>
                        <span class="anac-detail-value">{{ optional($examen->demandeur)->lieu_naissance ?? '—' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-id-card" aria-hidden="true"></i> @lang('trans.licence')</span>
                        <span class="anac-detail-value">
                            @forelse (optional($examen->demandeur)->licences ?? [] as $licence)
                                <span class="badge badge--neutral">{{ $licence->type_licence }} — {{ $licence->numero_licence }}</span>
                            @empty
                                —
                            @endforelse
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-address-book" aria-hidden="true"></i> @lang('trans.contacts')</span>
                        <span class="anac-detail-value">
                            @if ($compte)
                                @if ($compte->email)
                                    <div><i class="fas fa-envelope" aria-hidden="true"></i> {{ $compte->email }}</div>
                                @endif
                                @if ($compte->whatsapp)
                                    <div><i class="fab fa-whatsapp" aria-hidden="true"></i> {{ $compte->whatsapp }}</div>
                                @endif
                            @else
                                —
                            @endif
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-building" aria-hidden="true"></i> @lang('trans.employeur')</span>
                        <span class="anac-detail-value">{{ optional($examen->demandeur)->employeur ?? '—' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-hospital" aria-hidden="true"></i> @lang('trans.source')</span>
                        <span class="anac-detail-value">
                            @if ($examen->centre_medical_id)
                                <span class="badge badge--info">@lang('trans.source_cempa')</span>
                                {{ optional($examen->centreMedical)->libelle ?? '—' }}
                            @else
                                <span class="badge badge--neutral">@lang('trans.source_mea')</span>
                                {{ optional($examen->examinateur)->nom_complet ?? '—' }}
                            @endif
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-check" aria-hidden="true"></i> @lang('trans.exam_date')</span>
                        <span class="anac-detail-value">{{ $examen->date_examen ?? '—' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-heartbeat" aria-hidden="true"></i> @lang('trans.medical_fitness')</span>
                        <span class="anac-detail-value">{{ $examen->aptitude ?? '—' }}</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-clock" aria-hidden="true"></i> @lang('trans.validity_evaluator')</span>
                        <span class="anac-detail-value">
                            {{ $examen->validite_evaluateur ?: $examen->validite }} @lang('trans.mois')
                            @if ((int) $examen->validite_evaluateur > 0 && (int) $examen->validite_evaluateur < (int) $examen->validite)
                                <span class="badge badge--warning">@lang('trans.validite_reduite')</span>
                            @endif
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-clipboard-check" aria-hidden="true"></i> @lang('trans.avis_de_l_evaluateur')</span>
                        <span class="anac-detail-value">
                            @if ($examen->avis_evaluateur)
                                <span class="badge badge--{{ $couleursAvis[$examen->avis_evaluateur] ?? 'neutral' }}">
                                    @lang($libellesAvis[$examen->avis_evaluateur] ?? 'trans.avis')
                                </span>
                            @else
                                <span class="badge badge--neutral">@lang('trans.avis_non_renseigne')</span>
                            @endif
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="far fa-comment-dots" aria-hidden="true"></i> @lang('trans.observations')</span>
                        <span class="anac-detail-value" style="white-space: pre-line">
                            {{ $examen->observations_evaluateur ?: '—' }}
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-paperclip" aria-hidden="true"></i> @lang('trans.documents')</span>
                        <span class="anac-detail-value">
                            <div class="anac-actions">
                                @foreach (['attestation' => 'trans.certificate', 'rapport' => 'trans.report', 'rapport_evaluateur' => 'trans.report_by_evaluator'] as $document => $libelle)
                                    @if ($examen->{$document})
                                        <a href="{{ $lienDocument($document) }}" target="_blank" rel="noopener"
                                           class="btn anac-action anac-action--blue anac-action--hint"
                                           aria-label="@lang($libelle)">
                                            <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                            <span>@lang($libelle)</span>
                                        </a>
                                        @include('examens_medicaux.partials.badge-confidentiel', ['document' => $document])
                                    @endif
                                @endforeach
                                @unless ($examen->attestation || $examen->rapport || $examen->rapport_evaluateur)
                                    —
                                @endunless
                            </div>
                        </span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-sitemap" aria-hidden="true"></i> @lang('trans.statut_circuit')</span>
                        <span class="anac-detail-value">
                            <span class="badge badge--{{ $examen->valider_examinateur ? 'success' : 'neutral' }}">@lang('trans.transmis')</span>
                            <span class="badge badge--{{ $examen->valider_evaluateur ? 'success' : 'neutral' }}">@lang('trans.evaluator')</span>
                            <span class="badge badge--{{ $examen->valider_sma ? 'success' : 'neutral' }}">SMA</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.close')</button>
            </div>
        </div>
    </div>
</div>
