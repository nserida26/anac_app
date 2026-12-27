<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Http\Controllers\Controller;
use App\Models\TypeDemande;
use Illuminate\Http\Request;


/**
 * Class TypeDemandeController
 * @package App\Http\Controllers
 */
class TypeDemandeController extends Controller
{
    use AvecPagination, SupprimeSiInutilise;

    /**
     * Liste des types de demande, avec recherche libre et pagination côté serveur.
     *
     * La recherche porte sur les deux libellés (français et anglais) : c'est le
     * seul filtre utile sur un référentiel de deux colonnes. Le nombre d'éléments
     * par page est normalisé par le trait AvecPagination et conservé par
     * withQueryString() d'une page à l'autre.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $typeDemandes = TypeDemande::query()
            ->when($recherche !== '', function ($query) use ($recherche) {
                $terme = '%' . $recherche . '%';

                $query->where(function ($sousRequete) use ($terme) {
                    $sousRequete->where('nom_fr', 'LIKE', $terme)
                        ->orWhere('nom_en', 'LIKE', $terme);
                });
            })
            ->orderBy('nom_fr')
            ->paginate($perPage)
            ->withQueryString();

        $perPageOptions = $this->perPageOptions;

        return view('admin.type-demandes.index', compact('typeDemandes', 'perPage', 'perPageOptions', 'recherche'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $typeDemande = new TypeDemande();
        return view('admin.type-demandes.create', compact('typeDemande'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(TypeDemande::$rules);

        $typeDemande = TypeDemande::create($request->all());

        return redirect()->route('type-demandes.index')
            ->with('success', 'TypeDemande created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $typeDemande = TypeDemande::find($id);

        return view('admin.type-demandes.show', compact('typeDemande'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $typeDemande = TypeDemande::find($id);

        return view('admin.type-demandes.edit', compact('typeDemande'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  TypeDemande $typeDemande
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, TypeDemande $typeDemande)
    {
        request()->validate(TypeDemande::$rules);

        $typeDemande->update($request->all());

        return redirect()->route('type-demandes.index')
            ->with('success', 'TypeDemande updated successfully');
    }

    /**
     * Supprime un type de demande, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(TypeDemande::findOrFail($id), 'type-demandes.index', 'trans.type_demande_used');
    }
}
