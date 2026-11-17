@extends('sec.layouts.app')

@section('title')
    @lang('trans.exams')
@endsection

@section('contentheader')
    @lang('trans.exams')
@endsection

@section('contentheaderactive')
    @lang('trans.exams')
@endsection

@section('content')
    @inject('carbon', 'Carbon\Carbon')

    <div class="container-fluid">
        <div class="card">
            <x-anac-card-header :count="$examens->total()">
                <x-slot name="search">
                    <x-anac-list-toolbar :action="route('sma.examens')" :q="$recherche" param="search"
                        :per-page="$perPage" :active-filter-count="$activeFilterCount"
                        :placeholder="__('trans.recherche_titulaire_placeholder')"
                        filter-target="examensSmaFiltersModal"
                        :parametres="[
                            'statut' => request('statut'),
                            'avis' => request('avis'),
                            'du' => request('du'),
                            'au' => request('au'),
                            'retard' => request('retard'),
                        ]"
                        :reset-url="route('sma.examens')" />
                </x-slot>
            </x-anac-card-header>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table anac-table">
                        <thead>
                            <tr>
                                <th scope="col">@lang('trans.applicant')</th>
                                <th scope="col">@lang('trans.examiner')</th>
                                <th scope="col">@lang('trans.evaluator')</th>
                                <th scope="col">@lang('trans.exam_date')</th>
                                <th scope="col">@lang('trans.validite_mois')</th>
                                <th scope="col">@lang('trans.validity_evaluator')</th>
                                <th scope="col">@lang('trans.medical_fitness')</th>
                                <th scope="col">@lang('trans.avis')</th>
                                <th scope="col">@lang('trans.validated')</th>
                                <th scope="col">@lang('trans.period_for_execution')</th>
                                <th scope="col" class="text-right">@lang('trans.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($examens as $examen)
                                @php
                                    $dateExamen = $carbon::parse($examen->date_examen);
                                    $expiryDate = $dateExamen->copy()->addDays(15);
                                    $daysRemaining = $carbon::today()->diffInDays($expiryDate, false);
                                @endphp
                                <tr>
                                    <td data-label="@lang('trans.applicant')">
                                        {{ optional($examen->demandeur)->np ?? '—' }}
                                        <br><small class="text-muted">{{ optional(optional($examen->demandeur)->licence)->numero_licence }}</small>
                                    </td>
                                    <td data-label="@lang('trans.examiner')">
                                        {{ optional($examen->examinateur)->np ?? '—' }}
                                        @if ($examen->centre_medical_id)
                                            <br><small class="text-muted">
                                                <i class="fas fa-hospital" aria-hidden="true"></i>
                                                {{ optional($examen->centreMedical)->libelle }}
                                            </small>
                                        @endif
                                    </td>
                                    <td data-label="@lang('trans.evaluator')">{{ optional($examen->evaluateur)->np ?? '—' }}</td>
                                    <td data-label="@lang('trans.exam_date')">{{ $dateExamen->format('d/m/Y') }}</td>
                                    <td data-label="@lang('trans.validite_mois')">{{ $examen->validite }}</td>
                                    <td data-label="@lang('trans.validity_evaluator')">{{ $examen->validite_evaluateur ?: '—' }}</td>
                                    <td data-label="@lang('trans.medical_fitness')">{{ $examen->aptitude }}</td>
                                    <td data-label="@lang('trans.avis')">
                                        @include('examens_medicaux.partials.badge-avis', ['examen' => $examen])
                                    </td>
                                    <td data-label="@lang('trans.validated')">
                                        @if ($examen->valider_sma)
                                            <span class="badge badge--success">@lang('trans.yes')</span>
                                        @else
                                            <span class="badge badge--warning">@lang('trans.a_traiter')</span>
                                        @endif
                                    </td>
                                    <td data-label="@lang('trans.period_for_execution')">
                                        @if ($examen->valider_examinateur && ! $examen->valider_evaluateur)
                                            @if ($daysRemaining > 0)
                                                <span class="badge badge--info">
                                                    @lang('trans.expires_in') {{ $daysRemaining }} @lang('trans.days')
                                                    ({{ $expiryDate->format('d/m/Y') }})
                                                </span>
                                            @elseif ($daysRemaining === 0)
                                                <span class="badge badge--warning">@lang('trans.expires_today')</span>
                                            @else
                                                <span class="badge badge--danger">
                                                    @lang('trans.expired') {{ abs($daysRemaining) }}
                                                    @lang('trans.days_ago')
                                                    ({{ $expiryDate->format('d/m/Y') }})
                                                </span>
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <div class="anac-actions justify-content-end">
                                            <a href="{{ route('sma.examen.show', $examen) }}"
                                                class="btn anac-action anac-action--blue anac-action--hint"
                                                aria-label="@lang('trans.view')">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                                <span>@lang('trans.view')</span>
                                            </a>

                                            @if ($examen->valider_evaluateur && ! $examen->valider_sma)
                                                <form action="{{ route('sma.valider_examen', $examen) }}" method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm(@json(__('trans.confirmer_validation_sma')))">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="btn anac-action anac-action--green anac-action--hint"
                                                        aria-label="@lang('trans.validate')">
                                                        <i class="fas fa-check-circle" aria-hidden="true"></i>
                                                        <span>@lang('trans.validate')</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if ($examen->valider_examinateur && ! $examen->valider_evaluateur)
                                                <form action="{{ route('sma.relaunch', $examen) }}" method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm(@json(__('trans.confirm_relaunch')))">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="btn anac-action anac-action--amber anac-action--hint"
                                                        aria-label="@lang('trans.relaunch')">
                                                        <i class="fas fa-redo" aria-hidden="true"></i>
                                                        <span>@lang('trans.relaunch')</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11">
                                        <div class="anac-empty">
                                            <i class="far fa-folder-open" aria-hidden="true"></i>
                                            <p class="mb-0">
                                                {{ $activeFilterCount > 0 ? __('trans.no_results') : __('trans.aucun_examen') }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($examens->hasPages())
                <div class="card-footer anac-pagination-bar">
                    {{ $examens->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-anac-filter-modal id="examensSmaFiltersModal" :action="route('sma.examens')" :q="$recherche" param="search"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('sma.examens')">
        <div class="form-group">
            <label for="filter_examen_statut">@lang('trans.filtre_statut_traitement')</label>
            <select name="statut" id="filter_examen_statut" class="custom-select">
                <option value="">@lang('trans.all')</option>
                <option value="a_valider" {{ request('statut') === 'a_valider' ? 'selected' : '' }}>
                    @lang('trans.rapports_a_valider')
                </option>
                <option value="valide" {{ request('statut') === 'valide' ? 'selected' : '' }}>
                    @lang('trans.rapports_valides')
                </option>
            </select>
        </div>

        <div class="form-group custom-control custom-checkbox mb-3">
            <input type="checkbox" class="custom-control-input" name="retard" id="filter_examen_retard"
                value="1" {{ request('retard') ? 'checked' : '' }}>
            <label class="custom-control-label" for="filter_examen_retard">@lang('trans.filtre_retard_15j')</label>
        </div>

        <div class="form-group mb-0">
            <label for="filter_examen_avis">@lang('trans.filtre_avis')</label>
            <select name="avis" id="filter_examen_avis" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach (\App\Services\RapportsTransmisService::APTITUDES as $aptitude)
                    <option value="{{ $aptitude }}" {{ request('avis') === $aptitude ? 'selected' : '' }}>
                        {{ $aptitude }}
                    </option>
                @endforeach
            </select>
        </div>

        <p class="text-muted small mb-1">@lang('trans.exam_date')</p>
        <div class="form-row mb-0">
            <div class="form-group col-md-6 mb-0">
                <label for="filter_examen_du">@lang('trans.date_debut')</label>
                <input type="date" name="du" id="filter_examen_du" class="form-control" value="{{ request('du') }}">
            </div>
            <div class="form-group col-md-6 mb-0">
                <label for="filter_examen_au">@lang('trans.date_fin')</label>
                <input type="date" name="au" id="filter_examen_au" class="form-control" value="{{ request('au') }}">
            </div>
        </div>
    </x-anac-filter-modal>
@endsection
