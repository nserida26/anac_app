@extends('centre.layouts.app')

@section('title')
    @lang('trans.declaration_formation')
@endsection

@section('contentheader')
    @lang('trans.declaration_formation') #{{ $declaration->id }}
@endsection

@section('contentheaderlink')
    <a href="{{ route('centre.declarations.index') }}">@lang('trans.mes_declarations')</a>
@endsection

@section('contentheaderactive')
    #{{ $declaration->id }}
@endsection

@section('content')
    @include('declarations.partials.resume')
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-users"></i> @lang('trans.participants')</h3></div>
        <div class="card-body table-responsive p-0">
            @include('declarations.partials.participants')
        </div>
    </div>
@endsection
