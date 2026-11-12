@extends('layouts.admin')

@section('title')
    Types de documents (autorisations)
@endsection

@section('contentheader')
    Types de documents (autorisations)
@endsection

@section('contentheaderlink')
    <a href="{{ route('type-document-autorisations.index') }}"> Types de documents </a>
@endsection

@section('contentheaderactive')
    Types de documents (autorisations)
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/admin/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtres à gauche, création à droite. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('type-document-autorisations.index') }}"
                            class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="q" value="{{ request('q') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="Rechercher un document..."
                                aria-label="Rechercher">

                            @if (request()->filled('type_vol_id'))
                                <input type="hidden" name="type_vol_id" value="{{ request('type_vol_id') }}">
                            @endif
                            @if (request()->filled('type_demande_autorisation_id'))
                                <input type="hidden" name="type_demande_autorisation_id"
                                    value="{{ request('type_demande_autorisation_id') }}">
                            @endif

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> Rechercher
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#documentFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> Filtrer
                                @if (request()->filled('type_vol_id') || request()->filled('type_demande_autorisation_id'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('q') || request()->filled('type_vol_id') || request()->filled('type_demande_autorisation_id'))
                                <a href="{{ route('type-document-autorisations.index') }}"
                                    class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> Réinitialiser
                                </a>
                            @endif
                        </form>

                        <button type="button" class="btn btn-sm btn-primary mb-2" data-toggle="modal"
                            data-target="#createRecordModal">
                            <i class="fas fa-plus" aria-hidden="true"></i> Créer un type de document
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col">Type de vol</th>
                                    <th scope="col">Type de demande</th>
                                    <th scope="col">Nom (FR)</th>
                                    <th scope="col">Nom (EN)</th>
                                    <th scope="col" class="text-right">Documents</th>
                                    <th scope="col" class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($typeDocumentAutorisations as $typeDocumentAutorisation)
                                    <tr>
                                        <td>{{ optional($typeDocumentAutorisation->typeVol)->nom ?? '—' }}</td>
                                        <td>{{ optional($typeDocumentAutorisation->typeDemande)->libelle ?? '—' }}</td>
                                        <td><span class="anac-code">{{ $typeDocumentAutorisation->nom_fr }}</span></td>
                                        <td class="text-muted">{{ $typeDocumentAutorisation->nom_en }}</td>
                                        <td class="text-right">
                                            @if ($typeDocumentAutorisation->documents_count > 0)
                                                <span
                                                    class="badge badge--success">{{ $typeDocumentAutorisation->documents_count }}</span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--grey js-view-record"
                                                    data-vol="{{ optional($typeDocumentAutorisation->typeVol)->nom }}"
                                                    data-demande="{{ optional($typeDocumentAutorisation->typeDemande)->libelle }}"
                                                    data-fr="{{ $typeDocumentAutorisation->nom_fr }}"
                                                    data-en="{{ $typeDocumentAutorisation->nom_en }}"
                                                    data-documents="{{ $typeDocumentAutorisation->documents_count }}"
                                                    data-cree="{{ $typeDocumentAutorisation->created_at ? $typeDocumentAutorisation->created_at->format('d/m/Y') : '' }}"
                                                    data-toggle="tooltip" title="Voir" aria-label="Voir">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--blue js-edit-record"
                                                    data-action="{{ route('type-document-autorisations.update', $typeDocumentAutorisation->id) }}"
                                                    data-vol="{{ $typeDocumentAutorisation->type_vol_id }}"
                                                    data-demande="{{ $typeDocumentAutorisation->type_demande_autorisation_id }}"
                                                    data-fr="{{ $typeDocumentAutorisation->nom_fr }}"
                                                    data-en="{{ $typeDocumentAutorisation->nom_en }}"
                                                    data-toggle="tooltip" title="Modifier" aria-label="Modifier">
                                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--red js-delete-record"
                                                    data-action="{{ route('type-document-autorisations.destroy', $typeDocumentAutorisation->id) }}"
                                                    data-name="{{ $typeDocumentAutorisation->nom_fr }}"
                                                    data-toggle="tooltip" title="Supprimer" aria-label="Supprimer">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <div class="anac-empty">
                                                <i class="far fa-folder-open" aria-hidden="true"></i>
                                                <p class="mb-0">Aucun type de document trouvé</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($typeDocumentAutorisations->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $typeDocumentAutorisations->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Consultation d'un type de document. --}}
    <div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="viewRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewRecordModalLabel">
                        <i class="fas fa-file-alt" aria-hidden="true"></i> Document :
                        <span class="anac-modal__code" id="view_fr"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="anac-detail-list">
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-plane" aria-hidden="true"></i> Type de vol</span>
                            <span class="anac-detail-value" id="view_vol"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-file-signature" aria-hidden="true"></i> Type de demande</span>
                            <span class="anac-detail-value" id="view_demande"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-language" aria-hidden="true"></i> Nom (EN)</span>
                            <span class="anac-detail-value" id="view_en"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-paperclip" aria-hidden="true"></i> Documents liés</span>
                            <span class="anac-detail-value" id="view_documents"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-calendar" aria-hidden="true"></i> Créé le</span>
                            <span class="anac-detail-value" id="view_cree"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Création : une ligne par combinaison type de vol × type de demande. --}}
    <div class="modal fade" id="createRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="createRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRecordModalLabel">
                        <i class="fas fa-plus" aria-hidden="true"></i> Créer un type de document
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('type-document-autorisations.store') }}">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="create_type_vol">Type de vol <span class="text-danger">*</span></label>
                            <select name="type_vol_id[]" id="create_type_vol" class="form-control" multiple>
                                @foreach ($typeVols as $typeVol)
                                    <option value="{{ $typeVol->id }}"
                                        {{ in_array($typeVol->id, (array) old('type_vol_id', [])) ? 'selected' : '' }}>
                                        {{ $typeVol->nom }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                Plusieurs choix possibles : une ligne est créée par combinaison avec les types de demande.
                            </small>
                            @error('type_vol_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="create_type_demande">Type de demande <span class="text-danger">*</span></label>
                            <select name="type_demande_autorisation_id[]" id="create_type_demande" class="form-control"
                                multiple>
                                @foreach ($typeDemandes as $typeDemande)
                                    <option value="{{ $typeDemande->id }}"
                                        {{ in_array($typeDemande->id, (array) old('type_demande_autorisation_id', [])) ? 'selected' : '' }}>
                                        {{ $typeDemande->libelle }}
                                    </option>
                                @endforeach
                            </select>
                            @error('type_demande_autorisation_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-row mb-0">
                            <div class="form-group col-md-6">
                                <label for="create_nom_fr">Nom (FR) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('nom_fr') is-invalid @enderror"
                                    id="create_nom_fr" name="nom_fr" value="{{ old('nom_fr') }}" maxlength="100"
                                    required autocomplete="off">
                                @error('nom_fr')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="create_nom_en">Nom (EN) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('nom_en') is-invalid @enderror"
                                    id="create_nom_en" name="nom_en" value="{{ old('nom_en') }}" maxlength="100"
                                    required autocomplete="off">
                                @error('nom_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> Annuler
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Créer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Édition : champs remplis par le script depuis la ligne cliquée. --}}
    <div class="modal fade" id="editRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="editRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecordModalLabel">
                        <i class="fas fa-pen" aria-hidden="true"></i> Modifier le type de document
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editRecordForm" method="POST" action="#">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_type_vol">Type de vol <span class="text-danger">*</span></label>
                            <select name="type_vol_id[]" id="edit_type_vol" class="form-control" multiple>
                                @foreach ($typeVols as $typeVol)
                                    <option value="{{ $typeVol->id }}">{{ $typeVol->nom }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_type_demande">Type de demande <span class="text-danger">*</span></label>
                            <select name="type_demande_autorisation_id[]" id="edit_type_demande" class="form-control"
                                multiple>
                                @foreach ($typeDemandes as $typeDemande)
                                    <option value="{{ $typeDemande->id }}">{{ $typeDemande->libelle }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-row mb-0">
                            <div class="form-group col-md-6">
                                <label for="edit_nom_fr">Nom (FR) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_nom_fr" name="nom_fr"
                                    maxlength="100" required autocomplete="off">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="edit_nom_en">Nom (EN) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_nom_en" name="nom_en"
                                    maxlength="100" required autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> Annuler
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Filtres : type de vol et type de demande. --}}
    <div class="modal fade" id="documentFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="documentFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="documentFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> Filtres
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('type-document-autorisations.index') }}">
                    <input type="hidden" name="q" value="{{ request('q') }}">

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="filter_type_vol">Type de vol</label>
                            <select name="type_vol_id" id="filter_type_vol" class="form-control">
                                <option value="">Tous les types de vol</option>
                                @foreach ($typeVols as $typeVol)
                                    <option value="{{ $typeVol->id }}"
                                        {{ (string) request('type_vol_id') === (string) $typeVol->id ? 'selected' : '' }}>
                                        {{ $typeVol->nom }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <label for="filter_type_demande">Type de demande</label>
                            <select name="type_demande_autorisation_id" id="filter_type_demande" class="form-control">
                                <option value="">Tous les types de demande</option>
                                @foreach ($typeDemandes as $typeDemande)
                                    <option value="{{ $typeDemande->id }}"
                                        {{ (string) request('type_demande_autorisation_id') === (string) $typeDemande->id ? 'selected' : '' }}>
                                        {{ $typeDemande->libelle }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('type-document-autorisations.index') }}"
                            class="btn btn-outline-secondary mr-auto">
                            <i class="fas fa-times" aria-hidden="true"></i> Réinitialiser
                        </a>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Appliquer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Confirmation de suppression. --}}
    <div class="modal fade" id="deleteRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="deleteRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal anac-modal--danger">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteRecordModalLabel">
                        <i class="fas fa-trash" aria-hidden="true"></i> Supprimer
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Cette action supprime définitivement ce type de document. Confirmez-vous ?</p>
                    <p class="mb-0 text-muted">
                        Document : <span class="anac-modal__code" id="deleteRecordName"></span>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> Annuler
                    </button>
                    <form id="deleteRecordForm" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash" aria-hidden="true"></i> Supprimer
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ asset('assets/admin/plugins/select2/js/select2.full.min.js') }}"></script>
@endpush

@push('custom')
    <script>
        $(function() {
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });

            var select2Options = {
                placeholder: 'Sélectionner…',
                width: '100%',
                allowClear: true
            };

            $('#create_type_vol').select2($.extend({
                dropdownParent: $('#createRecordModal')
            }, select2Options));
            $('#create_type_demande').select2($.extend({
                dropdownParent: $('#createRecordModal')
            }, select2Options));
            $('#edit_type_vol').select2($.extend({
                dropdownParent: $('#editRecordModal')
            }, select2Options));
            $('#edit_type_demande').select2($.extend({
                dropdownParent: $('#editRecordModal')
            }, select2Options));

            $('#createRecordModal').on('show.bs.modal', function() {
                $(this).find('form')[0].reset();
                $('#create_type_vol').val(null).trigger('change');
                $('#create_type_demande').val(null).trigger('change');
            });

            $('.js-view-record').on('click', function() {
                var $el = $(this);
                var empty = '—';

                $('#view_fr').text($el.attr('data-fr') || empty);
                $('#view_vol').text($el.attr('data-vol') || empty);
                $('#view_demande').text($el.attr('data-demande') || empty);
                $('#view_en').text($el.attr('data-en') || empty);
                $('#view_documents').text($el.attr('data-documents') || '0');
                $('#view_cree').text($el.attr('data-cree') || empty);

                $('#viewRecordModal').modal('show');
            });

            $('.js-edit-record').on('click', function() {
                var $el = $(this);

                $('#editRecordForm').attr('action', $el.attr('data-action'));
                $('#edit_nom_fr').val($el.attr('data-fr'));
                $('#edit_nom_en').val($el.attr('data-en'));
                $('#edit_type_vol').val([$el.attr('data-vol')]).trigger('change');
                $('#edit_type_demande').val([$el.attr('data-demande')]).trigger('change');

                $('#editRecordModal').modal('show');
            });

            $('.js-delete-record').on('click', function() {
                $('#deleteRecordForm').attr('action', $(this).data('action'));
                $('#deleteRecordName').text($(this).data('name'));
                $('#deleteRecordModal').modal('show');
            });
        });
    </script>
@endpush
