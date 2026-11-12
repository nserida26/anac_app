{{-- Participants d'une déclaration de formation (centre et PEL). $decider = true : actions du PEL. --}}
@php $decider = $decider ?? false; @endphp
<table class="table table-hover mb-0">
    <thead>
        <tr>
            <th>@lang('trans.participant')</th>
            <th>@lang('trans.identification')</th>
            <th>@lang('trans.attestation')</th>
            <th>@lang('trans.status')</th>
            @if ($decider)
                <th>@lang('trans.actions')</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach ($declaration->participants as $participant)
            <tr>
                <td>
                    {{ $participant->nom_complet }}<br>
                    <span class="badge badge-{{ $participant->estTitulaire() ? 'primary' : 'secondary' }}">
                        @lang($participant->estTitulaire() ? 'trans.titulaire' : 'trans.non_titulaire')
                    </span>
                </td>
                <td>
                    @if ($participant->estTitulaire())
                        @lang('trans.licence') : {{ optional(optional($participant->demandeur)->licence)->numero_licence ?? '—' }}
                    @else
                        NNI : {{ $participant->nni }}<br>
                        <small class="text-muted">{{ optional($participant->date_naissance)->format('d/m/Y') }}</small>
                    @endif
                </td>
                <td>
                    @if ($participant->attestation)
                        <a href="{{ asset('uploads/' . $participant->attestation) }}" target="_blank"><i class="fas fa-file-pdf"></i></a>
                    @else
                        <small class="text-muted">@lang('trans.document_collectif')</small>
                    @endif
                </td>
                <td>
                    <span class="badge badge-{{ $participant->couleur }}">@lang('trans.participant_' . $participant->statut)</span>
                    @if ($participant->motif_rejet)
                        <br><small class="text-muted">{{ $participant->motif_rejet }}</small>
                    @endif
                    @if ($participant->traite_le)
                        <br><small class="text-muted">{{ $participant->traite_le->format('d/m/Y H:i') }}</small>
                    @endif
                </td>
                @if ($decider)
                    <td class="text-nowrap">
                        @if ($participant->estEnAttente())
                            <form action="{{ route('declarations_formation.decider', $participant) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="decision" value="valider">
                                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> @lang('trans.validate')</button>
                            </form>
                            <button type="button" class="btn btn-danger btn-sm" data-toggle="collapse" data-target="#rejet-{{ $participant->id }}">
                                <i class="fas fa-times"></i> @lang('trans.rejeter')
                            </button>
                            <form action="{{ route('declarations_formation.decider', $participant) }}" method="POST" class="collapse mt-2" id="rejet-{{ $participant->id }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="decision" value="rejeter">
                                <textarea name="motif_rejet" class="form-control form-control-sm mb-1" rows="2" required maxlength="2000"
                                          placeholder="@lang('trans.motif_rejet')"></textarea>
                                <button type="submit" class="btn btn-danger btn-sm">@lang('trans.confirmer_rejet')</button>
                            </form>
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>
