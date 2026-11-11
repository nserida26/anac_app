@extends('centre.layouts.app', ['espace' => 'examinateur_anac'])

@section('title')
    @lang('trans.sollicitations_centres')
@endsection

@section('contentheader')
    @lang('trans.sollicitations_centres')
@endsection

@section('contentheaderactive')
    @lang('trans.sollicitations_centres')
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        @include('examinateur_anac.partials.filtre_statut', ['route' => route('examinateur_anac.sollicitations')])
    </div>
    <div class="card-body table-responsive p-0">
        @include('examinateur_anac.partials.table_sollicitations')
    </div>
    <div class="card-footer">{{ $sollicitations->links() }}</div>
</div>
@endsection
