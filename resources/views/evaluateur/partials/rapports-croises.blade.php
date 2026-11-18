{{-- Affichage croisé des rapports CEMPA / examinateur médical (MEA) du titulaire --}}
<div class="card rapports-croises">
    <x-anac-card-header icon="fas fa-random" :title="__('trans.rapports_cempa_mea_titulaire')"
        :count="$rapports->count()" />
    <div class="card-body">
        <div class="table-responsive">
            <table class="table anac-table">
                <thead>
                    <tr>
                        <th scope="col">@lang('trans.exam_date')</th>
                        <th scope="col">@lang('trans.source')</th>
                        <th scope="col">@lang('trans.aptitude')</th>
                        <th scope="col">@lang('trans.validity')</th>
                        <th scope="col">@lang('trans.avis_de_l_evaluateur')</th>
                        <th scope="col">@lang('trans.documents')</th>
                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rapports as $rapport)
                        <tr>
                            <td data-label="@lang('trans.exam_date')">{{ $rapport->date_examen }}</td>
                            <td data-label="@lang('trans.source')">
                                @if ($rapport->centre_medical_id)
                                    <span class="badge badge--info">CEMPA</span>
                                    {{ optional($rapport->centreMedical)->libelle }}
                                    <br><small class="text-muted">{{ optional($rapport->examinateur)->nom_complet }}</small>
                                @else
                                    <span class="badge badge--neutral">MEA</span>
                                    {{ optional($rapport->examinateur)->nom_complet }}
                                @endif
                            </td>
                            <td data-label="@lang('trans.aptitude')">{{ $rapport->aptitude }}</td>
                            <td data-label="@lang('trans.validity')">
                                {{ $rapport->validite_evaluateur ?: $rapport->validite }} @lang('trans.mois')
                            </td>
                            <td data-label="@lang('trans.avis_de_l_evaluateur')">
                                {{ $rapport->avis_evaluateur ? __('trans.avis_' . $rapport->avis_evaluateur) : '—' }}
                                @if ($rapport->valider_evaluateur)
                                    <br><span class="badge badge--success">@lang('trans.validated')</span>
                                    <small class="text-muted">{{ optional($rapport->evaluateur)->np }}</small>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @foreach (['attestation', 'rapport', 'rapport_evaluateur'] as $document)
                                    @if ($rapport->{$document})
                                        <a href="{{ route('examens-medicaux.document', [$rapport, $document]) }}"
                                            target="_blank" class="btn anac-action anac-action--blue anac-action--hint"
                                            aria-label="@lang('trans.' . $document)">
                                            <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                            <span>@lang('trans.' . $document)</span>
                                        </a>
                                        @include('examens_medicaux.partials.badge-confidentiel', ['document' => $document])
                                    @endif
                                @endforeach
                            </td>
                            <td>
                                <div class="anac-actions justify-content-end">
                                    <a href="{{ route('evaluateur.show', $rapport) }}"
                                        class="btn anac-action anac-action--grey anac-action--hint"
                                        aria-label="@lang('trans.view')">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                        <span>@lang('trans.view')</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="anac-empty">
                                    <i class="far fa-folder-open" aria-hidden="true"></i>
                                    <p class="mb-0">@lang('trans.aucun_rapport_cempa_mea')</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
