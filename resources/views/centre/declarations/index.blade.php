@extends('centre.layouts.app')

@section('title')
    @lang('trans.mes_declarations')
@endsection

@section('contentheader')
    @lang('trans.mes_declarations')
@endsection

@section('contentheaderactive')
    @lang('trans.mes_declarations')
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex">
        <a href="{{ route('centre.create') }}" class="btn btn-primary btn-sm ml-auto"><i class="fas fa-plus"></i> @lang('trans.declarer_formation')</a>
    </div>
    <div class="card-body table-responsive p-0">
        @include('declarations.partials.table', ['routeFiche' => 'centre.declarations.show', 'avecCentre' => false])
    </div>
    <div class="card-footer">{{ $declarations->links() }}</div>
</div>
@endsection
