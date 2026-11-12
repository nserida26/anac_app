@extends('dir.layouts.app')

@section('title', __('trans.my_profile'))
@section('contentheader', __('trans.my_profile'))

@section('content')
    @php
        $user = auth()->user();
        $roleLabel = strtoupper((string) $user->getRoleNames()->first());
        $fullName = trim($user->name . ' ' . $user->last_name) ?: $user->username;
        // Même logique d'avatar que l'en-tête de l'espace /dir.
        $avatarUrl = ($user->demandeur && !empty($user->demandeur->photo))
            ? asset('uploads/' . $user->demandeur->photo)
            : asset('assets/admin/imgs/default.png');
    @endphp

    <div class="container-fluid">

        {{-- ═══ En-tête : identité du compte ═══ --}}
        <div class="card anac-hero">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center">
                    <img src="{{ $avatarUrl }}" alt="{{ $fullName }}" class="anac-profile-avatar">

                    <div class="anac-profile-identity ml-md-3">
                        <span class="anac-hero__eyebrow">
                            <i class="fas fa-id-card" aria-hidden="true"></i> @lang('trans.account_type')
                        </span>
                        <h1 class="anac-hero__title">{{ $fullName }}</h1>
                        <p class="anac-hero__subtitle">{{ $user->email }}</p>
                    </div>

                    <div class="anac-profile-actions ml-auto">
                        <button type="button" class="anac-btn anac-btn--primary" data-toggle="modal"
                            data-target="#profileEditModal">
                            <i class="fas fa-pen" aria-hidden="true"></i> @lang('trans.edit_profile')
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- ═══ Informations du compte ═══ --}}
            <div class="col-lg-7">
                <div class="card">
                    <x-anac-card-header icon="fas fa-user" :title="__('trans.profile_identity')" />
                    <div class="card-body">
                        <div class="anac-detail-list">
                            <div class="anac-detail-row">
                                <span class="anac-detail-label">
                                    <i class="fas fa-signature"></i> @lang('trans.name')
                                </span>
                                <span class="anac-detail-value">{{ $user->name ?: '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label">
                                    <i class="fas fa-user"></i> @lang('trans.last_name')
                                </span>
                                <span class="anac-detail-value">{{ $user->last_name ?: '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label">
                                    <i class="fas fa-envelope"></i> @lang('trans.email')
                                </span>
                                <span class="anac-detail-value">{{ $user->email ?: '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label">
                                    <i class="fas fa-user-tag"></i> @lang('trans.role')
                                </span>
                                <span class="anac-detail-value">{{ $roleLabel ?: '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══ Sécurité : mot de passe ═══ --}}
            <div class="col-lg-5">
                <div class="card">
                    <x-anac-card-header icon="fas fa-key" :title="__('trans.profile_security')" />
                    <div class="card-body">
                        <p class="anac-detail-value mb-3">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</p>

                        <button type="button" class="anac-btn anac-btn--primary" data-toggle="modal"
                            data-target="#profilePasswordModal">
                            <i class="fas fa-key" aria-hidden="true"></i> @lang('trans.change_password')
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ Modale de modification du profil (identité) ═══ --}}
        <div class="modal fade" id="profileEditModal" tabindex="-1" role="dialog"
            aria-labelledby="profileEditModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content anac-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="profileEditModalLabel">
                            <i class="fas fa-pen" aria-hidden="true"></i> @lang('trans.edit_profile')
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('dir.profile.update') }}" autocomplete="off">
                        @csrf
                        @method('PUT')

                        <div class="modal-body">
                            @if ($errors->hasAny(['name', 'last_name', 'email']))
                                <x-auth-alert type="error" :closable="false">
                                    <ul class="mb-0 pl-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </x-auth-alert>
                            @endif

                            <h6 class="text-muted text-uppercase small font-weight-bold mb-3">
                                <i class="fas fa-user" aria-hidden="true"></i> @lang('trans.profile_identity')
                            </h6>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">
                                            @lang('trans.name') <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" id="name" name="name"
                                            class="form-control @error('name') is-invalid @enderror"
                                            value="{{ old('name', $user->name) }}" required>
                                        @error('name')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="last_name">@lang('trans.last_name')</label>
                                        <input type="text" id="last_name" name="last_name"
                                            class="form-control @error('last_name') is-invalid @enderror"
                                            value="{{ old('last_name', $user->last_name) }}">
                                        @error('last_name')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="form-group mb-0">
                                        <label for="email">
                                            @lang('trans.email') <span class="text-danger">*</span>
                                        </label>
                                        <input type="email" id="email" name="email"
                                            class="form-control @error('email') is-invalid @enderror"
                                            value="{{ old('email', $user->email) }}" required>
                                        @error('email')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                                <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                            </button>
                            <button type="submit" class="anac-btn anac-btn--primary">
                                <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ═══ Modale de changement du mot de passe ═══ --}}
        <div class="modal fade" id="profilePasswordModal" tabindex="-1" role="dialog"
            aria-labelledby="profilePasswordModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content anac-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="profilePasswordModalLabel">
                            <i class="fas fa-key" aria-hidden="true"></i> @lang('trans.change_password')
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('dir.profile.password') }}" autocomplete="off">
                        @csrf
                        @method('PUT')

                        <div class="modal-body">
                            @if ($errors->hasAny(['current_password', 'new_password', 'password_confirmation']))
                                <x-auth-alert type="error" :closable="false">
                                    <ul class="mb-0 pl-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </x-auth-alert>
                            @endif

                            <p class="text-muted small mt-0">@lang('trans.profile_password_rules')</p>

                            <div class="form-group">
                                <label for="current_password">
                                    @lang('trans.current_password') <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="current_password" name="current_password"
                                    class="form-control @error('current_password') is-invalid @enderror"
                                    autocomplete="current-password" required>
                                @error('current_password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="new_password">
                                    @lang('trans.new_password') <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="new_password" name="new_password"
                                    class="form-control @error('new_password') is-invalid @enderror"
                                    autocomplete="new-password" required>
                                @error('new_password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group mb-0">
                                <label for="password_confirmation">
                                    @lang('trans.confirm_password') <span class="text-danger">*</span>
                                </label>
                                <input type="password" id="password_confirmation" name="password_confirmation"
                                    class="form-control @error('password_confirmation') is-invalid @enderror"
                                    autocomplete="new-password" required>
                                @error('password_confirmation')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                                <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                            </button>
                            <button type="submit" class="anac-btn anac-btn--primary">
                                <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('custom')
        <script>
            $(function() {
                // Réouverture automatique de la modale concernée quand le serveur
                // renvoie des erreurs de validation (sinon elles seraient invisibles).
                @if ($errors->hasAny(['name', 'last_name', 'email']))
                    $('#profileEditModal').modal('show');
                @endif

                @if ($errors->hasAny(['current_password', 'new_password', 'password_confirmation']))
                    $('#profilePasswordModal').modal('show');
                @endif
            });
        </script>
    @endpush
@endsection
