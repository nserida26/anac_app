{{--
    Mention « Document confidentiel » d'un fichier de rapport médical.
    $document (optionnel) : nom de colonne ; le badge ne s'affiche que pour un document
    confidentiel (ExamenMedical::DOCUMENTS_CONFIDENTIELS). Sans $document, il s'affiche toujours.
--}}
@if (!isset($document) || \App\Models\ExamenMedical::estConfidentiel($document))
    <span class="badge badge-danger ml-1"><i class="fas fa-lock" aria-hidden="true"></i> @lang('trans.document_confidentiel')</span>
@endif
