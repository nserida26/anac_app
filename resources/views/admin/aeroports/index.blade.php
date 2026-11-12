@extends('layouts.admin')

@section('title')
    Aéroports
@endsection

@section('contentheader')
    Aéroports
@endsection

@section('contentheaderlink')
    <a href="{{ route('aeroports.index') }}"> Aéroports </a>
@endsection

@section('contentheaderactive')
    Aéroports
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    {{-- Barre d'outils : recherche et filtres à gauche, actions à droite. --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <form method="GET" action="{{ route('aeroports.index') }}"
                            class="form-inline flex-grow-1 mb-0">
                            <input type="text" name="search" value="{{ request('search') }}"
                                class="form-control form-control-sm mr-2 mb-2" placeholder="Rechercher un aéroport..."
                                aria-label="Rechercher">

                            {{-- Tri et pays conservés lors d'une nouvelle recherche. --}}
                            @if (request()->filled('pays_id'))
                                <input type="hidden" name="pays_id" value="{{ request('pays_id') }}">
                            @endif
                            @if (request()->filled('sort'))
                                <input type="hidden" name="sort" value="{{ request('sort') }}">
                            @endif
                            @if (request()->filled('direction'))
                                <input type="hidden" name="direction" value="{{ request('direction') }}">
                            @endif

                            <button type="submit" class="btn btn-sm btn-primary mr-2 mb-2">
                                <i class="fas fa-search" aria-hidden="true"></i> Rechercher
                            </button>

                            <button type="button" class="btn btn-sm anac-filter-btn mr-2 mb-2" data-toggle="modal"
                                data-target="#aeroportFiltersModal">
                                <i class="fas fa-filter" aria-hidden="true"></i> Filtrer
                                @if (request()->filled('pays_id') || request()->filled('sort') || request()->filled('direction'))
                                    <span class="badge ml-1">1</span>
                                @endif
                            </button>

                            @if (request()->filled('search') || request()->filled('pays_id') || request()->filled('sort') || request()->filled('direction'))
                                <a href="{{ route('aeroports.index') }}"
                                    class="btn btn-sm btn-outline-secondary mb-2">
                                    <i class="fas fa-times" aria-hidden="true"></i> Réinitialiser
                                </a>
                            @endif
                        </form>

                        <div class="d-flex align-items-center mb-2">
                            <a href="{{ route('aeroports.export') }}" class="btn btn-sm btn-outline-secondary mr-2"
                                data-toggle="tooltip" title="Exporter en CSV" aria-label="Exporter">
                                <i class="fas fa-file-export" aria-hidden="true"></i>
                            </a>

                            <button type="button" class="btn btn-sm btn-outline-secondary mr-2" data-toggle="modal"
                                data-target="#importModal" title="Importer un CSV" aria-label="Importer">
                                <i class="fas fa-file-import" aria-hidden="true"></i>
                            </button>

                            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal"
                                data-target="#createRecordModal">
                                <i class="fas fa-plus" aria-hidden="true"></i> Créer un aéroport
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table anac-table">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 60px;">ID</th>
                                    <th scope="col">Aéroport</th>
                                    <th scope="col">Codes</th>
                                    <th scope="col">Ville</th>
                                    <th scope="col">Pays</th>
                                    <th scope="col">Coordonnées</th>
                                    <th scope="col" class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($aeroports as $aeroport)
                                    <tr>
                                        <td class="text-muted">#{{ str_pad($aeroport->id, 3, '0', STR_PAD_LEFT) }}</td>
                                        <td>
                                            <span class="anac-code">{{ $aeroport->nom }}</span>
                                            @if ($aeroport->latitude && $aeroport->longitude)
                                                <i class="fas fa-map-marker-alt text-muted ml-1"
                                                    title="Coordonnées renseignées" aria-hidden="true"></i>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge--neutral">{{ $aeroport->codeIATA }}</span>
                                            <span class="badge badge--neutral">{{ $aeroport->codeICAO }}</span>
                                        </td>
                                        <td>{{ $aeroport->ville ?? '—' }}</td>
                                        <td>{{ optional($aeroport->pays)->nom ?? '—' }}</td>
                                        <td>
                                            @if ($aeroport->latitude && $aeroport->longitude)
                                                <span class="text-muted small">{{ $aeroport->latitude }},
                                                    {{ $aeroport->longitude }}</span>
                                            @else
                                                <span class="text-muted">&mdash;</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="anac-actions justify-content-end">
                                                <button type="button"
                                                    class="btn anac-action anac-action--grey js-view-record"
                                                    data-nom="{{ $aeroport->nom }}"
                                                    data-iata="{{ $aeroport->codeIATA }}"
                                                    data-icao="{{ $aeroport->codeICAO }}"
                                                    data-ville="{{ $aeroport->ville }}"
                                                    data-pays="{{ optional($aeroport->pays)->nom }}"
                                                    data-lat="{{ $aeroport->latitude }}"
                                                    data-lng="{{ $aeroport->longitude }}"
                                                    data-cree="{{ $aeroport->created_at ? $aeroport->created_at->format('d/m/Y') : '' }}"
                                                    data-toggle="tooltip" title="Voir" aria-label="Voir">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--blue js-edit-record"
                                                    data-action="{{ route('aeroports.update', $aeroport) }}"
                                                    data-nom="{{ $aeroport->nom }}"
                                                    data-iata="{{ $aeroport->codeIATA }}"
                                                    data-icao="{{ $aeroport->codeICAO }}"
                                                    data-ville="{{ $aeroport->ville }}"
                                                    data-pays="{{ $aeroport->pays_id }}"
                                                    data-lat="{{ $aeroport->latitude }}"
                                                    data-lng="{{ $aeroport->longitude }}"
                                                    data-toggle="tooltip" title="Modifier" aria-label="Modifier">
                                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                                </button>

                                                <button type="button"
                                                    class="btn anac-action anac-action--red js-delete-record"
                                                    data-action="{{ route('aeroports.destroy', $aeroport) }}"
                                                    data-name="{{ $aeroport->nom }}" data-toggle="tooltip"
                                                    title="Supprimer" aria-label="Supprimer">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="anac-empty">
                                                <i class="fas fa-plane-slash" aria-hidden="true"></i>
                                                <p class="mb-0">Aucun aéroport trouvé</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($aeroports->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $aeroports->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Consultation d'un aéroport. --}}
    <div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="viewRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewRecordModalLabel">
                        <i class="fas fa-plane-departure" aria-hidden="true"></i> Aéroport :
                        <span class="anac-modal__code" id="view_nom"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="anac-detail-list">
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-plane" aria-hidden="true"></i> Code IATA</span>
                            <span class="anac-detail-value" id="view_iata"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-plane" aria-hidden="true"></i> Code ICAO</span>
                            <span class="anac-detail-value" id="view_icao"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-city" aria-hidden="true"></i> Ville</span>
                            <span class="anac-detail-value" id="view_ville"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-globe-africa" aria-hidden="true"></i> Pays</span>
                            <span class="anac-detail-value" id="view_pays"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Coordonnées</span>
                            <span class="anac-detail-value" id="view_coords"></span>
                        </div>
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-calendar" aria-hidden="true"></i> Créé le</span>
                            <span class="anac-detail-value" id="view_cree"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Création d'un aéroport. --}}
    <div class="modal fade" id="createRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="createRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="createRecordModalLabel">
                        <i class="fas fa-plus" aria-hidden="true"></i> Créer un aéroport
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('aeroports.store') }}">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="create_nom">Nom <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nom') is-invalid @enderror"
                                id="create_nom" name="nom" value="{{ old('nom') }}" maxlength="100" required
                                autocomplete="off">
                            @error('nom')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="create_codeIATA">Code IATA <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('codeIATA') is-invalid @enderror"
                                    id="create_codeIATA" name="codeIATA" value="{{ old('codeIATA') }}" maxlength="3"
                                    required autocomplete="off" placeholder="DLA">
                                @error('codeIATA')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="create_codeICAO">Code ICAO <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('codeICAO') is-invalid @enderror"
                                    id="create_codeICAO" name="codeICAO" value="{{ old('codeICAO') }}" maxlength="4"
                                    required autocomplete="off" placeholder="FKKD">
                                @error('codeICAO')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="create_ville">Ville <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('ville') is-invalid @enderror"
                                    id="create_ville" name="ville" value="{{ old('ville') }}" maxlength="100"
                                    required autocomplete="off">
                                @error('ville')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="create_pays_id">Pays <span class="text-danger">*</span></label>
                                <select class="form-control @error('pays_id') is-invalid @enderror"
                                    id="create_pays_id" name="pays_id" required>
                                    <option value="">Sélectionner un pays</option>
                                    @foreach ($pays as $pay)
                                        <option value="{{ $pay->id }}"
                                            {{ (string) old('pays_id') === (string) $pay->id ? 'selected' : '' }}>
                                            {{ $pay->nom }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('pays_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-row mb-0">
                            <div class="form-group col-md-6">
                                <label for="create_latitude">Latitude</label>
                                <input type="number" step="0.000001" min="-90" max="90"
                                    class="form-control @error('latitude') is-invalid @enderror" id="create_latitude"
                                    name="latitude" value="{{ old('latitude') }}" placeholder="-90 à 90">
                                @error('latitude')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-group col-md-6">
                                <label for="create_longitude">Longitude</label>
                                <input type="number" step="0.000001" min="-180" max="180"
                                    class="form-control @error('longitude') is-invalid @enderror" id="create_longitude"
                                    name="longitude" value="{{ old('longitude') }}" placeholder="-180 à 180">
                                @error('longitude')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> Annuler
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Créer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Édition d'un aéroport : champs remplis par le script depuis la ligne cliquée. --}}
    <div class="modal fade" id="editRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="editRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRecordModalLabel">
                        <i class="fas fa-pen" aria-hidden="true"></i> Modifier l'aéroport
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editRecordForm" method="POST" action="#">
                    @csrf
                    @method('PUT')

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_nom">Nom <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_nom" name="nom" maxlength="100"
                                required autocomplete="off">
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="edit_codeIATA">Code IATA <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_codeIATA" name="codeIATA"
                                    maxlength="3" required autocomplete="off">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="edit_codeICAO">Code ICAO <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_codeICAO" name="codeICAO"
                                    maxlength="4" required autocomplete="off">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="edit_ville">Ville <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_ville" name="ville" maxlength="100"
                                    required autocomplete="off">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="edit_pays_id">Pays <span class="text-danger">*</span></label>
                                <select class="form-control" id="edit_pays_id" name="pays_id" required>
                                    <option value="">Sélectionner un pays</option>
                                    @foreach ($pays as $pay)
                                        <option value="{{ $pay->id }}">{{ $pay->nom }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-row mb-0">
                            <div class="form-group col-md-6">
                                <label for="edit_latitude">Latitude</label>
                                <input type="number" step="0.000001" min="-90" max="90" class="form-control"
                                    id="edit_latitude" name="latitude">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="edit_longitude">Longitude</label>
                                <input type="number" step="0.000001" min="-180" max="180" class="form-control"
                                    id="edit_longitude" name="longitude">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> Annuler
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modale des filtres : pays, tri et sens. --}}
    <div class="modal fade" id="aeroportFiltersModal" tabindex="-1" role="dialog"
        aria-labelledby="aeroportFiltersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="aeroportFiltersModalLabel">
                        <i class="fas fa-filter" aria-hidden="true"></i> Filtres
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('aeroports.index') }}">
                    <input type="hidden" name="search" value="{{ request('search') }}">

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="filter_pays_id">Pays</label>
                            <select name="pays_id" id="filter_pays_id" class="form-control">
                                <option value="">Tous les pays</option>
                                @foreach ($pays as $pay)
                                    <option value="{{ $pay->id }}"
                                        {{ (string) request('pays_id') === (string) $pay->id ? 'selected' : '' }}>
                                        {{ $pay->nom }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-row mb-0">
                            <div class="form-group col-md-6">
                                <label for="filter_sort">Trier par</label>
                                <select name="sort" id="filter_sort" class="form-control">
                                    <option value="nom" {{ request('sort', 'nom') === 'nom' ? 'selected' : '' }}>Nom
                                    </option>
                                    <option value="codeIATA" {{ request('sort') === 'codeIATA' ? 'selected' : '' }}>Code
                                        IATA</option>
                                    <option value="codeICAO" {{ request('sort') === 'codeICAO' ? 'selected' : '' }}>Code
                                        ICAO</option>
                                    <option value="ville" {{ request('sort') === 'ville' ? 'selected' : '' }}>Ville
                                    </option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="filter_direction">Sens</label>
                                <select name="direction" id="filter_direction" class="form-control">
                                    <option value="asc" {{ request('direction', 'asc') === 'asc' ? 'selected' : '' }}>
                                        Croissant</option>
                                    <option value="desc" {{ request('direction') === 'desc' ? 'selected' : '' }}>
                                        Décroissant</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <a href="{{ route('aeroports.index') }}" class="btn btn-outline-secondary mr-auto">
                            <i class="fas fa-times" aria-hidden="true"></i> Réinitialiser
                        </a>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check" aria-hidden="true"></i> Appliquer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Import CSV. --}}
    <div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title" id="importModalLabel">
                        <i class="fas fa-file-import" aria-hidden="true"></i> Importer des aéroports
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form action="{{ route('aeroports.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="modal-body">
                        <div class="form-group">
                            <label for="import_file">Fichier CSV</label>
                            <input type="file" name="file" id="import_file" class="form-control-file"
                                accept=".csv,.txt" required>
                            <small class="form-text text-muted">
                                Format attendu : nom,codeIATA,codeICAO,pays_id,ville,latitude,longitude
                            </small>
                        </div>

                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle" aria-hidden="true"></i>
                            Téléchargez le
                            <a href="{{ asset('templates/aeroports_template.csv') }}" target="_blank">
                                modèle de fichier CSV
                            </a>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload" aria-hidden="true"></i> Importer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Confirmation de suppression. --}}
    <div class="modal fade" id="deleteRecordModal" tabindex="-1" role="dialog"
        aria-labelledby="deleteRecordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal anac-modal--danger">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteRecordModalLabel">
                        <i class="fas fa-trash" aria-hidden="true"></i> Supprimer
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Cette action supprime définitivement l'aéroport. Confirmez-vous ?</p>
                    <p class="mb-0 text-muted">
                        Aéroport : <span class="anac-modal__code" id="deleteRecordName"></span>
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times" aria-hidden="true"></i> Annuler
                    </button>
                    <form id="deleteRecordForm" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash" aria-hidden="true"></i> Supprimer
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if (session('import_errors'))
        <div class="modal fade" id="importErrorsModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content anac-modal anac-modal--danger">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Erreurs d'import
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2"><strong>Certaines lignes n'ont pas pu être importées :</strong></p>
                        <ul class="list-group">
                            @foreach (session('import_errors') as $error)
                                <li class="list-group-item list-group-item-danger">{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('custom')
    <script>
        $(function() {
            $('[data-toggle="tooltip"]').tooltip({
                container: 'body',
                trigger: 'hover'
            });

            $('#createRecordModal').on('show.bs.modal', function() {
                $(this).find('form')[0].reset();
                $('#create_pays_id').val('');
            });

            $('.js-view-record').on('click', function() {
                var $el = $(this);
                var empty = '—';
                var lat = $el.attr('data-lat');
                var lng = $el.attr('data-lng');

                $('#view_nom').text($el.attr('data-nom') || empty);
                $('#view_iata').text($el.attr('data-iata') || empty);
                $('#view_icao').text($el.attr('data-icao') || empty);
                $('#view_ville').text($el.attr('data-ville') || empty);
                $('#view_pays').text($el.attr('data-pays') || empty);
                $('#view_coords').text(lat && lng ? lat + ', ' + lng : empty);
                $('#view_cree').text($el.attr('data-cree') || empty);

                $('#viewRecordModal').modal('show');
            });

            $('.js-edit-record').on('click', function() {
                var $el = $(this);

                $('#editRecordForm').attr('action', $el.attr('data-action'));
                $('#edit_nom').val($el.attr('data-nom'));
                $('#edit_codeIATA').val($el.attr('data-iata'));
                $('#edit_codeICAO').val($el.attr('data-icao'));
                $('#edit_ville').val($el.attr('data-ville'));
                $('#edit_pays_id').val($el.attr('data-pays'));
                $('#edit_latitude').val($el.attr('data-lat'));
                $('#edit_longitude').val($el.attr('data-lng'));

                $('#editRecordModal').modal('show');
            });

            $('.js-delete-record').on('click', function() {
                $('#deleteRecordForm').attr('action', $(this).data('action'));
                $('#deleteRecordName').text($(this).data('name'));
                $('#deleteRecordModal').modal('show');
            });

            @if (session('import_errors'))
                $('#importErrorsModal').modal('show');
            @endif
        });
    </script>
@endpush
