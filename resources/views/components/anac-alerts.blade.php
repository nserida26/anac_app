@props([
    'alertes' => [],
])

{{-- Bandeau « À surveiller » : une ligne cliquable par alerte, avec le nombre
     mis en évidence par le texte de l'alerte et un appel à l'action à droite. --}}
@if (! empty($alertes))
    <div {{ $attributes->merge(['class' => 'anac-alerts']) }} role="region"
        aria-label="@lang('trans.a_surveiller')">
        <div class="anac-alerts__head">
            <span class="anac-alerts__icon" aria-hidden="true"><i class="fas fa-bell"></i></span>
            <h6 class="anac-alerts__title">@lang('trans.a_surveiller')</h6>
        </div>

        <div class="anac-alerts__list">
            @foreach ($alertes as $alerte)
                <a class="anac-alerts__row" href="{{ route($alerte['route'], $alerte['parametres']) }}">
                    <span class="anac-alerts__dot" aria-hidden="true">
                        <i class="fas fa-exclamation-triangle"></i>
                    </span>
                    <span class="anac-alerts__text">{{ $alerte['texte'] }}</span>
                    <span class="anac-alerts__cta">
                        @lang('trans.voir_tout') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
@endif
