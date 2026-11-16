{{-- Champs d'un évaluateur, partagés par la page dédiée et les modales.
     Aucun attribut id : le partial est inclus plusieurs fois par page. --}}
<div class="form-group">
    <label>
        @lang('trans.fl_name') *
        <input type="text" name="np" class="form-control @error('np') is-invalid @enderror"
            value="{{ old('np', optional($evaluateur)->np) }}" required>
    </label>
    @error('np')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group mb-0">
    <label>
        @lang('trans.compte_utilisateur') *
        <select name="user_id" class="form-control @error('user_id') is-invalid @enderror" required>
            <option value="">--</option>
            @foreach ($users as $userId => $email)
                <option value="{{ $userId }}"
                    {{ (string) old('user_id', optional($evaluateur)->user_id) === (string) $userId ? 'selected' : '' }}>
                    {{ $email }}
                </option>
            @endforeach
        </select>
    </label>
    @error('user_id')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>
