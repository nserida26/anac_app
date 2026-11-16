{{-- Une ligne du formulaire multi-checklists. Aucun attribut id : le JS clone la
     dernière ligne, des id dupliqués casseraient l'association label/champ.
     $i : position dans le tableau soumis ; $ligne : valeurs à reprendre (old()). --}}
@php
    $position = (int) ($i ?? 0);
    $valeurs = is_array($ligne ?? null) ? $ligne : [];
@endphp

<div class="checklist-form card mb-3" data-index="{{ $position }}">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            @lang('trans.checklist') #<span class="checklist-form__rang">{{ $position + 1 }}</span>
        </h6>
        <button type="button" class="btn btn-sm btn-outline-danger js-remove-checklist">
            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.delete')
        </button>
    </div>

    <div class="card-body">
        <div class="form-row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>
                        @lang('trans.numero') *
                        <input type="text" name="checklists[{{ $position }}][numero]" class="form-control"
                            value="{{ $valeurs['numero'] ?? '' }}" required>
                    </label>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label>
                        Index
                        <input type="text" name="checklists[{{ $position }}][index]" class="form-control"
                            value="{{ $valeurs['index'] ?? '' }}">
                    </label>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label>
                        @lang('trans.ordre_affichage')
                        <input type="number" name="checklists[{{ $position }}][ordre]" class="form-control"
                            value="{{ $valeurs['ordre'] ?? 0 }}">
                    </label>
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="col-md-4">
                <div class="form-group">
                    <label>
                        @lang('trans.type_demande')
                        <select name="checklists[{{ $position }}][type_demande_id]" class="form-control">
                            <option value="">--</option>
                            @foreach ($typeDemandes as $typeDemande)
                                <option value="{{ $typeDemande->id }}"
                                    {{ (string) ($valeurs['type_demande_id'] ?? '') === (string) $typeDemande->id ? 'selected' : '' }}>
                                    {{ $typeDemande->nom_fr }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label>
                        @lang('trans.type_licence')
                        <select name="checklists[{{ $position }}][type_licence_id]" class="form-control">
                            <option value="">--</option>
                            @foreach ($typeLicences as $typeLicence)
                                <option value="{{ $typeLicence->id }}"
                                    {{ (string) ($valeurs['type_licence_id'] ?? '') === (string) $typeLicence->id ? 'selected' : '' }}>
                                    {{ $typeLicence->nom ?? $typeLicence->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label>
                        @lang('trans.section')
                        <input type="text" name="checklists[{{ $position }}][section]" class="form-control"
                            value="{{ $valeurs['section'] ?? '' }}">
                    </label>
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="col-md-8">
                <div class="form-group mb-0">
                    <label>
                        @lang('trans.libelle') *
                        <textarea name="checklists[{{ $position }}][libelle]" rows="3" class="form-control"
                            required>{{ $valeurs['libelle'] ?? '' }}</textarea>
                    </label>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group mb-0">
                    <label>
                        Type
                        <input type="text" name="checklists[{{ $position }}][type]" class="form-control"
                            value="{{ $valeurs['type'] ?? '' }}">
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>
