<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Models\Compagny;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;

/**
 * Class CompagnyController
 * @package App\Http\Controllers
 */
class CompagnyController extends Controller
{
    use SupprimeSiInutilise;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $plafondState = (string) $request->input('plafond', '');

        $compagnies = Compagny::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nom_entreprise', 'like', '%' . $search . '%')
                        ->orWhere('adresse', 'like', '%' . $search . '%');
                });
            })
            ->when($plafondState === 'over', function ($query) {
                $query->whereNotNull('plafond')->whereColumn('panier', '>', 'plafond');
            })
            ->when($plafondState === 'under', function ($query) {
                $query->whereNotNull('plafond')->whereColumn('panier', '<=', 'plafond');
            })
            ->when($plafondState === 'none', function ($query) {
                $query->whereNull('plafond');
            })
            ->orderBy('nom_entreprise')
            ->paginate(15)
            ->withQueryString();

        // Comptes opérateurs disponibles pour la création / l'édition en modale.
        $users = User::role('compagnie')->pluck('email', 'id');

        return view('admin.compagnies.index', compact('compagnies', 'users'))
            ->with('i', ($request->input('page', 1) - 1) * $compagnies->perPage());
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(Compagny::$rules);

        $compagny = Compagny::create($request->all());

        return redirect()->route('compagnies.index')
            ->with('success', 'Compagny created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  Compagny $compagny
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Compagny $compagny)
    {
        request()->validate(Compagny::$rules);

        $compagny->update($request->all());

        return redirect()->route('compagnies.index')
            ->with('success', 'Compagny updated successfully');
    }

    /**
     * Supprime une compagnie, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(Compagny::findOrFail($id), 'compagnies.index', 'trans.compagnie_used');
    }
}
