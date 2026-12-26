@push('css')
    <style>
        /* Modale « Aptitude médicale » : alignement des champs et du bouton accolé. */
        #aptitudeModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #aptitudeModal .form-group {
            margin-bottom: 1rem;
        }

        #aptitudeModal .input-group > .select2-container {
            flex: 1 1 auto;
            width: 1% !important;
            min-width: 0;
        }

        #aptitudeModal .input-group .select2-container--bootstrap4 .select2-selection {
            height: calc(1.5em + 0.75rem + 2px);
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        #aptitudeModal .input-group-append .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0 0.85rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        #aptitudeForm .is-invalid + .select2-container .select2-selection {
            border-color: #dc3545;
        }
    </style>
@endpush

{{-- Message de succès affiché au-dessus de la carte après l'ajout / la modification / la suppression. --}}
@if (session('aptitude_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> {{ session('aptitude_success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <x-anac-card-header icon="fas fa-heartbeat" :count="$medical_examinations->count()">
        @lang('trans.medical_fitness')

        <x-slot name="actions">
            <button type="button" class="anac-btn anac-btn--primary add-aptitude">
                <i class="fas fa-plus"></i> @lang('trans.add')
            </button>
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        @if ($medical_examinations->isEmpty())
            {{-- État vide : aucune aptitude médicale enregistrée. --}}
            <div class="text-center text-muted py-4">
                <i class="fas fa-heartbeat fa-2x d-block mb-2"></i>
                <p class="mb-3">@lang('trans.no_data')</p>
                <button type="button" class="anac-btn anac-btn--primary add-aptitude">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('trans.exam_date')</th>
                            <th>@lang('trans.validity')</th>
                            <th>@lang('trans.medical_center')</th>
                            <th>@lang('trans.proof')</th>
                            <th class="text-right">@lang('trans.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($medical_examinations as $medical_examination)
                            @php
                                // Nom du justificatif raccourci pour rester lisible dans la colonne.
                                $nomJustificatif = $medical_examination->document
                                    ? basename($medical_examination->document)
                                    : null;
                            @endphp

                            <tr>
                                <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $medical_examination->date_examen }}</td>
                                <td><i class="fas fa-hourglass-half text-muted mr-1" aria-hidden="true"></i>{{ $medical_examination->validite }}</td>
                                <td><i class="fas fa-hospital text-muted mr-1" aria-hidden="true"></i>{{ $medical_examination->centre_medical }}</td>
                                <td>
                                    @if ($nomJustificatif)
                                        {{-- Icône et nom du fichier ouvrent l'aperçu PDF. --}}
                                        <a href="{{ asset('/uploads/' . $medical_examination->document) }}"
                                            target="_blank" rel="noopener"
                                            class="d-inline-flex align-items-center text-decoration-none"
                                            style="gap: .35rem;" title="@lang('trans.view')"
                                            onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $medical_examination->document) }}')">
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
                                        @if (auth()->user()->can('modifierElement', [$demande, $medical_examination]))
                                            <button type="button"
                                                class="btn btn-sm anac-action anac-action--yellow edit-aptitude"
                                                data-id="{{ $medical_examination->id }}"
                                                data-date="{{ $medical_examination->date_examen }}"
                                                data-validite="{{ $medical_examination->validite }}"
                                                data-centre="{{ $medical_examination->centre_medical_id }}"
                                                title="@lang('trans.update')" data-toggle="tooltip"
                                                aria-label="@lang('trans.update')">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm anac-action anac-action--red delete-aptitude"
                                            data-id="{{ $medical_examination->id }}"
                                            data-date="{{ $medical_examination->date_examen }}"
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

{{-- Modal d'ajout / de modification d'une aptitude médicale. --}}
<div class="modal fade" id="aptitudeModal" tabindex="-1" role="dialog" aria-labelledby="aptitudeModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="aptitudeModalLabel">
                    <i class="fas fa-heartbeat"></i> <span id="aptitudeModalTitle">@lang('trans.add')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="aptitudeFormErrors" class="alert alert-danger d-none"></div>

                <form id="aptitudeForm" enctype="multipart/form-data" method="POST">
                    @csrf
                    <input type="hidden" value="{{ $id }}" id="aptitude_demande_id" name="demande_id">
                    <input type="hidden" id="aptitude_edit_id" value="">

                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="aptitude_date_examen">@lang('trans.exam_date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="aptitude_date_examen" name="date_examen"
                                    required>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="aptitude_validite">@lang('trans.validity') <span
                                        class="anac-required">*</span></label>
                                <input type="number" min="0" class="form-control" id="aptitude_validite"
                                    name="validite" required>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="aptitude_centre_medical_id">@lang('trans.medical_center') <span
                                        class="anac-required">*</span></label>
                                <div class="input-group">
                                    <select class="form-control select2" id="aptitude_centre_medical_id"
                                        name="centre_medical_id" required>
                                        @foreach ($centre_medicals as $centre_medical)
                                            <option value="{{ $centre_medical->id }}">
                                                {{ $centre_medical->libelle }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn anac-btn anac-btn--primary"
                                            id="addMedicalCenterBtn" title="@lang('trans.add')">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="aptitude_document">@lang('trans.proof')</label>
                                <input type="file" class="form-control" id="aptitude_document" name="document"
                                    accept="application/pdf">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" id="cancelAptitudeBtn"
                    data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" form="aptitudeForm" class="anac-btn anac-btn--primary"
                    id="submitAptitudeBtn">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Confirmation de suppression d'une aptitude médicale. --}}
<div class="modal fade" id="aptitudeDeleteModal" tabindex="-1" role="dialog"
    aria-labelledby="aptitudeDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="aptitudeDeleteLabel">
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

                <div id="aptitudeDeleteError" class="alert alert-danger d-none"></div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-alt"></i>
                            @lang('trans.exam_date')</span>
                        <span class="anac-detail-value" id="aptitude-delete-date">—</span>
                    </div>
                </div>

                <input type="hidden" id="aptitude-delete-id" value="">
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red" id="confirmAptitudeDelete">
                    <i class="fas fa-trash"></i> @lang('trans.destroy')
                </button>
            </div>
        </div>
    </div>
</div>
