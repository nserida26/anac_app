{{-- Thème visuel commun des modales de l'espace /dir (DTA). --}}
{{-- Chargé une seule fois par page, après public/css/custom-design.css. --}}
<style>
    /* Coquille : coins arrondis, ombre profonde, voile plus dense. */
    .anac-app .modal .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 14px;
        box-shadow: 0 18px 45px rgba(11, 44, 77, 0.22);
    }

    .anac-app .modal-backdrop.show {
        opacity: 0.5;
    }

    /* En-tête dégradé, sauf en-têtes déjà colorés sémantiquement ou personnalisés. */
    .anac-app .modal .modal-header:not(.bg-warning):not(.bg-success):not(.bg-danger):not(.bg-primary):not(.anac-notify__header) {
        padding: 0.9rem 1.1rem;
        border-top: 3px solid var(--anac-accent);
        border-bottom: 0;
        background: linear-gradient(135deg, var(--anac-primary) 0%, #1d5f96 100%);
        color: var(--anac-white);
    }

    /* Variante destructive : dégradé rouge. */
    .anac-app .modal .modal-content.anac-modal--danger .modal-header:not(.anac-notify__header) {
        background: linear-gradient(135deg, #b3261e 0%, #dc3545 100%);
        border-top-color: #8c1d18;
    }

    .anac-app .modal .modal-header:not(.bg-warning):not(.bg-success):not(.bg-danger):not(.bg-primary):not(.anac-notify__header) .modal-title,
    .anac-app .modal .modal-header:not(.bg-warning):not(.bg-success):not(.bg-danger):not(.bg-primary):not(.anac-notify__header) .modal-title i,
    .anac-app .modal .modal-header:not(.bg-warning):not(.bg-success):not(.bg-danger):not(.bg-primary):not(.anac-notify__header) .close {
        color: var(--anac-white);
    }

    .anac-app .modal .modal-header .modal-title {
        font-size: 1rem;
        font-weight: 600;
    }

    .anac-app .modal .modal-header .close {
        opacity: 0.85;
        text-shadow: none;
    }

    .anac-app .modal .modal-header .close:hover {
        opacity: 1;
    }

    /* Corps et pied de modale. */
    .anac-app .modal .modal-body {
        background: #fbfcfe;
    }

    .anac-app .modal .modal-footer {
        padding: 0.85rem 1.1rem;
        border-top: 1px solid #e6ecf3;
        background: #f8fafc;
    }

    /* Formulaires : libellés lisibles, champs arrondis, focus ANAC. */
    .anac-app .modal .form-group > label {
        color: var(--anac-primary);
        font-size: 0.85rem;
        font-weight: 600;
    }

    .anac-app .modal .form-control,
    .anac-app .modal .custom-select {
        border-radius: 8px;
    }

    .anac-app .modal .form-control:focus,
    .anac-app .modal .custom-select:focus {
        border-color: var(--anac-primary);
        box-shadow: 0 0 0 0.2rem rgba(29, 95, 150, 0.15);
    }

    .anac-app .modal .btn {
        border-radius: 8px;
        font-weight: 600;
    }

    .anac-app .modal .alert {
        border-radius: 10px;
    }

    .anac-app .modal .select2-container--bootstrap4 .select2-selection {
        border-radius: 8px;
    }

    .anac-app .modal .custom-control-input:checked ~ .custom-control-label::before {
        background-color: var(--anac-primary);
        border-color: var(--anac-primary);
    }
</style>
