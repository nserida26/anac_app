{{-- Champs d'un simulateur, partagés par la page dédiée et les modales.
     Aucun attribut id : le partial est inclus plusieurs fois par page. --}}
@php
    $valeurs = [
        'libelle' => old('libelle', optional($simulateur)->libelle),
        'type_avion_id' => old('type_avion_id', optional($simulateur)->type_avion_id),
        'compagnie' => old('compagnie', optional($simulateur)->compagnie),
        'date_delivrance_initiale' => old(
            'date_delivrance_initiale',
            optional(optional($simulateur)->date_delivrance_initiale)->format('Y-m-d')),
        'date_renouvellement' => old(
            'date_renouvellement',
            optional(optional($simulateur)->date_renouvellement)->format('Y-m-d')),
        'date_expiration' => old('date_expiration', optional(optional($simulateur)->date_expiration)->format('Y-m-d')),
        'centres' => array_map('strval', (array) old(
            'centre_formation_id',
            optional($simulateur)->exists ? $simulateur->centres->pluck('id')->all() : [])),
    ];
@endphp

<div class="form-row">
    <div class="col-md-6">
        <div class="form-group">
            <label>
                @lang('trans.libelle') *
                <input type="text" name="libelle" class="form-control @error('libelle') is-invalid @enderror"
                    value="{{ $valeurs['libelle'] }}" required>
            </label>
            @error('libelle')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label>
                @lang('trans.type-airplanes')
                <select name="type_avion_id" class="form-control @error('type_avion_id') is-invalid @enderror" required>
                    <option value="">--</option>
                    @foreach ($typeAvions as $typeAvion)
                        <option value="{{ $typeAvion->id }}"
                            {{ (string) $valeurs['type_avion_id'] === (string) $typeAvion->id ? 'selected' : '' }}>
                            {{ $typeAvion->code }}
                        </option>
                    @endforeach
                </select>
            </label>
            @error('type_avion_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label>
                @lang('trans.compagny')
                <select name="compagnie" class="form-control @error('compagnie') is-invalid @enderror" required>
                    @foreach ($compagnies as $compagnie)
                        <option value="{{ $compagnie }}"
                            {{ $valeurs['compagnie'] === $compagnie ? 'selected' : '' }}>{{ $compagnie }}</option>
                    @endforeach
                </select>
            </label>
            @error('compagnie')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="form-row">
    <div class="col-md-4">
        <div class="form-group">
            <label>
                Délivrance initiale
                <input type="date" name="date_delivrance_initiale"
                    class="form-control @error('date_delivrance_initiale') is-invalid @enderror"
                    value="{{ $valeurs['date_delivrance_initiale'] }}">
            </label>
            @error('date_delivrance_initiale')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>
                Renouvellement
                <input type="date" name="date_renouvellement"
                    class="form-control @error('date_renouvellement') is-invalid @enderror"
                    value="{{ $valeurs['date_renouvellement'] }}">
            </label>
            @error('date_renouvellement')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>
                @lang('trans.expiry_date')
                <input type="date" name="date_expiration"
                    class="form-control @error('date_expiration') is-invalid @enderror"
                    value="{{ $valeurs['date_expiration'] }}">
            </label>
            @error('date_expiration')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="form-group mb-0">
    <label>
        @lang('trans.training_center')
        <select name="centre_formation_id[]" class="form-control" multiple size="5">
            @foreach ($centres as $centreId => $centreLibelle)
                <option value="{{ $centreId }}"
                    {{ in_array((string) $centreId, $valeurs['centres'], true) ? 'selected' : '' }}>
                    {{ $centreLibelle }}
                </option>
            @endforeach
        </select>
    </label>
</div>
