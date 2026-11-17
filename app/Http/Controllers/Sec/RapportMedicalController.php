<?php

namespace App\Http\Controllers\Sec;

use App\Http\Controllers\Controller;
use App\Services\RapportsTransmisService;
use Illuminate\Http\Request;

/**
 * Liste paginée des rapports médicaux transmis, réservée à la SMA : filtres de
 * statut de validation, d'aptitude et de période d'examen.
 */
class RapportMedicalController extends Controller
{
    public function __construct(private readonly RapportsTransmisService $rapports)
    {
    }

    /**
     * Rapports transmis, paginés et filtrables.
     *
     * @param  Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $filtres = $request->only(['search', 'statut', 'avis', 'du', 'au', 'retard']);
        $perPageOptions = RapportsTransmisService::PAR_PAGE;
        $perPage = in_array((int) $request->input('per_page'), $perPageOptions, true)
            ? (int) $request->input('per_page')
            : 15;

        $examens = $this->rapports->paginer($filtres, $perPage);

        $recherche = trim((string) $request->input('search'));
        $activeFilterCount = collect([
            $recherche !== '' ? $recherche : null,
            $request->input('statut'),
            $request->input('avis'),
            $request->input('du'),
            $request->input('au'),
            $request->boolean('retard') ? 'retard' : null,
        ])->filter(fn ($valeur) => ! is_null($valeur) && $valeur !== '')->count();

        return view('sec.examens.index', compact(
            'examens',
            'recherche',
            'activeFilterCount',
            'perPage',
            'perPageOptions'
        ));
    }
}
