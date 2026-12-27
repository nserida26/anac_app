<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Models\Qualification;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

/**
 * Class QualificationController
 * @package App\Http\Controllers
 */
class QualificationController extends Controller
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

        $qualifications = Qualification::query()
            ->withCount('qualificationDemandeurs')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('libelle', 'like', '%' . $search . '%');
            })
            ->when($usage === 'used', function ($query) {
                $query->has('qualificationDemandeurs');
            })
            ->when($usage === 'unused', function ($query) {
                $query->doesntHave('qualificationDemandeurs');
            })
            ->orderBy('libelle')
            ->paginate(15)
            ->withQueryString();

        return view('admin.qualifications.index', compact('qualifications'));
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
        request()->validate(Qualification::$rules);

        $qualification = Qualification::create($request->all());

        return redirect()->route('qualifications.index')
            ->with('success', 'Qualification created successfully.');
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
     * @param  Qualification $qualification
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Qualification $qualification)
    {
        request()->validate(Qualification::$rules);

        $qualification->update($request->all());

        return redirect()->route('qualifications.index')
            ->with('success', 'Qualification updated successfully');
    }

    /**
     * Supprime une qualification, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(Qualification::findOrFail($id), 'qualifications.index', 'trans.qualification_used');
    }
}
