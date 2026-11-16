<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\AvecPagination;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TypeDemande;
use App\Models\TypeLicence;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Class SettingController
 * @package App\Http\Controllers
 */
class SettingController extends Controller
{
    use AvecPagination;

    /**
     * Liste des réglages, avec recherche et pagination côté serveur.
     *
     * La recherche porte sur la clé et sur la valeur. Les combinaisons proposées
     * à la création sont chargées ici aussi, pour la modale de création/édition.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $recherche = trim((string) $request->input('q'));
        $perPage = $this->perPage($request);

        $settings = Setting::query()
            ->when($recherche !== '', function ($query) use ($recherche) {
                $terme = '%' . $recherche . '%';

                $query->where(function ($sousRequete) use ($terme) {
                    $sousRequete->where('key', 'LIKE', $terme)
                        ->orWhere('value', 'LIKE', $terme);
                });
            })
            ->orderBy('key')
            ->paginate($perPage)
            ->withQueryString();

        $options = $this->options();
        $perPageOptions = $this->perPageOptions;

        return view('admin.settings.index', compact('settings', 'options', 'perPage', 'perPageOptions', 'recherche'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $options = $this->options();
        $setting = new Setting();

        return view('admin.settings.create', compact('setting', 'options'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        request()->validate(Setting::$rules);

        $setting = Setting::create($request->all());

        return redirect()->route('settings.index')
            ->with('success', 'Setting created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $setting = Setting::find($id);

        return view('admin.settings.show', compact('setting'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $setting = Setting::find($id);
        $options = $this->options();

        return view('admin.settings.edit', compact('setting', 'options'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  Setting $setting
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Setting $setting)
    {
        request()->validate(Setting::$rules);

        $setting->update($request->all());

        return redirect()->route('settings.index')
            ->with('success', 'Setting updated successfully');
    }

    /**
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception
     */
    public function destroy($id)
    {
        $setting = Setting::find($id)->delete();

        return redirect()->route('settings.index')
            ->with('success', 'Setting deleted successfully');
    }

    /**
     * Combinaisons « type de demande – type de licence » proposées comme clé.
     *
     * @return \Illuminate\Support\Collection<string, string>
     */
    private function options(): Collection
    {
        $options = collect();

        foreach (TypeLicence::all() as $licence) {
            foreach (TypeDemande::all() as $demande) {
                $cle = $demande->nom_fr . '-' . $licence->nom;
                $options->put($cle, $cle);
            }
        }

        return $options;
    }
}
