<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_api_health_includes_required_security_headers(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_api_health_includes_hsts_in_production(): void
    {
        $previousEnv = app()->environment();
        app()->detectEnvironment(fn () => 'production');

        try {
            $response = $this->getJson('/api/health');

            $response->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } finally {
            app()->detectEnvironment(fn () => $previousEnv);
        }
    }
}
