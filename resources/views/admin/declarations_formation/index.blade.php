@extends('layouts.admin')

@section('title')
    @lang('trans.declarations_formation')
@endsection

@section('contentheader')
    @lang('trans.declarations_formation')
@endsection

@section('contentheaderactive')
    @lang('trans.declarations_formation')
@endsection

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <form method="GET" class="form-inline">
                <select name="statut" class="form-control mr-2 mb-1">
                    <option value="">@lang('trans.all')</option>
                    @foreach ([\App\Models\DeclarationFormation::SOUMISE, \App\Models\DeclarationFormation::TRAITEE] as $statut)
                        <option value="{{ $statut }}" {{ request('statut') === $statut ? 'selected' : '' }}>@lang('trans.declaration_' . $statut)</option>
                    @endforeach
                </select>
                <select name="centre" class="form-control mr-2 mb-1">
                    <option value="">@lang('trans.tous_les_centres')</option>
                    @foreach ($centres as $id => $libelle)
                        <option value="{{ $id }}" {{ (string) request('centre') === (string) $id ? 'selected' : '' }}>{{ $libelle }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary mb-1"><i class="fas fa-filter"></i> @lang('trans.filter')</button>
                <span class="badge badge-warning ml-auto">{{ $enAttente }} @lang('trans.declaration_soumise')</span>
            </form>
        </div>
        <div class="card-body table-responsive p-0">
            @include('declarations.partials.table', ['routeFiche' => 'declarations_formation.show', 'avecCentre' => true])
        </div>
        <div class="card-footer">{{ $declarations->links() }}</div>
    </div>
</div>
@endsection
