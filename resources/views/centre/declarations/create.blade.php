@extends('centre.layouts.app')

@section('title')
    @lang('trans.declarer_formation')
@endsection

@section('contentheader')
    @lang('trans.declarer_formation')
@endsection

@section('contentheaderlink')
    <a href="{{ route('centre.declarations.index') }}">@lang('trans.mes_declarations')</a>
@endsection

@section('contentheaderactive')
    @lang('trans.declarer_formation')
@endsection

@php
    // Participants à réafficher (après une erreur de validation) ou titulaire présélectionné.
    $initiaux = old('participants', $titulaire ? [['type' => 'titulaire', 'demandeur_id' => $titulaire->id]] : []);
    $nomsTitulaires = \App\Models\Demandeur::with('licence')
        ->whereIn('id', collect($initiaux)->pluck('demandeur_id')->filter())
        ->get()
        ->mapWithKeys(fn ($d) => [$d->id => ['np' => $d->np, 'licence_number' => optional($d->licence)->numero_licence]]);
@endphp

@section('content')
<form action="{{ route('centre.store') }}" method="POST" enctype="multipart/form-data" id="formDeclaration">
    @csrf
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-graduation-cap"></i> @lang('trans.formation')</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="type_formation_id">@lang('trans.type_formation') <span class="text-danger">*</span></label>
                    <select name="type_formation_id" id="type_formation_id" class="form-control" required>
                        <option value="">—</option>
                        @foreach ($typeFormations as $type)
                            <option value="{{ $type->id }}" {{ (int) old('type_formation_id') === $type->id ? 'selected' : '' }}>{{ $type->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="type_licence_id">@lang('trans.type_licence')</label>
                    <select name="type_licence_id" id="type_licence_id" class="form-control">
                        <option value="">—</option>
                        @foreach ($typeLicences as $type)
                            <option value="{{ $type->id }}" {{ (int) old('type_licence_id') === $type->id ? 'selected' : '' }}>{{ $type->nom }} – {{ $type->fr }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="intitule">@lang('trans.intitule')</label>
                    <input type="text" name="intitule" id="intitule" class="form-control" maxlength="255" value="{{ old('intitule') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label for="date_formation">@lang('trans.date_formation') <span class="text-danger">*</span></label>
                    <input type="date" name="date_formation" id="date_formation" class="form-control" required value="{{ old('date_formation') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label for="lieu">@lang('trans.lieu')</label>
                    <input type="text" name="lieu" id="lieu" class="form-control" maxlength="255" value="{{ old('lieu') }}">
                </div>
                @if ($dispositifs->isNotEmpty())
                    <div class="col-md-4 form-group">
                        <label for="dispositif_formation_id">@lang('trans.training_devices')</label>
                        <select name="dispositif_formation_id" id="dispositif_formation_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($dispositifs as $dispositif)
                                <option value="{{ $dispositif->id }}" {{ (int) old('dispositif_formation_id') === $dispositif->id ? 'selected' : '' }}>
                                    {{ optional($dispositif->simulateur)->libelle ?? $dispositif->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                {{-- Un instructeur (personne physique) n'a pas de personnel rattaché : listes vides, champs masqués --}}
                @if ($instructeurs->isNotEmpty())
                    <div class="col-md-4 form-group">
                        <label for="instructeur_id">@lang('trans.instructor')</label>
                        <select name="instructeur_id" id="instructeur_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($instructeurs as $instructeur)
                                <option value="{{ $instructeur->id }}" {{ (int) old('instructeur_id') === $instructeur->id ? 'selected' : '' }}>{{ $instructeur->nom }} {{ $instructeur->prenom }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($examinateurs->isNotEmpty())
                    <div class="col-md-4 form-group">
                        <label for="examinateur_id">@lang('trans.examiner')</label>
                        <select name="examinateur_id" id="examinateur_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($examinateurs as $examinateur)
                                <option value="{{ $examinateur->id }}" {{ (int) old('examinateur_id') === $examinateur->id ? 'selected' : '' }}>{{ $examinateur->nom }} {{ $examinateur->prenom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group" id="blocRapport">
                        <label for="rapport">@lang('trans.rapport_examen') (PDF) <span class="text-danger">*</span></label>
                        <input type="file" name="rapport" id="rapport" class="form-control" accept="application/pdf">
                    </div>
                @endif
                <div class="col-md-4 form-group">
                    <label for="document">@lang('trans.document_declaration') (PDF) <span class="text-danger">*</span></label>
                    <input type="file" name="document" id="document" class="form-control" accept="application/pdf" required>
                    <small class="form-text text-muted">@lang('trans.document_declaration_aide')</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-users"></i> @lang('trans.participants')</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <x-recherche-titulaire :url="route('centre.recherche.titulaires')" id="rechercheParticipant" :label="__('trans.ajouter_titulaire')" />
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary mb-3 w-100" id="ajouterNonTitulaire">
                        <i class="fas fa-user-plus"></i> @lang('trans.ajouter_non_titulaire')
                    </button>
                </div>
            </div>
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>@lang('trans.participant')</th>
                        <th>@lang('trans.attestation_individuelle')</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="listeParticipants"></tbody>
            </table>
            <p class="text-muted mb-0" id="aucunParticipant">@lang('trans.declaration_sans_participant')</p>
        </div>
        <div class="card-footer text-right">
            <a href="{{ route('centre.declarations.index') }}" class="btn btn-secondary">@lang('trans.cancel')</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> @lang('trans.envoyer_au_pel')</button>
        </div>
    </div>
</form>

{{-- Modèles de lignes (clonés en JS ; __i__ = rang du participant) --}}
<template id="modeleTitulaire">
    <tr>
        <td>
            <input type="hidden" name="participants[__i__][type]" value="titulaire">
            <input type="hidden" name="participants[__i__][demandeur_id]" class="js-demandeur">
            <strong class="js-nom"></strong> <small class="text-muted js-licence"></small>
            <span class="badge badge-primary">@lang('trans.titulaire')</span>
        </td>
        <td><input type="file" name="participants[__i__][attestation]" class="form-control form-control-sm" accept="application/pdf"></td>
        <td><button type="button" class="btn btn-outline-danger btn-sm js-retirer"><i class="fas fa-trash"></i></button></td>
    </tr>
</template>
<template id="modeleNonTitulaire">
    <tr>
        <td>
            <input type="hidden" name="participants[__i__][type]" value="non_titulaire">
            <span class="badge badge-secondary mb-1">@lang('trans.non_titulaire')</span>
            <div class="form-row">
                <div class="col"><input type="text" name="participants[__i__][nom]" class="form-control form-control-sm js-nom" placeholder="@lang('trans.nom')" required maxlength="100"></div>
                <div class="col"><input type="text" name="participants[__i__][prenom]" class="form-control form-control-sm js-prenom" placeholder="@lang('trans.prenom')" required maxlength="100"></div>
                <div class="col"><input type="date" name="participants[__i__][date_naissance]" class="form-control form-control-sm js-naissance" required title="@lang('trans.date_naissance')"></div>
                <div class="col"><input type="text" name="participants[__i__][nni]" class="form-control form-control-sm js-nni" placeholder="NNI (10 chiffres)" required pattern="\d{10}" maxlength="10"></div>
            </div>
        </td>
        <td><input type="file" name="participants[__i__][attestation]" class="form-control form-control-sm" accept="application/pdf"></td>
        <td><button type="button" class="btn btn-outline-danger btn-sm js-retirer"><i class="fas fa-trash"></i></button></td>
    </tr>
</template>
@endsection

@push('custom')
<script>
    $(function () {
        var rang = 0;
        var $liste = $('#listeParticipants');

        function majVide() {
            $('#aucunParticipant').toggle($liste.children().length === 0);
        }

        function ajouterLigne(modele) {
            var html = document.getElementById(modele).innerHTML.replace(/__i__/g, rang++);
            var $ligne = $(html).appendTo($liste);
            majVide();
            return $ligne;
        }

        function ajouterTitulaire(t) {
            // Pas de doublon
            if ($liste.find('.js-demandeur').filter(function () { return String($(this).val()) === String(t.id); }).length) {
                return;
            }
            var $ligne = ajouterLigne('modeleTitulaire');
            $ligne.find('.js-demandeur').val(t.id);
            $ligne.find('.js-nom').text(t.np);
            $ligne.find('.js-licence').text(t.licence_number || '');
        }

        $(document).on('titulaire:choisi', function (e, titulaire, composant) {
            if (composant === 'rechercheParticipant') {
                ajouterTitulaire(titulaire);
            }
        });
        $('#ajouterNonTitulaire').on('click', function () { ajouterLigne('modeleNonTitulaire'); });
        $liste.on('click', '.js-retirer', function () { $(this).closest('tr').remove(); majVide(); });
        $('#formDeclaration').on('submit', function (e) {
            if ($liste.children().length === 0) {
                e.preventDefault();
                toastr.error(@json(__('trans.declaration_sans_participant')));
            }
        });

        // Rapport d'examen obligatoire si un examinateur du centre intervient
        $('#examinateur_id').on('change', function () { $('#rapport').prop('required', !!$(this).val()); }).trigger('change');

        // Participants initiaux (titulaire présélectionné ou saisie à corriger)
        var initiaux = @json(array_values($initiaux));
        var noms = @json($nomsTitulaires);
        initiaux.forEach(function (p) {
            if (p.type === 'titulaire' && noms[p.demandeur_id]) {
                ajouterTitulaire($.extend({ id: p.demandeur_id }, noms[p.demandeur_id]));
            } else if (p.type === 'non_titulaire') {
                var $ligne = ajouterLigne('modeleNonTitulaire');
                $ligne.find('.js-nom').val(p.nom || '');
                $ligne.find('.js-prenom').val(p.prenom || '');
                $ligne.find('.js-naissance').val(p.date_naissance || '');
                $ligne.find('.js-nni').val(p.nni || '');
            }
        });
        majVide();
    });
</script>
@endpush
