<div class="box box-info padding-1">
    <div class="box-body">
        @include('admin.type-documents._champs', ['typeDocument' => $typeDocument])
    </div>
    <div class="box-footer mt20">
        <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
    </div>
</div>
