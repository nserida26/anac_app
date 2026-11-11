@extends('centre.layouts.app', ['espace' => 'examinateur_anac'])

@section('title')
    @lang('trans.examens_realises')
@endsection

@section('contentheader')
    @lang('trans.examens_realises')
@endsection

@section('contentheaderactive')
    @lang('trans.examens_realises')
@endsection

@section('content')
<div class="card">
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>@lang('trans.date_examen')</th>
                    <th>@lang('trans.stagiaire')</th>
                    <th>@lang('trans.type_licence')</th>
                    <th>@lang('trans.type_formation')</th>
                    <th>@lang('trans.training_center')</th>
                    <th>@lang('trans.rapport_examen')</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($examens as $examen)
                    <tr>
                        <td>{{ optional($examen->date_formation)->format('d/m/Y') }}</td>
                        <td>{{ optional($examen->demandeur)->np }}</td>
                        <td>{{ optional($examen->typeLicence)->nom }}</td>
                        <td>{{ optional($examen->typeFormation)->nom }}</td>
                        <td>{{ optional($examen->centreFormation)->libelle ?? '—' }}</td>
                        <td>
                            @if ($examen->rapport)
                                <a href="{{ route('formations.rapport', $examen) }}" target="_blank"><i class="fas fa-file-pdf"></i></a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">@lang('trans.aucun_examen')</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $examens->links() }}</div>
</div>
@endsection
