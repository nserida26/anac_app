@extends('evaluateur.layouts.app')

@section('title')
    @lang('trans.dashboard_evaluator')
@endsection

@section('contentheader')
    @lang('trans.dashboard_evaluator')
@endsection

@section('contentheaderactive')
    @lang('trans.dashboard_evaluator')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="anac-kpi-grid anac-kpi-grid--dash anac-kpi-grid--dash5 mb-2">
            <article class="anac-kpi anac-kpi--amber">
                <span class="anac-kpi__icon"><i class="fas fa-file-medical" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ number_format((int) $visitesATraiter, 0, ',', ' ') }}</p>
                <p class="anac-kpi__label">@lang('trans.visites_imputees')</p>
                <a class="anac-kpi__link" href="{{ route('evaluateur.demandes.index') }}">
                    @lang('trans.voir_tout') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </article>

            <article class="anac-kpi anac-kpi--blue">
                <span class="anac-kpi__icon"><i class="fas fa-clipboard-list" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ number_format((int) $totalATraiter, 0, ',', ' ') }}</p>
                <p class="anac-kpi__label">@lang('trans.a_traiter')</p>
                <a class="anac-kpi__link" href="{{ route('evaluateur.rapports.index', ['onglet' => 'a_traiter']) }}">
                    @lang('trans.voir_tout') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </article>

            <article class="anac-kpi anac-kpi--green">
                <span class="anac-kpi__icon"><i class="fas fa-clipboard-check" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ number_format((int) $totalTraites, 0, ',', ' ') }}</p>
                <p class="anac-kpi__label">@lang('trans.traites')</p>
                <a class="anac-kpi__link" href="{{ route('evaluateur.rapports.index', ['onglet' => 'traites']) }}">
                    @lang('trans.voir_tout') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </article>

            <article class="anac-kpi anac-kpi--red">
                <span class="anac-kpi__icon"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ number_format((int) $rapportsEnRetard, 0, ',', ' ') }}</p>
                <p class="anac-kpi__label">@lang('trans.rapports_en_retard')</p>
                <a class="anac-kpi__link"
                    href="{{ route('evaluateur.rapports.index', ['onglet' => 'a_traiter', 'retard' => 1]) }}">
                    @lang('trans.voir_tout') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </article>

            <article class="anac-kpi anac-kpi--blue">
                <span class="anac-kpi__icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
                <p class="anac-kpi__value">{{ number_format((int) $rapportsTraitesMois, 0, ',', ' ') }}</p>
                <p class="anac-kpi__label">@lang('trans.rapports_traites_ce_mois')</p>
                <a class="anac-kpi__link" href="{{ route('evaluateur.rapports.index', ['onglet' => 'traites']) }}">
                    @lang('trans.voir_tout') <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </article>
        </div>

        <x-anac-alerts :alertes="$alertes" class="mb-2" />

        {{-- Le tableau confidentiel a sa propre page : l'espace ne montre que les états
             et l'accès aux rapports médicaux restant à traiter. --}}
        <div class="card">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
                <p class="mb-0 font-weight-bold">
                    <i class="fas fa-notes-medical mr-2" aria-hidden="true"></i>
                    @lang('trans.rapports_medicaux')
                    <span class="badge badge--warning ml-1">{{ $totalATraiter }}</span>
                    @lang('trans.a_traiter')
                </p>
                <a class="btn btn-success mt-2 mt-sm-0"
                    href="{{ route('evaluateur.rapports.index', ['onglet' => 'a_traiter']) }}">
                    <i class="fas fa-arrow-right mr-1" aria-hidden="true"></i> @lang('trans.voir_tout')
                </a>
            </div>
        </div>
    </div>
@endsection
