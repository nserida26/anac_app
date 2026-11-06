<x-app-user-layout :title="__('trans.invoices')" page-icon="fas fa-file-invoice">

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    {{-- Filtres appliqués en base : seules les lignes de la page courante sont chargées. --}}
                    @include('user.autorisations.partials.filters-toolbar', [
                        'route' => 'user.autorisations.factures',
                    ])

                    <div class="table-responsive">
                        <table class="table" id="paiements">
                            <thead>
                                <tr>
                                    <th>@lang('trans.ref')</th>
                                    <th>@lang('trans.creation_date')</th>
                                    <th>@lang('trans.code')</th>
                                    <th>@lang('trans.type_application')</th>
                                    <th>@lang('trans.type_flight')</th>
                                    <th>@lang('trans.method')</th>
                                    <th>@lang('trans.amount')</th>
                                    <th>@lang('trans.date')</th>
                                    <th>@lang('trans.status')</th>
                                    <th>@lang('trans.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($paiementAutorisations as $paiement)
                                    <tr>
                                        <td>{{ strtoupper($paiement->reference) }}</td>
                                        <td>{{ date('d/m/Y', strtotime($paiement->created_at)) }}</td>
                                        <td>{{ $paiement->demande->code ?? 'N/A' }}</td>
                                        <td>{{ $paiement->demande->type->libelle ?? 'N/A' }}</td>
                                        <td>{{ $paiement->demande->typeVol->nom ?? 'N/A' }}</td>
                                        <td>{{ strtoupper($paiement->methode) }}</td>
                                        <td>{{ $paiement->montant_total }}</td>
                                        <td>{{ $paiement->date_paiement }}</td>
                                        <td>{{ strtoupper($paiement->statut) }}</td>
                                        <td>
                                            {{-- Actions en icônes seules : le libellé apparaît au survol (title) --}}
                                            <div class="anac-actions">
                                                <a href="{{ route('user.autorisations.invoice', $paiement->id) }}"
                                                   class="btn btn-sm anac-action anac-action--yellow"
                                                   target="_blank" rel="noopener"
                                                   title="@lang('trans.print')" aria-label="@lang('trans.print')">
                                                    <i class="fas fa-print"></i>
                                                </a>

                                                @if ($paiement->statut === 'on_hold')
                                                    <a href="{{ route('user.autorisations.autorisationPay', $paiement) }}"
                                                       class="btn btn-sm anac-action anac-action--blue"
                                                       title="@lang('trans.pay')" aria-label="@lang('trans.pay')">
                                                        <i class="fas fa-credit-card"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center text-muted py-4">
                                            <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                            @lang($activeFilterCount > 0 || request()->filled('q') ? 'trans.no_results' : 'trans.no_payments_found')
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if ($paiementAutorisations->hasPages())
                    <div class="card-footer anac-pagination-bar">
                        {{ $paiementAutorisations->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal des filtres avancés et son initialisation Select2 (partials partagés). --}}
    @include('user.autorisations.partials.filters-modal', ['route' => 'user.autorisations.factures'])

    @include('user.autorisations.partials.filters-scripts')

</x-app-user-layout>
