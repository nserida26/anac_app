<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Http\Controllers\Controller;
use App\Models\TypeDemande;
use App\Models\TypeDocument;
use App\Models\TypeLicence;
use Illuminate\Http\Request;

/**
 * Class TypeDocumentController
 * @package App\Http\Controllers
 */
class TypeDocumentController extends Controller
{
    use AvecPagination, SupprimeSiInutilise;

    /**
     * Liste des types de document, avec recherche, filtres et pagination serveur.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $typeDocuments = TypeDocument::with('typeDemande', 'typeLicence')
            ->when($recherche !== '', function ($query) use ($recherche) {
                $terme = '%' . $recherche . '%';

                $query->where(function ($sousRequete) use ($terme) {
                    $sousRequete->where('nom_fr', 'LIKE', $terme)
                        ->orWhere('nom_en', 'LIKE', $terme);
                });
            })
            ->when($request->filled('type_demande'), function ($query) use ($request) {
                $query->where('type_demande_id', $request->input('type_demande'));
            })
            ->when($request->filled('type_licence'), function ($query) use ($request) {
                $query->where('type_licence_id', $request->input('type_licence'));
            })
            ->orderBy('nom_fr')
            ->paginate($perPage)
            ->withQueryString();

        $typeDemandes = TypeDemande::orderBy('nom_fr')->get();
        $typeLicences = TypeLicence::orderBy('nom')->get();
        $perPageOptions = $this->perPageOptions;
        $activeFilterCount = collect(['type_demande', 'type_licence'])
            ->filter(function ($champ) use ($request) {
                return $request->filled($champ);
            })
            ->count();

        return view('admin.type-documents.index', compact(
            'typeDocuments',
            'typeDemandes',
            'typeLicences',
            'perPage',
            'perPageOptions',
            'activeFilterCount',
            'recherche'
        ));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $typeDocument = new TypeDocument();
        $typeDemandes = TypeDemande::all();
        $typeLicences = TypeLicence::all();

        return view('admin.type-documents.create', compact('typeDocument', 'typeDemandes', 'typeLicences'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(TypeDocument::$rules);

        $typeDocument = TypeDocument::create($request->all());

        return redirect()->route('type-documents.index')
            ->with('success', 'TypeDocument created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $typeDocument = TypeDocument::find($id);

        return view('admin.type-documents.show', compact('typeDocument'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $typeDocument = TypeDocument::find($id);
        $typeDemandes = TypeDemande::all();
        $typeLicences = TypeLicence::all();

        return view('admin.type-documents.edit', compact('typeDocument', 'typeDemandes', 'typeLicences'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  TypeDocument $typeDocument
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, TypeDocument $typeDocument)
    {
        request()->validate(TypeDocument::$rules);

        $typeDocument->update($request->all());

        return redirect()->route('type-documents.index')
            ->with('success', 'TypeDocument updated successfully');
    }

    /**
     * Supprime un type de document, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(TypeDocument::findOrFail($id), 'type-documents.index', 'trans.type_document_used');
    }
}
