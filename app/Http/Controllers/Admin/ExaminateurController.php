<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CentreMedical;
use App\Models\Examinateur;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Examinateurs médicaux individuels (avec leur propre compte), gérés par l'ANAC.
 * Ceux déclarés par un centre d'expertise médicale, sans compte, se gèrent dans
 * Gestion des examinateurs → Examinateurs des centres médicaux (validation ANAC).
 */
class ExaminateurController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $examinateurs = Examinateur::individuels()->with(['user', 'centreMedical'])->paginate();
        return view('admin.examinateurs.index', compact('examinateurs'))
            ->with('i', (request()->input('page', 1) - 1) * $examinateurs->perPage());
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $examinateur = new Examinateur();
        $centres =  CentreMedical::pluck('libelle', 'id');
        $users = User::role('examinateur')->pluck('email', 'id');
        return view('admin.examinateurs.create', compact('examinateur', 'users', 'centres'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(Examinateur::$rules);

        $examinateur = Examinateur::create($request->all());

        return redirect()->route('examinateurs.index')
            ->with('success', 'Examinateur created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $examinateur = Examinateur::individuels()->findOrFail($id);

        return view('admin.examinateurs.show', compact('examinateur'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $examinateur = Examinateur::individuels()->findOrFail($id);
        $users = User::role('examinateur')->pluck('email', 'id');
        $centres =  CentreMedical::pluck('libelle', 'id');
        return view('admin.examinateurs.edit', compact('examinateur', 'users', 'centres'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  Examinateur $examinateur
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Examinateur $examinateur)
    {
        // Un examinateur déclaré par un centre ne se modifie pas ici (on lui attribuerait un compte).
        abort_unless($examinateur->user_id, 404);
        request()->validate(Examinateur::$rules);

        $examinateur->update($request->all());

        return redirect()->route('examinateurs.index')
            ->with('success', 'Examinateur updated successfully');
    }

    /**
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception
     */
    public function destroy($id)
    {
        Examinateur::individuels()->findOrFail($id)->delete();

        return redirect()->route('examinateurs.index')
            ->with('success', 'Examinateur deleted successfully');
    }
}
