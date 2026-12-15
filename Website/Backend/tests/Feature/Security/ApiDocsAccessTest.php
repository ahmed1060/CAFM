<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

/**
 * SEC-19: the API reference is not a public file and is off unless enabled.
 */
class ApiDocsAccessTest extends TestCase
{
    public function test_docs_are_not_in_the_public_folder(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('api-docs'));
    }

    public function test_docs_answer_404_when_turned_off(): void
    {
        config(['api-docs.enabled' => false]);

        $this->get('/api-docs')->assertNotFound();
        $this->get('/api-docs/openapi.json')->assertNotFound();
    }

    public function test_docs_open_when_turned_on(): void
    {
        config(['api-docs.enabled' => true]);

        $this->get('/api-docs/')->assertOk()->assertSee('swagger-ui', false);
        $this->get('/api-docs/openapi.json')->assertOk()->assertHeader('Content-Type', 'application/json');
    }

    public function test_docs_are_off_by_default_outside_local_and_testing(): void
    {
        $config = fn (string $env) => (function () use ($env) {
            putenv('APP_ENV='.$env);
            putenv('API_DOCS_ENABLED');
            unset($_ENV['API_DOCS_ENABLED'], $_SERVER['API_DOCS_ENABLED']);
            $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = $env;
            $value = (require base_path('config/api-docs.php'))['enabled'];
            putenv('APP_ENV=testing');
            $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';

            return $value;
        })();

        $this->assertFalse($config('production'));
        $this->assertFalse($config('staging'));
        $this->assertTrue($config('local'));
    }
}
