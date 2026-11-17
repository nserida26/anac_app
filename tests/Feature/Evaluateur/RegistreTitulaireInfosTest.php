<?php

namespace Tests\Feature\Evaluateur;

use App\Models\Demande;
use App\Models\Demandeur;
use App\Models\EtatDemande;
use App\Models\TypeLicence;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fiche du titulaire du registre (modale « infos ») : identité, licences détenues
 * et visite retenue, affichées depuis les données de la page paginée.
 */
class RegistreTitulaireInfosTest extends TestCase
{
    use DatabaseTransactions;

    private function compte(string $role): User
    {
        $user = User::forceCreate([
            'email' => $role . '.' . uniqid() . '@example.invalid',
            'password' => bcrypt('secret'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function en(User $user): self
    {
        return $this->flushSession()->actingAs($user);
    }

    /** Titulaire avec compagnie, licence et une visite médicale rattachée à une demande. */
    private function titulaireComplet(string $nom, string $numeroLicence, string $compagnie): Demandeur
    {
        $compagnieId = DB::table('compagnies')->insertGetId(['nom_entreprise' => $compagnie]);
        $titulaire = Demandeur::forceCreate([
            'np' => $nom, 'date_naissance' => '1985-01-01', 'lieu_naissance' => 'Nouakchott',
            'adresse' => 'Nouakchott', 'nationalite' => 'Mauritanienne', 'dossier' => 'DOS-' . uniqid(),
            'compagnie_id' => $compagnieId, 'user_id' => $this->compte('user')->id,
        ]);

        DB::table('licences')->insert([
            'demandeur_id' => $titulaire->id, 'type_licence' => 'PPL', 'numero_licence' => $numeroLicence,
            'date_deliverance' => '2025-01-10', 'date_expiration' => '2027-01-10', 'licence_valide' => true,
        ]);

        $demande = Demande::forceCreate([
            'demandeur_id' => $titulaire->id, 'code' => 'REG-' . uniqid(), 'date' => now()->toDateString(),
            'description' => 'test', 'nom_responsable' => 'test', 'type_demande_id' => Demande::TYPE_VISITE_MEDICALE,
            'type_licence_id' => TypeLicence::min('id'), 'status' => 'En cours',
        ]);
        EtatDemande::forceCreate(['demande_id' => $demande->id, 'demandeur_cree_demande' => true]);
        DB::table('medical_examinations')->insert([
            'date_examen' => '2026-02-01', 'validite' => 12,
            'centre_medical_id' => DB::table('centre_medicals')->insertGetId(['libelle' => 'Clinique Fiche']),
            'demande_id' => $demande->id,
        ]);

        return $titulaire;
    }

    public function test_la_fiche_expose_l_identite_les_licences_et_la_visite_du_titulaire(): void
    {
        $titulaire = $this->titulaireComplet('Zz Titulaire Fiche', 'LIC-FICHE-1', 'Zz Compagnie Fiche');

        $reponse = $this->en($this->compte('evaluateur'))
            ->get(route('registre.titulaires', ['search' => 'Zz Titulaire Fiche']))->assertOk()
            ->assertSee('titulaireInfos-' . $titulaire->id, false)
            ->assertSee('data-target="#titulaireInfos-' . $titulaire->id . '"', false);

        $html = $reponse->getContent();
        $debutModale = strpos($html, 'id="titulaireInfos-' . $titulaire->id . '"');
        $this->assertNotFalse($debutModale);

        // La fiche est rendue hors du tableau : un <div> dans un <tbody> est expulsé par le navigateur.
        $this->assertGreaterThan(
            strpos($html, '</table>'),
            $debutModale,
            'La fiche doit être rendue après </table>.'
        );

        // Jusqu'à son pied de page, la fiche contient bien sa table de licences et son bloc visite.
        $finModale = strpos($html, 'modal-footer', $debutModale);
        $this->assertNotFalse($finModale, 'Le pied de page de la fiche doit être rendu.');

        $contenu = substr($html, $debutModale, $finModale - $debutModale);
        $this->assertStringContainsString('<table', $contenu, 'La table des licences doit être dans la fiche.');
        $this->assertStringContainsString('Visite retenue', $contenu, 'Le bloc visite retenue doit être dans la fiche.');
        $this->assertStringContainsString('LIC-FICHE-1', $contenu);
        $this->assertStringContainsString('Zz Compagnie Fiche', $contenu);
        $this->assertStringContainsString('Clinique Fiche', $contenu);
        $this->assertStringContainsString('DOS-', $contenu);
        $this->assertStringNotContainsString('trans.numero_licence', $contenu, 'Aucune clé de traduction non résolue.');
    }

    public function test_la_fiche_est_ouverte_a_l_evaluateur_et_a_la_sma(): void
    {
        $this->titulaireComplet('Zz Titulaire Fiche Acces', 'LIC-FICHE-2', 'Zz Compagnie Acces');

        $this->en($this->compte('evaluateur'))->get(route('registre.titulaires'))->assertOk();
        $this->en($this->compte('sma'))->get(route('registre.titulaires'))->assertOk();
        $this->en($this->compte('user'))->get(route('registre.titulaires'))->assertForbidden();
    }
}
