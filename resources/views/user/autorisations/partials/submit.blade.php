                <!-- Envoi de la demande -->
                @php
                    $etatDemande = $demandeAutorisation->etatDemande;
                    $documentCount = $demandeAutorisation->documents->count();
                    $volCount = $demandeAutorisation->vols->count();
                    $avionCount = $demandeAutorisation->avions->count();

                    // Type 4 (dépouille mortelle) : aucune section avion n'est proposée.
                    $sansSectionAvion = $isDepouilleMortelle ?? ($demandeAutorisation->type_demande_autorisation_id == 4);

                    // Le bouton d'envoi n'est affiché que si les informations de vol, les avions
                    // (hors type 4) et au moins un document sont renseignés.
                    $hasRequiredData = $documentCount > 0
                        && $volCount > 0
                        && ($sansSectionAvion || $avionCount > 0);

                    $canSubmit = $etatDemande
                        && !$etatDemande->compagnie_cree_demande
                        && $hasRequiredData;
                @endphp
                @if ($canSubmit)
                    <div class="card">
                        <div class="card-body text-center">
                            <form action="{{ route('update-state', $demandeAutorisation->id) }}" method="POST"
                                class="d-inline">
                                @csrf
                                <input type="hidden" name="action" value="compagnie_cree_demande">
                                <input type="hidden" name="is_approved" value="1">
                                <button type="submit" class="anac-btn anac-btn--primary"
                                    onclick="return confirm('@lang('trans.confirm_submission')')">
                                    <i class="fas fa-save"></i> @lang('trans.save')
                                    <span class="badge badge--info ml-2">{{ $documentCount }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
