{{-- Modale d'information générique d'une entrée de la fiche PEL. --}}
@php
    $modalId = $modalId ?? 'entryDetails-' . uniqid();
    $title = $title ?? __('trans.details');
    $icon = $icon ?? 'fas fa-info-circle';
@endphp

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog"
    aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $modalId }}Label">
                    <i class="{{ $icon }}"></i> {{ $title }}
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="anac-detail-list">
                    @foreach ($rows as $row)
                        @php $value = $row['value'] ?? null; @endphp
                        @if (!is_null($value) && $value !== '')
                            <div class="anac-detail-row">
                                <span class="anac-detail-label"><i class="{{ $row['icon'] ?? 'fas fa-circle' }}"></i>
                                    {{ $row['label'] }}</span>
                                <span class="anac-detail-value">{{ $value }}</span>
                            </div>
                        @endif
                    @endforeach

                    @if (!empty($document))
                        <div class="anac-detail-row">
                            <span class="anac-detail-label"><i class="fas fa-paperclip"></i> @lang('trans.proof')</span>
                            <span class="anac-detail-value">
                                <button type="button" class="btn btn-sm anac-action anac-action--blue"
                                    onclick="openPdfModal('{{ asset('/uploads/' . $document) }}')">
                                    <i class="fas fa-eye" aria-hidden="true"></i> @lang('trans.view')
                                </button>
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn anac-action anac-action--grey" data-dismiss="modal">
                    @lang('trans.close')
                </button>
            </div>
        </div>
    </div>
</div>
