@extends('layouts.admin')

@section('title')
    @lang('trans.training_center')
@endsection

@section('contentheader')
    @lang('trans.training_center')
@endsection

@section('contentheaderlink')
    <a href="{{ route('centre-formations.index') }}"> @lang('trans.training_center') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.training_center')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('centre-formations.index')" :q="$recherche"
                            :per-page="$perPage" :active-filter-count="$activeFilterCount"
                            filter-target="centreFormationFiltersModal" create-target="createCentreFormationModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.libelle')</th>
                                        <th scope="col">@lang('trans.type')</th>
                                        <th scope="col">@lang('trans.compte_utilisateur')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($centreFormations as $centreFormation)
                                        <tr>
                                            <td>{{ $centreFormation->libelle }}</td>
                                            <td>
                                                <span class="badge badge--neutral">{{ $centreFormation->type }}</span>
                                            </td>
                                            <td>{{ optional($centreFormation->user)->email ?? '—' }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('centre-formations.show', $centreFormation) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-centre-formation"
                                                        data-record="{{ json_encode([
                                                            'id' => $centreFormation->id,
                                                            'libelle' => $centreFormation->libelle,
                                                            'user_id' => $centreFormation->user_id,
                                                        ]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteCentreFormationModal"
                                                        data-form="#deleteCentreFormationForm"
                                                        data-detail="#deleteCentreFormationDetail"
                                                        data-action="{{ route('centre-formations.destroy', $centreFormation) }}"
                                                        data-label="{{ $centreFormation->libelle }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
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

                    @if ($centreFormations->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $centreFormations->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="centreFormationFiltersModal" :action="route('centre-formations.index')"
        :q="$recherche" :per-page="$perPage" :per-page-options="$perPageOptions"
        :reset-url="route('centre-formations.index')">
        <div class="form-group">
            <label for="filter_centre_formation_type">@lang('trans.type')</label>
            <select name="type" id="filter_centre_formation_type" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ([\App\Models\CentreFormation::TYPE_CENTRE, \App\Models\CentreFormation::TYPE_INSTRUCTEUR] as $type)
                    <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>
                        {{ $type }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-anac-filter-modal>

    <div class="modal fade" id="createCentreFormationModal" tabindex="-1" role="dialog"
        aria-labelledby="createCentreFormationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-school" aria-hidden="true"></i>
                        <span id="createCentreFormationModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createCentreFormationForm" method="POST" action="{{ route('centre-formations.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.centre-formations._champs', ['centreFormation' => null])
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

    <div class="modal fade" id="editCentreFormationModal" tabindex="-1" role="dialog"
        aria-labelledby="editCentreFormationModalLabel" aria-hidden="true"
        data-action-template="{{ route('centre-formations.update', ['centre_formation' => '__ID__']) }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editCentreFormationModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editCentreFormationForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.centre-formations._champs', ['centreFormation' => null])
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

    <x-anac-delete-modal id="deleteCentreFormationModal" form-id="deleteCentreFormationForm"
        :detail-label="__('trans.libelle')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editCentreFormationModal');
            var $formulaireEdition = $('#editCentreFormationForm');

            function ouvrirEdition(id) {
                $formulaireEdition.attr('action', $modaleEdition.attr('data-action-template').replace('__ID__', id));
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            $('.js-edit-centre-formation').on('click', function() {
                var donnees = JSON.parse($(this).attr('data-record') || '{}');

                $formulaireEdition.find('[name="libelle"]').val(donnees.libelle);
                $formulaireEdition.find('[name="user_id"]').val(donnees.user_id === null ? '' : donnees.user_id);

                ouvrirEdition(donnees.id);
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createCentreFormationModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
