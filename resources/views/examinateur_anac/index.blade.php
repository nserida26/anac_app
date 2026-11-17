@extends('centre.layouts.app', ['espace' => 'formation'])

@section('title')
    @lang('trans.mes_autorisations')
@endsection

@section('contentheader')
    @lang('trans.mes_autorisations') – {{ $examinateur->np }}
@endsection

@section('contentheaderactive')
    @lang('trans.mes_autorisations')
@endsection

@section('content')
<div class="row">
    @foreach ([
        'autorisations_en_vigueur' => ['success', 'fa-certificate'],
        'sollicitations_en_attente' => ['warning', 'fa-envelope'],
        'sollicitations_acceptees' => ['info', 'fa-calendar-check'],
        'examens' => ['primary', 'fa-clipboard-check'],
    ] as $cle => [$couleur, $icone])
        <div class="col-lg-3 col-6">
            <div class="small-box bg-{{ $couleur }}">
                <div class="inner">
                    <h3>{{ $stats[$cle] }}</h3>
                    <p>@lang('trans.stat_' . $cle)</p>
                </div>
                <div class="icon"><i class="fas {{ $icone }}"></i></div>
            </div>
        </div>
    @endforeach
</div>

@if ($stats['autorisations_en_vigueur'] === 0)
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> @lang('trans.autorisation_lecture_seule')
    </div>
@endif

<div class="card">
    <div class="card-header"><h3 class="card-title">@lang('trans.mes_autorisations')</h3></div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>@lang('trans.numero_autorisation')</th>
                    <th>@lang('trans.types_licence_autorises')</th>
                    <th>@lang('trans.date_delivrance')</th>
                    <th>@lang('trans.date_expiration_autorisation')</th>
                    <th>@lang('trans.status')</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($autorisations as $autorisation)
                    <tr>
                        <td>{{ $autorisation->numero ?? '—' }}</td>
                        <td>{{ $autorisation->typesLicence->pluck('nom')->implode(', ') }}</td>
                        <td>{{ $autorisation->date_debut->format('d/m/Y') }}</td>
                        <td>{{ $autorisation->date_fin->format('d/m/Y') }}</td>
                        <td>@include('admin.examinateurs_anac.partials.statut', ['designation' => $autorisation])</td>
                        <td>
                            @if ($autorisation->document)
                                <a href="{{ route('examinateur_anac.autorisations.document', $autorisation) }}" target="_blank">
                                    <i class="fas fa-file-pdf"></i> @lang('trans.document_autorisation')
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">@lang('trans.sollicitations_en_attente')</h3>
        <div class="card-tools">
            <a href="{{ route('examinateur_anac.sollicitations') }}" class="btn btn-sm btn-outline-primary">@lang('trans.voir_tout')</a>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        @include('examinateur_anac.partials.table_sollicitations', ['sollicitations' => $enAttente])
    </div>
</div>
@endsection
