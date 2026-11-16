<div class="box box-info padding-1">
    <div class="box-body">

        <div class="form-group">
            {{ Form::label('libelle') }}
            {{ Form::text('libelle', $centreFormation->libelle, ['class' => 'form-control' . ($errors->has('libelle') ? ' is-invalid' : ''), 'placeholder' => 'Libelle']) }}
            {!! $errors->first('libelle', '<div class="invalid-feedback">:message</div>') !!}
        </div>
        @if ($centreFormation->estInstructeur())
            {{-- Le compte d'un instructeur est celui du titulaire agréé : non modifiable ici --}}
            <div class="form-group">
                <label>@lang('trans.instructeur_compte_lie')</label>
                <input type="text" class="form-control" value="{{ optional($centreFormation->user)->email }}" readonly>
                <small class="form-text text-muted">@lang('trans.instructeur_compte_lie_aide')</small>
            </div>
        @else
            <div class="form-group">
                {{ Form::label('user_id', 'User') }}
                {{ Form::select('user_id', $users, $centreFormation->user_id, ['class' => 'form-control' . ($errors->has('user_id') ? ' is-invalid' : ''), 'placeholder' => 'Select User']) }}
                {!! $errors->first('user_id', '<div class="invalid-feedback">:message</div>') !!}
            </div>
        @endif

    </div>
    <div class="box-footer mt20">
        <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
    </div>
</div>
