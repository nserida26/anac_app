@extends('centre.layouts.app')

@section('title')
    @lang('trans.solliciter_examinateur')
@endsection

@section('contentheader')
    @lang('trans.solliciter_examinateur')
@endsection

@section('contentheaderlink')
    <a href="{{ route('centre.sollicitations.index') }}">@lang('trans.examinateurs_anac')</a>
@endsection

@section('contentheaderactive')
    @lang('trans.solliciter_examinateur')
@endsection

@section('content')
<div class="card">
    <form action="{{ route('centre.sollicitations.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if ($autorisations->isEmpty())
                <div class="alert alert-info">@lang('trans.aucun_examinateur_anac_disponible')</div>
            @endif

            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="type_licence_id">@lang('trans.type_licence') <span class="text-danger">*</span></label>
                    <select name="type_licence_id" id="type_licence_id" class="form-control" required>
                        <option value="">—</option>
                        @foreach ($autorisations->flatMap->typesLicence->unique('id')->sortBy('nom') as $typeLicence)
                            <option value="{{ $typeLicence->id }}" {{ (int) old('type_licence_id') === $typeLicence->id ? 'selected' : '' }}>
                                {{ $typeLicence->nom }} – {{ $typeLicence->fr }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 form-group">
                    <label for="designation_examinateur_id">@lang('trans.examinateur_anac') <span class="text-danger">*</span></label>
                    <select name="designation_examinateur_id" id="designation_examinateur_id" class="form-control" required>
                        <option value="">—</option>
                        @foreach ($autorisations as $autorisation)
                            <option value="{{ $autorisation->id }}"
                                    data-types="{{ $autorisation->typesLicence->pluck('id')->implode(',') }}"
                                    {{ (int) old('designation_examinateur_id') === $autorisation->id ? 'selected' : '' }}>
                                {{ optional($autorisation->demandeur)->np }}
                                ({{ $autorisation->typesLicence->pluck('nom')->implode(', ') }} – @lang('trans.jusqu_au') {{ $autorisation->date_fin->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Stagiaire : recherche rapide commune (nom ou n° de licence, 2 caractères) --}}
            <x-recherche-titulaire :url="route('centre.recherche.titulaires')" id="rechercheStagiaire" :label="__('trans.stagiaire') . ' *'" />
            <input type="hidden" name="demandeur_id" id="demandeur_id" value="{{ old('demandeur_id') }}">
            <div class="alert alert-light border py-2" id="stagiaireChoisi" style="display: none;">
                <i class="fas fa-user-check text-success"></i> <span></span>
            </div>

            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="type_formation_id">@lang('trans.type_formation')</label>
                    <select name="type_formation_id" id="type_formation_id" class="form-control">
                        <option value="">—</option>
                        @foreach ($typeFormations as $typeFormation)
                            <option value="{{ $typeFormation->id }}" {{ (int) old('type_formation_id') === $typeFormation->id ? 'selected' : '' }}>{{ $typeFormation->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="date_examen">@lang('trans.date_examen') <span class="text-danger">*</span></label>
                    <input type="date" name="date_examen" id="date_examen" class="form-control" required min="{{ date('Y-m-d') }}" value="{{ old('date_examen') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label for="lieu">@lang('trans.lieu')</label>
                    <input type="text" name="lieu" id="lieu" class="form-control" maxlength="255" value="{{ old('lieu') }}">
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="message">@lang('trans.message')</label>
                <textarea name="message" id="message" class="form-control" rows="3" maxlength="2000">{{ old('message') }}</textarea>
            </div>
        </div>
        <div class="card-footer text-right">
            <a href="{{ route('centre.sollicitations.index') }}" class="btn btn-secondary">@lang('trans.cancel')</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> @lang('trans.envoyer')</button>
        </div>
    </form>
</div>
@endsection

@push('custom')
<script>
    $(function () {
        // N'affiche que les examinateurs autorisés pour le type de licence choisi
        function filtrerExaminateurs() {
            var type = $('#type_licence_id').val();
            $('#designation_examinateur_id option[data-types]').each(function () {
                var autorise = !type || $(this).data('types').toString().split(',').indexOf(type) !== -1;
                $(this).prop('hidden', !autorise);
                if (!autorise && $(this).is(':selected')) {
                    $('#designation_examinateur_id').val('');
                }
            });
        }
        $('#type_licence_id').on('change', filtrerExaminateurs);
        filtrerExaminateurs();

        // Stagiaire choisi dans la recherche rapide
        $(document).on('titulaire:choisi', function (e, titulaire, composant) {
            if (composant !== 'rechercheStagiaire') {
                return;
            }
            $('#demandeur_id').val(titulaire.id);
            $('#stagiaireChoisi').show().find('span').text(titulaire.np + (titulaire.licence_number ? ' – ' + titulaire.licence_number : ''));
        });

        // Le stagiaire est obligatoire
        $('form').on('submit', function (e) {
            if (!$('#demandeur_id').val()) {
                e.preventDefault();
                toastr.error(@json(__('trans.stagiaire_requis')));
            }
        });
    });
</script>
@endpush
