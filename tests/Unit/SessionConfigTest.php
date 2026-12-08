<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Le cookie de session doit être Secure par défaut (config/session.php) :
 * en production HTTPS, il ne doit jamais transiter en clair. Le défaut
 * ne s'applique que si SESSION_SECURE_COOKIE n'est pas défini.
 */
class SessionConfigTest extends TestCase
{
    public function test_le_cookie_de_session_est_secure_par_defaut(): void
    {
        $this->assertTrue(config('session.secure'));
        $this->assertTrue(config('session.http_only'));
    }
}
