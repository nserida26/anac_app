{{-- Champs d'un examinateur individuel, partagés par la page dédiée et les modales.
     Aucun attribut id : le partial est inclus plusieurs fois par page. --}}
<div class="form-group">
    <label>
        @lang('trans.fl_name') *
        <input type="text" name="np" class="form-control @error('np') is-invalid @enderror"
            value="{{ old('np', optional($examinateur)->np) }}" required>
    </label>
    @error('np')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group">
    <label>
        @lang('trans.compte_utilisateur') *
        <select name="user_id" class="form-control @error('user_id') is-invalid @enderror" required>
            <option value="">--</option>
            @foreach ($users as $userId => $email)
                <option value="{{ $userId }}"
                    {{ (string) old('user_id', optional($examinateur)->user_id) === (string) $userId ? 'selected' : '' }}>
                    {{ $email }}
                </option>
            @endforeach
        </select>
    </label>
    @error('user_id')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group mb-0">
    <label>
        @lang('trans.medical_expertise_centre')
        <select name="centre_medical_id" class="form-control @error('centre_medical_id') is-invalid @enderror">
            <option value="">--</option>
            @foreach ($centres as $centreId => $centreLibelle)
                <option value="{{ $centreId }}"
                    {{ (string) old('centre_medical_id', optional($examinateur)->centre_medical_id) === (string) $centreId ? 'selected' : '' }}>
                    {{ $centreLibelle }}
                </option>
            @endforeach
        </select>
    </label>
    @error('centre_medical_id')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>
