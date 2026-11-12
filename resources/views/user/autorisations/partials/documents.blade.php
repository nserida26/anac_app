@push('css')
    @include('user.partials.documents-styles')
@endpush

<!-- Documents Section -->
<div class="card doc-card">
    <x-anac-card-header icon="fas fa-folder-open" :title="__('trans.documents')"
        :count="$demandeAutorisation->documents->count()" />

    <div class="card-body">
        <p class="doc-intro">@lang('trans.pdf_only_max_size')</p>

        @if (count($requiredDocs) === 0)
            <div class="doc-empty">
                <i class="fas fa-file-pdf"></i>
                @lang('trans.no_documents_uploaded')
            </div>
        @else
            <ol class="doc-list">
                @foreach ($requiredDocs as $index => $requiredDoc)
                    @php
                        $existingDoc = $demandeAutorisation->documents
                            ->where('type_document_id', $requiredDoc->id)
                            ->first();
                        $typeName = LaravelLocalization::getCurrentLocale() == 'fr'
                            ? $requiredDoc->nom_fr
                            : $requiredDoc->nom_en;
                        $fileName = $existingDoc ? basename($existingDoc->url) : null;
                    @endphp

                    <li class="doc-item{{ $existingDoc ? ' is-done' : '' }}">
                        <div class="doc-item__top">
                            <span class="doc-item__name">{{ $typeName }}</span>

                            @if ($existingDoc)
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
                            @if ($existingDoc)
                                {{-- Pièce fournie : icône + nom du fichier, puis les actions --}}
                                <div class="doc-item__file">
                                    <i class="fas fa-file-pdf"></i>
                                    <span class="doc-item__filename" title="{{ $fileName }}">{{ $fileName }}</span>
                                </div>

                                <div class="doc-item__actions">
                                    <a href="{{ $existingDoc->file_url }}" target="_blank"
                                        class="doc-icon-btn doc-icon-btn--blue view-document"
                                        title="@lang('trans.view')">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button" class="doc-icon-btn doc-icon-btn--yellow replace-document"
                                        data-id="{{ $existingDoc->id }}" data-type-id="{{ $requiredDoc->id }}"
                                        data-type-name="{{ $typeName }}" title="@lang('trans.replace')">
                                        <i class="fas fa-sync"></i>
                                    </button>
                                    <button type="button" class="doc-icon-btn doc-icon-btn--red delete-document"
                                        data-id="{{ $existingDoc->id }}" title="@lang('trans.delete')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            @else
                                {{-- Pièce manquante : pas d'input, un simple bouton d'upload --}}
                                <span class="doc-item__hint">@lang('trans.no_documents_uploaded')</span>

                                <div class="doc-item__actions">
                                    <button type="button" class="anac-btn anac-btn--primary upload-document"
                                        data-type-id="{{ $requiredDoc->id }}" data-type-name="{{ $typeName }}">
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

@push('custom')
    <script>
        $(document).ready(function() {
            const uploadRoute = "{{ url('/user/documents') }}";
            const demandeId = '{{ $demandeAutorisation->id }}';
            const TXT = {
                upload: @json(__('trans.upload')),
                replace: @json(__('trans.replace')),
                replaceDocument: @json(__('trans.replace_document')),
                selectFile: @json(__('trans.select_pdf_document'))
            };

            let docMode = 'upload';
            let docId = null;

            // Ouverture du modal (ajout OU remplacement selon le bouton cliqué)
            function openDocModal(mode, typeId, typeName, id) {
                docMode = mode;
                docId = id || null;

                $('#replace_piece').val('');
                $('#replace-file-name').hide().find('.doc-drop__filename').text('');
                $('#replace-doc-type').text(typeName || '—');
                $('#replaceDocumentModal').data('type-id', typeId);
                $('#replaceDocumentModal').data('type-name', typeName);

                if (mode === 'replace') {
                    $('#docModalTitle').html('<i class="fas fa-sync"></i> <span>' + TXT.replaceDocument +
                        '</span>');
                    $('#docModalSubmitLabel').text(TXT.replace);
                } else {
                    $('#docModalTitle').html('<i class="fas fa-file-upload"></i> <span>' + TXT.upload +
                        '</span>');
                    $('#docModalSubmitLabel').text(TXT.upload);
                }

                $('#replaceDocumentModal').modal('show');
            }

            $(document).on('click', '.upload-document', function() {
                openDocModal('upload', $(this).data('type-id'), $(this).data('type-name'));
            });

            $(document).on('click', '.replace-document', function() {
                openDocModal('replace', $(this).data('type-id'), $(this).data('type-name'), $(this).data('id'));
            });

            // Aperçu du nom du fichier choisi
            $(document).on('change', '#replace_piece', function() {
                if (this.files && this.files.length) {
                    $('#replace-file-name').show().find('.doc-drop__filename').text(this.files[0].name);
                } else {
                    $('#replace-file-name').hide();
                }
            });

            // Validation du modal : envoi (POST) ou remplacement (PUT)
            $(document).on('click', '#confirmReplace', function() {
                const input = document.getElementById('replace_piece');
                if (!input || !input.files.length) {
                    toastr.warning(TXT.selectFile);
                    return;
                }

                const $modal = $('#replaceDocumentModal');
                const typeId = $modal.data('type-id');
                const file = input.files[0];

                let formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');

                let url = uploadRoute;
                if (docMode === 'replace') {
                    url = uploadRoute + '/' + docId;
                    formData.append('_method', 'PUT');
                    formData.append('piece', file);
                } else {
                    formData.append('demande_autorisation_id', demandeId);
                    formData.append('type_document_id[]', typeId);
                    formData.append('pieces[]', file);
                }

                const $btn = $(this);
                const originalHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                $('#docModalProgress').show().find('.progress-bar').css('width', '0%');

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        let xhr = new window.XMLHttpRequest();
                        xhr.upload.addEventListener('progress', function(evt) {
                            if (evt.lengthComputable) {
                                let percent = (evt.loaded / evt.total) * 100;
                                $('#docModalProgress .progress-bar').css('width', percent + '%');
                            }
                        }, false);
                        return xhr;
                    },
                    success: function(response) {
                        toastr.success(response.message || TXT.upload);
                        $modal.modal('hide');
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    },
                    error: function(xhr) {
                        let message = TXT.selectFile;
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        toastr.error(message);
                        $btn.prop('disabled', false).html(originalHtml);
                        $('#docModalProgress').hide();
                    }
                });
            });

            // Suppression d'un document
            $(document).on('click', '.delete-document', function() {
                const id = $(this).data('id');

                Swal.fire({
                    title: @json(__('trans.confirm_delete_title')),
                    text: @json(__('trans.confirm_delete_text')),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: @json(__('trans.confirm_delete_yes')),
                    cancelButtonText: @json(__('trans.cancel'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: uploadRoute + '/' + id,
                            type: 'DELETE',
                            data: {
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(response) {
                                toastr.success(response.message || @json(__('trans.deleted_success')));
                                setTimeout(function() {
                                    location.reload();
                                }, 900);
                            },
                            error: function() {
                                toastr.error(@json(__('trans.delete_error')));
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
