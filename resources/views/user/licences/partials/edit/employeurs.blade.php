@push('css')
    <style>
        /* Modale « Employeurs » : alignement des champs. */
        #employeurModal .modal-body {
            padding: 1.15rem 1.25rem;
        }

        #employeurModal .form-group {
            margin-bottom: 1rem;
        }
    </style>
@endpush

{{-- Message de succès affiché au-dessus de la carte. --}}
@if (session('employeur_success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> {{ session('employeur_success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="@lang('trans.close')">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <x-anac-card-header icon="fas fa-building" :count="isset($employeur_demandeurs) ? $employeur_demandeurs->count() : 0">
        @lang('trans.employers')

        <x-slot name="actions">
            <button type="button" class="anac-btn anac-btn--primary add-employeur">
                <i class="fas fa-plus"></i> @lang('trans.add')
            </button>
        </x-slot>
    </x-anac-card-header>

    <div class="card-body">
        @if (!isset($employeur_demandeurs) || $employeur_demandeurs->isEmpty())
            {{-- État vide : aucun employeur enregistré. --}}
            <div class="text-center text-muted py-4">
                <i class="fas fa-building fa-2x d-block mb-2"></i>
                <p class="mb-3">@lang('trans.no_data')</p>
                <button type="button" class="anac-btn anac-btn--primary add-employeur">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>@lang('trans.employer')</th>
                            <th>@lang('trans.start_date')</th>
                            <th>@lang('trans.end_date')</th>
                            <th>@lang('trans.role')</th>
                            <th>@lang('trans.proof')</th>
                            <th class="text-right">@lang('trans.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employeur_demandeurs as $employeur_demandeur)
                            <tr>
                                <td><i class="fas fa-building text-muted mr-1" aria-hidden="true"></i>{{ $employeur_demandeur->employeur }}</td>
                                <td><i class="fas fa-calendar-alt text-muted mr-1" aria-hidden="true"></i>{{ $employeur_demandeur->periode_du }}</td>
                                <td><i class="fas fa-calendar-check text-muted mr-1" aria-hidden="true"></i>{{ $employeur_demandeur->periode_au }}</td>
                                <td><i class="fas fa-user-tie text-muted mr-1" aria-hidden="true"></i>{{ $employeur_demandeur->fonction }}</td>
                                <td>
                                    @if ($employeur_demandeur->document)
                                        <a href="{{ asset('/uploads/' . $employeur_demandeur->document) }}"
                                            target="_blank" rel="noopener"
                                            class="d-inline-flex align-items-center text-decoration-none"
                                            style="gap: .35rem;" title="@lang('trans.view')"
                                            onclick="event.preventDefault(); openPdfModal('{{ asset('/uploads/' . $employeur_demandeur->document) }}')">
                                            <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                                            <span class="text-muted small">{{ \Illuminate\Support\Str::limit(basename($employeur_demandeur->document), 15) }}</span>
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
                                        @if (auth()->user()->can('modifierElement', [$demande, $employeur_demandeur]))
                                            <button type="button"
                                                class="btn btn-sm anac-action anac-action--yellow edit-employeur"
                                                data-id="{{ $employeur_demandeur->id }}"
                                                data-employeur="{{ $employeur_demandeur->employeur }}"
                                                data-du="{{ $employeur_demandeur->periode_du }}"
                                                data-au="{{ $employeur_demandeur->periode_au }}"
                                                data-fonction="{{ $employeur_demandeur->fonction }}"
                                                title="@lang('trans.update')" data-toggle="tooltip"
                                                aria-label="@lang('trans.update')">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm anac-action anac-action--red delete-employeur"
                                            data-id="{{ $employeur_demandeur->id }}"
                                            data-employeur="{{ $employeur_demandeur->employeur }}"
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

{{-- Modal d'ajout / de modification d'un employeur. --}}
<div class="modal fade" id="employeurModal" tabindex="-1" role="dialog" aria-labelledby="employeurModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="employeurModalLabel">
                    <i class="fas fa-building"></i> <span id="employeurModalTitle">@lang('trans.add')</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div id="employeurFormErrors" class="alert alert-danger d-none"></div>

                <form id="employeurForm" enctype="multipart/form-data" method="POST">
                    @csrf
                    <input type="hidden" value="{{ $id }}" id="employeurs_demande_id" name="demande_id">
                    <input type="hidden" id="employeur_edit_id" value="">

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="employeur_employeur">@lang('trans.employer') <span
                                        class="anac-required">*</span></label>
                                <input type="text" class="form-control" id="employeur_employeur" name="employeur"
                                    required>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="employeur_fonction">@lang('trans.role') <span
                                        class="anac-required">*</span></label>
                                <input type="text" class="form-control" id="employeur_fonction" name="fonction"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="employeur_periode_du">@lang('trans.start_date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="employeur_periode_du" name="periode_du"
                                    required>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="employeur_periode_au">@lang('trans.end_date') <span
                                        class="anac-required">*</span></label>
                                <input type="date" class="form-control" id="employeur_periode_au" name="periode_au"
                                    required>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="employeur_document">@lang('trans.proof')</label>
                                <input type="file" class="form-control" id="employeur_document" name="document"
                                    accept="application/pdf">
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" id="cancelEmployeurBtn"
                    data-dismiss="modal">@lang('trans.cancel')</button>
                <button type="submit" form="employeurForm" class="anac-btn anac-btn--primary"
                    id="submitEmployeurBtn">
                    <i class="fas fa-plus"></i> @lang('trans.add')
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Confirmation de suppression d'un employeur. --}}
<div class="modal fade" id="employeurDeleteModal" tabindex="-1" role="dialog"
    aria-labelledby="employeurDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="employeurDeleteLabel">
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

                <div id="employeurDeleteError" class="alert alert-danger d-none"></div>

                <div class="anac-detail-list">
                    <div class="anac-detail-row">
                        <span class="anac-detail-label"><i class="fas fa-building"></i>
                            @lang('trans.employer')</span>
                        <span class="anac-detail-value" id="employeur-delete-nom">—</span>
                    </div>
                </div>

                <input type="hidden" id="employeur-delete-id" value="">
            </div>

            <div class="modal-footer">
                <button type="button" class="anac-btn anac-btn--ghost" data-dismiss="modal">
                    <i class="fas fa-times"></i> @lang('trans.cancel')
                </button>
                <button type="button" class="btn anac-action anac-action--red" id="confirmEmployeurDelete">
                    <i class="fas fa-trash"></i> @lang('trans.destroy')
                </button>
            </div>
        </div>
    </div>
</div>
