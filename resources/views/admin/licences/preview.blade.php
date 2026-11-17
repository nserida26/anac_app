<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Card</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Define the font */
        @font-face {
            font-family: 'LouguiyaFR';
            src: url('/assets/admin/fonts/Louguiya/LouguiyaFR.ttf') format('ttf'),
                url('/assets/admin/fonts/Louguiya/LouguiyaFR.ttf') format('ttf');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        @font-face {
            font-family: 'LouguiyaFR';
            src: url('/assets/admin/fonts/Louguiya/LouguiyaFR Bold.ttf') format('ttf'),
                url('/assets/admin/fonts/Louguiya/LouguiyaFR Bold.ttf') format('ttf');
            font-weight: bold;
            font-style: normal;
            font-display: swap;
        }

        body {
            font-family: 'LouguiyaFR', sans-serif;
        }

        .id-card {
            width: 600px;
            height: 350px;
            padding: 15px;
            box-shadow: 3px 3px 10px rgba(0, 0, 0, 0.3);
            position: relative;
            margin-bottom: 20px;
            font-size: 13px;
            color: #000;
            /* Set text color to black */
            font-weight: bold;
            /* Make text bold */
        }

        .signature-demandeur {
            position: absolute;
            top: 270px;
            /* Adjusted upward to be closer to other elements */
            left: 30px;
            width: 40mm;
            /* Slightly wider container */
            text-align: left;
            /* Align text and image to left */
            display: flex;
            align-items: center;
            gap: 5px;
            /* Space between "VII" and the signature */
            font-size: 13px;
            font-weight: bold;
        }

        .photo {
            width: 40mm;
            height: 50mm;
            position: absolute;
            top: 30px;
            left: 30px;
            right: 20px;
        }

        .id-details-front {
            margin-left: 175px;
        }

        .id-details-back {
            margin-left: 130px;
        }

        h5 {
            margin: 0 0;
            color: #000;
            font-weight: bold;
            line-height: 1.6;
        }

        p {
            font-size: 13px;
            margin: 0 0;
            color: #000;
            font-weight: bold;
        }

        .id-details-front p {
            line-height: 2.3;
        }

        li {
            font-size: 10px;
            color: #000;
            /* Set text color to black */
            font-weight: bold;
            /* Make text bold */
        }

        .no-bullets {
            list-style-type: none;
        }

        .no-bullets li {
            white-space: nowrap;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .button-group {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }

        @media print {
            .button-group {
                display: none;
            }
        }

        /* Styles pour le back side avec ajustement dynamique */
        .id-details-back.dynamic-font {
            font-size: 15px;
        }

        .id-details-back.dynamic-font p {
            font-size: 15px;
        }

        .id-details-back.dynamic-font li {
            font-size: 12px;
        }

        .id-details-back.dynamic-font .id-details-front p {
            line-height: 1.7;
        }

        .id-details-back.dynamic-font h5 {
            line-height: 1.2;
        }
    </style>
</head>

<body>
    <div class="container mt-3 d-flex justify-content-center flex-column align-items-center">
        <div class="button-group">
            <button id="printID" class="btn btn-secondary">Print ID</button>
        </div>
        <div id="idCardContainer">
            <!-- Front Side -->
            <div class="id-card" id="frontSide">
                <h5 style="text-align: center;margin-top: 50px;margin-bottom: 15px;font-size: 15px;">
                    {{ strtoupper($licence->categorie_licence) }}
                </h5>
                <img style="margin-top: 60px;" src="{{ asset('/uploads/' . $licence->photo) }}" alt="Profile Photo"
                    class="photo">
                <p class="signature-demandeur">
                    VII <img src="{{ asset('/uploads/' . $licence->signature) }}" width="120" height="80">
                </p>

                <!-- Placeholder for profile photo -->
                <div class="id-details-front">
                    <div style="display: flex; gap: 100px;">
                        <p>II {{ $licence->type_licence }}</p>
                        <p>III {{ $licence->numero_licence }}</p>
                    </div>
                    <p>IV {{ $licence->np }}</p>
                    @php
                        use Carbon\Carbon;
                        $date_naissance = Carbon::parse($licence->date_naissance);
                        $date_naissance = $date_naissance->format('d-m-Y');

                        $date_deliverance = Carbon::parse($licence->date_deliverance);
                        $date_deliverance = $date_deliverance->format('d-m-Y');

                        $date_expiration = Carbon::parse($dateExpiration ?? $licence->date_expiration);
                        $date_expiration = $date_expiration->format('d-m-Y');

                        $date_mise_a_jour = Carbon::parse($licence->date_mise_a_jour);
                        $date_mise_a_jour = $date_mise_a_jour->format('d-m-Y');
                    @endphp
                    <div style="display: flex; gap: 45px;">
                        <p>IVa {{ $date_naissance }}</p>
                        <p>VI {{ strtoupper($licence->nationalite) }}</p>
                    </div>
                    <p>V {{ $licence->adresse }}</p>
                    <p>VIII Issued in accordance with Mauritanian Regulation RTA1-PEL and compliant with applicable ICAO
                        Standards</p>
                    <p>IX This licence is valid only with a valid medical for <br> the holder's privileges
                    </p>
                </div>
            </div>

            <!-- Back Side -->
            <div class="id-card" id="backSide">
                <div class="id-details-back" id="dynamicBackContent">
                    <p>X First issue date {{ $date_deliverance }} </p>
                    
                    <p>X Reissue date {{ date('d-m-Y') }}<img src="{{ asset('/uploads/' . $licence->signature_dg) }}"
                            width="100" height="50"></p>
                    
                    <p>XI <img src="{{ asset('/uploads/' . $licence->cachet) }}" width="100" height="110"
                            style="margin-right: 40px">

                        XIVc {!! QrCode::size(100)->errorCorrection('H')->margin(0)->encoding('UTF-8')->generate(
                                json_encode([
                                    $licence->categorie_licence,
                                    $licence->type_licence,
                                    $licence->numero_licence,
                                    $licence->np,
                                    $date_expiration,
                                ]),
                            ) !!}
                    </p>
                    <p style="margin-top: 5px">
XII
@php
    $currentDate = Carbon::now();
    $typeDetails = [];
@endphp
@include('licences.partials.qualifications')
                    </p>
                    @if (!empty($competence_demandeur))
                        @php
                            $langStartDate = null;
                            $langExpiryDate = null;
                            $showLang = false;

                            if (in_array($competence_demandeur->niveau, [4, 5])) {
                                $langStartDate = $competence_demandeur->date;
                                $langStartDate = Carbon::parse($langStartDate);
                                $langExpiryDate = $langStartDate->copy()->addMonths($competence_demandeur->validite);

                                if ($currentDate->lte($langExpiryDate)) {
                                    $showLang = true;
                                    $langExpiryDateFormatted = $langExpiryDate->format('d-m-Y');
                                }
                            } else {
                                $showLang = true;
                            }
                        @endphp

                        @if ($showLang)
                            <p>XIII E L P Level {{ $competence_demandeur->niveau }}
                                @if (!empty($langStartDate) && in_array($competence_demandeur->niveau, [4, 5]))
                                    [{{ $langExpiryDateFormatted }}]
                                @endif
                            </p>
                        @endif
                    @endif
                    @if (!in_array($licence->demande->typeDemande->id, [1, 3]))
                        <p>XIVa Licence updated by :
                            @if (optional($licence->demande->etatDemande)->pel_dsv_signer)
                                PEL
                            @else
                                DSV
                            @endif
                        </p>
                    @endif

                    <p>XIVb Licence expiry date : {{ $date_expiration }}</p>

                </div>
            </div>
        </div>
    </div>
</body>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>


<script>
    $(document).ready(function() {
        // Fonction pour ajuster dynamiquement la taille de police du verso
        function adjustBackSideFontSize() {
            const backSide = document.getElementById('backSide');
            const content = document.getElementById('dynamicBackContent');
            const originalFontSize = 13; // Taille de police d'origine
            
            // Réinitialiser la taille de police
            content.style.fontSize = originalFontSize + 'px';
            
            // Vérifier si le contenu dépasse la hauteur du conteneur
            if (content.scrollHeight > backSide.offsetHeight) {
                // Calculer le ratio de réduction nécessaire
                const ratio = backSide.offsetHeight / content.scrollHeight;
                
                // Appliquer la nouvelle taille de police (avec un minimum de 8px)
                const newFontSize = Math.max(8, originalFontSize * ratio * 0.9);
                content.style.fontSize = newFontSize + 'px';
                
                // Ajuster également les autres éléments textuels
                const allElements = content.querySelectorAll('p, li, span');
                allElements.forEach(el => {
                    el.style.fontSize = newFontSize + 'px';
                });
            }
        }

        // Appeler la fonction d'ajustement au chargement et après un délai pour les images
        adjustBackSideFontSize();
        window.addEventListener('load', adjustBackSideFontSize);
        setTimeout(adjustBackSideFontSize, 500);

        // Réajuster en cas de redimensionnement
        window.addEventListener('resize', adjustBackSideFontSize);

        $("#printID").click(function() {
            const {
                jsPDF
            } = window.jspdf;
            let pdf = new jsPDF({
                orientation: "landscape",
                unit: "mm",
                format: [85.6, 54] // CR-80 card size in mm
            });

            let options = {
                scale: 2,
                useCORS: true,
                allowTaint: true
            };

            // Create a promise to handle both sides
            Promise.all([
                html2canvas(document.getElementById("frontSide"), options),
                html2canvas(document.getElementById("backSide"), options)
            ]).then(([frontCanvas, backCanvas]) => {
                // Add front side
                pdf.addImage(frontCanvas, 'PNG', 0, 0, 85.6, 54);

                // Add back side on new page
                pdf.addPage([85.6, 54], 'landscape');
                pdf.addImage(backCanvas, 'PNG', 0, 0, 85.6, 54);

                // Generate PDF as blob
                const pdfBlob = pdf.output('blob');
                const pdfUrl = URL.createObjectURL(pdfBlob);

                // Open in new tab with Adobe Reader print dialog
                const newWindow = window.open(pdfUrl);

                // Attempt to trigger print after PDF loads
                if (newWindow) {
                    newWindow.onload = function() {
                        setTimeout(function() {
                            newWindow.print();
                        }, 1000);
                    };
                }
            });
        });
    });
</script>

</html>