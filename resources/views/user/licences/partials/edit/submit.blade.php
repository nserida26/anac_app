{{-- Envoi du dossier : même principe que la carte d'envoi d'une demande d'autorisation. --}}
@php
    // Le demandeur n'envoie que sa demande encore modifiable.
    $etatDemande = $demande->etatDemande;
    $peutEnvoyer = $etatDemande && ! $etatDemande->demandeur_cree_demande;

    // Conditions minimales d'envoi : au moins une pièce jointe et une qualification.
    $piecesDeposees = $demande->documents->count();
    $qualificationsDeposees = $demande->qualifications->count();

    // La rubrique « Qualifications » n'est proposée que pour certains types de demande :
    // l'exigence ne s'applique donc que lorsque la carte existe réellement.
    $qualificationRequise = ! in_array(optional($demande->typeDemande)->id, [5, 6, 9, 8]);

    $conditionsManquantes = [];
    if ($piecesDeposees === 0) {
        $conditionsManquantes[] = __('trans.at_least_one_attachment');
    }
    if ($qualificationRequise && $qualificationsDeposees === 0) {
        $conditionsManquantes[] = __('trans.at_least_one_qualification');
    }

    $dossierComplet = $conditionsManquantes === [];
@endphp

@if ($peutEnvoyer)
    <div class="card">
        <x-anac-card-header icon="fas fa-paper-plane" :title="__('trans.send_application')" />

        <div class="card-body">
            @if ($dossierComplet)
                <p class="mb-3">
                    <i class="fas fa-check-circle text-success"></i>
                    @lang('trans.send_application_hint')
                </p>
            @else
                {{-- Message descriptif : ce qui manque avant de pouvoir envoyer. --}}
                <div class="alert alert-warning mb-3" role="alert">
                    <i class="fas fa-exclamation-triangle"></i>
                    @lang('trans.send_application_requirements')
                    <ul class="mb-0 pl-3">
                        @foreach ($conditionsManquantes as $condition)
                            <li>{{ $condition }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('update-state-licence', $demande->id) }}" method="POST" class="text-right">
                @csrf
                <input type="hidden" name="action" value="demandeur_cree_demande">
                <input type="hidden" name="is_approved" value="1">

                <button type="submit" class="anac-btn anac-btn--primary{{ $dossierComplet ? '' : ' disabled' }}"
                    @if (!$dossierComplet) disabled aria-disabled="true"
                        title="@lang('trans.send_application_disabled')" @endif
                    onclick="return confirm('@lang('trans.confirm_submission')')">
                    <i class="fas fa-paper-plane"></i> @lang('trans.send')
                </button>
            </form>
        </div>
    </div>
@endif
