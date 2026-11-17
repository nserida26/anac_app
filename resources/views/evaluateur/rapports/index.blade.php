@extends('evaluateur.layouts.app')

@section('title')
    @lang('trans.rapports_medicaux')
@endsection

@section('contentheader')
    @lang('trans.rapports_medicaux')
@endsection

@section('contentheaderactive')
    @lang('trans.rapports_medicaux')
@endsection

@section('content')
    <div class="container-fluid">
        @include('evaluateur.partials.rapports-confidentiels')
    </div>
@endsection
