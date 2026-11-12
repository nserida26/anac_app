{{-- En-tête d'une déclaration de formation (centre et PEL) --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">
            {{ optional($declaration->typeFormation)->nom }}
            @if ($declaration->intitule) – {{ $declaration->intitule }} @endif
        </h3>
        <span class="badge badge-{{ $declaration->estTraitee() ? 'success' : 'warning' }} ml-auto">@lang('trans.declaration_' . $declaration->statut)</span>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">@lang('trans.training_center')</dt>
            <dd class="col-sm-9">{{ optional($declaration->centreFormation)->libelle }}</dd>
            <dt class="col-sm-3">@lang('trans.date_formation')</dt>
            <dd class="col-sm-9">{{ $declaration->date_formation->format('d/m/Y') }} @if ($declaration->lieu) – {{ $declaration->lieu }} @endif</dd>
            @if ($declaration->typeLicence)
                <dt class="col-sm-3">@lang('trans.type_licence')</dt>
                <dd class="col-sm-9">{{ $declaration->typeLicence->nom }}</dd>
            @endif
            @if ($declaration->instructeur)
                <dt class="col-sm-3">@lang('trans.instructor')</dt>
                <dd class="col-sm-9">{{ $declaration->instructeur->nom }} {{ $declaration->instructeur->prenom }}</dd>
            @endif
            @if ($declaration->examinateur)
                <dt class="col-sm-3">@lang('trans.examiner')</dt>
                <dd class="col-sm-9">{{ $declaration->examinateur->nom }} {{ $declaration->examinateur->prenom }}</dd>
            @endif
            <dt class="col-sm-3">@lang('trans.documents')</dt>
            <dd class="col-sm-9">
                <a href="{{ asset('uploads/' . $declaration->document) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-file-pdf"></i> @lang('trans.document_declaration')
                </a>
                @if ($declaration->rapport)
                    <a href="{{ route('declarations_formation.rapport', $declaration) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-file-pdf"></i> @lang('trans.rapport_examen')
                    </a>
                @endif
            </dd>
            <dt class="col-sm-3">@lang('trans.envoyee_le')</dt>
            <dd class="col-sm-9">{{ $declaration->created_at->format('d/m/Y H:i') }}</dd>
        </dl>
    </div>
</div>
