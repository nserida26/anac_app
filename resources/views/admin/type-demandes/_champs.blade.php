{{-- Champs partagés par la page dédiée (create/edit), la modale de création et la
     modale d'édition. Aucun attribut id : le partial est inclus plusieurs fois par
     page, les labels enveloppent donc leurs champs.
     $typeDemande vaut null depuis les modales : old() prend alors le relais. --}}
@php
    $valeurs = [
        'nom_fr' => old('nom_fr', optional($typeDemande)->nom_fr),
        'nom_en' => old('nom_en', optional($typeDemande)->nom_en),
    ];
@endphp

<div class="form-group">
    <label>
        @lang('trans.name_fr') *
        <input type="text" name="nom_fr" class="form-control @error('nom_fr') is-invalid @enderror"
            value="{{ $valeurs['nom_fr'] }}" required>
    </label>
    @error('nom_fr')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group mb-0">
    <label>
        @lang('trans.name_en') *
        <input type="text" name="nom_en" class="form-control @error('nom_en') is-invalid @enderror"
            value="{{ $valeurs['nom_en'] }}" required>
    </label>
    @error('nom_en')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>
