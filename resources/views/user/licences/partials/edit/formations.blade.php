@push('css')
    <style>
        /* Modale « Formations » : alignement des champs et du bouton accolé. */
        #formationModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #formationModal .form-group {
            margin-bottom: 1rem;
        }

        #formationModal .input-group > .select2-container {
            flex: 1 1 auto;
            width: 1% !important;
            min-width: 0;
        }

        #formationModal .input-group .select2-container--bootstrap4 .select2-selection {
            height: calc(1.5em + 0.75rem + 2px);
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        #formationModal .input-group-append .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0 0.85rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        #formationForm .is-invalid + .select2-container .select2-selection {
            border-color: #dc3545;
        }
    </style>
@endpush

{{-- Message de succès affiché au-dessus de la carte après l'ajout / la modification / la suppression. --}}
@if (session('formation_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> {{ session('formation_success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <x-anac-card-header icon="fas fa-graduation-cap" :count="isset($formation_demandeurs) ? $formation_demandeurs->count() : 0">
        @lang('trans.training')

        <x-slot name="actions">
            <button type="button" class="anac-btn anac-btn--primary add-formation">
                <i class="fas fa-plus"></i> @lang('trans.add')
            </button>
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        @if (!isset($formation_demandeurs) || $formation_demandeurs->isEmpty())
            {{-- État vide : aucune formation enregistrée. --}}
            <div class="text-center text-muted py-4">
                <i class="fas fa-graduation-cap fa-2x d-block mb-2"></i>
                <p class="mb-3">@lang('trans.no_data')</p>
                <button type="button" class="anac-btn anac-btn--primary add-formation">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('trans.training_date')</th>
                            <th>@lang('trans.training_center')</th>
                            <th>@lang('trans.location')</th>
                            <th>@lang('trans.proof')</th>
                            <th class="text-right">@lang('trans.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($formation_demandeurs as $formation_demandeur)
                            @php
                                // Nom du justificatif raccourci pour rester lisible dans la colonne.
                                $nomJustificatif = $formation_demandeur->document
                                    ? basename($formation_demandeur->document)
                                    : null;
                            @endphp

                            <tr>
                                <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $formation_demandeur->date_formation }}</td>
                                <td><i class="fas fa-building text-muted mr-1" aria-hidden="true"></i>{{ $formation_demandeur->centre_formation }}</td>
                                <td><i class="fas fa-map-marker-alt text-muted mr-1" aria-hidden="true"></i>{{ $formation_demandeur->lieu }}</td>
                                <td>
                                    @if ($nomJustificatif)
                                        {{-- Icône et nom du fichier ouvrent l'aperçu PDF. --}}
                                        <a href="{{ asset('/uploads/' . $formation_demandeur->document) }}"
                                            target="_blank" rel="noopener"
                                            class="d-inline-flex align-items-center text-decoration-none"
                                            style="gap: .35rem;" title="@lang('trans.view')"
                                            onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $formation_demandeur->document) }}')">
                                            <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                                            <span class="text-muted small">{{ \Illuminate\Support\Str::limit($nomJustificatif, 15) }}</span>
                                        </a>
                                    @else
                                        <span class="text-muted" title="@lang('trans.no_file')" data-toggle="tooltip">
                                            <i class="far fa-file" aria-hidden="true"></i>
                                            @lang('trans.no_file')
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="anac-actions justify-content-end">
                                        @if (auth()->user()->can('modifierElement', [$demande, $formation_demandeur]))
                                            <button type="button"
                                                class="btn btn-sm anac-action anac-action--yellow edit-formation"
                                                data-id="{{ $formation_demandeur->id }}"
                                                data-date="{{ $formation_demandeur->date_formation }}"
                                                data-centre="{{ $formation_demandeur->centre_formation_id }}"
                                                data-lieu="{{ $formation_demandeur->lieu }}"
                                                title="@lang('trans.update')" data-toggle="tooltip"
                                                aria-label="@lang('trans.update')">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm anac-action anac-action--red delete-formation"
                                            data-id="{{ $formation_demandeur->id }}"
                                            data-date="{{ $formation_demandeur->date_formation }}"
                                            data-centre="{{ $formation_demandeur->centre_formation }}"
                                            title="@lang('trans.destroy')" data-toggle="tooltip"
                                            aria-label="@lang('trans.destroy')">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Modal d'ajout / de modification d'une formation. --}}
<div class="modal fade" id="formationModal" tabindex="-1" role="dialog" aria-labelledby="formationModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="formationModalLabel">
                    <i class="fas fa-graduation-cap"></i> <span id="formationModalTitle">@lang('trans.add')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="formationFormErrors" class="alert alert-danger d-none"></div>

                <form id="formationForm" enctype="multipart/form-data" method="POST">
                    @csrf
                    <input type="hidden" value="{{ $id }}" id="formations_demande_id" name="demande_id">
                    <input type="hidden" id="formation_edit_id" value="">

                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="formation_date_formation">@lang('trans.training_date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="formation_date_formation"
                                    name="date_formation" required>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="formation_centre_formation_id">@lang('trans.training_center') <span
                                        class="anac-required">*</span></label>
                                <div class="input-group">
                                    <select class="form-control select2" id="formation_centre_formation_id"
                                        name="centre_formation_id" required>
                                        @foreach ($centre_formations as $centre_formation)
                                            <option value="{{ $centre_formation->id }}">
                                                {{ $centre_formation->libelle }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn anac-btn anac-btn--primary"
                                            id="addCenterBtn2" title="@lang('trans.add')">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="formation_lieu">@lang('trans.location') <span
                                        class="anac-required">*</span></label>
                                <input type="text" class="form-control" id="formation_lieu" name="lieu" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="formation_document">@lang('trans.proof') <span
                                        class="anac-required">*</span></label>
                                <input type="file" class="form-control" id="formation_document" name="document"
                                    accept="application/pdf">
                                <small class="form-text text-muted" id="formation_document_help">
                                    @lang('trans.pdf_only')
                                </small>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" id="cancelFormationBtn"
                    data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" form="formationForm" class="anac-btn anac-btn--primary"
                    id="submitFormationBtn">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Confirmation de suppression d'une formation. --}}
<div class="modal fade" id="formationDeleteModal" tabindex="-1" role="dialog"
    aria-labelledby="formationDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="formationDeleteLabel">
                    <i class="fas fa-trash"></i> @lang('trans.action_delete_title')
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="alert alert-warning mb-3" role="status">
                    <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                    @lang('trans.delete_confirmation_message')
                </div>

                <div id="formationDeleteError" class="alert alert-danger d-none"></div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-alt"></i>
                            @lang('trans.training_date')</span>
                        <span class="anac-detail-value" id="formation-delete-date">—</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-building"></i>
                            @lang('trans.training_center')</span>
                        <span class="anac-detail-value" id="formation-delete-centre">—</span>
                    </div>
                </div>

                <input type="hidden" id="formation-delete-id" value="">
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red" id="confirmFormationDelete">
                    <i class="fas fa-trash"></i> @lang('trans.destroy')
                </button>
            </div>
        </div>
    </div>
</div>
