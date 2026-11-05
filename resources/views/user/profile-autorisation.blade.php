<x-app-user-layout :title="__('trans.my_company_profile')">

    @push('css')
        <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    @endpush

    @php
        $user = auth()->user();
        $demandeurNom = optional($demandeur)->np ?? $user->name;
        $photoUrl = $demandeur && !empty($demandeur->photo)
            ? asset('uploads/' . $demandeur->photo)
            : asset('assets/admin/imgs/default.png');
        $compagnie = optional($demandeur)->compagnie;
    @endphp

    {{-- ═══ En-tête : identité du compte ═══ --}}
    <div class="card anac-hero">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center">
                <img src="{{ $photoUrl }}" alt="{{ $demandeurNom }}" class="anac-profile-avatar">

                <div class="anac-profile-identity ml-md-3">
                    <span class="anac-hero__eyebrow">
                        <i class="fas fa-building"></i> @lang('trans.account_type')
                    </span>
                    <h1 class="anac-hero__title">{{ $demandeurNom }}</h1>
                    <p class="anac-hero__subtitle">{{ $user->email }}</p>
                </div>

                @if ($demandeur)
                    <div class="anac-profile-actions ml-auto">
                        <button type="button" class="anac-btn anac-btn--primary" data-toggle="modal"
                            data-target="#profileEditModal">
                            <i class="fas fa-pen"></i> @lang('trans.edit_profile')
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($demandeur)
        {{-- ═══ Informations de la société et préférences de notification ═══ --}}
        <div class="row">
            <div class="col-lg-7">
                <div class="card">
                    <x-anac-card-header icon="fas fa-building" :title="__('trans.company_information')" />
                    <div class="card-body">
                        <div class="anac-detail-list">
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-signature"></i> @lang('trans.n_societe')</span>
                                <span class="anac-detail-value">{{ $demandeur->np ?? '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-envelope"></i> @lang('trans.email')</span>
                                <span class="anac-detail-value">{{ $user->email ?? '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-phone"></i> @lang('trans.phone')</span>
                                <span class="anac-detail-value">{{ $user->whatsapp ?? '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-flag"></i> @lang('trans.nationality')</span>
                                <span class="anac-detail-value">
                                    {{ $demandeur->nationalite ? strtoupper($demandeur->nationalite) : '-' }}
                                </span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-map-marker-alt"></i> @lang('trans.adresse')</span>
                                <span class="anac-detail-value">{{ $demandeur->adresse ?? '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-plane"></i> @lang('trans.compagny')</span>
                                <span class="anac-detail-value">{{ optional($compagnie)->nom_entreprise ?? '-' }}</span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-map-pin"></i> @lang('trans.adresse_employeur')</span>
                                <span class="anac-detail-value">{{ optional($compagnie)->adresse ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card">
                    <x-anac-card-header icon="fas fa-bell" :title="__('trans.notification_preferences')" />
                    <div class="card-body">
                        <div class="anac-detail-list">
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fab fa-whatsapp"></i> @lang('trans.notify_whatsapp')</span>
                                <span class="badge {{ $user->notify_whatsapp ? 'badge--success' : 'badge--neutral' }}">
                                    {{ $user->notify_whatsapp ? __('trans.yes') : __('trans.no') }}
                                </span>
                            </div>
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="fas fa-envelope"></i> @lang('trans.notify_email')</span>
                                <span class="badge {{ $user->notify_email ? 'badge--success' : 'badge--neutral' }}">
                                    {{ $user->notify_email ? __('trans.yes') : __('trans.no') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══ Modale de modification du profil ═══ --}}
        <div class="modal fade" id="profileEditModal" tabindex="-1" role="dialog"
            aria-labelledby="profileEditModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content anac-modal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="profileEditModalLabel">
                            <i class="fas fa-pen"></i> @lang('trans.edit_profile')
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('user.profile.update') }}" autocomplete="off"
                        enctype="multipart/form-data" id="profileUpdateForm">
                        @csrf
                        @method('PUT')

                        <div class="modal-body">
                            @if ($errors->any())
                                <x-auth-alert type="error" :closable="false">
                                    <ul class="mb-0 pl-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </x-auth-alert>
                            @endif

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="edit_np">@lang('trans.n_societe') <span class="text-danger">*</span></label>
                                        <input type="text" id="edit_np" name="np"
                                            class="form-control @error('np') is-invalid @enderror"
                                            value="{{ old('np', $demandeur->np) }}" required>
                                        @error('np')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="edit_email">@lang('trans.email') <span class="text-danger">*</span></label>
                                        <input type="email" id="edit_email" name="email"
                                            class="form-control @error('email') is-invalid @enderror"
                                            value="{{ old('email', $user->email) }}" required>
                                        @error('email')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="edit_whatsapp">@lang('trans.phone') <span class="text-danger">*</span></label>
                                        <input type="tel" id="edit_whatsapp" name="whatsapp"
                                            class="form-control @error('whatsapp') is-invalid @enderror"
                                            value="{{ old('whatsapp', $user->whatsapp) }}" required>
                                        @error('whatsapp')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="edit_nationalite">@lang('trans.nationality') <span class="text-danger">*</span></label>
                                        <select name="nationalite" id="edit_nationalite"
                                            class="form-control @error('nationalite') is-invalid @enderror" required>
                                            @include('user.partials.nationalities', [
                                                'selected' => old('nationalite', $demandeur->nationalite),
                                            ])
                                        </select>
                                        @error('nationalite')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="edit_adresse">@lang('trans.adresse') <span class="text-danger">*</span></label>
                                        <input type="text" id="edit_adresse" name="adresse"
                                            class="form-control @error('adresse') is-invalid @enderror"
                                            value="{{ old('adresse', $demandeur->adresse) }}" required>
                                        @error('adresse')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="edit_photo">@lang('trans.photo')</label>
                                        <input type="file" id="edit_photo" name="photo"
                                            class="form-control-file @error('photo') is-invalid @enderror"
                                            accept="image/jpeg,image/png">
                                        <small class="form-text text-muted">@lang('trans.photo_help')</small>
                                        @error('photo')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                        <img id="edit_photo_preview" src="{{ $photoUrl }}" alt=""
                                            class="anac-profile-avatar-preview mt-2">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input type="hidden" name="notify_whatsapp" value="0">
                                        <input type="checkbox" class="form-check-input" id="edit_notify_whatsapp"
                                            name="notify_whatsapp" value="1"
                                            {{ old('notify_whatsapp', $user->notify_whatsapp) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="edit_notify_whatsapp">
                                            @lang('trans.notify_whatsapp')
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input type="hidden" name="notify_email" value="0">
                                        <input type="checkbox" class="form-check-input" id="edit_notify_email"
                                            name="notify_email" value="1"
                                            {{ old('notify_email', $user->notify_email) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="edit_notify_email">
                                            @lang('trans.notify_email')
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                                <i class="fas fa-times"></i> @lang('trans.cancel')
                            </button>
                            <button type="submit" class="anac-btn anac-btn--primary">
                                <i class="fas fa-save"></i> @lang('trans.save')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @else
        {{-- ═══ Création du profil (compte sans demandeur) ═══ --}}
        <div class="card">
            <x-anac-card-header icon="fas fa-user-plus" :title="__('trans.personal_information')" />
            <div class="card-body">
                <form method="POST" action="{{ route('user.profile.store') }}" autocomplete="off"
                    enctype="multipart/form-data" id="profileStoreForm">
                    @csrf

                    @if ($errors->any())
                        <x-auth-alert type="error" :closable="false">
                            <ul class="mb-0 pl-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-auth-alert>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="np">@lang('trans.n_societe') <span class="text-danger">*</span></label>
                                <input type="text" id="np" name="np"
                                    class="form-control @error('np') is-invalid @enderror"
                                    value="{{ old('np') }}" required>
                                @error('np')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nationalite">@lang('trans.nationality') <span class="text-danger">*</span></label>
                                <select name="nationalite" id="nationalite"
                                    class="form-control select2 @error('nationalite') is-invalid @enderror" required>
                                    @include('user.partials.nationalities', ['selected' => old('nationalite')])
                                </select>
                                @error('nationalite')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="adresse">@lang('trans.adresse') <span class="text-danger">*</span></label>
                                <input type="text" id="adresse" name="adresse"
                                    class="form-control @error('adresse') is-invalid @enderror"
                                    value="{{ old('adresse') }}" required>
                                @error('adresse')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="photo">@lang('trans.photo')</label>
                                <input type="file" id="photo" name="photo"
                                    class="form-control-file @error('photo') is-invalid @enderror"
                                    accept="image/jpeg,image/png">
                                <small class="form-text text-muted">@lang('trans.photo_help')</small>
                                @error('photo')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="anac-profile-form-actions">
                        <button type="submit" class="anac-btn anac-btn--primary">
                            <i class="fas fa-save"></i> @lang('trans.save')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('script')
        <script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
    @endpush

    @push('custom')
        <script>
            $(function() {
                // Formulaire de création (compte sans demandeur) : directement visible.
                $('#profileStoreForm .select2').select2({
                    width: '100%'
                });

                // Select2 dans la modale : initialisé à l'ouverture pour éviter
                // une largeur nulle et pour que la liste s'affiche au-dessus.
                $('#profileEditModal').on('shown.bs.modal', function() {
                    var $select = $('#edit_nationalite');
                    if (!$select.hasClass('select2-hidden-accessible')) {
                        $select.select2({
                            width: '100%',
                            dropdownParent: $('#profileEditModal')
                        });
                    }
                });

                // Réouverture automatique de la modale quand le serveur renvoie
                // des erreurs de validation (sinon elles seraient invisibles).
                @if ($errors->any())
                    if ($('#profileEditModal').length) {
                        $('#profileEditModal').modal('show');
                    }
                @endif

                // Aperçu de la nouvelle photo avant envoi.
                $('#edit_photo').on('change', function(event) {
                    var file = event.target.files[0];
                    if (!file) {
                        return;
                    }

                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $('#edit_photo_preview').attr('src', e.target.result);
                    };
                    reader.readAsDataURL(file);
                });
            });
        </script>
    @endpush

</x-app-user-layout>
