<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Les scripts des vues ne sont pas transpilés : une seule écriture inconnue d'un
 * ancien navigateur y désactive tout le script, donc les boutons de la page.
 */
class CompatibiliteNavigateurTest extends TestCase
{
    /** Écritures non prises en charge par l'ancien Edge (EdgeHTML). */
    private const INTERDITS = [
        'chaînage optionnel (?.)' => '/[\w)\]]\?\.[\w\[(]/',
        'décomposition d\'objet ({ ...x })' => '/\{[^{}()\[\]]*\.\.\.\w|[{,]\s*\.\.\.[\w.]+\s*(\}|,\s*\w+\s*:)/',
        'Array.flat()' => '/\.flat(Map)?\(/',
        'catch sans paramètre' => '/\bcatch\s*\{/',
        'String.replaceAll()' => '/\.replaceAll\(/',
    ];

    public function test_les_scripts_des_vues_restent_compatibles(): void
    {
        $erreurs = [];
        $analyses = 0;

        foreach (File::allFiles(resource_path('views')) as $fichier) {
            preg_match_all('#<script\b[^>]*>(.*?)</script>#s', $fichier->getContents(), $scripts);

            foreach ($scripts[1] as $script) {
                $analyses++;
                foreach (self::INTERDITS as $nom => $motif) {
                    if (preg_match($motif, $script)) {
                        $erreurs[] = $fichier->getRelativePathname() . ' : ' . $nom;
                    }
                }
            }
        }

        $this->assertGreaterThan(100, $analyses);
        $this->assertSame([], $erreurs);
    }

    /** @dataProvider exemples */
    public function test_les_motifs_reconnaissent_les_ecritures_interdites(string $nom, string $code, bool $interdit): void
    {
        $this->assertSame($interdit ? 1 : 0, preg_match(self::INTERDITS[$nom], $code));
    }

    public function exemples(): array
    {
        [$chainage, $objet, $flat, $catch, $replaceAll] = array_keys(self::INTERDITS);

        return [
            [$chainage, 'xhr.responseJSON?.message', true],
            [$chainage, 'ok ? .5 : 1', false],
            [$objet, "DataTable({\n    ...config,\n    a: 1 })", true],
            [$objet, '{ a: 1, ...config }', true],
            [$objet, '{ a: [1], ...config }', true],
            [$objet, 'Math.max(...valeurs)', false],
            [$objet, 'f(a, ...liste)', false],
            [$objet, '[a, ...liste, b]', false],
            [$flat, 'Object.values(e).flat().join()', true],
            [$catch, 'try { a() } catch { b() }', true],
            [$catch, 'try { a() } catch (e) { b() }', false],
            [$replaceAll, "nom.replaceAll('a', 'b')", true],
        ];
    }

    /** SweetAlert2 11 a abandonné l'ancien Edge : la version 10 est hébergée dans le projet. */
    public function test_sweetalert_n_est_pas_charge_depuis_une_version_flottante(): void
    {
        foreach (File::allFiles(resource_path('views')) as $fichier) {
            $this->assertStringNotContainsString('npm/sweetalert2@', $fichier->getContents(), $fichier->getRelativePathname());
        }

        $this->assertFileExists(public_path('assets/admin/plugins/sweetalert2-10/sweetalert2.all.min.js'));
    }

    public function test_le_bandeau_est_present_mais_masque(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('browser-check.js')
            ->assertSee(__('aide.browser_outdated'))
            ->assertSee('style="display: none;', false);
    }
}
