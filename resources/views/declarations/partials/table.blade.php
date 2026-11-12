{{-- Liste de déclarations de formation (centre et PEL) : $routeFiche, $avecCentre --}}
<table class="table table-hover mb-0">
    <thead>
        <tr>
            <th>#</th>
            @if ($avecCentre)
                <th>@lang('trans.training_center')</th>
            @endif
            <th>@lang('trans.formation')</th>
            <th>@lang('trans.date_formation')</th>
            <th>@lang('trans.participants')</th>
            <th>@lang('trans.status')</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        @forelse ($declarations as $declaration)
            @php $parStatut = $declaration->participants->countBy('statut'); @endphp
            <tr>
                <td>{{ $declaration->id }}</td>
                @if ($avecCentre)
                    <td>{{ optional($declaration->centreFormation)->libelle }}</td>
                @endif
                <td>{{ optional($declaration->typeFormation)->nom }}@if ($declaration->intitule)<br><small class="text-muted">{{ $declaration->intitule }}</small>@endif</td>
                <td>{{ $declaration->date_formation->format('d/m/Y') }}</td>
                <td class="text-nowrap">
                    {{ $declaration->participants->count() }}
                    @foreach (\App\Models\ParticipantDeclaration::COULEURS as $statut => $couleur)
                        @if ($parStatut->get($statut))
                            <span class="badge badge-{{ $couleur }}" title="@lang('trans.participant_' . $statut)">{{ $parStatut->get($statut) }}</span>
                        @endif
                    @endforeach
                </td>
                <td><span class="badge badge-{{ $declaration->estTraitee() ? 'success' : 'warning' }}">@lang('trans.declaration_' . $declaration->statut)</span></td>
                <td><a href="{{ route($routeFiche, $declaration) }}" class="btn btn-info btn-sm"><i class="fas fa-eye"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">@lang('trans.aucune_declaration')</td></tr>
        @endforelse
    </tbody>
</table>
