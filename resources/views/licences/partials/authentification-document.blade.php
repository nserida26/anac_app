{{--
    Authentification de licence : document officiel imprimable (A4), monochrome.
    Partagé par l'impression admin (admin.licences.auth) et par celle du titulaire
    (user.licences.authentification.print), qui reçoivent les mêmes variables.
    Seul le logo de l'ANAC est un élément graphique ; photo, signature, cachet et
    QR code sont des données du dossier.

    Variables attendues : $licence, $demande, $demandeur, $medical_certificat,
    $competence_demandeur et les qualifications de licences.partials.qualifications.
--}}
@php
    $currentDate = $currentDate ?? \Carbon\Carbon::now();

    $dateNaissance = $licence->date_naissance ? \Carbon\Carbon::parse($licence->date_naissance)->format('d/m/Y') : null;
    $dateDeliverance = $licence->date_deliverance ? \Carbon\Carbon::parse($licence->date_deliverance)->format('d/m/Y') : null;
    $dateExpiration = $licence->date_expiration ? \Carbon\Carbon::parse($licence->date_expiration)->format('d/m/Y') : null;
    $dateMiseAJour = $licence->date_mise_a_jour ? \Carbon\Carbon::parse($licence->date_mise_a_jour)->format('d/m/Y') : null;
    $dateExpirationQr = $licence->date_expiration ? \Carbon\Carbon::parse($licence->date_expiration)->format('d-M-Y') : '';

    // Identité du titulaire : la licence fait foi, le demandeur comble les champs absents.
    $lieuNaissance = $licence->lieu_naissance ?: ($demandeur->lieu_naissance ?? null);
    $adresse = $licence->adresse ?: ($demandeur->adresse ?? null);

    $typeLicenceId = $licence->demande?->typeLicence?->id;
    $typeDemandeId = $licence->demande?->typeDemande?->id;

    // Certificat médical : validité du certificat, prolongée selon le calcul choisi sur la licence.
    $medicalDate = null;
    $medicalClasse = null;
    if (!empty($medical_certificat)) {
        $medicalExpiration = \Carbon\Carbon::parse($medical_certificat->date_examen)
            ->addMonths((int) $medical_certificat->validite);

        if ($licence->type_calcul === 'jours' && (int) $licence->jours_supplementaires > 0) {
            $medicalExpiration->addDays((int) $licence->jours_supplementaires);
        } elseif ($licence->type_calcul === 'fin_mois') {
            $medicalExpiration->endOfMonth();
        }

        $medicalDate = $medicalExpiration->format('d-M-Y');
        $medicalClasse = match (true) {
            in_array($typeLicenceId, [27, 28, 29, 30]) => 'Class 1',
            in_array($typeLicenceId, [31, 32, 39]) => 'Class 2',
            in_array($typeLicenceId, [35, 36, 37, 38]) => 'Class 3',
            default => null,
        };
    }

    // Compétence linguistique : niveau et échéance de l'ELP le plus récent.
    $elpNiveau = $competence_demandeur->niveau ?? null;
    $elpExpiration = $elpNiveau !== null && in_array((int) $elpNiveau, [4, 5])
        ? $competence_demandeur->date_expiration?->format('d/m/Y')
        : null;

    $photo = $licence->photo ? asset('uploads/' . $licence->photo) : null;
    $signatureTitulaire = $licence->signature ? asset('uploads/' . $licence->signature) : null;
    $signatureAutorite = $licence->signature_dg ? asset('uploads/' . $licence->signature_dg) : null;
    $cachet = $licence->cachet ? asset('uploads/' . $licence->cachet) : null;
    $reference = $licence->numero_licence ?: ($demande->code ?? '—');
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication of licence — {{ $reference }}</title>
    <style>
        @font-face {
            font-family: 'LouguiyaFR';
            src: url('/assets/admin/fonts/Louguiya/LouguiyaFR.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'LouguiyaFR';
            src: url('/assets/admin/fonts/Louguiya/LouguiyaFR Bold.ttf') format('truetype');
            font-weight: bold;
            font-style: normal;
            font-display: swap;
        }

        @page {
            size: A4 portrait;
            margin: 14mm 15mm 12mm;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'LouguiyaFR', 'Times New Roman', Times, serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #000;
            background: #ececec;
        }

        /* Feuille A4 affichée à l'écran ; en impression, la page @page fait le cadrage. */
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto;
            padding: 14mm 15mm 12mm;
            background: #fff;
            box-shadow: 0 2px 14px rgba(0, 0, 0, .2);
        }

        .toolbar {
            text-align: center;
            padding-top: 16px;
        }

        .toolbar button {
            font-family: inherit;
            font-size: 9pt;
            letter-spacing: .12em;
            text-transform: uppercase;
            padding: 8px 22px;
            background: #fff;
            color: #000;
            border: 1px solid #000;
            cursor: pointer;
        }

        .toolbar button:hover {
            background: #000;
            color: #fff;
        }

        /* ── En-tête officiel ───────────────────────────────────────────── */
        .doc-header {
            display: flex;
            align-items: center;
            gap: 7mm;
            padding-bottom: 3.5mm;
            border-bottom: 1.6pt solid #000;
        }

        .doc-logo {
            width: 22mm;
            height: auto;
            flex: none;
            /* Seul élément en couleur du document : conservé tel quel à l'impression. */
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .doc-header-text {
            flex: 1;
            min-width: 0;
        }

        .doc-header-text .etat {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .doc-header-text .ministere,
        .doc-header-text .agence {
            font-size: 8pt;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #333;
        }

        .doc-header-text .agence {
            margin-top: 1mm;
            font-size: 8.5pt;
            color: #000;
            font-weight: bold;
        }

        .doc-header-meta {
            flex: none;
            align-self: flex-start;
            text-align: right;
            font-size: 7pt;
            line-height: 1.5;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #444;
        }

        /* ── Titre du document ──────────────────────────────────────────── */
        .doc-title {
            margin: 5mm 0 4mm;
            padding: 2.5mm 0;
            text-align: center;
            border-top: .6pt solid #000;
            border-bottom: .6pt solid #000;
        }

        .doc-title h1 {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: .18em;
            text-transform: uppercase;
        }

        .doc-title .sous-titre {
            margin-top: 1mm;
            font-size: 8pt;
            letter-spacing: .22em;
            text-transform: uppercase;
            color: #444;
        }

        /* ── Blocs ──────────────────────────────────────────────────────── */
        .section {
            margin-top: 4.5mm;
            break-inside: avoid;
        }

        .section > h2 {
            margin: 0 0 2.5mm;
            padding-bottom: 1mm;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: .14em;
            text-transform: uppercase;
            border-bottom: .6pt solid #000;
        }

        .section > h2 .numero {
            display: inline-block;
            min-width: 6mm;
            color: #000;
        }

        /* ── Identité ───────────────────────────────────────────────────── */
        .identite {
            display: flex;
            gap: 6mm;
            align-items: flex-start;
        }

        .identite-photo {
            flex: none;
            width: 32mm;
        }

        .cadre-photo {
            width: 32mm;
            height: 42mm;
            border: .8pt solid #000;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 7pt;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: #666;
            background: #f7f7f7;
        }

        .cadre-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .identite-champs {
            flex: 1;
            min-width: 0;
        }

        /* ── Champs définis ─────────────────────────────────────────────── */
        .champ {
            display: flex;
            gap: 3mm;
            padding: 1.4mm 0;
            border-bottom: .4pt solid #bbb;
        }

        .champ:last-child {
            border-bottom: none;
        }

        .champ dt {
            flex: none;
            width: 38mm;
            font-size: 7pt;
            letter-spacing: .07em;
            text-transform: uppercase;
            color: #444;
            padding-top: .5mm;
        }

        .champ dd {
            flex: 1;
            margin: 0;
            font-weight: bold;
            font-size: 9.5pt;
            word-break: break-word;
        }

        /* ── Encadrés de contenu ────────────────────────────────────────── */
        .encadre {
            border: .8pt solid #000;
            padding: 2.5mm 3mm;
            font-size: 9pt;
        }

        .encadre p {
            margin: 0 0 1.2mm;
            line-height: 1.5;
        }

        .encadre p:last-child {
            margin-bottom: 0;
        }

        .encadre span {
            font-weight: bold;
        }

        .encadre .vide {
            color: #555;
            font-style: italic;
        }

        /* ── Paires de champs (médical / linguistique) ──────────────────── */
        .colonnes {
            display: flex;
            border: .8pt solid #000;
        }

        .colonnes > div {
            flex: 1;
            padding: 2.5mm 3mm;
            border-right: .6pt solid #000;
        }

        .colonnes > div:last-child {
            border-right: none;
        }

        .colonne-libelle {
            font-size: 6.5pt;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #444;
            margin-bottom: 1mm;
        }

        .colonne-valeur {
            font-size: 9.5pt;
            font-weight: bold;
        }

        /* ── Validité ───────────────────────────────────────────────────── */
        .validite {
            display: flex;
            border: .8pt solid #000;
        }

        .validite > div {
            flex: 1;
            padding: 2.5mm 3mm;
            border-right: .6pt solid #000;
        }

        .validite > div:last-child {
            border-right: none;
        }

        .validite .date {
            margin-top: .8mm;
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: .03em;
        }

        .validite .principale {
            background: #ededed;
        }

        /* ── Déclaration ────────────────────────────────────────────────── */
        .declaration {
            margin: 4.5mm 0 0;
            padding: 2.5mm 3mm;
            border-left: 2pt solid #000;
            background: #f7f7f7;
            font-size: 8pt;
            line-height: 1.55;
            text-align: justify;
            break-inside: avoid;
        }

        /* ── Signatures et QR ───────────────────────────────────────────── */
        .signatures {
            display: flex;
            gap: 0;
            margin-top: 5mm;
            break-inside: avoid;
        }

        .signatures > div {
            flex: 1;
            padding: 0 4mm;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
        }

        .signatures .libelle {
            font-size: 6.5pt;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #333;
            margin-bottom: 1.5mm;
        }

        .signatures .zone {
            height: 18mm;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .signatures .zone img {
            max-width: 34mm;
            max-height: 17mm;
        }

        .signatures .ligne {
            width: 88%;
            margin-top: 1.5mm;
            padding-top: 1mm;
            border-top: .6pt solid #000;
            font-size: 6.5pt;
            color: #444;
        }

        .qr {
            font-size: 0;
            line-height: 0;
        }

        .qr svg,
        .qr img {
            width: 24mm;
            height: 24mm;
        }

        /* ── Pied de page ───────────────────────────────────────────────── */
        .doc-footer {
            margin-top: 6mm;
            padding-top: 2mm;
            border-top: .6pt solid #000;
            display: flex;
            justify-content: space-between;
            gap: 5mm;
            font-size: 6.5pt;
            letter-spacing: .05em;
            color: #333;
            break-inside: avoid;
        }

        .doc-footer .droite {
            text-align: right;
            white-space: nowrap;
        }

        /* ── Impression ─────────────────────────────────────────────────── */
        @media print {
            body {
                background: #fff;
                font-size: 9.5pt;
            }

            .sheet {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }

            .no-print {
                display: none !important;
            }

            a {
                color: #000;
                text-decoration: none;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Print document</button>
    </div>

    <div class="sheet">
        <header class="doc-header">
            <img src="{{ asset('assets/admin/imgs/logo.png') }}" alt="ANAC" class="doc-logo">
            <div class="doc-header-text">
                <div class="etat">Islamic Republic of Mauritania</div>
                <div class="ministere">Ministry of Equipment and Transport</div>
                <div class="agence">National Civil Aviation Agency</div>
            </div>
            <div class="doc-header-meta">
                RTA1-PEL<br>
                ICAO Annex 1
            </div>
        </header>

        <div class="doc-title">
            <h1>Authentication of Licence</h1>
            <div class="sous-titre">Attestation de licence — {{ $reference }}</div>
        </div>

        {{-- I. Titulaire ─────────────────────────────────────────────────── --}}
        <section class="section">
            <h2><span class="numero">I.</span> Licence holder</h2>
            <div class="identite">
                <div class="identite-photo">
                    <div class="cadre-photo">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="Photograph of holder">
                        @else
                            Photograph
                        @endif
                    </div>
                </div>

                <dl class="identite-champs">
                    <div class="champ">
                        <dt>Full name</dt>
                        <dd>{{ $licence->np ?: '—' }}</dd>
                    </div>
                    <div class="champ">
                        <dt>Date of birth</dt>
                        <dd>{{ $dateNaissance ?: '—' }}</dd>
                    </div>
                    <div class="champ">
                        <dt>Place of birth</dt>
                        <dd>{{ $lieuNaissance ?: '—' }}</dd>
                    </div>
                    <div class="champ">
                        <dt>Nationality</dt>
                        <dd>{{ $licence->nationalite ? strtoupper($licence->nationalite) : '—' }}</dd>
                    </div>
                    <div class="champ">
                        <dt>Address</dt>
                        <dd>{{ $adresse ?: '—' }}</dd>
                    </div>
                    <div class="champ">
                        <dt>Title of licence</dt>
                        <dd>{{ $licence->type_licence ?: '—' }}</dd>
                    </div>
                    <div class="champ">
                        <dt>Category</dt>
                        <dd>{{ $licence->categorie_licence ?: '—' }}</dd>
                    </div>
                    <div class="champ">
                        <dt>Serial number</dt>
                        <dd>{{ $licence->numero_licence ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- II. Qualifications ───────────────────────────────────────────── --}}
        <section class="section">
            <h2><span class="numero">II.</span> Ratings and qualifications</h2>
            <div class="encadre">
                @include('licences.partials.qualifications', ['masquerExpirees' => false])
            </div>
        </section>

        {{-- III. Médical et linguistique ─────────────────────────────────── --}}
        <section class="section">
            <h2><span class="numero">III.</span> Medical fitness and language proficiency</h2>
            <div class="colonnes">
                <div>
                    <div class="colonne-libelle">Aeronautical medical assessment</div>
                    <div class="colonne-valeur">
                        @if ($medicalDate)
                            Medical certificate{{ $medicalClasse ? ' (' . $medicalClasse . ' [' . $medicalDate . '])' : ' [' . $medicalDate . ']' }}
                        @else
                            <span class="vide">No certificate recorded</span>
                        @endif
                    </div>
                </div>
                <div>
                    <div class="colonne-libelle">Language proficiency — Section XIII</div>
                    <div class="colonne-valeur">
                        @if ($elpNiveau !== null)
                            ELP level {{ $elpNiveau }}{{ $elpExpiration ? ' [' . $elpExpiration . ']' : '' }}
                        @else
                            <span class="vide">Not recorded</span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- IV. Validité ─────────────────────────────────────────────────── --}}
        <section class="section">
            <h2><span class="numero">IV.</span> Validity</h2>
            <div class="validite">
                <div>
                    <div class="colonne-libelle">Date of issue</div>
                    <div class="date">{{ $dateDeliverance ?: '—' }}</div>
                </div>
                <div>
                    <div class="colonne-libelle">Last update</div>
                    <div class="date">{{ $dateMiseAJour ?: '—' }}</div>
                </div>
                <div class="principale">
                    <div class="colonne-libelle">Expiry date</div>
                    <div class="date">{{ $dateExpiration ?: '—' }}</div>
                </div>
            </div>
        </section>

        <p class="declaration">
            This authentication is issued in accordance with Mauritanian Regulation RTA1-PEL and compliant with
            applicable ICAO Standards. The holder has been found to be qualified to exercise the privileges of this
            licence, within the ratings listed above and until the expiry date stated in section IV.
            @if ($typeDemandeId !== null && !in_array($typeDemandeId, [1, 3]))
                Licence updated by DSV ANAC on {{ $dateMiseAJour ?: '—' }}.
            @endif
        </p>

        {{-- Signatures et contrôle ──────────────────────────────────────── --}}
        <section class="signatures">
            <div>
                <div class="libelle">Signature of holder</div>
                <div class="zone">
                    @if ($signatureTitulaire)
                        <img src="{{ $signatureTitulaire }}" alt="Signature of holder">
                    @endif
                </div>
                <div class="ligne">{{ $licence->np ?: '—' }}</div>
            </div>
            <div>
                <div class="libelle">Seal of authority</div>
                <div class="zone">
                    @if ($cachet)
                        <img src="{{ $cachet }}" alt="Seal of authority">
                    @endif
                </div>
                <div class="ligne">ANAC — Nouakchott</div>
            </div>
            <div>
                <div class="libelle">Licence issuer signature</div>
                <div class="zone">
                    @if ($signatureAutorite)
                        <img src="{{ $signatureAutorite }}" alt="Signature of the Director General">
                    @endif
                </div>
                <div class="ligne">Director General — {{ $dateDeliverance ?: '—' }}</div>
            </div>
            <div>
                <div class="libelle">Verification</div>
                <div class="zone">
                    <div class="qr">
                        {!! QrCode::size(110)->errorCorrection('H')->margin(0)->encoding('UTF-8')->generate(
                                json_encode([
                                    $licence->categorie_licence,
                                    $licence->type_licence,
                                    $licence->numero_licence,
                                    $licence->np,
                                    $dateExpirationQr,
                                ]),
                            ) !!}
                    </div>
                </div>
                <div class="ligne">{{ $reference }}</div>
            </div>
        </section>

        <footer class="doc-footer">
            <div>
                National Civil Aviation Agency — Flight Safety Department<br>
                Nouakchott, Islamic Republic of Mauritania
            </div>
            <div class="droite">
                Ref. {{ $reference }}<br>
                Issued on {{ $dateDeliverance ?: '—' }}
            </div>
        </footer>
    </div>
</body>

</html>
