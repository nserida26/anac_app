<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Concerns\SupprimeSiInutilise;
use App\Http\Controllers\Controller;
use App\Models\CentreFormation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Class CentreFormationController
 * @package App\Http\Controllers
 */
class CentreFormationController extends Controller
{
    use AvecPagination, SupprimeSiInutilise;

    /**
     * Liste des centres et instructeurs, avec recherche, filtre par type et
     * pagination côté serveur. Les comptes du formulaire sont chargés ici pour
     * les modales de création et d'édition.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $centreFormations = CentreFormation::with('user')
            ->when($recherche !== '', function ($query) use ($recherche) {
                $query->where('libelle', 'LIKE', '%' . $recherche . '%');
            })
            ->when($request->filled('type'), function ($query) use ($request) {
                $query->where('type', $request->input('type'));
            })
            ->orderBy('libelle')
            ->paginate($perPage)
            ->withQueryString();

        $users = $this->comptesCentre();
        $perPageOptions = $this->perPageOptions;
        $activeFilterCount = $request->filled('type') ? 1 : 0;

        return view('admin.centre-formations.index', compact(
            'centreFormations',
            'users',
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
        $users = $this->comptesCentre();
        $centreFormation = new CentreFormation();

        return view('admin.centre-formations.create', compact('centreFormation', 'users'));
    }

    /**
     * Crée un centre de formation. Un instructeur ne se crée pas ici mais par son agrément
     * (InstructeurService) : le type est donc toujours « centre ».
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $donnees = $request->validate($this->regles(true));

        CentreFormation::create($donnees + ['type' => CentreFormation::TYPE_CENTRE]);

        return redirect()->route('centre-formations.index')
            ->with('success', 'CentreFormation created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $centreFormation = CentreFormation::find($id);

        return view('admin.centre-formations.show', compact('centreFormation'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $users = $this->comptesCentre();
        $centreFormation = CentreFormation::with('user')->findOrFail($id);

        return view('admin.centre-formations.edit', compact('centreFormation', 'users'));
    }

    /**
     * Met à jour un centre (libellé et compte) ou un instructeur (libellé seulement :
     * son compte est celui du titulaire agréé). Le type n'est jamais modifiable ici.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  CentreFormation $centreFormation
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, CentreFormation $centreFormation)
    {
        $donnees = $request->validate($this->regles(!$centreFormation->estInstructeur()));

        $centreFormation->update($donnees);

        return redirect()->route('centre-formations.index')
            ->with('success', 'CentreFormation updated successfully');
    }

    /**
     * Supprime un centre de formation, sauf si des données en dépendent.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        return $this->supprimerSiInutilise(CentreFormation::findOrFail($id), 'centre-formations.index', 'trans.centre_formation_used');
    }

    /**
     * Comptes proposés pour un centre : uniquement les comptes ayant le rôle « centre ».
     *
     * @return \Illuminate\Support\Collection<int, string> e-mails indexés par identifiant
     */
    private function comptesCentre(): Collection
    {
        return User::role('centre')->pluck('email', 'id');
    }

    /**
     * Champs acceptés par le formulaire ; le type n'en fait jamais partie.
     *
     * @param  bool $avecCompte  faux pour un instructeur, dont le compte est fixé par l'agrément
     * @return array<string, mixed>
     */
    private function regles(bool $avecCompte): array
    {
        $regles = ['libelle' => 'required|string|max:255'];

        if ($avecCompte) {
            $regles['user_id'] = ['nullable', Rule::in($this->comptesCentre()->keys()->all())];
        }

        return $regles;
    }
}
