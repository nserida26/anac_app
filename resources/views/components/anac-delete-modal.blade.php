@props([
    'id',
    'formId' => null,
    'title' => null,
    'message' => null,
    'detailLabel' => null,
    'icon' => 'fas fa-trash',
    'confirmLabel' => null,
    // Certaines suppressions passent par une route PATCH (cartes, validations).
    'method' => 'DELETE',
])

@php
    $formulaire = $formId ?? $id . 'Form';
    // Le libellé affiché partage l'identifiant du formulaire : « …Form » devient « …Detail ».
    $detail = $formId
        ? preg_replace('/Form$/', 'Detail', $formId)
        : $id . 'Detail';
@endphp

{{-- Confirmation de suppression partagée par toutes les lignes du tableau :
     l'action du formulaire et le libellé affiché sont injectés au clic. --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $id }}Label"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal anac-modal--danger">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $id }}Label">
                    <i class="{{ $icon }}" aria-hidden="true"></i>
                    {{ $title ?? trans('trans.confirm_delete') }}
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <p class="mb-2">{{ $message ?? trans('trans.are_you_sure') }}</p>

                @if ($detailLabel)
                    <p class="mb-0 text-muted">
                        {{ $detailLabel }} : <span class="anac-modal__code" id="{{ $detail }}"></span>
                    </p>
                @endif
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.cancel')
                </button>

                <form id="{{ $formulaire }}" method="POST" class="d-inline">
                    @csrf
                    @method($method)
                    <button type="submit" class="btn btn-danger">
                        <i class="{{ $icon }}" aria-hidden="true"></i> {{ $confirmLabel ?? trans('trans.delete') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@once
    @push('custom')
        <script>
            $(function() {
                // Suppression : la modale est partagée par toutes les lignes,
                // son action et le libellé affiché sont injectés au clic.
                $('.js-confirm-delete').on('click', function() {
                    var $bouton = $(this);
                    var $formulaire = $($bouton.data('form'));
                    var $detail = $($bouton.data('detail'));

                    if ($detail.length) {
                        $detail.text($bouton.data('label') || '');
                    }

                    if ($formulaire.length) {
                        $formulaire.attr('action', $bouton.data('action'));
                    }

                    $($bouton.data('modal')).modal('show');
                });
            });
        </script>
    @endpush
@endonce
