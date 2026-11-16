@extends('layouts.admin')

@section('title')
    @lang('trans.evaluators')
@endsection

@section('contentheader')
    @lang('trans.evaluators')
@endsection

@section('contentheaderlink')
    <a href="{{ route('evaluateurs.index') }}"> @lang('trans.evaluators') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.evaluators')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('evaluateurs.index')" :q="$recherche"
                            :per-page="$perPage" filter-target="evaluateurFiltersModal"
                            create-target="createEvaluateurModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.fl_name')</th>
                                        <th scope="col">@lang('trans.compte_utilisateur')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($evaluateurs as $evaluateur)
                                        <tr>
                                            <td>{{ $evaluateur->np }}</td>
                                            <td>{{ optional($evaluateur->user)->email ?? '—' }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('evaluateurs.show', $evaluateur) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-evaluateur"
                                                        data-record="{{ json_encode([
                                                            'id' => $evaluateur->id,
                                                            'np' => $evaluateur->np,
                                                            'user_id' => $evaluateur->user_id,
                                                        ]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteEvaluateurModal"
                                                        data-form="#deleteEvaluateurForm"
                                                        data-detail="#deleteEvaluateurDetail"
                                                        data-action="{{ route('evaluateurs.destroy', $evaluateur) }}"
                                                        data-label="{{ $evaluateur->np }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">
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

                    @if ($evaluateurs->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $evaluateurs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="evaluateurFiltersModal" :action="route('evaluateurs.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('evaluateurs.index')" />

    <div class="modal fade" id="createEvaluateurModal" tabindex="-1" role="dialog"
        aria-labelledby="createEvaluateurModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-check" aria-hidden="true"></i>
                        <span id="createEvaluateurModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createEvaluateurForm" method="POST" action="{{ route('evaluateurs.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.evaluateurs._champs', ['evaluateur' => null])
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

    <div class="modal fade" id="editEvaluateurModal" tabindex="-1" role="dialog"
        aria-labelledby="editEvaluateurModalLabel" aria-hidden="true"
        data-action-template="{{ route('evaluateurs.update', ['evaluateur' => '__ID__']) }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editEvaluateurModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editEvaluateurForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.evaluateurs._champs', ['evaluateur' => null])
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

    <x-anac-delete-modal id="deleteEvaluateurModal" form-id="deleteEvaluateurForm"
        :detail-label="__('trans.fl_name')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editEvaluateurModal');
            var $formulaireEdition = $('#editEvaluateurForm');

            function ouvrirEdition(id) {
                $formulaireEdition.attr('action', $modaleEdition.attr('data-action-template').replace('__ID__', id));
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            $('.js-edit-evaluateur').on('click', function() {
                var donnees = JSON.parse($(this).attr('data-record') || '{}');

                $formulaireEdition.find('[name="np"]').val(donnees.np);
                $formulaireEdition.find('[name="user_id"]').val(donnees.user_id === null ? '' : donnees.user_id);

                ouvrirEdition(donnees.id);
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createEvaluateurModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
