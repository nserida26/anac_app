{{-- Actions de l'Examinateur ANAC sur une sollicitation : accepter / refuser (en attente), déposer le rapport (acceptée) --}}
@if ($sollicitation->estEnAttente())
    <form action="{{ route('examinateur_anac.sollicitations.accepter', $sollicitation) }}" method="POST" class="d-inline">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> @lang('trans.accepter')</button>
    </form>
    <button type="button" class="btn btn-danger btn-sm" data-toggle="modal" data-target="#refus-{{ $sollicitation->id }}">
        <i class="fas fa-times"></i> @lang('trans.refuser')
    </button>

    <div class="modal fade" id="refus-{{ $sollicitation->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form action="{{ route('examinateur_anac.sollicitations.refuser', $sollicitation) }}" method="POST" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title">@lang('trans.refuser_sollicitation')</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <label for="motif-{{ $sollicitation->id }}">@lang('trans.motif_refus') <span class="text-danger">*</span></label>
                    <textarea name="motif_refus" id="motif-{{ $sollicitation->id }}" class="form-control" rows="3" required maxlength="2000"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.cancel')</button>
                    <button type="submit" class="btn btn-danger">@lang('trans.refuser')</button>
                </div>
            </form>
        </div>
    </div>
@elseif ($sollicitation->estAcceptee())
    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#rapport-{{ $sollicitation->id }}">
        <i class="fas fa-file-upload"></i> @lang('trans.deposer_rapport')
    </button>

    <div class="modal fade" id="rapport-{{ $sollicitation->id }}" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <form action="{{ route('examinateur_anac.sollicitations.rapport', $sollicitation) }}" method="POST" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">@lang('trans.deposer_rapport')</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>@lang('trans.rapport_examen') (PDF) <span class="text-danger">*</span></label>
                        <input type="file" name="rapport" class="form-control" accept="application/pdf" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>@lang('trans.attestation') (PDF) <span class="text-danger">*</span></label>
                        <input type="file" name="attestation" class="form-control" accept="application/pdf" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('trans.cancel')</button>
                    <button type="submit" class="btn btn-primary">@lang('trans.envoyer')</button>
                </div>
            </form>
        </div>
    </div>
@elseif ($sollicitation->formation_id)
    <a href="{{ route('formations.rapport', $sollicitation->formation_id) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-file-pdf"></i> @lang('trans.rapport_examen')
    </a>
@endif
