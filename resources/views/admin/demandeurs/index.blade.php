@extends('layouts.admin')

@section('title')
    @lang('trans.applicants')
@endsection

@section('contentheader')
    @lang('trans.applicants')
@endsection

@section('contentheaderlink')
    <a href="{{ route('demandeurs') }}"> @lang('trans.applicants') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.applicants')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtre à gauche. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('demandeurs') }}" class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="@lang('trans.search')"
                                aria-label="@lang('trans.search')">

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> @lang('trans.search')
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#demandeurFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filter')
                                @if (request()->filled('nationalite'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('nationalite'))
                                <a href="{{ route('demandeurs') }}" class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                                </a>
                            @endif
                        </form>

                        <span class="text-muted small mb-2">
                            {{ $demandeurs->total() }} @lang('trans.applicants')
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 48px;">@lang('trans.photo')</th>
                                    <th scope="col">@lang('trans.fl_name')</th>
                                    <th scope="col">@lang('trans.dob')</th>
                                    <th scope="col">@lang('trans.address')</th>
                                    <th scope="col">@lang('trans.nationality')</th>
                                    <th scope="col" class="text-right">@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($demandeurs as $demandeur)
                                    <tr>
                                        <td>
                                            @if (!empty($demandeur->photo))
                                                <img src="{{ asset('/uploads/' . $demandeur->photo) }}" width="36"
                                                    height="36" class="img-cover rounded" alt="">
                                            @else
                                                <span class="text-muted"><i class="fas fa-user-circle fa-lg"
                                                        aria-hidden="true"></i></span>
                                            @endif
                                        </td>
                                        <td><span class="anac-code">{{ $demandeur->np ?? '—' }}</span></td>
                                        <td>
                                            {{ !empty($demandeur->date_naissance) ? date('d/m/Y', strtotime($demandeur->date_naissance)) : '—' }}
                                        </td>
                                        <td>{{ $demandeur->adresse ?? '—' }}</td>
                                        <td>{{ $demandeur->nationalite ? strtoupper($demandeur->nationalite) : '—' }}</td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--grey js-view-record"
                                                    data-np="{{ $demandeur->np }}"
                                                    data-email="{{ optional($demandeur->user)->email }}"
                                                    data-naissance="{{ !empty($demandeur->date_naissance) ? date('d/m/Y', strtotime($demandeur->date_naissance)) : '' }}"
                                                    data-lieu="{{ $demandeur->lieu_naissance }}"
                                                    data-adresse="{{ $demandeur->adresse }}"
                                                    data-nationalite="{{ $demandeur->nationalite }}"
                                                    data-employeur="{{ optional($demandeur->compagnie)->nom_entreprise }}"
                                                    data-toggle="tooltip" title="@lang('trans.view')"
                                                    aria-label="@lang('trans.view')">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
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

                @if ($demandeurs->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $demandeurs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modale des filtres : nationalité déclarée. --}}
    <div class="modal fade" id="demandeurFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="demandeurFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="demandeurFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> @lang('trans.filters')
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('demandeurs') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label for="filter_nationalite">@lang('trans.nationality')</label>
                            <select name="nationalite" id="filter_nationalite" class="form-control">
                                <option value="">@lang('trans.all')</option>
                                @foreach ($nationalites as $option)
                                    <option value="{{ $option }}"
                                        {{ request('nationalite') === $option ? 'selected' : '' }}>
                                        {{ strtoupper($option) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('demandeurs') }}" class="btn btn-outline-secondary mr-auto">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                        </a>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            @lang('trans.close')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> @lang('trans.apply')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Consultation d'un demandeur (remplace la page show). --}}
    <div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="viewRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewRecordModalLabel">
                        <i class="fas fa-id-card" aria-hidden="true"></i> @lang('trans.profile') :
                        <span class="anac-modal__code" id="view_np"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="anac-detail-list">
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-envelope" aria-hidden="true"></i> @lang('trans.email')</span>
                            <span class="anac-detail-value" id="view_email"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-calendar" aria-hidden="true"></i> @lang('trans.dob')</span>
                            <span class="anac-detail-value" id="view_naissance"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> @lang('trans.lieu_naissance')</span>
                            <span class="anac-detail-value" id="view_lieu"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-home" aria-hidden="true"></i> @lang('trans.address')</span>
                            <span class="anac-detail-value" id="view_adresse"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-flag" aria-hidden="true"></i> @lang('trans.nationality')</span>
                            <span class="anac-detail-value" id="view_nationalite"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-building" aria-hidden="true"></i> @lang('trans.compagny')</span>
                            <span class="anac-detail-value" id="view_employeur"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        @lang('trans.close')
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('custom')
    <script>
        $(function() {
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });

            $('.js-view-record').on('click', function() {
                var $el = $(this);
                var empty = '—';

                $('#view_np').text($el.attr('data-np') || empty);
                $('#view_email').text($el.attr('data-email') || empty);
                $('#view_naissance').text($el.attr('data-naissance') || empty);
                $('#view_lieu').text($el.attr('data-lieu') || empty);
                $('#view_adresse').text($el.attr('data-adresse') || empty);
                $('#view_nationalite').text(($el.attr('data-nationalite') || '').toUpperCase() || empty);
                $('#view_employeur').text($el.attr('data-employeur') || empty);

                $('#viewRecordModal').modal('show');
            });
        });
    </script>
@endpush
