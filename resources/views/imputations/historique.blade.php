{{-- Historique des imputations d'une demande : qui, quoi, à qui, quand --}}
@php
    $historique = $demande->imputations()->with(['auteur.evaluateur', 'destinataire.evaluateur'])->get();
    $imputations = app(\App\Services\ImputationDemandeService::class);
@endphp
@if ($historique->isNotEmpty())
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-history"></i> @lang('trans.historique_imputations')</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>@lang('trans.date')</th>
                        <th>@lang('trans.imputee_par')</th>
                        <th>@lang('trans.imputation')</th>
                        <th>@lang('trans.destinataire')</th>
                        <th>@lang('trans.commentaire')</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($historique as $imputation)
                        <tr class="{{ $imputation->active ? '' : 'text-muted' }}">
                            <td class="text-nowrap">{{ $imputation->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                {{ $imputation->auteur ? $imputations->nom($imputation->auteur) : '—' }}
                                <span class="badge badge-secondary">{{ strtoupper($imputation->role_auteur) }}</span>
                            </td>
                            <td>
                                @lang('trans.imputation_type_' . $imputation->type)
                                @if ($imputation->active)
                                    <span class="badge badge-success">@lang('trans.imputation_en_cours')</span>
                                @endif
                            </td>
                            <td>{{ $imputation->destinataire ? $imputations->nom($imputation->destinataire) : '—' }}</td>
                            <td>{{ $imputation->commentaire }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
