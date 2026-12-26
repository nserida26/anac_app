@push('css')
    <style>
        /* Modale « Qualification » : espacements réguliers et champs alignés. */
        #qualificationModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #qualificationModal .form-group {
            margin-bottom: 1rem;
        }

        #qualificationModal .modal-body > .row:last-child .form-group:last-child {
            margin-bottom: 0.35rem;
        }

        /* Select2 dans un input-group : même hauteur et mêmes angles que le bouton accolé. */
        #qualificationModal .input-group > .select2-container {
            flex: 1 1 auto;
            width: 1% !important;
            min-width: 0;
        }

        #qualificationModal .input-group .select2-container--bootstrap4 .select2-selection {
            height: calc(1.5em + 0.75rem + 2px);
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        #qualificationModal .input-group-append .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0 0.85rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        /* Les selects Select2 masquent le <select> : on colore leur conteneur en erreur. */
        #qualificationForm .is-invalid + .select2-container .select2-selection {
            border-color: #dc3545;
        }
    </style>
@endpush

                    {{-- Message de succès affiché au-dessus de la carte après l'ajout / la modification. --}}
                    @if (session('qualification_success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> {{ session('qualification_success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="card">
                        <x-anac-card-header icon="fas fa-certificate" :count="$qualification_demandeurs->count()">
                            @lang('trans.ratings')
                            @if (in_array($demande->typeDemande->id, [4]))
                                - @lang('trans.lcp')
                            @endif

                            <x-slot name="actions">
                                <button type="button" class="anac-btn anac-btn--primary add-qualification">
                                    <i class="fas fa-plus"></i> @lang('trans.add')
                                </button>
                            </x-slot>
                        </x-anac-card-header>

                        <div class="card-body">
                            @if ($qualification_demandeurs->isEmpty())
                                {{-- État vide : aucune qualification enregistrée pour cette demande. --}}
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-certificate fa-2x d-block mb-2"></i>
                                    <p class="mb-3">@lang('trans.no_data')</p>
                                    <button type="button" class="anac-btn anac-btn--primary add-qualification">
                                        <i class="fas fa-plus"></i> @lang('trans.add')
                                    </button>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>@lang('trans.ratings')</th>
                                                <th>@lang('trans.exam_date')</th>
                                                <th>@lang('trans.training_center')</th>
                                                <th>@lang('trans.location')</th>
                                                <th>@lang('trans.proof')</th>
                                                <th class="text-right">@lang('trans.actions')</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($qualification_demandeurs as $qualification_demandeur)
                                                <tr>
                                                    <td><i class="fas fa-certificate text-muted mr-1" aria-hidden="true"></i>{{ $qualification_demandeur->qualification }}</td>
                                                    <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $qualification_demandeur->date_examen }}</td>
                                                    <td><i class="fas fa-building text-muted mr-1" aria-hidden="true"></i>{{ $qualification_demandeur->centre_formation }}</td>
                                                    <td><i class="fas fa-map-marker-alt text-muted mr-1" aria-hidden="true"></i>{{ $qualification_demandeur->lieu }}</td>
                                                    <td>
                                                        @php
                                                            // Nom du justificatif raccourci pour rester lisible dans la colonne.
                                                            $nomJustificatif = $qualification_demandeur->document
                                                                ? basename($qualification_demandeur->document)
                                                                : null;
                                                        @endphp

                                                        @if ($nomJustificatif)
                                                            {{-- Icône et nom du fichier ouvrent l'aperçu PDF (plus de bouton œil). --}}
                                                            <a href="{{ asset('/uploads/' . $qualification_demandeur->document) }}"
                                                                target="_blank" rel="noopener"
                                                                class="d-inline-flex align-items-center text-decoration-none"
                                                                style="gap: .35rem;" title="@lang('trans.view')"
                                                                onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $qualification_demandeur->document) }}')">
                                                                <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                                                                <span class="text-muted small">{{ \Illuminate\Support\Str::limit($nomJustificatif, 15) }}</span>
                                                            </a>
                                                        @else
                                                            {{-- Aucun justificatif : icône + libellé explicites. --}}
                                                            <span class="text-muted" title="@lang('trans.no_file')"
                                                                data-toggle="tooltip">
                                                                <i class="far fa-file" aria-hidden="true"></i>
                                                                @lang('trans.no_file')
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="anac-actions justify-content-end">
                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--grey"
                                                                data-toggle="modal"
                                                                data-target="#qualificationDetails-{{ $qualification_demandeur->id }}"
                                                                title="@lang('trans.details')"
                                                                aria-label="@lang('trans.details')">
                                                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                                            </button>

                                                            @if (auth()->user()->can('modifierElement', [$demande, $qualification_demandeur]))
                                                                <button type="button"
                                                                    class="btn btn-sm anac-action anac-action--yellow edit-qualification"
                                                                    data-id="{{ $qualification_demandeur->id }}"
                                                                    title="@lang('trans.update')" data-toggle="tooltip"
                                                                    aria-label="@lang('trans.update')">
                                                                    <i class="fas fa-edit" aria-hidden="true"></i>
                                                                </button>
                                                            @endif

                                                            <button type="button"
                                                                class="btn btn-sm anac-action anac-action--red delete-qualification"
                                                                data-id="{{ $qualification_demandeur->id }}"
                                                                data-name="{{ $qualification_demandeur->qualification }}"
                                                                data-date="{{ $qualification_demandeur->date_examen }}"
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

                    {{-- Modal d'ajout / de modification d'une qualification. --}}
                                        {{-- Modales d'information : toutes les données d'une qualification (bouton info). --}}
                    @foreach ($qualification_demandeurs as $qualification_demandeur)
                        <div class="modal fade" id="qualificationDetails-{{ $qualification_demandeur->id }}"
                            tabindex="-1" role="dialog"
                            aria-labelledby="qualificationDetailsLabel-{{ $qualification_demandeur->id }}"
                            aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content anac-modal">
                                    <div class="modal-header">
                                        <h5 class="modal-title"
                                            id="qualificationDetailsLabel-{{ $qualification_demandeur->id }}">
                                            <i class="fas fa-info-circle"></i> @lang('trans.details')
                                        </h5>
                                        <button type="button" class="close" data-dismiss="modal"
                                            aria-label="@lang('trans.close')">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="anac-detail-list">
                                            <div class="anac-detail-row">
                                                <span class="anac-detail-label"><i class="fas fa-certificate"></i>
                                                    @lang('trans.ratings')</span>
                                                <span class="anac-detail-value">{{ $qualification_demandeur->qualification }}</span>
                                            </div>

                                            @if ($qualification_demandeur->typeAvion)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-plane"></i>
                                                        @lang('trans.plane_type')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->typeAvion->code }}</span>
                                                </div>
                                            @endif

                                            @if ($qualification_demandeur->machine)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-cogs"></i>
                                                        @lang('trans.machine')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->machine }}</span>
                                                </div>
                                            @endif

                                            @if ($qualification_demandeur->type_moteur)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-engine"></i>
                                                        @lang('trans.engine_type')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->type_moteur }}</span>
                                                </div>
                                            @endif

                                            @if ($qualification_demandeur->type_privilege)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-id-badge"></i>
                                                        @lang('trans.privilege')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->type_privilege }}</span>
                                                </div>
                                            @endif

                                            @if ($qualification_demandeur->amt_display)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-tools"></i>
                                                        @lang('trans.amt')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->amt_display }}</span>
                                                </div>
                                            @endif

                                            @if ($qualification_demandeur->atc_display)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-broadcast-tower"></i>
                                                        @lang('trans.atc')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->atc_display }}</span>
                                                </div>
                                            @endif

                                            @if ($qualification_demandeur->rpa)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-plane-departure"></i>
                                                        @lang('trans.rpa')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->rpa }}</span>
                                                </div>
                                            @endif

                                            @if ($qualification_demandeur->ulm)
                                                <div class="anac-detail-row">
                                                    <span class="anac-detail-label"><i class="fas fa-parachute-box"></i>
                                                        @lang('trans.ulm')</span>
                                                    <span class="anac-detail-value">{{ $qualification_demandeur->ulm }}</span>
                                                </div>
                                            @endif

                                            <div class="anac-detail-row">
                                                <span class="anac-detail-label"><i class="fas fa-calendar-alt"></i>
                                                    @lang('trans.exam_date')</span>
                                                <span class="anac-detail-value">{{ $qualification_demandeur->date_examen ?? '—' }}</span>
                                            </div>

                                            <div class="anac-detail-row">
                                                <span class="anac-detail-label"><i class="fas fa-building"></i>
                                                    @lang('trans.training_center')</span>
                                                <span class="anac-detail-value">{{ $qualification_demandeur->centre_formation ?? '—' }}</span>
                                            </div>

                                            <div class="anac-detail-row">
                                                <span class="anac-detail-label"><i class="fas fa-map-marker-alt"></i>
                                                    @lang('trans.location')</span>
                                                <span class="anac-detail-value">{{ $qualification_demandeur->lieu ?? '—' }}</span>
                                            </div>

                                            <div class="anac-detail-row">
                                                <span class="anac-detail-label"><i class="fas fa-paperclip"></i>
                                                    @lang('trans.proof')</span>
                                                <span class="anac-detail-value">
                                                    @if ($qualification_demandeur->document)
                                                        <button type="button"
                                                            class="btn btn-sm anac-action anac-action--blue"
                                                            onclick="openPdfModal('{{ asset('/uploads/' . $qualification_demandeur->document) }}')">
                                                            <i class="fas fa-eye"></i> @lang('trans.view')
                                                        </button>
                                                    @else
                                                        @lang('trans.not_available')
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn anac-action anac-action--grey"
                                            data-dismiss="modal">
                                            @lang('trans.close')
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    {{-- Confirmation de suppression d'une qualification (même design que la suppression d'une demande). --}}
                    <div class="modal fade" id="qualificationDeleteModal" tabindex="-1" role="dialog"
                        aria-labelledby="qualificationDeleteLabel" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered" role="document">
                            <div class="modal-content anac-modal anac-modal--danger">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="qualificationDeleteLabel">
                                        <i class="fas fa-trash"></i> @lang('trans.action_delete_title')
                                    </h5>
                                    <button type="button" class="close" data-dismiss="modal"
                                        aria-label="@lang('trans.close')">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>

                                <div class="modal-body">
                                    <div class="alert alert-warning mb-3" role="status">
                                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                                        @lang('trans.delete_confirmation_message')
                                    </div>

                                    <div id="qualificationDeleteError" class="alert alert-danger d-none"></div>

                                    <div class="anac-detail-list">
                                        <div class="anac-detail-row">
                                            <span class="anac-detail-label"><i class="fas fa-certificate"></i>
                                                @lang('trans.ratings')</span>
                                            <span class="anac-detail-value" id="qualification-delete-label">—</span>
                                        </div>
                                        <div class="anac-detail-row">
                                            <span class="anac-detail-label"><i class="fas fa-calendar-alt"></i>
                                                @lang('trans.exam_date')</span>
                                            <span class="anac-detail-value" id="qualification-delete-date">—</span>
                                        </div>
                                    </div>

                                    <input type="hidden" id="qualification-delete-id" value="">
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                                        <i class="fas fa-times"></i> @lang('trans.cancel')
                                    </button>
                                    <button type="button" class="btn anac-action anac-action--red"
                                        id="confirmQualificationDelete">
                                        <i class="fas fa-trash"></i> @lang('trans.destroy')
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

<div class="modal fade" id="qualificationModal" tabindex="-1" role="dialog"
                        aria-labelledby="qualificationModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                            <div class="modal-content anac-modal">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="qualificationModalLabel">
                                        <i class="fas fa-certificate"></i> <span id="qualificationModalTitle">@lang('trans.add')</span>
                                    </h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>

                                <div class="modal-body">
                                    {{-- Erreurs de validation (client et serveur). --}}
                                    <div id="qualificationFormErrors" class="alert alert-danger d-none"></div>

                                    <form id="qualificationForm" enctype="multipart/form-data" method="POST">
                                        @csrf
                                        <input type="hidden" value="{{ $id }}" id="qualifications_demande_id"
                                            name="demande_id">
                                        <input type="hidden" id="qualification_edit_id" name="id" value="">

                                        {{-- Identité de la qualification --}}
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group">
                                                    <label for="qualification_id">@lang('trans.ratings') <span
                                                            class="anac-required">*</span></label>
                                                    <select class="form-control select2" id="qualification_id"
                                                        name="qualification_id" required>
                                                        @foreach ($qualifications as $qualification)
                                                            <option value="{{ $qualification->id }}"
                                                                data-type="{{ $qualification->libelle }}">
                                                                {{ $qualification->libelle }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-lg-3">
                                                <div class="form-group">
                                                    <label for="qualifications_date_examen">@lang('trans.exam_date') <span
                                                            class="anac-required">*</span></label>
                                                    <input type="date" class="form-control"
                                                        id="qualifications_date_examen" name="date_examen" required>
                                                </div>
                                            </div>

                                            <div class="col-lg-3">
                                                <div class="form-group">
                                                    <label for="qualifications_lieu">@lang('trans.location') <span
                                                            class="anac-required">*</span></label>
                                                    <input type="text" class="form-control" id="qualifications_lieu"
                                                        name="lieu" required>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Centre de formation et justificatif --}}
                                        <div class="row">
                                            <div class="col-lg-6">
                                                <div class="form-group">
                                                    <label for="qualifications_centre_formation_id">@lang('trans.training_center')
                                                        <span class="anac-required">*</span></label>
                                                    <div class="input-group">
                                                        <select class="form-control select2"
                                                            id="qualifications_centre_formation_id"
                                                            name="centre_formation_id" required>
                                                            @foreach ($centre_formations as $centre_formation)
                                                                <option value="{{ $centre_formation->id }}">
                                                                    {{ $centre_formation->libelle }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <div class="input-group-append">
                                                            <button type="button" class="btn anac-btn anac-btn--primary"
                                                                id="addCenterBtn1" title="@lang('trans.add')">
                                                                <i class="fas fa-plus"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-lg-6">
                                                <div class="form-group">
                                                    <label for="qualifications_document">@lang('trans.proof')</label>
                                                    <input type="file" class="form-control" id="qualifications_document"
                                                        name="document" accept="application/pdf">
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Champs affichés uniquement si la qualification sélectionnée les concerne. --}}
                                        <div class="row">
                                            <div class="col-lg-3" id="type_avion_col" style="display: none;">
                                                @if (in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 36, 39]))
                                                    <div class="form-group">
                                                        <label for="type_avion_id">@lang('trans.plane_type')</label>
                                                        <select class="form-control select2" id="type_avion_id"
                                                            name="type_avion_id">
                                                            @foreach ($type_avions as $type_avion)
                                                                <option value="{{ $type_avion->id }}">
                                                                    {{ $type_avion->code }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                @endif
                                                @if ($demande->typeLicence->id === 34)
                                                    <div class="form-group">
                                                        <label for="rpa">@lang('trans.rpa')</label>
                                                        <select class="form-control select2" id="rpa" name="rpa">
                                                            <option value="type1">RPA type 1</option>
                                                            <option value="type2">RPA type 2</option>
                                                            <option value="type3">RPA type 3</option>
                                                        </select>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="col-lg-3" id="type_engine_col" style="display: none;">
                                                @if ($demande->typeLicence->id === 33)
                                                    <div class="form-group">
                                                        <label for="ulm">@lang('trans.ulm')</label>
                                                        <select class="form-control select2" id="ulm" name="ulm">
                                                            <option value="Paramotor">Paramotor</option>
                                                            <option value="Glider type aircraft">Glider type aircraft</option>
                                                            <option value="Multi Axes">Multi Axes</option>
                                                            <option value="Ultra light airplane">Ultra light airplane</option>
                                                            <option value="Ultralight oetostats">Ultralight oetostats</option>
                                                            <option value="Ultra light helicopter">Ultra light helicopter</option>
                                                        </select>
                                                    </div>
                                                @endif
                                                @if (in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32]))
                                                    <div class="form-group">
                                                        <label for="type_moteur">@lang('trans.engine_type')</label>
                                                        <select class="form-control select2" id="type_moteur"
                                                            name="type_moteur">
                                                            <option value="SE">SE</option>
                                                            <option value="ME">ME</option>
                                                        </select>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="col-12" id="instructeur_privilege_col" style="display: none;">
                                                <div class="row">
                                                    <div class="col-lg-4">
                                                        <div class="form-group">
                                                            <label for="instructeur_type_privilege">@lang('trans.privilege')</label>
                                                            <select class="form-control select2"
                                                                id="instructeur_type_privilege" name="type_privilege">
                                                                @if (in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 33]))
                                                                    <option value="TRI">TRI</option>
                                                                    <option value="IRI">IRI</option>
                                                                    <option value="FI">FI</option>
                                                                    <option value="CRI">CRI</option>
                                                                    <option value="SFI">SFI</option>
                                                                    <option value="GI">GI</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 35)
                                                                    <option value="ICQ">ICQ</option>
                                                                @endif
                                                                @if (in_array($demande->typeLicence->id, [37, 38]))
                                                                    <option value="AMT Instructor">AMT Instructor</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 39)
                                                                    <option value="PNC Instructor">PNC Instructor</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 36)
                                                                    <option value="ATE Instructor">ATE Instructor</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 34)
                                                                    <option value="RPA Instructor">RPA Instructor</option>
                                                                @endif
                                                            </select>
                                                        </div>
                                                    </div>

                                                    @if (in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 33]))
                                                        <div class="col-lg-4">
                                                            <div class="form-group">
                                                                <label for="instructeur_machine">@lang('trans.machine')</label>
                                                                <select class="form-control select2" id="instructeur_machine"
                                                                    name="machine">
                                                                    <option value="A">A</option>
                                                                    <option value="H">H</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4">
                                                            <div class="form-group">
                                                                <label for="instructeur_type_avion_id">@lang('trans.plane_type')</label>
                                                                <select class="form-control select2"
                                                                    id="instructeur_type_avion_id" name="type_avion_id">
                                                                    @foreach ($type_avions as $type_avion)
                                                                        <option value="{{ $type_avion->id }}">
                                                                            {{ $type_avion->code }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="col-12" id="examinateur_privilege_col" style="display: none;">
                                                <div class="row">
                                                    <div class="col-lg-4">
                                                        <div class="form-group">
                                                            <label for="examinateur_type_privilege">@lang('trans.privilege')</label>
                                                            <select class="form-control select2"
                                                                id="examinateur_type_privilege" name="type_privilege">
                                                                @if (in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 33]))
                                                                    <option value="TRE">TRE</option>
                                                                    <option value="IRE">IRE</option>
                                                                    <option value="FE">FE</option>
                                                                    <option value="CRE">CRE</option>
                                                                    <option value="SFE">SFE</option>
                                                                    <option value="FIE">FIE</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 35)
                                                                    <option value="ATC Examiner">ATC Examiner</option>
                                                                @endif
                                                                @if (in_array($demande->typeLicence->id, [37, 38]))
                                                                    <option value="AMT Examiner">AMT Examiner</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 39)
                                                                    <option value="PNC Examiner">PNC Examiner</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 36)
                                                                    <option value="ATE Examiner">ATE Examiner</option>
                                                                @endif
                                                                @if ($demande->typeLicence->id === 34)
                                                                    <option value="RPA Examiner">RPA Examiner</option>
                                                                @endif
                                                            </select>
                                                        </div>
                                                    </div>

                                                    @if (in_array($demande->typeLicence->id, [27, 28, 29, 30, 31, 32, 33]))
                                                        <div class="col-lg-4">
                                                            <div class="form-group">
                                                                <label for="examinateur_machine">@lang('trans.machine')</label>
                                                                <select class="form-control select2" id="examinateur_machine"
                                                                    name="machine">
                                                                    <option value="A">A</option>
                                                                    <option value="H">H</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-4">
                                                            <div class="form-group">
                                                                <label for="examinateur_type_avion_id">@lang('trans.plane_type')</label>
                                                                <select class="form-control select2"
                                                                    id="examinateur_type_avion_id" name="type_avion_id">
                                                                    @foreach ($type_avions as $type_avion)
                                                                        <option value="{{ $type_avion->id }}">
                                                                            {{ $type_avion->code }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="col-lg-4" id="atc_qualifications_col" style="display: none;">
                                                <div class="form-group">
                                                    <label for="atc">@lang('trans.atc')</label>
                                                    <select class="form-control select2" id="atc" name="atc[]" multiple>
                                                        <option value="ADC">ADC</option>
                                                        <option value="APP">APP</option>
                                                        <option value="APS">APS</option>
                                                        <option value="APRC">APRC</option>
                                                        <option value="ACP">ACP</option>
                                                        <option value="ACS">ACS</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-lg-8" id="amt_qualifications_col" style="display: none;">
                                                <div class="row">
                                                    <div class="col-lg-6">
                                                        <div class="form-group">
                                                            <label for="amt">@lang('trans.amt')</label>
                                                            <select class="form-control select2" id="amt" name="amt[]"
                                                                multiple>
                                                                <option value="A(A)">A(A)</option>
                                                                <option value="A(H)">A(H)</option>
                                                                <option value="B1(A)">B1(A)</option>
                                                                <option value="B1(H)">B1(H)</option>
                                                                <option value="B2(A)">B2(A)</option>
                                                                <option value="B2(H)">B2(H)</option>
                                                                <option value="B3(A)">B3(A)</option>
                                                                <option value="B3(H)">B3(H)</option>
                                                                <option value="C(A)">C(A)</option>
                                                                <option value="C(H)">C(H)</option>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    @if (in_array($demande->typeLicence->id, [37, 38]))
                                                        <div class="col-lg-3">
                                                            <div class="form-group">
                                                                <label for="qualification_machine">@lang('trans.machine')</label>
                                                                <select class="form-control select2"
                                                                    id="qualification_machine" name="machine">
                                                                    <option value="A">A</option>
                                                                    <option value="H">H</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-3">
                                                            <div class="form-group">
                                                                <label for="qualification_type_avion_id">@lang('trans.plane_type')</label>
                                                                <select class="form-control select2"
                                                                    id="qualification_type_avion_id" name="type_avion_id">
                                                                    @foreach ($type_avions as $type_avion)
                                                                        <option value="{{ $type_avion->id }}">
                                                                            {{ $type_avion->code }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="anac-btn anac-btn--ghost" id="cancelEditBtn"
                                        data-dismiss="modal">@lang('trans.cancel')</button>
                                    <button type="submit" form="qualificationForm" class="anac-btn anac-btn--primary"
                                        id="submitBtn">
                                        <i class="fas fa-plus"></i> @lang('trans.add')
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
