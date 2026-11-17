{{-- Envoi du dossier : aucune condition de contenu n'est exigée (pièce jointe,
     qualification), le dossier peut être envoyé à tout moment. $peutEnvoyer est calculé
     dans edit.blade.php et ne dépend que de l'état du workflow. --}}
@if ($peutEnvoyer)
    <div class="card">
        <x-anac-card-header icon="fas fa-paper-plane" :title="__('trans.send_application')" />

        <div class="card-body">
            <p class="mb-3">
                <i class="fas fa-check-circle text-success"></i>
                @lang('trans.send_application_hint')
            </p>

            <form action="{{ route('update-state-licence', $demande->id) }}" method="POST" class="text-right">
                @csrf
                <input type="hidden" name="action" value="demandeur_cree_demande">
                <input type="hidden" name="is_approved" value="1">

                <button type="submit" class="anac-btn anac-btn--primary"
                    onclick="return confirm('@lang('trans.confirm_submission')')">
                    <i class="fas fa-paper-plane"></i> @lang('trans.send')
                </button>
            </form>
        </div>
    </div>
@endif
