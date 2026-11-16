<div class="box box-info padding-1">
    <div class="box-body">
        @include('admin.simulateurs._champs', ['simulateur' => $simulateur])
    </div>
    <div class="box-footer mt20">
        <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
    </div>
</div>
