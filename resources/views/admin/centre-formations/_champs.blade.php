{{-- Champs d'un centre de formation, partagés par la page dédiée et les modales.
     Aucun attribut id : le partial est inclus plusieurs fois par page.
     Le compte d'un instructeur est fixé par son agrément : il n'est pas modifiable. --}}
@php
    $instructeur = optional($centreFormation)->estInstructeur() ?? false;
@endphp

<div class="form-group">
    <label>
        @lang('trans.libelle') *
        <input type="text" name="libelle" class="form-control @error('libelle') is-invalid @enderror"
            value="{{ old('libelle', optional($centreFormation)->libelle) }}" required>
    </label>
    @error('libelle')
        <span class="invalid-feedback d-block">{{ $message }}</span>
    @enderror
</div>

<div class="form-group mb-0">
    @if ($instructeur)
        <label>@lang('trans.instructeur_compte_lie')</label>
        <input type="text" class="form-control" value="{{ optional($centreFormation->user)->email }}" readonly>
        <small class="form-text text-muted">@lang('trans.instructeur_compte_lie_aide')</small>
    @else
        <label>
            @lang('trans.compte_utilisateur')
            <select name="user_id" class="form-control @error('user_id') is-invalid @enderror">
                <option value="">--</option>
                @foreach ($users as $userId => $email)
                    <option value="{{ $userId }}"
                        {{ (string) old('user_id', optional($centreFormation)->user_id) === (string) $userId ? 'selected' : '' }}>
                        {{ $email }}
                    </option>
                @endforeach
            </select>
        </label>
        @error('user_id')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    @endif
</div>
