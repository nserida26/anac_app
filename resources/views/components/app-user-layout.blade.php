@props([
    'title' => null,
    'pageTitle' => null,
    'pageIcon' => null,
    'space' => 'user',
])

@php
    $isDirSpace = $space === 'dir';
    $isAdminSpace = $space === 'admin';
    $isEvaluateurSpace = $space === 'evaluateur';
    $isSecSpace = $space === 'sec';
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
    $brandUrl = $isAdminSpace
        ? route('dashboard')
        : ($isDirSpace
            ? route($dirHomeRoutes[$role] ?? 'dir.demandeAutorisations')
            : ($isEvaluateurSpace
                ? route('evaluateur')
                : ($isSecSpace ? route($role === 'sla' ? 'sla' : 'sma') : route('user'))));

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

    // Espace évaluateur médical : tableau de bord, visites imputées, registre.
    $evaluateurNav = [];
    if ($isEvaluateurSpace) {
        $evaluateurNav = [
            [
                'route' => 'evaluateur',
                'active' => ['evaluateur'],
                'icon' => 'fas fa-tachometer-alt',
                'label' => __('trans.espace_evaluateur'),
            ],
            [
                'route' => 'evaluateur.rapports.index',
                'active' => ['evaluateur.rapports.*'],
                'icon' => 'fas fa-notes-medical',
                'label' => __('trans.rapports_medicaux'),
            ],
            [
                'route' => 'evaluateur.demandes.index',
                'active' => ['evaluateur.demandes.*'],
                'icon' => 'fas fa-file-medical',
                'label' => __('trans.visites_imputees'),
            ],
            [
                'route' => 'registre.titulaires',
                'active' => ['registre.titulaires*'],
                'icon' => 'fas fa-book-medical',
                'label' => __('trans.registre_titulaires'),
            ],
        ];
    }

    // Espace SMA / SLA : tableau de bord et, pour la SMA, registre des titulaires.
    $secNav = [];
    if ($isSecSpace) {
        $secNav[] = [
            'route' => $role === 'sla' ? 'sla' : 'sma',
            'active' => [$role === 'sla' ? 'sla' : 'sma'],
            'icon' => 'fas fa-tachometer-alt',
            'label' => __('trans.dashboard'),
        ];
        // Les tableaux (demandes, rapports) ont leurs propres pages.
        $secNav[] = [
            'route' => $role === 'sla' ? 'sla.demandes' : 'sma.demandes',
            'active' => [$role === 'sla' ? 'sla.demandes*' : 'sma.demandes*'],
            'icon' => 'fas fa-clipboard-list',
            'label' => __('trans.demandes'),
        ];
        if (auth()->user()->hasRole('sma')) {
            $secNav[] = [
                'route' => 'sma.examens',
                'active' => ['sma.examens*'],
                'icon' => 'fas fa-stethoscope',
                'label' => __('trans.exams'),
            ];
            // Visites médicales que le PEL a annotées à la section.
            $secNav[] = [
                'route' => 'sma.visites-annotees',
                'active' => ['sma.visites-annotees*'],
                'icon' => 'fas fa-file-medical',
                'label' => __('trans.visites_imputees_sma'),
            ];
            $secNav[] = [
                'route' => 'registre.titulaires',
                'active' => ['registre.titulaires*'],
                'icon' => 'fas fa-book-medical',
                'label' => __('trans.registre_titulaires'),
            ];
        }
    }

    // Espace /admin : accès directs dans la topbar, reste du menu dans un
    // déroulant « Gestion ». Les entrées reprennent les habilitations manage-*
    // et les écrans de la sidebar historique, répartis en groupes pour tenir
    // dans une topbar.
    $adminNav = [];
    $adminManage = [];
    $adminPage = null;

    if ($isAdminSpace) {
        $adminUser = auth()->user();
        $canDsv = $adminUser->can('manage-dsv');
        $canVi = $adminUser->can('manage-vi');
        $canVr = $adminUser->can('manage-vr');

        $adminNav[] = [
            'route' => 'dashboard',
            'active' => ['dashboard'],
            'icon' => 'fas fa-tachometer-alt',
            'label' => __('trans.dashboard_admin'),
        ];

        if ($canDsv) {
            $adminNav[] = [
                'route' => 'demandes',
                'active' => ['demandes', 'demandes.*'],
                'icon' => 'fas fa-file-alt',
                'label' => __('trans.license_applications'),
            ];
            $adminNav[] = [
                'route' => 'demandeurs',
                'active' => ['demandeurs', 'demandeurs.*'],
                'icon' => 'fas fa-folder-open',
                'label' => __('trans.applicants'),
            ];
            $adminNav[] = [
                'route' => 'licences',
                'active' => ['licences', 'licences.*'],
                'icon' => 'fas fa-id-card',
                'label' => __('trans.licences'),
            ];
        }

        if ($canVi) {
            $adminNav[] = [
                'route' => 'demandeAutorisations',
                'active' => ['demandeAutorisations', 'demandeAutorisations.*'],
                'icon' => 'fas fa-file-signature',
                'label' => __('trans.autorization_applications'),
            ];
        }

        if ($canVr) {
            $adminNav[] = [
                'route' => 'demandeApprobations',
                'active' => ['demandeApprobations', 'demandeApprobations.*'],
                'icon' => 'fas fa-stamp',
                'label' => __('trans.approbation_applications'),
            ];
        }

        $adminGroups = [
            'users' => [
                'label' => __('trans.admin_group_users'),
                'icon' => 'fas fa-users-cog',
                'items' => [
                    ['route' => 'users.index', 'active' => ['users.*'], 'icon' => 'far fa-user', 'label' => __('trans.users')],
                    ['route' => 'roles.index', 'active' => ['roles.*'], 'icon' => 'fas fa-user-shield', 'label' => __('trans.roles')],
                    ['route' => 'compagnies.index', 'active' => ['compagnies.*'], 'icon' => 'fas fa-building', 'label' => __('trans.compagny')],
                    ['route' => 'type-avions.index', 'active' => ['type-avions.*'], 'icon' => 'fas fa-plane', 'label' => __('trans.type-airplanes')],
                ],
            ],
            'experts' => [
                'label' => __('trans.admin_group_experts'),
                'icon' => 'fas fa-user-md',
                'items' => array_values(array_filter([
                    $canDsv ? ['route' => 'evaluateurs.index', 'active' => ['evaluateurs.*'], 'icon' => 'fas fa-user-check', 'label' => __('trans.evaluators')] : null,
                    $canDsv ? ['route' => 'examinateurs.index', 'active' => ['examinateurs.*'], 'icon' => 'fas fa-user-md', 'label' => __('trans.medical_examiners')] : null,
                    // Même écran pour les deux types d'examinateurs de centre : le paramètre type les distingue.
                    $canDsv ? ['route' => 'admin.examinateurs.index', 'query' => ['type' => ''], 'active' => ['admin.examinateurs.*'], 'icon' => 'fas fa-user-tie', 'label' => __('trans.examinateurs_centres_formation')] : null,
                    $canDsv ? ['route' => 'admin.examinateurs.index', 'params' => ['type' => 'medical'], 'query' => ['type' => 'medical'], 'active' => ['admin.examinateurs.*'], 'icon' => 'fas fa-user-nurse', 'label' => __('trans.examinateurs_centres_medicaux')] : null,
                    $canDsv ? ['route' => 'examinateurs_anac.index', 'active' => ['examinateurs_anac.*'], 'icon' => 'fas fa-award', 'label' => __('trans.examinateurs_anac')] : null,
                    $canDsv ? ['route' => 'autorites.index', 'active' => ['autorites.*'], 'icon' => 'fas fa-check', 'label' => __('trans.autorites')] : null,
                    $canDsv ? ['route' => 'admin.centres-expertise-medicale.index', 'active' => ['admin.centres-expertise-medicale.*'], 'icon' => 'fas fa-hospital', 'label' => __('trans.medical_expertise_centres')] : null,
                    $canDsv ? ['route' => 'centre-formations.index', 'active' => ['centre-formations.*'], 'icon' => 'fas fa-school', 'label' => __('trans.training_center')] : null,
                    $canDsv ? ['route' => 'simulateurs.index', 'active' => ['simulateurs.*'], 'icon' => 'fas fa-plane-departure', 'label' => __('trans.simulators')] : null,
                    $canDsv ? ['route' => 'qualifications.index', 'active' => ['qualifications.*'], 'icon' => 'fas fa-star', 'label' => __('trans.qualifications')] : null,
                ])),
            ],
            'settings' => [
                'label' => __('trans.admin_group_settings'),
                'icon' => 'fas fa-sliders-h',
                'items' => array_values(array_filter([
                    $canDsv ? ['route' => 'checklists.index', 'active' => ['checklists.*'], 'icon' => 'fas fa-check-double', 'label' => __('trans.checklist')] : null,
                    $canDsv ? ['route' => 'type-documents.index', 'active' => ['type-documents.*'], 'icon' => 'fas fa-file', 'label' => __('trans.type-documents')] : null,
                    $canDsv ? ['route' => 'type-demandes.index', 'active' => ['type-demandes.*'], 'icon' => 'fas fa-folder', 'label' => __('trans.type-applications')] : null,
                    $canDsv ? ['route' => 'settings.index', 'active' => ['settings.*'], 'icon' => 'fas fa-cog', 'label' => __('trans.settings')] : null,
                    $canVi ? ['route' => 'aeroports.index', 'active' => ['aeroports.*'], 'icon' => 'fas fa-plane-departure', 'label' => __('trans.aeroports')] : null,
                    $canVi ? ['route' => 'type-document-autorisations.index', 'active' => ['type-document-autorisations.*'], 'icon' => 'fas fa-file-alt', 'label' => __('trans.type_document_autorisations')] : null,
                    $canVi ? ['route' => 'admin.immatriculation-blacklists.index', 'active' => ['admin.immatriculation-blacklists.*'], 'icon' => 'fas fa-ban', 'label' => __('trans.immatriculation_blacklists')] : null,
                ])),
            ],
            'tracking' => [
                'label' => __('trans.admin_group_tracking'),
                'icon' => 'fas fa-clipboard-list',
                'items' => array_values(array_filter([
                    $canDsv ? ['route' => 'validations', 'active' => ['validations', 'validations.*'], 'icon' => 'fas fa-check-circle', 'label' => __('trans.validations')] : null,
                    $canDsv ? ['route' => 'cartes', 'active' => ['cartes', 'cartes.*'], 'icon' => 'fas fa-address-card', 'label' => __('trans.cards')] : null,
                    $canDsv ? ['route' => 'declarations_formation.index', 'active' => ['declarations_formation.*'], 'icon' => 'fas fa-paper-plane', 'label' => __('trans.declarations_formation')] : null,
                    $canVi ? ['route' => 'autorisations', 'active' => ['autorisations', 'autorisations.*'], 'icon' => 'fas fa-file-contract', 'label' => __('trans.autorisations')] : null,
                    $canVr ? ['route' => 'approbations', 'active' => ['approbations', 'approbations.*'], 'icon' => 'fas fa-stamp', 'label' => __('trans.approbations')] : null,
                ])),
            ],
        ];

        $adminManage = array_filter($adminGroups, function ($group) {
            return ! empty($group['items']);
        });

        // Entrée active : route reconnue et, si l'entrée en précise, mêmes paramètres d'URL
        // (ex. type=medical) ; une valeur vide attend l'absence du paramètre.
        $adminActif = function (array $item): bool {
            if (! request()->routeIs(...$item['active'])) {
                return false;
            }
            foreach ($item['query'] ?? [] as $cle => $valeur) {
                if ((string) request()->query($cle, '') !== (string) $valeur) {
                    return false;
                }
            }

            return true;
        };

        // Titre et icône de l'en-tête de page : les vues /admin historiques
        // renseignent un contentheader générique, la route est donc plus fiable.
        $adminPages = [
            ['dashboard', 'trans.dashboard_admin', 'fas fa-tachometer-alt'],
            ['demandes', 'trans.license_applications', 'fas fa-file-alt'],
            ['demandes.*', 'trans.license_applications', 'fas fa-file-alt'],
            ['demandeurs*', 'trans.applicants', 'fas fa-folder-open'],
            ['licences*', 'trans.licences', 'fas fa-id-card'],
            ['validations*', 'trans.validations', 'fas fa-check-circle'],
            ['cartes*', 'trans.cards', 'fas fa-address-card'],
            ['demandeAutorisations*', 'trans.autorization_applications', 'fas fa-file-signature'],
            ['autorisations*', 'trans.autorisations', 'fas fa-file-contract'],
            ['demandeApprobations*', 'trans.approbation_applications', 'fas fa-stamp'],
            ['approbations*', 'trans.approbations', 'fas fa-stamp'],
            ['users.*', 'trans.users', 'fas fa-users'],
            ['roles.*', 'trans.roles', 'fas fa-user-shield'],
            ['evaluateurs.*', 'trans.evaluators', 'fas fa-user-check'],
            ['examinateurs.*', 'trans.examiners', 'fas fa-user-md'],
            ['admin.examinateurs.*', 'trans.examiners', 'fas fa-user-tie'],
            ['examinateurs_anac.*', 'trans.examinateurs_anac', 'fas fa-award'],
            ['declarations_formation.*', 'trans.declarations_formation', 'fas fa-paper-plane'],
            ['autorites.*', 'trans.autorites', 'fas fa-check'],
            ['admin.centres-expertise-medicale.*', 'trans.medical_expertise_centres', 'fas fa-hospital'],
            ['centre-formations.*', 'trans.training_center', 'fas fa-school'],
            ['simulateurs.*', 'trans.simulators', 'fas fa-plane-departure'],
            ['qualifications.*', 'trans.qualifications', 'fas fa-star'],
            ['checklists.*', 'trans.checklist', 'fas fa-check-double'],
            ['type-documents.*', 'trans.type-documents', 'fas fa-file'],
            ['type-demandes.*', 'trans.type-applications', 'fas fa-folder'],
            ['type-document-autorisations.*', 'trans.type_document_autorisations', 'fas fa-file-alt'],
            ['settings.*', 'trans.settings', 'fas fa-cog'],
            ['aeroports.*', 'trans.aeroports', 'fas fa-plane-departure'],
            ['admin.immatriculation-blacklists.*', 'trans.immatriculation_blacklists', 'fas fa-ban'],
            ['compagnies.*', 'trans.compagny', 'fas fa-building'],
            ['type-avions.*', 'trans.type-airplanes', 'fas fa-plane'],
            ['admin.sc', 'trans.signature', 'fas fa-signature'],
            ['profile', 'trans.my_profile', 'fas fa-id-card'],
        ];

        foreach ($adminPages as [$pattern, $labelKey, $icon]) {
            if (request()->routeIs($pattern)) {
                $adminPage = ['label' => __($labelKey), 'icon' => $icon];
                break;
            }
        }
    }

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
        if ($isAdminSpace) {
            // Les vues /admin historiques renseignent un contentheader générique
            // (« Tableau de bord Service ») : le titre vient donc de la route.
            $displayTitle = $adminPage['label'] ?? __('trans.dashboard_admin');
        } else {
            $displayTitle = $sectionTitle !== '' ? $sectionTitle : 'ANAC';
        }
    }

    // Icône de page : prop explicite, sinon mapping automatique par route.
    if ($pageIcon === null) {
        if ($isAdminSpace) {
            $pageIcon = $adminPage['icon'] ?? 'fas fa-tachometer-alt';
        } elseif (request()->routeIs('dir.licences')) {
            $pageIcon = 'fas fa-id-card';
        } elseif (request()->routeIs('dir.demandeLicences')) {
            $pageIcon = 'fas fa-file-alt';
        } elseif (request()->routeIs('dir.demandeAutorisations', 'dg.demandes.show')) {
            $pageIcon = 'fas fa-file-signature';
        } elseif (request()->routeIs('dir.demandeApprobations', 'dg.approbations.show')) {
            $pageIcon = 'fas fa-stamp';
        } elseif (request()->routeIs('dir.sc')) {
            $pageIcon = 'fas fa-signature';
        } elseif (request()->routeIs('evaluateur')) {
            $pageIcon = 'fas fa-tachometer-alt';
        } elseif (request()->routeIs('evaluateur.rapports.*')) {
            $pageIcon = 'fas fa-notes-medical';
        } elseif (request()->routeIs('evaluateur.demandes.index')) {
            $pageIcon = 'fas fa-file-medical';
        } elseif (request()->routeIs('evaluateur.demandes.show', 'sma.visites-annotees')) {
            $pageIcon = 'fas fa-file-medical-alt';
        } elseif (request()->routeIs('evaluateur.show')) {
            $pageIcon = 'fas fa-notes-medical';
        } elseif (request()->routeIs('evaluateur.profile', 'sec.profile')) {
            $pageIcon = 'fas fa-id-card';
        } elseif (request()->routeIs('sma.demandes', 'sla.demandes')) {
            $pageIcon = 'fas fa-clipboard-list';
        } elseif (request()->routeIs('sma.examens')) {
            $pageIcon = 'fas fa-stethoscope';
        } elseif (request()->routeIs('registre.titulaires')) {
            $pageIcon = 'fas fa-book-medical';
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
    @if ($isAdminSpace || $isSecSpace)
        {{-- Les vues /admin et /sec s'appuient encore sur AdminLTE (small-box, card-tools,
             data-card-widget) : ses feuilles sont chargées avant la charte ANAC,
             qui les surcharge. L'ordre reprend celui du layout AdminLTE historique. --}}
        <link rel="stylesheet" href="{{ asset('assets/admin/dist/css/adminlte.min.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/admin/css/bootstrap-4.0.0-dist/css/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom-design.css') }}">
    @if ($isDirSpace || $isAdminSpace || $isEvaluateurSpace || $isSecSpace)
        {{-- Thème commun des modales ANAC : en-tête dégradé, filet or, champs et
             boutons arrondis. Partagé par /dir et /admin pour des modales identiques. --}}
        @include('dir.partials.modals-theme')
    @endif

    @stack('css')
</head>
<body class="anac-app {{ $isAdminSpace ? 'anac-admin' : '' }}">

    {{-- ═══ TOPBAR ═══ --}}
    <nav class="anac-topbar {{ $isAdminSpace ? 'anac-topbar--admin' : '' }}">
        <a href="{{ $brandUrl }}" class="anac-topbar__brand">
            <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC">
            <span>ANAC</span>
        </a>

        <nav class="anac-topbar__nav">
            @if ($isAdminSpace)
                @foreach ($adminNav as $item)
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                       class="anac-topbar__link {{ $adminActif($item) ? 'is-active' : '' }}">
                        <i class="{{ $item['icon'] }}"></i> {{ $item['label'] }}
                    </a>
                @endforeach

                @if (! empty($adminManage))
                    <div class="dropdown anac-topbar__dropdown">
                        <button type="button" id="adminManageMenu" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false"
                                class="anac-topbar__link anac-topbar__link--toggle dropdown-toggle">
                            <i class="fas fa-cog"></i> {{ __('trans.admin_manage') }}
                        </button>
                        <div class="dropdown-menu" aria-labelledby="adminManageMenu">
                            @foreach ($adminManage as $group)
                                <div class="anac-topbar__group">
                                    <p class="anac-topbar__group-title">
                                        <i class="{{ $group['icon'] }}"></i> {{ $group['label'] }}
                                    </p>
                                    @foreach ($group['items'] as $item)
                                        <a class="dropdown-item {{ $adminActif($item) ? 'active' : '' }}"
                                           href="{{ route($item['route'], $item['params'] ?? []) }}">
                                            <i class="{{ $item['icon'] }}"></i> {{ $item['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @elseif ($isDirSpace)
                @foreach ($dirNav as $item)
                    <a href="{{ route($item['route']) }}"
                       class="anac-topbar__link {{ request()->routeIs(...$item['active']) ? 'is-active' : '' }}">
                        <i class="{{ $item['icon'] }}"></i> {{ $item['label'] }}
                    </a>
                @endforeach
            @elseif ($isEvaluateurSpace)
                @foreach ($evaluateurNav as $item)
                    <a href="{{ route($item['route']) }}"
                       class="anac-topbar__link {{ request()->routeIs(...$item['active']) ? 'is-active' : '' }}">
                        <i class="{{ $item['icon'] }}"></i> {{ $item['label'] }}
                    </a>
                @endforeach
            @elseif ($isSecSpace)
                @foreach ($secNav as $item)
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
            @if ($demandeur && $demandeur->estExaminateurAnac())
                <a href="{{ route('examinateur_anac.index') }}" class="anac-topbar__link">
                    @lang('trans.espace_examinateur_anac')
                </a>
            @endif
            {{-- Instructeur agréé : son espace a les fonctionnalités d'un centre de formation --}}
            @if ($demandeur && $demandeur->estInstructeur())
                <a href="{{ route('centre.index') }}" class="anac-topbar__link">
                    @lang('trans.espace_instructeur')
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
                    @if ($isAdminSpace)
                        <a class="dropdown-item" href="{{ route('profile') }}">
                            <i class="fas fa-id-card"></i>
                            @lang('trans.my_profile')
                        </a>
                        @if (auth()->user()->can('manage-vi') || auth()->user()->can('manage-dsv'))
                            <a class="dropdown-item" href="{{ route('admin.sc') }}">
                                <i class="fas fa-signature"></i>
                                @lang('trans.signature')
                            </a>
                        @endif
                        <div class="dropdown-divider"></div>
                    @elseif ($isDirSpace)
                        {{-- La DTA gère en plus son profil (identité et mot de passe). --}}
                        @if ($role === 'dta')
                            <a class="dropdown-item" href="{{ route('dir.profile') }}">
                                <i class="fas fa-id-card"></i>
                                @lang('trans.my_profile')
                            </a>
                            <div class="dropdown-divider"></div>
                        @endif

                        {{-- Menus internes : seule la signature est accessible depuis cet espace. --}}
                        @if (in_array($role, ['dg', 'dsv', 'dta'], true))
                            <a class="dropdown-item" href="{{ route('dir.sc') }}">
                                <i class="fas fa-signature"></i>
                                @lang('trans.signature')
                            </a>
                            <div class="dropdown-divider"></div>
                        @endif
                    @elseif ($isEvaluateurSpace)
                        {{-- L'évaluateur gère son profil (identité et mot de passe) dans son espace. --}}
                        <a class="dropdown-item" href="{{ route('evaluateur.profile') }}">
                            <i class="fas fa-id-card"></i>
                            @lang('trans.my_profile')
                        </a>
                        <div class="dropdown-divider"></div>
                    @elseif ($isSecSpace)
                        {{-- Le service SMA/SLA gère son profil (identité et mot de passe). --}}
                        <a class="dropdown-item" href="{{ route('sec.profile') }}">
                            <i class="fas fa-id-card"></i>
                            @lang('trans.my_profile')
                        </a>
                        <div class="dropdown-divider"></div>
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
                        <a class="dropdown-item" href="{{ route('aide') }}">
                            <i class="fas fa-question-circle"></i>
                            {{ __('aide.link') }}
                        </a>
                        @if (request()->routeIs('user.autorisations.index', 'user.licences.index'))
                            <button type="button" class="dropdown-item" data-visite-revoir>
                                <i class="fas fa-route"></i>
                                {{ __('aide.visite.replay') }}
                            </button>
                        @endif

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
    @if ($isAdminSpace || $isSecSpace)
        {{-- Widgets AdminLTE encore utilisés par les vues /admin et /sec non refondues. --}}
        <script src="{{ asset('assets/admin/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>
        <script src="{{ asset('assets/admin/dist/js/adminlte.min.js') }}"></script>
        <script src="{{ asset('assets/admin/js/general.js') }}"></script>
    @endif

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
    @include('layouts.includes.browser-check')
    @include('layouts.includes.session-guard')
</body>
</html>
