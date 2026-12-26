@push('css')
    <style>
        /* Modale « Expériences de vol » : alignement des champs et du bouton accolé. */
        #experienceModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #experienceModal .form-group {
            margin-bottom: 1rem;
        }

        #experienceModal .input-group > .select2-container {
            flex: 1 1 auto;
            width: 1% !important;
            min-width: 0;
        }

        #experienceModal .input-group .select2-container--bootstrap4 .select2-selection {
            height: calc(1.5em + 0.75rem + 2px);
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        #experienceModal .input-group-append .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: calc(1.5em + 0.75rem + 2px);
            padding: 0 0.85rem;
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }

        #experienceForm .is-invalid + .select2-container .select2-selection {
            border-color: #dc3545;
        }
    </style>
@endpush

{{-- Message de succès affiché au-dessus de la carte après l'ajout / la modification / la suppression. --}}
@if (session('experience_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> {{ session('experience_success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <x-anac-card-header icon="fas fa-plane" :count="isset($experience_demandeurs) ? $experience_demandeurs->count() : 0">
        @lang('trans.flights')

        <x-slot name="actions">
            <button type="button" class="anac-btn anac-btn--primary add-experience">
                <i class="fas fa-plus"></i> @lang('trans.add')
            </button>
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        @if (!isset($experience_demandeurs) || $experience_demandeurs->isEmpty())
            {{-- État vide : aucune expérience de vol enregistrée. --}}
            <div class="text-center text-muted py-4">
                <i class="fas fa-plane fa-2x d-block mb-2"></i>
                <p class="mb-3">@lang('trans.no_data')</p>
                <button type="button" class="anac-btn anac-btn--primary add-experience">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('trans.flights_type')</th>
                            <th>@lang('trans.total')</th>
                            <th>@lang('trans.six')</th>
                            <th>@lang('trans.three')</th>
                            <th>@lang('trans.proof')</th>
                            <th class="text-right">@lang('trans.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($experience_demandeurs as $experience)
                            @php
                                // Nom du justificatif raccourci pour rester lisible dans la colonne.
                                $nomJustificatif = $experience->document ? basename($experience->document) : null;
                            @endphp

                            <tr>
                                <td><i class="fas fa-plane text-muted mr-1" aria-hidden="true"></i>{{ $experience->nature }}</td>
                                <td><i class="fas fa-clock text-muted mr-1" aria-hidden="true"></i>{{ $experience->total }}</td>
                                <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $experience->six_mois }}</td>
                                <td><i class="fas fa-calendar-day text-muted mr-1" aria-hidden="true"></i>{{ $experience->trois_mois }}</td>
                                <td>
                                    @if ($nomJustificatif)
                                        {{-- Icône et nom du fichier ouvrent l'aperçu PDF. --}}
                                        <a href="{{ asset('/uploads/' . $experience->document) }}"
                                            target="_blank" rel="noopener"
                                            class="d-inline-flex align-items-center text-decoration-none"
                                            style="gap: .35rem;" title="@lang('trans.view')"
                                            onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $experience->document) }}')">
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
                                        @if (auth()->user()->can('modifierElement', [$demande, $experience]))
                                            <button type="button"
                                                class="btn btn-sm anac-action anac-action--yellow edit-experience"
                                                data-id="{{ $experience->id }}"
                                                data-nature="{{ $experience->nature }}"
                                                data-total="{{ $experience->total }}"
                                                data-six="{{ $experience->six_mois }}"
                                                data-trois="{{ $experience->trois_mois }}"
                                                title="@lang('trans.update')" data-toggle="tooltip"
                                                aria-label="@lang('trans.update')">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm anac-action anac-action--red delete-experience"
                                            data-id="{{ $experience->id }}"
                                            data-nature="{{ $experience->nature }}"
                                            data-total="{{ $experience->total }}"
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

{{-- Modal d'ajout / de modification d'une expérience de vol. --}}
<div class="modal fade" id="experienceModal" tabindex="-1" role="dialog" aria-labelledby="experienceModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="experienceModalLabel">
                    <i class="fas fa-plane"></i> <span id="experienceModalTitle">@lang('trans.add')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="experienceFormErrors" class="alert alert-danger d-none"></div>

                <form id="experienceForm" enctype="multipart/form-data" method="POST">
                    @csrf
                    <input type="hidden" value="{{ $id }}" id="experiences_demande_id" name="demande_id">
                    <input type="hidden" id="experience_edit_id" value="">

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="experience_nature">@lang('trans.flights_type') <span
                                        class="anac-required">*</span></label>
                                <select class="form-control select2" id="experience_nature" name="nature" required>
                                    <option value="Sur tous types d'aéronefs">@lang('trans.all_types')</option>
                                    <option value="Sur les types d'aéronefs exploités par l'employeur">
                                        @lang('trans.employer_operated_types')</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="experience_total">@lang('trans.total') <span
                                        class="anac-required">*</span></label>
                                <input type="number" min="0" class="form-control" id="experience_total" name="total"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="experience_six_mois">@lang('trans.six') <span
                                        class="anac-required">*</span></label>
                                <input type="number" min="0" class="form-control" id="experience_six_mois"
                                    name="six_mois" required>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="experience_trois_mois">@lang('trans.three') <span
                                        class="anac-required">*</span></label>
                                <input type="number" min="0" class="form-control" id="experience_trois_mois"
                                    name="trois_mois" required>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="experience_document">@lang('trans.proof')</label>
                                <input type="file" class="form-control" id="experience_document" name="document"
                                    accept="application/pdf">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" id="cancelExperienceBtn"
                    data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" form="experienceForm" class="anac-btn anac-btn--primary"
                    id="submitExperienceBtn">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Confirmation de suppression d'une expérience de vol. --}}
<div class="modal fade" id="experienceDeleteModal" tabindex="-1" role="dialog"
    aria-labelledby="experienceDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="experienceDeleteLabel">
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

                <div id="experienceDeleteError" class="alert alert-danger d-none"></div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-plane"></i>
                            @lang('trans.flights_type')</span>
                        <span class="anac-detail-value" id="experience-delete-nature">—</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-clock"></i> @lang('trans.total')</span>
                        <span class="anac-detail-value" id="experience-delete-total">—</span>
                    </div>
                </div>

                <input type="hidden" id="experience-delete-id" value="">
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red" id="confirmExperienceDelete">
                    <i class="fas fa-trash"></i> @lang('trans.destroy')
                </button>
            </div>
        </div>
    </div>
</div>
