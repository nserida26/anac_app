@extends('layouts.admin')

@section('title')
    @lang('trans.type-applications')
@endsection

@section('contentheader')
    @lang('trans.type-applications')
@endsection

@section('contentheaderlink')
    <a href="{{ route('type-demandes.index') }}"> @lang('trans.type-applications') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.type-applications')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        {{-- Recherche et filtres à gauche, création à droite : le patron
                             est porté par le composant partagé des listes. --}}
                        <x-anac-list-toolbar :action="route('type-demandes.index')" :q="$recherche"
                            :per-page="$perPage" filter-target="typeDemandeFiltersModal"
                            create-target="createTypeDemandeModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.name_fr')</th>
                                        <th scope="col">@lang('trans.name_en')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($typeDemandes as $typeDemande)
                                        <tr>
                                            <td>{{ $typeDemande->nom_fr }}</td>
                                            <td>{{ $typeDemande->nom_en }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('type-demandes.show', $typeDemande) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-type-demande"
                                                        data-id="{{ $typeDemande->id }}"
                                                        data-nom-fr="{{ $typeDemande->nom_fr }}"
                                                        data-nom-en="{{ $typeDemande->nom_en }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteTypeDemandeModal"
                                                        data-form="#deleteTypeDemandeForm"
                                                        data-detail="#deleteTypeDemandeDetail"
                                                        data-action="{{ route('type-demandes.destroy', $typeDemande) }}"
                                                        data-label="{{ $typeDemande->nom_fr }}"
                                                        aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">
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

                    @if ($typeDemandes->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $typeDemandes->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Filtres : la recherche porte sur le nom français et le nom anglais. --}}
    <x-anac-filter-modal id="typeDemandeFiltersModal" :action="route('type-demandes.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('type-demandes.index')" />

    {{-- Création sans quitter la liste : mêmes champs que la page dédiée (_champs). --}}
    <div class="modal fade" id="createTypeDemandeModal" tabindex="-1" role="dialog"
        aria-labelledby="createTypeDemandeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-folder-plus" aria-hidden="true"></i>
                        <span id="createTypeDemandeModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createTypeDemandeForm" method="POST" action="{{ route('type-demandes.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.type-demandes._champs', ['typeDemande' => null])
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Édition sans quitter la liste : champs partagés, action injectée au clic. --}}
    <div class="modal fade" id="editTypeDemandeModal" tabindex="-1" role="dialog"
        aria-labelledby="editTypeDemandeModalLabel" aria-hidden="true"
        data-action-template="{{ route('type-demandes.update', ['type_demande' => '__ID__']) }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editTypeDemandeModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editTypeDemandeForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    {{-- Identifiant conservé pour rouvrir la bonne modale après une erreur. --}}
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.type-demandes._champs', ['typeDemande' => null])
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

    <x-anac-delete-modal id="deleteTypeDemandeModal" form-id="deleteTypeDemandeForm"
        :detail-label="__('trans.name')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editTypeDemandeModal');
            var $formulaireEdition = $('#editTypeDemandeForm');

            // Édition : la modale est partagée par toutes les lignes, son action et
            // ses valeurs sont injectées au clic depuis la ligne concernée.
            $('.js-edit-type-demande').on('click', function() {
                var $bouton = $(this);

                $formulaireEdition.attr(
                    'action',
                    $modaleEdition.attr('data-action-template').replace('__ID__', $bouton.attr('data-id'))
                );
                $formulaireEdition.find('[name="_record_id"]').val($bouton.attr('data-id'));
                $formulaireEdition.find('[name="nom_fr"]').val($bouton.attr('data-nom-fr'));
                $formulaireEdition.find('[name="nom_en"]').val($bouton.attr('data-nom-en'));

                $modaleEdition.modal('show');
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                // Erreur d'édition : on rouvre la modale d'édition sur la bonne ligne,
                // dont les champs ont déjà été réinjectés par old().
                if (idEdition) {
                    $formulaireEdition.attr(
                        'action',
                        $modaleEdition.attr('data-action-template').replace('__ID__', idEdition)
                    );
                    $modaleEdition.modal('show');
                } else {
                    // Erreur de création : la modale de création se rouvre avec les
                    // valeurs saisies, old() les ayant déjà réinjectées dans _champs.
                    $('#createTypeDemandeModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
