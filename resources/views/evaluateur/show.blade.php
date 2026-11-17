@extends('evaluateur.layouts.app')

@section('title')
    @lang('trans.dashboard_evaluator')
@endsection

@section('contentheader')
    @lang('trans.exams')
@endsection

@section('contentheaderlink')
    <a href="{{ route('evaluateur.rapports.index') }}">
        @lang('trans.rapports_medicaux') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.exams')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="card">
            <x-anac-card-header icon="fas fa-notes-medical" :title="__('trans.exams')" />
            <div class="card-body">
                <div class="row justify-content-center">
                    <div class="col-lg-9">
                        @include('examens_medicaux.partials.details', ['examen' => $examen])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
