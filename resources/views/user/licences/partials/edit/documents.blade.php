@push('css')
    @include('user.partials.documents-styles')
@endpush

{{-- Section PIÈCE JOINTE : même présentation et même modale d'ajout que les documents d'une demande d'autorisation. --}}
<div class="card doc-card">
    <x-anac-card-header icon="fas fa-folder-open" :title="__('trans.attachments')"
        :count="$documents->count()" />

    <div class="card-body">
        <p class="doc-intro">@lang('trans.pdf_only_max_size')</p>

        @if ($type_documents->isEmpty())
            <div class="doc-empty">
                <i class="fas fa-file-pdf"></i>
                @lang('trans.no_documents_uploaded')
            </div>
        @else
            @php
                // Les types de pièces exigés pour cette licence, avec la pièce déjà déposée (le cas échéant).
                $pieces = $type_documents->map(function ($type_document) use ($documents) {
                    return [
                        'type' => $type_document,
                        'document' => $documents->firstWhere('type_document_id', $type_document->id),
                    ];
                });
            @endphp

            <ol class="doc-list">
                @foreach ($pieces as $piece)
                    @php
                        $typeDocument = $piece['type'];
                        $existingDocument = $piece['document'];
                        $typeName = LaravelLocalization::getCurrentLocale() == 'fr'
                            ? $typeDocument->nom_fr
                            : $typeDocument->nom_en;
                        $fileName = $existingDocument && $existingDocument->url
                            ? basename($existingDocument->url)
                            : null;
                    @endphp

                    <li class="doc-item{{ $existingDocument ? ' is-done' : '' }}">
                        <div class="doc-item__top">
                            <span class="doc-item__name">{{ $typeName }}</span>

                            @if ($existingDocument)
                                <span class="doc-pill doc-pill--ok">
                                    <i class="fas fa-check-circle"></i> @lang('trans.existing_document')
                                </span>
                            @else
                                <span class="doc-pill doc-pill--todo">
                                    <i class="fas fa-clock"></i> @lang('trans.pending')
                                </span>
                            @endif
                        </div>

                        <div class="doc-item__control">
                            @if ($existingDocument)
                                {{-- Pièce fournie : icône + nom du fichier, puis les actions. --}}
                                <div class="doc-item__file">
                                    <i class="fas fa-file-pdf"></i>
                                    <span class="doc-item__filename" title="{{ $fileName }}">{{ $fileName }}</span>
                                </div>

                                <div class="doc-item__actions">
                                    @if ($existingDocument->url)
                                        <button type="button" class="doc-icon-btn doc-icon-btn--blue"
                                            title="@lang('trans.view')"
                                            onclick="openPdfModal('{{ asset('/uploads/' . $existingDocument->url) }}')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    @endif

                                    @if (auth()->user()->can('modifierElement', [$demande, $existingDocument]))
                                        <button type="button" class="doc-icon-btn doc-icon-btn--yellow replace-document"
                                            data-id="{{ $existingDocument->id }}"
                                            data-type-id="{{ $typeDocument->id }}"
                                            data-type-name="{{ $typeName }}"
                                            title="@lang('trans.replace')">
                                            <i class="fas fa-sync"></i>
                                        </button>
                                    @endif

                                    <button type="button" class="doc-icon-btn doc-icon-btn--red delete-document"
                                        data-id="{{ $existingDocument->id }}" title="@lang('trans.delete')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            @else
                                {{-- Pièce manquante : pas d'input, un simple bouton d'upload comme pour les autorisations. --}}
                                <span class="doc-item__hint">@lang('trans.no_documents_uploaded')</span>

                                <div class="doc-item__actions">
                                    <button type="button" class="anac-btn anac-btn--primary upload-document"
                                        data-type-id="{{ $typeDocument->id }}"
                                        data-type-name="{{ $typeName }}">
                                        <i class="fas fa-upload"></i> <span>@lang('trans.upload')</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>

{{-- Modale d'ajout / remplacement, commune aux documents d'autorisation. --}}
@include('user.autorisations.partials.document-replace-modal')

@push('custom')
    <script>
        $(document).ready(function() {
            // Routes de l'espace licences : ajout, remplacement, suppression.
            const urlAjout = "{{ $routeDossier('store_documents') }}";
            const urlModification = "{{ $routeDossier('update_documents', '') }}";
            const urlSuppression = "{{ $routeDossier('destroy_documents', '') }}";
            const demandeId = '{{ $id }}';

            const TXT = {
                upload: @json(__('trans.upload')),
                replace: @json(__('trans.replace')),
                replaceDocument: @json(__('trans.replace_document')),
                selectFile: @json(__('trans.select_pdf_document')),
                cancel: @json(__('trans.cancel')),
                confirmDeleteTitle: @json(__('trans.confirm_delete_title')),
                confirmDeleteText: @json(__('trans.confirm_delete_text')),
                confirmDeleteYes: @json(__('trans.confirm_delete_yes')),
                deleted: @json(__('trans.deleted_success')),
                deleteError: @json(__('trans.delete_error'))
            };

            // Certaines routes se terminent par un slash quand l'identifiant est vide.
            const avecId = (base, id) => String(base).replace(/\/$/, '') + '/' + id;

            let modeDocument = 'upload';
            let documentId = null;

            // Ouverture de la modale : ajout ou remplacement selon le bouton cliqué.
            function ouvrirModaleDocument(mode, typeId, typeName, id) {
                modeDocument = mode;
                documentId = id || null;

                $('#replace_piece').val('');
                $('#replace-file-name').hide().find('.doc-drop__filename').text('');
                $('#replace-doc-type').text(typeName || '—');
                $('#replaceDocumentModal').data('type-id', typeId);

                if (mode === 'replace') {
                    $('#docModalTitle').html('<i class="fas fa-sync"></i> <span>' + TXT.replaceDocument + '</span>');
                    $('#docModalSubmitLabel').text(TXT.replace);
                } else {
                    $('#docModalTitle').html('<i class="fas fa-file-upload"></i> <span>' + TXT.upload + '</span>');
                    $('#docModalSubmitLabel').text(TXT.upload);
                }

                $('#replaceDocumentModal').modal('show');
            }

            $(document).on('click', '.upload-document', function() {
                ouvrirModaleDocument('upload', $(this).data('type-id'), $(this).data('type-name'));
            });

            $(document).on('click', '.replace-document', function() {
                ouvrirModaleDocument('replace', $(this).data('type-id'), $(this).data('type-name'), $(this).data('id'));
            });

            // Aperçu du nom de fichier choisi dans la modale.
            $(document).on('change', '#replace_piece', function() {
                if (this.files && this.files.length) {
                    $('#replace-file-name').show().find('.doc-drop__filename').text(this.files[0].name);
                } else {
                    $('#replace-file-name').hide();
                }
            });

            // Validation de la modale : envoi (POST) ou remplacement (PUT).
            $(document).on('click', '#confirmReplace', function() {
                const champ = document.getElementById('replace_piece');

                if (!champ || !champ.files.length) {
                    Swal.fire({
                        icon: 'warning',
                        title: @json(__('trans.error_occurred')),
                        text: TXT.selectFile
                    });
                    return;
                }

                const fichier = champ.files[0];
                const $bouton = $(this);
                const htmlInitial = $bouton.html();
                const formData = new FormData();

                formData.append('_token', '{{ csrf_token() }}');

                let url = urlAjout;

                if (modeDocument === 'replace') {
                    url = avecId(urlModification, documentId);
                    formData.append('_method', 'PUT');
                    formData.append('piece', fichier);
                } else {
                    formData.append('demande_id', demandeId);
                    formData.append('type_document_id[' + $('#replaceDocumentModal').data('type-id') + ']',
                        $('#replaceDocumentModal').data('type-id'));
                    formData.append('pieces[' + $('#replaceDocumentModal').data('type-id') + ']', fichier);
                }

                $bouton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                $('#docModalProgress').show().find('.progress-bar').css('width', '0%');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        const xhr = new window.XMLHttpRequest();

                        xhr.upload.addEventListener('progress', function(evt) {
                            if (evt.lengthComputable) {
                                $('#docModalProgress .progress-bar')
                                    .css('width', (evt.loaded / evt.total) * 100 + '%');
                            }
                        }, false);

                        return xhr;
                    },
                    success: function(response) {
                        $('#replaceDocumentModal').modal('hide');
                        Swal.fire({
                            icon: 'success',
                            title: @json(__('trans.success')),
                            text: response.success || TXT.upload
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        $bouton.prop('disabled', false).html(htmlInitial);
                        $('#docModalProgress').hide();

                        const erreurs = xhr.responseJSON && xhr.responseJSON.errors;
                        const premiere = erreurs ? Object.values(erreurs)[0] : null;

                        Swal.fire({
                            icon: 'error',
                            title: @json(__('trans.error_occurred')),
                            text: premiere && premiere.length
                                ? premiere[0]
                                : ((xhr.responseJSON || {}).message || @json(__('trans.error_occurred')))
                        });
                    }
                });
            });

            // Suppression d'une pièce, avec confirmation.
            $(document).on('click', '.delete-document', function() {
                const id = $(this).data('id');

                Swal.fire({
                    title: TXT.confirmDeleteTitle,
                    text: TXT.confirmDeleteText,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: TXT.confirmDeleteYes,
                    cancelButtonText: TXT.cancel
                }).then((resultat) => {
                    if (!resultat.isConfirmed) {
                        return;
                    }

                    $.ajax({
                        url: avecId(urlSuppression, id),
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: @json(__('trans.success')),
                                text: response.success || TXT.deleted
                            }).then(() => {
                                location.reload();
                            });
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: @json(__('trans.error_occurred')),
                                text: TXT.deleteError
                            });
                        }
                    });
                });
            });
        });
    </script>
@endpush
