{{-- Menu de l'espace Examinateur ANAC --}}
<li class="nav-item">
    <a href="{{ route('examinateur_anac.index') }}" class="nav-link {{ request()->routeIs('examinateur_anac.index') ? 'active' : '' }}">
        <i class="nav-icon fas fa-tachometer-alt"></i>
        <p>@lang('trans.dashboard')</p>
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
        <i class="nav-icon fas fa-plus-circle"></i>
        <p>@lang('trans.enregistrer_examen')</p>
    </a>
</li>

<li class="nav-item">
    <a href="{{ route('user') }}" class="nav-link">
        <i class="nav-icon fas fa-id-card"></i>
        <p>@lang('trans.espace_titulaire')</p>
    </a>
</li>
