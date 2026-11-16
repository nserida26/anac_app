@extends('layouts.admin')

@section('title')
    @lang('trans.checklist')
@endsection

@section('contentheader')
    @lang('trans.checklist')
@endsection

@section('contentheaderlink')
    <a href="{{ route('checklists.index') }}"> @lang('trans.checklist') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.checklist')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('checklists.index')" :q="$recherche"
                            :per-page="$perPage" :active-filter-count="$activeFilterCount"
                            filter-target="checklistFiltersModal" create-target="createChecklistModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.numero')</th>
                                        <th scope="col">@lang('trans.libelle')</th>
                                        <th scope="col">@lang('trans.section')</th>
                                        <th scope="col">@lang('trans.ordre_affichage')</th>
                                        <th scope="col">@lang('trans.type_demande')</th>
                                        <th scope="col">@lang('trans.type_licence')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($checklists as $checklist)
                                        <tr>
                                            <td><span class="anac-code">{{ $checklist->numero }}</span></td>
                                            <td>{{ Str::limit($checklist->libelle, 50) }}</td>
                                            <td>{{ $checklist->section ?? '—' }}</td>
                                            <td>{{ $checklist->ordre }}</td>
                                            <td>{{ optional($checklist->typeDemande)->nom_fr ?? '—' }}</td>
                                            <td>{{ optional($checklist->typeLicence)->nom ?? '—' }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('checklists.show', $checklist) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-checklist"
                                                        data-record="{{ json_encode([
                                                            'id' => $checklist->id,
                                                            'numero' => $checklist->numero,
                                                            'index' => $checklist->index,
                                                            'type' => $checklist->type,
                                                            'libelle' => $checklist->libelle,
                                                            'section' => $checklist->section,
                                                            'ordre' => $checklist->ordre,
                                                            'type_demande_id' => $checklist->type_demande_id,
                                                            'type_licence_id' => $checklist->type_licence_id,
                                                        ]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteChecklistModal"
                                                        data-form="#deleteChecklistForm"
                                                        data-detail="#deleteChecklistDetail"
                                                        data-action="{{ route('checklists.destroy', $checklist) }}"
                                                        data-label="{{ $checklist->numero }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7">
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

                    @if ($checklists->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $checklists->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres : type de demande, type de licence et nombre d'éléments par page. --}}
    <x-anac-filter-modal id="checklistFiltersModal" :action="route('checklists.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('checklists.index')">
        <div class="form-group">
            <label for="filter_checklist_type_demande">@lang('trans.type_demande')</label>
            <select name="type_demande" id="filter_checklist_type_demande" class="custom-select">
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
            <label for="filter_checklist_type_licence">@lang('trans.type_licence')</label>
            <select name="type_licence" id="filter_checklist_type_licence" class="custom-select">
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

    {{-- Création groupée sans quitter la liste : même formulaire que la page dédiée. --}}
    <div class="modal fade" id="createChecklistModal" tabindex="-1" role="dialog"
        aria-labelledby="createChecklistModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-check-double" aria-hidden="true"></i>
                        <span id="createChecklistModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    @include('admin.checklists._formulaire')
                </div>
            </div>
        </div>
    </div>

    {{-- Édition sans quitter la liste : champs partagés, action injectée au clic. --}}
    <div class="modal fade" id="editChecklistModal" tabindex="-1" role="dialog"
        aria-labelledby="editChecklistModalLabel" aria-hidden="true"
        data-action-template="{{ route('checklists.update', ['checklist' => '__ID__']) }}">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editChecklistModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editChecklistForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    {{-- Identifiant conservé pour rouvrir la bonne modale après une erreur. --}}
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.checklists._champs', ['checklist' => null])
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

    <x-anac-delete-modal id="deleteChecklistModal" form-id="deleteChecklistForm"
        :message="__('trans.confirm_delete') . ' ?'" :detail-label="__('trans.numero')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editChecklistModal');
            var $formulaireEdition = $('#editChecklistForm');
            var champsEdition = ['numero', 'index', 'type', 'libelle', 'section', 'ordre', 'type_demande_id',
                'type_licence_id'
            ];

            function ouvrirEdition(id) {
                $formulaireEdition.attr(
                    'action',
                    $modaleEdition.attr('data-action-template').replace('__ID__', id)
                );
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            // Édition : la modale est partagée, les valeurs sont injectées au clic
            // depuis l'enregistrement porté par la ligne.
            $('.js-edit-checklist').on('click', function() {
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

                // Erreur d'édition : on rouvre la modale d'édition sur la bonne ligne.
                // Erreur de création : la modale de création reprend les lignes old().
                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createChecklistModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
