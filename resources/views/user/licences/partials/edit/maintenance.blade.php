@push('css')
    <style>
        /* Modale « Maintenance » : alignement des champs. */
        #maintenanceModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #maintenanceModal .form-group {
            margin-bottom: 1rem;
        }
    </style>
@endpush

{{-- Message de succès affiché au-dessus de la carte. --}}
@if (session('maintenance_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> {{ session('maintenance_success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <x-anac-card-header icon="fas fa-tools" :count="isset($experience_maintenance_demandeurs) ? $experience_maintenance_demandeurs->count() : 0">
        @lang('trans.maintenance')

        <x-slot name="actions">
            <button type="button" class="anac-btn anac-btn--primary add-maintenance">
                <i class="fas fa-plus"></i> @lang('trans.add')
            </button>
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        @if (!isset($experience_maintenance_demandeurs) || $experience_maintenance_demandeurs->isEmpty())
            {{-- État vide : aucune expérience de maintenance enregistrée. --}}
            <div class="text-center text-muted py-4">
                <i class="fas fa-tools fa-2x d-block mb-2"></i>
                <p class="mb-3">@lang('trans.no_data')</p>
                <button type="button" class="anac-btn anac-btn--primary add-maintenance">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('trans.start_date')</th>
                            <th>@lang('trans.end_date')</th>
                            <th>@lang('trans.description')</th>
                            <th>@lang('trans.proof')</th>
                            <th class="text-right">@lang('trans.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($experience_maintenance_demandeurs as $experience_maintenance_demandeur)
                            <tr>
                                <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $experience_maintenance_demandeur->date_debut }}</td>
                                <td><i class="fas fa-calendar-check text-muted mr-1" aria-hidden="true"></i>{{ $experience_maintenance_demandeur->date_fin }}</td>
                                <td><i class="fas fa-align-left text-muted mr-1" aria-hidden="true"></i>{{ $experience_maintenance_demandeur->description_maintenance }}</td>
                                <td>
                                    @if ($experience_maintenance_demandeur->document)
                                        <a href="{{ asset('/uploads/' . $experience_maintenance_demandeur->document) }}"
                                            target="_blank" rel="noopener"
                                            class="d-inline-flex align-items-center text-decoration-none"
                                            style="gap: .35rem;" title="@lang('trans.view')"
                                            onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $experience_maintenance_demandeur->document) }}')">
                                            <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                                            <span class="text-muted small">{{ \Illuminate\Support\Str::limit(basename($experience_maintenance_demandeur->document), 15) }}</span>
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
                                        @if (auth()->user()->can('modifierElement', [$demande, $experience_maintenance_demandeur]))
                                            <button type="button"
                                                class="btn btn-sm anac-action anac-action--yellow edit-maintenance"
                                                data-id="{{ $experience_maintenance_demandeur->id }}"
                                                data-debut="{{ $experience_maintenance_demandeur->date_debut }}"
                                                data-fin="{{ $experience_maintenance_demandeur->date_fin }}"
                                                data-description="{{ $experience_maintenance_demandeur->description_maintenance }}"
                                                title="@lang('trans.update')" data-toggle="tooltip"
                                                aria-label="@lang('trans.update')">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm anac-action anac-action--red delete-maintenance"
                                            data-id="{{ $experience_maintenance_demandeur->id }}"
                                            data-debut="{{ $experience_maintenance_demandeur->date_debut }}"
                                            data-fin="{{ $experience_maintenance_demandeur->date_fin }}"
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

{{-- Modal d'ajout / de modification d'une expérience de maintenance. --}}
<div class="modal fade" id="maintenanceModal" tabindex="-1" role="dialog"
    aria-labelledby="maintenanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="maintenanceModalLabel">
                    <i class="fas fa-tools"></i> <span id="maintenanceModalTitle">@lang('trans.add')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="maintenanceFormErrors" class="alert alert-danger d-none"></div>

                <form id="maintenanceForm" enctype="multipart/form-data" method="POST">
                    @csrf
                    <input type="hidden" value="{{ $id }}" id="maintenance_demande_id" name="demande_id">
                    <input type="hidden" id="maintenance_edit_id" name="maintenance_id" value="">

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="maintenance_date_debut">@lang('trans.start_date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="maintenance_date_debut" name="date_debut"
                                    required>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="maintenance_date_fin">@lang('trans.end_date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="maintenance_date_fin" name="date_fin"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label for="maintenance_description">@lang('trans.description') <span
                                        class="anac-required">*</span></label>
                                <textarea class="form-control" id="maintenance_description"
                                    name="description_maintenance" rows="3" required></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="maintenance_document">@lang('trans.proof')</label>
                                <input type="file" class="form-control" id="maintenance_document" name="document"
                                    accept="application/pdf">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" id="cancelMaintenanceBtn"
                    data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" form="maintenanceForm" class="anac-btn anac-btn--primary"
                    id="submitMaintenanceBtn">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Confirmation de suppression d'une expérience de maintenance. --}}
<div class="modal fade" id="maintenanceDeleteModal" tabindex="-1" role="dialog"
    aria-labelledby="maintenanceDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="maintenanceDeleteLabel">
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

                <div id="maintenanceDeleteError" class="alert alert-danger d-none"></div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-alt"></i>
                            @lang('trans.start_date')</span>
                        <span class="anac-detail-value" id="maintenance-delete-debut">—</span>
                    </div>
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-calendar-check"></i>
                            @lang('trans.end_date')</span>
                        <span class="anac-detail-value" id="maintenance-delete-fin">—</span>
                    </div>
                </div>

                <input type="hidden" id="maintenance-delete-id" value="">
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red" id="confirmMaintenanceDelete">
                    <i class="fas fa-trash"></i> @lang('trans.destroy')
                </button>
            </div>
        </div>
    </div>
</div>
