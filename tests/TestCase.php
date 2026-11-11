<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** Base attendue pour les tests (phpunit.xml), préparée par « php artisan base-test:preparer ». */
    private const BASE_DE_TEST = 'sgdla_test';

    protected function setUp(): void
    {
        parent::setUp();

        // Garde-fou : si la configuration est en cache (config:cache), phpunit.xml est ignoré
        // et les tests écriraient dans la vraie base. On refuse alors de continuer.
        $base = DB::connection()->getDatabaseName();
        if ($base !== self::BASE_DE_TEST) {
            $this->fail("Les tests doivent tourner sur la base « " . self::BASE_DE_TEST . " », pas sur « $base » (lancez « php artisan config:clear »).");
        }
    }
}
