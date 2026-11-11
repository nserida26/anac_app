{{-- Affichage croisé, dans une couleur distincte, des rapports CEMPA / examinateur médical (MEA) du titulaire --}}
<div class="card card-outline card-info rapports-croises">
    <div class="card-header bg-info">
        <h3 class="card-title"><i class="fas fa-random"></i> @lang('trans.rapports_cempa_mea_titulaire')</h3>
        <div class="card-tools"><span class="badge badge-light">{{ $rapports->count() }}</span></div>
    </div>
    <div class="card-body table-responsive p-0" style="background-color: #e8f6f9;">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>@lang('trans.exam_date')</th>
                    <th>@lang('trans.source')</th>
                    <th>@lang('trans.aptitude')</th>
                    <th>@lang('trans.validity')</th>
                    <th>@lang('trans.avis_de_l_evaluateur')</th>
                    <th>@lang('trans.documents')</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rapports as $rapport)
                    <tr>
                        <td>{{ $rapport->date_examen }}</td>
                        <td>
                            @if ($rapport->centre_medical_id)
                                <span class="badge badge-info">CEMPA</span> {{ optional($rapport->centreMedical)->libelle }}
                                <br><small class="text-muted">{{ optional($rapport->examinateur)->nom_complet }}</small>
                            @else
                                <span class="badge badge-primary">MEA</span> {{ optional($rapport->examinateur)->nom_complet }}
                            @endif
                        </td>
                        <td>{{ $rapport->aptitude }}</td>
                        <td>{{ $rapport->validite_evaluateur ?: $rapport->validite }} @lang('trans.mois')</td>
                        <td>
                            {{ $rapport->avis_evaluateur ? __('trans.avis_' . $rapport->avis_evaluateur) : '—' }}
                            @if ($rapport->valider_evaluateur)
                                <br><span class="badge badge-success">@lang('trans.validated')</span>
                                <small class="text-muted">{{ optional($rapport->evaluateur)->np }}</small>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @foreach (['attestation', 'rapport', 'rapport_evaluateur'] as $document)
                                @if ($rapport->{$document})
                                    <a href="{{ route('examens-medicaux.document', [$rapport, $document]) }}" target="_blank"
                                       class="btn btn-outline-info btn-sm" title="@lang('trans.' . $document)"><i class="fas fa-file-pdf"></i></a>
                                @endif
                            @endforeach
                        </td>
                        <td>
                            <a href="{{ route('evaluateur.show', $rapport) }}" class="btn btn-info btn-sm"><i class="fas fa-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">@lang('trans.aucun_rapport_cempa_mea')</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
