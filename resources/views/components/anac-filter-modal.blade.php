@props([
    'id',
    'action',
    'title' => null,
    'icon' => 'fas fa-filter',
    'q' => null,
    'perPage' => null,
    'perPageOptions' => [10, 15, 25, 50, 100],
    'resetUrl' => null,
    'submitLabel' => null,
    // Nom du paramètre de recherche : les espaces historiques utilisent « search ».
    'param' => 'q',
])

@php
    $terme = (string) ($q ?? request($param));
    $taille = (int) ($perPage ?? request('per_page', 15));
    $urlReset = $resetUrl ?? $action;
@endphp

{{-- Modale des filtres : les champs propres à la page sont fournis par le slot,
     le nombre d'éléments par page est commun à toutes les listes paginées côté serveur. --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $id }}Label"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content anac-modal">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="{{ $icon }}" aria-hidden="true"></i>
                    <span id="{{ $id }}Label">{{ $title ?? trans('trans.filters') }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="@lang('trans.close')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form method="GET" action="{{ $action }}">
                {{-- La recherche courante ne doit pas être perdue. --}}
                <input type="hidden" name="{{ $param }}" value="{{ $terme }}">

                <div class="modal-body">
                    {{ $slot }}

                    <div class="form-group mb-0">
                        <label for="{{ $id }}_per_page">@lang('trans.per_page')</label>
                        <select name="per_page" id="{{ $id }}_per_page" class="custom-select">
                            @foreach ($perPageOptions as $option)
                                <option value="{{ $option }}" {{ $taille === (int) $option ? 'selected' : '' }}>
                                    {{ $option }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="modal-footer">
                    <a href="{{ $urlReset }}" class="btn btn-outline-secondary mr-auto">
                        <i class="fas fa-times" aria-hidden="true"></i> @lang('trans.reset')
                    </a>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        @lang('trans.close')
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check" aria-hidden="true"></i> {{ $submitLabel ?? trans('trans.apply') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
