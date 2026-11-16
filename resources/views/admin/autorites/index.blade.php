@extends('layouts.admin')

@section('title')
    @lang('trans.autorites')
@endsection

@section('contentheader')
    @lang('trans.autorites')
@endsection

@section('contentheaderlink')
    <a href="{{ route('autorites.index') }}"> @lang('trans.autorites') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.autorites')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('autorites.index')" :q="$recherche" :per-page="$perPage"
                            filter-target="autoriteFiltersModal" create-target="createAutoriteModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.libelle')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($autorites as $autorite)
                                        <tr>
                                            <td>{{ $autorite->libelle }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('autorites.show', $autorite) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-autorite"
                                                        data-record="{{ json_encode(['id' => $autorite->id, 'libelle' => $autorite->libelle]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteAutoriteModal" data-form="#deleteAutoriteForm"
                                                        data-detail="#deleteAutoriteDetail"
                                                        data-action="{{ route('autorites.destroy', $autorite) }}"
                                                        data-label="{{ $autorite->libelle }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2">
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

                    @if ($autorites->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $autorites->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="autoriteFiltersModal" :action="route('autorites.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('autorites.index')" />

    <div class="modal fade" id="createAutoriteModal" tabindex="-1" role="dialog"
        aria-labelledby="createAutoriteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-check" aria-hidden="true"></i>
                        <span id="createAutoriteModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createAutoriteForm" method="POST" action="{{ route('autorites.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.autorites._champs', ['autorite' => null])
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

    <div class="modal fade" id="editAutoriteModal" tabindex="-1" role="dialog"
        aria-labelledby="editAutoriteModalLabel" aria-hidden="true"
        data-action-template="{{ route('autorites.update', ['autorite' => '__ID__']) }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editAutoriteModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editAutoriteForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.autorites._champs', ['autorite' => null])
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

    <x-anac-delete-modal id="deleteAutoriteModal" form-id="deleteAutoriteForm" :detail-label="__('trans.libelle')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editAutoriteModal');
            var $formulaireEdition = $('#editAutoriteForm');

            function ouvrirEdition(id) {
                $formulaireEdition.attr('action', $modaleEdition.attr('data-action-template').replace('__ID__', id));
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            $('.js-edit-autorite').on('click', function() {
                var donnees = JSON.parse($(this).attr('data-record') || '{}');

                $formulaireEdition.find('[name="libelle"]').val(donnees.libelle);

                ouvrirEdition(donnees.id);
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createAutoriteModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
