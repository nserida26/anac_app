@extends('layouts.admin')

@section('title')
    @lang('trans.type-documents')
@endsection

@section('contentheader')
    @lang('trans.type-documents')
@endsection

@section('contentheaderlink')
    <a href="{{ route('type-documents.index') }}"> @lang('trans.type-documents') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.type-documents')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('type-documents.index')" :q="$recherche"
                            :per-page="$perPage" :active-filter-count="$activeFilterCount"
                            filter-target="typeDocumentFiltersModal" create-target="createTypeDocumentModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.type_licence')</th>
                                        <th scope="col">@lang('trans.type_demande')</th>
                                        <th scope="col">@lang('trans.name_fr')</th>
                                        <th scope="col">@lang('trans.name_en')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($typeDocuments as $typeDocument)
                                        <tr>
                                            <td>{{ optional($typeDocument->typeLicence)->nom ?? '—' }}</td>
                                            <td>{{ optional($typeDocument->typeDemande)->nom_fr ?? '—' }}</td>
                                            <td>{{ $typeDocument->nom_fr }}</td>
                                            <td>{{ $typeDocument->nom_en }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('type-documents.show', $typeDocument) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-type-document"
                                                        data-record="{{ json_encode([
                                                            'id' => $typeDocument->id,
                                                            'type_licence_id' => $typeDocument->type_licence_id,
                                                            'type_demande_id' => $typeDocument->type_demande_id,
                                                            'nom_fr' => $typeDocument->nom_fr,
                                                            'nom_en' => $typeDocument->nom_en,
                                                        ]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteTypeDocumentModal"
                                                        data-form="#deleteTypeDocumentForm"
                                                        data-detail="#deleteTypeDocumentDetail"
                                                        data-action="{{ route('type-documents.destroy', $typeDocument) }}"
                                                        data-label="{{ $typeDocument->nom_fr }}"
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

                    @if ($typeDocuments->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $typeDocuments->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="typeDocumentFiltersModal" :action="route('type-documents.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('type-documents.index')">
        <div class="form-group">
            <label for="filter_type_document_demande">@lang('trans.type_demande')</label>
            <select name="type_demande" id="filter_type_document_demande" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ($typeDemandes as $typeDemande)
                    <option value="{{ $typeDemande->id }}"
                        {{ (string) request('type_demande') === (string) $typeDemande->id ? 'selected' : '' }}>
                        {{ $typeDemande->nom_fr }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="filter_type_document_licence">@lang('trans.type_licence')</label>
            <select name="type_licence" id="filter_type_document_licence" class="custom-select">
                <option value="">@lang('trans.all')</option>
                @foreach ($typeLicences as $typeLicence)
                    <option value="{{ $typeLicence->id }}"
                        {{ (string) request('type_licence') === (string) $typeLicence->id ? 'selected' : '' }}>
                        {{ $typeLicence->nom ?? $typeLicence->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </x-anac-filter-modal>

    <div class="modal fade" id="createTypeDocumentModal" tabindex="-1" role="dialog"
        aria-labelledby="createTypeDocumentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-file" aria-hidden="true"></i>
                        <span id="createTypeDocumentModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createTypeDocumentForm" method="POST" action="{{ route('type-documents.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.type-documents._champs', ['typeDocument' => null])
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

    <div class="modal fade" id="editTypeDocumentModal" tabindex="-1" role="dialog"
        aria-labelledby="editTypeDocumentModalLabel" aria-hidden="true"
        data-action-template="{{ route('type-documents.update', ['type_document' => '__ID__']) }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editTypeDocumentModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editTypeDocumentForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.type-documents._champs', ['typeDocument' => null])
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

    <x-anac-delete-modal id="deleteTypeDocumentModal" form-id="deleteTypeDocumentForm"
        :detail-label="__('trans.libelle')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editTypeDocumentModal');
            var $formulaireEdition = $('#editTypeDocumentForm');
            var champsEdition = ['type_licence_id', 'type_demande_id', 'nom_fr', 'nom_en'];

            function ouvrirEdition(id) {
                $formulaireEdition.attr('action', $modaleEdition.attr('data-action-template').replace('__ID__', id));
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            $('.js-edit-type-document').on('click', function() {
                var donnees = JSON.parse($(this).attr('data-record') || '{}');

                champsEdition.forEach(function(champ) {
                    $formulaireEdition.find('[name="' + champ + '"]').val(
                        donnees[champ] === null ? '' : donnees[champ]
                    );
                });

                ouvrirEdition(donnees.id);
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createTypeDocumentModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
