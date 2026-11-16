{{-- Champs d'une checklist, partagés par la page d'édition et la modale d'édition.
     Aucun attribut id : le partial peut être inclus plusieurs fois par page.
     $checklist vaut null depuis la modale : old() prend alors le relais. --}}
@php
    $valeurs = [
        'numero' => old('numero', optional($checklist)->numero),
        'index' => old('index', optional($checklist)->index),
        'type' => old('type', optional($checklist)->type),
        'libelle' => old('libelle', optional($checklist)->libelle),
        'section' => old('section', optional($checklist)->section),
        'ordre' => old('ordre', optional($checklist)->ordre),
        'type_demande_id' => old('type_demande_id', optional($checklist)->type_demande_id),
        'type_licence_id' => old('type_licence_id', optional($checklist)->type_licence_id),
    ];
@endphp

<div class="form-row">
    <div class="col-md-4">
        <div class="form-group">
            <label>
                @lang('trans.numero') *
                <input type="text" name="numero" class="form-control @error('numero') is-invalid @enderror"
                    value="{{ $valeurs['numero'] }}" required>
            </label>
            @error('numero')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>
                Index
                <input type="text" name="index" class="form-control @error('index') is-invalid @enderror"
                    value="{{ $valeurs['index'] }}">
            </label>
            @error('index')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>
                @lang('trans.ordre_affichage')
                <input type="number" name="ordre" class="form-control @error('ordre') is-invalid @enderror"
                    value="{{ $valeurs['ordre'] }}">
            </label>
            @error('ordre')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="form-row">
    <div class="col-md-4">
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

    <div class="col-md-4">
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

    <div class="col-md-4">
        <div class="form-group">
            <label>
                @lang('trans.section')
                <input type="text" name="section" class="form-control @error('section') is-invalid @enderror"
                    value="{{ $valeurs['section'] }}">
            </label>
            @error('section')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="form-row">
    <div class="col-md-8">
        <div class="form-group mb-0">
            <label>
                @lang('trans.libelle') *
                <textarea name="libelle" rows="3" class="form-control @error('libelle') is-invalid @enderror"
                    required>{{ $valeurs['libelle'] }}</textarea>
            </label>
            @error('libelle')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-0">
            <label>
                Type
                <input type="text" name="type" class="form-control @error('type') is-invalid @enderror"
                    value="{{ $valeurs['type'] }}">
            </label>
            @error('type')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>
