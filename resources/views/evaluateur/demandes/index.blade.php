@extends('evaluateur.layouts.app')

@section('title')
    @lang('trans.visites_imputees')
@endsection

@section('contentheader')
    @lang('trans.visites_imputees')
@endsection

@section('contentheaderactive')
    @lang('trans.visites_imputees')
@endsection

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <form method="GET" class="form-inline">
                <input type="text" name="search" class="form-control mr-2" minlength="2" value="{{ request('search') }}"
                       placeholder="@lang('trans.recherche_nom_licence')">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> @lang('trans.search')</button>
                @if (request('search'))
                    <a href="{{ route('evaluateur.demandes.index') }}" class="btn btn-secondary ml-2"><i class="fas fa-times"></i></a>
                @endif
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>@lang('trans.demande')</th>
                        <th>@lang('trans.titulaire')</th>
                        <th>@lang('trans.licence')</th>
                        <th>@lang('trans.imputee_par')</th>
                        <th>@lang('trans.derniere_visite')</th>
                        <th>CEMPA/MEA</th>
                        <th>@lang('trans.status')</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($demandes as $demande)
                        @php $imputation = $demande->imputationActive; @endphp
                        <tr>
                            <td>
                                {{ $demande->code }}<br>
                                <small class="text-muted">{{ optional($demande->typeDemande)->nom_fr }}</small>
                            </td>
                            <td>{{ optional($demande->demandeur)->np }}</td>
                            <td>{{ optional(optional($demande->demandeur)->licence)->numero_licence ?? '—' }}</td>
                            <td>
                                @if ($imputation)
                                    {{ strtoupper($imputation->role_auteur) }}
                                    <br><small class="text-muted">{{ $imputation->created_at->format('d/m/Y') }}</small>
                                    @if ($imputation->commentaire)
                                        <br><small class="text-muted"><i class="fas fa-comment"></i> {{ $imputation->commentaire }}</small>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ optional($demande->medicalExaminations->sortByDesc('date_examen')->first())->date_examen ?? '—' }}</td>
                            <td>
                                @if (optional($demande->demandeur)->rapports_count)
                                    <span class="badge badge-info">{{ $demande->demandeur->rapports_count }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if (optional($demande->etatDemande)->evaluateur_valider)
                                    <span class="badge badge-success">@lang('trans.validated')</span>
                                @else
                                    <span class="badge badge-warning">@lang('trans.a_traiter')</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('evaluateur.demandes.show', $demande) }}" class="btn btn-info btn-sm">
                                    <i class="fas fa-eye"></i> @lang('trans.view')
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">@lang('trans.aucune_visite_imputee')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $demandes->links() }}</div>
    </div>
</div>
@endsection
