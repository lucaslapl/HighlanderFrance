<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rate limiting (throttle) sur les points d'entrée publics :
 * /login (10 req/min) et le groupe /api/* (120 req/min) ne doivent pas
 * pouvoir être martelés sans finir en 429.
 */
class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_est_limite_a_dix_requetes_par_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get('/login')->assertRedirect();
        }

        $this->get('/login')->assertStatus(429);
    }

    public function test_api_est_limitee_a_cent_vingt_requetes_par_minute(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->get('/api/search-players?q=ab')->assertOk();
        }

        $this->get('/api/search-players?q=ab')->assertStatus(429);
    }
}
