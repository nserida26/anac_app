<div class="box box-info padding-1">
    <div class="box-body">
        @include('admin.settings._champs', ['setting' => $setting, 'options' => $options])
    </div>
    <div class="box-footer mt20">
        <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
    </div>
</div>
