{{-- Champs d'un type de document, partagés par la page dédiée et les modales.
     Aucun attribut id : le partial est inclus plusieurs fois par page. --}}
@php
    $valeurs = [
        'type_licence_id' => old('type_licence_id', optional($typeDocument)->type_licence_id),
        'type_demande_id' => old('type_demande_id', optional($typeDocument)->type_demande_id),
        'nom_fr' => old('nom_fr', optional($typeDocument)->nom_fr),
        'nom_en' => old('nom_en', optional($typeDocument)->nom_en),
    ];
@endphp

<div class="form-row">
    <div class="col-md-6">
        <div class="form-group">
            <label>
                @lang('trans.type_licence')
                <select name="type_licence_id" class="form-control @error('type_licence_id') is-invalid @enderror">
                    <option value="">--</option>
                    @foreach ($typeLicences as $typeLicence)
                        <option value="{{ $typeLicence->id }}"
                            {{ (string) $valeurs['type_licence_id'] === (string) $typeLicence->id ? 'selected' : '' }}>
                            {{ $typeLicence->nom ?? $typeLicence->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            @error('type_licence_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>
                @lang('trans.type_demande')
                <select name="type_demande_id" class="form-control @error('type_demande_id') is-invalid @enderror">
                    <option value="">--</option>
                    @foreach ($typeDemandes as $typeDemande)
                        <option value="{{ $typeDemande->id }}"
                            {{ (string) $valeurs['type_demande_id'] === (string) $typeDemande->id ? 'selected' : '' }}>
                            {{ $typeDemande->nom_fr }}
                        </option>
                    @endforeach
                </select>
            </label>
            @error('type_demande_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="form-row">
    <div class="col-md-6">
        <div class="form-group mb-0">
            <label>
                @lang('trans.name_fr') *
                <input type="text" name="nom_fr" class="form-control @error('nom_fr') is-invalid @enderror"
                    value="{{ $valeurs['nom_fr'] }}" required>
            </label>
            @error('nom_fr')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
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
    </div>
</div>
