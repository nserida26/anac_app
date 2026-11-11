@extends('centre.layouts.app')

@section('title')
    @lang('trans.examinateurs_anac')
@endsection

@section('contentheader')
    @lang('trans.sollicitations_examinateurs_anac')
@endsection

@section('contentheaderactive')
    @lang('trans.examinateurs_anac')
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        @include('examinateur_anac.partials.filtre_statut', ['route' => route('centre.sollicitations.index')])
        <a href="{{ route('centre.sollicitations.create') }}" class="btn btn-primary btn-sm ml-auto">
            <i class="fas fa-plus"></i> @lang('trans.solliciter_examinateur')
        </a>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>@lang('trans.date_examen')</th>
                    <th>@lang('trans.examinateur_anac')</th>
                    <th>@lang('trans.stagiaire')</th>
                    <th>@lang('trans.type_licence')</th>
                    <th>@lang('trans.status')</th>
                    <th>@lang('trans.actions')</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sollicitations as $sollicitation)
                    <tr>
                        <td>{{ $sollicitation->date_examen->format('d/m/Y') }}</td>
                        <td>{{ optional($sollicitation->examinateur())->np }}</td>
                        <td>{{ optional($sollicitation->demandeur)->np }}</td>
                        <td>{{ optional($sollicitation->typeLicence)->nom }}</td>
                        <td>@include('examinateur_anac.partials.statut_sollicitation')</td>
                        <td class="text-nowrap">
                            @if ($sollicitation->formation_id)
                                <a href="{{ route('formations.rapport', $sollicitation->formation_id) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-file-pdf"></i> @lang('trans.rapport_examen')
                                </a>
                            @endif
                            @if ($sollicitation->estAnnulable())
                                <form action="{{ route('centre.sollicitations.annuler', $sollicitation) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm(@json(__('trans.confirmer_annulation_sollicitation')))">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">@lang('trans.annuler')</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">@lang('trans.aucune_sollicitation')</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $sollicitations->links() }}</div>
</div>
@endsection
