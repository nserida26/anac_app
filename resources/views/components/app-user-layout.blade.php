@props([
    'title' => null,
    'pageTitle' => null,
    'pageIcon' => null,
    'space' => 'user',
])

@php
    $isDirSpace = $space === 'dir';
    $role = auth()->user()->getRoleNames()->first();
    $demandeur = auth()->user()->demandeur;

    // Espace demandeur : les liens du header pointent vers l'espace correspondant
    // au type de compte (autorisations pour un compte « autorisation », licences sinon).
    $isAutorisationSpace = auth()->user()->user_type === 'autorisation';
    $demandesUrl = $isAutorisationSpace
        ? route('user.autorisations.index')
        : route('user.licences.index');
    // Les autorisations de paiement disposent de leur page dédiée ; pour les
    // licences, la facture s'ouvre depuis chaque demande.
    $facturesUrl = $isAutorisationSpace
        ? route('user.autorisations.factures')
        : route('user.licences.index');

    // Espace /dir : page d'accueil par rôle, avec repli pour les rôles sans
    // tableau de bord dédié (dsv_verificateur et rôles non mappés).
    $dirHomeRoutes = [
        'dg' => 'dg',
        'dsv' => 'dsv',
        'dta' => 'dta',
        'dsna' => 'dsna',
        'dsad' => 'dsad',
        'daf' => 'daf',
    ];
    $brandUrl = $isDirSpace
        ? route($dirHomeRoutes[$role] ?? 'dir.demandeAutorisations')
        : route('user');

    // Liens de navigation de l'espace /dir, adaptés au rôle connecté.
    $dirNav = [];

    // Les rôles dotés d'un tableau de bord y accèdent depuis l'entête, en plus de la marque.
    if (in_array($role, ['dta', 'dg', 'dsv'], true)) {
        $dirNav[] = [
            'route' => $role,
            'active' => [$role],
            'icon' => 'fas fa-tachometer-alt',
            'label' => __('trans.dashboard_dir', ['role' => strtoupper($role)]),
        ];
    }

    if (in_array($role, ['dg', 'dsv'], true)) {
        $dirNav[] = [
            'route' => 'dir.licences',
            'active' => ['dir.licences'],
            'icon' => 'fas fa-id-card',
            'label' => __('trans.licences'),
        ];
        $dirNav[] = [
            'route' => 'dir.demandeLicences',
            'active' => ['dir.demandeLicences'],
            'icon' => 'fas fa-file-alt',
            'label' => __('trans.license_applications'),
        ];
    }
    $dirNav[] = [
        'route' => 'dir.demandeAutorisations',
        'active' => ['dir.demandeAutorisations', 'dg.demandes.show'],
        'icon' => 'fas fa-file-signature',
        'label' => __('trans.autorization_applications'),
    ];
    $dirNav[] = [
        'route' => 'dir.demandeApprobations',
        'active' => ['dir.demandeApprobations', 'dg.approbations.show'],
        'icon' => 'fas fa-stamp',
        'label' => __('trans.approbation_applications'),
    ];

    // Avatar : les comptes internes (/dir) n'ont pas de profil demandeur.
    $avatarUrl = ($demandeur && !empty($demandeur->photo))
        ? asset('uploads/' . $demandeur->photo)
        : asset('assets/admin/imgs/default.png');

    // Titre de page : prop explicite, sinon sections du layout historique
    // (@extends), ce qui permet aux vues /dir de rester inchangées.
    $sectionTitle = trim(strip_tags((string) \Illuminate\Support\Facades\View::getSection('contentheader')));
    if ($sectionTitle === '') {
        $sectionTitle = trim(strip_tags((string) \Illuminate\Support\Facades\View::getSection('title')));
    }

    $displayTitle = $pageTitle ?? $title;
    if ($displayTitle === null || $displayTitle === '') {
        $displayTitle = $sectionTitle !== '' ? $sectionTitle : 'ANAC';
    }

    // Icône de page : prop explicite, sinon mapping automatique par route.
    if ($pageIcon === null) {
        if (request()->routeIs('dir.licences')) {
            $pageIcon = 'fas fa-id-card';
        } elseif (request()->routeIs('dir.demandeLicences')) {
            $pageIcon = 'fas fa-file-alt';
        } elseif (request()->routeIs('dir.demandeAutorisations', 'dg.demandes.show')) {
            $pageIcon = 'fas fa-file-signature';
        } elseif (request()->routeIs('dir.demandeApprobations', 'dg.approbations.show')) {
            $pageIcon = 'fas fa-stamp';
        } elseif (request()->routeIs('dir.sc')) {
            $pageIcon = 'fas fa-signature';
        } elseif ($isDirSpace) {
            $pageIcon = 'fas fa-tachometer-alt';
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ LaravelLocalization::getCurrentLocale() }}"
      dir="{{ LaravelLocalization::getCurrentLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $displayTitle }} | ANAC</title>

    <link href="{{ asset('assets/admin/imgs/logo.png') }}" rel="icon" type="image/png">
    <link href="{{ asset('assets/admin/fonts/SansPro/SansPro.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/css/bootstrap-4.0.0-dist/css/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom-design.css') }}">
    @if ($isDirSpace)
        @include('dir.partials.modals-theme')
    @endif

    @stack('css')
</head>
<body class="anac-app">

    {{-- ═══ TOPBAR ═══ --}}
    <nav class="anac-topbar">
        <a href="{{ $brandUrl }}" class="anac-topbar__brand">
            <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC">
            <span>ANAC</span>
        </a>

        <nav class="anac-topbar__nav">
            @if ($isDirSpace)
                @foreach ($dirNav as $item)
                    <a href="{{ route($item['route']) }}"
                       class="anac-topbar__link {{ request()->routeIs(...$item['active']) ? 'is-active' : '' }}">
                        <i class="{{ $item['icon'] }}"></i> {{ $item['label'] }}
                    </a>
                @endforeach
            @else
                <a href="{{ $demandesUrl }}"
                   class="anac-topbar__link {{ request()->routeIs('user.autorisations.index', 'user.licences.index') ? 'is-active' : '' }}">
                    <i class="fas fa-file-alt"></i> @lang('trans.demandes')
                </a>
                <a href="{{ $facturesUrl }}"
                   class="anac-topbar__link {{ request()->routeIs('user.autorisations.factures') ? 'is-active' : '' }}">
                    <i class="fas fa-file-invoice"></i> @lang('trans.invoices')
                </a>
            @endif
        </nav>

        <div class="anac-topbar__actions">
            @if ($demandeur && $demandeur->estExaminateurDesigne())
                <a href="{{ route('demandeur.dashboard') }}" class="anac-topbar__link">
                    @lang('trans.examinateur_dashboard')
                </a>
            @elseif ($demandeur && $demandeur->is_instructeur)
                <a href="{{ route('demandeur.dashboard') }}" class="anac-topbar__link">
                    @lang('trans.instructor_dashboard')
                </a>
            @endif

            {{-- Language switcher (même modèle que les pages d'authentification) --}}
            <div class="anac-lang">
                @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                    <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}"
                       rel="alternate" hreflang="{{ $localeCode }}"
                       class="lang-btn {{ LaravelLocalization::getCurrentLocale() === $localeCode ? 'active' : '' }}">
                        {{ strtoupper($localeCode) }}
                    </a>
                @endforeach
            </div>

            {{-- User dropdown --}}
            <div class="dropdown anac-user-menu">
                <button type="button" class="dropdown-toggle" id="userDropdown" data-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                    <img src="{{ $avatarUrl }}" alt="{{ auth()->user()->name }}">
                </button>

                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                    @if ($isDirSpace)
                        {{-- Menus internes : seule la signature est accessible depuis cet espace. --}}
                        @if (in_array($role, ['dg', 'dsv', 'dta'], true))
                            <a class="dropdown-item" href="{{ route('dir.sc') }}">
                                <i class="fas fa-signature"></i>
                                @lang('trans.signature')
                            </a>
                            <div class="dropdown-divider"></div>
                        @endif
                    @else
                        <a class="dropdown-item" href="{{ url('user/profile') }}">
                            <i class="fas fa-user"></i>
                            {{ auth()->user()->user_type === 'licence'
                                ? __('trans.my_profile')
                                : __('trans.my_company_profile') }}
                        </a>
                        <a class="dropdown-item" href="#" data-toggle="modal" data-target="#passwordUpdateModal"
                           data-user-id="{{ auth()->user()->id }}">
                            <i class="fas fa-key"></i>
                            {{ __('trans.change_password') }}
                        </a>

                        <div class="dropdown-divider"></div>
                    @endif

                    <a class="dropdown-item text-danger" href="#" data-toggle="modal" data-target="#logoutModal">
                        <i class="fas fa-sign-out-alt"></i>
                        @lang('trans.logout')
                    </a>
                </div>
            </div>
        </div>
    </nav>
    {{-- ═══ /TOPBAR ═══ --}}

    {{-- ═══ MAIN ═══ --}}
    <main class="anac-main">
        <div class="anac-page-header">
            <h1>
                @if ($pageIcon)
                    <span class="anac-page-header__icon"><i class="{{ $pageIcon }}"></i></span>
                @endif
                {{ $displayTitle }}
            </h1>
        </div>

        {{-- Flash messages --}}
        @if (session('success'))
            <x-auth-alert type="success" :pre-line="true" :closable="true">{{ session('success') }}</x-auth-alert>
        @endif
        @if (session('error'))
            <x-auth-alert type="error" :pre-line="true" :closable="true">{{ session('error') }}</x-auth-alert>
        @endif
        @if (session('warning'))
            <x-auth-alert type="info" :pre-line="true" :closable="true">{{ session('warning') }}</x-auth-alert>
        @endif
        @if (session('status'))
            <x-auth-alert type="success" :closable="true">{{ session('status') }}</x-auth-alert>
        @endif

        {{-- Erreurs de validation : les pages /dir en dépendent (formulaires d'annotation, signature…). --}}
        @if (isset($errors) && $errors->any())
            <x-auth-alert type="error">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-auth-alert>
        @endif

        {{ $slot }}
    </main>

    <footer class="anac-footer">
        <strong>Copyright &copy; {{ date('Y') }} <a href="https://anac.mr">ANAC</a>.</strong>
        @lang('trans.all_rights_reserved')
    </footer>
    {{-- ═══ /MAIN ═══ --}}

    {{-- ═══ MODALS ═══ --}}
    @include('user.layouts.partials.modals')

    <button id="scrollTopBtn" class="btn btn-primary" title="@lang('trans.back_to_top')">
        <i class="fas fa-arrow-up"></i>
    </button>

    {{-- ═══ SCRIPTS ═══ --}}
    <script src="{{ asset('assets/admin/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/admin/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    @stack('script')

    <script>
        function openPdfModal(pdfUrl) {
            $("#pdfViewer").attr("src", pdfUrl);
            $("#pdfModal").modal("show");
        }
    </script>

    @stack('custom')

    <script>
        // Scroll to top
        (function() {
            var scrollTopBtn = document.getElementById("scrollTopBtn");

            window.onscroll = function() {
                scrollTopBtn.style.display =
                    (document.body.scrollTop > 100 || document.documentElement.scrollTop > 100) ? "block" : "none";
            };

            scrollTopBtn.onclick = function() {
                window.scrollTo({ top: 0, behavior: "smooth" });
            };
        })();

        // Password update (AJAX)
        $(document).ready(function() {
            $('#passwordUpdateModal').on('show.bs.modal', function(event) {
                var userId = $(event.relatedTarget).data('user-id');
                $('#passwordUpdateForm').attr('action', '/users/' + userId + '/password');
            });

            $('#passwordUpdateForm').submit(function(e) {
                e.preventDefault();

                var form = $(this);

                $.ajax({
                    type: "PUT",
                    url: form.attr('action'),
                    data: form.serialize(),
                    dataType: 'json',
                    success: function() {
                        $('#passwordUpdateModal').modal('hide');
                        form.trigger("reset");
                        if (window.toastr) {
                            toastr.success("{{ trans('trans.password_updated') }}");
                        }
                    },
                    error: function(xhr) {
                        var errors = xhr.responseJSON && xhr.responseJSON.errors;
                        var errorMessages = '';

                        if (errors) {
                            $.each(errors, function(key, value) {
                                errorMessages += value[0] + '\n';
                            });
                        }

                        if (window.toastr) {
                            toastr.error(errorMessages || "{{ trans('trans.password_mismatch') }}");
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>
