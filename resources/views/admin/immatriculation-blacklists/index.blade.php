@extends('layouts.admin')

@section('title')
    @lang('trans.immatriculation_blacklists')
@endsection

@section('contentheader')
    @lang('trans.immatriculation_blacklists')
@endsection

@section('contentheaderlink')
    <a href="{{ route('admin.immatriculation-blacklists.index') }}"> @lang('trans.immatriculation_blacklists') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.immatriculation_blacklists')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtre à gauche, ajout à droite. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('admin.immatriculation-blacklists.index') }}"
                            class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2"
                                placeholder="@lang('trans.immatriculation_pattern')..." aria-label="@lang('trans.search')">

                            @if (request()->filled('match_type'))
                                <input type="hidden" name="match_type" value="{{ request('match_type') }}">
                            @endif

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#blacklistFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (request()->filled('match_type'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('match_type'))
                                <a href="{{ route('admin.immatriculation-blacklists.index') }}"
                                    class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
                            data-target="#createRecordModal">
                            <i class="fas fa-plus" aria-hidden="true"></i> @lang('trans.add_blacklist_entry')
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col">@lang('trans.immatriculation_pattern')</th>
                                    <th scope="col">@lang('trans.blacklist_match_type')</th>
                                    <th scope="col">@lang('trans.motif')</th>
                                    <th scope="col">@lang('trans.added_by')</th>
                                    <th scope="col">@lang('trans.date')</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($entries as $entry)
                                    <tr>
                                        <td><span class="badge badge--danger">{{ $entry->pattern }}</span></td>
                                        <td>
                                            {{ $entry->match_type === 'exact' ? __('trans.blacklist_match_exact') : __('trans.blacklist_match_prefix') }}
                                        </td>
                                        <td>{{ $entry->motif ?: '—' }}</td>
                                        <td>{{ optional($entry->creePar)->email ?: '—' }}</td>
                                        <td>{{ $entry->created_at ? $entry->created_at->format('d/m/Y') : '—' }}</td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--grey js-view-record"
                                                    data-pattern="{{ $entry->pattern }}"
                                                    data-match="{{ $entry->match_type === 'exact' ? __('trans.blacklist_match_exact') : __('trans.blacklist_match_prefix') }}"
                                                    data-motif="{{ $entry->motif }}"
                                                    data-auteur="{{ optional($entry->creePar)->email }}"
                                                    data-date="{{ $entry->created_at ? $entry->created_at->format('d/m/Y H:i') : '' }}"
                                                    data-toggle="tooltip" title="@lang('trans.view')"
                                                    aria-label="@lang('trans.view')">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--red js-delete-record"
                                                    data-action="{{ route('admin.immatriculation-blacklists.destroy', $entry) }}"
                                                    data-name="{{ $entry->pattern }}"
                                                    data-toggle="tooltip" title="@lang('trans.delete')"
                                                    aria-label="@lang('trans.delete')">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <div class="anac-empty">
                                                <i class="fas fa-ban" aria-hidden="true"></i>
                                                <p class="mb-0">@lang('trans.no_blacklist_entries')</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($entries->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $entries->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Ajout d'un motif de blocage. --}}
    <div class="modal fade" id="createRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="createRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRecordModalLabel">
                        <i class="fas fa-ban" aria-hidden="true"></i> @lang('trans.add_blacklist_entry')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form action="{{ route('admin.immatriculation-blacklists.store') }}" method="POST">
                    @csrf

                    <div class="modal-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="create_pattern">
                                    @lang('trans.immatriculation_pattern') <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                    class="form-control text-uppercase @error('pattern') is-invalid @enderror"
                                    id="create_pattern" name="pattern" placeholder="4X" maxlength="20" required
                                    value="{{ old('pattern') }}" autocomplete="off">
                                @error('pattern')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="create_match_type">@lang('trans.blacklist_match_type')</label>
                                <select class="form-control" id="create_match_type" name="match_type">
                                    <option value="prefix"
                                        {{ old('match_type', 'prefix') == 'prefix' ? 'selected' : '' }}>
                                        @lang('trans.blacklist_match_prefix')
                                    </option>
                                    <option value="exact" {{ old('match_type') == 'exact' ? 'selected' : '' }}>
                                        @lang('trans.blacklist_match_exact')
                                    </option>
                                </select>
                                <small class="form-text text-muted">@lang('trans.immatriculation_pattern_help')</small>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label for="create_motif">@lang('trans.motif')</label>
                            <input type="text" class="form-control @error('motif') is-invalid @enderror"
                                id="create_motif" name="motif" maxlength="255" value="{{ old('motif') }}"
                                autocomplete="off">
                            @error('motif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger mt-3 mb-0">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus" aria-hidden="true"></i> @lang('trans.add')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Consultation d'un motif. --}}
    <div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="viewRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal anac-modal--danger">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewRecordModalLabel">
                        <i class="fas fa-ban" aria-hidden="true"></i> @lang('trans.immatriculation_pattern') :
                        <span class="anac-modal__code" id="view_pattern"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="anac-detail-list">
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-equals" aria-hidden="true"></i> @lang('trans.blacklist_match_type')</span>
                            <span class="anac-detail-value" id="view_match"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-comment" aria-hidden="true"></i> @lang('trans.motif')</span>
                            <span class="anac-detail-value" id="view_motif"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-user" aria-hidden="true"></i> @lang('trans.added_by')</span>
                            <span class="anac-detail-value" id="view_auteur"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-calendar" aria-hidden="true"></i> @lang('trans.date')</span>
                            <span class="anac-detail-value" id="view_date"></span>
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

    {{-- Filtres : type de correspondance. --}}
    <div class="modal fade" id="blacklistFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="blacklistFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="blacklistFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('admin.immatriculation-blacklists.index') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_match_type">@lang('trans.blacklist_match_type')</label>
                            <select name="match_type" id="filter_match_type" class="form-control">
                                <option value="">@lang('trans.all')</option>
                                <option value="prefix" {{ request('match_type') === 'prefix' ? 'selected' : '' }}>
                                    @lang('trans.blacklist_match_prefix')
                                </option>
                                <option value="exact" {{ request('match_type') === 'exact' ? 'selected' : '' }}>
                                    @lang('trans.blacklist_match_exact')
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('admin.immatriculation-blacklists.index') }}"
                            class="btn btn-outline-secondary mr-auto">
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

    {{-- Confirmation de suppression. --}}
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
                    <p class="mb-2">@lang('trans.confirm_delete')</p>
                    <p class="mb-0 text-muted">
                        @lang('trans.immatriculation_pattern') : <span class="anac-modal__code"
                            id="deleteRecordName"></span>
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

            $('.js-view-record').on('click', function() {
                var $el = $(this);
                var empty = '—';

                $('#view_pattern').text($el.attr('data-pattern') || empty);
                $('#view_match').text($el.attr('data-match') || empty);
                $('#view_motif').text($el.attr('data-motif') || empty);
                $('#view_auteur').text($el.attr('data-auteur') || empty);
                $('#view_date').text($el.attr('data-date') || empty);

                $('#viewRecordModal').modal('show');
            });

            $('.js-delete-record').on('click', function() {
                $('#deleteRecordForm').attr('action', $(this).data('action'));
                $('#deleteRecordName').text($(this).data('name'));
                $('#deleteRecordModal').modal('show');
            });
        });
    </script>
@endpush
