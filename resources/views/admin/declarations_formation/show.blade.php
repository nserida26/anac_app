@extends('layouts.admin')

@section('title')
    @lang('trans.declaration_formation')
@endsection

@section('contentheader')
    @lang('trans.declaration_formation') #{{ $declaration->id }}
@endsection

@section('contentheaderlink')
    <a href="{{ route('declarations_formation.index') }}">@lang('trans.declarations_formation')</a>
@endsection

@section('contentheaderactive')
    #{{ $declaration->id }}
@endsection

@section('content')
<div class="container-fluid">
    @include('declarations.partials.resume')

    @php $peutDecider = auth()->user()->can('decider', $declaration); @endphp
    <div class="card">
        <div class="card-header d-flex align-items-center">
            <h3 class="card-title"><i class="fas fa-users"></i> @lang('trans.participants')</h3>
            @if ($peutDecider)
                <form action="{{ route('declarations_formation.tout_valider', $declaration) }}" method="POST" class="ml-auto"
                      onsubmit="return confirm(@json(__('trans.confirmer_tout_valider')))">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check-double"></i> @lang('trans.tout_valider')</button>
                </form>
            @endif
        </div>
        <div class="card-body table-responsive p-0">
            @include('declarations.partials.participants', ['decider' => $peutDecider])
        </div>
    </div>
</div>
@endsection
