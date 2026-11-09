@extends('dir.layouts.app')

{{-- Titre repris tel quel par l'entête ANAC (texte brut uniquement). --}}
@section('title', __('trans.signature') . ' & ' . __('trans.stamp'))

@section('contentheader')
    @lang('trans.signature') &amp; @lang('trans.stamp')
@endsection

@php
    // $signature / $cachet peuvent être nuls : la relation renvoie null tant que
    // le document n'a jamais été déposé.
    $hasSignature = !empty(optional($signature)->signature);
    $hasCachet = !empty(optional($cachet)->cachet);
    $signataire = optional($signature)->nom;
    $needsForm = !isset($signature) || !isset($cachet);
@endphp

@push('css')
    <style>
        /* ── Page Signature et cachet : mêmes codes visuels que la liste et la fiche. ── */
        .anac-sc {
            padding-bottom: 2rem;
        }

        .anac-sc .card {
            border: 1px solid var(--anac-gray-200);
            border-radius: var(--anac-radius);
            box-shadow: var(--anac-shadow-sm);
            background: var(--anac-white);
        }

        .anac-sc__card {
            height: 100%;
        }

        .anac-sc__card .card-body {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 1.25rem 1.35rem;
        }

        .anac-sc__card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .anac-sc__preview {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 190px;
            padding: 1rem;
            border: 1px dashed var(--anac-gray-400);
            border-radius: var(--anac-radius-sm);
            background: var(--anac-gray-50);
        }

        .anac-sc__preview img {
            max-width: 100%;
            max-height: 190px;
            padding: 0.5rem;
            border-radius: 6px;
            background: var(--anac-white);
            box-shadow: var(--anac-shadow-sm);
            object-fit: contain;
        }

        .anac-sc__empty {
            margin: 0;
            text-align: center;
            color: var(--anac-gray-600);
            font-size: 0.88rem;
            font-weight: 600;
        }

        .anac-sc__empty i {
            display: block;
            margin-bottom: 0.45rem;
            font-size: 1.6rem;
            color: var(--anac-gray-400);
        }

        .anac-sc__badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.28em 0.75em;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .anac-sc__badge--ok {
            background: #e6f4ea;
            color: #1e7e34;
        }

        .anac-sc__badge--missing {
            background: #fdecea;
            color: #b02a37;
        }

        .anac-sc__form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.1rem;
        }

        .anac-sc__field label {
            margin-bottom: 0.35rem;
            color: var(--anac-primary);
            font-size: 0.85rem;
            font-weight: 700;
        }

        .anac-sc__field .form-control {
            border-color: var(--anac-gray-200);
            border-radius: var(--anac-radius-sm);
            font-size: 0.9rem;
        }

        .anac-sc__field .form-control:focus {
            border-color: var(--anac-accent);
            box-shadow: 0 0 0 0.15rem rgba(200, 169, 81, 0.25);
        }

        .anac-sc__hint {
            margin: 0.35rem 0 0;
            color: var(--anac-gray-600);
            font-size: 0.78rem;
        }

        .anac-sc__error {
            display: block;
            margin-top: 0.3rem;
            color: #b02a37;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .anac-sc__form-preview {
            display: none;
            max-width: 100%;
            max-height: 130px;
            margin-top: 0.6rem;
            padding: 0.35rem;
            border: 1px solid var(--anac-gray-200);
            border-radius: var(--anac-radius-sm);
            background: var(--anac-white);
            object-fit: contain;
        }

        .anac-sc__footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 1.25rem;
            padding-top: 1.1rem;
            border-top: 1px solid var(--anac-gray-200);
        }

        .anac-sc__footer-note {
            margin: 0;
            color: var(--anac-gray-600);
            font-size: 0.8rem;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid anac-sc">

        {{-- Bandeau de synthèse : identité du signataire et état des deux documents. --}}
        <div class="card anac-hero mb-4">
            <div class="card-body">
                <span class="anac-hero__eyebrow">
                    <i class="fas fa-signature" aria-hidden="true"></i>
                    @lang('trans.my_profile')
                </span>

                <h2 class="anac-hero__title">@lang('trans.signature') &amp; @lang('trans.stamp')</h2>

                <p class="anac-hero__subtitle">@lang('trans.sc_subtitle')</p>

                <div class="anac-hero__meta">
                    <span class="anac-hero__chip">
                        <i class="fas fa-user-tie" aria-hidden="true"></i>
                        <span class="anac-hero__label">@lang('trans.signatory_name')</span>
                        {{ $signataire ?: '—' }}
                    </span>

                    <span class="anac-hero__chip">
                        <i class="fas fa-pen-nib" aria-hidden="true"></i>
                        <span class="anac-hero__label">@lang('trans.signature')</span>
                        <span class="anac-sc__badge {{ $hasSignature ? 'anac-sc__badge--ok' : 'anac-sc__badge--missing' }}">
                            <i class="fas {{ $hasSignature ? 'fa-check' : 'fa-times' }}" aria-hidden="true"></i>
                            {{ $hasSignature ? __('trans.sc_registered') : __('trans.sc_missing') }}
                        </span>
                    </span>

                    <span class="anac-hero__chip">
                        <i class="fas fa-stamp" aria-hidden="true"></i>
                        <span class="anac-hero__label">@lang('trans.stamp')</span>
                        <span class="anac-sc__badge {{ $hasCachet ? 'anac-sc__badge--ok' : 'anac-sc__badge--missing' }}">
                            <i class="fas {{ $hasCachet ? 'fa-check' : 'fa-times' }}" aria-hidden="true"></i>
                            {{ $hasCachet ? __('trans.sc_registered') : __('trans.sc_missing') }}
                        </span>
                    </span>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Signature enregistrée --}}
            <div class="col-lg-6 mb-4">
                <div class="card anac-sc__card">
                    <div class="card-body">
                        <div class="anac-sc__card-head">
                            <div class="anac-card-head">
                                <span class="anac-card-head__icon">
                                    <i class="fas fa-pen-nib" aria-hidden="true"></i>
                                </span>
                                <h3 class="anac-card-head__title">@lang('trans.signature')</h3>
                            </div>

                            @if ($hasSignature)
                                <button type="button" class="btn anac-action anac-action--red anac-sc__delete"
                                        data-type="signature" data-id="{{ $signature->id }}"
                                        title="@lang('trans.delete')" aria-label="@lang('trans.delete')">
                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                </button>
                            @endif
                        </div>

                        <div class="anac-sc__preview">
                            @if ($hasSignature)
                                <img src="{{ asset('/uploads/' . $signature->signature) }}"
                                     alt="{{ __('trans.signature') }} — {{ $signataire ?: 'N/A' }}">
                            @else
                                <p class="anac-sc__empty">
                                    <i class="far fa-image" aria-hidden="true"></i>
                                    @lang('trans.sc_empty')
                                </p>
                            @endif
                        </div>

                        <div class="anac-detail-row">
                            <span class="anac-detail-label">
                                <i class="fas fa-user-tie" aria-hidden="true"></i>
                                @lang('trans.signatory_name')
                            </span>
                            <span class="anac-detail-value">{{ $signataire ?: '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Cachet enregistré --}}
            <div class="col-lg-6 mb-4">
                <div class="card anac-sc__card">
                    <div class="card-body">
                        <div class="anac-sc__card-head">
                            <div class="anac-card-head">
                                <span class="anac-card-head__icon">
                                    <i class="fas fa-stamp" aria-hidden="true"></i>
                                </span>
                                <h3 class="anac-card-head__title">@lang('trans.stamp')</h3>
                            </div>

                            @if ($hasCachet)
                                <button type="button" class="btn anac-action anac-action--red anac-sc__delete"
                                        data-type="cachet" data-id="{{ $cachet->id }}"
                                        title="@lang('trans.delete')" aria-label="@lang('trans.delete')">
                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                </button>
                            @endif
                        </div>

                        <div class="anac-sc__preview">
                            @if ($hasCachet)
                                <img src="{{ asset('/uploads/' . $cachet->cachet) }}"
                                     alt="{{ __('trans.stamp') }}">
                            @else
                                <p class="anac-sc__empty">
                                    <i class="far fa-image" aria-hidden="true"></i>
                                    @lang('trans.sc_empty')
                                </p>
                            @endif
                        </div>

                        <div class="anac-detail-row">
                            <span class="anac-detail-label">
                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                @lang('trans.stamp')
                            </span>
                            <span class="anac-detail-value">
                                {{ $hasCachet ? __('trans.sc_registered') : __('trans.sc_missing') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Formulaire : affiché tant qu'un des deux documents manque. --}}
        @if ($needsForm)
            <div class="card">
                <div class="card-body">
                    <div class="anac-sc__card-head mb-3">
                        <div class="anac-card-head">
                            <span class="anac-card-head__icon">
                                <i class="fas fa-file-upload" aria-hidden="true"></i>
                            </span>
                            <h3 class="anac-card-head__title">@lang('trans.sc_form_title')</h3>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('dir.store') }}" autocomplete="off"
                          enctype="multipart/form-data">
                        @csrf

                        <div class="anac-sc__form-grid">
                            <div class="anac-sc__field">
                                <label for="signatory_name">
                                    @lang('trans.signatory_name') <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="signatory_name" name="signatory_name"
                                       value="{{ old('signatory_name', $signataire) }}" required>
                                @error('signatory_name')
                                    <span class="anac-sc__error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="anac-sc__field">
                                <label for="signature">
                                    @lang('trans.signature') <span class="text-danger">*</span>
                                </label>
                                <input type="file" class="form-control" id="signature" name="signature"
                                       accept="image/*" onchange="previewSignature(event)" required>
                                <p class="anac-sc__hint">@lang('trans.sc_signature_hint')</p>
                                @error('signature')
                                    <span class="anac-sc__error">{{ $message }}</span>
                                @enderror
                                <img id="signaturePreview" class="anac-sc__form-preview"
                                     alt="{{ __('trans.signature') }}">
                            </div>

                            <div class="anac-sc__field">
                                <label for="cachet">
                                    @lang('trans.stamp') <span class="text-danger">*</span>
                                </label>
                                <input type="file" class="form-control" id="cachet" name="cachet"
                                       accept="image/*" onchange="previewCachet(event)" required>
                                <p class="anac-sc__hint">@lang('trans.sc_stamp_hint')</p>
                                @error('cachet')
                                    <span class="anac-sc__error">{{ $message }}</span>
                                @enderror
                                <img id="cachetPreview" class="anac-sc__form-preview" alt="{{ __('trans.stamp') }}">
                            </div>
                        </div>

                        <div class="anac-sc__footer">
                            <p class="anac-sc__footer-note">
                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                                @lang('trans.sc_form_help')
                            </p>

                            <button type="submit" class="btn anac-action anac-action--green anac-action--labelled">
                                <i class="fas fa-save" aria-hidden="true"></i> @lang('trans.save')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('script')
    <script>
        // Aperçu local du fichier choisi, avant envoi du formulaire.
        function previewImage(input, previewId) {
            var preview = document.getElementById(previewId);

            if (!preview || !input.files || !input.files[0]) {
                return;
            }

            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        }

        function previewSignature(event) {
            previewImage(event.target, 'signaturePreview');
        }

        function previewCachet(event) {
            previewImage(event.target, 'cachetPreview');
        }

        $(document).ready(function() {
            var deleteConfirm = @json(__('trans.sc_delete_confirm'));
            var deleteError = @json(__('trans.sc_delete_error'));

            $('.anac-sc__delete').on('click', function() {
                var button = $(this);
                var type = button.data('type');

                if (!confirm(deleteConfirm)) {
                    return;
                }

                button.prop('disabled', true);

                $.ajax({
                    url: "{{ route('dir.delete') }}",
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        type: type,
                        id: button.data('id')
                    },
                    success: function(response) {
                        if (response.success) {
                            window.location.reload();
                            return;
                        }

                        button.prop('disabled', false);
                        alert(deleteError);
                    },
                    error: function() {
                        button.prop('disabled', false);
                        alert(deleteError);
                    }
                });
            });
        });
    </script>
@endpush

@push('custom')
@endpush
