<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Http\Controllers\Controller;
use App\Models\Autorite;
use Illuminate\Http\Request;

/**
 * Class AutoriteController
 * @package App\Http\Controllers
 */
class AutoriteController extends Controller
{
    use AvecPagination, SupprimeSiInutilise;

    /**
     * Liste des autorités, avec recherche et pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $autorites = Autorite::query()
            ->when($recherche !== '', function ($query) use ($recherche) {
                $query->where('libelle', 'LIKE', '%' . $recherche . '%');
            })
            ->orderBy('libelle')
            ->paginate($perPage)
            ->withQueryString();

        $perPageOptions = $this->perPageOptions;

        return view('admin.autorites.index', compact('autorites', 'perPage', 'perPageOptions', 'recherche'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $autorite = new Autorite();
        return view('admin.autorites.create', compact('autorite'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(Autorite::$rules);

        $autorite = Autorite::create($request->all());

        return redirect()->route('autorites.index')
            ->with('success', 'Autorite created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $autorite = Autorite::find($id);

        return view('admin.autorites.show', compact('autorite'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $autorite = Autorite::find($id);

        return view('admin.autorites.edit', compact('autorite'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  Autorite $autorite
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Autorite $autorite)
    {
        request()->validate(Autorite::$rules);

        $autorite->update($request->all());

        return redirect()->route('autorites.index')
            ->with('success', 'Autorite updated successfully');
    }

    /**
     * Supprime une autorité, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(Autorite::findOrFail($id), 'autorites.index', 'trans.autorite_used');
    }
}
