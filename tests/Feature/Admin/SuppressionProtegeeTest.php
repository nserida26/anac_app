<?php

namespace Tests\Feature\Admin;

use App\Models\Compagnie;
use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\Evaluateur;
use App\Models\Examinateur;
use App\Models\TypeDemande;
use App\Models\TypeDocumentAutorisation;
use App\Models\TypeLicence;
use App\Models\User;
use App\Services\DonneesLieesService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Auth\CreeComptes;
use Tests\TestCase;

/**
 * Supprimer un élément utilisé effacerait des dossiers en cascade : c'est refusé.
 */
class SuppressionProtegeeTest extends TestCase
{
    use DatabaseTransactions, CreeComptes;

    private function demandeur(array $champs = []): Demandeur
    {
        return Demandeur::forceCreate($champs + [
            'np' => 'Test', 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'user_id' => $this->compte()->id,
        ]);
    }

    public function test_un_type_de_demande_utilise_ne_se_supprime_pas(): void
    {
        $type = TypeDemande::create(['nom_fr' => 'Type ' . uniqid(), 'nom_en' => 'Type']);
        $demande = Demande::forceCreate([
            'demandeur_id' => $this->demandeur()->id, 'code' => 'SUP-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => $type->id,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'Valider',
        ]);
        $this->actingAs($this->compte('dg'));

        $this->delete(route('type-demandes.destroy', $type->id))
            ->assertRedirect(route('type-demandes.index'))->assertSessionHas('error', __('trans.type_demande_used'));
        $this->assertNotNull($demande->fresh());
        $this->get(route('type-demandes.index'))->assertOk()->assertSee(__('trans.type_demande_used'));

        $demande->delete();
        $this->delete(route('type-demandes.destroy', $type->id))->assertSessionHas('success');
        $this->assertNull($type->fresh());
    }

    public function test_un_evaluateur_ayant_des_demandes_imputees_ne_se_supprime_pas(): void
    {
        $compte = $this->compte('evaluateur');
        $evaluateur = Evaluateur::forceCreate(['np' => 'Dr Éval', 'user_id' => $compte->id]);
        $demande = Demande::forceCreate([
            'demandeur_id' => $this->demandeur()->id, 'code' => 'SUP-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => TypeDemande::min('id'),
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'Valider', 'evaluateur_id' => $compte->id,
        ]);
        $this->actingAs($this->compte('dg'));

        $this->delete(route('evaluateurs.destroy', $evaluateur->id))
            ->assertRedirect(route('evaluateurs.index'))->assertSessionHas('error', __('trans.evaluateur_used'));
        $this->assertNotNull($evaluateur->fresh());

        // Son compte ne change plus, son nom reste modifiable.
        $autre = $this->compte('evaluateur');
        $this->put(route('evaluateurs.update', $evaluateur), ['np' => 'Dr Autre', 'user_id' => $autre->id])
            ->assertSessionHas('error', __('trans.evaluateur_compte_fige'));
        $this->assertSame($compte->id, (int) $evaluateur->fresh()->user_id);
        $this->put(route('evaluateurs.update', $evaluateur), ['np' => 'Dr Renommé', 'user_id' => $compte->id])
            ->assertSessionHas('success');
        $this->assertSame('Dr Renommé', $evaluateur->fresh()->np);

        // Demande réaffectée depuis : l'historique suffit à bloquer.
        $demande->forceFill(['evaluateur_id' => null])->save();
        $imputation = DB::table('imputations_demande')->insertGetId([
            'demande_id' => $demande->id, 'auteur_id' => $autre->id, 'destinataire_id' => $compte->id,
        ] + $this->champsObligatoires('imputations_demande', ['demande_id', 'auteur_id', 'destinataire_id']));
        $this->delete(route('evaluateurs.destroy', $evaluateur->id))->assertSessionHas('error', __('trans.evaluateur_used'));

        // Sans aucune demande, tout redevient possible.
        DB::table('imputations_demande')->where('id', $imputation)->delete();
        $this->put(route('evaluateurs.update', $evaluateur), ['np' => 'Dr Éval', 'user_id' => $autre->id])
            ->assertSessionHas('success');
        $this->delete(route('evaluateurs.destroy', $evaluateur->id))->assertSessionHas('success');
        $this->assertNull($evaluateur->fresh());
    }

    public function test_un_examinateur_ayant_fait_des_examens_ne_se_supprime_pas(): void
    {
        $examinateur = Examinateur::forceCreate(['np' => 'Dr Test', 'user_id' => $this->compte('examinateur')->id]);
        $examen = DB::table('examens_medicaux')->insertGetId([
            'examinateur_id' => $examinateur->id, 'demandeur_id' => $this->demandeur()->id,
        ] + $this->champsObligatoires('examens_medicaux', ['examinateur_id', 'demandeur_id']));
        $this->actingAs($this->compte('admin'));

        $this->delete(route('examinateurs.destroy', $examinateur->id))
            ->assertSessionHas('error', __('trans.examinateur_used'));
        $this->assertTrue(DB::table('examens_medicaux')->where('id', $examen)->exists());

        DB::table('examens_medicaux')->where('id', $examen)->delete();
        $this->delete(route('examinateurs.destroy', $examinateur->id))->assertSessionHas('success');
        $this->assertNull($examinateur->fresh());
    }

    public function test_une_compagnie_utilisee_ne_se_supprime_pas(): void
    {
        $compte = $this->compte('compagnie');
        $compagnie = Compagnie::forceCreate([
            'nom_entreprise' => 'Compagnie ' . uniqid(), 'adresse' => 'Nouakchott', 'panier' => 0, 'user_id' => $compte->id,
        ]);
        $demandeur = $this->demandeur(['compagnie_id' => $compagnie->id]);
        $approbation = DB::table('demande_approbations')->insertGetId([
            'compagnie_id' => $compagnie->id, 'user_id' => $compte->id,
        ] + $this->champsObligatoires('demande_approbations', ['compagnie_id', 'user_id']));
        $this->actingAs($this->compte('dsv'));
        $refusee = function () use ($compagnie) {
            $this->delete(route('compagnies.destroy', $compagnie->id))->assertSessionHas('error', __('trans.compagnie_used'));
            $this->assertNotNull($compagnie->fresh());
        };

        $refusee();
        $this->assertTrue(DB::table('demande_approbations')->where('id', $approbation)->exists());

        // Un titulaire rattaché suffit à bloquer.
        DB::table('demande_approbations')->where('id', $approbation)->delete();
        $refusee();

        $demandeur->forceFill(['compagnie_id' => null])->save();
        $this->delete(route('compagnies.destroy', $compagnie->id))->assertSessionHas('success');
        $this->assertNull($compagnie->fresh());
    }

    /**
     * Chaque dépendance déclarée bloque à elle seule la suppression ; sans elle, l'élément se supprime.
     *
     * @dataProvider referentiels
     */
    public function test_un_referentiel_utilise_ne_se_supprime_pas(string $table, string $ecran, string $message): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            $id = DB::table($table)->insertGetId($this->champsObligatoires($table, []));
            $this->actingAs($this->compte('admin'));

            foreach (DonneesLieesService::DEPENDANCES[$table] as $liee => [$colonne]) {
                $this->assertTrue(Schema::hasColumn($liee, $colonne), "{$liee}.{$colonne}");
                DB::table($liee)->insert([$colonne => $id] + $this->champsObligatoires($liee, [$colonne]));

                $this->delete(route($ecran . '.destroy', $id))
                    ->assertRedirect(route($ecran . '.index'))->assertSessionHas('error', __($message));
                $this->assertTrue(DB::table($table)->where('id', $id)->exists(), $liee);
                $this->assertTrue(DB::table($liee)->where($colonne, $id)->exists(), $liee);

                DB::table($liee)->where($colonne, $id)->delete();
            }

            // Le refus puis la réussite s'affichent bien sur l'écran.
            $this->withSession(['error' => __($message)])->get(route($ecran . '.index'))->assertOk()->assertSee(__($message));
            $this->delete(route($ecran . '.destroy', $id))->assertSessionHas('success', __('trans.element_deleted'));
            $this->assertFalse(DB::table($table)->where('id', $id)->exists());
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function referentiels(): array
    {
        return [
            'autorité' => ['autorites', 'autorites', 'trans.autorite_used'],
            'centre de formation' => ['centre_formations', 'centre-formations', 'trans.centre_formation_used'],
            'qualification' => ['qualifications', 'qualifications', 'trans.qualification_used'],
            'liste de contrôle' => ['checklists', 'checklists', 'trans.checklist_used'],
            'type de demande' => ['type_demandes', 'type-demandes', 'trans.type_demande_used'],
            'compagnie' => ['compagnies', 'compagnies', 'trans.compagnie_used'],
            "type d'avion" => ['type_avions', 'type-avions', 'trans.type_avion_used'],
            'simulateur' => ['simulateurs', 'simulateurs', 'trans.simulateur_used'],
            'évaluateur' => ['evaluateurs', 'evaluateurs', 'trans.evaluateur_used'],
            "type de document d'autorisation" => ['type_document_autorisations', 'type-document-autorisations', 'trans.type_document_used'],
            'type de document' => ['type_documents', 'type-documents', 'trans.type_document_used'],
        ];
    }

    public function test_un_type_de_demande_se_cree_et_se_modifie(): void
    {
        $this->actingAs($this->compte('admin'));
        $nom = 'Type ' . uniqid();

        $this->post(route('type-demandes.store'), ['nom_fr' => $nom, 'nom_en' => 'Type'])
            ->assertRedirect(route('type-demandes.index'))->assertSessionHas('success');
        $type = TypeDemande::where('nom_fr', $nom)->firstOrFail();

        $this->put(route('type-demandes.update', $type), ['nom_fr' => $nom . ' bis', 'nom_en' => 'Type'])
            ->assertRedirect(route('type-demandes.index'))->assertSessionHas('success');
        $this->assertSame($nom . ' bis', $type->fresh()->nom_fr);
    }

    public function test_modifier_un_type_de_document_d_autorisation_garde_les_documents(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        [$vol, $autreVol] = $this->lignes('type_vols');
        try {
            [$demande] = $this->lignes('type_demande_autorisations');
            $nom = 'Doc ' . uniqid();
            $type = TypeDocumentAutorisation::create([
                'type_vol_id' => $vol, 'type_demande_autorisation_id' => $demande, 'nom_fr' => $nom, 'nom_en' => 'Doc',
            ]);
            $document = DB::table('document_autorisations')->insertGetId(['type_document_id' => $type->id]
                + $this->champsObligatoires('document_autorisations', ['type_document_id']));
            $this->actingAs($this->compte('dg'));
            $modifier = fn (array $vols, string $nom) => $this->put(route('type-document-autorisations.update', $type), [
                'type_vol_id' => $vols, 'type_demande_autorisation_id' => [$demande], 'nom_fr' => $nom, 'nom_en' => 'Doc',
            ])->assertRedirect(route('type-document-autorisations.index'));
            $noms = fn (int $vol) => TypeDocumentAutorisation::where('type_vol_id', $vol)->pluck('nom_fr')->all();

            // Combinaison d'origine retirée : refusé, rien n'est créé.
            $modifier([$autreVol], $nom)->assertSessionHas('error', __('trans.type_document_combinaison_used'));
            $this->assertNotNull($type->fresh());
            $this->assertSame([], $noms($autreVol));

            // Renommage et ajout d'une combinaison, sans doublon.
            $modifier([$vol, $autreVol], $nom)->assertSessionHas('success');
            $modifier([$vol, $autreVol], $nom . ' bis')->assertSessionHas('success');
            $this->assertSame([$nom . ' bis'], $noms($vol));
            $this->assertSame([$nom . ' bis'], $noms($autreVol));
            $this->assertSame($nom . ' bis', $type->fresh()->nom_fr);

            // Nom déjà pris pour la même combinaison.
            $this->post(route('type-document-autorisations.store'), [
                'type_vol_id' => [$vol], 'type_demande_autorisation_id' => [$demande], 'nom_fr' => $nom . ' ter', 'nom_en' => 'Doc',
            ])->assertSessionHas('success');
            $modifier([$vol], $nom . ' ter')->assertSessionHas('error', __('trans.type_document_existe'));

            // Sans document, la combinaison peut changer.
            DB::table('document_autorisations')->where('id', $document)->delete();
            $modifier([$autreVol], $nom . ' bis')->assertSessionHas('success');
            $this->assertNull($type->fresh());
            $this->assertSame([$nom . ' bis'], $noms($autreVol));
        } finally {
            // Table MyISAM : la transaction du test ne l'annule pas.
            DB::table('type_vols')->whereIn('id', [$vol, $autreVol])->delete();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /** Deux lignes quelconques d'une table. */
    private function lignes(string $table): array
    {
        return array_map(fn () => DB::table($table)->insertGetId($this->champsObligatoires($table, [])), [1, 2]);
    }

    public function test_un_element_inexistant_renvoie_une_404(): void
    {
        $this->actingAs($this->compte('admin'));

        foreach (['type-demandes', 'examinateurs', 'compagnies', 'autorites', 'centre-formations', 'qualifications', 'checklists',
            'type-avions', 'simulateurs', 'type-documents', 'evaluateurs', 'type-document-autorisations'] as $ecran) {
            $this->delete(route($ecran . '.destroy', 999999999))->assertNotFound();
        }
    }

    public function test_toutes_les_cles_etrangeres_sont_controlees(): void
    {
        $trouvees = 0;
        foreach (DonneesLieesService::DEPENDANCES as $table => $dependances) {
            $cles = DB::select("select k.table_name t, k.column_name c from information_schema.referential_constraints r
                join information_schema.key_column_usage k on k.constraint_name = r.constraint_name
                    and k.constraint_schema = r.constraint_schema and k.table_name = r.table_name
                where r.constraint_schema = database() and r.referenced_table_name = ?", [$table]);

            $trouvees += count($cles);
            foreach ($cles as $cle) {
                $this->assertContains($cle->c, $dependances[$cle->t] ?? [], "{$table} : {$cle->t}.{$cle->c} n'est pas contrôlée");
            }
        }
        $this->assertGreaterThan(0, $trouvees);
    }

    public function test_une_table_non_declaree_est_refusee(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new DonneesLieesService)->existent(new TypeLicence);
    }

    /** Valeurs quelconques pour les colonnes obligatoires sans défaut. */
    private function champsObligatoires(string $table, array $sauf): array
    {
        return collect(DB::select("show columns from {$table}"))
            ->filter(fn ($c) => $c->Null === 'NO' && $c->Default === null && $c->Extra === '' && ! in_array($c->Field, $sauf, true))
            ->mapWithKeys(function ($c) {
                if (strpos($c->Type, 'enum') === 0) {
                    return [$c->Field => explode("'", $c->Type)[1]];
                }

                return [$c->Field => preg_match('/date|timestamp/', $c->Type) ? '2026-01-01' : (preg_match('/int|decimal|double/', $c->Type) ? 1 : 't')];
            })->all();
    }
}
