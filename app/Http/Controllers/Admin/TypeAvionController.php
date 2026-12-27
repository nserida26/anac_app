<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Http\Controllers\Controller;
use App\Models\TypeAvion;
use Illuminate\Http\Request;


/**
 * Class TypeAvionController
 * @package App\Http\Controllers
 */
class TypeAvionController extends Controller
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
        $usage = (string) $request->input('usage', '');

        $typeAvions = TypeAvion::query()
            ->withCount('qualificationDemandeurs')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('code', 'like', '%' . $search . '%');
            })
            ->when($usage === 'used', function ($query) {
                $query->has('qualificationDemandeurs');
            })
            ->when($usage === 'unused', function ($query) {
                $query->doesntHave('qualificationDemandeurs');
            })
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        return view('admin.type-avions.index', compact('typeAvions'))
            ->with('i', ($request->input('page', 1) - 1) * $typeAvions->perPage());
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
        request()->validate(TypeAvion::$rules);

        $typeAvion = TypeAvion::create($request->all());

        return redirect()->route('type-avions.index')
            ->with('success', 'TypeAvion created successfully.');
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
     * @param  TypeAvion $typeAvion
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, TypeAvion $typeAvion)
    {
        request()->validate(TypeAvion::$rules);

        $typeAvion->update($request->all());

        return redirect()->route('type-avions.index')
            ->with('success', 'TypeAvion updated successfully');
    }

    /**
     * Supprime un type d'avion, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(TypeAvion::findOrFail($id), 'type-avions.index', 'trans.type_avion_used');
    }
}
