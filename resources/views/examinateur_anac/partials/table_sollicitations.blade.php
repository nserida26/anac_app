{{-- Sollicitations reçues par l'Examinateur ANAC --}}
<table class="table table-hover mb-0">
    <thead>
        <tr>
            <th>@lang('trans.date_examen')</th>
            <th>@lang('trans.training_center')</th>
            <th>@lang('trans.stagiaire')</th>
            <th>@lang('trans.type_licence')</th>
            <th>@lang('trans.lieu')</th>
            <th>@lang('trans.status')</th>
            <th>@lang('trans.actions')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($sollicitations as $sollicitation)
            <tr>
                <td>{{ $sollicitation->date_examen->format('d/m/Y') }}</td>
                <td>{{ optional($sollicitation->centreFormation)->libelle }}</td>
                <td>{{ optional($sollicitation->demandeur)->np }}</td>
                <td>{{ optional($sollicitation->typeLicence)->nom }}</td>
                <td>
                    {{ $sollicitation->lieu }}
                    @if ($sollicitation->message)
                        <br><small class="text-muted">{{ $sollicitation->message }}</small>
                    @endif
                </td>
                <td>@include('examinateur_anac.partials.statut_sollicitation')</td>
                <td class="text-nowrap">@include('examinateur_anac.partials.actions_sollicitation')</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted">@lang('trans.aucune_sollicitation')</td></tr>
        @endforelse
    </tbody>
</table>
