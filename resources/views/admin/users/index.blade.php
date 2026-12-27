@extends('layouts.admin')

@section('title')
    @lang('trans.users')
@endsection

@section('contentheader')
    @lang('trans.users')
@endsection

@section('contentheaderlink')
    <a href="{{ route('users.index') }}"> @lang('trans.users') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.users')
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
                    {{-- Barre d'outils : recherche et filtres à gauche, création à droite.
                         Le titre de la carte est retiré : l'en-tête de page porte déjà
                         l'icône et le libellé de l'écran. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('users.index') }}"
                            class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="@lang('trans.search')"
                                aria-label="@lang('trans.search')">

                            {{-- Le nombre d'éléments par page doit survivre à une recherche. --}}
                            @if (request()->filled('per_page'))
                                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                            @endif

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#userFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (($activeFilterCount ?? 0) > 0)
                                    <span class="badge ml-1">{{ $activeFilterCount }}</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('per_page') || ($activeFilterCount ?? 0) > 0)
                                <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        {{-- Même couleur que le bouton de recherche (btn-primary ANAC). --}}
                        @if ($peutGerer)
                        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
                            data-target="#createUserModal">
                            <i class="fas fa-plus" aria-hidden="true"></i> @lang('trans.user_create')
                        </button>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col">Email</th>
                                    <th scope="col">@lang('trans.roles')</th>
                                    @if ($peutGerer)
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td>
                                            {{ $user->email }}
                                            @unless ($user->hasVerifiedEmail())
                                                <span class="badge badge-warning">@lang('trans.user_email_unverified')</span>
                                            @endunless
                                            @if ($user->estDesactive())
                                                <span class="badge badge-danger">@lang('trans.user_status_disabled')</span>
                                            @endif
                                        </td>
                                        <td>
                                            @forelse ($user->roles as $role)
                                                <span class="badge badge--neutral">{{ \App\Support\Roles::libelle($role->name) }}</span>
                                            @empty
                                                <span class="text-muted">&mdash;</span>
                                            @endforelse
                                        </td>
                                        @if ($peutGerer)
                                        <td>
                                            <div class="anac-actions flex-nowrap justify-content-end">
                                                @if (! $user->hasVerifiedEmail() && ! $user->estDesactive())
                                                    <form method="POST" class="d-inline"
                                                        action="{{ route('users.resend-verification', $user) }}">
                                                        @csrf
                                                        <button type="submit" class="btn anac-action anac-action--blue"
                                                            data-toggle="tooltip" title="@lang('trans.user_resend_verification')"
                                                            aria-label="@lang('trans.user_resend_verification')">
                                                            <i class="fas fa-envelope" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button"
                                                    class="btn anac-action anac-action--yellow js-reset-password"
                                                    data-action="{{ route('users.reset-password', $user) }}"
                                                    data-email="{{ $user->email }}"
                                                    data-toggle="tooltip" title="@lang('trans.reset_password')"
                                                    aria-label="@lang('trans.reset_password')">
                                                    <i class="fas fa-key" aria-hidden="true"></i>
                                                </button>

                                                <button type="button" class="btn anac-action anac-action--blue js-edit-user"
                                                    data-action="{{ route('users.update', $user) }}"
                                                    data-email="{{ $user->email }}"
                                                    data-roles="{{ $user->roles->pluck('name')->implode(',') }}"
                                                    data-toggle="tooltip" title="@lang('trans.user_edit')" aria-label="@lang('trans.user_edit')">
                                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                                </button>

                                                {{-- Son propre compte ne se désactive ni ne se supprime. --}}
                                                @unless ($user->is(auth()->user()))
                                                    <form method="POST" class="d-inline js-toggle-user"
                                                        action="{{ route($user->estDesactive() ? 'users.reactiver' : 'users.desactiver', $user) }}"
                                                        data-confirm="{{ $user->estDesactive() ? '' : __('trans.user_disable_confirmation', ['email' => $user->email]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                            class="btn anac-action {{ $user->estDesactive() ? 'anac-action--blue' : 'anac-action--yellow' }}"
                                                            data-toggle="tooltip"
                                                            title="{{ $user->estDesactive() ? __('trans.user_enable') : __('trans.user_disable') }}"
                                                            aria-label="{{ $user->estDesactive() ? __('trans.user_enable') : __('trans.user_disable') }}">
                                                            <i class="fas {{ $user->estDesactive() ? 'fa-user-check' : 'fa-user-slash' }}" aria-hidden="true"></i>
                                                        </button>
                                                    </form>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red js-delete-user"
                                                        data-action="{{ route('users.destroy', $user) }}"
                                                        data-email="{{ $user->email }}"
                                                        data-toggle="tooltip" title="@lang('trans.user_delete')" aria-label="@lang('trans.user_delete')">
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

                @if ($users->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modale des filtres : sélection des rôles. --}}
    <div class="modal fade" id="userFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="userFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-filter" aria-hidden="true"></i>
                        <span id="userFiltersModalLabel">@lang('trans.filters')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('users.index') }}">
                    {{-- La recherche courante ne doit pas être perdue. --}}
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="filter_roles">@lang('trans.roles')</label>
                            <select name="roles[]" id="filter_roles" class="form-control" multiple>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}"
                                        {{ in_array($role->name, (array) request('roles', []), true) ? 'selected' : '' }}>
                                        {{ \App\Support\Roles::libelle($role->name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <label for="filter_per_page">@lang('trans.per_page')</label>
                            <select name="per_page" id="filter_per_page" class="custom-select">
                                @foreach ($perPageOptions as $option)
                                    <option value="{{ $option }}" {{ $perPage === $option ? 'selected' : '' }}>
                                        {{ $option }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary mr-auto">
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
    {{-- Confirmation de suppression d'un compte (une seule modale pour la liste). --}}
    <div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog"
        aria-labelledby="deleteUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal anac-modal--danger">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUserModalLabel">
                        <i class="fas fa-trash" aria-hidden="true"></i> @lang('trans.delete')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">@lang('trans.delete_user_confirmation')</p>
                    <p class="mb-0 text-muted">
                        Email : <span class="anac-modal__code" id="deleteUserEmail"></span>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                    </button>
                    <form id="deleteUserForm" method="POST" class="d-inline">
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

    {{-- Édition d'un compte sans quitter la liste (remplace la page dédiée). --}}
    <div class="modal fade" id="editUserModal" tabindex="-1" role="dialog"
        aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">
                        <i class="fas fa-user-edit" aria-hidden="true"></i> @lang('trans.user_edit')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editUserForm" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="editUserEmailInput">Email</label>
                            <input type="email" id="editUserEmailInput" name="email" class="form-control"
                                autocomplete="email" required>
                        </div>

                        <div class="form-group mb-0">
                            <label for="editUserRoles">@lang('trans.roles')</label>
                            <select name="roles[]" id="editUserRoles" class="form-control" multiple>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">{{ \App\Support\Roles::libelle($role->name) }}</option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                @lang('trans.user_roles_hint')
                            </small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.update')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Réinitialisation du mot de passe d'un compte par l'administrateur. --}}
    <div class="modal fade" id="resetUserPasswordModal" tabindex="-1" role="dialog"
        aria-labelledby="resetUserPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="resetUserPasswordModalLabel">
                        <i class="fas fa-key" aria-hidden="true"></i> @lang('trans.reset_password')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="resetUserPasswordForm" method="POST">
                    @csrf

                    <div class="modal-body">
                        <p class="mb-2 text-muted">
                            Email : <span class="anac-modal__code" id="resetUserPasswordEmail"></span>
                        </p>

                        <div class="form-group">
                            <label for="resetUserPasswordInput">@lang('trans.new_password')</label>
                            <input type="password" id="resetUserPasswordInput" name="password"
                                class="form-control" autocomplete="new-password" required>
                        </div>

                        <div class="form-group mb-0">
                            <label for="resetUserPasswordConfirmation">@lang('trans.confirm_password')</label>
                            <input type="password" id="resetUserPasswordConfirmation" name="password_confirmation"
                                class="form-control" autocomplete="new-password" required>
                            <small class="form-text text-muted">@lang('trans.password_requirements')</small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-key" aria-hidden="true"></i> @lang('trans.reset_password')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Création d'un compte sans quitter la liste (remplace la page dédiée). --}}
    <div class="modal fade" id="createUserModal" tabindex="-1" role="dialog"
        aria-labelledby="createUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createUserModalLabel">
                        <i class="fas fa-user-plus" aria-hidden="true"></i> @lang('trans.user_create')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createUserForm" action="{{ route('users.store') }}" method="POST">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="createUserEmail">Email</label>
                            <input type="email" id="createUserEmail" name="email" class="form-control"
                                autocomplete="email" required>
                        </div>

                        <div class="form-row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="createUserPassword">@lang('trans.new_password')</label>
                                    <input type="password" id="createUserPassword" name="password"
                                        class="form-control" autocomplete="new-password" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="createUserPasswordConfirmation">@lang('trans.confirm_password')</label>
                                    <input type="password" id="createUserPasswordConfirmation"
                                        name="password_confirmation" class="form-control"
                                        autocomplete="new-password" required>
                                </div>
                            </div>
                        </div>

                        <small class="form-text text-muted mt-0 mb-3">@lang('trans.password_requirements')</small>

                        <div class="form-group mb-0">
                            <label for="createUserRoles">@lang('trans.roles')</label>
                            <select name="roles[]" id="createUserRoles" class="form-control" multiple>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">{{ \App\Support\Roles::libelle($role->name) }}</option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                @lang('trans.user_roles_hint')
                            </small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus" aria-hidden="true"></i> @lang('trans.user_create')
                        </button>
                    </div>
                </form>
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
            // Libellés au survol des actions de ligne (icônes seules).
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });

            // Suppression : la modale est partagée par toutes les lignes,
            // son action et l'email affiché sont injectés au clic.
            $('.js-delete-user').on('click', function() {
                $('#deleteUserForm').attr('action', $(this).data('action'));
                $('#deleteUserEmail').text($(this).data('email'));
                $('#deleteUserModal').modal('show');
            });

            // Désactivation : confirmation simple, l'action est réversible.
            $('.js-toggle-user').on('submit', function() {
                var question = $(this).data('confirm');

                return !question || window.confirm(question);
            });

            // Édition : même principe, la modale est préremplie depuis la ligne cliquée.
            var $editRoles = $('#editUserRoles');

            if ($editRoles.length) {
                $editRoles.select2({
                    dropdownParent: $('#editUserModal'),
                    placeholder: "@lang('trans.user_choose_roles')",
                    width: '100%',
                    allowClear: true
                });

                $('#editUserModal').on('shown.bs.modal', function() {
                    $editRoles.next('.select2-container').css('width', '100%');
                });
            }

            $('.js-edit-user').on('click', function() {
                var roles = String($(this).data('roles') || '')
                    .split(',')
                    .filter(function(role) {
                        return role !== '';
                    });

                $('#editUserForm').attr('action', $(this).data('action'));
                $('#editUserEmailInput').val($(this).data('email'));
                $editRoles.val(roles).trigger('change');
                $('#editUserModal').modal('show');
            });

            // Réinitialisation du mot de passe : modale partagée, action injectée au clic.
            $('.js-reset-password').on('click', function() {
                var $form = $('#resetUserPasswordForm');

                $form[0].reset();
                $form.attr('action', $(this).data('action'));
                $('#resetUserPasswordEmail').text($(this).data('email'));
                $('#resetUserPasswordModal').modal('show');
            });

            // Création : la modale repart d'un formulaire vierge à chaque ouverture.
            var $createRoles = $('#createUserRoles');

            if ($createRoles.length) {
                $createRoles.select2({
                    dropdownParent: $('#createUserModal'),
                    placeholder: "@lang('trans.user_choose_roles')",
                    width: '100%',
                    allowClear: true
                });

                $('#createUserModal').on('shown.bs.modal', function() {
                    $createRoles.next('.select2-container').css('width', '100%');
                });

                $('#createUserModal').on('show.bs.modal', function() {
                    $('#createUserForm')[0].reset();
                    $createRoles.val(null).trigger('change');
                });
            }

            var $rolesSelect = $('#filter_roles');

            if ($rolesSelect.length) {
                // Initialisation immédiate : les <select multiple> natifs ne sont
                // jamais affichés, même brièvement, à l'ouverture de la modale.
                $rolesSelect.select2({
                    dropdownParent: $('#userFiltersModal'),
                    placeholder: "@lang('trans.all')",
                    width: '100%',
                    allowClear: true
                });

                // La modale est masquée à l'initialisation : on réapplique la
                // largeur à l'ouverture (Select2 ne mesure pas un conteneur caché).
                $('#userFiltersModal').on('shown.bs.modal', function() {
                    $rolesSelect.next('.select2-container').css('width', '100%');
                });
            }
        });
    </script>
@endpush
