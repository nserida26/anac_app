{{-- Options de nationalité issues de la source unique config/nationalities.php.
     Usage : @include('user.partials.nationalities', ['selected' => $valeur]) --}}
@foreach (config('nationalities', []) as $value => $label)
    <option value="{{ $value }}" {{ ($selected ?? null) === $value ? 'selected' : '' }}>{{ $label }}</option>
@endforeach
