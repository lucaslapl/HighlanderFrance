<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustHosts;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\Request;
use Tests\TestCase;

/**
 * Hôtes de confiance (trustHosts, cf. bootstrap/app.php) : l'en-tête Host
 * doit être validé contre l'hôte de APP_URL (+ localhost / 127.0.0.1 /
 * APP_TRUSTED_HOSTS), ce qui bloque l'injection d'en-tête Host (site_url()
 * s'appuie sur cet en-tête pour l'OpenID Steam et les canonicals).
 *
 * NB : le middleware TrustHosts ne s'active pas en environnement de test
 * (runningUnitTests), on teste donc directement les patterns qu'il
 * enregistrerait via Request::setTrustedHosts().
 */
class TrustedHostsTest extends TestCase
{
    public function test_un_hote_inconnu_est_rejete_par_les_patterns_de_confiance(): void
    {
        $patterns = array_filter((new TrustHosts(app()))->hosts());

        $request = Request::create('http://evil.example.com/');
        $request->setTrustedHosts($patterns);

        $this->expectException(SuspiciousOperationException::class);
        $request->getHost();
    }

    public function test_les_hotes_locaux_restent_autorises(): void
    {
        $patterns = array_filter((new TrustHosts(app()))->hosts());

        foreach (['localhost', '127.0.0.1'] as $host) {
            $request = Request::create('http://'.$host.'/');
            $request->setTrustedHosts($patterns);

            $this->assertSame($host, $request->getHost());
        }
    }
}
