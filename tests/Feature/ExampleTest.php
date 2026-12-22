<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response
            ->assertStatus(200)
            ->assertSee('rel="icon"', false)
            ->assertSee('/favicon.svg', false)
            ->assertSee('/site.webmanifest', false);

        $favicon = public_path('favicon.svg');

        $this->assertFileExists($favicon);
        $this->assertGreaterThan(0, filesize($favicon));
        $this->assertStringContainsString('<svg', file_get_contents($favicon));
    }
}
