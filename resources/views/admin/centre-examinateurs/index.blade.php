@extends('layouts.admin')

@section('title')
    @lang('trans.examiners_management')
@endsection

@section('contentheader')
    @lang('trans.examiners_management')
@endsection

@section('contentheaderlink')
    <a href="{{ route('admin.examinateurs.index', ['type' => $type]) }}"> @lang('trans.all_examiners') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.all_examiners')
@endsection

@section('content')
    <div class="container-fluid">
        @include('admin.centre-examinateurs.partials.onglets', ['routeOnglet' => 'admin.examinateurs.index'])

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('admin.examinateurs.index', ['type' => $type])"
                            :q="$recherche" :per-page="$perPage"
                            :active-filter-count="request()->filled('statut') ? 1 : 0"
                            :parametres="['type' => $type]" filter-target="centreExaminateurFiltersModal" />

                        <div class="d-flex justify-content-end mb-2">
                            <a href="{{ route('admin.examinateurs.pending', ['type' => $type]) }}"
                                class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-user-clock" aria-hidden="true"></i>
                                @lang('trans.pending_validation') ({{ $stats['pending'] }})
                            </a>
                        </div>

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.examiner')</th>
                                        <th scope="col">
                                            @lang($type === 'medical' ? 'trans.medical_expertise_centre' : 'trans.training_center')
                                        </th>
                                        <th scope="col">
                                            @lang($type === 'medical' ? 'trans.approval_number' : 'trans.licence_number')
                                        </th>
                                        <th scope="col">@lang('trans.validity')</th>
                                        <th scope="col">@lang('trans.status')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($examinateurs as $examinateur)
                                        <tr>
                                            <td>
                                                {{ $examinateur->nom }} {{ $examinateur->prenom }}<br>
                                                <small class="text-muted">{{ $examinateur->email }}</small>
                                            </td>
                                            <td>{{ optional($examinateur->centre)->libelle ?? '—' }}</td>
                                            <td>{{ $examinateur->numero_licence_examinateur ?? '—' }}</td>
                                            <td>
                                                {{ optional($examinateur->date_debut_validite)->format('d/m/Y') ?? '—' }}
                                                &ndash;
                                                {{ optional($examinateur->date_fin_validite)->format('d/m/Y') ?? '—' }}
                                            </td>
                                            <td>
                                                @if ($examinateur->statut_validation === 'en_attente')
                                                    <span class="badge badge-warning">@lang('trans.pending')</span>
                                                @elseif ($examinateur->statut_validation === 'valide')
                                                    <span class="badge badge-success">@lang('trans.validated')</span>
                                                @else
                                                    <span class="badge badge-danger">@lang('trans.rejected')</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('admin.examinateurs.show', ['id' => $examinateur->id, 'type' => $type]) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">
                                                <div class="anac-empty">
                                                    <i class="far fa-folder-open" aria-hidden="true"></i>
                                                    <p class="mb-0">@lang('trans.no_results')</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($examinateurs->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $examinateurs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="centreExaminateurFiltersModal"
        :action="route('admin.examinateurs.index', ['type' => $type])" :q="$recherche" :per-page="$perPage"
        :per-page-options="$perPageOptions" :reset-url="route('admin.examinateurs.index', ['type' => $type])">
        <input type="hidden" name="type" value="{{ $type }}">

        <div class="form-group">
            <label for="filter_centre_examinateur_statut">@lang('trans.status')</label>
            <select name="statut" id="filter_centre_examinateur_statut" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach (['en_attente' => 'trans.pending', 'valide' => 'trans.validated', 'refuse' => 'trans.rejected'] as $statut => $libelle)
                    <option value="{{ $statut }}" {{ request('statut') === $statut ? 'selected' : '' }}>
                        @lang($libelle)
                    </option>
                @endforeach
            </select>
        </div>
    </x-anac-filter-modal>
@endsection
