<x-auth-layout title="{{ __('Verify email title') }}" route-name="verification.notice">

    {{-- Header --}}
    <div class="auth-header">
        <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC">
        <h1>{{ __('Verify email title') }}</h1>
        <p>{{ __('Verify email subtitle') }}</p>
    </div>

    {{-- Alert --}}
    <x-auth-alert type="info" icon="fas fa-envelope-open-text">
        {{ __('auth.verify.sent_to', ['email' => auth()->user()->email]) }}
        {{ __('Verify email message') }}
    </x-auth-alert>

    @if (Session::has('error'))
        <x-auth-alert type="error">{{ Session::get('error') }}</x-auth-alert>
    @endif

    @if (Session::has('verification-link-sent'))
        <x-auth-alert type="success">{{ __('Verification email sent') }}</x-auth-alert>
    @endif

    <ul class="field-hint">
        <li>{{ __('auth.verify.check_spam') }}</li>
        <li>{{ __('auth.verify.wrong_address') }}</li>
    </ul>

    {{-- Resend Form --}}
    <form action="{{ route('verification.resend') }}" method="post" class="auth-form">
        @csrf
        <button type="submit" class="auth-btn">
            <i class="fas fa-redo"></i>
            {{ __('Resend verification email') }}
        </button>
    </form>

    {{-- Links --}}
    <div class="auth-links">
        <div class="auth-divider">{{ __('or') }}</div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="auth-btn" style="background: transparent; border: 1.5px solid var(--anac-gray-200); color: var(--anac-gray-800);">
                <i class="fas fa-sign-out-alt"></i>
                {{ __('Logout') }}
            </button>
        </form>
    </div>

</x-auth-layout>
