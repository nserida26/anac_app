@extends('layouts.admin')

@section('title', __('trans.my_profile'))
@section('contentheader', __('trans.my_profile'))

@section('contentheaderlink')
    <a href="{{ route('profile') }}"> @lang('trans.my_profile') </a>
@endsection

@section('contentheaderactive', __('trans.my_profile'))

@section('content')
    @php
        $user = auth()->user();
        $roleLabel = strtoupper((string) $user->getRoleNames()->first());
        $fullName = trim(($user->name ?? '') . ' ' . ($user->last_name ?? '')) ?: $user->username;
        $avatarUrl = !empty($user->photo)
            ? asset('assets/admin/imgs/' . $user->photo)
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
                            data-target="#profileEditModal">
                            <i class="fas fa-key" aria-hidden="true"></i> @lang('trans.change_password')
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ Modale unique : identité et mot de passe (route profile.update) ═══ --}}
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

                    <form method="POST" action="{{ route('profile.update') }}" autocomplete="off">
                        @csrf
                        @method('PUT')

                        <div class="modal-body">
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0 pl-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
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
                                    <div class="form-group">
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

                            <h6 class="text-muted text-uppercase small font-weight-bold mb-3 mt-2">
                                <i class="fas fa-key" aria-hidden="true"></i> @lang('trans.profile_security')
                            </h6>

                            <p class="text-muted small mt-0">@lang('trans.profile_password_rules')</p>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="current_password">@lang('trans.current_password')</label>
                                        <input type="password" id="current_password" name="current_password"
                                            class="form-control @error('current_password') is-invalid @enderror"
                                            autocomplete="current-password">
                                        @error('current_password')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="new_password">@lang('trans.new_password')</label>
                                        <input type="password" id="new_password" name="new_password"
                                            class="form-control @error('new_password') is-invalid @enderror"
                                            autocomplete="new-password">
                                        @error('new_password')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="password_confirmation">@lang('trans.confirm_password')</label>
                                        <input type="password" id="password_confirmation" name="password_confirmation"
                                            class="form-control @error('password_confirmation') is-invalid @enderror"
                                            autocomplete="new-password">
                                        @error('password_confirmation')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <p class="text-muted small mb-0">
                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                Laissez les champs de mot de passe vides pour ne pas le modifier.
                            </p>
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
@endsection

@push('custom')
    <script>
        $(function() {
            // Rouverture de la modale quand le serveur renvoie des erreurs.
            @if ($errors->any())
                $('#profileEditModal').modal('show');
            @endif
        });
    </script>
@endpush
