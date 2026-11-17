{{-- Menu commun : centre de formation, instructeur agréé et Examinateur ANAC (même interface). --}}
@php
    $compte = auth()->user();
    $estPersonnePhysique = optional($compte->centreFormation)->estInstructeur();
    $accesCentre = $compte->hasAnyRole(['centre', 'instructeur']);
@endphp

@if ($accesCentre)
<li class="nav-item">
    <a href="{{ route('centre.index') }}" class="nav-link {{ request()->routeIs('centre.index') ? 'active' : '' }}">
        <i class="nav-icon fas fa-tachometer-alt"></i>
        <p>@lang('trans.dashboard')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('centre.create') }}" class="nav-link {{ request()->routeIs('centre.create') ? 'active' : '' }}">
        <i class="nav-icon fas fa-plus-circle"></i>
        <p>@lang('trans.declarer_formation')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('centre.declarations.index') }}" class="nav-link {{ request()->routeIs('centre.declarations.*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-paper-plane"></i>
        <p>@lang('trans.mes_declarations')</p>
    </a>
</li>

{{-- Un instructeur (personne physique) n'a ni instructeurs ni examinateurs rattachés --}}
@unless ($estPersonnePhysique)
<li class="nav-item">
    <a href="{{ route('centre.instructeurs') }}" class="nav-link {{ request()->routeIs('centre.instructeurs*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-chalkboard-teacher"></i>
        <p>@lang('trans.instructors')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('centre.examinateurs') }}" class="nav-link {{ request()->routeIs('centre.examinateurs*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-check"></i>
        <p>@lang('trans.examiners')</p>
    </a>
</li>
@endunless

<li class="nav-item">
    <a href="{{ route('centre.sollicitations.index') }}" class="nav-link {{ request()->routeIs('centre.sollicitations*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-user-tie"></i>
        <p>@lang('trans.examinateurs_anac')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('centre.dispositifs') }}" class="nav-link {{ request()->routeIs('centre.dispositifs*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-microchip"></i>
        <p>@lang('trans.training_devices')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('centre.licences') }}" class="nav-link {{ request()->routeIs('centre.licences*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-certificate"></i>
        <p>@lang('trans.licences')</p>
    </a>
</li>
@endif

{{-- Examinateur ANAC : sa fonction d'examinateur, dans la même interface (lecture seule si l'autorisation a expiré) --}}
@if ($compte->hasRole('examinateur_anac'))
<li class="nav-header">@lang('trans.espace_examinateur_anac')</li>

<li class="nav-item">
    <a href="{{ route('examinateur_anac.index') }}" class="nav-link {{ request()->routeIs('examinateur_anac.index') ? 'active' : '' }}">
        <i class="nav-icon fas fa-id-badge"></i>
        <p>@lang('trans.mes_autorisations')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('examinateur_anac.sollicitations') }}" class="nav-link {{ request()->routeIs('examinateur_anac.sollicitations*') ? 'active' : '' }}">
        <i class="nav-icon fas fa-envelope-open-text"></i>
        <p>@lang('trans.sollicitations_centres')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('examinateur_anac.examens') }}" class="nav-link {{ request()->routeIs('examinateur_anac.examens') ? 'active' : '' }}">
        <i class="nav-icon fas fa-clipboard-check"></i>
        <p>@lang('trans.examens_realises')</p>
    </a>
</li>

{{-- Saisie directe d'un examen : formulaire existant du détenteur, contrôlé par l'autorisation en vigueur --}}
<li class="nav-item">
    <a href="{{ route('demandeur.create.formation') }}" class="nav-link">
        <i class="nav-icon fas fa-plus-square"></i>
        <p>@lang('trans.enregistrer_examen')</p>
    </a>
</li>
@endif

{{-- Personne physique : accès à son espace de titulaire de licence --}}
@if ($estPersonnePhysique || $compte->hasRole('examinateur_anac'))
<li class="nav-item">
    <a href="{{ route('user') }}" class="nav-link">
        <i class="nav-icon fas fa-id-card"></i>
        <p>@lang('trans.espace_titulaire')</p>
    </a>
</li>
@endif
