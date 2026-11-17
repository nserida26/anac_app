{{-- resources/views/admin/licences/index.blade.php --}}
@extends('layouts.admin')
@section('title')
    @lang('trans.dashboard_admin')
@endsection
@section('contentheader')
    @lang('trans.dashboard_admin')
@endsection
@section('contentheaderlink')
    <a href="{{ route('licences') }}">
        @lang('trans.dashboard_admin') </a>
@endsection
@section('contentheaderactive')
    @lang('trans.dashboard_admin')
@endsection
@push('css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        .select2-container--open {
            z-index: 9999 !important;
        }
        .badge-expired { background-color: #dc3545; color: #fff; }
        .badge-expiring-soon { background-color: #ffc107; color: #1b2634; }
        .badge-valid { background-color: #28a745; color: #fff; }
        .badge-blocked { background-color: #6c757d; color: #fff; }
        .badge-current {
            background-color: #28a745;
            color: #fff;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: 5px;
        }
        /* Modale « Demandes de la licence » */
        .demandes-modal .modal-dialog.demandes-modal__dialog {
            width: 96vw;
            max-width: min(1680px, 96vw);
            margin: 1.25rem auto;
        }
        @media (max-width: 575.98px) {
            .demandes-modal .modal-dialog.demandes-modal__dialog {
                width: auto;
                max-width: calc(100vw - 1rem);
                margin: 0.5rem auto;
            }
        }
        .demandes-modal .modal-content {
            border: 0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(16, 40, 70, 0.18);
        }
        .demandes-modal .modal-header {
            align-items: flex-start;
            gap: 0.85rem;
            padding: 1.1rem 1.35rem;
            border-bottom: 1px solid var(--anac-gray-200, #e6e8ec);
        }
        .demandes-modal__icon {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #eef4fb;
            color: var(--anac-accent, #1f6fb2);
            font-size: 1.05rem;
        }
        .demandes-modal .modal-title {
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
            font-size: 1rem;
            line-height: 1.35;
        }
        .demandes-modal__subtitle {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--anac-gray-600, #6b7684);
        }
        .demandes-modal__subtitle i { color: var(--anac-gray-400, #9aa4b2); }
        .demandes-modal__dot { color: var(--anac-gray-400, #9aa4b2); }
        .demandes-modal__summary {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.9rem;
        }
        .demandes-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.7rem;
            border-radius: 999px;
            background: var(--anac-gray-100, #f4f6f9);
            color: var(--anac-gray-700, #3d4855);
            font-size: 0.8rem;
            font-weight: 600;
        }
        .demandes-chip i { color: var(--anac-gray-500, #7b8694); }
        .demandes-chip--success { background: #eaf7ef; color: #1e7e42; }
        .demandes-chip--success i { color: #28a745; }
        .demandes-modal__table-wrap {
            border: 1px solid var(--anac-gray-200, #e6e8ec);
            border-radius: 12px;
        }
        .demandes-table { margin-bottom: 0; min-width: 1280px; }
        .demandes-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--anac-gray-100, #f4f6f9);
            border-bottom: 1px solid var(--anac-gray-200, #e6e8ec);
            color: var(--anac-gray-600, #6b7684);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .demandes-table td {
            vertical-align: middle;
            font-size: 0.85rem;
            border-top: 1px solid var(--anac-gray-100, #f1f3f6);
        }
        .demandes-table tbody tr.is-current {
            background: #f4fbf6;
            box-shadow: inset 3px 0 0 #28a745;
        }
        .demandes-table .badge { font-size: 0.75rem; font-weight: 600; padding: 0.3rem 0.5rem; }
        .demandes-table .badge i { margin-right: 3px; }
        .demandes-legend {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 0.75rem 1.5rem;
            margin-top: 1rem;
            padding: 0.9rem 1rem;
            border-radius: 12px;
            background: var(--anac-gray-100, #f4f6f9);
        }
        .demandes-legend h6 {
            margin-bottom: 0.4rem;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--anac-gray-600, #6b7684);
        }
        .demandes-modal__hint {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            margin-right: auto;
            color: var(--anac-gray-600, #6b7684);
            font-size: 0.8rem;
        }
        /* Colonne regroupée « Type / Catégorie » : type en évidence, catégorie en pastille. */
        .anac-licence-kind {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem;
        }
        .anac-licence-kind__type { font-weight: 600; }
        .anac-licence-kind__category {
            display: inline-flex;
            align-items: center;
            padding: 0.1rem 0.45rem;
            border-radius: 999px;
            background: var(--anac-gray-100, #f4f6f9);
            color: var(--anac-gray-600, #6b7684);
            font-size: 0.72rem;
            font-weight: 600;
        }
        .tooltip-inner {
            max-width: 350px;
            text-align: left;
            background-color: #333;
            padding: 8px 12px;
            white-space: pre-line;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <x-anac-card-header :count="$licences->total()">
                        {{-- Recherche libre et filtres avancés : appliqués en base, ils
                             restent actifs à travers la pagination. --}}
                        <x-slot name="search">
                            <form method="GET" action="{{ route('licences') }}" class="form-inline mb-3">
                                <input type="text" name="q" value="{{ request('q') }}"
                                    class="form-control form-control-sm mr-2 mb-2"
                                    placeholder="@lang('trans.search')" aria-label="@lang('trans.search')">

                                <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                    <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                                </button>

                                <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                    data-target="#licenceFiltersModal">
                                    <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                    @if ($activeFilterCount > 0)
                                        <span class="badge ml-1">{{ $activeFilterCount }}</span>
                                    @endif
                                </button>

                                @if (request()->filled('q') || request()->filled('per_page') || $activeFilterCount > 0)
                                    <a href="{{ route('licences') }}" class="btn btn-sm btn-outline-secondary mb-2">
                                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                    </a>
                                @endif
                            </form>
                        </x-slot>

                        <x-slot name="actions">
                            <button type="button" class="btn btn-sm anac-btn anac-btn--ghost"
                                onclick="sendAllNotifications()">
                                <i class="fas fa-bell" aria-hidden="true"></i>
                                @lang('trans.send_all_notifications')
                            </button>
                        </x-slot>
                    </x-anac-card-header>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table anac-table anac-table--dir">
                                <thead>
                                    <tr>
                                        {{-- Type et catégorie regroupés dans une seule colonne, comme le « Flight Type » du DTA. --}}
                                        <th scope="col">@lang('trans.type') / @lang('trans.category')</th>
                                        <th scope="col">@lang('trans.license_number')</th>
                                        <th scope="col">@lang('trans.fl_name')</th>
                                        <th scope="col" class="col-secondary">@lang('trans.dob')</th>
                                        <th scope="col" class="col-secondary">@lang('trans.address')</th>
                                        <th scope="col" class="col-secondary">@lang('trans.nationality')</th>
                                        <th scope="col">@lang('trans.expiry_date')</th>
                                        <th scope="col">@lang('trans.status')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($licences as $licence)
                                        @php
                                            $expiryStatus = $licence->expiry_status;
                                            $badgeClass = match ($expiryStatus['key']) {
                                                'expired' => 'badge-expired',
                                                'expiring_soon' => 'badge-expiring-soon',
                                                'valid' => 'badge-valid',
                                                'blocked' => 'badge-blocked',
                                                default => 'badge--neutral',
                                            };
                                        @endphp
                                        <tr>
                                            <td data-label="@lang('trans.type') / @lang('trans.category')">
                                                <span class="anac-licence-kind">
                                                    @if ($licence->type_licence)
                                                        <span class="anac-licence-kind__type">{{ $licence->type_licence }}</span>
                                                    @else
                                                        <span class="text-muted">N/A</span>
                                                    @endif
                                                    @if ($licence->categorie_licence)
                                                        <span class="anac-licence-kind__category">{{ $licence->categorie_licence }}</span>
                                                    @endif
                                                </span>
                                            </td>
                                            <td data-label="@lang('trans.license_number')">
                                                <span class="anac-code">{{ $licence->numero_licence ?? 'N/A' }}</span>
                                            </td>
                                            <td data-label="@lang('trans.fl_name')">
                                                <i class="fas fa-user anac-cell-icon anac-cell-icon--applicant"
                                                    aria-hidden="true"></i>
                                                {{ $licence->np ?? 'N/A' }}
                                            </td>
                                            <td class="col-secondary" data-label="@lang('trans.dob')">
                                                {{ $licence->date_naissance ? $licence->date_naissance->format('d/m/Y') : 'N/A' }}
                                            </td>
                                            <td class="col-secondary" data-label="@lang('trans.address')">
                                                {{ $licence->adresse ?? 'N/A' }}
                                            </td>
                                            <td class="col-secondary" data-label="@lang('trans.nationality')">
                                                {{ $licence->nationalite ? strtoupper($licence->nationalite) : 'N/A' }}
                                            </td>
                                            <td data-label="@lang('trans.expiry_date')">
                                                <span
                                                    class="anac-date-chip {{ $licence->date_expiration && $licence->date_expiration->isPast() ? 'is-danger' : '' }}">
                                                    <i class="fas fa-calendar-check" aria-hidden="true"></i>
                                                    {{ $licence->date_expiration ? $licence->date_expiration->format('d/m/Y') : 'N/A' }}
                                                </span>
                                            </td>
                                            <td data-label="@lang('trans.status')">
                                                <span class="badge {{ $badgeClass }}">
                                                    @lang('trans.license_status.' . $expiryStatus['key'], $expiryStatus)
                                                </span>
                                            </td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <button type="button"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        data-toggle="modal"
                                                        data-target="#licenceDetailsModal{{ $licence->id }}"
                                                        aria-label="@lang('trans.action_hint_licence_details')">
                                                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                        <span>@lang('trans.action_hint_licence_details')</span>
                                                    </button>

                                                    <a href="{{ route('licences.show', $licence) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    @if ($licence->isNearingExpiry(15) && $licence->licence_valide)
                                                        <button type="button"
                                                            class="btn anac-action anac-action--green anac-action--hint"
                                                            onclick="sendNotification({{ $licence->id }}, '{{ $licence->numero_licence }}')"
                                                            aria-label="@lang('trans.notify')">
                                                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                                                            <span>@lang('trans.notify')</span>
                                                        </button>
                                                    @endif

                                                    <button type="button"
                                                        class="btn anac-action anac-action--grey anac-action--hint"
                                                        data-toggle="modal"
                                                        data-target="#demandesModal{{ $licence->id }}"
                                                        aria-label="@lang('trans.demandes')">
                                                        <i class="fas fa-list" aria-hidden="true"></i>
                                                        <span>@lang('trans.demandes')</span>
                                                    </button>

                                                    @if (!$licence->licence_valide)
                                                        <form action="{{ route('licences.valider', $licence) }}"
                                                            method="POST" class="d-inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                class="btn anac-action anac-action--green anac-action--hint"
                                                                onclick="return confirm('Confirmer la validation de la licence ?')"
                                                                aria-label="@lang('trans.validate')">
                                                                <i class="fas fa-check" aria-hidden="true"></i>
                                                                <span>@lang('trans.validate')</span>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($licence->licence_valide)
                                                        <form action="{{ route('licences.bloquer', $licence) }}"
                                                            method="POST" class="d-inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                class="btn anac-action anac-action--red anac-action--hint"
                                                                onclick="return confirm('Confirmer la révocation de la licence ?')"
                                                                aria-label="@lang('trans.revoke')">
                                                                <i class="fas fa-ban" aria-hidden="true"></i>
                                                                <span>@lang('trans.revoke')</span>
                                                            </button>
                                                        </form>

                                                        <a href="{{ route('licences.imprimer', $licence->demande->id) }}"
                                                            class="btn anac-action anac-action--grey anac-action--hint"
                                                            target="_blank" rel="noopener"
                                                            aria-label="@lang('trans.print')">
                                                            <i class="fas fa-print" aria-hidden="true"></i>
                                                            <span>@lang('trans.print')</span>
                                                        </a>

                                                        <a href="{{ route('authentifications.imprimer', $licence->demande->id) }}"
                                                            class="btn anac-action anac-action--blue anac-action--hint"
                                                            target="_blank" rel="noopener"
                                                            aria-label="@lang('trans.print_authentication')">
                                                            <i class="fas fa-id-card" aria-hidden="true"></i>
                                                            <span>@lang('trans.print_authentication')</span>
                                                        </a>
                                                    @endif

                                                    <form action="{{ route('licences.supprimer', $licence) }}"
                                                        method="POST" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                            class="btn anac-action anac-action--red anac-action--hint"
                                                            onclick="return confirm('Confirmer la suppression de la licence ?')"
                                                            aria-label="@lang('trans.delete')">
                                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                                            <span>@lang('trans.delete')</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9">
                                                <div class="anac-empty">
                                                    <i class="far fa-folder-open" aria-hidden="true"></i>
                                                    <p class="mb-1">
                                                        @lang(request()->filled('q') || $activeFilterCount > 0
                                                            ? 'trans.no_results'
                                                            : 'trans.no_data')
                                                    </p>
                                                    <p class="mb-0 text-muted">@lang('trans.no_data')</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($licences->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $licences->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modale des filtres : type, validité, période et pagination. --}}
    <div class="modal fade" id="licenceFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="licenceFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="licenceFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('licences') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="filter_type">@lang('trans.license_type')</label>
                                    <select name="type" id="filter_type" class="custom-select">
                                        <option value="all">@lang('trans.all_types')</option>
                                        @foreach ($licenseTypes as $type)
                                            <option value="{{ $type }}"
                                                {{ request('type') == $type ? 'selected' : '' }}>
                                                {{ $type }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="filter_status">@lang('trans.status')</label>
                                    <select name="status" id="filter_status" class="custom-select">
                                        <option value="">@lang('trans.all_status')</option>
                                        <option value="valid"
                                            {{ request('status') == 'valid' ? 'selected' : '' }}>
                                            @lang('trans.valid')
                                        </option>
                                        <option value="expiring_soon"
                                            {{ request('status') == 'expiring_soon' ? 'selected' : '' }}>
                                            @lang('trans.expiring_soon') (15 @lang('trans.days'))
                                        </option>
                                        <option value="expired"
                                            {{ request('status') == 'expired' ? 'selected' : '' }}>
                                            @lang('trans.expired')
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="filter_date_from">@lang('trans.expiry_date') —
                                        @lang('trans.from')</label>
                                    <input type="date" name="date_from" id="filter_date_from"
                                        class="form-control" value="{{ $dateFrom }}">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="filter_date_to">@lang('trans.expiry_date') —
                                        @lang('trans.to')</label>
                                    <input type="date" name="date_to" id="filter_date_to" class="form-control"
                                        value="{{ $dateTo }}">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="filter_per_page">@lang('trans.per_page')</label>
                                    <select name="per_page" id="filter_per_page" class="custom-select">
                                        @foreach ($perPageOptions as $option)
                                            <option value="{{ $option }}"
                                                {{ (int) $perPage === (int) $option ? 'selected' : '' }}>
                                                {{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('licences') }}" class="anac-btn anac-btn--ghost mr-auto">
                            <i class="fas fa-times"></i> @lang('trans.reset')
                        </a>
                        <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                            @lang('trans.close')
                        </button>
                        <button type="submit" class="anac-btn anac-btn--primary">
                            <i class="fas fa-check"></i> @lang('trans.apply')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<!-- Demandes Modals -->
@foreach ($licences as $licence)
    @php
        $demandes = $licence->demandeur ? $licence->demandeur->demandes : collect([]);
        $currentDemandeId = $licence->demande_id ?? ($licence->demande->id ?? null);
    @endphp

    <div class="modal fade demandes-modal" id="demandesModal{{ $licence->id }}" tabindex="-1" role="dialog"
        aria-labelledby="demandesModalLabel{{ $licence->id }}" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable demandes-modal__dialog" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <span class="demandes-modal__icon"><i class="fas fa-list-alt" aria-hidden="true"></i></span>
                    <div class="modal-title" id="demandesModalLabel{{ $licence->id }}">
                        <span>
                            @lang('trans.demands_for_license')
                            <strong class="anac-modal__code">{{ $licence->numero_licence }}</strong>
                        </span>
                        <span class="demandes-modal__subtitle">
                            <i class="fas fa-user" aria-hidden="true"></i>
                            {{ optional($licence->demandeur)->np ?? '—' }}
                            @if ($licence->type_licence)
                                <span class="demandes-modal__dot">&bull;</span>
                                <i class="fas fa-id-card" aria-hidden="true"></i>
                                {{ $licence->type_licence }}
                            @endif
                        </span>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    @if ($demandes->count() > 0)
                        <div class="demandes-modal__summary">
                            <span class="demandes-chip">
                                <i class="fas fa-folder-open" aria-hidden="true"></i>
                                @lang('trans.total_demands')
                                <strong>{{ $demandes->count() }}</strong>
                            </span>
                            @if ($currentDemandeId)
                                <span class="demandes-chip demandes-chip--success">
                                    <i class="fas fa-check-circle" aria-hidden="true"></i>
                                    @lang('trans.current_demand_highlighted')
                                </span>
                            @endif
                        </div>

                        <div class="table-responsive demandes-modal__table-wrap">
                            <table class="table demandes-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>@lang('trans.code')</th>
                                        <th>@lang('trans.demand_type')</th>
                                        <th>@lang('trans.date_demande')</th>
                                        <th>@lang('trans.status')</th>
                                        <th>@lang('trans.license_type')</th>
                                        <th>@lang('trans.medical_validity')</th>
                                        <th>@lang('trans.competences_validity')</th>
                                        <th class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($demandes as $index => $demande)
                                        @php
                                            $isCurrentDemande = ($demande->id == $currentDemandeId);
                                            $etatDemande = $demande->etat_workflow;
                                            
                                            // Calcul de la validit� m�dicale
                                            $medicalStatus = [
                                                'status' => 'none',
                                                'label' => __('trans.no_medical_exam'),
                                                'class' => 'badge-secondary',
                                                'days_left' => null,
                                                'is_expired' => false
                                            ];
                                            
                                            $latestMedical = $demande->medicalExaminations()
                                                ->orderBy('date_examen', 'desc')
                                                ->first();
                                                
                                            if ($latestMedical) {
                                                $examDate = \Carbon\Carbon::parse($latestMedical->date_examen);
                                                $validityMonths = $latestMedical->validite ?? 2; // d�faut 2 mois
                                                $expiryDate = $examDate->copy()->addMonths($validityMonths);
                                                $now = \Carbon\Carbon::now();
                                                $daysLeft = $now->diffInDays($expiryDate, false);
                                                
                                                if ($daysLeft < 0) {
                                                    $medicalStatus = [
                                                        'status' => 'expired',
                                                        'label' => __('trans.expired_since', ['days' => abs($daysLeft)]),
                                                        'class' => 'badge-danger',
                                                        'days_left' => $daysLeft,
                                                        'is_expired' => true,
                                                        'expiry_date' => $expiryDate->format('d/m/Y')
                                                    ];
                                                } elseif ($daysLeft <= 30) {
                                                    $medicalStatus = [
                                                        'status' => 'expiring_soon',
                                                        'label' => __('trans.expires_in_days', ['days' => $daysLeft]),
                                                        'class' => 'badge-warning',
                                                        'days_left' => $daysLeft,
                                                        'is_expired' => false,
                                                        'expiry_date' => $expiryDate->format('d/m/Y')
                                                    ];
                                                } else {
                                                    $medicalStatus = [
                                                        'status' => 'valid',
                                                        'label' => __('trans.valid_for_days', ['days' => $daysLeft]),
                                                        'class' => 'badge-success',
                                                        'days_left' => $daysLeft,
                                                        'is_expired' => false,
                                                        'expiry_date' => $expiryDate->format('d/m/Y')
                                                    ];
                                                }
                                            }
                                            
                                            // Calcul de la validit� des comp�tences
                                            $competenceStatus = [
                                                'status' => 'none',
                                                'label' => __('trans.no_competence'),
                                                'class' => 'badge-secondary',
                                                'expired_count' => 0,
                                                'expiring_soon_count' => 0,
                                                'valid_count' => 0,
                                                'total_count' => 0,
                                                'details' => []
                                            ];
                                            
                                            $competences = $demande->competences()
                                                ->orderBy('date', 'desc')
                                                ->get();
                                                
                                            if ($competences->count() > 0) {
                                                $competenceStatus['total_count'] = $competences->count();
                                                $now = \Carbon\Carbon::now();
                                                
                                                foreach ($competences as $competence) {
                                                    $compDate = \Carbon\Carbon::parse($competence->date);
                                                    $validityMonths = $competence->validite ?? 2; // d�faut 2 mois
                                                    $expiryDate = $compDate->copy()->addMonths($validityMonths);
                                                    $daysLeft = $now->diffInDays($expiryDate, false);
                                                    
                                                    $detail = [
                                                        'type' => $competence->type,
                                                        'date' => $compDate->format('d/m/Y'),
                                                        'validity_months' => $validityMonths,
                                                        'expiry_date' => $expiryDate->format('d/m/Y'),
                                                        'days_left' => $daysLeft,
                                                        'is_expired' => $daysLeft < 0,
                                                        'is_expiring_soon' => $daysLeft >= 0 && $daysLeft <= 60
                                                    ];
                                                    
                                                    if ($daysLeft < 0) {
                                                        $competenceStatus['expired_count']++;
                                                        $detail['status'] = 'expired';
                                                    } elseif ($daysLeft <= 60) {
                                                        $competenceStatus['expiring_soon_count']++;
                                                        $detail['status'] = 'expiring_soon';
                                                    } else {
                                                        $competenceStatus['valid_count']++;
                                                        $detail['status'] = 'valid';
                                                    }
                                                    
                                                    $competenceStatus['details'][] = $detail;
                                                }
                                                
                                                // D�terminer le statut global
                                                if ($competenceStatus['expired_count'] > 0) {
                                                    $competenceStatus['status'] = 'expired';
                                                    $competenceStatus['label'] = __('trans.competence_expired_count', ['count' => $competenceStatus['expired_count']]);
                                                    $competenceStatus['class'] = 'badge-danger';
                                                } elseif ($competenceStatus['expiring_soon_count'] > 0) {
                                                    $competenceStatus['status'] = 'expiring_soon';
                                                    $competenceStatus['label'] = __('trans.competence_expiring_count', ['count' => $competenceStatus['expiring_soon_count']]);
                                                    $competenceStatus['class'] = 'badge-warning';
                                                } else {
                                                    $competenceStatus['status'] = 'valid';
                                                    $competenceStatus['label'] = __('trans.all_competences_valid');
                                                    $competenceStatus['class'] = 'badge-success';
                                                }
                                            }
                                        @endphp
                                        <tr class="{{ $isCurrentDemande ? 'is-current' : '' }}">
                                            <td class="text-muted">{{ $index + 1 }}</td>
                                            <td>
                                                <span class="anac-code">#{{ $demande->code }}</span>
                                                @if ($isCurrentDemande)
                                                    <span class="badge badge-success ml-1">@lang('trans.current')</span>
                                                @endif
                                            </td>
                                            <td>{{ LaravelLocalization::getCurrentLocale() == 'fr' ? optional($demande->typeDemande)->nom_fr : optional($demande->typeDemande)->nom_en }}</td>
                                            <td class="text-nowrap">
                                                {{ $demande->created_at ? date('d/m/Y H:i', strtotime($demande->created_at)) : '-' }}
                                            </td>
                                            <td>
                                                @php
                                                    $badgeClass = match ($etatDemande) {
                                                        'submitted' => 'badge-submitted',
                                                        'under_review' => 'badge-under_review',
                                                        'service_approved' => 'badge-service_approved',
                                                        'paid' => 'badge-paid',
                                                        'payment_confirmed' => 'badge-payment_confirmed',
                                                        'rejected' => 'badge-rejected',
                                                        'printed' => 'badge-printed',
                                                        default => 'badge-secondary',
                                                    };
                                                @endphp
                                                @if ($etatDemande)
                                                    <span class="badge {{ $badgeClass }}">
                                                        @lang('trans.workflow_status_' . $etatDemande)
                                                    </span>
                                                @else
                                                    <span class="badge badge-secondary" title="@lang('trans.not_available')">&mdash;</span>
                                                @endif
                                            </td>
                                            <td>{{ LaravelLocalization::getCurrentLocale() == 'fr' ? optional($demande->typeLicence)->fr : optional($demande->typeLicence)->en }}</td>
                                            <td>
                                                @if ($latestMedical)
                                                    <span class="badge {{ $medicalStatus['class'] }}"
                                                        data-toggle="tooltip"
                                                        title="{{ __('trans.exam_date') }}: {{ \Carbon\Carbon::parse($latestMedical->date_examen)->format('d/m/Y') }} | {{ __('trans.validity') }}: {{ $latestMedical->validite ?? 2 }} {{ __('trans.months') }} | {{ __('trans.expiry_date') }}: {{ $medicalStatus['expiry_date'] }}">
                                                        @if ($medicalStatus['status'] == 'expired')
                                                            <i class="fas fa-times-circle" aria-hidden="true"></i>
                                                        @elseif ($medicalStatus['status'] == 'expiring_soon')
                                                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                                                        @else
                                                            <i class="fas fa-check-circle" aria-hidden="true"></i>
                                                        @endif
                                                        {{ $medicalStatus['label'] }}
                                                    </span>
                                                @else
                                                    <span class="badge {{ $medicalStatus['class'] }}">
                                                        <i class="fas fa-minus-circle" aria-hidden="true"></i>
                                                        {{ $medicalStatus['label'] }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($competenceStatus['total_count'] > 0)
                                                    <span class="badge {{ $competenceStatus['class'] }}"
                                                        data-toggle="tooltip" data-html="true"
                                                        title="@foreach ($competenceStatus['details'] as $detail){{ $detail['type'] }}: {{ $detail['date'] }} ({{ $detail['validity_months'] }} mois) - @if ($detail['is_expired'])Expiré depuis {{ abs($detail['days_left']) }}j @else Expire le {{ $detail['expiry_date'] }}@endif&#10;@endforeach">
                                                        @if ($competenceStatus['status'] == 'expired')
                                                            <i class="fas fa-times-circle" aria-hidden="true"></i>
                                                        @elseif ($competenceStatus['status'] == 'expiring_soon')
                                                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                                                        @else
                                                            <i class="fas fa-check-circle" aria-hidden="true"></i>
                                                        @endif
                                                        {{ $competenceStatus['label'] }}
                                                        <small class="text-muted">({{ $competenceStatus['total_count'] }})</small>
                                                    </span>
                                                @else
                                                    <span class="badge {{ $competenceStatus['class'] }}">
                                                        <i class="fas fa-minus-circle" aria-hidden="true"></i>
                                                        {{ $competenceStatus['label'] }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('demandes.show', $demande->id) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        target="_blank" data-toggle="tooltip"
                                                        title="@lang('trans.view_demand')"
                                                        aria-label="@lang('trans.view_demand')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view_demand')</span>
                                                    </a>
                                                    @if ($demande->licence)
                                                        <a href="{{ route('licences.show', $demande->licence->id) }}"
                                                            class="btn anac-action anac-action--green anac-action--hint"
                                                            target="_blank" data-toggle="tooltip"
                                                            title="@lang('trans.view_license')"
                                                            aria-label="@lang('trans.view_license')">
                                                            <i class="fas fa-id-card" aria-hidden="true"></i>
                                                            <span>@lang('trans.view_license')</span>
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="demandes-legend">
                            <div>
                                <h6>@lang('trans.medical_validity_legend')</h6>
                                <span class="badge badge-success mr-2"><i class="fas fa-check-circle" aria-hidden="true"></i> @lang('trans.valid')</span>
                                <span class="badge badge-warning mr-2"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> @lang('trans.expires_in_30_days')</span>
                                <span class="badge badge-danger mr-2"><i class="fas fa-times-circle" aria-hidden="true"></i> @lang('trans.expired')</span>
                                <span class="badge badge-secondary"><i class="fas fa-minus-circle" aria-hidden="true"></i> @lang('trans.not_available')</span>
                            </div>
                            <div>
                                <h6>@lang('trans.competence_validity_legend')</h6>
                                <span class="badge badge-success mr-2"><i class="fas fa-check-circle" aria-hidden="true"></i> @lang('trans.all_valid')</span>
                                <span class="badge badge-warning mr-2"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> @lang('trans.some_expiring')</span>
                                <span class="badge badge-danger mr-2"><i class="fas fa-times-circle" aria-hidden="true"></i> @lang('trans.some_expired')</span>
                                <span class="badge badge-secondary"><i class="fas fa-minus-circle" aria-hidden="true"></i> @lang('trans.none')</span>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                            @lang('trans.no_demands_found')
                        </div>
                    @endif
                </div>

                <div class="modal-footer">
                    <span class="demandes-modal__hint">
                        <i class="fas fa-circle text-success" aria-hidden="true"></i>
                        @lang('trans.current_demand')
                    </span>
                    <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.close')
                    </button>
                </div>
            </div>
        </div>
    </div>

    @include('admin.licences.partials.details-modal', ['licence' => $licence])
@endforeach



@endsection

@push('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
@endpush

@push('custom')
    <script>
        $(document).ready(function() {
            // Infobulles des validités médicales et des compétences (modales de demandes).
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                html: true
            });
        });

        function sendNotification(licenceId, licenceNumber) {
            if (confirm('@lang('trans.confirm_send_notification') ' + licenceNumber + '?')) {
                $.ajax({
                    url: '{{ route("licences.send-notification", ":id") }}'.replace(':id', licenceId),
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        alert('@lang('trans.notification_sent_successfully')');
                    },
                    error: function() {
                        alert('@lang('trans.error_sending_notification')');
                    }
                });
            }
        }

        function sendAllNotifications() {
            if (confirm('@lang('trans.confirm_send_all_notifications')')) {
                window.location.href = '{{ route("licences.send-all-notifications") }}';
            }
        }
    </script>
@endpush
