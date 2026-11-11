<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ServitDocumentPrive;
use App\Http\Controllers\Controller;
use App\Models\Demandeur;
use App\Models\DesignationExaminateur;
use App\Services\DesignationExaminateurService;
use Illuminate\Http\Request;

/**
 * Examinateurs ANAC : seule l'ANAC enregistre et retire leurs autorisations.
 */
class ExaminateurAnacController extends Controller
{
    use ServitDocumentPrive;

    public function __construct(private DesignationExaminateurService $autorisations)
    {
    }

    /** Liste des autorisations, avec recherche (nom, numéro) et filtre de statut. */
    public function index(Request $request)
    {
        $autorisations = DesignationExaminateur::with(['demandeur.user', 'typesLicence'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $terme = '%' . $request->search . '%';
                $query->where(fn ($q) => $q->where('numero', 'LIKE', $terme)
                    ->orWhereHas('demandeur', fn ($d) => $d->where('np', 'LIKE', $terme)));
            })
            ->when($request->statut === 'en_vigueur', fn ($q) => $q->enVigueur())
            ->when($request->statut === 'expiree', fn ($q) => $q->actives()->whereDate('date_fin', '<', today()))
            ->when($request->statut === 'retiree', fn ($q) => $q->whereNotNull('retiree_le'))
            ->orderByDesc('date_fin')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => DesignationExaminateur::count(),
            'en_vigueur' => DesignationExaminateur::enVigueur()->count(),
            'expiree' => DesignationExaminateur::actives()->whereDate('date_fin', '<', today())->count(),
            'retiree' => DesignationExaminateur::whereNotNull('retiree_le')->count(),
        ];

        return view('admin.examinateurs_anac.index', compact('autorisations', 'stats'));
    }

    /** Enregistre une autorisation (document, numéro, délivrance, expiration, types de licence). */
    public function store(Request $request, Demandeur $demandeur)
    {
        $donnees = $request->validate([
            'numero' => 'required|string|max:100|unique:designations_examinateur,numero',
            'types_licence' => 'required|array|min:1',
            'types_licence.*' => 'integer|exists:type_licences,id',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after:date_debut',
            'document' => 'required|file|mimes:pdf|max:10240',
        ]);

        $refus = $this->autorisations->designer($demandeur, $donnees, $request->file('document'));
        if ($refus) {
            return back()->withInput()->with('error', $refus);
        }

        return back()->with('success', __('trans.examinateur_designe'));
    }

    public function retirer(DesignationExaminateur $designation)
    {
        $this->autorisations->retirer($designation);

        return back()->with('success', __('trans.designation_retiree_succes'));
    }

    public function document(DesignationExaminateur $designation)
    {
        return $this->servirDocumentPrive(DesignationExaminateur::DISQUE_DOCUMENT, $designation->document);
    }
}
