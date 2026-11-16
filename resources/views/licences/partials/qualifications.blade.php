{{--
    Qualifications (rubrique XII) d'une licence, partagées par la licence et les deux authentifications.
    Seule la dernière qualification de chaque catégorie est imprimée (date d'examen la plus récente),
    avec sa date d'expiration calculée.
    Par défaut, seules les qualifications encore valides sont affichées. Les deux impressions
    d'authentification passent `masquerExpirees => false` pour imprimer aussi les qualifications
    expirées ; la licence conserve le comportement strict.
    Variables attendues : $demande, $currentDate (Carbon), $qualification_types, $qualification_amts,
    $qualification_atcs, $qualification_rpas, $qualification_ifr, $qualification_classe (collection),
    $qualification_instructeur (collection), $qualification_examinateur (collection), $qualification_ulm,
    $masquerExpirees (bool, true par défaut).
--}}
@php
    $masquerExpirees = $masquerExpirees ?? true;
@endphp
@if (!empty($qualification_types) && $qualification_types->isNotEmpty())
    @php
        // Une seule qualification par catégorie : la plus récente.
        $qualification_types = $qualification_types->sortByDesc(fn ($q) => (string) $q->date_examen)->take(1);
        $groupedQualifications = [];
        foreach ($qualification_types as $qualification_type) {
            $typeStartDate = \Carbon\Carbon::parse($qualification_type->date_examen);
            $codeAirCraft = $qualification_type->code;
            
            // Calcul de la date d'expiration selon le type de licence
            if (in_array($demande->typeLicence->id, [31 ,36, 39])) {
                $typeExpiryDate = $typeStartDate->copy()->addMonths(
                    $demande->typeLicence->id == 39 ? 12 : 24
                )->endOfMonth();
            } else {
                $typeExpiryDate = $typeStartDate->copy()->addMonths(12)->endOfMonth();
            }
            
            // Vérifier si la qualification est encore valide
            if (!$masquerExpirees || $currentDate->lte($typeExpiryDate)) {
                // Grouper par codeAirCraft et garder la date d'expiration maximale
                if (!isset($groupedQualifications[$codeAirCraft]) || 
                    $typeExpiryDate->gt($groupedQualifications[$codeAirCraft]['expiry_date'])) {
                    $groupedQualifications[$codeAirCraft] = [
                        'expiry_date' => $typeExpiryDate,
                        'formatted_date' => $typeExpiryDate->format('d-m-Y')
                    ];
                }
            }
        }
        
        $resultStrings = [];
        
        // Pour les types de licence 36 et 39, on regroupe tous les codes avec leurs dates
        if (in_array($demande->typeLicence->id, [36, 39])) {
            // Pour le type 36 et 39, on peut avoir plusieurs codes avec différentes dates
            // On les regroupe par date d'expiration
            $groupedByExpiry = [];
            foreach ($groupedQualifications as $code => $data) {
                $expiryDate = $data['formatted_date'];
                if (!isset($groupedByExpiry[$expiryDate])) {
                    $groupedByExpiry[$expiryDate] = [];
                }
                $groupedByExpiry[$expiryDate][] = $code;
            }
            
            foreach ($groupedByExpiry as $expiryDate => $codes) {
                $resultStrings[] = implode(', ', $codes) . " [{$expiryDate}]";
            }
        } else {
            // Pour les autres types, format "code [date]"
            foreach ($groupedQualifications as $code => $data) {
                $resultStrings[] = "{$code} [{$data['formatted_date']}]";
            }
        }
        
        $typeString = implode('; ', $resultStrings);
    @endphp

    <span>{{ $typeString }}</span>
@endif

@if (!empty($qualification_amts) && $qualification_amts->isNotEmpty())
    @php
        $qualification_amts = $qualification_amts->sortByDesc(fn ($q) => (string) $q->date_examen)->take(1);
        $groupedAmt = [];
        foreach ($qualification_amts as $qualification_amt) {
            $amtStartDate = \Carbon\Carbon::parse($qualification_amt->date_examen);
            $amtExpiryDate = $amtStartDate->copy()->addMonths(24)->endOfMonth();
            
            if (!$masquerExpirees || $currentDate->lte($amtExpiryDate)) {
                // Clé « AMT + code » : deux AMT sans type d'aéronef ne doivent pas se fusionner
                $libelleAmt = trim($qualification_amt->amt_display . ' ' . $qualification_amt->code);
                if (!isset($groupedAmt[$libelleAmt]) || $amtExpiryDate->gt($groupedAmt[$libelleAmt]['expiry_date'])) {
                    $groupedAmt[$libelleAmt] = [
                        'expiry_date' => $amtExpiryDate,
                        'formatted_date' => $amtExpiryDate->format('d-m-Y'),
                    ];
                }
            }
        }

        $amtDetails = [];
        foreach ($groupedAmt as $libelleAmt => $data) {
            $amtDetails[] = "{$libelleAmt} [{$data['formatted_date']}]";
        }
        
        $amtString = implode('; ', $amtDetails);
    @endphp
    <span> {{ $amtString }}</span>
@endif

@if (!empty($qualification_atcs) && $qualification_atcs->isNotEmpty())
    @php
        $qualification_atcs = $qualification_atcs->sortByDesc(fn ($q) => (string) $q->date_examen)->take(1);
        $groupedAtc = [];
        foreach ($qualification_atcs as $qualification_atc) {
            $atcStartDate = \Carbon\Carbon::parse($qualification_atc->date_examen);
            $atcExpiryDate = $atcStartDate->copy()->addMonths(24)->endOfMonth();

            if (!$masquerExpirees || $currentDate->lte($atcExpiryDate)) {
                $atc = $qualification_atc->atc_display;
                if (!isset($groupedAtc[$atc]) || $atcExpiryDate->gt($groupedAtc[$atc]['expiry_date'])) {
                    $groupedAtc[$atc] = [
                        'expiry_date' => $atcExpiryDate,
                        'formatted_date' => $atcExpiryDate->format('d-m-Y'),
                        'display' => $atc
                    ];
                }
            }
        }
        
        $atcDetails = [];
        foreach ($groupedAtc as $atc => $data) {
            $atcDetails[] = "{$data['display']} [{$data['formatted_date']}]";
        }
        
        $atcString = implode('; ', $atcDetails);
    @endphp
    <span> {{ $atcString }}</span>
@endif

@if (!empty($qualification_rpas) && $qualification_rpas->isNotEmpty())
    @php
        $qualification_rpas = $qualification_rpas->sortByDesc(fn ($q) => (string) $q->date_examen)->take(1);
        $groupedRpa = [];
        foreach ($qualification_rpas as $qualification_rpa) {
            $rpaStartDate = \Carbon\Carbon::parse($qualification_rpa->date_examen);
            $rpaExpiryDate = $rpaStartDate->copy()->addMonths(12)->endOfMonth();
            
            if (!$masquerExpirees || $currentDate->lte($rpaExpiryDate)) {
                $rpa = $qualification_rpa->rpa;
                if (!isset($groupedRpa[$rpa]) || $rpaExpiryDate->gt($groupedRpa[$rpa]['expiry_date'])) {
                    $groupedRpa[$rpa] = [
                        'expiry_date' => $rpaExpiryDate,
                        'formatted_date' => $rpaExpiryDate->format('d-m-Y'),
                        'display' => $rpa
                    ];
                }
            }
        }
        
        $rpaDetails = [];
        foreach ($groupedRpa as $rpa => $data) {
            $rpaDetails[] = "{$data['display']} [{$data['formatted_date']}]";
        }
        
        $rpaString = implode('; ', $rpaDetails);
    @endphp
    <span> {{ $rpaString }}</span>
@endif
                        @if (!empty($qualification_ifr) || $qualification_classe->isNotEmpty())

    @php
        $qualification_classe = $qualification_classe->sortByDesc(fn ($q) => (string) $q->date_examen)->take(1);
        $ifrExpiryDate = null;
        $typeMoteur = '';

        // Qualification IFR
        if (!empty($qualification_ifr)) {
            $ifrStartDate = \Carbon\Carbon::parse($qualification_ifr->date_examen);
            $ifrExpiryDate = $ifrStartDate->copy()
                ->addMonths(12)
                ->endOfMonth();

            if (!$masquerExpirees || $currentDate->lte($ifrExpiryDate)) {
                $ifrExpiryDate = $ifrExpiryDate->format('d-m-Y');
            } else {
                $ifrExpiryDate = null;
            }
        }

        // Plusieurs qualifications de classe
        if ($qualification_classe->isNotEmpty()) {
            $typeMoteur = $qualification_classe
                ->pluck('type_moteur')
                ->filter()
                ->unique()
                ->implode('/');
        }
    @endphp

    <p>
        @if (!empty($qualification_ifr) && !empty($typeMoteur))
            IR({{ $typeMoteur }})
            @if ($ifrExpiryDate)
                [{{ $ifrExpiryDate }}]
            @endif
        @else
            @if (!empty($qualification_ifr))
                IR
                @if ($ifrExpiryDate)
                    [{{ $ifrExpiryDate }}]
                @endif
            @endif

            @if (!empty($typeMoteur))
                {{ $typeMoteur }}
            @endif
        @endif
    </p>

@endif
@if (!empty($qualification_instructeur))
    @php
        $qualification_instructeur = $qualification_instructeur->sortByDesc(fn ($q) => (string) $q->date_examen)->take(1);
        $groupedInstructeur = [];
        foreach ($qualification_instructeur as $qualification_inst) {
            $instructeurStartDate = \Carbon\Carbon::parse($qualification_inst->date_examen);
            $instExpiryDate = $instructeurStartDate->copy()->addMonths(24)->endOfMonth();

            if (!$masquerExpirees || $currentDate->lte($instExpiryDate)) {
                // Créer une clé unique basée sur le type, machine et code
                $key = $qualification_inst->type_privilege . '|' . 
                       ($qualification_inst->machine ?? '') . '|' . 
                       ($qualification_inst->code ?? '');
                
                if (!isset($groupedInstructeur[$key]) || 
                    $instExpiryDate->gt($groupedInstructeur[$key]['expiry_date'])) {
                    $groupedInstructeur[$key] = [
                        'expiry_date' => $instExpiryDate,
                        'formatted_date' => $instExpiryDate->format('d-m-Y'),
                        'type' => $qualification_inst->type_privilege,
                        'machine' => $qualification_inst->machine,
                        'code' => $qualification_inst->code
                    ];
                }
            }
        }
        
        // Regrouper par date d'expiration pour l'affichage
        $groupedByExpiry = [];
        foreach ($groupedInstructeur as $data) {
            $expiryDate = $data['formatted_date'];
            if (!isset($groupedByExpiry[$expiryDate])) {
                $groupedByExpiry[$expiryDate] = [
                    'types' => [],
                    'machines' => [],
                    'codes' => []
                ];
            }
            
            if (!empty($data['type']) && !in_array($data['type'], $groupedByExpiry[$expiryDate]['types'])) {
                $groupedByExpiry[$expiryDate]['types'][] = $data['type'];
            }
            if (!empty($data['machine']) && !in_array($data['machine'], $groupedByExpiry[$expiryDate]['machines'])) {
                $groupedByExpiry[$expiryDate]['machines'][] = $data['machine'];
            }
            if (!empty($data['code']) && !in_array($data['code'], $groupedByExpiry[$expiryDate]['codes'])) {
                $groupedByExpiry[$expiryDate]['codes'][] = $data['code'];
            }
        }
        
        $instructeurDetails = [];
        foreach ($groupedByExpiry as $expiryDate => $details) {
            $parts = [];
            
            if (!empty($details['types'])) {
                $parts[] = implode('/', $details['types']);
            }
            
            if (!empty($details['codes'])) {
                $parts[] = "(" . implode('/', $details['codes']) . ")";
            }
            
            if (!empty($details['machines'])) {
                $parts[] = "(" . implode('/', $details['machines']) . ")";
            }
            
            if (!empty($parts)) {
                $instructeurDetails[] = implode(' ', $parts) . " [{$expiryDate}]";
            }
        }
        
        $instructeurString = implode('; ', $instructeurDetails);
    @endphp
    
    @if (!empty($instructeurString))
        <p>{{ $instructeurString }}</p>
    @endif
@endif

@if (!empty($qualification_examinateur))
    @php
        $qualification_examinateur = $qualification_examinateur->sortByDesc(fn ($q) => (string) $q->date_examen)->take(1);
        $groupedExaminateur = [];
        foreach ($qualification_examinateur as $qualification_exam) {
            $examinateurStartDate = \Carbon\Carbon::parse($qualification_exam->date_examen);
            
            if(in_array($demande->typeLicence->id, [31 , 35])){
                $examExpiryDate = $examinateurStartDate->copy()->addMonths(24)->endOfMonth();
            } else {
                $examExpiryDate = $examinateurStartDate->copy()->addMonths(12)->endOfMonth();
            }
            
            if (!$masquerExpirees || $currentDate->lte($examExpiryDate)) {
                // Créer une clé unique basée sur le type, machine et code
                $key = $qualification_exam->type_privilege . '|' . 
                       ($qualification_exam->machine ?? '') . '|' . 
                       ($qualification_exam->code ?? '');
                
                if (!isset($groupedExaminateur[$key]) || 
                    $examExpiryDate->gt($groupedExaminateur[$key]['expiry_date'])) {
                    $groupedExaminateur[$key] = [
                        'expiry_date' => $examExpiryDate,
                        'formatted_date' => $examExpiryDate->format('d-m-Y'),
                        'type' => $qualification_exam->type_privilege,
                        'machine' => $qualification_exam->machine,
                        'code' => $qualification_exam->code
                    ];
                }
            }
        }
        
        $examinateurDetails = [];
        foreach ($groupedExaminateur as $data) {
            if(!empty($data['machine']) && !empty($data['code'])){
                $examinateurDetails[] = "{$data['type']} ({$data['machine']}) ({$data['code']}) [{$data['formatted_date']}]";
            } else {
                $examinateurDetails[] = "{$data['type']} [{$data['formatted_date']}]";
            }
        }
        
        $examinateurString = implode('; ', $examinateurDetails);
    @endphp
    
    @if (!empty($examinateurString))
        <p>{{ $examinateurString }}</p>
    @endif
@endif

@if (!empty($qualification_ulm))
    @php
        $ulmStartDate = $qualification_ulm->date_examen;
        $ulmStartDate = \Carbon\Carbon::parse($ulmStartDate);
        $ulmExpiryDate = $ulmStartDate->copy()->addMonths(12)->endOfMonth();
    @endphp
    @if (!$masquerExpirees || $currentDate->lte($ulmExpiryDate))
        @php
            $ulmExpiryDate = $ulmExpiryDate->format('d-m-Y');
        @endphp
        <p>{{ $qualification_ulm->ulm }} [{{ $ulmExpiryDate }}]</p>
    @endif
@endif
