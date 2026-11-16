@extends('layouts.admin')

@section('title')
    @lang('trans.simulators')
@endsection

@section('contentheader')
    @lang('trans.simulators')
@endsection

@section('contentheaderlink')
    <a href="{{ route('simulateurs.index') }}"> @lang('trans.simulators') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.simulators')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('simulateurs.index')" :q="$recherche"
                            :per-page="$perPage" :active-filter-count="$activeFilterCount"
                            filter-target="simulateurFiltersModal" create-target="createSimulateurModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.libelle')</th>
                                        <th scope="col">@lang('trans.type-airplanes')</th>
                                        <th scope="col">@lang('trans.compagny')</th>
                                        <th scope="col">@lang('trans.expiry_date')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($simulateurs as $simulateur)
                                        <tr>
                                            <td>{{ $simulateur->libelle }}</td>
                                            <td>{{ optional($simulateur->typeAvion)->code ?? '—' }}</td>
                                            <td>{{ $simulateur->compagnie }}</td>
                                            <td>{{ optional($simulateur->date_expiration)->format('d/m/Y') ?? '—' }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('simulateurs.show', $simulateur) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-simulateur"
                                                        data-record="{{ json_encode([
                                                            'id' => $simulateur->id,
                                                            'libelle' => $simulateur->libelle,
                                                            'type_avion_id' => $simulateur->type_avion_id,
                                                            'compagnie' => $simulateur->compagnie,
                                                            'date_delivrance_initiale' => optional($simulateur->date_delivrance_initiale)->format('Y-m-d'),
                                                            'date_renouvellement' => optional($simulateur->date_renouvellement)->format('Y-m-d'),
                                                            'date_expiration' => optional($simulateur->date_expiration)->format('Y-m-d'),
                                                            'centres' => $simulateur->centres->pluck('id')->all(),
                                                        ]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteSimulateurModal"
                                                        data-form="#deleteSimulateurForm"
                                                        data-detail="#deleteSimulateurDetail"
                                                        data-action="{{ route('simulateurs.destroy', $simulateur) }}"
                                                        data-label="{{ $simulateur->libelle }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5">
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

                    @if ($simulateurs->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $simulateurs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="simulateurFiltersModal" :action="route('simulateurs.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('simulateurs.index')">
        <div class="form-group">
            <label for="filter_simulateur_type_avion">@lang('trans.type-airplanes')</label>
            <select name="type_avion" id="filter_simulateur_type_avion" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ($typeAvions as $typeAvion)
                    <option value="{{ $typeAvion->id }}"
                        {{ (string) request('type_avion') === (string) $typeAvion->id ? 'selected' : '' }}>
                        {{ $typeAvion->code }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="filter_simulateur_compagnie">@lang('trans.compagny')</label>
            <select name="compagnie" id="filter_simulateur_compagnie" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ($compagnies as $compagnie)
                    <option value="{{ $compagnie }}" {{ request('compagnie') === $compagnie ? 'selected' : '' }}>
                        {{ $compagnie }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-anac-filter-modal>

    <div class="modal fade" id="createSimulateurModal" tabindex="-1" role="dialog"
        aria-labelledby="createSimulateurModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plane-departure" aria-hidden="true"></i>
                        <span id="createSimulateurModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createSimulateurForm" method="POST" action="{{ route('simulateurs.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.simulateurs._champs', ['simulateur' => null])
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editSimulateurModal" tabindex="-1" role="dialog"
        aria-labelledby="editSimulateurModalLabel" aria-hidden="true"
        data-action-template="{{ route('simulateurs.update', ['simulateur' => '__ID__']) }}">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editSimulateurModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editSimulateurForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.simulateurs._champs', ['simulateur' => null])
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.update')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-anac-delete-modal id="deleteSimulateurModal" form-id="deleteSimulateurForm"
        :detail-label="__('trans.libelle')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editSimulateurModal');
            var $formulaireEdition = $('#editSimulateurForm');
            var champsEdition = ['libelle', 'type_avion_id', 'compagnie', 'date_delivrance_initiale',
                'date_renouvellement', 'date_expiration'
            ];

            function ouvrirEdition(id) {
                $formulaireEdition.attr('action', $modaleEdition.attr('data-action-template').replace('__ID__', id));
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            $('.js-edit-simulateur').on('click', function() {
                var donnees = JSON.parse($(this).attr('data-record') || '{}');

                champsEdition.forEach(function(champ) {
                    $formulaireEdition.find('[name="' + champ + '"]').val(
                        donnees[champ] === null ? '' : donnees[champ]
                    );
                });

                $formulaireEdition.find('[name="centre_formation_id[]"]').val(donnees.centres || []);

                ouvrirEdition(donnees.id);
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createSimulateurModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
