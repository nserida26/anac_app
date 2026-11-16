@extends('layouts.admin')

@section('title')
    @lang('trans.cards')
@endsection

@section('contentheader')
    @lang('trans.cards')
@endsection

@section('contentheaderlink')
    <a href="{{ route('cartes') }}"> @lang('trans.cards') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.cards')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('cartes')" :q="$recherche" :per-page="$perPage"
                            :active-filter-count="$activeFilterCount" filter-target="carteFiltersModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.card_number')</th>
                                        <th scope="col">@lang('trans.fl_name')</th>
                                        <th scope="col">@lang('trans.dob')</th>
                                        <th scope="col">@lang('trans.address')</th>
                                        <th scope="col">@lang('trans.nationality')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($cartes as $carte)
                                        <tr>
                                            <td><span class="anac-code">{{ $carte->numero_carte }}</span></td>
                                            <td>{{ $carte->np }}</td>
                                            <td>{{ optional($carte->date_naissance)->format('d/m/Y') ?? '—' }}</td>
                                            <td>{{ $carte->adresse ?? '—' }}</td>
                                            <td>{{ strtoupper((string) $carte->nationalite) }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    @if ($carte->demande)
                                                        <a href="{{ route('cartes.imprimer', $carte->demande->id) }}"
                                                            target="_blank" rel="noopener"
                                                            class="btn anac-action anac-action--grey anac-action--hint"
                                                            aria-label="@lang('trans.print')">
                                                            <i class="fas fa-print" aria-hidden="true"></i>
                                                            <span>@lang('trans.print')</span>
                                                        </a>
                                                    @endif

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteCarteModal" data-form="#deleteCarteForm"
                                                        data-detail="#deleteCarteDetail"
                                                        data-action="{{ route('cartes.supprimer', $carte) }}"
                                                        data-label="{{ $carte->numero_carte }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">
                                                <div class="anac-empty">
                                                    <i class="far fa-folder-open" aria-hidden="true"></i>
                                                    <p class="mb-0">@lang('trans.no_results')</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($cartes->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $cartes->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="carteFiltersModal" :action="route('cartes')" :q="$recherche" :per-page="$perPage"
        :per-page-options="$perPageOptions" :reset-url="route('cartes')">
        <div class="form-group">
            <label for="filter_carte_du">@lang('trans.from')</label>
            <input type="date" name="date_from" id="filter_carte_du" class="form-control" value="{{ $dateFrom }}">
        </div>

        <div class="form-group">
            <label for="filter_carte_au">@lang('trans.to')</label>
            <input type="date" name="date_to" id="filter_carte_au" class="form-control" value="{{ $dateTo }}">
        </div>
    </x-anac-filter-modal>

    <x-anac-delete-modal id="deleteCarteModal" form-id="deleteCarteForm" method="PATCH"
        :detail-label="__('trans.card_number')" />
@endsection
