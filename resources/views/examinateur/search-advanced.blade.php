@extends('examinateur.layouts.app')
@section('title')
    @lang('trans.dashboard_examiner')
@endsection
@section('contentheader')
    @lang('trans.dashboard_examiner')
@endsection
@section('contentheaderlink')
    <a href="{{route('examinateur')}}">
        @lang('trans.dashboard_examiner') </a>
@endsection
@section('contentheaderactive')
    @lang('trans.dashboard_examiner')
@endsection
@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">🔍 Recherche avancée - Demandeur par Licence</h4>
                </div>
                <div class="card-body">
                    
                    {{-- Recherche rapide commune : nom ou n° de licence, 2 caractères --}}
                    <x-recherche-titulaire :url="route('examinateur.search-autocomplete')" id="rechercheExamen" label="Recherche rapide" />

                    <hr class="my-4">
                    
                    <!-- Filtres avancés -->
                    <h5 class="mb-3">📋 Filtres avancés</h5>
                    <form id="advanced_search_form" class="mb-4">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Numéro de licence</label>
                                    <input type="text" name="licence_number" id="licence_number" class="form-control" placeholder="Ex: ATC, PNC...">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Nom / Prénom du demandeur</label>
                                    <input type="text" name="name" id="name" class="form-control" placeholder="Nom ou prénom...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Type de licence</label>
                                    <select name="licence_type" id="licence_type" class="form-control">
                                        <option value="all">Tous les types</option>
                                        @isset($licenceTypes)
                                            @foreach($licenceTypes as $type)
                                                <option value="{{ $type }}">{{ $type }}</option>
                                            @endforeach
                                        @endisset
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-1">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fa fa-filter"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <!-- Résultats de recherche avancée -->
                    <div id="advanced_results">
                        <div class="text-center py-5" id="initial_message">
                            <i class="fa fa-search fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Utilisez la recherche rapide ou les filtres avancés pour trouver un demandeur</p>
                        </div>
                        <div id="results_container" style="display: none;"></div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
</div>

@push('custom')
<script>
$(document).ready(function() {
    // Lien « attribuer un examen » d'un titulaire (n° de licence en paramètre)
    var urlCreation = @json(url('examinateur/create'));
    function lienExamen(id, licence) {
        return urlCreation + '/' + encodeURIComponent(id) + '?licence=' + encodeURIComponent(licence || '');
    }
    // Échappement HTML des données affichées
    function esc(texte) {
        return $('<div>').text(texte == null ? '' : texte).html();
    }

    $(document).on('titulaire:choisi', function (e, titulaire, composant) {
        if (composant === 'rechercheExamen') {
            window.location.href = lienExamen(titulaire.id, titulaire.licence_number);
        }
    });

    // Recherche avancée
    $('#advanced_search_form').on('submit', function(e) {
        e.preventDefault();
        
        const formData = $(this).serialize();
        
        $('#initial_message').hide();
        $('#results_container').html('<div class="text-center"><div class="spinner-border text-primary"></div></div>').show();
        
        $.ajax({
            url: '{{ route("examinateur.advanced-search") }}',
            method: 'GET',
            data: formData,
            success: function(response) {
                if (response.demandeurs.data.length === 0) {
                    $('#results_container').html(`
                        <div class="alert alert-warning">
                            <i class="fa fa-exclamation-triangle"></i> Aucun demandeur trouvé avec ces critères
                        </div>
                    `);
                    return;
                }
                
                let html = '<div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr>';
                html += '<th>Photo</th><th>Nom complet</th><th>Date naissance</th><th>Numéro licence</th><th>Type licence</th><th>Actions</th>';
                html += '</tr></thead><tbody>';
                
                response.demandeurs.data.forEach(function(demandeur) {
                    const photoUrl = demandeur.photo ? '/uploads/' + demandeur.photo : '/images/default-avatar.png';
                    const licenceNumber = demandeur.licence ? demandeur.licence.numero_licence : 'Aucune licence';
                    const licenceType = demandeur.licence ? demandeur.licence.type_licence : 'N/A';
                    
                    html += `<tr>
                        <td class="text-center"><img src="${photoUrl}" width="50" height="50" class="rounded-circle" style="object-fit: cover;"></td>
                        <td><strong>${esc(demandeur.np)}</strong></td>
                        <td>${esc(demandeur.date_naissance || 'N/A')}</td>
                        <td><code>${esc(licenceNumber)}</code></td>
                        <td><span class="badge badge-info">${esc(licenceType)}</span></td>
                        <td>
                            <a href="${lienExamen(demandeur.id, licenceNumber)}" 
                               class="btn btn-sm btn-success">
                                <i class="fa fa-stethoscope"></i> Attribuer examen
                            </a>
                        </td>
                    </tr>`;
                });
                
                html += '</tbody></table></div>';
                
                // Ajouter la pagination
                //if (response.demandeurs.links) {
                    //html += '<div class="d-flex justify-content-center">' + response.demandeurs.links + '</div>';
                //}
                
                $('#results_container').html(html);
            },
            error: function() {
                $('#results_container').html(`
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle"></i> Une erreur est survenue lors de la recherche
                    </div>
                `);
            }
        });
    });
});
</script>
@endpush
@push('css')
<style>
.hover-shadow {
    transition: box-shadow 0.3s ease;
}
.hover-shadow:hover {
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}
.result-card {
    cursor: pointer;
    transition: all 0.3s ease;
}
.result-card:hover {
    background-color: #f8f9fa;
}
</style>
@endpush
@endsection