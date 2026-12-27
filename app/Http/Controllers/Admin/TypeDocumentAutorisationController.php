<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Http\Controllers\Controller;
use App\Models\TypeDocumentAutorisation;
use App\Models\TypeDemandeAutorisation;
use App\Models\TypeVol;
use App\Services\DonneesLieesService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Class TypeDocumentAutorisationController
 * Catalogue des types de documents exigés sur une demande d'autorisation,
 * selon le type de vol et le type de demande (voir TypeDocumentAutorisation).
 *
 * @package App\Http\Controllers\Admin
 */
class TypeDocumentAutorisationController extends Controller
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
        $typeVolId = $request->input('type_vol_id');
        $typeDemandeId = $request->input('type_demande_autorisation_id');

        // Filtres et pagination côté serveur (cohérents avec les autres listes admin).
        $typeDocumentAutorisations = TypeDocumentAutorisation::with(['typeVol', 'typeDemande'])
            ->withCount('documents')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nom_fr', 'like', '%' . $search . '%')
                        ->orWhere('nom_en', 'like', '%' . $search . '%');
                });
            })
            ->when(! empty($typeVolId), function ($query) use ($typeVolId) {
                $query->where('type_vol_id', $typeVolId);
            })
            ->when(! empty($typeDemandeId), function ($query) use ($typeDemandeId) {
                $query->where('type_demande_autorisation_id', $typeDemandeId);
            })
            ->orderBy('nom_fr')
            ->paginate(20)
            ->withQueryString();

        $typeVols = TypeVol::orderBy('nom')->get();
        $typeDemandes = TypeDemandeAutorisation::orderBy('libelle')->get();

        return view(
            'admin.type-document-autorisations.index',
            compact('typeDocumentAutorisations', 'typeVols', 'typeDemandes')
        );
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $typeDocumentAutorisation = new TypeDocumentAutorisation();
        $typeVols = TypeVol::all();
        $typeDemandes = TypeDemandeAutorisation::all();

        return view('admin.type-document-autorisations.create', compact('typeDocumentAutorisation', 'typeVols', 'typeDemandes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate(TypeDocumentAutorisation::$rules);

        $this->syncCombinations($validated);

        return redirect()->route('type-document-autorisations.index')
            ->with('success', 'Type(s) de document créé(s) avec succès.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $typeDocumentAutorisation = TypeDocumentAutorisation::with('typeVol', 'typeDemande')->findOrFail($id);

        return view('admin.type-document-autorisations.show', compact('typeDocumentAutorisation'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $typeDocumentAutorisation = TypeDocumentAutorisation::findOrFail($id);
        $typeVols = TypeVol::all();
        $typeDemandes = TypeDemandeAutorisation::all();

        return view('admin.type-document-autorisations.edit', compact('typeDocumentAutorisation', 'typeVols', 'typeDemandes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  TypeDocumentAutorisation $typeDocumentAutorisation
     * @param  \App\Services\DonneesLieesService  $donneesLiees
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, TypeDocumentAutorisation $typeDocumentAutorisation, DonneesLieesService $donneesLiees)
    {
        $validated = $request->validate(TypeDocumentAutorisation::$rules);

        $combinaisonGardee = in_array($typeDocumentAutorisation->type_vol_id, $validated['type_vol_id'])
            && in_array($typeDocumentAutorisation->type_demande_autorisation_id, $validated['type_demande_autorisation_id']);

        // Retirer la combinaison supprime la ligne : les documents déposés perdraient leur type.
        if (! $combinaisonGardee && $donneesLiees->existent($typeDocumentAutorisation)) {
            return redirect()->route('type-document-autorisations.index')
                ->with('error', __('trans.type_document_combinaison_used'));
        }
        if ($combinaisonGardee && $this->nomDejaPris($typeDocumentAutorisation, $validated['nom_fr'])) {
            return redirect()->route('type-document-autorisations.index')
                ->with('error', __('trans.type_document_existe'));
        }

        DB::transaction(function () use ($typeDocumentAutorisation, $validated, $combinaisonGardee) {
            $this->syncCombinations($validated, $typeDocumentAutorisation->nom_fr);

            if (! $combinaisonGardee) {
                $typeDocumentAutorisation->delete();
            }
        });

        return redirect()->route('type-document-autorisations.index')
            ->with('success', 'Type(s) de document mis à jour avec succès.');
    }

    /** Un autre type porte déjà ce nom pour le même type de vol et le même type de demande. */
    private function nomDejaPris(TypeDocumentAutorisation $type, string $nom): bool
    {
        return TypeDocumentAutorisation::whereKeyNot($type->id)
            ->where('type_vol_id', $type->type_vol_id)
            ->where('type_demande_autorisation_id', $type->type_demande_autorisation_id)
            ->where('nom_fr', $nom)
            ->exists();
    }

    /**
     * Enregistre une ligne par combinaison (type_vol_id × type_demande_autorisation_id)
     * sélectionnée, avec le même libellé — permet de choisir plusieurs types de vol
     * et/ou plusieurs types de demande en une seule saisie (create ou edit).
     *
     * @param  array  $validated
     * @param  string|null  $ancienNom  Nom avant modification : la ligne qui le porte est renommée, non doublée
     * @return void
     */
    private function syncCombinations(array $validated, ?string $ancienNom = null): void
    {
        $libelles = ['nom_fr' => $validated['nom_fr'], 'nom_en' => $validated['nom_en']];

        foreach ($validated['type_vol_id'] as $typeVolId) {
            foreach ($validated['type_demande_autorisation_id'] as $typeDemandeId) {
                $combinaison = ['type_vol_id' => $typeVolId, 'type_demande_autorisation_id' => $typeDemandeId];

                $type = TypeDocumentAutorisation::where($combinaison)->where('nom_fr', $validated['nom_fr'])->first()
                    ?? TypeDocumentAutorisation::where($combinaison)->where('nom_fr', $ancienNom)->first()
                    ?? new TypeDocumentAutorisation($combinaison);
                $type->fill($libelles)->save();
            }
        }
    }

    /**
     * Supprime un type de document d'autorisation, sauf si des documents en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(TypeDocumentAutorisation::findOrFail($id), 'type-document-autorisations.index', 'trans.type_document_used');
    }
}
