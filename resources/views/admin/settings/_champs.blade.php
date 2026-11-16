{{-- Champs d'un réglage, partagés par la page dédiée et les modales de la liste.
     Aucun attribut id : le partial est inclus plusieurs fois par page.
     Une clé déjà enregistrée mais absente des options reste sélectionnable. --}}
@php
    $cle = old('key', optional($setting)->key);
    $valeur = old('value', optional($setting)->value);
    $liste = $options ?? collect();
@endphp

<div class="form-group">
    <label>
        @lang('trans.cle') *
        <select name="key" class="form-control @error('key') is-invalid @enderror" required>
            <option value="">--</option>
            @foreach ($liste as $optionCle => $optionLibelle)
                <option value="{{ $optionCle }}" {{ (string) $cle === (string) $optionCle ? 'selected' : '' }}>
                    {{ $optionLibelle }}
                </option>
            @endforeach
            @if ($cle !== null && $cle !== '' && ! $liste->has($cle))
                <option value="{{ $cle }}" selected>{{ $cle }}</option>
            @endif
        </select>
    </label>
    @error('key')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group mb-0">
    <label>
        @lang('trans.valeur') *
        <input type="text" name="value" class="form-control @error('value') is-invalid @enderror"
            value="{{ $valeur }}" required>
    </label>
    @error('value')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>
