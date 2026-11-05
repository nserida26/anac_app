{{-- Comptes sans profil : la création de demande reste bloquée tant que le
     profil n'est pas complété. --}}
<div class="profile-required">
    <x-auth-alert type="info" :closable="false">
        <div class="profile-required__content">
            <strong class="profile-required__title">@lang('trans.profile_required_title')</strong>
            <p class="profile-required__text">@lang('trans.profile_required_message')</p>
            <a href="{{ route('user.profile') }}" class="anac-btn anac-btn--primary">
                <i class="fas fa-user-edit"></i> @lang('trans.complete_my_profile')
            </a>
        </div>
    </x-auth-alert>
</div>
