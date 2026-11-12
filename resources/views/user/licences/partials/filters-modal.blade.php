{{-- Modal des filtres avancés des demandes de licence (vue hôte : $route, référentiels, options). --}}
@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush

@php
    $currentLocale = LaravelLocalization::getCurrentLocale();
    $selectedTypes = array_map('intval', (array) request('type', []));
    $selectedLicenceTypes = array_map('intval', (array) request('licence_type', []));
    $selectedStatuses = (array) request('status', []);
    $currentPerPage = (int) request('per_page', $perPageDefault);
@endphp

<div class="modal fade" id="filtersModal" tabindex="-1" role="dialog" aria-labelledby="filtersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-filter"></i>
                    <span id="filtersModalLabel">@lang('trans.filters')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form method="GET" action="{{ route($route) }}">
                {{-- La recherche courante ne doit pas être perdue. --}}
                <input type="hidden" name="q" value="{{ request('q') }}">

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="filter_type">@lang('trans.type_application')</label>
                                <select name="type[]" id="filter_type" class="form-control select2-filter" multiple>
                                    @foreach ($type_demandes as $type)
                                        <option value="{{ $type->id }}"
                                            {{ in_array((int) $type->id, $selectedTypes, true) ? 'selected' : '' }}>
                                            {{ $currentLocale === 'fr' ? $type->nom_fr : $type->nom_en }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="filter_licence_type">@lang('trans.type_license')</label>
                                <select name="licence_type[]" id="filter_licence_type" class="form-control select2-filter" multiple>
                                    @foreach ($type_licences as $typeLicence)
                                        <option value="{{ $typeLicence->id }}"
                                            {{ in_array((int) $typeLicence->id, $selectedLicenceTypes, true) ? 'selected' : '' }}>
                                            {{ $typeLicence->nom }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="filter_status">@lang('trans.status')</label>
                                <select name="status[]" id="filter_status" class="form-control select2-filter" multiple>
                                    @foreach ($filterStatuses as $filterStatus)
                                        <option value="{{ $filterStatus['value'] }}"
                                            {{ in_array($filterStatus['value'], $selectedStatuses, true) ? 'selected' : '' }}>
                                            {{ $filterStatus['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="filter_from">@lang('trans.start_date')</label>
                                <input type="date" name="from" id="filter_from" class="form-control"
                                       value="{{ request('from') }}">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="filter_to">@lang('trans.end_date')</label>
                                <input type="date" name="to" id="filter_to" class="form-control"
                                       value="{{ request('to') }}">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="per_page">@lang('trans.per_page')</label>
                                <select name="per_page" id="per_page" class="custom-select">
                                    @foreach ($perPageOptions as $perPageOption)
                                        <option value="{{ $perPageOption }}"
                                            {{ $currentPerPage === $perPageOption ? 'selected' : '' }}>
                                            {{ $perPageOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <a href="{{ route($route) }}" class="anac-btn anac-btn--ghost mr-auto">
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
