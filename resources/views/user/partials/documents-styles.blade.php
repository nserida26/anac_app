    <style>
        /* ── Section Documents : alignée sur le design du layout (navy & or) ── */
        .doc-intro {
            margin: 0 0 1rem;
            font-size: 0.9rem;
            color: var(--anac-gray-600);
        }

        /* Liste des pièces à fournir */
        .doc-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .doc-item {
            padding: 0.9rem 1rem;
            border: 1px solid var(--anac-gray-200);
            border-radius: var(--anac-radius-sm);
            background: var(--anac-white);
            transition: var(--anac-transition);
        }

        .doc-item:hover {
            border-color: var(--anac-gray-400);
            box-shadow: var(--anac-shadow-sm);
        }

        .doc-item.is-done {
            border-color: #cde8d6;
            background: linear-gradient(180deg, #f6fbf7 0%, var(--anac-white) 60%);
        }

        .doc-item__top {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.6rem;
        }

        .doc-item__name {
            font-weight: 600;
            color: var(--anac-gray-800);
        }

        .doc-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.25em 0.7em;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .doc-pill--ok {
            background: #e7f6ed;
            color: #1e7a47;
        }

        .doc-pill--todo {
            background: var(--anac-gray-100);
            color: var(--anac-gray-600);
        }

        /* Ligne de contrôle : fichier / bouton, puis actions alignées à droite */
        .doc-item__control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Fichier renseigné : icône + nom du fichier */
        .doc-item__file {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            min-width: 0;
            flex: 1 1 auto;
            color: var(--anac-gray-800);
            font-size: 0.88rem;
        }

        .doc-item__file > i {
            flex: 0 0 auto;
            font-size: 1.05rem;
            color: #c0392b;
        }

        .doc-item__filename {
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Pièce non renseignée */
        .doc-item__hint {
            flex: 1 1 auto;
            min-width: 0;
            font-size: 0.85rem;
            color: var(--anac-gray-600);
        }

        .doc-item__actions {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            flex: 0 0 auto;
        }

        /* Boutons d'action carrés (icônes) */
        .doc-icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            flex: 0 0 auto;
            border: none;
            border-radius: var(--anac-radius-sm);
            font-size: 0.9rem;
            cursor: pointer;
            text-decoration: none;
            transition: var(--anac-transition);
        }

        .doc-icon-btn:hover {
            filter: brightness(0.95);
            transform: translateY(-1px);
            text-decoration: none;
        }

        .doc-icon-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .doc-icon-btn--blue {
            background: #e8f1fb;
            color: #2563a8;
        }

        .doc-icon-btn--yellow {
            background: #fdf4dd;
            color: #9c7c1a;
        }

        .doc-icon-btn--red {
            background: #fdecec;
            color: #c0392b;
        }

        /* Zone de dépôt dans le modal (ajout / remplacement) */
        .doc-drop {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            padding: 1.25rem 1rem;
            cursor: pointer;
            text-align: center;
            border: 1.5px dashed var(--anac-gray-400);
            border-radius: var(--anac-radius-sm);
            background: var(--anac-gray-50);
            color: var(--anac-gray-600);
            font-size: 0.88rem;
            transition: var(--anac-transition);
        }

        .doc-drop:hover {
            border-color: var(--anac-primary);
            background: var(--anac-white);
        }

        .doc-drop > i {
            font-size: 1.4rem;
            color: var(--anac-primary);
        }

        .doc-drop__input {
            display: none;
        }

        .doc-drop__file {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.6rem;
            padding: 0.55rem 0.75rem;
            border-radius: var(--anac-radius-sm);
            background: #fdecec;
            color: #c0392b;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .doc-drop__file > i {
            flex: 0 0 auto;
        }

        .doc-drop__filename {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .doc-modal-progress {
            display: none;
            height: 10px;
            margin-top: 0.85rem;
            border-radius: 999px;
            background: var(--anac-gray-200);
            overflow: hidden;
        }

        .doc-modal-progress .progress-bar {
            background: linear-gradient(90deg, var(--anac-primary) 0%, var(--anac-accent) 100%);
            font-size: 0;
        }

        /* État vide global (aucune pièce requise) */
        .doc-empty {
            padding: 2rem 1rem;
            text-align: center;
            border: 1.5px dashed var(--anac-gray-200);
            border-radius: var(--anac-radius-sm);
            background: var(--anac-gray-50);
            color: var(--anac-gray-600);
        }

        .doc-empty i {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 1.6rem;
            color: var(--anac-gray-400);
        }

        @media (max-width: 575.98px) {
            .anac-card-head__count {
                display: none;
            }

            .doc-item__control {
                flex-wrap: wrap;
            }

            .doc-item__hint,
            .doc-item__file {
                flex: 1 1 100%;
            }

            .doc-item__actions {
                width: 100%;
                justify-content: flex-end;
            }
        }
    </style>
