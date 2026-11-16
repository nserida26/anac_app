@extends('layouts.admin')

@section('title')
    @lang('trans.checklist')
@endsection

@section('contentheader')
    @lang('trans.checklist')
@endsection

@section('contentheaderlink')
    <a href="{{ route('checklists.index') }}"> @lang('trans.checklist') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.checklist')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        {{-- Le formulaire est partagé avec la modale de création de la liste. --}}
                        @include('admin.checklists._formulaire')
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
