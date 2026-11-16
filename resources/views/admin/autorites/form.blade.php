<div class="box box-info padding-1">
    <div class="box-body">
        @include('admin.autorites._champs', ['autorite' => $autorite])
    </div>
    <div class="box-footer mt20">
        <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
    </div>
</div>
