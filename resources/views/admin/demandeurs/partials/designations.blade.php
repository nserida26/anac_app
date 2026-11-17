{{-- Autorisations d'Examinateur ANAC (numéro, document, types de licence, délivrance / expiration). Seule l'ANAC les enregistre. --}}
<label class="form-label">@lang('trans.autorisations_examinateur_anac')</label>

@forelse ($demandeur->designationsExaminateur->sortByDesc('date_debut') as $designation)
    <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
        <div>
            @if ($designation->numero)
                <strong>N° {{ $designation->numero }}</strong> –
            @endif
            <strong>{{ $designation->typesLicence->pluck('nom')->implode(', ') }}</strong><br>
            <small>{{ $designation->date_debut->format('d/m/Y') }} – {{ $designation->date_fin->format('d/m/Y') }}</small>
            @include('admin.examinateurs_anac.partials.statut', ['designation' => $designation])
            @if ($designation->document)
                <a href="{{ route('demandeurs.designations.document', $designation) }}" target="_blank" class="ml-1">
                    <i class="fas fa-file-pdf"></i> @lang('trans.document_autorisation')
                </a>
            @endif
        </div>
        @unless ($designation->retiree_le)
            <form action="{{ route('demandeurs.designations.retirer', $designation) }}" method="POST"
                  onsubmit="return confirm(@json(__('trans.confirmer_retrait_designation')))">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">@lang('trans.retirer')</button>
            </form>
        @endunless
    </div>
@empty
    <p class="text-muted mb-2">@lang('trans.aucune_designation')</p>
@endforelse

{{-- Contrôle bloquant : instructeur agréé, avec une licence valide portant une qualification instructeur en cours.
     $typesLicence ne contient que les types ainsi couverts (le serveur revérifie). --}}
@if ($demandeur->estInstructeur() && $typesLicence->isNotEmpty())
    <form action="{{ route('demandeurs.designations.store', $demandeur) }}" method="POST" enctype="multipart/form-data" class="border rounded p-2">
        @csrf
        <div class="row">
            <div class="col-6 form-group mb-2">
                <label for="numero">@lang('trans.numero_autorisation') <span class="text-danger">*</span></label>
                <input type="text" name="numero" id="numero" class="form-control" required maxlength="100" value="{{ old('numero') }}">
            </div>
            <div class="col-6 form-group mb-2">
                <label for="document">@lang('trans.document_autorisation') (PDF) <span class="text-danger">*</span></label>
                <input type="file" name="document" id="document" class="form-control" accept="application/pdf" required>
            </div>
        </div>
        <div class="form-group mb-2">
            <label for="types_licence">@lang('trans.types_licence_autorises') <span class="text-danger">*</span></label>
            <select name="types_licence[]" id="types_licence" class="form-control select2" multiple required style="width: 100%">
                @foreach ($typesLicence as $typeLicence)
                    <option value="{{ $typeLicence->id }}" {{ in_array($typeLicence->id, old('types_licence', [])) ? 'selected' : '' }}>{{ $typeLicence->nom }} – {{ $typeLicence->fr }}</option>
                @endforeach
            </select>
            <small class="form-text text-muted">@lang('trans.types_licence_qualif_instructeur_aide')</small>
        </div>
        <div class="row">
            <div class="col-6">
                <label for="date_debut">@lang('trans.date_delivrance') <span class="text-danger">*</span></label>
                <input type="date" name="date_debut" id="date_debut" class="form-control" required value="{{ old('date_debut', date('Y-m-d')) }}">
            </div>
            <div class="col-6">
                <label for="date_fin">@lang('trans.date_expiration_autorisation') <span class="text-danger">*</span></label>
                <input type="date" name="date_fin" id="date_fin" class="form-control" required value="{{ old('date_fin') }}">
            </div>
        </div>
        <button type="submit" class="btn btn-sm btn-success mt-2">
            <i class="fas fa-user-check"></i> @lang('trans.enregistrer_autorisation')
        </button>
    </form>
@else
    <div class="alert alert-info py-2 mb-0">@lang('trans.designation_conditions')</div>
@endif
