@extends('layouts.admin')

@section('title')
    @lang('trans.type-airplanes')
@endsection

@section('contentheader')
    @lang('trans.type-airplanes')
@endsection

@section('contentheaderlink')
    <a href="{{ route('type-avions.index') }}"> @lang('trans.type-airplanes') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.type-airplanes')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtres à gauche, création à droite. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('type-avions.index') }}" class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="@lang('trans.search')"
                                aria-label="@lang('trans.search')">

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#typeAvionFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (request()->filled('usage'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('usage'))
                                <a href="{{ route('type-avions.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
                            data-target="#createRecordModal">
                            <i class="fas fa-plus" aria-hidden="true"></i> Create Aircraft Type
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col">Code</th>
                                    <th scope="col" class="text-right">Qualifications</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($typeAvions as $typeAvion)
                                    <tr>
                                        <td><span class="anac-code">{{ $typeAvion->code }}</span></td>
                                        <td class="text-right">
                                            @if ($typeAvion->qualification_demandeurs_count > 0)
                                                <span class="badge badge--success">{{ $typeAvion->qualification_demandeurs_count }}</span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--grey js-view-record"
                                                    data-code="{{ $typeAvion->code }}"
                                                    data-capacite="{{ $typeAvion->capacite }}"
                                                    data-charge="{{ $typeAvion->charge_max }}"
                                                    data-qualifications="{{ $typeAvion->qualification_demandeurs_count }}"
                                                    data-toggle="tooltip" title="View" aria-label="View">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--blue js-edit-record"
                                                    data-action="{{ route('type-avions.update', $typeAvion->id) }}"
                                                    data-code="{{ $typeAvion->code }}"
                                                    data-capacite="{{ $typeAvion->capacite }}"
                                                    data-charge="{{ $typeAvion->charge_max }}" data-toggle="tooltip"
                                                    title="Edit" aria-label="Edit">
                                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                                </button>

                                                <button type="button" class="btn anac-action anac-action--red js-delete-record"
                                                    data-action="{{ route('type-avions.destroy', $typeAvion->id) }}"
                                                    data-name="{{ $typeAvion->code }}" data-toggle="tooltip"
                                                    title="Delete" aria-label="Delete">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3">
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

                @if ($typeAvions->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $typeAvions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Consultation d'un type d'avion (remplace la page show). --}}
    <div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="viewRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewRecordModalLabel">
                        <i class="fas fa-info-circle" aria-hidden="true"></i> Aircraft type :
                        <span class="anac-modal__code" id="view_code"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="anac-detail-list">
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-users" aria-hidden="true"></i> Capacity</span>
                            <span class="anac-detail-value" id="view_capacite"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-weight-hanging" aria-hidden="true"></i> Max payload</span>
                            <span class="anac-detail-value" id="view_charge"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-certificate" aria-hidden="true"></i> Qualifications</span>
                            <span class="anac-detail-value" id="view_qualifications"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        @lang('trans.close')
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Création d'un type d'avion. --}}
    <div class="modal fade" id="createRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="createRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRecordModalLabel">
                        <i class="fas fa-plus" aria-hidden="true"></i> Create Aircraft Type
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('type-avions.store') }}">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="create_code">Code</label>
                            <input type="text" class="form-control @error('code') is-invalid @enderror" id="create_code"
                                name="code" value="{{ old('code') }}" required autocomplete="off"
                                placeholder="B737">
                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="create_capacite">Capacity</label>
                                <input type="number" min="0" class="form-control @error('capacite') is-invalid @enderror"
                                    id="create_capacite" name="capacite" value="{{ old('capacite') }}" required>
                                @error('capacite')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="create_charge_max">Max payload</label>
                                <input type="number" min="0"
                                    class="form-control @error('charge_max') is-invalid @enderror" id="create_charge_max"
                                    name="charge_max" value="{{ old('charge_max') }}" required>
                                @error('charge_max')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Create Aircraft Type
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Édition d'un type d'avion : champs remplis par le script depuis la ligne cliquée. --}}
    <div class="modal fade" id="editRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="editRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecordModalLabel">
                        <i class="fas fa-pen" aria-hidden="true"></i> Update Aircraft Type
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editRecordForm" method="POST" action="#">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_code">Code</label>
                            <input type="text" class="form-control" id="edit_code" name="code" required
                                autocomplete="off">
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="edit_capacite">Capacity</label>
                                <input type="number" min="0" class="form-control" id="edit_capacite" name="capacite"
                                    required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="edit_charge_max">Max payload</label>
                                <input type="number" min="0" class="form-control" id="edit_charge_max"
                                    name="charge_max" required>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Update Aircraft Type
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modale des filtres : type utilisé par au moins une qualification. --}}
    <div class="modal fade" id="typeAvionFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="typeAvionFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="typeAvionFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('type-avions.index') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_usage">Usage</label>
                            <select name="usage" id="filter_usage" class="form-control">
                                <option value="" {{ request('usage') === null || request('usage') === '' ? 'selected' : '' }}>
                                    @lang('trans.all')
                                </option>
                                <option value="used" {{ request('usage') === 'used' ? 'selected' : '' }}>
                                    Used in a qualification
                                </option>
                                <option value="unused" {{ request('usage') === 'unused' ? 'selected' : '' }}>
                                    Not used yet
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('type-avions.index') }}" class="btn btn-outline-secondary mr-auto">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                        </a>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            @lang('trans.close')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.apply')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Confirmation de suppression (une seule modale pour la liste). --}}
    <div class="modal fade" id="deleteRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="deleteRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal anac-modal--danger">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteRecordModalLabel">
                        <i class="fas fa-trash" aria-hidden="true"></i> @lang('trans.delete')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">This action permanently deletes the record. Do you confirm?</p>
                    <p class="mb-0 text-muted">
                        Aircraft type : <span class="anac-modal__code" id="deleteRecordName"></span>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <form id="deleteRecordForm" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash" aria-hidden="true"></i> @lang('trans.delete')
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('custom')
    <script>
        $(function() {
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });

            $('#createRecordModal').on('show.bs.modal', function() {
                $(this).find('form')[0].reset();
            });

            $('.js-view-record').on('click', function() {
                var $el = $(this);

                $('#view_code').text($el.attr('data-code'));
                $('#view_capacite').text($el.attr('data-capacite') || '0');
                $('#view_charge').text($el.attr('data-charge') || '0');
                $('#view_qualifications').text($el.attr('data-qualifications') || '0');

                $('#viewRecordModal').modal('show');
            });

            $('.js-edit-record').on('click', function() {
                var $el = $(this);

                $('#editRecordForm').attr('action', $el.attr('data-action'));
                $('#edit_code').val($el.attr('data-code'));
                $('#edit_capacite').val($el.attr('data-capacite'));
                $('#edit_charge_max').val($el.attr('data-charge'));

                $('#editRecordModal').modal('show');
            });

            $('.js-delete-record').on('click', function() {
                $('#deleteRecordForm').attr('action', $(this).data('action'));
                $('#deleteRecordName').text($(this).data('name'));
                $('#deleteRecordModal').modal('show');
            });
        });
    </script>
@endpush
