{{-- Champs d'une autorité, partagés par la page dédiée et les modales.
     Aucun attribut id : le partial est inclus plusieurs fois par page. --}}
<div class="form-group mb-0">
    <label>
        @lang('trans.libelle') *
        <input type="text" name="libelle" class="form-control @error('libelle') is-invalid @enderror"
            value="{{ old('libelle', optional($autorite)->libelle) }}" required>
    </label>
    @error('libelle')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>
