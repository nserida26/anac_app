@extends('layouts.admin')

@section('title')
    @lang('trans.roles')
@endsection

@section('contentheader')
    @lang('trans.roles')
@endsection

@section('contentheaderlink')
    <a href="{{ route('roles.index') }}"> @lang('trans.roles') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.roles')
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush

@section('content')
    {{-- Le DG et le DSV consultent la liste ; seul l'administrateur la modifie (routes/web.php). --}}
    @php $peutGerer = auth()->user()->hasRole('admin'); @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtres à gauche, création à droite. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('roles.index') }}" class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="@lang('trans.search')"
                                aria-label="@lang('trans.search')">

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#roleFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (count((array) request('permissions')) > 0)
                                    <span class="badge ml-1">{{ count((array) request('permissions')) }}</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || count((array) request('permissions')) > 0)
                                <a href="{{ route('roles.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        @if ($peutGerer)
                        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
                            data-target="#createRecordModal">
                            <i class="fas fa-plus" aria-hidden="true"></i> Create Role
                        </button>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col">Role</th>
                                    <th scope="col">Permissions</th>
                                    @if ($peutGerer)
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($roles as $role)
                                    <tr>
                                        <td>{{ \App\Support\Roles::libelle($role->name) }} <span class="anac-code">{{ $role->name }}</span></td>
                                        <td>
                                            @forelse ($role->permissions->take(3) as $permission)
                                                <span class="badge badge--neutral">{{ $permission->name }}</span>
                                            @empty
                                                <span class="text-muted">&mdash;</span>
                                            @endforelse

                                            @if ($role->permissions->count() > 3)
                                                <span class="badge badge--neutral">+{{ $role->permissions->count() - 3 }}</span>
                                            @endif
                                        </td>
                                        @if ($peutGerer)
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                {{-- Les rôles utilisés par l'application ne changent pas (RoleController). --}}
                                                @unless (\App\Support\Roles::estSysteme($role->name))
                                                    <button type="button"
                                                        class="btn anac-action anac-action--blue js-edit-record"
                                                        data-action="{{ route('roles.update', $role) }}"
                                                        data-name="{{ $role->name }}" data-toggle="tooltip"
                                                        title="Edit" aria-label="Edit">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                    </button>

                                                    <button type="button" class="btn anac-action anac-action--red js-delete-record"
                                                        data-action="{{ route('roles.destroy', $role) }}"
                                                        data-name="{{ $role->name }}" data-toggle="tooltip" title="Delete"
                                                        aria-label="Delete">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                    </button>
                                                @endunless
                                            </div>
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $peutGerer ? 3 : 2 }}">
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

                @if ($roles->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $roles->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($peutGerer)
    {{-- Création d'un rôle. --}}
    <div class="modal fade" id="createRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="createRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRecordModalLabel">
                        <i class="fas fa-plus" aria-hidden="true"></i> Create Role
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('roles.store') }}">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="create_name">Role name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                id="create_name" name="name" value="{{ old('name') }}" required autocomplete="off">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Create Role
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Édition d'un rôle : champs remplis par le script depuis la ligne cliquée. --}}
    <div class="modal fade" id="editRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="editRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecordModalLabel">
                        <i class="fas fa-pen" aria-hidden="true"></i> Update Role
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
                            <label for="edit_name">Role name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required
                                autocomplete="off">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Update Role
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- Modale des filtres : permissions portées par le rôle. --}}
    <div class="modal fade" id="roleFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="roleFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="roleFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('roles.index') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_permissions">Permissions</label>
                            <select name="permissions[]" id="filter_permissions" class="form-control" multiple>
                                @foreach ($permissions as $permission)
                                    <option value="{{ $permission }}"
                                        {{ in_array($permission, (array) request('permissions', []), true) ? 'selected' : '' }}>
                                        {{ $permission }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary mr-auto">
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

    @if ($peutGerer)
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
                        Role : <span class="anac-modal__code" id="deleteRecordName"></span>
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
    @endif
@endsection

@push('script')
    <script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
@endpush

@push('custom')
    <script>
        $(function() {
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });

            var $permissions = $('#filter_permissions');

            if ($permissions.length) {
                $permissions.select2({
                    dropdownParent: $('#roleFiltersModal'),
                    placeholder: "@lang('trans.all')",
                    width: '100%',
                    allowClear: true
                });

                $('#roleFiltersModal').on('shown.bs.modal', function() {
                    $permissions.next('.select2-container').css('width', '100%');
                });
            }

            $('#createRecordModal').on('show.bs.modal', function() {
                $(this).find('form')[0].reset();
            });

            $('.js-edit-record').on('click', function() {
                var $el = $(this);

                $('#editRecordForm').attr('action', $el.attr('data-action'));
                $('#edit_name').val($el.attr('data-name'));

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
