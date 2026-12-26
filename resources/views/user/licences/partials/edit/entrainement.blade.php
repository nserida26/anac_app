@push('css')
    <style>
        /* Modale « Contrôle périodique » : alignement des champs. */
        #entrainementModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #entrainementModal .form-group {
            margin-bottom: 1rem;
        }

        #entrainementModal .input-group > .select2-container {
            flex: 1 1 auto;
            width: 1% !important;
            min-width: 0;
        }

        #entrainementModal .input-group .select2-container--bootstrap4 .select2-selection {
            height: calc(1.5em + 0.75rem + 2px);
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        #entrainementModal .input-group-append .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0 0.85rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        #entrainementForm .is-invalid + .select2-container .select2-selection {
            border-color: #dc3545;
        }
    </style>
@endpush

{{-- Message de succès affiché au-dessus de la carte. --}}
@if (session('entrainement_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> {{ session('entrainement_success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <x-anac-card-header icon="fas fa-sync-alt" :count="isset($entrainement_demandeurs) ? $entrainement_demandeurs->count() : 0">
        @lang('trans.periodic_control')

        <x-slot name="actions">
            <button type="button" class="anac-btn anac-btn--primary add-entrainement">
                <i class="fas fa-plus"></i> @lang('trans.add')
            </button>
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        @if (!isset($entrainement_demandeurs) || $entrainement_demandeurs->isEmpty())
            {{-- État vide : aucun contrôle périodique enregistré. --}}
            <div class="text-center text-muted py-4">
                <i class="fas fa-sync-alt fa-2x d-block mb-2"></i>
                <p class="mb-3">@lang('trans.no_data')</p>
                <button type="button" class="anac-btn anac-btn--primary add-entrainement">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('trans.type')</th>
                            <th>@lang('trans.simulators')</th>
                            <th>@lang('trans.date')</th>
                            <th>@lang('trans.validity')</th>
                            <th>@lang('trans.location')</th>
                            <th>@lang('trans.proof')</th>
                            <th class="text-right">@lang('trans.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entrainement_demandeurs as $entrainement_demandeur)
                            <tr>
                                <td><i class="fas fa-sync-alt text-muted mr-1" aria-hidden="true"></i>{{ $entrainement_demandeur->type }}</td>
                                <td><i class="fas fa-desktop text-muted mr-1" aria-hidden="true"></i>{{ optional($entrainement_demandeur->simulateur)->libelle ?: '—' }}</td>
                                <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $entrainement_demandeur->date }}</td>
                                <td><i class="fas fa-hourglass-half text-muted mr-1" aria-hidden="true"></i>{{ $entrainement_demandeur->validite }}</td>
                                <td><i class="fas fa-map-marker-alt text-muted mr-1" aria-hidden="true"></i>{{ $entrainement_demandeur->centre_formation }}</td>
                                <td>
                                    @if ($entrainement_demandeur->document)
                                        <a href="{{ asset('/uploads/' . $entrainement_demandeur->document) }}"
                                            target="_blank" rel="noopener"
                                            class="d-inline-flex align-items-center text-decoration-none"
                                            style="gap: .35rem;" title="@lang('trans.view')"
                                            onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $entrainement_demandeur->document) }}')">
                                            <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                                            <span class="text-muted small">{{ \Illuminate\Support\Str::limit(basename($entrainement_demandeur->document), 15) }}</span>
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
                                        @if (auth()->user()->can('modifierElement', [$demande, $entrainement_demandeur]))
                                            <button type="button"
                                                class="btn btn-sm anac-action anac-action--yellow edit-entrainement"
                                                data-id="{{ $entrainement_demandeur->id }}"
                                                data-type="{{ $entrainement_demandeur->type }}"
                                                data-date="{{ $entrainement_demandeur->date }}"
                                                data-validite="{{ $entrainement_demandeur->validite }}"
                                                data-centre="{{ $entrainement_demandeur->centre_formation_id }}"
                                                data-simulateur="{{ $entrainement_demandeur->simulateur_id }}"
                                                title="@lang('trans.update')" data-toggle="tooltip"
                                                aria-label="@lang('trans.update')">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm anac-action anac-action--red delete-entrainement"
                                            data-id="{{ $entrainement_demandeur->id }}"
                                            data-type="{{ $entrainement_demandeur->type }}"
                                            data-date="{{ $entrainement_demandeur->date }}"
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

{{-- Modal d'ajout / de modification d'un contrôle périodique. --}}
<div class="modal fade" id="entrainementModal" tabindex="-1" role="dialog"
    aria-labelledby="entrainementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="entrainementModalLabel">
                    <i class="fas fa-sync-alt"></i> <span id="entrainementModalTitle">@lang('trans.add')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="entrainementFormErrors" class="alert alert-danger d-none"></div>

                <form id="entrainementForm" enctype="multipart/form-data" method="POST">
                    @csrf
                    <input type="hidden" value="{{ $id }}" id="entrainement_demande_id" name="demande_id">
                    <input type="hidden" id="entrainement_edit_id" value="">

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="entrainement_type">@lang('trans.type') <span
                                        class="anac-required">*</span></label>
                                <select class="form-control select2" id="entrainement_type" name="type" required>
                                    @if (in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32]))
                                        <option value="Hors Ligne (SIMU)">@lang('trans.ocp')</option>
                                    @endif
                                    @if (in_array($demande->typeDemande->id, [1, 3]) && in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 39]))
                                        <option value="Contrôle en ligne">Contrôle en ligne</option>
                                        <option value="Rafraîchissement au sol">Rafraîchissement au sol</option>
                                        <option value="CRM">CRM</option>
                                        <option value="Sécurité sauvetage">Sécurité sauvetage</option>
                                        <option value="Surete">Surete</option>
                                        <option value="Matière dangereuse">Matière dangereuse</option>
                                    @endif

                                    <option value="Instructor Refresher">Instructor Refresher</option>

                                    @if ($demande->typeLicence->id === 35)
                                        <option value="ATC Refresher">ATC Refresher</option>
                                    @endif
                                    @if ($demande->typeLicence->id === 36)
                                        <option value="ATE Refresher">ATE Refresher</option>
                                    @endif
                                    @if (in_array($demande->typeLicence->id, [37, 38]))
                                        <option value="AMT Refresher">AMT Refresher</option>
                                    @endif
                                    @if ($demande->typeLicence->id === 39)
                                        <option value="PNC Refresher">PNC Refresher</option>
                                    @endif
                                    @if ($demande->typeLicence->id === 34)
                                        <option value="RPA Refresher">RPA Refresher</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3">
                            <div class="form-group">
                                <label for="entrainement_date">@lang('trans.date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="entrainement_date" name="date" required>
                            </div>
                        </div>

                        <div class="col-lg-3">
                            <div class="form-group">
                                <label for="entrainement_validite">@lang('trans.validity') <span
                                        class="anac-required">*</span></label>
                                <input type="number" min="0" class="form-control" id="entrainement_validite"
                                    name="validite" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="entrainement_centre_formation_id">@lang('trans.location') <span
                                        class="anac-required">*</span></label>
                                <select class="form-control select2" id="entrainement_centre_formation_id"
                                    name="centre_formation_id" required>
                                    @foreach ($centre_formations as $centre_formation)
                                        <option value="{{ $centre_formation->id }}">
                                            {{ $centre_formation->libelle }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-6" id="entrainement_simulateur_col" style="display: none;">
                            <div class="form-group">
                                <label for="entrainement_simulateur_id">@lang('trans.simulators')</label>
                                <select class="form-control select2" id="entrainement_simulateur_id"
                                    name="simulateur_id">
                                    @foreach ($simulateurs as $simulateur)
                                        <option value="{{ $simulateur->id }}">{{ $simulateur->libelle }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="entrainement_document">@lang('trans.proof')</label>
                                <input type="file" class="form-control" id="entrainement_document" name="document"
                                    accept="application/pdf">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" id="cancelEntrainementBtn"
                    data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" form="entrainementForm" class="anac-btn anac-btn--primary"
                    id="submitEntrainementBtn">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Confirmation de suppression d'un contrôle périodique. --}}
<div class="modal fade" id="entrainementDeleteModal" tabindex="-1" role="dialog"
    aria-labelledby="entrainementDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="entrainementDeleteLabel">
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

                <div id="entrainementDeleteError" class="alert alert-danger d-none"></div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-sync-alt"></i> @lang('trans.type')</span>
                        <span class="anac-detail-value" id="entrainement-delete-type">—</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-alt"></i> @lang('trans.date')</span>
                        <span class="anac-detail-value" id="entrainement-delete-date">—</span>
                    </div>
                </div>

                <input type="hidden" id="entrainement-delete-id" value="">
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red" id="confirmEntrainementDelete">
                    <i class="fas fa-trash"></i> @lang('trans.destroy')
                </button>
            </div>
        </div>
    </div>
</div>
