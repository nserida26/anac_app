@push('css')
    <style>
        /* Modale « Contrôle de compétence » : alignement des champs. */
        #competenceModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #competenceModal .form-group {
            margin-bottom: 1rem;
        }

        #competenceModal .input-group > .select2-container {
            flex: 1 1 auto;
            width: 1% !important;
            min-width: 0;
        }

        #competenceModal .input-group .select2-container--bootstrap4 .select2-selection {
            height: calc(1.5em + 0.75rem + 2px);
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        #competenceModal .input-group-append .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0 0.85rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        #competenceForm .is-invalid + .select2-container .select2-selection {
            border-color: #dc3545;
        }
    </style>
@endpush

{{-- Message de succès affiché au-dessus de la carte. --}}
@if (session('competence_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> {{ session('competence_success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <x-anac-card-header icon="fas fa-sliders-h" :count="isset($competence_demandeurs) ? $competence_demandeurs->count() : 0">
        @lang('trans.control')

        <x-slot name="actions">
            <button type="button" class="anac-btn anac-btn--primary add-competence">
                <i class="fas fa-plus"></i> @lang('trans.add')
            </button>
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        @if (!isset($competence_demandeurs) || $competence_demandeurs->isEmpty())
            {{-- État vide : aucun contrôle de compétence enregistré. --}}
            <div class="text-center text-muted py-4">
                <i class="fas fa-sliders-h fa-2x d-block mb-2"></i>
                <p class="mb-3">@lang('trans.no_data')</p>
                <button type="button" class="anac-btn anac-btn--primary add-competence">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('trans.type')</th>
                            <th>@lang('trans.level')</th>
                            <th>@lang('trans.date')</th>
                            <th>@lang('trans.validity')</th>
                            <th>@lang('trans.location')</th>
                            <th>@lang('trans.proof')</th>
                            <th class="text-right">@lang('trans.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($competence_demandeurs as $competence_demandeur)
                            <tr>
                                <td><i class="fas fa-sliders-h text-muted mr-1" aria-hidden="true"></i>{{ $competence_demandeur->type }}</td>
                                <td><i class="fas fa-layer-group text-muted mr-1" aria-hidden="true"></i>{{ $competence_demandeur->niveau }}</td>
                                <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $competence_demandeur->date }}</td>
                                <td><i class="fas fa-hourglass-half text-muted mr-1" aria-hidden="true"></i>{{ $competence_demandeur->validite === 0 ? '—' : $competence_demandeur->validite }}</td>
                                <td><i class="fas fa-map-marker-alt text-muted mr-1" aria-hidden="true"></i>{{ $competence_demandeur->centre_formation }}</td>
                                <td>
                                    @if ($competence_demandeur->document)
                                        <a href="{{ asset('/uploads/' . $competence_demandeur->document) }}"
                                            target="_blank" rel="noopener"
                                            class="d-inline-flex align-items-center text-decoration-none"
                                            style="gap: .35rem;" title="@lang('trans.view')"
                                            onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $competence_demandeur->document) }}')">
                                            <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                                            <span class="text-muted small">{{ \Illuminate\Support\Str::limit(basename($competence_demandeur->document), 15) }}</span>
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
                                        @if (auth()->user()->can('modifierElement', [$demande, $competence_demandeur]))
                                            <button type="button"
                                                class="btn btn-sm anac-action anac-action--yellow edit-competence"
                                                data-id="{{ $competence_demandeur->id }}"
                                                data-type="{{ $competence_demandeur->type }}"
                                                data-niveau="{{ $competence_demandeur->niveau }}"
                                                data-date="{{ $competence_demandeur->date }}"
                                                data-validite="{{ $competence_demandeur->validite }}"
                                                data-centre="{{ $competence_demandeur->centre_formation_id }}"
                                                title="@lang('trans.update')" data-toggle="tooltip"
                                                aria-label="@lang('trans.update')">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm anac-action anac-action--red delete-competence"
                                            data-id="{{ $competence_demandeur->id }}"
                                            data-type="{{ $competence_demandeur->type }}"
                                            data-date="{{ $competence_demandeur->date }}"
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

{{-- Modal d'ajout / de modification d'un contrôle de compétence. --}}
<div class="modal fade" id="competenceModal" tabindex="-1" role="dialog" aria-labelledby="competenceModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="competenceModalLabel">
                    <i class="fas fa-sliders-h"></i> <span id="competenceModalTitle">@lang('trans.add')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="competenceFormErrors" class="alert alert-danger d-none"></div>

                <form id="competenceForm" enctype="multipart/form-data" method="POST">
                    @csrf
                    <input type="hidden" value="{{ $id }}" id="competences_demande_id" name="demande_id">
                    <input type="hidden" id="competence_edit_id" value="">

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="competence_type">@lang('trans.type') <span
                                        class="anac-required">*</span></label>
                                <select class="form-control select2" id="competence_type" name="type" required>
                                    <option value="Contrôle de compétence linguistique">
                                        Contrôle de compétence linguistique
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="competence_niveau">@lang('trans.level') <span
                                        class="anac-required">*</span></label>
                                <select class="form-control select2" id="competence_niveau" name="niveau" required>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                    <option value="6">6</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-3">
                            <div class="form-group">
                                <label for="competence_date">@lang('trans.date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="competence_date" name="date" required>
                            </div>
                        </div>

                        <div class="col-lg-3">
                            <div class="form-group">
                                <label for="competence_validite">@lang('trans.validity')</label>
                                <input type="number" min="1" class="form-control" id="competence_validite"
                                    name="validite">
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="competence_centre_formation_id">@lang('trans.location') <span
                                        class="anac-required">*</span></label>
                                <select class="form-control select2" id="competence_centre_formation_id"
                                    name="centre_formation_id" required>
                                    @foreach ($centre_formations as $centre_formation)
                                        <option value="{{ $centre_formation->id }}">
                                            {{ $centre_formation->libelle }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="competence_document">@lang('trans.proof')</label>
                                <input type="file" class="form-control" id="competence_document" name="document"
                                    accept="application/pdf">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" id="cancelCompetenceBtn"
                    data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" form="competenceForm" class="anac-btn anac-btn--primary"
                    id="submitCompetenceBtn">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Confirmation de suppression d'un contrôle de compétence. --}}
<div class="modal fade" id="competenceDeleteModal" tabindex="-1" role="dialog"
    aria-labelledby="competenceDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="competenceDeleteLabel">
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

                <div id="competenceDeleteError" class="alert alert-danger d-none"></div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-alt"></i> @lang('trans.date')</span>
                        <span class="anac-detail-value" id="competence-delete-date">—</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-layer-group"></i> @lang('trans.type')</span>
                        <span class="anac-detail-value" id="competence-delete-type">—</span>
                    </div>
                </div>

                <input type="hidden" id="competence-delete-id" value="">
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red" id="confirmCompetenceDelete">
                    <i class="fas fa-trash"></i> @lang('trans.destroy')
                </button>
            </div>
        </div>
    </div>
</div>
