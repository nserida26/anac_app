@extends('layouts.admin')

@section('title')
    @lang('trans.examinateurs_anac')
@endsection

@section('contentheader')
    @lang('trans.examiners_management')
@endsection

@section('contentheaderactive')
    @lang('trans.examinateurs_anac')
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        @foreach (['total' => 'primary', 'en_vigueur' => 'success', 'expiree' => 'warning', 'retiree' => 'secondary', 'a_verifier' => 'danger'] as $cle => $couleur)
            <div class="col-md col-6">
                <div class="small-box bg-{{ $couleur }}">
                    <div class="inner">
                        <h3>{{ $stats[$cle] }}</h3>
                        <p>@lang($cle === 'total' ? 'trans.total' : 'trans.autorisation_' . $cle)</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="form-inline">
                <div class="form-group mr-2">
                    <label class="mr-2">@lang('trans.status') :</label>
                    <select class="form-control" name="statut">
                        <option value="">@lang('trans.all')</option>
                        @foreach (['en_vigueur', 'expiree', 'retiree', 'a_verifier'] as $statut)
                            <option value="{{ $statut }}" {{ request('statut') === $statut ? 'selected' : '' }}>@lang('trans.autorisation_' . $statut)</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mr-2">
                    <input type="text" class="form-control" name="search" placeholder="@lang('trans.recherche_nom_numero')" value="{{ request('search') }}">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> @lang('trans.filter')</button>
                <a href="{{ route('examinateurs_anac.index') }}" class="btn btn-secondary ml-2"><i class="fas fa-times"></i> @lang('trans.reset')</a>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('trans.examinateurs_anac')</h3>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>@lang('trans.numero_autorisation')</th>
                        <th>@lang('trans.examiner')</th>
                        <th>@lang('trans.types_licence_autorises')</th>
                        <th>@lang('trans.date_delivrance')</th>
                        <th>@lang('trans.date_expiration_autorisation')</th>
                        <th>@lang('trans.status')</th>
                        <th>@lang('trans.actions')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($autorisations as $autorisation)
                        <tr>
                            <td>{{ $autorisation->numero ?? '—' }}</td>
                            <td>
                                {{ optional($autorisation->demandeur)->np }}<br>
                                <small class="text-muted">{{ optional(optional($autorisation->demandeur)->user)->email }}</small>
                            </td>
                            <td>{{ $autorisation->typesLicence->pluck('nom')->implode(', ') }}</td>
                            <td>{{ $autorisation->date_debut->format('d/m/Y') }}</td>
                            <td>{{ $autorisation->date_fin->format('d/m/Y') }}</td>
                            <td>
                                @include('admin.examinateurs_anac.partials.statut', ['designation' => $autorisation])
                                @if ($aVerifier->has($autorisation->id))
                                    <span class="badge badge-danger" data-toggle="tooltip"
                                          title="{{ __('trans.autorisation_a_verifier_aide', ['types' => $aVerifier[$autorisation->id]]) }}">
                                        <i class="fas fa-exclamation-triangle"></i> @lang('trans.autorisation_a_verifier')
                                    </span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('demandeurs.show', $autorisation->demandeur_id) }}" class="btn btn-info btn-sm" title="@lang('trans.view')">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if ($autorisation->document)
                                    <a href="{{ route('demandeurs.designations.document', $autorisation) }}" target="_blank" class="btn btn-secondary btn-sm" title="@lang('trans.document_autorisation')">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">@lang('trans.aucune_autorisation')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $autorisations->links() }}</div>
    </div>
</div>
@endsection
