<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Http\Controllers\Controller;
use App\Models\CentreFormation;
use App\Models\Simulateur;
use App\Models\TypeAvion;
use Illuminate\Http\Request;

class SimulateurController extends Controller
{
    use AvecPagination, SupprimeSiInutilise;

    /** Compagnies proposées par le formulaire et le filtre. */
    private const COMPAGNIES = ['Global', 'MAI', 'CLASS AVIATION'];

    /**
     * Liste des simulateurs, avec recherche, filtres et pagination côté serveur.
     *
     * Les données du formulaire sont chargées ici : la création et l'édition se
     * font dans des modales, sans quitter la liste.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $simulateurs = Simulateur::with('typeAvion')
            ->when($recherche !== '', function ($query) use ($recherche) {
                $query->where('libelle', 'LIKE', '%' . $recherche . '%');
            })
            ->when($request->filled('type_avion'), function ($query) use ($request) {
                $query->where('type_avion_id', $request->input('type_avion'));
            })
            ->when($request->filled('compagnie'), function ($query) use ($request) {
                $query->where('compagnie', $request->input('compagnie'));
            })
            ->orderBy('libelle')
            ->paginate($perPage)
            ->withQueryString();

        $typeAvions = TypeAvion::orderBy('code')->get();
        $centres = CentreFormation::centres()->pluck('libelle', 'id');
        $compagnies = self::COMPAGNIES;
        $perPageOptions = $this->perPageOptions;

        $activeFilterCount = collect(['type_avion', 'compagnie'])
            ->filter(function ($champ) use ($request) {
                return $request->filled($champ);
            })
            ->count();

        return view('admin.simulateurs.index', compact(
            'simulateurs',
            'typeAvions',
            'centres',
            'compagnies',
            'perPage',
            'perPageOptions',
            'activeFilterCount',
            'recherche'
        ));
    }

    public function create()
    {
        $simulateur = new Simulateur();
        $centres = CentreFormation::centres()->pluck('libelle', 'id');
        $typeAvions = TypeAvion::orderBy('code')->get();
        $compagnies = self::COMPAGNIES;

        return view('admin.simulateurs.create', compact('simulateur', 'centres', 'typeAvions', 'compagnies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'libelle' => 'required|string|max:255',
            'type_avion_id' => 'required|exists:type_avions,id',
            'date_delivrance_initiale' => 'nullable|date',
            'date_renouvellement' => 'nullable|date',
            'date_expiration' => 'nullable|date',
            'compagnie' => 'required|in:Global,MAI,CLASS AVIATION',
        ]);

        $simulateur = Simulateur::create($validated);
        $simulateur->centres()->sync($request->centre_formation_id);

        return redirect()->route('simulateurs.index')->with('success', 'Simulateur créé avec succès.');
    }

    public function show(Simulateur $simulateur)
    {
        return view('admin.simulateurs.show', compact('simulateur'));
    }

    public function edit(Simulateur $simulateur)
    {
        $typeAvions = TypeAvion::orderBy('code')->get();
        $compagnies = self::COMPAGNIES;
        $centres = CentreFormation::centres()->pluck('libelle', 'id');

        return view('admin.simulateurs.edit', compact('centres', 'simulateur', 'typeAvions', 'compagnies'));
    }

    public function update(Request $request, Simulateur $simulateur)
    {
        $validated = $request->validate([
            'libelle' => 'required|string|max:255',
            'type_avion_id' => 'required|exists:type_avions,id',
            'date_delivrance_initiale' => 'nullable|date',
            'date_renouvellement' => 'nullable|date',
            'date_expiration' => 'nullable|date',
            'compagnie' => 'required|in:Global,MAI,CLASS AVIATION',
        ]);

        $simulateur->update($validated);
        $simulateur->centres()->sync($request->centre_formation_id);

        return redirect()->route('simulateurs.index')->with('success', 'Simulateur mis à jour avec succès.');
    }

    /**
     * Supprime un simulateur, sauf si des données en dépendent.
     *
     * @param  \App\Models\Simulateur  $simulateur
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Simulateur $simulateur)
    {
        return $this->supprimerSiInutilise($simulateur, 'simulateurs.index', 'trans.simulateur_used');
    }
}
