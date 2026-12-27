<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Concerns\SupprimeSiInutilise;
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
    use AvecPagination, SupprimeSiInutilise;

    /**
     * Liste des examinateurs individuels, avec recherche, filtre par centre médical
     * et pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $examinateurs = Examinateur::individuels()
            ->with(['user', 'centreMedical'])
            ->when($recherche !== '', function ($query) use ($recherche) {
                $terme = '%' . $recherche . '%';

                $query->where(function ($sousRequete) use ($terme) {
                    $sousRequete->where('np', 'LIKE', $terme)
                        ->orWhereHas('user', function ($utilisateur) use ($terme) {
                            $utilisateur->where('email', 'LIKE', $terme);
                        });
                });
            })
            ->when($request->filled('centre_medical'), function ($query) use ($request) {
                $query->where('centre_medical_id', $request->input('centre_medical'));
            })
            ->orderBy('np')
            ->paginate($perPage)
            ->withQueryString();

        $users = $this->comptesExaminateur();
        $centres = CentreMedical::orderBy('libelle')->pluck('libelle', 'id');
        $perPageOptions = $this->perPageOptions;
        $activeFilterCount = $request->filled('centre_medical') ? 1 : 0;

        return view('admin.examinateurs.index', compact(
            'examinateurs',
            'users',
            'centres',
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
        $examinateur = new Examinateur();
        $centres = CentreMedical::pluck('libelle', 'id');
        $users = $this->comptesExaminateur();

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
        $users = $this->comptesExaminateur();
        $centres = CentreMedical::pluck('libelle', 'id');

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
     * Supprime un examinateur, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(Examinateur::individuels()->findOrFail($id), 'examinateurs.index', 'trans.examinateur_used');
    }

    /**
     * Comptes pouvant être rattachés à un examinateur.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function comptesExaminateur()
    {
        return User::role('examinateur')->pluck('email', 'id');
    }
}
