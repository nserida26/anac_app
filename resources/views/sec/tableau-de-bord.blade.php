@extends('sec.layouts.app')

@section('title')
    @lang('trans.dashboard_sec')
@endsection

@section('contentheader')
    @lang('trans.dashboard_sec')
@endsection

@section('contentheaderactive')
    @lang('trans.dashboard_sec')
@endsection

@section('content')
    <div class="container-fluid">
        {{-- Indicateurs de l'espace : chaque carte mène à sa liste avec le filtre déjà posé. --}}
        <div class="anac-kpi-grid anac-kpi-grid--dash mb-2">
            @foreach ($cartes as $carte)
                <article class="anac-kpi anac-kpi--{{ $carte['couleur'] }}">
                    <span class="anac-kpi__icon"><i class="{{ $carte['icone'] }}" aria-hidden="true"></i></span>
                    <p class="anac-kpi__value">{{ number_format((int) $carte['valeur'], 0, ',', ' ') }}</p>
                    <p class="anac-kpi__label">@lang($carte['libelle'])</p>
                    <a class="anac-kpi__link" href="{{ route($carte['route'], $carte['parametres']) }}">
                        @lang('trans.voir_tout') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </article>
            @endforeach
        </div>

        <x-anac-alerts :alertes="$alertes" class="mb-2" />

        {{-- Accès directs : les tableaux ont leurs propres pages paginées. --}}
        <div class="card">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                <div>
                    <p class="mb-1 font-weight-bold">
                        <i class="fas fa-clipboard-list mr-2" aria-hidden="true"></i>
                        @lang('trans.demandes')
                    </p>
                    <p class="mb-0 text-muted small">
                        @lang('trans.demandes_' . $espace . '_texte')
                    </p>
                </div>
                <a class="btn btn-success mt-2 mt-sm-0" href="{{ route($espace . '.demandes') }}">
                    <i class="fas fa-arrow-right mr-1" aria-hidden="true"></i> @lang('trans.voir_tout')
                </a>
            </div>
        </div>

        @if ($espace === 'sma')
            <div class="card">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <p class="mb-1 font-weight-bold">
                            <i class="fas fa-stethoscope mr-2" aria-hidden="true"></i>
                            @lang('trans.exams')
                        </p>
                        <p class="mb-0 text-muted small">@lang('trans.examens_sma_texte')</p>
                    </div>
                    <a class="btn btn-success mt-2 mt-sm-0" href="{{ route('sma.examens') }}">
                        <i class="fas fa-arrow-right mr-1" aria-hidden="true"></i> @lang('trans.voir_tout')
                    </a>
                </div>
            </div>
        @endif
    </div>
@endsection
