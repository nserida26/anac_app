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
            <div class="col-md-10 offset-md-1">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('checklists.update', $checklist) }}" method="POST">
                            @csrf
                            @method('PUT')

                            {{-- Champs partagés avec la modale d'édition de la liste. --}}
                            @include('admin.checklists._champs', ['checklist' => $checklist])

                            <div class="border-top pt-3 mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                                </button>
                                <a href="{{ route('checklists.index') }}" class="btn btn-secondary">
                                    @lang('trans.cancel')
                                </a>
                                <a href="{{ route('checklists.show', $checklist) }}" class="btn btn-outline-primary">
                                    <i class="fas fa-eye" aria-hidden="true"></i> @lang('trans.view')
                                </a>
                            </div>
                        </form>
                    </div>

                    <div class="card-footer text-muted">
                        <small>
                            <strong>@lang('trans.created_at') :</strong> {{ $checklist->created_at->format('d/m/Y H:i') }}
                            &nbsp;|&nbsp;
                            <strong>@lang('trans.updated_at') :</strong> {{ $checklist->updated_at->format('d/m/Y H:i') }}
                        </small>
                    </div>
                </div>

                @if ($checklist->demandeChecklists->count() > 0)
                    <div class="card mt-3">
                        <div class="card-header anac-card-header">
                            <div class="anac-card-head">
                                <span class="anac-card-head__icon"><i class="fas fa-exclamation-triangle"></i></span>
                                <h3 class="anac-card-head__title">@lang('trans.checklist')</h3>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="mb-0 text-muted">
                                <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                                {{ $checklist->demandeChecklists->count() }} @lang('trans.demandes')
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
