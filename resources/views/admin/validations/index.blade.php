@extends('layouts.admin')

@section('title')
    @lang('trans.validations')
@endsection

@section('contentheader')
    @lang('trans.validations')
@endsection

@section('contentheaderlink')
    <a href="{{ route('validations') }}"> @lang('trans.validations') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.validations')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('validations')" :q="$recherche" :per-page="$perPage"
                            :active-filter-count="$activeFilterCount" filter-target="validationFiltersModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.category')</th>
                                        <th scope="col">@lang('trans.type')</th>
                                        <th scope="col">@lang('trans.license_number')</th>
                                        <th scope="col">@lang('trans.fl_name')</th>
                                        <th scope="col">@lang('trans.date')</th>
                                        <th scope="col">@lang('trans.start_date')</th>
                                        <th scope="col">@lang('trans.end_date')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($validations as $validation)
                                        <tr>
                                            <td>{{ optional($validation->typeLicence)->categorie ?? '—' }}</td>
                                            <td>{{ optional($validation->typeLicence)->nom ?? '—' }}</td>
                                            <td><span class="anac-code">{{ $validation->num_licence }}</span></td>
                                            <td>{{ optional(optional($validation->demande)->demandeur)->np ?? '—' }}</td>
                                            <td>{{ optional($validation->date_delivrance_licence)->format('d/m/Y') ?? '—' }}</td>
                                            <td>{{ optional($validation->date_debut_validite)->format('d/m/Y') ?? '—' }}</td>
                                            <td>{{ optional($validation->date_fin_validite)->format('d/m/Y') ?? '—' }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('admin.validation', $validation) }}" target="_blank"
                                                        rel="noopener"
                                                        class="btn anac-action anac-action--grey anac-action--hint"
                                                        aria-label="@lang('trans.print')">
                                                        <i class="fas fa-print" aria-hidden="true"></i>
                                                        <span>@lang('trans.print')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteValidationModal"
                                                        data-form="#deleteValidationForm"
                                                        data-detail="#deleteValidationDetail"
                                                        data-action="{{ route('validations.supprimer', $validation) }}"
                                                        data-label="{{ $validation->num_licence }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8">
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

                    @if ($validations->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $validations->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="validationFiltersModal" :action="route('validations')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('validations')">
        <div class="form-group">
            <label for="filter_validation_du">@lang('trans.from')</label>
            <input type="date" name="date_from" id="filter_validation_du" class="form-control"
                value="{{ $dateFrom }}">
        </div>

        <div class="form-group">
            <label for="filter_validation_au">@lang('trans.to')</label>
            <input type="date" name="date_to" id="filter_validation_au" class="form-control" value="{{ $dateTo }}">
        </div>

        <div class="form-group">
            <label for="filter_validation_type_licence">@lang('trans.type_licence')</label>
            <select name="type_licence" id="filter_validation_type_licence" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ($typeLicences as $typeLicence)
                    <option value="{{ $typeLicence->id }}"
                        {{ (string) request('type_licence') === (string) $typeLicence->id ? 'selected' : '' }}>
                        {{ $typeLicence->nom ?? $typeLicence->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-anac-filter-modal>

    <x-anac-delete-modal id="deleteValidationModal" form-id="deleteValidationForm" method="PATCH"
        :detail-label="__('trans.license_number')" />
@endsection
