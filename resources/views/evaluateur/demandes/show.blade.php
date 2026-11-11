@extends('evaluateur.layouts.app')

@section('title')
    {{ $demande->code }}
@endsection

@section('contentheader')
    @lang('trans.demande') {{ $demande->code }} – {{ optional($demande->demandeur)->np }}
@endsection

@section('contentheaderlink')
    <a href="{{ route('evaluateur.demandes.index') }}">@lang('trans.visites_imputees')</a>
@endsection

@section('contentheaderactive')
    {{ $demande->code }}
@endsection

@section('content')
<div class="container-fluid">
    @include('imputations.historique', ['demande' => $demande])

    {{-- Titulaire --}}
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-user"></i> @lang('trans.titulaire')</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><strong>{{ optional($demande->demandeur)->np }}</strong><br>
                    <small class="text-muted">{{ optional($demande->demandeur)->date_naissance }} – {{ optional($demande->demandeur)->nationalite }}</small>
                </div>
                <div class="col-md-4">
                    @forelse (optional($demande->demandeur)->licences ?? [] as $licence)
                        <div>{{ $licence->type_licence }} — {{ $licence->numero_licence }}
                            <small class="text-muted">(@lang('trans.jusqu_au') {{ optional($licence->date_expiration)->format('d/m/Y') }})</small></div>
                    @empty
                        —
                    @endforelse
                </div>
                <div class="col-md-4">{{ optional(optional($demande->demandeur)->user)->email }}</div>
            </div>
        </div>
    </div>

    {{-- Visite(s) jointe(s) à la demande --}}
    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-file-medical"></i> @lang('trans.visite_de_la_demande')</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>@lang('trans.exam_date')</th>
                        <th>@lang('trans.validity')</th>
                        <th>@lang('trans.medical_center')</th>
                        <th>@lang('trans.proof')</th>
                        <th>@lang('trans.actions')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($demande->medicalExaminations as $visite)
                        <tr>
                            <td>{{ $visite->date_examen }}</td>
                            <td>{{ $visite->validite }} @lang('trans.mois')</td>
                            <td>{{ optional($visite->centreMedical)->libelle ?? '—' }}</td>
                            <td>
                                @if ($visite->document)
                                    <a href="{{ asset('uploads/' . $visite->document) }}" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-eye"></i></a>
                                @endif
                            </td>
                            <td>
                                @if (!$visite->valider_evaluateur)
                                    <form action="{{ route('evaluateur.valider', ['table' => 'medical_examinations', 'id' => $visite->id]) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm(@json(__('trans.confirmer_validation_visite')))">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> @lang('trans.validate')</button>
                                    </form>
                                @else
                                    <span class="badge badge-success">@lang('trans.validated')</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">@lang('trans.aucune_visite')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('evaluateur.partials.rapports-croises', ['rapports' => $rapports])
</div>
@endsection
