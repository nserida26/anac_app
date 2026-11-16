@extends('layouts.admin')

@section('title')
    @lang('trans.medical_examiners')
@endsection

@section('contentheader')
    @lang('trans.medical_examiners')
@endsection

@section('contentheaderlink')
    <a href="{{ route('examinateurs.index') }}"> @lang('trans.medical_examiners') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.medical_examiners')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('examinateurs.index')" :q="$recherche"
                            :per-page="$perPage" :active-filter-count="$activeFilterCount"
                            filter-target="examinateurFiltersModal" create-target="createExaminateurModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.fl_name')</th>
                                        <th scope="col">@lang('trans.compte_utilisateur')</th>
                                        <th scope="col">@lang('trans.medical_expertise_centre')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($examinateurs as $examinateur)
                                        <tr>
                                            <td>{{ $examinateur->np }}</td>
                                            <td>{{ optional($examinateur->user)->email ?? '—' }}</td>
                                            <td>{{ optional($examinateur->centreMedical)->libelle ?? '—' }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('examinateurs.show', $examinateur) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-examinateur"
                                                        data-record="{{ json_encode([
                                                            'id' => $examinateur->id,
                                                            'np' => $examinateur->np,
                                                            'user_id' => $examinateur->user_id,
                                                            'centre_medical_id' => $examinateur->centre_medical_id,
                                                        ]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteExaminateurModal"
                                                        data-form="#deleteExaminateurForm"
                                                        data-detail="#deleteExaminateurDetail"
                                                        data-action="{{ route('examinateurs.destroy', $examinateur) }}"
                                                        data-label="{{ $examinateur->np }}"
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

                    @if ($examinateurs->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $examinateurs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="examinateurFiltersModal" :action="route('examinateurs.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('examinateurs.index')">
        <div class="form-group">
            <label for="filter_examinateur_centre">@lang('trans.medical_expertise_centre')</label>
            <select name="centre_medical" id="filter_examinateur_centre" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ($centres as $centreId => $centreLibelle)
                    <option value="{{ $centreId }}"
                        {{ (string) request('centre_medical') === (string) $centreId ? 'selected' : '' }}>
                        {{ $centreLibelle }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-anac-filter-modal>

    <div class="modal fade" id="createExaminateurModal" tabindex="-1" role="dialog"
        aria-labelledby="createExaminateurModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-md" aria-hidden="true"></i>
                        <span id="createExaminateurModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createExaminateurForm" method="POST" action="{{ route('examinateurs.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.examinateurs._champs', ['examinateur' => null])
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

    <div class="modal fade" id="editExaminateurModal" tabindex="-1" role="dialog"
        aria-labelledby="editExaminateurModalLabel" aria-hidden="true"
        data-action-template="{{ route('examinateurs.update', ['examinateur' => '__ID__']) }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editExaminateurModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editExaminateurForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.examinateurs._champs', ['examinateur' => null])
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

    <x-anac-delete-modal id="deleteExaminateurModal" form-id="deleteExaminateurForm"
        :detail-label="__('trans.fl_name')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editExaminateurModal');
            var $formulaireEdition = $('#editExaminateurForm');

            function ouvrirEdition(id) {
                $formulaireEdition.attr('action', $modaleEdition.attr('data-action-template').replace('__ID__', id));
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            $('.js-edit-examinateur').on('click', function() {
                var donnees = JSON.parse($(this).attr('data-record') || '{}');

                $formulaireEdition.find('[name="np"]').val(donnees.np);
                $formulaireEdition.find('[name="user_id"]').val(donnees.user_id === null ? '' : donnees.user_id);
                $formulaireEdition.find('[name="centre_medical_id"]').val(
                    donnees.centre_medical_id === null ? '' : donnees.centre_medical_id
                );

                ouvrirEdition(donnees.id);
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createExaminateurModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
