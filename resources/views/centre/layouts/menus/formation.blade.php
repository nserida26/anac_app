{{-- Menu du compte centre de formation --}}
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
@unless (optional(auth()->user()->centreFormation)->estInstructeur())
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
