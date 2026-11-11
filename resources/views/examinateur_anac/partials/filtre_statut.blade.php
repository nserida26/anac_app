{{-- Filtre par statut de sollicitation (partagé centre / examinateur) --}}
<form method="GET" action="{{ $route }}" class="form-inline">
    <label class="mr-2">@lang('trans.status') :</label>
    <select name="statut" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
        <option value="">@lang('trans.all')</option>
        @foreach (\App\Models\SollicitationExaminateur::STATUTS as $statut)
            <option value="{{ $statut }}" {{ request('statut') === $statut ? 'selected' : '' }}>@lang('trans.sollicitation_' . $statut)</option>
        @endforeach
    </select>
</form>
