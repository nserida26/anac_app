@extends($layout)

@section('title')
    @lang('trans.registre_titulaires')
@endsection

@section('contentheader')
    @lang('trans.registre_titulaires')
@endsection

@section('contentheaderactive')
    @lang('trans.registre_titulaires')
@endsection

@php
    // Lien de tri : inverse le sens si la colonne est déjà triée.
    $lienTri = function (string $colonne) {
        $sens = request('tri', 'echeance') === $colonne && request('sens', 'asc') === 'asc' ? 'desc' : 'asc';
        return request()->fullUrlWithQuery(['tri' => $colonne, 'sens' => $sens, 'page' => null]);
    };
    $icone = fn (string $colonne) => request('tri', 'echeance') === $colonne
        ? (request('sens', 'asc') === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort text-muted';
    $couleurs = ['valide' => 'success', 'bientot' => 'warning', 'expiree' => 'danger'];
@endphp

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <form method="GET" class="form-inline">
                <input type="hidden" name="tri" value="{{ request('tri') }}">
                <input type="hidden" name="sens" value="{{ request('sens') }}">
                <input type="text" name="search" class="form-control mr-2 mb-1" minlength="2" value="{{ request('search') }}"
                       placeholder="@lang('trans.recherche_nom_licence')">
                <select name="validite" class="form-control mr-2 mb-1">
                    <option value="">@lang('trans.toutes_validites')</option>
                    @foreach (\App\Services\RegistreTitulairesService::FILTRES_VALIDITE as $filtre)
                        <option value="{{ $filtre }}" {{ request('validite') === $filtre ? 'selected' : '' }}>@lang('trans.validite_' . $filtre)</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary mb-1"><i class="fas fa-search"></i> @lang('trans.search')</button>
                @if (request()->hasAny(['search', 'validite']))
                    <a href="{{ url()->current() }}" class="btn btn-secondary ml-2 mb-1"><i class="fas fa-times"></i></a>
                @endif
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-sm mb-0">
                <thead>
                    <tr>
                        <th><a href="{{ $lienTri('np') }}">@lang('trans.titulaire') <i class="fas {{ $icone('np') }}"></i></a></th>
                        <th>@lang('trans.licence')</th>
                        <th><a href="{{ $lienTri('date_examen') }}">@lang('trans.derniere_visite') <i class="fas {{ $icone('date_examen') }}"></i></a></th>
                        <th><a href="{{ $lienTri('echeance') }}">@lang('trans.echeance') <i class="fas {{ $icone('echeance') }}"></i></a></th>
                        <th>@lang('trans.validity')</th>
                        <th>@lang('trans.centre_ou_examinateur')</th>
                        <th>@lang('trans.evaluateur_ayant_valide')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lignes as $ligne)
                        @php $statut = $registre->statut($ligne->echeance); @endphp
                        <tr>
                            <td>{{ $ligne->np }}</td>
                            <td>{{ $ligne->numero_licence ?? '—' }}</td>
                            <td>{{ \Carbon\Carbon::parse($ligne->date_examen)->format('d/m/Y') }}</td>
                            <td>
                                {{ $ligne->echeance ? \Carbon\Carbon::parse($ligne->echeance)->format('d/m/Y') : '—' }}
                                @if ($ligne->validite > \App\Services\RegistreTitulairesService::VALIDITE_MAX_MOIS)
                                    <br><span class="badge badge-secondary" title="{{ $ligne->validite }} @lang('trans.mois')">@lang('trans.a_verifier')</span>
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $couleurs[$statut] }}">@lang('trans.validite_' . $statut)</span></td>
                            <td>
                                <span class="badge badge-light">@lang('trans.nature_' . $ligne->nature)</span>
                                {{ $ligne->lieu ?: '—' }}
                            </td>
                            <td>{{ $ligne->evaluateur ?? __('trans.non_validee') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">@lang('trans.aucun_titulaire')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <small class="text-muted">{{ $lignes->total() }} @lang('trans.titulaires')</small>
            {{ $lignes->links() }}
        </div>
    </div>
</div>
@endsection
