@extends('layouts.admin')

@section('title')
    @lang('trans.qualifications')
@endsection

@section('contentheader')
    @lang('trans.qualifications')
@endsection

@section('contentheaderlink')
    <a href="{{ route('qualifications.index') }}"> @lang('trans.qualifications') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.qualifications')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtres à gauche, création à droite. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('qualifications.index') }}"
                            class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="@lang('trans.search')"
                                aria-label="@lang('trans.search')">

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#qualificationFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (request()->filled('usage'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('usage'))
                                <a href="{{ route('qualifications.index') }}"
                                    class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
                            data-target="#createRecordModal">
                            <i class="fas fa-plus" aria-hidden="true"></i> Create Qualification
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 80px;">No</th>
                                    <th scope="col">Libelle</th>
                                    <th scope="col" class="text-right">Usage</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($qualifications as $qualification)
                                    <tr>
                                        <td>#{{ str_pad($qualification->id, 3, '0', STR_PAD_LEFT) }}</td>
                                        <td><span class="anac-code">{{ $qualification->libelle ?? '—' }}</span></td>
                                        <td class="text-right">
                                            @if ($qualification->qualification_demandeurs_count > 0)
                                                <span
                                                    class="badge badge--success">{{ $qualification->qualification_demandeurs_count }}</span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--grey js-view-record"
                                                    data-libelle="{{ $qualification->libelle }}"
                                                    data-usage="{{ $qualification->qualification_demandeurs_count }}"
                                                    data-toggle="tooltip" title="View" aria-label="View">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--blue js-edit-record"
                                                    data-action="{{ route('qualifications.update', $qualification->id) }}"
                                                    data-libelle="{{ $qualification->libelle }}"
                                                    data-toggle="tooltip" title="Edit" aria-label="Edit">
                                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--red js-delete-record"
                                                    data-action="{{ route('qualifications.destroy', $qualification->id) }}"
                                                    data-name="{{ $qualification->libelle }}"
                                                    data-toggle="tooltip" title="Delete" aria-label="Delete">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">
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

                @if ($qualifications->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $qualifications->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Consultation d'une qualification (remplace la page show). --}}
    <div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="viewRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewRecordModalLabel">
                        <i class="fas fa-info-circle" aria-hidden="true"></i> Qualification :
                        <span class="anac-modal__code" id="view_libelle_modal"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="anac-detail-list">
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-tag" aria-hidden="true"></i> Libelle</span>
                            <span class="anac-detail-value" id="view_libelle"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-certificate" aria-hidden="true"></i> Demandeur qualifications</span>
                            <span class="anac-detail-value" id="view_usage"></span>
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

    {{-- Création d'une qualification. --}}
    <div class="modal fade" id="createRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="createRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRecordModalLabel">
                        <i class="fas fa-plus" aria-hidden="true"></i> Create Qualification
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('qualifications.store') }}">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="create_libelle">Libelle</label>
                            <input type="text" class="form-control @error('libelle') is-invalid @enderror"
                                id="create_libelle" name="libelle" value="{{ old('libelle') }}" required
                                autocomplete="off">
                            @error('libelle')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Create Qualification
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Édition d'une qualification : champ rempli par le script depuis la ligne cliquée. --}}
    <div class="modal fade" id="editRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="editRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecordModalLabel">
                        <i class="fas fa-pen" aria-hidden="true"></i> Update Qualification
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editRecordForm" method="POST" action="#">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="edit_libelle">Libelle</label>
                            <input type="text" class="form-control" id="edit_libelle" name="libelle" required
                                autocomplete="off">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Update Qualification
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modale des filtres : qualification utilisée ou non. --}}
    <div class="modal fade" id="qualificationFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="qualificationFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="qualificationFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('qualifications.index') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_usage">Usage</label>
                            <select name="usage" id="filter_usage" class="form-control">
                                <option value="" {{ request('usage') === null || request('usage') === '' ? 'selected' : '' }}>
                                    @lang('trans.all')
                                </option>
                                <option value="used" {{ request('usage') === 'used' ? 'selected' : '' }}>
                                    Used by a demandeur
                                </option>
                                <option value="unused" {{ request('usage') === 'unused' ? 'selected' : '' }}>
                                    Not used yet
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('qualifications.index') }}" class="btn btn-outline-secondary mr-auto">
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
                        Qualification : <span class="anac-modal__code" id="deleteRecordName"></span>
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

                $('#view_libelle_modal').text($el.attr('data-libelle'));
                $('#view_libelle').text($el.attr('data-libelle'));
                $('#view_usage').text($el.attr('data-usage') || '0');

                $('#viewRecordModal').modal('show');
            });

            $('.js-edit-record').on('click', function() {
                var $el = $(this);

                $('#editRecordForm').attr('action', $el.attr('data-action'));
                $('#edit_libelle').val($el.attr('data-libelle'));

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
