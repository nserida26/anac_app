@extends('layouts.admin')

@section('title')
    @lang('trans.settings')
@endsection

@section('contentheader')
    @lang('trans.settings')
@endsection

@section('contentheaderlink')
    <a href="{{ route('settings.index') }}"> @lang('trans.settings') </a>
@endsection

@section('contentheaderactive')
    @lang('trans.settings')
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-anac-list-toolbar :action="route('settings.index')" :q="$recherche" :per-page="$perPage"
                            filter-target="settingFiltersModal" create-target="createSettingModal" />

                        <div class="table-responsive">
                            <table class="table anac-table">
                                <thead>
                                    <tr>
                                        <th scope="col">@lang('trans.cle')</th>
                                        <th scope="col">@lang('trans.valeur')</th>
                                        <th scope="col" class="text-right">@lang('trans.actions')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($settings as $setting)
                                        <tr>
                                            <td><span class="anac-code">{{ $setting->key }}</span></td>
                                            <td>{{ $setting->value }}</td>
                                            <td>
                                                <div class="anac-actions justify-content-end">
                                                    <a href="{{ route('settings.show', $setting) }}"
                                                        class="btn anac-action anac-action--blue anac-action--hint"
                                                        aria-label="@lang('trans.view')">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                        <span>@lang('trans.view')</span>
                                                    </a>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--yellow anac-action--hint js-edit-setting"
                                                        data-record="{{ json_encode(['id' => $setting->id, 'key' => $setting->key, 'value' => $setting->value]) }}"
                                                        aria-label="@lang('trans.edit')">
                                                        <i class="fas fa-pen" aria-hidden="true"></i>
                                                        <span>@lang('trans.edit')</span>
                                                    </button>

                                                    <button type="button"
                                                        class="btn anac-action anac-action--red anac-action--hint js-confirm-delete"
                                                        data-modal="#deleteSettingModal" data-form="#deleteSettingForm"
                                                        data-detail="#deleteSettingDetail"
                                                        data-action="{{ route('settings.destroy', $setting) }}"
                                                        data-label="{{ $setting->key }}" aria-label="@lang('trans.delete')">
                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                        <span>@lang('trans.delete')</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3">
                                                <div class="anac-empty">
                                                    <i class="far fa-folder-open" aria-hidden="true"></i>
                                                    <p class="mb-0">@lang('trans.no_results')</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($settings->hasPages())
                        <div class="card-footer anac-pagination-bar">
                            {{ $settings->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-anac-filter-modal id="settingFiltersModal" :action="route('settings.index')" :q="$recherche"
        :per-page="$perPage" :per-page-options="$perPageOptions" :reset-url="route('settings.index')" />

    <div class="modal fade" id="createSettingModal" tabindex="-1" role="dialog"
        aria-labelledby="createSettingModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-cog" aria-hidden="true"></i>
                        <span id="createSettingModalLabel">@lang('trans.create')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="createSettingForm" method="POST" action="{{ route('settings.store') }}">
                    @csrf

                    <div class="modal-body">
                        @include('admin.settings._champs', ['setting' => null, 'options' => $options])
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editSettingModal" tabindex="-1" role="dialog"
        aria-labelledby="editSettingModalLabel" aria-hidden="true"
        data-action-template="{{ route('settings.update', ['setting' => '__ID__']) }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content anac-modal">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-pen" aria-hidden="true"></i>
                        <span id="editSettingModalLabel">@lang('trans.edit')</span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <form id="editSettingForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_record_id" value="{{ old('_record_id') }}">

                    <div class="modal-body">
                        @include('admin.settings._champs', ['setting' => null, 'options' => $options])
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.update')
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <x-anac-delete-modal id="deleteSettingModal" form-id="deleteSettingForm" :detail-label="__('trans.cle')" />
@endsection

@push('custom')
    <script>
        $(function() {
            var $modaleEdition = $('#editSettingModal');
            var $formulaireEdition = $('#editSettingForm');

            function ouvrirEdition(id) {
                $formulaireEdition.attr('action', $modaleEdition.attr('data-action-template').replace('__ID__', id));
                $formulaireEdition.find('[name="_record_id"]').val(id);
                $modaleEdition.modal('show');
            }

            $('.js-edit-setting').on('click', function() {
                var donnees = JSON.parse($(this).attr('data-record') || '{}');
                var $cle = $formulaireEdition.find('[name="key"]');

                // Une clé déjà enregistrée peut avoir disparu des combinaisons proposées.
                if ($cle.find('option').filter(function() {
                        return this.value === donnees.key;
                    }).length === 0) {
                    $cle.append($('<option>').attr('value', donnees.key).text(donnees.key));
                }

                $cle.val(donnees.key);
                $formulaireEdition.find('[name="value"]').val(donnees.value);

                ouvrirEdition(donnees.id);
            });

            @if ($errors->any())
                var idEdition = @json(old('_record_id'));

                if (idEdition) {
                    ouvrirEdition(idEdition);
                } else {
                    $('#createSettingModal').modal('show');
                }
            @endif
        });
    </script>
@endpush
