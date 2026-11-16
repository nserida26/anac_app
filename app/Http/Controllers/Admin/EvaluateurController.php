<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Controller;
use App\Models\Evaluateur;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Class EvaluateurController
 * @package App\Http\Controllers
 */
class EvaluateurController extends Controller
{
    use AvecPagination;

    /**
     * Liste des évaluateurs, avec recherche et pagination côté serveur.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $evaluateurs = Evaluateur::with('user')
            ->when($recherche !== '', function ($query) use ($recherche) {
                $terme = '%' . $recherche . '%';

                $query->where(function ($sousRequete) use ($terme) {
                    $sousRequete->where('np', 'LIKE', $terme)
                        ->orWhereHas('user', function ($utilisateur) use ($terme) {
                            $utilisateur->where('email', 'LIKE', $terme);
                        });
                });
            })
            ->orderBy('np')
            ->paginate($perPage)
            ->withQueryString();

        $users = $this->comptesEvaluateur();
        $perPageOptions = $this->perPageOptions;

        return view('admin.evaluateurs.index', compact('evaluateurs', 'users', 'perPage', 'perPageOptions', 'recherche'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $users = $this->comptesEvaluateur();
        $evaluateur = new Evaluateur();

        return view('admin.evaluateurs.create', compact('evaluateur', 'users'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(Evaluateur::$rules);

        $evaluateur = Evaluateur::create($request->all());

        return redirect()->route('evaluateurs.index')
            ->with('success', 'Evaluateur created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $evaluateur = Evaluateur::find($id);

        return view('admin.evaluateurs.show', compact('evaluateur'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $evaluateur = Evaluateur::find($id);
        $users = $this->comptesEvaluateur();

        return view('admin.evaluateurs.edit', compact('evaluateur', 'users'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  Evaluateur $evaluateur
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Evaluateur $evaluateur)
    {
        request()->validate(Evaluateur::$rules);

        $evaluateur->update($request->all());

        return redirect()->route('evaluateurs.index')
            ->with('success', 'Evaluateur updated successfully');
    }

    /**
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception
     */
    public function destroy($id)
    {
        Evaluateur::find($id)->delete();

        return redirect()->route('evaluateurs.index')
            ->with('success', 'Evaluateur deleted successfully');
    }

    /**
     * Comptes pouvant être rattachés à un évaluateur.
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    private function comptesEvaluateur()
    {
        return User::role('evaluateur')->pluck('email', 'id');
    }
}
