@extends('layouts.admin')

@section('title')
    @lang('trans.compagny')
@endsection

@section('contentheader')
    @lang('trans.compagny')
@endsection

@section('contentheaderlink')
    <a href="{{ route('compagnies.index') }}"> @lang('trans.compagny') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.compagny')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtres à gauche, création à droite. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('compagnies.index') }}" class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="@lang('trans.search')"
                                aria-label="@lang('trans.search')">

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#compagnyFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (request()->filled('plafond'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('plafond'))
                                <a href="{{ route('compagnies.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
                            data-target="#createRecordModal">
                            <i class="fas fa-plus" aria-hidden="true"></i> Create Operator
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col">Company</th>
                                    <th scope="col">Address</th>
                                    <th scope="col" class="text-right">Basket</th>
                                    <th scope="col" class="text-right">Ceiling</th>
                                    <th scope="col">Account</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($compagnies as $compagny)
                                    <tr>
                                        <td><span class="anac-code">{{ $compagny->nom_entreprise }}</span></td>
                                        <td>{{ $compagny->adresse ?? '—' }}</td>
                                        <td class="text-right">{{ $compagny->panier }}</td>
                                        <td class="text-right">
                                            @if (is_null($compagny->plafond))
                                                <span class="text-muted">&mdash;</span>
                                            @elseif ($compagny->panier > $compagny->plafond)
                                                <span class="badge badge--danger">{{ $compagny->plafond }}</span>
                                            @else
                                                <span class="badge badge--success">{{ $compagny->plafond }}</span>
                                            @endif
                                        </td>
                                        <td>{{ optional($compagny->user)->email ?? '—' }}</td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--grey js-view-record"
                                                    data-nom="{{ $compagny->nom_entreprise }}"
                                                    data-adresse="{{ $compagny->adresse }}"
                                                    data-panier="{{ $compagny->panier }}"
                                                    data-plafond="{{ $compagny->plafond }}"
                                                    data-compte="{{ optional($compagny->user)->email }}"
                                                    data-code="{{ $compagny->code }}"
                                                    data-email="{{ $compagny->email }}"
                                                    data-telephone="{{ $compagny->telephone }}"
                                                    data-toggle="tooltip" title="View" aria-label="View">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--blue js-edit-record"
                                                    data-action="{{ route('compagnies.update', $compagny->id) }}"
                                                    data-nom="{{ $compagny->nom_entreprise }}"
                                                    data-adresse="{{ $compagny->adresse }}"
                                                    data-panier="{{ $compagny->panier }}"
                                                    data-plafond="{{ $compagny->plafond }}"
                                                    data-user="{{ $compagny->user_id }}" data-toggle="tooltip"
                                                    title="Edit" aria-label="Edit">
                                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                                </button>

                                                <button type="button" class="btn anac-action anac-action--red js-delete-record"
                                                    data-action="{{ route('compagnies.destroy', $compagny->id) }}"
                                                    data-name="{{ $compagny->nom_entreprise }}" data-toggle="tooltip"
                                                    title="Delete" aria-label="Delete">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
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

                @if ($compagnies->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $compagnies->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Consultation d'un opérateur (remplace la page show). --}}
    <div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="viewRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewRecordModalLabel">
                        <i class="fas fa-info-circle" aria-hidden="true"></i> Operator :
                        <span class="anac-modal__code" id="view_nom"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="anac-detail-list">
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-building" aria-hidden="true"></i> Address</span>
                            <span class="anac-detail-value" id="view_adresse"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-code" aria-hidden="true"></i> Code</span>
                            <span class="anac-detail-value" id="view_code"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-envelope" aria-hidden="true"></i> Email</span>
                            <span class="anac-detail-value" id="view_email"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-phone" aria-hidden="true"></i> Phone</span>
                            <span class="anac-detail-value" id="view_telephone"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-user" aria-hidden="true"></i> Account</span>
                            <span class="anac-detail-value" id="view_compte"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-shopping-basket" aria-hidden="true"></i> Basket</span>
                            <span class="anac-detail-value" id="view_panier"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-gauge-high" aria-hidden="true"></i> Ceiling</span>
                            <span class="anac-detail-value" id="view_plafond"></span>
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

    {{-- Création d'un opérateur. --}}
    <div class="modal fade" id="createRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="createRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRecordModalLabel">
                        <i class="fas fa-plus" aria-hidden="true"></i> Create Operator
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('compagnies.store') }}">
                    @csrf

                    <div class="modal-body">
                        <div class="form-row">
                            <div class="form-group col-md-7">
                                <label for="create_nom_entreprise">Company name</label>
                                <input type="text" class="form-control @error('nom_entreprise') is-invalid @enderror"
                                    id="create_nom_entreprise" name="nom_entreprise"
                                    value="{{ old('nom_entreprise') }}" required autocomplete="off">
                                @error('nom_entreprise')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group col-md-5">
                                <label for="create_panier">Basket</label>
                                <input type="number" step="0.01" min="0"
                                    class="form-control @error('panier') is-invalid @enderror" id="create_panier"
                                    name="panier" value="{{ old('panier') }}" required>
                                @error('panier')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="create_adresse">Address</label>
                            <input type="text" class="form-control @error('adresse') is-invalid @enderror"
                                id="create_adresse" name="adresse" value="{{ old('adresse') }}" required
                                autocomplete="off">
                            @error('adresse')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="create_plafond">Ceiling</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="create_plafond"
                                    name="plafond" value="{{ old('plafond') }}" placeholder="No ceiling">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="create_user_id">Account</label>
                                <select class="form-control @error('user_id') is-invalid @enderror" id="create_user_id"
                                    name="user_id" required>
                                    <option value="">Select an account</option>
                                    @foreach ($users as $userId => $userEmail)
                                        <option value="{{ $userId }}"
                                            {{ (string) old('user_id') === (string) $userId ? 'selected' : '' }}>
                                            {{ $userEmail }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('user_id')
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
                            <i class="fas fa-check" aria-hidden="true"></i> Create Operator
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Édition d'un opérateur : champs remplis par le script depuis la ligne cliquée. --}}
    <div class="modal fade" id="editRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="editRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecordModalLabel">
                        <i class="fas fa-pen" aria-hidden="true"></i> Update Operator
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editRecordForm" method="POST" action="#">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <div class="form-row">
                            <div class="form-group col-md-7">
                                <label for="edit_nom_entreprise">Company name</label>
                                <input type="text" class="form-control" id="edit_nom_entreprise"
                                    name="nom_entreprise" required autocomplete="off">
                            </div>
                            <div class="form-group col-md-5">
                                <label for="edit_panier">Basket</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="edit_panier"
                                    name="panier" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_adresse">Address</label>
                            <input type="text" class="form-control" id="edit_adresse" name="adresse" required
                                autocomplete="off">
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="edit_plafond">Ceiling</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="edit_plafond"
                                    name="plafond" placeholder="No ceiling">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="edit_user_id">Account</label>
                                <select class="form-control" id="edit_user_id" name="user_id" required>
                                    <option value="">Select an account</option>
                                    @foreach ($users as $userId => $userEmail)
                                        <option value="{{ $userId }}">{{ $userEmail }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Update Operator
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modale des filtres : état du plafond de consommation. --}}
    <div class="modal fade" id="compagnyFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="compagnyFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="compagnyFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('compagnies.index') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_plafond">Ceiling</label>
                            <select name="plafond" id="filter_plafond" class="form-control">
                                <option value="" {{ request('plafond') === null || request('plafond') === '' ? 'selected' : '' }}>
                                    @lang('trans.all')
                                </option>
                                <option value="over" {{ request('plafond') === 'over' ? 'selected' : '' }}>
                                    Over the ceiling
                                </option>
                                <option value="under" {{ request('plafond') === 'under' ? 'selected' : '' }}>
                                    Within the ceiling
                                </option>
                                <option value="none" {{ request('plafond') === 'none' ? 'selected' : '' }}>
                                    No ceiling
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('compagnies.index') }}" class="btn btn-outline-secondary mr-auto">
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
                        Operator : <span class="anac-modal__code" id="deleteRecordName"></span>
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
                $('#create_user_id').val('');
            });

            $('.js-view-record').on('click', function() {
                var $el = $(this);
                var empty = '—';

                $('#view_nom').text($el.attr('data-nom'));
                $('#view_adresse').text($el.attr('data-adresse') || empty);
                $('#view_code').text($el.attr('data-code') || empty);
                $('#view_email').text($el.attr('data-email') || empty);
                $('#view_telephone').text($el.attr('data-telephone') || empty);
                $('#view_compte').text($el.attr('data-compte') || empty);
                $('#view_panier').text($el.attr('data-panier') || '0');
                $('#view_plafond').text($el.attr('data-plafond') || empty);

                $('#viewRecordModal').modal('show');
            });

            $('.js-edit-record').on('click', function() {
                var $el = $(this);

                $('#editRecordForm').attr('action', $el.attr('data-action'));
                $('#edit_nom_entreprise').val($el.attr('data-nom'));
                $('#edit_adresse').val($el.attr('data-adresse'));
                $('#edit_panier').val($el.attr('data-panier'));
                $('#edit_plafond').val($el.attr('data-plafond'));
                $('#edit_user_id').val($el.attr('data-user'));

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
