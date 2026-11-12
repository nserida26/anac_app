<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImmatriculationBlacklist;
use Illuminate\Http\Request;

class ImmatriculationBlacklistController extends Controller
{
    /**
     * Liste des motifs de blocage, avec recherche et filtre par type de correspondance.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q'));
        $matchType = (string) $request->input('match_type', '');

        $entries = ImmatriculationBlacklist::with('creePar')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('pattern', 'like', '%' . $search . '%')
                        ->orWhere('motif', 'like', '%' . $search . '%');
                });
            })
            ->when($matchType !== '', function ($query) use ($matchType) {
                $query->where('match_type', $matchType);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.immatriculation-blacklists.index', compact('entries'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pattern' => 'required|string|max:20|regex:/^[A-Za-z0-9-]+$/',
            'match_type' => 'required|in:prefix,exact',
            'motif' => 'nullable|string|max:255',
        ]);

        ImmatriculationBlacklist::create([
            'pattern' => strtoupper($validated['pattern']),
            'match_type' => $validated['match_type'],
            'motif' => $validated['motif'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('admin.immatriculation-blacklists.index')
            ->with('success', "Le motif de blocage a été ajouté.");
    }

    public function destroy(ImmatriculationBlacklist $immatriculationBlacklist)
    {
        $immatriculationBlacklist->delete();

        return redirect()->route('admin.immatriculation-blacklists.index')
            ->with('success', 'Le motif de blocage a été supprimé.');
    }
}
